<?php

namespace App\Filament\Resources\PlaceholderVariables\Pages;

use App\Filament\Resources\PlaceholderVariables\PlaceholderVariableResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListPlaceholderVariables extends ListRecords
{
    protected static string $resource = PlaceholderVariableResource::class;

    public function getSubheading(): ?string
    {
        return 'Note: Storefront variable values are synced from System → Settings. To change these values, please update them in Settings.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('New Placeholder Variable')
                ->icon('heroicon-o-plus')
                ->url(fn (): string => PlaceholderVariableResource::getUrl('create')),
        ];
    }
}
