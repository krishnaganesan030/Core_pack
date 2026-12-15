<?php

namespace App\Services;

use App\Models\MediaSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaValidationService
{
    /** @var array<string, list<string>> */
    private const MIME_TO_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'image/avif' => ['avif'],
        'video/mp4' => ['mp4'],
        'video/webm' => ['webm'],
        'video/quicktime' => ['mov'],
    ];

    /**
     * Validate a local file against live MediaSetting rules.
     *
     * @return array{mime_type: string, file_size: int, width: int|null, height: int|null, is_image: bool, is_video: bool}
     *
     * @throws ValidationException
     */
    public function validateFile(string $filePath, ?string $expectedAssetType = null, ?MediaSetting $settings = null): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw ValidationException::withMessages(['file' => "File does not exist or is unreadable: {$filePath}"]);
        }

        $settings ??= MediaSetting::current();

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = strtolower((string) $finfo->file($filePath));
        $fileSize = (int) filesize($filePath);

        if ($fileSize <= 0) {
            throw ValidationException::withMessages(['file' => 'Uploaded file is empty (0 bytes).']);
        }

        $isImage = str_starts_with($realMime, 'image/');
        $isVideo = str_starts_with($realMime, 'video/');

        if (! $isImage && ! $isVideo) {
            throw ValidationException::withMessages([
                'file' => "Disallowed or spoofed file MIME type '{$realMime}'. Only image or video files are allowed.",
            ]);
        }

        if ($expectedAssetType === 'product_video' && ! $isVideo) {
            throw ValidationException::withMessages([
                'file' => "Asset type 'product_video' requires a valid video file, but detected '{$realMime}'.",
            ]);
        }

        if (in_array($expectedAssetType, ['primary_image', 'gallery_image'], true) && ! $isImage) {
            throw ValidationException::withMessages([
                'file' => "Asset type '{$expectedAssetType}' requires a valid image file, but detected '{$realMime}'.",
            ]);
        }

        $width = null;
        $height = null;

        if ($isImage) {
            $maxImageBytes = 20 * 1024 * 1024; // 20 MB
            if ($fileSize > $maxImageBytes) {
                throw ValidationException::withMessages([
                    'file' => sprintf('Image exceeds maximum allowed size of 20 MB (actual: %.1f MB).', $fileSize / (1024 * 1024)),
                ]);
            }

            $dimensions = @getimagesize($filePath);
            if (is_array($dimensions) && ! empty($dimensions[0]) && ! empty($dimensions[1])) {
                [$width, $height] = [(int) $dimensions[0], (int) $dimensions[1]];
            }
        } elseif ($isVideo) {
            $maxVideoBytes = 200 * 1024 * 1024; // 200 MB
            if ($fileSize > $maxVideoBytes) {
                throw ValidationException::withMessages([
                    'file' => sprintf('Video exceeds maximum allowed size of 200 MB (actual: %.1f MB).', $fileSize / (1024 * 1024)),
                ]);
            }
        }

        return [
            'mime_type' => $realMime,
            'file_size' => $fileSize,
            'width' => $width,
            'height' => $height,
            'is_image' => $isImage,
            'is_video' => $isVideo,
        ];
    }

    /**
     * Validate an external HTTPS URL with strict SSRF protection and stream-cap download.
     *
     * @return array{local_path: string, original_filename: string}
     *
     * @throws ValidationException
     */
    public function downloadSafeExternalUrl(string $url, string $destinationDir, ?MediaSetting $settings = null): array
    {
        $settings ??= MediaSetting::current();

        if (! $settings->allow_external_urls_in_sheet) {
            throw ValidationException::withMessages([
                'url' => 'External URLs in bulk sheets are disabled in Media Settings.',
            ]);
        }

        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            throw ValidationException::withMessages([
                'url' => "Only valid https:// URLs are permitted: {$url}",
            ]);
        }

        $host = strtolower((string) $parts['host']);
        $this->assertSafePublicHost($host);

        $maxBytes = max((int) $settings->max_image_size_kb, (int) $settings->max_video_size_kb) * 1024;

        if (! is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $urlPath = (string) ($parts['path'] ?? '');
        $basename = basename($urlPath) ?: ('remote-'.Str::random(8).'.bin');
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $basename) ?: 'remote.bin';
        $localPath = rtrim($destinationDir, '/').'/'.Str::uuid().'_'.$safeFilename;

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withoutRedirecting()
                ->withOptions(['stream' => true])
                ->get($url);

            if (! $response->successful()) {
                throw ValidationException::withMessages([
                    'url' => "Failed to fetch external URL (HTTP {$response->status()}): {$url}",
                ]);
            }

            $body = $response->toPsrResponse()->getBody();
            $handle = fopen($localPath, 'wb');
            if ($handle === false) {
                throw ValidationException::withMessages(['url' => 'Unable to open temporary file for external asset download.']);
            }

            $downloaded = 0;
            try {
                while (! $body->eof()) {
                    $chunk = $body->read(65536);
                    $downloaded += strlen($chunk);
                    if ($downloaded > $maxBytes) {
                        throw ValidationException::withMessages([
                            'url' => sprintf('External asset exceeds maximum allowed size (%d KB): %s', (int) ($maxBytes / 1024), $url),
                        ]);
                    }
                    fwrite($handle, $chunk);
                }
            } finally {
                fclose($handle);
            }
        } catch (ValidationException $e) {
            @unlink($localPath);
            throw $e;
        } catch (\Throwable $e) {
            @unlink($localPath);
            throw ValidationException::withMessages([
                'url' => "Error downloading external URL '{$url}': ".$e->getMessage(),
            ]);
        }

        return [
            'local_path' => $localPath,
            'original_filename' => $safeFilename,
        ];
    }

    /**
     * Block localhost, loopback, link-local, and private IPv4/IPv6 ranges (SSRF protection).
     *
     * @throws ValidationException
     */
    public function assertSafePublicHost(string $host): void
    {
        $cleanHost = trim($host, '[]');

        if (in_array($cleanHost, ['localhost', 'localhost.localdomain', '0.0.0.0', '::1'], true) || str_ends_with($cleanHost, '.local') || str_ends_with($cleanHost, '.internal')) {
            throw ValidationException::withMessages([
                'url' => "Blocked unsafe internal/localhost URL host: {$host}",
            ]);
        }

        if (filter_var($cleanHost, FILTER_VALIDATE_IP)) {
            if (! filter_var($cleanHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages([
                    'url' => "Blocked private or reserved IP address in URL: {$host}",
                ]);
            }

            return;
        }

        $resolvedIps = [];
        $ipv4s = @gethostbynamel($cleanHost);
        if (is_array($ipv4s)) {
            $resolvedIps = array_merge($resolvedIps, $ipv4s);
        }

        $aaaa = @dns_get_record($cleanHost, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $rec) {
                if (! empty($rec['ipv6'])) {
                    $resolvedIps[] = $rec['ipv6'];
                }
            }
        }

        if ($resolvedIps === []) {
            throw ValidationException::withMessages([
                'url' => "Unable to resolve external hostname: {$host}",
            ]);
        }

        foreach ($resolvedIps as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages([
                    'url' => "Blocked SSRF attempt — host '{$host}' resolves to private/reserved IP ({$ip}).",
                ]);
            }
        }
    }
}
