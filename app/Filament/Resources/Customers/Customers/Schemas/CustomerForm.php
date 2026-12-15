<?php

namespace App\Filament\Resources\Customers\Customers\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer profile')->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->unique('users', 'email', ignoreRecord: true)
                        ->maxLength(255),
                    Select::make('role')
                        ->label('Role')
                        ->options([
                            'customer' => 'Customer',
                            'admin' => 'Admin',
                            'vendor' => 'Vendor',
                        ])
                        ->default('customer')
                        ->required(),
                    TextInput::make('phone')->tel()->maxLength(30),
                    TextInput::make('password')
                        ->password()
                        ->label('Password')
                        ->placeholder('Enter password or leave blank')
                        ->helperText(fn (string $operation): string => $operation === 'create'
                            ? 'Optional. If left blank, a secure random password is generated automatically.'
                            : 'Leave blank to keep current password.')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->revealable(),
                    DatePicker::make('date_of_birth')->label('Date of birth'),
                    Select::make('gender')->options([
                        'female' => 'Female',
                        'male' => 'Male',
                        'other' => 'Other',
                        'prefer_not_to_say' => 'Prefer not to say',
                    ])->placeholder('Not specified'),
                    Toggle::make('is_active')->label('Account active')->default(true),
                    Toggle::make('is_verified')
                        ->label('Mark account as verified')
                        ->helperText('Customer will be immediately verified without requiring OTP.')
                        ->default(true)
                        ->visible(fn (string $operation): bool => $operation === 'create'),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
