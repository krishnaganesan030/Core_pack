<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Category details')->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                    TextInput::make('parent_name')
                        ->label('Parent category')
                        ->placeholder('Type parent category (leave blank for main Category)')
                        ->helperText('Optional. Type parent category name, or leave blank if creating a top-level parent.')
                        ->datalist(fn (): array => Category::query()->whereNull('parent_id')->orderBy('name')->pluck('name')->all())
                        ->visible(fn (string $operation): bool => $operation === 'create'),
                    Select::make('parent_id')
                        ->label('Parent category')
                        ->helperText('Optional. Leave empty if this is a top-level parent category.')
                        ->placeholder('None (Top-level parent category)')
                        ->options(
                            fn (?Category $record): array => Category::query()
                                ->whereNull('parent_id')
                                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all(),
                        )
                        ->searchable()
                        ->preload()
                        ->visible(fn (string $operation, ?Category $record): bool => $operation === 'edit' && $record?->parent_id !== null),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_active')->label('Active')->default(true),
                    FileUpload::make('image_path')
                        ->label('Category Image')
                        ->image()
                        ->disk('public')
                        ->directory('categories')
                        ->openable()
                        ->downloadable(),
                    TextInput::make('image_alt_text')
                        ->label('Image Alt Text')
                        ->maxLength(255),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
