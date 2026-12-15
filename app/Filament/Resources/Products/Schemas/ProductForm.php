<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Product information')
                    ->schema([
                        TextInput::make('name')
                            ->label('Product Name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, callable $set, callable $get): void {
                                if (blank($get('product_title'))) {
                                    $set('product_title', $state);
                                }
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('product_title')
                            ->label('Product Title')
                            ->maxLength(255)
                            ->placeholder('e.g. Runway Quartz Analog Rose Gold Dial...')
                            ->helperText('Product display title as shown in Excel and storefront. Defaults to Product Name if blank.')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, callable $set, callable $get): void {
                                if (blank($get('name'))) {
                                    $set('name', $state);
                                }
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('sku')->required()->unique(ignoreRecord: true)->maxLength(100),
                        TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query->with('parent'))
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->parent ? "{$record->parent->name} > {$record->name}" : $record->name)
                            ->searchable()
                            ->preload(),
                        Select::make('status')
                            ->label('Publication Status')
                            ->options([
                                'active' => 'Active (Published)',
                                'inactive' => 'Inactive (Hidden)',
                                'draft' => 'Draft (Unpublished)',
                            ])
                            ->required()
                            ->default('active')
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('is_active', $state === 'active');
                            }),
                        Textarea::make('short_description')->rows(3)->columnSpanFull(),
                        MarkdownEditor::make('description')->columnSpanFull(),
                        KeyValue::make('specifications')
                            ->label('Product attributes and specifications')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->addActionLabel('Add row')
                            ->afterStateHydrated(function (KeyValue $component, $state) {
                                if (blank($state)) {
                                    return;
                                }

                                if (is_string($state)) {
                                    $state = json_decode($state, true) ?: [];
                                }

                                if (! is_array($state)) {
                                    return;
                                }

                                $flattened = [];
                                foreach ($state as $key => $val) {
                                    if (is_array($val) && (isset($val['label']) || isset($val['key']))) {
                                        $k = $val['key'] ?? $val['label'] ?? null;
                                        $v = $val['value'] ?? '';
                                        if ($k !== null && $k !== '') {
                                            $flattened[(string) $k] = (string) $v;
                                        }
                                    } elseif (is_scalar($val)) {
                                        $flattened[(string) $key] = (string) $val;
                                    }
                                }

                                $component->state($flattened);
                            })
                            ->helperText(fn (): string => ProductAttribute::query()->where('is_active', true)->orderBy('name')->get()
                                ->map(fn (ProductAttribute $attribute): string => $attribute->name
                                    .($attribute->is_required ? ' (required)' : '')
                                    .($attribute->type === 'select' ? ' ['.implode(', ', $attribute->options ?? []).']' : ''))
                                ->implode('; ') ?: 'Color [Rose, Gold, Sage, Ivory, Burgundy]; Material [Gold tone, Rose gold tone, Silver tone, Fabric, Faux leather]; Occasion [Everyday, Work, Celebration, Evening]')
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),
                Section::make('Pricing and inventory')
                    ->schema([
                        TextInput::make('price_minor')->label('Price (₹)')->prefix('₹')->numeric()->minValue(0)->required()
                            ->formatStateUsing(fn ($state): string => number_format(((int) $state) / 100, 2, '.', ''))
                            ->dehydrateStateUsing(fn ($state): int => self::toMinorUnits((string) $state)),
                        TextInput::make('stock_quantity')->label('Available stock')->numeric()->minValue(0)->default(10)
                            ->helperText('Product stock quantity.'),
                        TextInput::make('low_stock_threshold')->label('Low stock alert threshold')->numeric()->minValue(0)->required()->default(5),
                    ])->columns(3)->columnSpanFull(),
                Section::make('Storefront placement & status')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Status (Active)')
                            ->onColor('success')
                            ->offColor('danger')
                            ->default(true)
                            ->afterStateHydrated(function ($component, ?Product $record) {
                                if ($record) {
                                    $component->state($record->status === 'active');
                                }
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('status', $state ? 'active' : 'inactive');
                            }),
                        Toggle::make('is_popular')
                            ->label('Is popular')
                            ->default(false)
                            ->afterStateHydrated(function ($component, ?Product $record) {
                                if ($record) {
                                    $component->state((bool) ($record->is_best_seller || $record->is_trending));
                                }
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('is_best_seller', (bool) $state);
                                $set('is_trending', (bool) $state);
                            }),
                        Toggle::make('is_featured')
                            ->label('Is featured')
                            ->default(false),
                        Toggle::make('is_new_arrival')
                            ->label('Is new arrival')
                            ->default(false),
                    ])->columns(4)->columnSpanFull(),
                Section::make('Product images')
                    ->description('Add up to 5 photos for this product. The first image is automatically used as the main display.')
                    ->schema([
                        Repeater::make('images')
                            ->relationship('images')
                            ->orderColumn('sort_order')
                            ->maxItems(5)
                            ->addActionLabel('Add Image (Up to 5 images)')
                            ->schema([
                                FileUpload::make('path')
                                    ->label('Product Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('products')
                                    ->visibility('public')
                                    ->imagePreviewHeight('160')
                                    ->openable()
                                    ->downloadable()
                                    ->required(),
                                TextInput::make('alt_text')->label('Alt text')->maxLength(255),
                                TextInput::make('sort_order')->label('Sort order')->numeric()->default(0),
                            ])
                            ->itemLabel(fn (array $state): ?string => (! empty($state['alt_text']) ? (string) $state['alt_text'] : (! empty($state['path']) ? (is_array($state['path']) ? reset($state['path']) : (string) $state['path']) : 'Product Photo')))
                            ->columns(3)
                            ->reorderable('sort_order')
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }

    private static function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new \InvalidArgumentException('Enter a price with no more than two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
