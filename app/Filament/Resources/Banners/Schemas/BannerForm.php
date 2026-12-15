<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Banner')->schema([
                    TextInput::make('title')->label('Heading')->required()->maxLength(255),
                    Textarea::make('description')->rows(3)->maxLength(2000)->columnSpanFull(),
                    FileUpload::make('image_path')->image()->disk('public')->directory('banners')->required()->columnSpanFull(),
                    TextInput::make('image_alt_text')->label('Image alt text')->maxLength(255),
                    TextInput::make('button_label'),
                    TextInput::make('button_url')->maxLength(2048)->helperText('Use a relative path or a complete HTTP(S) URL.'),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_active')->default(true),
                    DateTimePicker::make('starts_at'),
                    DateTimePicker::make('ends_at'),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
