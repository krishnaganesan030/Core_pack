<?php

namespace App\Services;

use App\Models\MediaSetting;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ZipSafeExtractorService
{
    private const MAX_FILES_IN_ARCHIVE = 2000;

    /**
     * Safely extract a ZIP archive into an isolated directory with Zip-Slip & Zip-Bomb protection.
     *
     * @return array<string, string> Map of normalized relative path (and basename fallback) => absolute extracted path
     *
     * @throws ValidationException
     */
    public function extract(string $zipFilePath, string $targetDir, ?MediaSetting $settings = null): array
    {
        if (! is_file($zipFilePath) || ! is_readable($zipFilePath)) {
            throw ValidationException::withMessages(['zip' => 'Uploaded ZIP archive could not be found or read.']);
        }

        $settings ??= MediaSetting::current();
        $maxZipBytes = 1024 * 1024 * 1024; // 1 GB
        if (filesize($zipFilePath) > $maxZipBytes) {
            throw ValidationException::withMessages([
                'zip' => 'ZIP archive exceeds maximum allowed size of 1 GB.',
            ]);
        }
        $maxUncompressedBytes = 4 * 1024 * 1024 * 1024; // 4 GB safety cap

        $zip = new ZipArchive;
        if ($zip->open($zipFilePath) !== true) {
            throw ValidationException::withMessages(['zip' => 'Invalid or corrupted ZIP archive.']);
        }

        $extractedMap = [];
        $totalUncompressed = 0;
        $extractedCount = 0;

        try {
            if ($zip->numFiles > self::MAX_FILES_IN_ARCHIVE) {
                throw ValidationException::withMessages([
                    'zip' => 'ZIP archive contains too many entries (maximum '.self::MAX_FILES_IN_ARCHIVE.' files).',
                ]);
            }

            File::ensureDirectoryExists($targetDir, 0755, true);
            $realTargetRoot = realpath($targetDir);
            if ($realTargetRoot === false) {
                throw ValidationException::withMessages(['zip' => 'Unable to initialize temporary extraction directory.']);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = str_replace('\\', '/', (string) ($stat['name'] ?? ''));

                if ($entryName === '' || str_contains($entryName, "\0")) {
                    throw ValidationException::withMessages(['zip' => 'ZIP archive contains an invalid entry name.']);
                }

                // Block Zip-Slip path traversal BEFORE touching filesystem
                $segments = explode('/', $entryName);
                if (str_starts_with($entryName, '/') || in_array('..', $segments, true)) {
                    throw ValidationException::withMessages([
                        'zip' => "Security violation: path traversal detected in ZIP entry '{$entryName}'.",
                    ]);
                }

                // Block Unix symlinks
                if (isset($stat['opsys'], $stat['external_attributes']) && $stat['opsys'] === ZipArchive::OPSYS_UNIX) {
                    $mode = ($stat['external_attributes'] >> 16) & 0170000;
                    if ($mode === 0120000) {
                        throw ValidationException::withMessages([
                            'zip' => "Security violation: symbolic link detected in ZIP entry '{$entryName}'.",
                        ]);
                    }
                }

                // Skip directories and macOS/Windows hidden metadata files cleanly
                if (str_ends_with($entryName, '/')) {
                    continue;
                }

                $basename = basename($entryName);
                if (
                    str_starts_with($entryName, '__MACOSX/')
                    || str_contains($entryName, '/__MACOSX/')
                    || $basename === '.DS_Store'
                    || $basename === 'Thumbs.db'
                    || str_starts_with($basename, '._')
                ) {
                    continue;
                }

                $uncompressedSize = (int) ($stat['size'] ?? 0);
                $totalUncompressed += $uncompressedSize;
                if ($totalUncompressed > $maxUncompressedBytes) {
                    throw ValidationException::withMessages([
                        'zip' => 'Security violation: uncompressed ZIP contents exceed safe expansion threshold (Zip-Bomb protection).',
                    ]);
                }

                $destPath = $realTargetRoot.'/'.ltrim($entryName, '/');
                File::ensureDirectoryExists(dirname($destPath), 0755, true);

                $stream = $zip->getStream($stat['name']);
                if ($stream === false) {
                    throw ValidationException::withMessages([
                        'zip' => "Failed to read stream for ZIP entry '{$entryName}'.",
                    ]);
                }

                $out = fopen($destPath, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw ValidationException::withMessages(['zip' => 'Failed to write extracted file to temp directory.']);
                }

                $written = 0;
                try {
                    while (! feof($stream)) {
                        $chunk = fread($stream, 65536);
                        if ($chunk === false) {
                            break;
                        }
                        $written += strlen($chunk);
                        if ($written > $maxUncompressedBytes) {
                            throw ValidationException::withMessages([
                                'zip' => "ZIP entry '{$entryName}' exceeded uncompressed size limit during stream read.",
                            ]);
                        }
                        fwrite($out, $chunk);
                    }
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                $realDest = realpath($destPath);
                if ($realDest === false || ! str_starts_with($realDest, $realTargetRoot.DIRECTORY_SEPARATOR)) {
                    @unlink($destPath);
                    throw ValidationException::withMessages([
                        'zip' => "Security violation: extracted file escaped target root ('{$entryName}').",
                    ]);
                }

                $normalizedRel = strtolower(ltrim($entryName, '/'));
                $extractedMap[$normalizedRel] = $realDest;

                $lowerBase = strtolower($basename);
                if (! isset($extractedMap[$lowerBase])) {
                    $extractedMap[$lowerBase] = $realDest;
                }

                $extractedCount++;
            }
        } finally {
            $zip->close();
        }

        return $extractedMap;
    }

    public function cleanup(string $directory): void
    {
        if ($directory !== '' && is_dir($directory)) {
            File::deleteDirectory($directory);
        }
    }
}
