<?php

namespace App\Filament\Exports\Categories;

use App\Models\Category;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class CategoryExporter extends Exporter
{
    protected static ?string $model = Category::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->preventFormulaInjection(),
            ExportColumn::make('slug')->preventFormulaInjection(),
            ExportColumn::make('parent_id'),
            ExportColumn::make('parent.name')->label('Parent category')->preventFormulaInjection(),
            ExportColumn::make('description')->preventFormulaInjection(),
            ExportColumn::make('sort_order'),
            ExportColumn::make('is_active'),
            ExportColumn::make('image_alt_text')->preventFormulaInjection(),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Category export completed: '.Number::format($export->successful_rows).' rows exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' rows failed to export.';
        }

        return $body;
    }
}
