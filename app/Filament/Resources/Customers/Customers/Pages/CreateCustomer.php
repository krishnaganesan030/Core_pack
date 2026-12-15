<?php

namespace App\Filament\Resources\Customers\Customers\Pages;

use App\Filament\Resources\Customers\Customers\CustomerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['password'])) {
            $data['password'] = Str::random(16);
        }

        if (! empty($data['is_verified']) || ! isset($data['is_verified'])) {
            $data['email_verified_at'] = now();
        }

        unset($data['is_verified']);

        return $data;
    }
}
