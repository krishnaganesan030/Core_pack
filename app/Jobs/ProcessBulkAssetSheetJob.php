<?php

namespace App\Jobs;

use App\Exports\BulkAssetErrorReportExport;
use App\Models\BulkAssetImportBatch;
use App\Models\MediaAsset;
use App\Models\MediaSetting;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\BulkSheetReaderService;
use App\Services\MediaDeduplicationService;
use App\Services\MediaValidationService;
use App\Services\ZipSafeExtractorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ProcessBulkAssetSheetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(
        public readonly int $batchId
    ) {}

    public function handle(
        BulkSheetReaderService $sheetReader,
        ZipSafeExtractorService $zipExtractor,
        MediaValidationService $validator,
        MediaDeduplicationService $deduplicator
    ): void {
        $batch = BulkAssetImportBatch::query()->find($this->batchId);
        if (! $batch) {
            return;
        }

        $batch->update([
            'status' => 'processing',
            'started_at' => now(),
        ]);

        $tempBatchDir = storage_path('app/temp-imports/'.$batch->uuid);
        $failures = [];
        $processedRows = 0;
        $successCount = 0;
        $reusedCount = 0;
        $failedCount = 0;

        try {
            $settings = MediaSetting::current();
            $sheetFullPath = Storage::disk('local')->path($batch->sheet_path);
            $rows = $sheetReader->parseAndValidateHeaders($sheetFullPath);

            $batch->update(['total_rows' => count($rows)]);

            $extractedZipFiles = [];
            if (! empty($batch->zip_path)) {
                $zipFullPath = Storage::disk('local')->path($batch->zip_path);
                $extractedZipFiles = $zipExtractor->extract($zipFullPath, $tempBatchDir.'/zip', $settings);
            }

            $hasProductVendorCol = Schema::hasColumn('products', 'vendor_id');

            foreach ($rows as $row) {
                $processedRows++;
                $rowNum = $row['row_number'];
                $sku = $row['sku'];
                $assetType = $row['asset_type'];
                $collection = $row['collection'];
                $rawSources = $row['asset_sources'];

                try {
                    if ($sku === '') {
                        throw ValidationException::withMessages(['sku' => 'Missing required SKU.']);
                    }

                    if (! in_array($assetType, ['primary_image', 'gallery_image', 'product_video'], true)) {
                        throw ValidationException::withMessages([
                            'asset_type' => "Invalid asset_type '{$assetType}'. Allowed: primary_image, gallery_image, product_video.",
                        ]);
                    }

                    $product = Product::query()->where('sku', $sku)->first();
                    if (! $product && ! empty($row['product_data']) && is_array($row['product_data']) && $batch->vendor_id === null) {
                        $pd = $row['product_data'];
                        $categoryId = null;
                        if (! empty($pd['category'])) {
                            $parentId = null;
                            if (! empty($pd['parent_category'])) {
                                $parentSlug = \Illuminate\Support\Str::slug($pd['parent_category']);
                                $parent = \App\Models\Category::query()->firstOrCreate(
                                    ['slug' => $parentSlug],
                                    ['name' => $pd['parent_category'], 'is_active' => true]
                                );
                                $parentId = $parent->id;
                            }
                            $catSlug = \Illuminate\Support\Str::slug($pd['category']);
                            $cat = \App\Models\Category::query()->firstOrCreate(
                                ['slug' => $catSlug],
                                ['name' => $pd['category'], 'parent_id' => $parentId, 'is_active' => true]
                            );
                            $categoryId = $cat->id;
                        }

                        $slug = ! empty($pd['slug']) ? \Illuminate\Support\Str::slug($pd['slug']) : \Illuminate\Support\Str::slug($pd['name'].'-'.$sku);
                        $product = Product::query()->create([
                            'sku' => $sku,
                            'name' => $pd['name'],
                            'product_title' => $pd['product_title'] ?: $pd['name'],
                            'slug' => $slug,
                            'category_id' => $categoryId,
                            'price_minor' => $pd['price_minor'],
                            'stock_quantity' => $pd['stock_quantity'],
                            'low_stock_threshold' => $pd['low_stock_threshold'],
                            'short_description' => $pd['short_description'],
                            'description' => $pd['description'],
                            'status' => in_array($pd['status'], ['active', 'draft', 'inactive'], true) ? $pd['status'] : 'active',
                            'is_featured' => $pd['is_featured'],
                            'is_new_arrival' => $pd['is_new_arrival'],
                        ]);
                    }

                    if (! $product) {
                        throw ValidationException::withMessages([
                            'sku' => "Product with SKU '{$sku}' does not exist.",
                        ]);
                    }

                    if ($batch->vendor_id !== null && $hasProductVendorCol && (int) $product->getAttribute('vendor_id') !== (int) $batch->vendor_id) {
                        throw ValidationException::withMessages([
                            'sku' => "Unauthorized: SKU '{$sku}' does not belong to your vendor account.",
                        ]);
                    }

                    $sources = array_values(array_unique(array_filter(
                        array_map('trim', preg_split('/[|,]/', $rawSources) ?: []),
                        fn (string $s): bool => $s !== ''
                    )));

                    if ($sources === []) {
                        throw ValidationException::withMessages([
                            'asset_sources' => 'No valid file or URL provided in asset_sources.',
                        ]);
                    }

                    if ($assetType === 'primary_image' && count($sources) > 1) {
                        $sources = [$sources[0]];
                    }

                    $rowFailedSources = [];
                    $rowHadSuccess = false;
                    $rowHadReuse = false;

                    $hasExplicitAssetType = (bool) ($row['has_explicit_asset_type'] ?? true);

                    foreach ($sources as $idx => $source) {
                        $effectiveAssetType = $hasExplicitAssetType
                            ? $assetType
                            : ($idx === 0 ? 'primary_image' : 'gallery_image');
                        $effectiveCollection = $hasExplicitAssetType
                            ? $collection
                            : ($idx === 0 ? 'primary_image' : 'gallery');

                        try {
                            [$localFilePath, $originalName] = $this->resolveSourceFile(
                                $source,
                                $extractedZipFiles,
                                $tempBatchDir.'/downloads',
                                $validator,
                                $settings
                            );

                            $altText = $row['alt_text'] !== '' ? $row['alt_text'] : (string) $product->name;

                            $result = $deduplicator->ingestFile(
                                $localFilePath,
                                $originalName,
                                [
                                    'title' => $product->name.' ('.strtoupper($sku).')',
                                    'alt_text' => $altText,
                                    'folder' => 'products',
                                    'uploaded_by' => $batch->uploaded_by,
                                    'vendor_id' => $batch->vendor_id,
                                    'expected_asset_type' => $effectiveAssetType,
                                ],
                                $settings
                            );

                            $this->linkAssetToProduct(
                                $product,
                                $result['asset'],
                                $effectiveAssetType,
                                $effectiveCollection,
                                $row['sort_order'] + $idx,
                                $altText
                            );

                            $rowHadSuccess = true;
                            if ($result['status'] === 'REUSED_EXISTING') {
                                $rowHadReuse = true;
                            }
                        } catch (ValidationException $ve) {
                            $msg = implode('; ', collect($ve->errors())->flatten()->all());
                            $rowFailedSources[] = "{$source}: {$msg}";
                        } catch (\Throwable $te) {
                            $rowFailedSources[] = "{$source}: ".$te->getMessage();
                        }
                    }

                    if ($rowFailedSources !== []) {
                        $failedCount++;
                        $failures[] = [
                            'row_number' => $rowNum,
                            'sku' => $sku,
                            'asset_type' => $assetType,
                            'asset_sources' => $rawSources,
                            'failure_reason' => implode(' | ', $rowFailedSources),
                        ];
                    } else {
                        if ($rowHadSuccess) {
                            $successCount++;
                        }
                        if ($rowHadReuse) {
                            $reusedCount++;
                        }
                    }
                } catch (ValidationException $ve) {
                    $failedCount++;
                    $failures[] = [
                        'row_number' => $rowNum,
                        'sku' => $sku,
                        'asset_type' => $assetType,
                        'asset_sources' => $rawSources,
                        'failure_reason' => implode('; ', collect($ve->errors())->flatten()->all()),
                    ];
                } catch (\Throwable $e) {
                    $failedCount++;
                    $failures[] = [
                        'row_number' => $rowNum,
                        'sku' => $sku,
                        'asset_type' => $assetType,
                        'asset_sources' => $rawSources,
                        'failure_reason' => $e->getMessage(),
                    ];
                }

                $batch->update([
                    'processed_rows' => $processedRows,
                    'success_count' => $successCount,
                    'reused_count' => $reusedCount,
                    'failed_count' => $failedCount,
                ]);
            }

            $errorReportPath = null;
            if ($failures !== []) {
                $errorReportPath = "error-reports/error_report_{$batch->id}.xlsx";
                Excel::store(new BulkAssetErrorReportExport($failures), $errorReportPath, 'local');
            }

            $finalStatus = match (true) {
                $failedCount === 0 => 'completed',
                $successCount > 0 => 'completed_with_errors',
                default => 'failed',
            };

            $batch->update([
                'processed_rows' => $processedRows,
                'success_count' => $successCount,
                'reused_count' => $reusedCount,
                'failed_count' => $failedCount,
                'status' => $finalStatus,
                'error_report_path' => $errorReportPath,
                'error_summary' => $failures !== [] ? ($failures[0]['failure_reason'] ?? null) : null,
                'completed_at' => now(),
            ]);
        } catch (ValidationException $e) {
            $reason = implode('; ', collect($e->errors())->flatten()->all());
            $batch->update([
                'status' => 'failed',
                'error_summary' => $reason,
                'completed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $batch->update([
                'status' => 'failed',
                'error_summary' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        } finally {
            $zipExtractor->cleanup($tempBatchDir);
        }
    }

    /**
     * @param  array<string, string>  $extractedZipFiles
     * @return array{0: string, 1: string}
     *
     * @throws ValidationException
     */
    private function resolveSourceFile(
        string $source,
        array $extractedZipFiles,
        string $downloadDir,
        MediaValidationService $validator,
        MediaSetting $settings
    ): array {
        if (str_starts_with(strtolower($source), 'https://') || str_starts_with(strtolower($source), 'http://')) {
            $downloaded = $validator->downloadSafeExternalUrl($source, $downloadDir, $settings);

            return [$downloaded['local_path'], $downloaded['original_filename']];
        }

        $cleanKey = strtolower(ltrim(str_replace('\\', '/', $source), '/'));
        if (str_contains($cleanKey, '..')) {
            throw ValidationException::withMessages([
                'asset_sources' => "Blocked path traversal in asset source '{$source}'.",
            ]);
        }

        if (isset($extractedZipFiles[$cleanKey])) {
            return [$extractedZipFiles[$cleanKey], basename($extractedZipFiles[$cleanKey])];
        }

        $baseKey = strtolower(basename($cleanKey));
        if (isset($extractedZipFiles[$baseKey])) {
            return [$extractedZipFiles[$baseKey], basename($extractedZipFiles[$baseKey])];
        }

        $relStorage = ltrim(str_replace('\\', '/', $source), '/');
        if (str_starts_with($relStorage, 'storage/')) {
            $relStorage = substr($relStorage, strlen('storage/'));
        }

        if ($relStorage !== '' && Storage::disk('public')->exists($relStorage)) {
            $fullStoragePath = Storage::disk('public')->path($relStorage);

            return [$fullStoragePath, basename($fullStoragePath)];
        }

        // Fallback: match against existing Media Library assets (by relative path, last-2-segments, or filename)
        $segments = array_values(array_filter(explode('/', $cleanKey), fn (string $s): bool => $s !== ''));
        $lastTwoSegments = count($segments) >= 2
            ? implode('/', array_slice($segments, -2))
            : $baseKey;

        $mediaAsset = MediaAsset::query()
            ->whereRaw('LOWER(original_filename) = ?', [$cleanKey])
            ->orWhereRaw('LOWER(original_filename) LIKE ?', ['%/'.$lastTwoSegments])
            ->orWhereRaw('LOWER(original_filename) = ?', [$baseKey])
            ->first();

        if ($mediaAsset) {
            $media = $mediaAsset->getFirstMedia('default') ?? $mediaAsset->media()->first();
            $mediaPath = $media?->getPath() ?? '';
            if ($mediaPath !== '' && is_file($mediaPath)) {
                return [$mediaPath, $mediaAsset->original_filename ?: basename($mediaPath)];
            }
        }

        throw ValidationException::withMessages([
            'asset_sources' => "Asset file '{$source}' was not found in the uploaded ZIP archive, Media Library, or public storage.",
        ]);
    }

    private function linkAssetToProduct(
        Product $product,
        MediaAsset $asset,
        string $assetType,
        string $collection,
        int $sortOrder,
        string $altText
    ): void {
        $isPrimary = $assetType === 'primary_image';
        $effectiveCollection = $isPrimary ? 'primary_image' : $collection;

        // Attach via polymorphic mediables pivot (syncWithoutDetaching / replace primary cleanly)
        $product->attachMediaAsset($asset, $effectiveCollection, $sortOrder, replaceCollection: $isPrimary);

        // Keep existing ProductImage table in sync using the same relative public path (zero file duplication)
        $relPath = $asset->relativePublicPath();
        if ($relPath && $asset->isImage()) {
            if ($isPrimary) {
                ProductImage::query()
                    ->where('product_id', $product->id)
                    ->where('is_primary', true)
                    ->where('path', '!=', $relPath)
                    ->update(['is_primary' => false]);

                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'path' => $relPath],
                    [
                        'alt_text' => $altText,
                        'sort_order' => $sortOrder,
                        'is_primary' => true,
                    ]
                );
            } else {
                ProductImage::query()->firstOrCreate(
                    ['product_id' => $product->id, 'path' => $relPath],
                    [
                        'alt_text' => $altText,
                        'sort_order' => $sortOrder,
                        'is_primary' => ! ProductImage::query()->where('product_id', $product->id)->where('is_primary', true)->exists(),
                    ]
                );
            }
        }
    }
}
