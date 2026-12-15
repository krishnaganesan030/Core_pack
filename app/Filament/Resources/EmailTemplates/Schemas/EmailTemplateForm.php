<?php

namespace App\Filament\Resources\EmailTemplates\Schemas;

use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class EmailTemplateForm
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
                                Section::make('Template details')->schema([
                                    TextInput::make('name')->required()->maxLength(255),
                                    TextInput::make('key')->required()->unique(ignoreRecord: true)->maxLength(255)->live(onBlur: true),
                                    TextInput::make('subject')->required()->maxLength(255)->columnSpanFull(),
                                    MarkdownEditor::make('body')
                                        ->required()
                                        ->columnSpanFull(),
                                ])->columns(2),
                            ]),
                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 1])
                            ->schema([
                                Section::make('Template Settings & Placeholders')->schema([
                                    Toggle::make('is_active')
                                        ->label('Template enabled')
                                        ->onColor('success')
                                        ->offColor('gray'),
                                    View::make('filament.components.email-available-placeholders'),
                                ]),
                                Section::make('Static Placeholders')->schema([
                                    \App\Filament\Components\PlaceholderPalette::make('body')->columnSpanFull(),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
