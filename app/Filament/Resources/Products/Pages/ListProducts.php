<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Exports\Products\ProductExporter;
use App\Filament\Pages\ProductImport;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Products';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSampleTemplate')
                ->label('Download Sample Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(asset('downloads/product-import-template.csv'))
                ->openUrlInNewTab()
                ->color('gray')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-white']),
            Action::make('importProducts')
                ->label('Import Products')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(ProductImport::getUrl())
                ->color('gray')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-white']),
            ExportAction::make('exportProducts')
                ->label('Export Products')
                ->icon('heroicon-o-arrow-down-tray')
                ->exporter(ProductExporter::class)
                ->color('gray')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-white']),
            CreateAction::make()
                ->label('Add New Product')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
