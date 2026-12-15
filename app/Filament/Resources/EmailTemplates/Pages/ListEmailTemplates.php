<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\EmailTemplate;
use Database\Seeders\EmailTemplateSeeder;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListEmailTemplates extends ListRecords
{
    protected static string $resource = EmailTemplateResource::class;

    public function mount(): void
    {
        parent::mount();

        if (EmailTemplate::query()->count() === 0) {
            app(EmailTemplateSeeder::class)->run();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Add Email Template')
                ->icon('heroicon-o-plus')
                ->url(fn (): string => EmailTemplateResource::getUrl('create')),
        ];
    }
}
