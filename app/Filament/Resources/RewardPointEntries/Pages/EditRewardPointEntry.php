<?php

namespace App\Filament\Resources\RewardPointEntries\Pages;

use App\Filament\Resources\RewardPointEntries\RewardPointEntryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRewardPointEntry extends EditRecord
{
    protected static string $resource = RewardPointEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
