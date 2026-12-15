<?php

namespace App\Filament\Resources\ProductVariants\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductVariantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Variant details')->schema([
                    Select::make('product_id')->relationship('product', 'name')->searchable()->preload()->required(),
                    TextInput::make('sku')->required()->maxLength(255)->unique(ignoreRecord: true),
                    KeyValue::make('options')->keyLabel('Option')->valueLabel('Value')->reorderable()->columnSpanFull(),
                    TextInput::make('price_minor')->nullable()->numeric()->minValue(0)->helperText('Optional price override in minor currency units.'),
                    TextInput::make('stock_quantity')->numeric()->minValue(0)->default(0)->required(),
                    Toggle::make('is_active')->default(true),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
