<?php

namespace App\Filament\Resources\BulkAssetImports\Pages;

use App\Exports\BulkAssetTemplateExport;
use App\Filament\Resources\BulkAssetImports\BulkAssetImportResource;
use App\Jobs\ProcessBulkAssetSheetJob;
use App\Models\BulkAssetImportBatch;
use App\Services\BulkSheetReaderService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListBulkAssetImports extends ListRecords
{
    protected static string $resource = BulkAssetImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_xlsx_template')
                ->label('Download .XLSX Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): BinaryFileResponse => Excel::download(new BulkAssetTemplateExport, 'bulk_asset_upload_template.xlsx')),

            Action::make('download_csv_template')
                ->label('Download .CSV Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(fn (): BinaryFileResponse => Excel::download(new BulkAssetTemplateExport, 'bulk_asset_upload_template.csv', ExcelWriter::CSV)),

            Action::make('new_bulk_upload')
                ->label('New Bulk Asset Upload')
                ->icon('heroicon-o-cloud-arrow-up')
                ->color('primary')
                ->modalHeading('Single-Sheet Bulk Asset Upload')
                ->modalDescription('Upload 1 spreadsheet (.xlsx or .csv). Image paths will be matched against your Media Library, public storage, or HTTPS URLs.')
                ->modalWidth('2xl')
                ->schema([
                    Section::make('Upload Spreadsheet')->schema([
                        FileUpload::make('sheet_file')
                            ->label('Bulk Asset Spreadsheet (.xlsx or .csv)')
                            ->disk('local')
                            ->directory('bulk-imports/sheets')
                            ->preserveFilenames()
                            ->maxSize(51200)
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->required(),
                    ]),
                ])
                ->action(function (array $data, BulkSheetReaderService $sheetReader): void {
                    $sheetRel = is_array($data['sheet_file'] ?? null) ? reset($data['sheet_file']) : ($data['sheet_file'] ?? null);
                    $zipRel = is_array($data['zip_file'] ?? null) ? reset($data['zip_file']) : ($data['zip_file'] ?? null);

                    if (empty($sheetRel) || ! Storage::disk('local')->exists($sheetRel)) {
                        Notification::make()
                            ->title('Spreadsheet missing')
                            ->body('Please upload a valid .xlsx or .csv spreadsheet.')
                            ->danger()
                            ->send();

                        return;
                    }

                    // Pre-flight Header & Non-Empty Check BEFORE creating/queueing batch
                    try {
                        $rows = $sheetReader->parseAndValidateHeaders(Storage::disk('local')->path($sheetRel));
                    } catch (ValidationException $e) {
                        Storage::disk('local')->delete($sheetRel);
                        if (! empty($zipRel)) {
                            Storage::disk('local')->delete($zipRel);
                        }

                        Notification::make()
                            ->title('Pre-flight spreadsheet validation failed')
                            ->body(implode(' ', collect($e->errors())->flatten()->all()))
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $batch = BulkAssetImportBatch::query()->create([
                        'uploaded_by' => Auth::id(),
                        'vendor_id' => Auth::user()?->getAttribute('vendor_id'),
                        'sheet_path' => $sheetRel,
                        'sheet_original_name' => basename((string) $sheetRel),
                        'zip_path' => $zipRel ?: null,
                        'zip_original_name' => $zipRel ? basename((string) $zipRel) : null,
                        'total_rows' => count($rows),
                        'status' => 'pending',
                    ]);

                    ProcessBulkAssetSheetJob::dispatchSync($batch->id);
                    $batch->refresh();

                    Notification::make()
                        ->title('Bulk asset import processed')
                        ->body("Batch #{$batch->id} ({$batch->total_rows} rows): {$batch->success_count} succeeded, {$batch->reused_count} reused, {$batch->failed_count} failed.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
