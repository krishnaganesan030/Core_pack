<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\ProductExcelImportService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImport extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.product-import';

    protected static ?string $title = 'Product Excel Import';

    protected static ?string $slug = 'products/import';

    protected static ?string $navigationLabel = 'Import Products';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    /** @var TemporaryUploadedFile|null */
    public $excelFile = null;

    public string $step = 'upload'; // upload, preview, report

    /** @var array<string, mixed>|null */
    public ?array $previewData = null;

    /** @var array<string, mixed>|null */
    public ?array $reportData = null;

    public bool $createMissingCategories = true;

    public bool $updateExistingProducts = true;

    public bool $skipInvalidRows = true;

    public bool $approveMismatchedImages = false;

    public string $previewFilter = 'all'; // all, changed, new, unchanged

    public ?string $storedFilePath = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('products.manage') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Keep sidebar clean; accessible via ListProducts "Import Products" header action
        return false;
    }

    public function mount(): void
    {
        $this->step = 'upload';
        $this->createMissingCategories = true;
        $this->updateExistingProducts = true;
        $this->skipInvalidRows = true;
        $this->approveMismatchedImages = false;
    }

    public function updatedExcelFile(): void
    {
        $this->validate([
            'excelFile' => 'required|file|mimes:xlsx,xls,csv|max:30720', // 30MB
        ]);

        $this->generatePreview();
    }

    public function generatePreview(): void
    {
        if (! $this->excelFile) {
            Notification::make()->title('Please select an Excel file to upload.')->danger()->send();

            return;
        }

        try {
            $path = $this->excelFile->getRealPath();
            $service = app(ProductExcelImportService::class);
            $this->previewData = $service->preview($path);
            $this->step = 'preview';

            // Store file in temp storage for execution step
            $extension = strtolower((string) ($this->excelFile->getClientOriginalExtension() ?: 'xlsx'));
            $storedName = 'imports/products-'.now()->timestamp.'.'.$extension;
            Storage::disk('local')->put($storedName, file_get_contents($path));
            $this->storedFilePath = Storage::disk('local')->path($storedName);

            Notification::make()
                ->title('Excel file validated successfully')
                ->body("Found {$this->previewData['total_rows']} rows ({$this->previewData['valid_rows_count']} valid). Review the preview below.")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Failed to parse Excel file')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function executeImport(): void
    {
        if (! $this->storedFilePath || ! file_exists($this->storedFilePath)) {
            Notification::make()->title('Uploaded file session expired. Please re-upload.')->danger()->send();
            $this->step = 'upload';

            return;
        }

        try {
            $service = app(ProductExcelImportService::class);

            $approvedSkus = [];
            if ($this->approveMismatchedImages && ! empty($this->previewData['image_analysis']['flagged_mismatches'])) {
                $approvedSkus = collect($this->previewData['image_analysis']['flagged_mismatches'])
                    ->pluck('sku')->unique()->values()->all();
            }

            $this->reportData = $service->import($this->storedFilePath, [
                'create_missing_categories' => $this->createMissingCategories,
                'update_existing_products' => $this->updateExistingProducts,
                'approved_mismatch_skus' => $approvedSkus,
                'skip_invalid_rows' => $this->skipInvalidRows,
            ]);

            $this->step = 'report';

            Notification::make()
                ->title('Import Process Completed')
                ->body("Successfully processed {$this->reportData['total_processed']} rows ({$this->reportData['imported_count']} new, {$this->reportData['updated_count']} updated).")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Import execution encountered an error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function downloadReport(): StreamedResponse
    {
        $report = $this->reportData ?? $this->previewData ?? [];
        $filename = 'product-import-report-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(function () use ($report): void {
            echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function setPreviewFilter(string $filter): void
    {
        $this->previewFilter = in_array($filter, ['all', 'changed', 'new', 'unchanged'], true) ? $filter : 'all';
    }

    public function resetWorkflow(): void
    {
        $this->excelFile = null;
        $this->previewData = null;
        $this->reportData = null;
        $this->storedFilePath = null;
        $this->step = 'upload';
        $this->approveMismatchedImages = false;
        $this->previewFilter = 'all';
    }

    public function getBackUrl(): string
    {
        return ProductResource::getUrl('index');
    }
}
