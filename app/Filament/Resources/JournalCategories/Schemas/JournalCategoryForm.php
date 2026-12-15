<?php

namespace App\Filament\Resources\JournalCategories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JournalCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::fields());
    }

    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('Category Name')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')
                ->label('URL Slug')
                ->required(),
            TextInput::make('sort_order')
                ->label('Sort Order')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),
            Select::make('status')
                ->label('Status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->default('active')
                ->native(false)
                ->required()
                ->afterStateHydrated(function (Select $component, mixed $state): void {
                    $normalized = strtolower((string) $state);
                    $component->state(in_array($normalized, ['active', 'published', '1', 'true'], true) ? 'active' : 'inactive');
                }),
        ];
    }
}
