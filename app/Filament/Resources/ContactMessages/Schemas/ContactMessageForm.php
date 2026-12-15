<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer message')->schema([
                    TextInput::make('name')->disabled(),
                    TextInput::make('email')->email()->disabled(),
                    TextInput::make('phone')->tel()->disabled(),
                    TextInput::make('subject')->disabled(),
                    Textarea::make('message')->rows(8)->disabled()->columnSpanFull(),
                    Select::make('status')->options(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'])->searchable()->required()->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
