<?php

namespace App\Filament\Resources\FaqCategories\Pages;

use App\Filament\Resources\FaqCategories\FaqCategoryResource;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListFaqCategories extends ListRecords
{
    protected static string $resource = FaqCategoryResource::class;

    public function getTitle(): string|Htmlable
    {
        return SheStyleUi::heading('FAQ Categories', 'faq');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add New Category')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->slideOver(false)
                ->modalHeading('Create FAQ Category')
                ->modalDescription('Organize help center questions into clear storefront categories.')
                ->modalWidth('lg')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
