<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer address')->schema([
                    Select::make('user_id')->relationship('user', 'name')->searchable()->preload()->required(),
                    TextInput::make('label')->maxLength(80),
                    TextInput::make('recipient_name')->required()->maxLength(255),
                    TextInput::make('phone')->tel()->required()->maxLength(30),
                    TextInput::make('line_1')->required()->maxLength(255)->columnSpanFull(),
                    TextInput::make('line_2')->maxLength(255)->columnSpanFull(),
                    TextInput::make('city')->required()->maxLength(100),
                    TextInput::make('state')->required()->maxLength(100),
                    TextInput::make('postal_code')->required()->maxLength(20),
                    TextInput::make('country_code')->required()->length(2)->default('IN'),
                    Toggle::make('is_default')->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
