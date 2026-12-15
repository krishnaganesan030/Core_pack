<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (array_key_exists('is_active', $data)) {
            $data['status'] = $data['is_active'] ? 'active' : 'inactive';
        }
        if (array_key_exists('is_popular', $data)) {
            $data['is_best_seller'] = (bool) $data['is_popular'];
            $data['is_trending'] = (bool) $data['is_popular'];
        }

        return $data;
    }
}
