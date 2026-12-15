<?php

namespace App\Services;

use App\Enums\DuplicateHandlingMode;
use App\Models\MediaAsset;
use App\Models\MediaSetting;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaDeduplicationService
{
    public function __construct(
        private readonly MediaValidationService $validator
    ) {}

    /**
     * Validate, deduplicate (3-layer check), and ingest a file into MediaAsset + Spatie MediaLibrary.
     *
     * @param  array{title?: string|null, alt_text?: string|null, folder?: string|null, uploaded_by?: int|null, vendor_id?: int|null, expected_asset_type?: string|null}  $context
     * @return array{asset: MediaAsset, status: 'CREATED'|'REUSED_EXISTING'|'REPLACED_EXISTING'}
     *
     * @throws ValidationException
     */
    public function ingestFile(string $filePath, string $originalFilename, array $context = [], ?MediaSetting $settings = null): array
    {
        $settings ??= MediaSetting::current();

        $meta = $this->validator->validateFile(
            $filePath,
            $context['expected_asset_type'] ?? null,
            $settings
        );

        $sha256 = hash_file('sha256', $filePath);
        if ($sha256 === false) {
            throw ValidationException::withMessages(['file' => 'Unable to compute SHA-256 hash of uploaded file.']);
        }

        $normalizedName = MediaAsset::normalizeFilename($originalFilename);
        $vendorId = $context['vendor_id'] ?? null;

        // Check: Exact same name + same case + same extension (different case or different extension is valid)
        $existing = MediaAsset::query()
            ->when($vendorId !== null, fn ($q) => $q->where('vendor_id', $vendorId), fn ($q) => $q->whereNull('vendor_id'))
            ->whereRaw('BINARY original_filename = ?', [$originalFilename])
            ->first();

        if ($existing) {
            $mode = $settings->duplicateMode();

            if ($mode === DuplicateHandlingMode::RejectWithError) {
                throw ValidationException::withMessages([
                    'file' => "Duplicate asset detected: matches existing file '{$existing->title}' (ID #{$existing->id}).",
                ]);
            }

            if ($mode === DuplicateHandlingMode::SkipAndReuse) {
                if (empty($existing->alt_text) && ! empty($context['alt_text'])) {
                    $existing->update(['alt_text' => $context['alt_text']]);
                }

                return [
                    'asset' => $existing,
                    'status' => 'REUSED_EXISTING',
                ];
            }

            // DuplicateHandlingMode::ReplaceExisting — replace media file while preserving ID & associations
            $existing->update([
                'file_hash' => $sha256,
                'normalized_name' => $normalizedName,
                'original_filename' => $originalFilename,
                'mime_type' => $meta['mime_type'],
                'file_size' => $meta['file_size'],
                'width' => $meta['width'],
                'height' => $meta['height'],
                'alt_text' => $context['alt_text'] ?? $existing->alt_text,
            ]);

            $existing->clearMediaCollection('asset_file');
            $existing->copyMedia($filePath)
                ->usingFileName($this->safeStorageFilename($originalFilename, $meta['mime_type']))
                ->toMediaCollection('asset_file', 'public');

            return [
                'asset' => $existing->fresh(),
                'status' => 'REPLACED_EXISTING',
            ];
        }

        $defaultTitle = Str::headline(pathinfo($originalFilename, PATHINFO_FILENAME)) ?: 'Media Asset';

        $asset = MediaAsset::query()->create([
            'uuid' => (string) Str::uuid(),
            'title' => filled($context['title'] ?? null) ? trim((string) $context['title']) : $defaultTitle,
            'alt_text' => filled($context['alt_text'] ?? null) ? trim((string) $context['alt_text']) : null,
            'folder' => filled($context['folder'] ?? null) ? trim((string) $context['folder']) : 'general',
            'file_hash' => $sha256,
            'normalized_name' => $normalizedName,
            'original_filename' => $originalFilename,
            'mime_type' => $meta['mime_type'],
            'file_size' => $meta['file_size'],
            'width' => $meta['width'],
            'height' => $meta['height'],
            'uploaded_by' => $context['uploaded_by'] ?? null,
            'vendor_id' => $vendorId,
        ]);

        $asset->copyMedia($filePath)
            ->usingFileName($this->safeStorageFilename($originalFilename, $meta['mime_type']))
            ->toMediaCollection('asset_file', 'public');

        return [
            'asset' => $asset->fresh(),
            'status' => 'CREATED',
        ];
    }

    private function safeStorageFilename(string $originalFilename, string $mimeType): string
    {
        $stem = Str::slug(pathinfo($originalFilename, PATHINFO_FILENAME)) ?: 'asset';
        $ext = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            default => strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION) ?: 'bin'),
        };

        return $stem.'-'.Str::lower(Str::random(6)).'.'.$ext;
    }
}
