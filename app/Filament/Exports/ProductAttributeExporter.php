<?php

namespace App\Filament\Exports;

use App\Models\ProductAttribute;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class ProductAttributeExporter extends Exporter
{
    protected static ?string $model = ProductAttribute::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->preventFormulaInjection(),
            ExportColumn::make('slug')->preventFormulaInjection(),
            ExportColumn::make('type'),
            ExportColumn::make('options')->state(fn (ProductAttribute $record): string => implode('|', $record->options ?? []))->preventFormulaInjection(),
            ExportColumn::make('is_required'),
            ExportColumn::make('is_active'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your product attribute export has completed and '.Str::of('row')->counted($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Str::of('row')->counted($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
