<?php

namespace App\Filament\Resources\ProductAttributes\Pages;

use App\Filament\Exports\ProductAttributeExporter;
use App\Filament\Imports\ProductAttributeImporter;
use App\Filament\Resources\ProductAttributes\ProductAttributeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListProductAttributes extends ListRecords
{
    protected static string $resource = ProductAttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSampleTemplate')->label('Download Sample Template')->url(asset('downloads/product-attribute-import-template.csv')),
            ImportAction::make('importAttributes')->label('Import Product Attributes')->importer(ProductAttributeImporter::class),
            ExportAction::make('exportAttributes')->label('Export Product Attributes')->exporter(ProductAttributeExporter::class),
            CreateAction::make()->label('Add New Product Attribute'),
        ];
    }
}
