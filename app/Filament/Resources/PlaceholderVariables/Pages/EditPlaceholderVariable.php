<?php

namespace App\Filament\Resources\PlaceholderVariables\Pages;

use App\Filament\Resources\PlaceholderVariables\PlaceholderVariableResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPlaceholderVariable extends EditRecord
{
    protected static string $resource = PlaceholderVariableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
