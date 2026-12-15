<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Actions\SendNewsletterCampaign;
use App\Filament\Exports\NewsletterSubscriberExporter;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    public function mount(): void
    {
        parent::mount();

        \App\Models\NewsletterSubscriber::query()
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make('exportSubscribers')
                ->label('Export subscribers')
                ->icon('heroicon-o-arrow-down-tray')
                ->exporter(NewsletterSubscriberExporter::class)
                ->color('gray'),
            Action::make('sendNewsletter')
                ->label('Send newsletter')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->schema([
                    TextInput::make('title')->label('Subject')->required()->maxLength(255),
                    RichEditor::make('content')
                        ->label('Body')
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'link'],
                            ['h2', 'h3'],
                            ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                            ['attachFiles'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('newsletter-campaigns')
                        ->fileAttachmentsVisibility('public')
                        ->preventFileAttachmentPathTampering(allowFilePathUsing: fn (string $file): bool => str_starts_with($file, 'newsletter-campaigns/'))
                        ->minHeight('10rem')
                        ->maxHeight('16rem')
                        ->required()
                        ->maxLength(20000)
                        ->columnSpanFull(),
                ])
                ->modalWidth('3xl')
                ->modalHeading('Send a newsletter')
                ->modalDescription('This message will be sent to every currently subscribed email address.')
                ->modalSubmitActionLabel('Send newsletter')
                ->action(function (array $data, SendNewsletterCampaign $sendNewsletterCampaign): void {
                    $result = $sendNewsletterCampaign->handle($data['title'], $data['content']);

                    if ($result['total'] === 0) {
                        Notification::make()
                            ->warning()
                            ->title('No active subscribers')
                            ->body('There are no active newsletter subscribers to send this campaign to.')
                            ->send();

                        return;
                    }

                    if ($result['failed'] > 0 && $result['sent'] === 0) {
                        Notification::make()
                            ->danger()
                            ->title('Newsletter dispatch failed')
                            ->body("Could not deliver emails to {$result['failed']} subscriber(s). Please check SMTP logs.")
                            ->send();

                        return;
                    }

                    if ($result['failed'] > 0) {
                        Notification::make()
                            ->warning()
                            ->title('Newsletter partially sent')
                            ->body("Delivered to {$result['sent']} subscribers ({$result['failed']} failed).")
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Newsletter sent successfully')
                        ->body("Delivered to all {$result['sent']} subscriber(s).")
                        ->send();
                })
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
            CreateAction::make()
                ->label('New Newsletter Subscriber')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->extraAttributes(['class' => 'ss-hdr-btn ss-hdr-btn-pink']),
        ];
    }
}
