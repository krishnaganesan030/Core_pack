<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Exports\ContactMessageExporter;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make('exportMessages')
                ->label('Export messages')
                ->icon('heroicon-o-arrow-down-tray')
                ->exporter(ContactMessageExporter::class)
                ->formats([ExportFormat::Csv, ExportFormat::Xlsx])
                ->color('gray')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-white']),
        ];
    }
}
