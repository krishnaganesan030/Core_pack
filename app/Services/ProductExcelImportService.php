<?php

namespace App\Services;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class ProductExcelImportService
{
    /** @var array<string, string> Normalized column aliases */
    private const COLUMN_MAP = [
        'product name' => 'name',
        'product_name' => 'name',
        'name' => 'name',
        'price' => 'price',
        'sku' => 'sku',
        'stock_quantity' => 'stock_quantity',
        'stock quantity' => 'stock_quantity',
        'parent_category' => 'parent_category',
        'parent category' => 'parent_category',
        'category' => 'category',
        'child_category' => 'category',
        'child category' => 'category',
        'short_description' => 'short_description',
        'short description' => 'short_description',
        'product_title' => 'product_title',
        'product title' => 'product_title',
        'product_description' => 'product_description',
        'product description' => 'product_description',
        'product_specifications' => 'product_specifications',
        'product specifications' => 'product_specifications',
        'specifications' => 'product_specifications',
        'is_featured' => 'is_featured',
        'is featured' => 'is_featured',
        'is_new_arrival' => 'is_new_arrival',
        'is new arrival' => 'is_new_arrival',
        'is_popular' => 'is_popular',
        'is popular' => 'is_popular',
        'popular' => 'is_popular',
        'status' => 'status',
        'publish' => 'status',
        'publisg' => 'status',
        'published' => 'status',
        'is_published' => 'status',
        'is published' => 'status',
        'active' => 'status',
        'is_active' => 'status',
        'is active' => 'status',
        'publication_status' => 'status',
        'publication status' => 'status',
        'image_1' => 'image_1',
        'image 1' => 'image_1',
        'image1' => 'image_1',
        'image_2' => 'image_2',
        'image 2' => 'image_2',
        'image2' => 'image_2',
        'image_3' => 'image_3',
        'image 3' => 'image_3',
        'image3' => 'image_3',
        'image_4' => 'image_4',
        'image 4' => 'image_4',
        'image4' => 'image_4',
        'image_5' => 'image_5',
        'image 5' => 'image_5',
        'image5' => 'image_5',
        'photo' => 'image_1',
        'photo_1' => 'image_1',
        'photo 1' => 'image_1',
        'image' => 'image_1',
        'images' => 'image_1',
        'product_image' => 'image_1',
        'product image' => 'image_1',
        'product_images' => 'image_1',
        'product images' => 'image_1',
        'low_stock_threshold' => 'low_stock_threshold',
        'low stock threshold' => 'low_stock_threshold',
        'slug' => 'slug',
    ];

    /**
     * Parse the Excel (.xlsx) file and return normalized raw rows.
     *
     * @return array{header: array<int, string>, rows: array<int, array<string, mixed>>}
     */
    public function parseExcelFile(string $filePath): array
    {
        if (! file_exists($filePath) || ! is_readable($filePath)) {
            throw new \InvalidArgumentException("The Excel file at [{$filePath}] cannot be read.");
        }

        $isZip = false;
        $fh = @fopen($filePath, 'rb');
        if ($fh) {
            $bytes = fread($fh, 4);
            fclose($fh);
            if ($bytes === "PK\x03\x04") {
                $isZip = true;
            }
        }

        $reader = $isZip ? new XlsxReader : new CsvReader;
        $reader->open($filePath);

        $header = null;
        $mappedHeader = [];
        $rows = [];
        $rowNumber = 1;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = $row->toArray();

                if ($header === null) {
                    // Check if this row is an instruction / hint row or empty row
                    $hasEssentialColumn = false;
                    foreach ($cells as $colName) {
                        $key = strtolower(trim((string) $colName));
                        $mapped = self::COLUMN_MAP[$key] ?? '';
                        if (in_array($mapped, ['name', 'sku', 'price'])) {
                            $hasEssentialColumn = true;
                            break;
                        }
                    }

                    // If it does not contain essential column names (e.g. instruction row like "Don't use pipeline symbol..."), skip it
                    if (! $hasEssentialColumn) {
                        $rowNumber++;

                        continue;
                    }

                    $header = $cells;
                    foreach ($cells as $index => $colName) {
                        $key = strtolower(trim((string) $colName));
                        $mappedHeader[$index] = self::COLUMN_MAP[$key] ?? Str::snake($key);
                    }
                    $rowNumber++;

                    continue;
                }

                // Skip entirely empty rows
                $nonEmptyCells = array_filter($cells, fn ($c) => $c !== null && trim((string) $c) !== '');
                if (empty($nonEmptyCells)) {
                    $rowNumber++;

                    continue;
                }

                $rowData = [];
                foreach ($cells as $index => $value) {
                    $prop = $mappedHeader[$index] ?? "col_{$index}";
                    $rowData[$prop] = is_string($value) ? trim($value) : $value;
                }

                // Reject/skip instruction rows, hints, or stray rows with no product identifiers
                $rawSku = trim((string) ($rowData['sku'] ?? ''));
                $rawName = trim((string) ($rowData['name'] ?? $rowData['product_title'] ?? ''));

                if ($rawSku === '' && $rawName === '') {
                    // Stray row without SKU or Product Name (e.g. leftover notes or stray numbers)
                    $rowNumber++;

                    continue;
                }

                // Check for explicit hint / instruction keywords in SKU or Name
                $combinedCheck = strtolower($rawSku.' '.$rawName);
                if (str_starts_with($combinedCheck, 'hint') ||
                    str_starts_with($combinedCheck, 'note') ||
                    str_starts_with($combinedCheck, 'instruction') ||
                    str_starts_with($combinedCheck, 'don\'t') ||
                    str_starts_with($combinedCheck, 'dont') ||
                    str_starts_with($combinedCheck, 'do not') ||
                    str_starts_with($combinedCheck, 'example') ||
                    str_starts_with($combinedCheck, 'guideline')) {
                    $rowNumber++;

                    continue;
                }

                $rowData['_row_number'] = $rowNumber;
                $rows[] = $rowData;
                $rowNumber++;
            }

            break; // Process the first sheet
        }

        $reader->close();

        return [
            'header' => $header ?? [],
            'rows' => $rows,
        ];
    }

    /**
     * Preview and validate the product Excel file before committing to DB.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function preview(string $filePath, array $options = []): array
    {
        $parsed = $this->parseExcelFile($filePath);
        $rawRows = $parsed['rows'];

        $imageRoots = $this->resolveImageRoots($options['image_root'] ?? null);
        $imageRoot = $imageRoots[0] ?? null;
        $imageRootExists = ! empty($imageRoots);

        $validRows = [];
        $invalidRows = [];
        $duplicateSkus = [];
        $seenSkus = [];

        // Check duplicate SKUs in file
        foreach ($rawRows as $r) {
            $sku = (string) ($r['sku'] ?? '');
            if ($sku !== '') {
                if (isset($seenSkus[$sku])) {
                    $duplicateSkus[$sku] = ($duplicateSkus[$sku] ?? 1) + 1;
                } else {
                    $seenSkus[$sku] = 1;
                }
            }
        }

        // Existing SKUs and products in DB
        $existingProducts = Product::query()
            ->with(['category'])
            ->whereIn('sku', array_keys($seenSkus))
            ->get()
            ->keyBy('sku');

        // Category discovery
        $categoryPairs = [];
        foreach ($rawRows as $r) {
            $parent = trim((string) ($r['parent_category'] ?? ''));
            $child = trim((string) ($r['category'] ?? ''));
            if ($parent !== '' && $child !== '') {
                $categoryPairs["{$parent}___{$child}"] = [
                    'parent' => $parent,
                    'child' => $child,
                ];
            }
        }

        $categoryAnalysis = $this->analyzeCategories($categoryPairs);

        $missingImages = [];
        $flaggedMismatches = [];
        $totalImagesReferenced = 0;
        $foundImagesCount = 0;

        foreach ($rawRows as $row) {
            $rowErrors = [];
            $rowNumber = $row['_row_number'];
            $sku = (string) ($row['sku'] ?? '');
            $name = trim((string) ($row['name'] ?? ''));
            $productTitle = trim((string) ($row['product_title'] ?? ''));
            if ($name === '' && $productTitle !== '') {
                $name = $productTitle;
            }
            if ($productTitle === '' && $name !== '') {
                $productTitle = $name;
            }
            $price = $row['Price'] ?? $row['price'] ?? null;
            $cleanPrice = is_string($price) ? str_replace([',', ' '], '', trim($price)) : $price;
            $parentCat = (string) ($row['parent_category'] ?? '');
            $childCat = (string) ($row['category'] ?? '');

            if ($sku === '') {
                $rowErrors[] = 'SKU is required.';
            }

            if ($name === '') {
                $rowErrors[] = 'Product Name is required.';
            }

            if ($cleanPrice !== null && $cleanPrice !== '' && (! is_numeric($cleanPrice) || (float) $cleanPrice < 0)) {
                $rowErrors[] = 'Price must be a valid positive number.';
            }

            if ($parentCat === '') {
                $rowErrors[] = 'Parent Category is required.';
            }

            if ($childCat === '') {
                $rowErrors[] = 'Category (Child Category) is required.';
            }

            // Image validation and mismatch checks
            $rowImages = $this->extractRowImages($row);
            $totalImagesReferenced += count($rowImages);

            foreach ($rowImages as $col => $imgPath) {
                $mismatchReason = $this->detectImageMismatch($imgPath, $parentCat, $childCat);

                if ($mismatchReason !== null) {
                    $flaggedMismatches[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'product_name' => $name,
                        'column' => $col,
                        'path' => $imgPath,
                        'parent_category' => $parentCat,
                        'child_category' => $childCat,
                        'reason' => $mismatchReason,
                    ];
                }

                $colIdx = (int) str_replace(['image_', 'image', 'photo_'], '', $col);
                if ($colIdx <= 0) {
                    $colIdx = 1;
                }

                $locatedSource = $this->locateSourceImage($imgPath, $imageRoots, $sku, $colIdx);
                if ($locatedSource !== null) {
                    $foundImagesCount++;
                } else {
                    $missingImages[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'column' => $col,
                        'path' => $imgPath,
                        'reason' => 'Image file not found on server.',
                    ];
                }
            }

            $isPopular = $this->normalizeBoolean($row['is_popular'] ?? $row['popular'] ?? null, false);
            $isFeatured = $this->normalizeBoolean($row['is_featured'] ?? null, false);
            $isNewArrival = $this->normalizeBoolean($row['is_new_arrival'] ?? null, false);
            $rowStatus = $this->normalizeStatus($row['status'] ?? $row['publish'] ?? $row['publisg'] ?? $row['published'] ?? $row['is_published'] ?? $row['active'] ?? $row['is_active'] ?? null, 'active');
            $stockQuantity = isset($row['stock_quantity']) && is_numeric($row['stock_quantity']) ? (int) $row['stock_quantity'] : 0;
            $lowStockThreshold = isset($row['low_stock_threshold']) && is_numeric($row['low_stock_threshold']) ? (int) $row['low_stock_threshold'] : 5;

            $existing = $existingProducts->get($sku);
            $isNew = ($existing === null);

            $changes = [];
            if ($existing) {
                $existingPrice = round($existing->price_minor / 100, 2);
                $newPrice = (float) ($cleanPrice ?? 0);
                if (abs($existingPrice - $newPrice) > 0.001) {
                    $changes[] = [
                        'field' => 'price',
                        'label' => 'Price',
                        'from' => '₹'.number_format($existingPrice, 2),
                        'to' => '₹'.number_format($newPrice, 2),
                    ];
                }

                if (strtolower((string) $existing->status) !== strtolower((string) $rowStatus)) {
                    $changes[] = [
                        'field' => 'status',
                        'label' => 'Status',
                        'from' => ucfirst($existing->status),
                        'to' => ucfirst($rowStatus),
                    ];
                }

                $existingPopular = (bool) ($existing->is_best_seller || $existing->is_trending);
                if ($existingPopular !== (bool) $isPopular) {
                    $changes[] = [
                        'field' => 'is_popular',
                        'label' => 'Popular',
                        'from' => $existingPopular ? '1 (Yes)' : '0 (No)',
                        'to' => $isPopular ? '1 (Yes)' : '0 (No)',
                    ];
                }

                if (filled($productTitle) && trim((string) $existing->product_title) !== trim((string) $productTitle)) {
                    $changes[] = [
                        'field' => 'product_title',
                        'label' => 'Title',
                        'from' => $existing->product_title ?: '(empty)',
                        'to' => $productTitle,
                    ];
                }

                if (filled($name) && trim((string) $existing->name) !== trim((string) $name)) {
                    $changes[] = [
                        'field' => 'name',
                        'label' => 'Name',
                        'from' => $existing->name,
                        'to' => $name,
                    ];
                }

                if ((int) $existing->stock_quantity !== $stockQuantity) {
                    $changes[] = [
                        'field' => 'stock_quantity',
                        'label' => 'Stock',
                        'from' => (string) $existing->stock_quantity,
                        'to' => (string) $stockQuantity,
                    ];
                }

                if ((bool) $existing->is_featured !== (bool) $isFeatured) {
                    $changes[] = [
                        'field' => 'is_featured',
                        'label' => 'Featured',
                        'from' => $existing->is_featured ? '1 (Yes)' : '0 (No)',
                        'to' => $isFeatured ? '1 (Yes)' : '0 (No)',
                    ];
                }

                if ((bool) $existing->is_new_arrival !== (bool) $isNewArrival) {
                    $changes[] = [
                        'field' => 'is_new_arrival',
                        'label' => 'New Arrival',
                        'from' => $existing->is_new_arrival ? '1 (Yes)' : '0 (No)',
                        'to' => $isNewArrival ? '1 (Yes)' : '0 (No)',
                    ];
                }

                $existingCategory = $existing->category?->name;
                if ($existingCategory && strtolower(trim((string) $existingCategory)) !== strtolower(trim((string) $childCat))) {
                    $changes[] = [
                        'field' => 'category',
                        'label' => 'Category',
                        'from' => $existingCategory,
                        'to' => $childCat,
                    ];
                }
            }

            if (empty($rowErrors)) {
                $validRows[] = [
                    'row_number' => $rowNumber,
                    'sku' => $sku,
                    'name' => $name,
                    'product_title' => $productTitle,
                    'price' => (float) ($cleanPrice ?? 0),
                    'parent_category' => $parentCat,
                    'child_category' => $childCat,
                    'stock_quantity' => $stockQuantity,
                    'low_stock_threshold' => $lowStockThreshold,
                    'is_new' => $isNew,
                    'status' => $rowStatus,
                    'is_popular' => $isPopular,
                    'is_featured' => $isFeatured,
                    'is_new_arrival' => $isNewArrival,
                    'has_changes' => count($changes) > 0,
                    'changes' => $changes,
                    'image_count' => count($rowImages),
                    'has_image_mismatch' => collect($flaggedMismatches)->contains('row', $rowNumber),
                ];
            } else {
                $invalidRows[] = [
                    'row_number' => $rowNumber,
                    'sku' => $sku,
                    'name' => $name,
                    'errors' => $rowErrors,
                ];
            }
        }

        $changedRows = collect($validRows)->filter(fn ($r) => ! $r['is_new'] && $r['has_changes'])->values();
        $newRows = collect($validRows)->filter(fn ($r) => $r['is_new'])->values();
        $unchangedRows = collect($validRows)->filter(fn ($r) => ! $r['is_new'] && ! $r['has_changes'])->values();

        $prioritizedRows = $changedRows->concat($newRows)->concat($unchangedRows)->values();

        return [
            'total_rows' => count($rawRows),
            'valid_rows_count' => count($validRows),
            'invalid_rows_count' => count($invalidRows),
            'new_products_count' => $newRows->count(),
            'existing_products_count' => $changedRows->count() + $unchangedRows->count(),
            'changed_products_count' => $changedRows->count(),
            'unchanged_products_count' => $unchangedRows->count(),
            'duplicate_skus' => array_keys($duplicateSkus),
            'category_analysis' => $categoryAnalysis,
            'image_analysis' => [
                'image_root' => $imageRoot,
                'image_root_configured' => $imageRoot !== null && $imageRoot !== '',
                'image_root_exists' => $imageRootExists,
                'total_images_referenced' => $totalImagesReferenced,
                'found_images_count' => $foundImagesCount,
                'missing_images_count' => count($missingImages),
                'missing_images' => $missingImages,
                'flagged_mismatches_count' => count($flaggedMismatches),
                'flagged_mismatches' => $flaggedMismatches,
            ],
            'valid_sample' => $prioritizedRows->slice(0, 50)->all(),
            'all_valid_rows' => $prioritizedRows->all(),
            'changed_sample' => $changedRows->all(),
            'invalid_rows' => $invalidRows,
            'can_import' => count($validRows) > 0,
        ];
    }

    /**
     * Execute the Excel import with safety policies and database transaction.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function import(string $filePath, array $options = []): array
    {
        $createMissingCategories = (bool) ($options['create_missing_categories'] ?? true);
        $updateExisting = (bool) ($options['update_existing_products'] ?? true);
        $approvedMismatchSkus = (array) ($options['approved_mismatch_skus'] ?? []);
        $skipInvalidRows = (bool) ($options['skip_invalid_rows'] ?? true);
        $imageRoots = $this->resolveImageRoots($options['image_root'] ?? null);
        $imageRoot = $imageRoots[0] ?? null;
        $imageRootExists = ! empty($imageRoots);

        $parsed = $this->parseExcelFile($filePath);
        $rawRows = $parsed['rows'];

        $importedProducts = [];
        $updatedProducts = [];
        $skippedRows = [];
        $failedRows = [];
        $migratedImages = [];
        $missingImages = [];
        $flaggedImagesSkipped = [];
        $createdCategories = [];

        DB::beginTransaction();

        try {
            // Category lookup caches
            $parentCategoryCache = [];
            $childCategoryCache = [];

            foreach ($rawRows as $row) {
                $rowNumber = $row['_row_number'];
                $sku = trim((string) ($row['sku'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                $productTitle = trim((string) ($row['product_title'] ?? ''));
                if ($name === '' && $productTitle !== '') {
                    $name = $productTitle;
                }
                if ($productTitle === '' && $name !== '') {
                    $productTitle = $name;
                }
                $price = $row['Price'] ?? $row['price'] ?? null;
                $cleanPrice = is_string($price) ? str_replace([',', ' '], '', trim($price)) : $price;
                $parentName = trim((string) ($row['parent_category'] ?? ''));
                $childName = trim((string) ($row['category'] ?? ''));

                // Basic validation
                if ($sku === '' || $name === '' || $parentName === '' || $childName === '' || ($cleanPrice !== null && $cleanPrice !== '' && ! is_numeric($cleanPrice))) {
                    $failedRows[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'reason' => 'Missing or invalid required fields (SKU, Name, or Categories).',
                    ];
                    if (! $skipInvalidRows) {
                        throw new \RuntimeException("Validation failed at row {$rowNumber} for SKU: {$sku}");
                    }

                    continue;
                }

                // Resolve parent category
                $parentCategory = $this->resolveParentCategory($parentName, $createMissingCategories, $parentCategoryCache, $createdCategories);
                if (! $parentCategory) {
                    $failedRows[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'reason' => "Parent category [{$parentName}] could not be resolved and auto-creation is disabled.",
                    ];

                    continue;
                }

                // Resolve child category
                $childCategory = $this->resolveChildCategory($childName, $parentCategory, $createMissingCategories, $childCategoryCache, $createdCategories);
                if (! $childCategory) {
                    $failedRows[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'reason' => "Child category [{$childName}] could not be resolved under [{$parentName}].",
                    ];

                    continue;
                }

                // Check existing product by SKU first, then by slug
                $existingProduct = Product::query()->where('sku', $sku)->first();

                $targetSlug = ! empty($row['slug'])
                    ? Str::slug($row['slug'])
                    : ($existingProduct?->slug ?? Str::slug($name.'-'.$sku));

                if (! $existingProduct && ! empty($targetSlug)) {
                    $productBySlug = Product::query()->where('slug', $targetSlug)->first();
                    if ($productBySlug) {
                        $existingProduct = $productBySlug;
                    }
                }

                if ($existingProduct && ! $updateExisting) {
                    $skippedRows[] = [
                        'row' => $rowNumber,
                        'sku' => $sku,
                        'reason' => 'Product already exists and update policy is disabled.',
                    ];

                    continue;
                }

                // Product data mapping
                $priceMinor = ($cleanPrice !== null && $cleanPrice !== '' && is_numeric($cleanPrice))
                    ? (int) round((float) $cleanPrice * 100)
                    : ($existingProduct?->price_minor ?? 0);
                $stockQuantity = isset($row['stock_quantity']) && is_numeric($row['stock_quantity'])
                    ? (int) $row['stock_quantity']
                    : ($existingProduct?->stock_quantity ?? 0);
                $lowStockThreshold = isset($row['low_stock_threshold']) && is_numeric($row['low_stock_threshold'])
                    ? (int) $row['low_stock_threshold']
                    : ($existingProduct?->low_stock_threshold ?? 10);

                if ($existingProduct) {
                    if ($targetSlug !== $existingProduct->slug) {
                        $slugConflict = Product::query()->where('slug', $targetSlug)->where('id', '!=', $existingProduct->id)->exists();
                        $slug = $slugConflict ? $existingProduct->slug : $targetSlug;
                    } else {
                        $slug = $existingProduct->slug;
                    }
                } else {
                    $slug = $targetSlug;
                    $baseSlug = $slug;
                    $counter = 1;
                    while (Product::query()->where('slug', $slug)->exists()) {
                        $slug = $baseSlug.'-'.$counter;
                        $counter++;
                    }
                }

                // Specifications
                $specifications = $this->parseSpecifications($row['product_specifications'] ?? $row['specifications'] ?? null);

                $isFeatured = $this->normalizeBoolean($row['is_featured'] ?? null, false);
                $isNewArrival = $this->normalizeBoolean($row['is_new_arrival'] ?? null, false);
                $isPopularVal = $row['is_popular'] ?? $row['popular'] ?? null;
                $isPopular = $this->normalizeBoolean($isPopularVal, false);

                $rawStatus = $row['status'] ?? $row['publish'] ?? $row['publisg'] ?? $row['published'] ?? $row['is_published'] ?? $row['active'] ?? $row['is_active'] ?? null;
                $status = $this->normalizeStatus($rawStatus, 'active');

                $productData = [
                    'category_id' => $childCategory->id,
                    'name' => $name,
                    'product_title' => $productTitle,
                    'slug' => $slug,
                    'sku' => $sku,
                    'price_minor' => $priceMinor,
                    'currency' => 'INR',
                    'stock_quantity' => $stockQuantity,
                    'low_stock_threshold' => $lowStockThreshold,
                    'short_description' => ! empty($row['short_description']) ? (string) $row['short_description'] : null,
                    'description' => ! empty($row['product_description']) ? (string) $row['product_description'] : null,
                    'specifications' => $specifications,
                    'is_featured' => $isFeatured,
                    'is_new_arrival' => $isNewArrival,
                    'is_trending' => $isPopular,
                    'is_best_seller' => $isPopular,
                    'is_popular' => $isPopular,
                    'is_active' => ($status === 'active'),
                    'status' => $status,
                ];

                $previousStock = $existingProduct?->stock_quantity ?? 0;
                $changedFields = [];

                if ($existingProduct) {
                    foreach ($productData as $field => $newValue) {
                        $currentValue = $existingProduct->getAttribute($field);

                        if ($field === 'specifications') {
                            $curSpecs = is_array($currentValue) ? $currentValue : [];
                            $newSpecs = is_array($newValue) ? $newValue : [];
                            ksort($curSpecs);
                            ksort($newSpecs);

                            if (json_encode($curSpecs) !== json_encode($newSpecs)) {
                                $changedFields[$field] = $newValue;
                            }

                            continue;
                        }

                        if (in_array($field, ['is_featured', 'is_new_arrival', 'is_trending', 'is_best_seller'], true)) {
                            if ((bool) $currentValue !== (bool) $newValue) {
                                $changedFields[$field] = $newValue;
                            }

                            continue;
                        }

                        if (in_array($field, ['price_minor', 'stock_quantity', 'low_stock_threshold', 'category_id'], true)) {
                            if ((int) $currentValue !== (int) $newValue) {
                                $changedFields[$field] = $newValue;
                            }

                            continue;
                        }

                        if ((string) ($currentValue ?? '') !== (string) ($newValue ?? '')) {
                            $changedFields[$field] = $newValue;
                        }
                    }

                    if (! empty($changedFields)) {
                        $existingProduct->update($changedFields);
                        $updatedProducts[] = $sku;
                    }
                    $product = $existingProduct;
                } else {
                    $product = Product::query()->create($productData);
                    $importedProducts[] = $sku;
                }

                // Record stock movement only if stock quantity changed or newly created
                $delta = $stockQuantity - $previousStock;
                if ($delta !== 0 && (! $existingProduct || isset($changedFields['stock_quantity']))) {
                    InventoryMovement::query()->create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'quantity_delta' => $delta,
                        'quantity_after' => $stockQuantity,
                        'reason' => $delta > 0 ? 'stock_received' : 'stock_correction',
                        'reference' => 'Excel product import ('.$sku.')',
                    ]);
                }

                // Image migration
                $rowImages = $this->extractRowImages($row);

                if (! empty($rowImages)) {
                    // Remove old product images so only the new images from Excel are assigned
                    ProductImage::query()->where('product_id', $product->id)->delete();

                    $sortOrder = 1;
                    foreach ($rowImages as $col => $imgPath) {
                        $colIdx = (int) str_replace(['image_', 'image', 'photo_'], '', $col);
                        if ($colIdx <= 0) {
                            $colIdx = $sortOrder;
                        }

                        $mismatch = $this->detectImageMismatch($imgPath, $parentName, $childName);

                        if ($mismatch !== null) {
                            $flaggedImagesSkipped[] = [
                                'row' => $rowNumber,
                                'sku' => $sku,
                                'column' => $col,
                                'path' => $imgPath,
                                'reason' => $mismatch,
                            ];
                        }

                        $migratedPath = $this->migrateSingleImage($imgPath, $product, $imageRoot, $parentName, $childName, $colIdx);

                        if ($migratedPath !== null) {
                            // Associate with ProductImage
                            ProductImage::query()->updateOrCreate(
                                [
                                    'product_id' => $product->id,
                                    'path' => $migratedPath,
                                ],
                                [
                                    'alt_text' => $product->name,
                                    'sort_order' => $sortOrder,
                                    'is_primary' => ($sortOrder === 1),
                                ]
                            );

                            $migratedImages[] = [
                                'sku' => $sku,
                                'path' => $migratedPath,
                                'original' => $imgPath,
                            ];

                            $sortOrder++;
                        } else {
                            $missingImages[] = [
                                'row' => $rowNumber,
                                'sku' => $sku,
                                'column' => $col,
                                'path' => $imgPath,
                                'reason' => 'File not found or invalid image format on server.',
                            ];
                        }
                    }
                }
            }

            DB::commit();

            return [
                'success' => true,
                'total_processed' => count($rawRows),
                'imported_count' => count($importedProducts),
                'updated_count' => count($updatedProducts),
                'skipped_count' => count($skippedRows),
                'failed_count' => count($failedRows),
                'migrated_images_count' => count($migratedImages),
                'missing_images_count' => count($missingImages),
                'flagged_images_skipped_count' => count($flaggedImagesSkipped),
                'created_categories' => array_values(array_unique($createdCategories)),
                'missing_images' => $missingImages,
                'flagged_images_skipped' => $flaggedImagesSkipped,
                'failed_rows' => $failedRows,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Excel product import failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'total_processed' => 0,
                'imported_count' => 0,
                'updated_count' => 0,
                'skipped_count' => 0,
                'failed_count' => count($rawRows),
                'migrated_images_count' => 0,
                'missing_images_count' => 0,
                'flagged_images_skipped_count' => 0,
                'created_categories' => [],
                'missing_images' => [],
                'flagged_images_skipped' => [],
                'failed_rows' => [
                    [
                        'row' => 0,
                        'sku' => 'N/A',
                        'reason' => 'Import failed: '.$e->getMessage(),
                    ],
                ],
            ];
        }
    }

    /**
     * Safely migrate a single image from the server image root to public disk.
     */
    public function migrateSingleImage(string $relativePath, Product $product, ?string $imageRoot = null, ?string $parentCategory = null, ?string $childCategory = null, int $imageIndex = 1): ?string
    {
        $cleanPath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            return null;
        }

        $disk = config('products.import_disk', 'public');
        $allowedExtensions = config('products.allowed_image_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);

        // Remote HTTP/HTTPS URL
        if (str_starts_with($cleanPath, 'http://') || str_starts_with($cleanPath, 'https://')) {
            try {
                $ext = strtolower(pathinfo(parse_url($cleanPath, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) ?: 'jpg';
                if (! in_array($ext, $allowedExtensions, true)) {
                    $ext = 'jpg';
                }
                $base = Str::slug(pathinfo(parse_url($cleanPath, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) ?: 'product-image');
                $targetRelativePath = 'products/'.$product->sku.'/'.$base.'.'.$ext;

                $contents = @file_get_contents($cleanPath);
                if ($contents !== false && strlen($contents) > 0) {
                    Storage::disk($disk)->put($targetRelativePath, $contents);

                    return $targetRelativePath;
                }
            } catch (\Throwable) {
                // proceed to local lookup / fallback
            }
        }

        // Locate local file across candidate roots
        $roots = $this->resolveImageRoots($imageRoot);
        $realSource = $this->locateSourceImage($cleanPath, $roots, $product->sku, $imageIndex);

        if (! $realSource || ! is_file($realSource)) {
            return null;
        }

        if (! $realSource || ! is_file($realSource)) {
            return null;
        }

        $extension = strtolower(pathinfo($realSource, PATHINFO_EXTENSION)) ?: 'jpg';
        if (! in_array($extension, $allowedExtensions, true)) {
            $extension = 'jpg';
        }

        $baseName = pathinfo($cleanPath, PATHINFO_FILENAME);
        if ($baseName === '' || $baseName === '.') {
            $baseName = pathinfo($realSource, PATHINFO_FILENAME);
        }
        $filename = Str::slug($baseName).'.'.$extension;
        $targetDir = 'products/'.$product->sku;
        $targetRelativePath = $targetDir.'/'.$filename;

        if (Storage::disk($disk)->exists($targetRelativePath)) {
            if (Storage::disk($disk)->size($targetRelativePath) === filesize($realSource)) {
                return $targetRelativePath;
            }
            $filename = Str::slug($baseName).'-'.substr(md5_file($realSource), 0, 6).'.'.$extension;
            $targetRelativePath = $targetDir.'/'.$filename;
        }

        $stream = fopen($realSource, 'rb');
        if ($stream === false) {
            return null;
        }

        Storage::disk($disk)->put($targetRelativePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $targetRelativePath;
    }

    /**
     * Detect semantic image path mismatch (e.g. watch with /Earrings/ path).
     */
    public function detectImageMismatch(string $imagePath, string $parentCategory, string $childCategory): ?string
    {
        $normalizedPath = strtolower(str_replace('\\', '/', $imagePath));
        $parentLower = strtolower($parentCategory);
        $childLower = strtolower($childCategory);

        $categoryKeywords = [
            'earrings' => 'Earrings',
            'necklace' => 'Necklace',
            'watch' => 'Watches',
            'handbag' => 'Handbag',
            'wallet' => 'Wallet',
            'belt' => 'Belt',
            'scrunchie' => 'Hair Accessories',
            'claw' => 'Hair Claw Clips',
            'beanie' => 'Winter Accessories',
            'glove' => 'Gloves',
        ];

        foreach ($categoryKeywords as $keyword => $categoryLabel) {
            if (str_contains($normalizedPath, $keyword)) {
                // If path mentions earrings but product is NOT in earrings / jewellery
                if ($keyword === 'earrings' && ! str_contains($parentLower, 'earring') && ! str_contains($childLower, 'earring') && ! str_contains($parentLower, 'jewel')) {
                    return "Image path points to an [{$categoryLabel}] directory, but the product is categorized under [{$parentCategory} > {$childCategory}].";
                }

                if ($keyword === 'watch' && ! str_contains($parentLower, 'watch') && ! str_contains($childLower, 'watch')) {
                    return "Image path points to a [{$categoryLabel}] directory, but the product is categorized under [{$parentCategory} > {$childCategory}].";
                }

                if ($keyword === 'handbag' && ! str_contains($parentLower, 'handbag') && ! str_contains($childLower, 'handbag')) {
                    return "Image path points to a [{$categoryLabel}] directory, but the product is categorized under [{$parentCategory} > {$childCategory}].";
                }
            }
        }

        return null;
    }

    /**
     * Resolve Parent Category by name (case-insensitive, singular/plural slug).
     *
     * @param  array<string, Category>  $cache
     * @param  array<int, string>  $createdCategories
     */
    private function resolveParentCategory(string $name, bool $createMissing, array &$cache, array &$createdCategories): ?Category
    {
        $key = strtolower(trim($name));
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $displayName = match ($key) {
            'handbag', 'handbags' => 'Handbags',
            'watch', 'watches' => 'Watches',
            'jewellery', 'jewelry' => 'Jewellery',
            'hair accessories', 'hair-accessories' => 'Hair Accessories',
            'winter accessories', 'winter-accessories' => 'Winter Accessories',
            default => Str::headline(str_replace(['_', '-'], ' ', $name)),
        };

        $slug = Str::slug($displayName);
        $category = Category::query()
            ->whereNull('parent_id')
            ->where(function ($q) use ($name, $slug, $displayName) {
                $q->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($displayName)])
                    ->orWhere('slug', $slug)
                    ->orWhere('slug', Str::slug($name))
                    ->orWhere('slug', Str::plural($slug))
                    ->orWhere('slug', Str::singular($slug));
            })
            ->first();

        if (! $category && $createMissing) {
            $category = Category::query()->create([
                'name' => $displayName,
                'slug' => $slug,
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => 0,
            ]);
            $createdCategories[] = $displayName;
        }

        if ($category) {
            $cache[$key] = $category;
        }

        return $category;
    }

    /**
     * Resolve Child Category under a specific Parent Category.
     *
     * @param  array<string, Category>  $cache
     * @param  array<int, string>  $createdCategories
     */
    private function resolveChildCategory(string $childName, Category $parent, bool $createMissing, array &$cache, array &$createdCategories): ?Category
    {
        $key = "{$parent->id}___".strtolower(trim($childName));
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $childSlug = Str::slug($childName);

        // If child matches the parent exactly, link directly to parent
        if (strcasecmp($parent->name, $childName) === 0 || strcasecmp($parent->slug, $childSlug) === 0) {
            $cache[$key] = $parent;

            return $parent;
        }

        $displayName = $this->formatChildCategoryDisplayName($childName);

        // Check if child category already exists with parent_id = parent->id
        $category = Category::query()
            ->where('parent_id', $parent->id)
            ->where(function ($q) use ($childName, $childSlug, $displayName) {
                $q->whereRaw('LOWER(name) = ?', [strtolower($childName)])
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($displayName)])
                    ->orWhere('slug', $childSlug)
                    ->orWhere('slug', Str::slug($displayName));
            })
            ->first();

        // If not found under parent, check if a top-level category with this name exists and has no parent
        if (! $category) {
            $existingOrphan = Category::query()
                ->whereNull('parent_id')
                ->where(function ($q) use ($childName, $childSlug, $displayName) {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($childName)])
                        ->orWhereRaw('LOWER(name) = ?', [strtolower($displayName)])
                        ->orWhere('slug', $childSlug)
                        ->orWhere('slug', Str::slug($displayName));
                })
                ->first();

            if ($existingOrphan) {
                // Link this category to the parent
                $existingOrphan->update(['parent_id' => $parent->id, 'name' => $displayName]);
                $category = $existingOrphan;
            }
        }

        if (! $category && $createMissing) {
            // Ensure unique slug if needed
            $uniqueSlug = $childSlug;
            if (Category::query()->where('slug', $uniqueSlug)->exists()) {
                $uniqueSlug = $parent->slug.'-'.$childSlug;
            }

            $category = Category::query()->create([
                'name' => $displayName,
                'slug' => $uniqueSlug,
                'parent_id' => $parent->id,
                'is_active' => true,
                'sort_order' => 0,
            ]);
            $createdCategories[] = "{$parent->name} > {$displayName}";
        }

        if ($category) {
            $cache[$key] = $category;
        }

        return $category;
    }

    /**
     * Format raw child category names from Excel into clean display titles.
     */
    private function formatChildCategoryDisplayName(string $rawName): string
    {
        return match (strtolower(trim($rawName))) {
            'gold-tone-pendant-necklace-sunglasses', 'gold tone pendant necklace sunglasses' => 'gold-tone-pendant-necklace-sunglasses',
            'woman-watch', 'women-watch', 'womens-watch', 'women watch' => "Women's Watch",
            'tote-bag-shoulder-bag', 'tote bag shoulder bag' => 'Tote Bag / Shoulder Bag',
            'leather-handbag', 'leather handbag' => 'Leather Handbag',
            'leather-wallet', 'leather wallet' => 'Leather Wallet',
            'leather-waist-belt', 'leather waist belt' => 'Leather Waist Belt',
            'satin-scrunchie-set', 'satin scrunchie set' => 'Satin Scrunchie Set',
            'hair-claw-clip-set', 'hair claw clip set' => 'Hair Claw Clip Set',
            'knitted-beanie-hat', 'knitted beanie hat' => 'Knitted Beanie Hat',
            'woolen-gloves', 'woolen gloves' => 'Woolen Gloves',
            'earrings' => 'Earrings',
            default => Str::headline(str_replace(['_', '-'], ' ', $rawName)),
        };
    }

    /**
     * Analyze categories from parsed Excel file rows.
     *
     * @param  array<string, array{parent: string, child: string}>  $pairs
     * @return array<int, array<string, mixed>>
     */
    private function analyzeCategories(array $pairs): array
    {
        $result = [];

        foreach ($pairs as $pair) {
            $parentName = $pair['parent'];
            $childName = $pair['child'];

            $parentSlug = Str::slug($parentName);
            $parentCat = Category::query()
                ->whereNull('parent_id')
                ->where(fn ($q) => $q->whereRaw('LOWER(name) = ?', [strtolower($parentName)])
                    ->orWhere('slug', $parentSlug)
                    ->orWhere('slug', Str::plural($parentSlug))
                    ->orWhere('slug', Str::singular($parentSlug)))
                ->first();

            $childCat = null;
            if ($parentCat) {
                $childCat = Category::query()
                    ->where('parent_id', $parentCat->id)
                    ->where(fn ($q) => $q->whereRaw('LOWER(name) = ?', [strtolower($childName)])
                        ->orWhere('slug', Str::slug($childName)))
                    ->first();
            }

            $result[] = [
                'parent' => $parentName,
                'child' => $childName,
                'parent_exists' => $parentCat !== null,
                'parent_id' => $parentCat?->id,
                'child_exists' => $childCat !== null,
                'child_id' => $childCat?->id,
                'action' => match (true) {
                    $parentCat && $childCat => 'Already configured',
                    $parentCat && ! $childCat => "Will create child [{$childName}] under [{$parentCat->name}]",
                    default => "Will create parent [{$parentName}] and child [{$childName}]",
                },
            ];
        }

        return $result;
    }

    /**
     * Extract non-empty image paths from row.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private function extractRowImages(array $row): array
    {
        $images = [];
        for ($i = 1; $i <= 5; $i++) {
            $val = $row["image_{$i}"] ?? $row["image{$i}"] ?? $row["photo_{$i}"] ?? null;
            if (filled($val)) {
                $cleanVal = str_replace('\\', '/', trim((string) $val));
                // Fix common typos like .../1.png/1.png or .../1.png\1.png
                $cleanVal = preg_replace('/(\.png|\.jpg|\.jpeg|\.webp)[\/\\\\]+1\.(png|jpg|jpeg|webp)$/i', '$1', $cleanVal);
                $images["image_{$i}"] = $cleanVal;
            }
        }

        if (empty($images)) {
            foreach (['image', 'images', 'photo', 'product_image', 'product_images'] as $key) {
                if (filled($row[$key] ?? null)) {
                    $rawVal = (string) $row[$key];
                    if (str_contains($rawVal, ',') || str_contains($rawVal, ';') || str_contains($rawVal, '|')) {
                        $parts = preg_split('/[,;|]+/', $rawVal);
                        $idx = 1;
                        foreach ($parts as $part) {
                            $part = trim($part);
                            if ($part !== '' && $idx <= 5) {
                                $cleanVal = str_replace('\\', '/', $part);
                                $cleanVal = preg_replace('/(\.png|\.jpg|\.jpeg|\.webp)[\/\\\\]+1\.(png|jpg|jpeg|webp)$/i', '$1', $cleanVal);
                                $images["image_{$idx}"] = $cleanVal;
                                $idx++;
                            }
                        }
                    } else {
                        $cleanVal = str_replace('\\', '/', trim($rawVal));
                        $cleanVal = preg_replace('/(\.png|\.jpg|\.jpeg|\.webp)[\/\\\\]+1\.(png|jpg|jpeg|webp)$/i', '$1', $cleanVal);
                        $images['image_1'] = $cleanVal;
                    }
                    break;
                }
            }
        }

        return $images;
    }

    /**
     * Parse specifications from JSON string or raw array and normalize to key-value pairs.
     *
     * @return array<string, mixed>
     */
    private function parseSpecifications(mixed $raw): array
    {
        if (blank($raw)) {
            return [];
        }

        $decoded = $raw;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
        }

        if (! is_array($decoded)) {
            return [];
        }

        $normalized = [];
        foreach ($decoded as $k => $v) {
            if (is_array($v) && (isset($v['label']) || isset($v['key']))) {
                $key = $v['key'] ?? $v['label'] ?? null;
                $val = $v['value'] ?? '';
                if ($key !== null && $key !== '') {
                    $normalized[(string) $key] = (string) $val;
                }
            } elseif (is_scalar($v)) {
                $normalized[(string) $k] = (string) $v;
            }
        }

        return $normalized;
    }

    /**
     * Resolve all searchable image roots.
     *
     * @return array<int, string>
     */
    public function resolveImageRoots(?string $override = null): array
    {
        $roots = [];
        if ($override && is_dir($override) && is_readable($override)) {
            $roots[] = rtrim(trim($override), '/\\');
        }
        $configRoot = config('products.import_image_root');
        if ($configRoot && is_dir($configRoot) && is_readable($configRoot)) {
            $roots[] = rtrim(trim($configRoot), '/\\');
        }

        $candidateDefaults = [
            storage_path('app/public/products'),
            storage_path('app/public'),
            public_path('storage/products'),
            public_path('storage'),
            public_path('images'),
            public_path('downloads'),
            public_path(),
        ];

        foreach ($candidateDefaults as $candidate) {
            if (is_dir($candidate) && is_readable($candidate) && ! in_array($candidate, $roots, true)) {
                $roots[] = $candidate;
            }
        }

        return $roots;
    }

    /**
     * Locate physical source image file across candidate root directories.
     */
    public function locateSourceImage(string $relativePath, array $roots = [], ?string $sku = null, int $imageIndex = 1): ?string
    {
        $clean = trim($relativePath);
        if ($clean === '') {
            return null;
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        $safeRelative = ltrim(str_replace('\\', '/', $clean), '/');
        if (str_contains($safeRelative, '..')) {
            return null;
        }

        // Check Centralized Media Library (MediaAsset) first
        $lowerRel = strtolower($safeRelative);
        $segments = array_values(array_filter(explode('/', $lowerRel), fn (string $s): bool => $s !== ''));
        $lastTwoSegments = count($segments) >= 2
            ? implode('/', array_slice($segments, -2))
            : strtolower(basename($lowerRel));

        $mediaAsset = \App\Models\MediaAsset::query()
            ->whereRaw('LOWER(original_filename) = ?', [$lowerRel])
            ->orWhereRaw('LOWER(original_filename) LIKE ?', ['%/'.$lastTwoSegments])
            ->first();

        if ($mediaAsset) {
            $media = $mediaAsset->getFirstMedia('default') ?? $mediaAsset->media()->first();
            $mediaPath = $media?->getPath() ?? '';
            if ($mediaPath !== '' && is_file($mediaPath) && is_readable($mediaPath)) {
                return $mediaPath;
            }
        }

        if (empty($roots)) {
            $roots = $this->resolveImageRoots();
        }

        // Candidate path variations (handling hyphens vs spaces, trailing slashes, typos)
        $pathVariants = [
            $safeRelative,
            str_replace('Satin Scrunchie Set-1', 'Satin-Scrunchie-Set-1', $safeRelative),
            str_replace('Satin-Scrunchie-Set-1', 'Satin Scrunchie Set-1', $safeRelative),
            str_replace(' ', '-', $safeRelative),
        ];

        foreach ($roots as $root) {
            foreach ($pathVariants as $variant) {
                $candidate = $root.DIRECTORY_SEPARATOR.$variant;

                // 1. Direct file match
                if (is_file($candidate) && is_readable($candidate)) {
                    return $candidate;
                }

                // 2. Directory match (when Excel row specifies folder without filename)
                if (is_dir($candidate)) {
                    $dirFiles = glob($candidate.'/*.{png,jpg,jpeg,webp,PNG,JPG,JPEG,WEBP}', GLOB_BRACE) ?: [];
                    natsort($dirFiles);
                    $dirFiles = array_values($dirFiles);
                    if (isset($dirFiles[$imageIndex - 1]) && is_file($dirFiles[$imageIndex - 1])) {
                        return $dirFiles[$imageIndex - 1];
                    }
                }

                // 3. Numbered variant match (e.g. 1 (1).png, 1 (2).png from Windows copies)
                $dir = dirname($candidate);
                $fn = basename($candidate);
                if (is_dir($dir) && preg_match('/^(\d+)\.([a-zA-Z0-9]+)$/', $fn, $m)) {
                    $num = $m[1];
                    $ext = $m[2];
                    $altNames = [
                        "1 ($num).$ext",
                        "1($num).$ext",
                        "($num).$ext",
                        "$num (1).$ext",
                        "$num ($num).$ext",
                    ];
                    foreach ($altNames as $alt) {
                        $altCandidate = $dir.DIRECTORY_SEPARATOR.$alt;
                        if (is_file($altCandidate) && is_readable($altCandidate)) {
                            return $altCandidate;
                        }
                    }
                }
            }

            // 4. Direct SKU folder lookup in Women-accessories-set-2
            if (! empty($sku)) {
                $skuPattern = $root.'/Women-accessories-set-2/*/'.$sku;
                $matchingDirs = glob($skuPattern, GLOB_ONLYDIR) ?: [];
                foreach ($matchingDirs as $skuDir) {
                    $skuFiles = glob($skuDir.'/*.{png,jpg,jpeg,webp,PNG,JPG,JPEG,WEBP}', GLOB_BRACE) ?: [];
                    natsort($skuFiles);
                    $skuFiles = array_values($skuFiles);
                    if (isset($skuFiles[$imageIndex - 1]) && is_file($skuFiles[$imageIndex - 1])) {
                        return $skuFiles[$imageIndex - 1];
                    }
                }
            }

            // 5. Basename candidate as fallback
            $filename = basename($safeRelative);
            $basenameCandidate = $root.DIRECTORY_SEPARATOR.$filename;
            if (is_file($basenameCandidate) && is_readable($basenameCandidate)) {
                return $basenameCandidate;
            }
        }

        return null;
    }

    /**
     * Resolve a matching fallback image from the local library based on category context.
     */
    public function resolveCategoryFallbackImage(?string $parentCategory, ?string $childCategory, ?string $originalPath = null): ?string
    {
        return null;
    }

    /**
     * Resolve the configured image root directory.
     */
    public function resolveImageRoot(?string $override = null): ?string
    {
        $path = $override ?: config('products.import_image_root');

        if (! $path || trim($path) === '') {
            $roots = $this->resolveImageRoots();

            return $roots[0] ?? null;
        }

        return rtrim(trim($path), '/\\');
    }

    /**
     * Normalize boolean values from various formats (0, 1, true, false, yes, no, active, inactive).
     */
    public function normalizeBoolean(mixed $val, bool $default = false): bool
    {
        if ($val === null || $val === '') {
            return $default;
        }

        if (is_bool($val)) {
            return $val;
        }

        if (is_numeric($val)) {
            return ((int) $val) !== 0;
        }

        $str = strtolower(trim((string) $val));

        if (in_array($str, ['1', 'true', 'yes', 'on', 'active', 'published'], true)) {
            return true;
        }

        if (in_array($str, ['0', 'false', 'no', 'off', 'inactive', 'unpublished', 'draft'], true)) {
            return false;
        }

        return (bool) filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Normalize status values from various formats (active, inactive, draft, 1, 0, published).
     */
    public function normalizeStatus(mixed $val, string $default = 'active'): string
    {
        if ($val === null || $val === '') {
            return $default;
        }

        if (is_numeric($val)) {
            return ((int) $val) === 1 ? 'active' : 'inactive';
        }

        $str = strtolower(trim((string) $val));

        if (in_array($str, ['1', 'true', 'active', 'published', 'yes', 'on'], true)) {
            return 'active';
        }

        if (in_array($str, ['0', 'false', 'inactive', 'unpublished', 'no', 'off'], true)) {
            return 'inactive';
        }

        if (in_array($str, ['draft'], true)) {
            return 'draft';
        }

        return in_array($str, ['active', 'inactive', 'draft'], true) ? $str : $default;
    }
}
