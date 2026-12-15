<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['parent_name'])) {
            $parentName = trim($data['parent_name']);
            $parent = Category::query()
                ->whereNull('parent_id')
                ->where(function ($q) use ($parentName) {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($parentName)])
                        ->orWhere('slug', Str::slug($parentName));
                })
                ->first();

            if (! $parent) {
                $parent = Category::create([
                    'name' => Str::headline(str_replace(['_', '-'], ' ', $parentName)),
                    'slug' => Str::slug($parentName),
                    'parent_id' => null,
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
            }

            $data['parent_id'] = $parent->id;
        } else {
            $data['parent_id'] = null;
        }

        unset($data['parent_name']);

        return $data;
    }
}
