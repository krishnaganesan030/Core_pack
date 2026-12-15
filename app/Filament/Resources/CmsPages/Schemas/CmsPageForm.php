<?php

namespace App\Filament\Resources\CmsPages\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class CmsPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make('Page details')->schema([
                                    TextInput::make('title')->label('Page Title')->required()->maxLength(255),
                                    TextInput::make('slug')->label('URL Slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                                    Toggle::make('status')
                                        ->label('Active (Published)')
                                        ->default(true)
                                        ->onColor('success')
                                        ->offColor('gray')
                                        ->dehydrateStateUsing(fn ($state): string => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? 'published' : 'draft')
                                        ->afterStateHydrated(fn ($component, $state) => $component->state($state === 'published' || $state === true || $state === 1)),
                                    Hidden::make('is_active')->default(true),
                                    Hidden::make('page_type')->default('policy'),
                                    RichEditor::make('body')->label('Page Content')->required()->columnSpanFull(),
                                ])->columns(2),
                            ]),
                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 1])
                            ->schema([
                                Section::make('Image')->schema([
                                    View::make('filament.components.media-picker-box')
                                        ->viewData(['fieldName' => 'featured_image_path']),
                                    FileUpload::make('featured_image_path')
                                        ->label('Featured Image')
                                        ->image()
                                        ->disk('public')
                                        ->directory('cms-pages')
                                        ->extraFieldWrapperAttributes(['class' => 'hidden']),
                                    TextInput::make('image_alt_text')
                                        ->label('Image Alt Text')
                                        ->maxLength(255),
                                ]),
                                Section::make('Static Placeholders')->schema([
                                    \App\Filament\Components\PlaceholderPalette::make('body')->columnSpanFull(),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
