<?php

namespace App\Filament\Imports\Categories;

use App\Models\Category;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryImporter extends Importer
{
    protected static ?string $model = Category::class;

    protected static bool $shouldPreventFormulaInjection = true;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')->requiredMappingForNewRecordsOnly()->rules(['required', 'string', 'max:255']),
            ImportColumn::make('slug')->requiredMappingForNewRecordsOnly()->rules(['required', 'string', 'max:255']),
            ImportColumn::make('parent_id')->numeric()->ignoreBlankState()->rules(['nullable', 'integer', 'exists:categories,id']),
            ImportColumn::make('description')->ignoreBlankState()->rules(['nullable', 'string']),
            ImportColumn::make('image_alt_text')->ignoreBlankState()->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('sort_order')->numeric()->ignoreBlankState()->rules(['nullable', 'integer', 'min:0']),
            ImportColumn::make('is_active')->ignoreBlankState()->rules(['nullable', 'in:0,1,true,false']),
        ];
    }

    public function resolveRecord(): Category
    {
        return Category::query()->firstOrNew(['slug' => $this->data['slug'] ?? null]);
    }

    protected function beforeSave(): void
    {
        if (isset($this->data['parent_id']) && $this->record->exists) {
            $parent = Category::query()->find((int) $this->data['parent_id']);

            while ($parent) {
                if ($parent->is($this->record)) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'A category cannot be nested beneath itself or one of its descendants.',
                    ]);
                }

                $parent = $parent->parent;
            }
        }

        if (blank($this->record->slug) && filled($this->record->name)) {
            $this->record->slug = Str::slug($this->record->name);
        }

        if (isset($this->data['is_active'])) {
            $this->record->is_active = filter_var($this->data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Category import completed: '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed.';
        }

        return $body;
    }
}
