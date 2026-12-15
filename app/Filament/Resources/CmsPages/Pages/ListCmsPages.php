<?php

namespace App\Filament\Resources\CmsPages\Pages;

use App\Filament\Resources\CmsPages\CmsPageResource;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListCmsPages extends ListRecords
{
    protected static string $resource = CmsPageResource::class;

    protected string $view = 'filament.resources.cms-pages.pages.list-cms-pages';

    public function getTitle(): string|Htmlable
    {
        return SheStyleUi::heading('CMS Pages', 'cms');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->url(fn (): string => CmsPageResource::getUrl('create'))
                ->label('Add New Page')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
