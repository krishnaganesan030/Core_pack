<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BulkSheetReaderService
{
    private const REQUIRED_COLUMNS = ['sku', 'asset_sources'];

    /**
     * Parse and pre-flight validate a single-sheet .xlsx or .csv file.
     *
     * @return list<array{row_number: int, sku: string, asset_type: string, collection: string, asset_sources: string, alt_text: string, sort_order: int}>
     *
     * @throws ValidationException
     */
    public function parseAndValidateHeaders(string $sheetFilePath): array
    {
        if (! is_file($sheetFilePath) || ! is_readable($sheetFilePath)) {
            throw ValidationException::withMessages(['sheet' => 'Spreadsheet file could not be found or read.']);
        }

        try {
            $spreadsheet = IOFactory::load($sheetFilePath);
            $worksheet = $spreadsheet->getSheet(0);
            $rawRows = $worksheet->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'sheet' => 'Unable to parse spreadsheet file: '.$e->getMessage(),
            ]);
        }

        if (count($rawRows) < 2) {
            throw ValidationException::withMessages([
                'sheet' => 'The uploaded spreadsheet is empty — it must contain a header row and at least one data row.',
            ]);
        }

        $headerRowIndex = null;
        $headerRow = [];
        $maxScanRows = min(10, count($rawRows));

        for ($r = 0; $r < $maxScanRows; $r++) {
            $candidate = array_map(function (mixed $col): string {
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? (string) $col;

                return strtolower(trim($clean));
            }, is_array($rawRows[$r] ?? null) ? $rawRows[$r] : []);

            $hasSku = in_array('sku', $candidate, true);
            $hasSources = in_array('asset_sources', $candidate, true)
                || in_array('images', $candidate, true)
                || in_array('image', $candidate, true);

            if ($hasSku && $hasSources) {
                $headerRowIndex = $r;
                $headerRow = $candidate;
                break;
            }
        }

        if ($headerRowIndex === null) {
            $firstRow = array_map(function (mixed $col): string {
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? (string) $col;

                return strtolower(trim($clean));
            }, is_array($rawRows[0] ?? null) ? $rawRows[0] : []);

            $missing = [];
            if (! in_array('sku', $firstRow, true)) {
                $missing[] = 'sku';
            }
            if (! in_array('asset_sources', $firstRow, true) && ! in_array('images', $firstRow, true) && ! in_array('image', $firstRow, true)) {
                $missing[] = 'asset_sources';
            }

            throw ValidationException::withMessages([
                'sheet' => 'Missing required spreadsheet column(s): '.implode(', ', $missing).'. Required: sku, asset_sources (or images).',
            ]);
        }

        $colMap = array_flip(array_filter($headerRow, fn (string $h): bool => $h !== ''));
        $sourcesColKey = isset($colMap['asset_sources'])
            ? 'asset_sources'
            : (isset($colMap['images']) ? 'images' : 'image');
        $hasAssetTypeCol = isset($colMap['asset_type']);

        $parsedRows = [];
        $rowCount = count($rawRows);
        for ($i = $headerRowIndex + 1; $i < $rowCount; $i++) {
            $row = $rawRows[$i];
            if (! is_array($row)) {
                continue;
            }

            $allBlank = true;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $allBlank = false;
                    break;
                }
            }
            if ($allBlank) {
                continue;
            }

            $sku = trim((string) ($row[$colMap['sku']] ?? ''));
            $assetType = isset($colMap['asset_type']) ? strtolower(trim((string) ($row[$colMap['asset_type']] ?? ''))) : 'gallery_image';
            if ($assetType === '') {
                $assetType = 'gallery_image';
            }

            $defaultCollection = match ($assetType) {
                'primary_image' => 'primary_image',
                'product_video' => 'videos',
                default => 'gallery',
            };
            $collection = isset($colMap['collection']) && trim((string) ($row[$colMap['collection']] ?? '')) !== ''
                ? trim((string) $row[$colMap['collection']])
                : $defaultCollection;

            $assetSources = trim((string) ($row[$colMap[$sourcesColKey]] ?? ''));
            $altText = isset($colMap['alt_text']) ? trim((string) ($row[$colMap['alt_text']] ?? '')) : '';
            $rawSort = isset($colMap['sort_order']) ? trim((string) ($row[$colMap['sort_order']] ?? '')) : '';
            $sortOrder = is_numeric($rawSort) ? (int) $rawSort : 0;

            $parsedRow = [
                'row_number' => $i + 1,
                'sku' => $sku,
                'asset_type' => $assetType,
                'has_explicit_asset_type' => $hasAssetTypeCol,
                'collection' => $collection,
                'asset_sources' => $assetSources,
                'alt_text' => $altText,
                'sort_order' => $sortOrder,
            ];

            if (isset($colMap['product name']) || isset($colMap['product_title'])) {
                $name = trim((string) ($row[$colMap['product name'] ?? $colMap['product_title']] ?? ''));
                if ($name !== '') {
                    $priceRaw = isset($colMap['price']) ? trim((string) ($row[$colMap['price']] ?? '0')) : '0';
                    $priceMinor = (int) round(((float) preg_replace('/[^0-9.]/', '', $priceRaw)) * 100);
                    $parsedRow['product_data'] = [
                        'name' => $name,
                        'product_title' => isset($colMap['product_title']) ? trim((string) ($row[$colMap['product_title']] ?? $name)) : $name,
                        'slug' => isset($colMap['slug']) ? trim((string) ($row[$colMap['slug']] ?? '')) : '',
                        'price_minor' => max(0, $priceMinor),
                        'stock_quantity' => isset($colMap['stock_quantity']) && is_numeric($row[$colMap['stock_quantity']] ?? null) ? (int) $row[$colMap['stock_quantity']] : 0,
                        'low_stock_threshold' => isset($colMap['low_stock_threshold']) && is_numeric($row[$colMap['low_stock_threshold']] ?? null) ? (int) $row[$colMap['low_stock_threshold']] : 5,
                        'parent_category' => isset($colMap['parent_category']) ? trim((string) ($row[$colMap['parent_category']] ?? '')) : '',
                        'category' => isset($colMap['category']) ? trim((string) ($row[$colMap['category']] ?? '')) : '',
                        'short_description' => isset($colMap['short_description']) ? trim((string) ($row[$colMap['short_description']] ?? '')) : null,
                        'description' => isset($colMap['product_description']) ? trim((string) ($row[$colMap['product_description']] ?? '')) : null,
                        'status' => isset($colMap['status']) && trim((string) ($row[$colMap['status']] ?? '')) !== '' ? strtolower(trim((string) $row[$colMap['status']])) : 'active',
                        'is_featured' => filter_var($row[$colMap['is_featured'] ?? -1] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'is_new_arrival' => filter_var($row[$colMap['is_new_arrival'] ?? -1] ?? false, FILTER_VALIDATE_BOOLEAN),
                    ];
                }
            }

            $parsedRows[] = $parsedRow;
        }

        if ($parsedRows === []) {
            throw ValidationException::withMessages([
                'sheet' => 'The uploaded spreadsheet contains headers but zero non-empty data rows.',
            ]);
        }

        return $parsedRows;
    }
}
