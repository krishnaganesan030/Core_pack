<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsletterSubscriber extends EditRecord
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $status = $data['status'] ?? 'subscribed';
        unset($data['status']);

        $data['unsubscribed_at'] = $status === 'unsubscribed' ? now() : null;
        $data['subscribed_at'] = $this->record->subscribed_at ?? now();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
