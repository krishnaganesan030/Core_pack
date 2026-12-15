<?php

namespace App\Filament\Exports\Products;

use App\Models\Product;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class ProductExporter extends Exporter
{
    protected static ?string $model = Product::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->label('Product Name')
                ->state(fn (Product $record): ?string => filled($record->name) ? $record->name : null)
                ->preventFormulaInjection(),
            ExportColumn::make('price_minor')->label('Price')
                ->state(fn (Product $record): ?string => $record->price_minor !== null ? number_format($record->price_minor / 100, 2, '.', '') : null),
            ExportColumn::make('sku')->label('sku')
                ->state(fn (Product $record): ?string => filled($record->sku) ? $record->sku : null)
                ->preventFormulaInjection(),
            ExportColumn::make('stock_quantity')->label('stock_quantity')
                ->state(fn (Product $record): ?int => $record->stock_quantity !== null ? (int) $record->stock_quantity : null),
            ExportColumn::make('parent_category')->label('parent_category')
                ->state(fn (Product $record): ?string => filled($record->category?->parent?->name) ? $record->category->parent->name : null),
            ExportColumn::make('category.name')->label('category')
                ->state(fn (Product $record): ?string => filled($record->category?->name) ? $record->category->name : null)
                ->preventFormulaInjection(),
            ExportColumn::make('short_description')->label('short_description')
                ->state(fn (Product $record): ?string => filled($record->short_description) ? $record->short_description : null)
                ->preventFormulaInjection(),
            ExportColumn::make('product_title')->label('product_title')
                ->state(fn (Product $record): ?string => filled($record->product_title) ? $record->product_title : null)
                ->preventFormulaInjection(),
            ExportColumn::make('description')->label('product_description')
                ->state(fn (Product $record): ?string => filled($record->description) ? $record->description : null)
                ->preventFormulaInjection(),
            ExportColumn::make('specifications')->label('product_specifications')
                ->state(fn (Product $record): ?string => ! empty($record->specifications) ? (json_encode($record->specifications, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null) : null),
            ExportColumn::make('is_featured')->label('is_featured')->state(fn (Product $record): int => $record->is_featured ? 1 : 0),
            ExportColumn::make('is_new_arrival')->label('is_new_arrival')->state(fn (Product $record): int => $record->is_new_arrival ? 1 : 0),
            ExportColumn::make('is_popular')->label('is_popular')->state(fn (Product $record): int => ($record->is_popular || $record->is_trending || $record->is_best_seller) ? 1 : 0),
            ExportColumn::make('status')->label('status')
                ->state(fn (Product $record): ?string => filled($record->status) ? $record->status : null),
            ExportColumn::make('image_1')->label('image_1')
                ->state(fn (Product $record): ?string => $record->images->sortBy('sort_order')->values()->get(0)?->path ?: null),
            ExportColumn::make('image_2')->label('image_2')
                ->state(fn (Product $record): ?string => $record->images->sortBy('sort_order')->values()->get(1)?->path ?: null),
            ExportColumn::make('image_3')->label('image_3')
                ->state(fn (Product $record): ?string => $record->images->sortBy('sort_order')->values()->get(2)?->path ?: null),
            ExportColumn::make('image_4')->label('image_4')
                ->state(fn (Product $record): ?string => $record->images->sortBy('sort_order')->values()->get(3)?->path ?: null),
            ExportColumn::make('image_5')->label('image_5')
                ->state(fn (Product $record): ?string => $record->images->sortBy('sort_order')->values()->get(4)?->path ?: null),
            ExportColumn::make('low_stock_threshold')->label('low_stock_threshold')
                ->state(fn (Product $record): ?int => $record->low_stock_threshold !== null ? (int) $record->low_stock_threshold : null),
            ExportColumn::make('slug')->label('slug')
                ->state(fn (Product $record): ?string => filled($record->slug) ? $record->slug : null)
                ->preventFormulaInjection(),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your product export has completed and '.Str::of('row')->counted($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Str::of('row')->counted($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
