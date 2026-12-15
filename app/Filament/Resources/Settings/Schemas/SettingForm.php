<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Store setting')->schema([
                    TextInput::make('key')
                        ->label('Setting key')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z][a-z0-9_.]*$/i', 'not_regex:/secret|password|token|credential|private|access[_\\.]?key|api[_\\.]?key/i'])
                        ->disabledOn('edit')
                        ->helperText('Use a unique lowercase key such as shipping_flat_minor. Do not store passwords, API keys, tokens, or provider credentials here.'),
                    Textarea::make('value')
                        ->rows(3)
                        ->visible(fn (Get $get): bool => ! preg_match('/secret|password|token|credential|private|access[_\\.]?key|api[_\\.]?key/i', (string) $get('key')))
                        ->dehydrated(fn (Get $get): bool => ! preg_match('/secret|password|token|credential|private|access[_\\.]?key|api[_\\.]?key/i', (string) $get('key')))
                        ->helperText('Use approved, non-secret store configuration only. Provider credentials belong in deployment environment secrets.')
                        ->columnSpanFull(),
                    Toggle::make('is_pending')->label('Needs business review')->default(true),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
