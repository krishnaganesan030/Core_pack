<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Top Header & Navigation -->
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <a href="{{ $this->getBackUrl() }}" class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Back to Products">
                    <x-filament::icon icon="heroicon-o-arrow-left" class="size-4" />
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Product Excel Import</h1>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Production Ready</span>
                    </div>
                    <p class="text-xs text-slate-500">Import bulk catalogue rows and migrate server-based product images safely</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if ($step === 'report' || $step === 'preview')
                    <x-filament::button color="gray" outlined size="sm" icon="heroicon-o-arrow-down-tray" wire:click="downloadReport">
                        Download Report (JSON)
                    </x-filament::button>
                @endif
                @if ($step !== 'upload')
                    <x-filament::button color="gray" size="sm" icon="heroicon-o-arrow-path" wire:click="resetWorkflow">
                        Start Over
                    </x-filament::button>
                @endif
                <a href="{{ $this->getBackUrl() }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Back to Products
                </a>
            </div>
        </header>

        <!-- Progress Steps Indicator -->
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-xl border p-3.5 text-center transition {{ $step === 'upload' ? 'border-emerald-600 bg-emerald-50/50 text-emerald-700 font-semibold' : 'border-slate-200 bg-white text-slate-500' }}">
                <span class="text-xs">Step 1</span>
                <p class="text-sm font-bold">1. Upload Excel</p>
            </div>
            <div class="rounded-xl border p-3.5 text-center transition {{ $step === 'preview' ? 'border-emerald-600 bg-emerald-50/50 text-emerald-700 font-semibold' : 'border-slate-200 bg-white text-slate-500' }}">
                <span class="text-xs">Step 2</span>
                <p class="text-sm font-bold">2. Preview & Validation</p>
            </div>
            <div class="rounded-xl border p-3.5 text-center transition {{ $step === 'report' ? 'border-emerald-500 bg-emerald-50/40 text-emerald-700 font-semibold' : 'border-slate-200 bg-white text-slate-500' }}">
                <span class="text-xs">Step 3</span>
                <p class="text-sm font-bold">3. Execution Report</p>
            </div>
        </div>

        @if ($step === 'upload')
            <!-- Step 1: Upload Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="max-w-2xl mx-auto space-y-6 text-center py-6">
                    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                        <x-filament::icon icon="heroicon-o-document-chart-bar" class="size-8" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Select Product Spreadsheet</h2>
                        <p class="mt-1 text-sm text-slate-500">Supports .xlsx, .xls and .csv export files with up to 164+ rows.</p>
                    </div>

                    <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-8 transition hover:border-emerald-500">
                        <label for="excel-upload" class="cursor-pointer block">
                            <span class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="size-4" />
                                Browse File
                            </span>
                            <input id="excel-upload" type="file" wire:model="excelFile" accept=".xlsx,.xls,.csv" class="sr-only" />
                            <p class="mt-3 text-xs text-slate-500">or drag and drop your file here</p>
                        </label>
                        <div wire:loading wire:target="excelFile" class="mt-4 text-xs font-semibold text-emerald-700 flex items-center justify-center gap-2">
                            <x-filament::loading-indicator class="size-4" />
                            Uploading & validating file...
                        </div>
                    </div>

                    <!-- Download Sample Template Links -->
                    <div class="flex flex-wrap items-center justify-center gap-3 text-xs text-slate-500">
                        <span>Need the template approved by leadership?</span>
                        <a href="{{ asset('downloads/product-import-template.csv') }}" class="font-semibold text-emerald-700 hover:text-emerald-700 underline" download>
                            Download Sample (.csv)
                        </a>
                        <span>·</span>
                        <a href="{{ asset('downloads/product-import-template.xlsx') }}" class="font-semibold text-emerald-700 hover:text-emerald-700 underline" download>
                            Download Sample (.xlsx)
                        </a>
                    </div>

                    <!-- Config Status Notice -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-left text-xs text-slate-600 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-800">Server Image Migration Directory (PRODUCT_IMPORT_IMAGE_ROOT):</span>
                            @if (config('products.import_image_root'))
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">Configured</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Not Configured</span>
                            @endif
                        </div>
                        <p class="text-slate-500 font-mono text-[11px]">
                            {{ config('products.import_image_root') ?: 'Environment variable PRODUCT_IMPORT_IMAGE_ROOT is not set. Products will be safely imported without images.' }}
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($step === 'preview' && $previewData)
            <!-- Step 2: Preview & Validation Report -->
            <div class="space-y-6">
                <!-- Summary Metrics Grid -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Rows</span>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $previewData['total_rows'] }}</p>
                        <span class="text-[11px] text-slate-400">Read from Excel sheet</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Valid Products</span>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $previewData['valid_rows_count'] }}</p>
                        <span class="text-[11px] text-emerald-600">Ready to commit</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-emerald-600 uppercase tracking-wider">New vs Changes Detected</span>
                        <p class="mt-1 text-lg font-bold text-slate-900">
                            {{ $previewData['new_products_count'] }} New · <span class="text-purple-600">{{ $previewData['changed_products_count'] ?? 0 }} Modified</span>
                        </p>
                        <span class="text-[11px] text-slate-400">{{ $previewData['unchanged_products_count'] ?? 0 }} rows identical in database</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-purple-600 uppercase tracking-wider">Image References</span>
                        <p class="mt-1 text-xl font-bold text-purple-900">
                            {{ $previewData['image_analysis']['total_images_referenced'] }} Images
                        </p>
                        <span class="text-[11px] text-slate-400">
                            {{ $previewData['image_analysis']['found_images_count'] }} on server · {{ $previewData['image_analysis']['flagged_mismatches_count'] }} flagged
                        </span>
                    </div>
                </div>

                <!-- Flagged Image Directory Mismatch Alert Box -->
                @if ($previewData['image_analysis']['flagged_mismatches_count'] > 0)
                    <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/80 p-5 shadow-sm space-y-3">
                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-200 text-amber-800">
                                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-bold text-amber-900">Image Directory Mismatch Detected (Requires Manual Approval)</h3>
                                <p class="mt-1 text-xs text-amber-800 leading-relaxed">
                                    The Excel file contains image paths that point to a directory conflicting with the product category. By default, these images will NOT be associated to prevent corrupting product media.
                                </p>
                            </div>
                        </div>

                        <!-- Flagged rows detail table -->
                        <div class="overflow-x-auto rounded-xl border border-amber-200 bg-white text-xs">
                            <table class="w-full text-left">
                                <thead class="bg-amber-100/50 text-[11px] font-semibold text-amber-900 border-b border-amber-200">
                                    <tr>
                                        <th class="p-2.5">Row</th>
                                        <th class="p-2.5">SKU</th>
                                        <th class="p-2.5">Category</th>
                                        <th class="p-2.5">Image Path</th>
                                        <th class="p-2.5">Mismatch Note</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-amber-100 font-mono text-[11px] text-amber-900">
                                    @foreach ($previewData['image_analysis']['flagged_mismatches'] as $flag)
                                        <tr>
                                            <td class="p-2.5 font-sans">{{ $flag['row'] }}</td>
                                            <td class="p-2.5 font-bold">{{ $flag['sku'] }}</td>
                                            <td class="p-2.5 font-sans">{{ $flag['parent_category'] }} > {{ $flag['child_category'] }}</td>
                                            <td class="p-2.5">{{ $flag['path'] }}</td>
                                            <td class="p-2.5 font-sans text-amber-800">{{ $flag['reason'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Approval Toggle -->
                        <div class="flex items-center gap-2 pt-1">
                            <input id="approve-mismatches" type="checkbox" wire:model="approveMismatchedImages" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500" />
                            <label for="approve-mismatches" class="text-xs font-semibold text-amber-900 cursor-pointer">
                                I have reviewed this mapping and explicitly approve associating these images with SKU sku-woman-watch-001.
                            </label>
                        </div>
                    </div>
                @endif

                <!-- Category Mapping Plan -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-o-folder" class="size-5 text-slate-500" />
                            <h3 class="text-sm font-bold text-slate-900">Parent & Child Category Mapping Plan</h3>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                            {{ count($previewData['category_analysis']) }} Unique Hierarchies
                        </span>
                    </div>

                    <div class="overflow-x-auto text-xs">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-[11px] font-semibold text-slate-600 border-b border-slate-200">
                                <tr>
                                    <th class="p-2.5">Parent Category</th>
                                    <th class="p-2.5">Child Category</th>
                                    <th class="p-2.5">Parent Status</th>
                                    <th class="p-2.5">Child Status</th>
                                    <th class="p-2.5">Planned Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($previewData['category_analysis'] as $cat)
                                    <tr>
                                        <td class="p-2.5 font-semibold text-slate-900">{{ $cat['parent'] }}</td>
                                        <td class="p-2.5 text-slate-800">{{ $cat['child'] }}</td>
                                        <td class="p-2.5">
                                            @if ($cat['parent_exists'])
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Exists (ID: {{ $cat['parent_id'] }})</span>
                                            @else
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Will create parent</span>
                                            @endif
                                        </td>
                                        <td class="p-2.5">
                                            @if ($cat['child_exists'])
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Exists (ID: {{ $cat['child_id'] }})</span>
                                            @else
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Will create child</span>
                                            @endif
                                        </td>
                                        <td class="p-2.5 text-slate-600 font-medium">{{ $cat['action'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Product Rows Preview with Delta Change Detection -->
                @php
                    $allRows = $previewData['all_valid_rows'] ?? $previewData['valid_sample'] ?? [];
                    $filter = $previewFilter ?? 'all';
                    $displayRows = match($filter) {
                        'changed' => array_values(array_filter($allRows, fn($r) => !($r['is_new'] ?? false) && ($r['has_changes'] ?? false))),
                        'new' => array_values(array_filter($allRows, fn($r) => $r['is_new'] ?? false)),
                        'unchanged' => array_values(array_filter($allRows, fn($r) => !($r['is_new'] ?? false) && !($r['has_changes'] ?? false))),
                        default => $allRows,
                    };
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-o-table-cells" class="size-5 text-slate-500" />
                            <h3 class="text-sm font-bold text-slate-900">Product Rows Preview & Detected Changes</h3>
                            @if (($previewData['changed_products_count'] ?? 0) > 0)
                                <span class="rounded-full bg-purple-100 text-purple-800 text-[11px] font-bold px-2.5 py-0.5">
                                    {{ $previewData['changed_products_count'] }} Modified Rows Detected
                                </span>
                            @endif
                        </div>

                        <!-- Filter Tabs -->
                        <div class="flex items-center gap-1.5 text-xs font-semibold">
                            <button type="button" wire:click="setPreviewFilter('all')" class="rounded-lg px-2.5 py-1 transition {{ ($previewFilter ?? 'all') === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                All Rows ({{ $previewData['valid_rows_count'] }})
                            </button>
                            <button type="button" wire:click="setPreviewFilter('changed')" class="rounded-lg px-2.5 py-1 transition {{ ($previewFilter ?? 'all') === 'changed' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' }}">
                                Changed ({{ $previewData['changed_products_count'] ?? 0 }})
                            </button>
                            @if (($previewData['new_products_count'] ?? 0) > 0)
                                <button type="button" wire:click="setPreviewFilter('new')" class="rounded-lg px-2.5 py-1 transition {{ ($previewFilter ?? 'all') === 'new' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                    New ({{ $previewData['new_products_count'] }})
                                </button>
                            @endif
                            <button type="button" wire:click="setPreviewFilter('unchanged')" class="rounded-lg px-2.5 py-1 transition {{ ($previewFilter ?? 'all') === 'unchanged' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                Unchanged ({{ $previewData['unchanged_products_count'] ?? 0 }})
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto text-xs">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-[11px] font-semibold text-slate-600 border-b border-slate-200">
                                <tr>
                                    <th class="p-2">Row</th>
                                    <th class="p-2">SKU</th>
                                    <th class="p-2">Product Name & Title</th>
                                    <th class="p-2">Category</th>
                                    <th class="p-2">Price</th>
                                    <th class="p-2">Stock</th>
                                    <th class="p-2">Popular</th>
                                    <th class="p-2">Status</th>
                                    <th class="p-2">Detected Changes (Diff)</th>
                                    <th class="p-2">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse (array_slice($displayRows, 0, 50) as $row)
                                    <tr class="{{ !empty($row['has_changes']) ? 'bg-purple-50/20' : ($row['is_new'] ? 'bg-emerald-50/20' : '') }}">
                                        <td class="p-2 text-slate-400 font-mono">{{ $row['row_number'] }}</td>
                                        <td class="p-2 font-mono font-medium text-slate-800">{{ $row['sku'] }}</td>
                                        <td class="p-2 max-w-xs">
                                            <p class="font-medium text-slate-900 truncate">{{ $row['name'] }}</p>
                                            @if (!empty($row['product_title']) && $row['product_title'] !== $row['name'])
                                                <p class="text-[10px] text-slate-500 truncate" title="{{ $row['product_title'] }}">Title: {{ $row['product_title'] }}</p>
                                            @endif
                                        </td>
                                        <td class="p-2 text-slate-600 whitespace-nowrap">{{ $row['parent_category'] }} > {{ $row['child_category'] }}</td>
                                        <td class="p-2 font-semibold text-slate-900 whitespace-nowrap">₹{{ number_format($row['price'], 2) }}</td>
                                        <td class="p-2 text-slate-600 font-mono">{{ $row['stock_quantity'] }}</td>
                                        <td class="p-2 whitespace-nowrap">
                                            @if (!empty($row['is_popular']))
                                                <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[11px] font-semibold text-purple-800">1 (Yes)</span>
                                            @else
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">0 (No)</span>
                                            @endif
                                        </td>
                                        <td class="p-2 whitespace-nowrap">
                                            @if ($row['status'] === 'active')
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Active</span>
                                            @elseif ($row['status'] === 'inactive')
                                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">Inactive</span>
                                            @else
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ ucfirst($row['status']) }}</span>
                                            @endif
                                        </td>
                                        <td class="p-2">
                                            @if (!empty($row['changes']))
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($row['changes'] as $c)
                                                        <span class="inline-flex items-center gap-1 rounded bg-amber-50 border border-amber-200 px-1.5 py-0.5 text-[10px] text-amber-900 font-sans">
                                                            <strong>{{ $c['label'] }}:</strong>
                                                            <span class="line-through text-slate-400">{{ $c['from'] }}</span> → <span class="font-bold text-amber-950">{{ $c['to'] }}</span>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @elseif ($row['is_new'])
                                                <span class="text-emerald-600 font-semibold text-[11px]">New product to create</span>
                                            @else
                                                <span class="text-slate-400 italic text-[11px]">Identical (no change)</span>
                                            @endif
                                        </td>
                                        <td class="p-2 whitespace-nowrap">
                                            @if ($row['is_new'])
                                                <span class="rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[11px] font-bold">New</span>
                                            @elseif (!empty($row['has_changes']))
                                                <span class="rounded-full bg-purple-100 text-purple-800 px-2 py-0.5 text-[11px] font-bold">Will Update</span>
                                            @else
                                                <span class="rounded-full bg-slate-100 text-slate-500 px-2 py-0.5 text-[11px] font-medium">No Change</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="p-4 text-center text-slate-400 italic">No products match this filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (count($displayRows) > 50)
                        <div class="text-right text-[11px] text-slate-400">
                            Showing first 50 of {{ count($displayRows) }} rows.
                        </div>
                    @endif
                </div>

                <!-- Execution Confirmation & Options Card -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Import Policies & Confirmation</h3>
                    <div class="grid gap-3 sm:grid-cols-2 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="createMissingCategories" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />
                            <span class="font-medium text-slate-700">Automatically create missing parent and child categories</span>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="updateExistingProducts" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />
                            <span class="font-medium text-slate-700">Update existing products if SKU already exists</span>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="skipInvalidRows" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />
                            <span class="font-medium text-slate-700">Skip invalid rows instead of aborting the import</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <x-filament::button color="gray" outlined size="sm" wire:click="resetWorkflow">
                            Cancel
                        </x-filament::button>
                        <x-filament::button size="md" icon="heroicon-o-check" wire:click="executeImport">
                            Confirm & Execute Import ({{ $previewData['valid_rows_count'] }} Products)
                        </x-filament::button>
                    </div>
                </div>
            </div>
        @elseif ($step === 'report' && $reportData)
            <!-- Step 3: Execution Report -->
            <div class="space-y-6">
                @if (! empty($reportData['error']) || empty($reportData['success']))
                    <div class="rounded-2xl border border-red-200 bg-red-50/90 p-6 shadow-sm text-red-900 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-red-100 text-red-700">
                                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-7" />
                            </span>
                            <div>
                                <h2 class="text-lg font-bold">Product Import Encountered an Issue</h2>
                                <p class="text-xs text-red-800">{{ $reportData['error'] ?? 'An error occurred during import processing.' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-path" wire:click="resetWorkflow">
                                Try Again
                            </x-filament::button>
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-6 shadow-sm text-emerald-900 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                <x-filament::icon icon="heroicon-o-check-badge" class="size-7" />
                            </span>
                            <div>
                                <h2 class="text-lg font-bold">Product Import Completed Successfully</h2>
                                <p class="text-xs text-emerald-800">The product catalogue and available server images have been committed to the database.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-filament::button size="sm" icon="heroicon-o-arrow-down-tray" wire:click="downloadReport">
                                Download Report (JSON)
                            </x-filament::button>
                            <a href="{{ $this->getBackUrl() }}" class="inline-flex items-center rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                View Products List →
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Execution Stats -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 text-center">
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-slate-500 uppercase">Processed</span>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $reportData['total_processed'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-emerald-600 uppercase">Newly Imported</span>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $reportData['imported_count'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-emerald-600 uppercase">Updated</span>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $reportData['updated_count'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-purple-600 uppercase">Migrated Images</span>
                        <p class="mt-1 text-2xl font-bold text-purple-700">{{ $reportData['migrated_images_count'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <span class="text-xs font-medium text-amber-600 uppercase">Missing Images</span>
                        <p class="mt-1 text-2xl font-bold text-amber-700">{{ $reportData['missing_images_count'] ?? 0 }}</p>
                    </div>
                </div>

                @if (! empty($reportData['created_categories']))
                    <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs shadow-sm">
                        <h4 class="font-bold text-slate-900">Categories Created During Import:</h4>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($reportData['created_categories'] as $cat)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700">{{ $cat }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($reportData['flagged_images_skipped']))
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 text-xs shadow-sm space-y-2">
                        <h4 class="font-bold text-amber-900">Flagged Image Directory Mismatches Skipped (Safety Policy):</h4>
                        <ul class="list-disc list-inside space-y-1 text-amber-800">
                            @foreach ($reportData['flagged_images_skipped'] as $skipped)
                                <li>Row {{ $skipped['row'] }} (SKU {{ $skipped['sku'] }}): {{ $skipped['path'] }} ({{ $skipped['reason'] }})</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
