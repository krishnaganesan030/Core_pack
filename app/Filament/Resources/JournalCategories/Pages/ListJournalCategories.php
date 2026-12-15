<?php

namespace App\Filament\Resources\JournalCategories\Pages;

use App\Filament\Resources\JournalCategories\JournalCategoryResource;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListJournalCategories extends ListRecords
{
    protected static string $resource = JournalCategoryResource::class;

    public function getTitle(): string|Htmlable
    {
        return SheStyleUi::heading('Journal Categories', 'book');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add New Category')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->slideOver(false)
                ->modalWidth('lg')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
