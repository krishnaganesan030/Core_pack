<?php

namespace App\Console\Commands;

use App\Services\ProductExcelImportService;
use Illuminate\Console\Command;

class ImportProductsExcelCommand extends Command
{
    protected $signature = 'shestyle:import-products 
                            {file : Path to the Excel (.xlsx) file}
                            {--preview : Preview and validate without importing into database}
                            {--create-categories : Automatically create missing parent and child categories (default: true)}
                            {--update-existing : Update existing products matched by SKU (default: true)}
                            {--approve-mismatches : Approve flagged image directory mismatches}
                            {--image-root= : Override the server directory for product images}';

    protected $description = 'Production-ready Excel product importer with server-based image migration';

    public function handle(ProductExcelImportService $service): int
    {
        $filePath = (string) $this->argument('file');

        if (! file_exists($filePath)) {
            $this->error("File not found at path: {$filePath}");

            return self::FAILURE;
        }

        $this->info("Analyzing Excel file: {$filePath}");

        $imageRoot = $this->option('image-root') ?: config('products.import_image_root');
        $preview = $service->preview($filePath, ['image_root' => $imageRoot]);

        $this->newLine();
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Product Rows', $preview['total_rows']],
                ['Valid Products', $preview['valid_rows_count']],
                ['Invalid Rows', $preview['invalid_rows_count']],
                ['New Products', $preview['new_products_count']],
                ['Existing Products (Updates)', $preview['existing_products_count']],
                ['Duplicate SKUs in File', count($preview['duplicate_skus'])],
                ['Server Image Root', $preview['image_analysis']['image_root'] ?: '<Not Configured>'],
                ['Image Root Exists on Server', $preview['image_analysis']['image_root_exists'] ? 'Yes' : 'No'],
                ['Total Images Referenced', $preview['image_analysis']['total_images_referenced']],
                ['Found Images on Server', $preview['image_analysis']['found_images_count']],
                ['Missing Images on Server', $preview['image_analysis']['missing_images_count']],
                ['Flagged Image Mismatches', $preview['image_analysis']['flagged_mismatches_count']],
            ]
        );

        // Display Category Mapping Plan
        $this->newLine();
        $this->info('Category Mapping Plan:');
        $catRows = [];
        foreach ($preview['category_analysis'] as $c) {
            $catRows[] = [
                $c['parent'],
                $c['child'],
                $c['parent_exists'] ? "Exists (ID: {$c['parent_id']})" : 'To be created',
                $c['child_exists'] ? "Exists (ID: {$c['child_id']})" : 'To be created',
                $c['action'],
            ];
        }
        $this->table(['Parent Category', 'Child Category', 'Parent Status', 'Child Status', 'Action Plan'], $catRows);

        // Display Flagged Mismatches if any
        if (! empty($preview['image_analysis']['flagged_mismatches'])) {
            $this->newLine();
            $this->warn('Flagged Image Directory Mismatches (Requires Review):');
            $flagRows = [];
            foreach ($preview['image_analysis']['flagged_mismatches'] as $f) {
                $flagRows[] = [$f['row'], $f['sku'], $f['column'], $f['path'], $f['reason']];
            }
            $this->table(['Row', 'SKU', 'Column', 'Path', 'Reason'], $flagRows);
        }

        if ($this->option('preview')) {
            $this->info('Preview completed. No database changes were made.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info('Starting production import...');

        $approvedSkus = [];
        if ($this->option('approve-mismatches')) {
            $approvedSkus = collect($preview['image_analysis']['flagged_mismatches'])->pluck('sku')->unique()->values()->all();
            $this->warn('Flagged image mismatches approved for: '.implode(', ', $approvedSkus));
        }

        $result = $service->import($filePath, [
            'create_missing_categories' => $this->option('create-categories') !== false,
            'update_existing_products' => $this->option('update-existing') !== false,
            'approved_mismatch_skus' => $approvedSkus,
            'image_root' => $imageRoot,
        ]);

        if (! $result['success']) {
            $this->error('Import failed: '.($result['error'] ?? 'Unknown error'));

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Import Execution Summary:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Processed', $result['total_processed']],
                ['Newly Imported Products', $result['imported_count']],
                ['Updated Existing Products', $result['updated_count']],
                ['Skipped Rows', $result['skipped_count']],
                ['Failed Rows', $result['failed_count']],
                ['Migrated Images', $result['migrated_images_count']],
                ['Missing Images (Skipped)', $result['missing_images_count']],
                ['Flagged Images Skipped', $result['flagged_images_skipped_count']],
                ['Categories Created', count($result['created_categories'])],
            ]
        );

        if (! empty($result['created_categories'])) {
            $this->line('Created Categories: '.implode(', ', $result['created_categories']));
        }

        return self::SUCCESS;
    }
}
