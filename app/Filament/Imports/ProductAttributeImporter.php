<?php

namespace App\Filament\Imports;

use App\Models\ProductAttribute;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class ProductAttributeImporter extends Importer
{
    protected static ?string $model = ProductAttribute::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')->requiredMappingForNewRecordsOnly()->rules(['required', 'string', 'max:120']),
            ImportColumn::make('slug')->requiredMappingForNewRecordsOnly()->rules(['required', 'string', 'alpha_dash', 'max:120']),
            ImportColumn::make('type')->requiredMappingForNewRecordsOnly()->rules(['required', 'in:text,number,select,color']),
            ImportColumn::make('options')->ignoreBlankState()->rules(['nullable', 'string', 'max:2000']),
            ImportColumn::make('is_required')->ignoreBlankState()->rules(['nullable', 'in:0,1,true,false']),
            ImportColumn::make('is_active')->ignoreBlankState()->rules(['nullable', 'in:0,1,true,false']),
        ];
    }

    public function resolveRecord(): ProductAttribute
    {
        return ProductAttribute::query()->firstOrNew(['slug' => $this->data['slug'] ?? null]);
    }

    protected function beforeSave(): void
    {
        if (blank($this->record->slug) && filled($this->record->name)) {
            $this->record->slug = Str::slug($this->record->name);
        }

        if (isset($this->data['options'])) {
            $this->record->options = array_values(array_filter(array_map('trim', explode('|', (string) $this->data['options']))));
        }

        foreach (['is_required', 'is_active'] as $flag) {
            if (isset($this->data[$flag])) {
                $this->record->{$flag} = filter_var($this->data[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Product attribute import completed: '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed.';
        }

        return $body;
    }
}
