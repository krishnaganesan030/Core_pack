<?php

namespace App\Filament\Resources\RewardPointEntries\Pages;

use App\Filament\Resources\RewardPointEntries\RewardPointEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRewardPointEntries extends ListRecords
{
    protected static string $resource = RewardPointEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
