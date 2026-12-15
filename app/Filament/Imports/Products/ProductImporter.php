<?php

namespace App\Filament\Imports\Products;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductAttribute;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    protected static bool $shouldPreventFormulaInjection = true;

    private ?int $previousStockQuantity = null;

    private bool $shouldRecordStockMovement = false;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->requiredMappingForNewRecordsOnly()
                ->rules(['required', 'string', 'max:255']),
            ImportColumn::make('sku')
                ->requiredMappingForNewRecordsOnly()
                ->rules(['required', 'string', 'max:100']),
            ImportColumn::make('slug')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('category_id')
                ->helperText('Optional: enter the numeric category ID shown in Catalog > Categories.')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', 'exists:categories,id']),
            ImportColumn::make('brand_id')
                ->helperText('Optional: enter the numeric brand ID shown in Catalog > Brands.')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', 'exists:brands,id']),
            ImportColumn::make('tax_id')
                ->helperText('Optional: enter an active tax ID shown in Sales > Taxes.')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', Rule::exists('taxes', 'id')->where('is_active', true)]),
            ImportColumn::make('status')
                ->ignoreBlankState()
                ->rules(['nullable', 'in:draft,active,inactive,archived']),
            ImportColumn::make('short_description')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:1000']),
            ImportColumn::make('price')
                ->label('Selling price (₹)')
                ->requiredMappingForNewRecordsOnly()
                ->numeric(decimalPlaces: 2)
                ->rules(['required', 'numeric', 'min:0'])
                ->fillRecordUsing(fn (Product $record, string $state): int => $record->price_minor = (int) round((float) $state * 100)),
            ImportColumn::make('sale_price')
                ->label('Sale price (₹)')
                ->numeric(decimalPlaces: 2)
                ->ignoreBlankState()
                ->rules(['nullable', 'numeric', 'min:0'])
                ->fillRecordUsing(fn (Product $record, ?string $state): ?int => $record->sale_price_minor = blank($state) ? null : (int) round((float) $state * 100)),
            ImportColumn::make('tax_rate')
                ->label('Tax rate (%)')
                ->numeric(decimalPlaces: 2)
                ->ignoreBlankState()
                ->rules(['nullable', 'numeric', 'min:0', 'max:100'])
                ->fillRecordUsing(fn (Product $record, ?string $state): ?int => $record->tax_rate_basis_points = blank($state) ? null : (int) round((float) $state * 100)),
            ImportColumn::make('stock_quantity')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', 'min:0']),
            ImportColumn::make('low_stock_threshold')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', 'min:0']),
            ImportColumn::make('specifications')
                ->helperText('Optional JSON object of product attributes, for example {"Material":"Gold plated"}.')
                ->ignoreBlankState()
                ->rules(['nullable', 'json']),
            ImportColumn::make('product_description')
                ->label('Product description')
                ->ignoreBlankState()
                ->rules(['nullable', 'string'])
                ->fillRecordUsing(fn (Product $record, ?string $state) => $record->description = $state),
            ImportColumn::make('product_specifications')
                ->label('Product specifications (JSON)')
                ->ignoreBlankState()
                ->rules(['nullable', 'string']),
            ImportColumn::make('parent_category')
                ->label('Parent category')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('category')
                ->label('Child category')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('is_featured')
                ->boolean()
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('is_new_arrival')
                ->boolean()
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('is_popular')
                ->boolean()
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean'])
                ->fillRecordUsing(fn (Product $record, mixed $state) => $record->is_trending = filter_var($state, FILTER_VALIDATE_BOOLEAN)),
            ImportColumn::make('image_1')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:500']),
            ImportColumn::make('image_2')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:500']),
            ImportColumn::make('image_3')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:500']),
            ImportColumn::make('image_4')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:500']),
            ImportColumn::make('image_5')
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:500']),
        ];
    }

    public function resolveRecord(): Product
    {
        return Product::query()->firstOrNew(['sku' => $this->data['sku'] ?? null]);
    }

    protected function beforeSave(): void
    {
        $this->previousStockQuantity = (int) ($this->record->exists ? $this->record->getOriginal('stock_quantity') : 0);
        $this->shouldRecordStockMovement = array_key_exists('stock_quantity', $this->data);

        if (isset($this->data['product_specifications']) && is_string($this->data['product_specifications'])) {
            $decoded = json_decode($this->data['product_specifications'], true);
            if (is_array($decoded)) {
                $this->record->specifications = $decoded;
            }
        }

        if (blank($this->record->category_id) && (! empty($this->data['category']) || ! empty($this->data['parent_category']))) {
            $parentName = trim((string) ($this->data['parent_category'] ?? ''));
            $childName = trim((string) ($this->data['category'] ?? ''));
            if ($parentName !== '' && $childName !== '') {
                $parentSlug = Str::slug($parentName);
                $parentCat = Category::query()->whereNull('parent_id')->where(fn ($q) => $q->where('slug', $parentSlug)->orWhereRaw('LOWER(name) = ?', [strtolower($parentName)]))->first();
                if (! $parentCat) {
                    $parentCat = Category::query()->create(['name' => $parentName, 'slug' => $parentSlug, 'is_active' => true]);
                }

                $childSlug = Str::slug($childName);
                $childCat = Category::query()->where('parent_id', $parentCat->id)->where(fn ($q) => $q->where('slug', $childSlug)->orWhereRaw('LOWER(name) = ?', [strtolower($childName)]))->first();
                if (! $childCat) {
                    $childCat = Category::query()->create(['name' => $childName, 'slug' => $childSlug, 'parent_id' => $parentCat->id, 'is_active' => true]);
                }

                $this->record->category_id = $childCat->id;
            }
        }

        if (isset($this->data['specifications']) && is_string($this->data['specifications'])) {
            $specifications = json_decode($this->data['specifications'], true);

            if (! is_array($specifications)) {
                throw ValidationException::withMessages(['specifications' => 'Specifications must be a JSON object.']);
            }

            $this->record->specifications = $specifications;
        }

        $specifications = $this->record->specifications ?? [];

        foreach (ProductAttribute::query()->where('is_active', true)->get() as $definition) {
            $attributeValue = $specifications[$definition->name] ?? null;

            if ($definition->is_required && blank($attributeValue)) {
                throw ValidationException::withMessages(['specifications' => "The {$definition->name} product attribute is required."]);
            }

            if (filled($attributeValue) && $definition->type === 'number' && ! is_numeric($attributeValue)) {
                throw ValidationException::withMessages(['specifications' => "The {$definition->name} product attribute must be a number."]);
            }

            if (filled($attributeValue) && $definition->type === 'select' && ! in_array($attributeValue, $definition->options ?? [], true)) {
                throw ValidationException::withMessages(['specifications' => "Choose an allowed value for the {$definition->name} product attribute."]);
            }
        }

        if (blank($this->record->slug) && filled($this->record->name)) {
            $this->record->slug = Str::slug($this->record->name.'-'.$this->record->sku);
        }

        if (blank($this->record->status)) {
            $this->record->status = 'draft';
        }
    }

    public function saveRecord(): void
    {
        DB::transaction(function (): void {
            parent::saveRecord();

            if (! $this->shouldRecordStockMovement) {
                return;
            }

            $quantityAfter = (int) $this->record->stock_quantity;
            $quantityDelta = $quantityAfter - ($this->previousStockQuantity ?? 0);

            if ($quantityDelta === 0) {
                return;
            }

            InventoryMovement::query()->create([
                'product_id' => $this->record->id,
                'user_id' => auth()->id(),
                'quantity_delta' => $quantityDelta,
                'quantity_after' => $quantityAfter,
                'reason' => $quantityDelta > 0 ? 'stock_received' : 'stock_correction',
                'reference' => 'Product import',
            ]);
        });
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your product import has completed and '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to import.';
        }

        return $body;
    }
}
