<?php

namespace App\Filament\Resources\ProductAttributes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductAttributeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Attribute details')->schema([
                    TextInput::make('name')->required()->maxLength(120)->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set): mixed => $set('slug', Str::slug((string) $state))),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash()->maxLength(120),
                    Select::make('type')->options(['text' => 'Text', 'number' => 'Number', 'select' => 'Select', 'color' => 'Color'])->required()->default('text')->live(),
                    TagsInput::make('options')->visible(fn (callable $get): bool => $get('type') === 'select')->helperText('Add the allowed choices for select attributes.')->columnSpanFull(),
                    Toggle::make('is_required')->label('Required for products'),
                    Toggle::make('is_active')->default(true),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
