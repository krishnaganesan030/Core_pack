<?php

namespace App\Filament\Resources\Blogs\Pages;

use App\Filament\Resources\Blogs\BlogResource;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListBlogs extends ListRecords
{
    protected static string $resource = BlogResource::class;

    public function getTitle(): string|Htmlable
    {
        return SheStyleUi::heading('Journal', 'journal');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageCategories')
                ->label('Journal Categories')
                ->icon('heroicon-o-book-open')
                ->url(fn (): string => route('filament.admin.resources.journal-categories.index'))
                ->visible(fn (): bool => auth()->user()?->canManage('journal_categories.manage') ?? false),
            Action::make('create')
                ->label('Add New Journal')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(fn (): string => BlogResource::getUrl('create'))
                ->visible(fn (): bool => BlogResource::canCreate())
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
