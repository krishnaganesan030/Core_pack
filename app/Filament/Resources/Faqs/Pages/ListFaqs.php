<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListFaqs extends ListRecords
{
    protected static string $resource = FaqResource::class;

    public function getTitle(): string|Htmlable
    {
        return SheStyleUi::heading('FAQ', 'faq');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageCategories')
                ->label('FAQ Categories')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('gray')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-white'])
                ->url(fn (): string => route('filament.admin.resources.faq-categories.index'))
                ->visible(fn (): bool => auth()->user()?->canManage('faq_categories.manage') ?? false),
            CreateAction::make()
                ->label('Add New FAQ')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
