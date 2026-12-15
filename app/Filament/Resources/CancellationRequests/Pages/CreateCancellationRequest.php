<?php

namespace App\Filament\Resources\CancellationRequests\Pages;

use App\Filament\Resources\CancellationRequests\CancellationRequestResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCancellationRequest extends CreateRecord
{
    protected static string $resource = CancellationRequestResource::class;
}
