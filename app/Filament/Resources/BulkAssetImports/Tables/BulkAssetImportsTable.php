<?php

namespace App\Filament\Resources\BulkAssetImports\Tables;

use App\Models\BulkAssetImportBatch;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkAssetImportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->columns([
                TextColumn::make('id')
                    ->label('Batch #')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->sortable(),

                TextColumn::make('sheet_original_name')
                    ->label('Files')
                    ->searchable()
                    ->description(fn (BulkAssetImportBatch $record): string => $record->zip_original_name ? 'ZIP: '.$record->zip_original_name : 'Sheet only'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'completed_with_errors' => 'warning',
                        'processing', 'pending' => 'info',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->sortable(),

                TextColumn::make('progress')
                    ->label('Progress')
                    ->state(fn (BulkAssetImportBatch $record): string => "{$record->processed_rows} / {$record->total_rows} rows"),

                TextColumn::make('success_count')
                    ->label('Succeeded')
                    ->badge()
                    ->color('success'),

                TextColumn::make('reused_count')
                    ->label('Reused (Deduped)')
                    ->badge()
                    ->color('info'),

                TextColumn::make('failed_count')
                    ->label('Failed')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),

                TextColumn::make('uploader.name')
                    ->label('Uploaded By')
                    ->placeholder('Admin'),

                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('download_error_report')
                    ->label('Download Error Report')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn (BulkAssetImportBatch $record): bool => $record->failed_count > 0 && filled($record->error_report_path) && Storage::disk('local')->exists((string) $record->error_report_path))
                    ->action(fn (BulkAssetImportBatch $record): StreamedResponse => Storage::disk('local')->download(
                        (string) $record->error_report_path,
                        "error_report_{$record->id}.xlsx"
                    )),

                DeleteAction::make()
                    ->after(function (BulkAssetImportBatch $record): void {
                        if ($record->sheet_path) {
                            Storage::disk('local')->delete($record->sheet_path);
                        }
                        if ($record->zip_path) {
                            Storage::disk('local')->delete($record->zip_path);
                        }
                        if ($record->error_report_path) {
                            Storage::disk('local')->delete($record->error_report_path);
                        }
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
