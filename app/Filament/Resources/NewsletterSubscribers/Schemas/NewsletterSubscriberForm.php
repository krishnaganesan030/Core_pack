<?php

namespace App\Filament\Resources\NewsletterSubscribers\Schemas;

use App\Models\NewsletterSubscriber;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NewsletterSubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Subscription')->schema([
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                    Select::make('status')
                        ->options(['subscribed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'])
                        ->default('subscribed')
                        ->afterStateHydrated(fn (Select $component, ?NewsletterSubscriber $record): Select => $component->state($record?->unsubscribed_at ? 'unsubscribed' : 'subscribed'))
                        ->searchable()
                        ->required(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
