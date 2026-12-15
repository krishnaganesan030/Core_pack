<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Filament\Resources\FaqCategories\Schemas\FaqCategoryForm;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Question and answer')->schema([
                    Select::make('category')
                        ->relationship(name: 'categoryRecord', titleAttribute: 'name')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->createOptionForm(FaqCategoryForm::fields())
                        ->editOptionForm(FaqCategoryForm::fields())
                        ->createOptionAction(fn (Action $action) => $action->authorize(fn (): bool => auth()->user()?->canManage('faq_categories.manage') ?? false))
                        ->editOptionAction(fn (Action $action, Select $component) => $action->authorize(fn (): bool => $component->getSelectedRecord() !== null && (auth()->user()?->canManage('faq_categories.manage') ?? false))),
                    TextInput::make('question')->required()->maxLength(500)->columnSpanFull(),
                    RichEditor::make('answer')->required()->columnSpanFull(),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    Select::make('is_published')
                        ->label('Status')
                        ->options([
                            1 => 'Active',
                            0 => 'Inactive',
                        ])
                        ->default(1)
                        ->native(false)
                        ->required(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
