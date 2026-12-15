<?php

namespace App\Filament\Resources\ContentSections\Tables;

use App\Filament\Support\SheStyleUi;
use App\Models\ContentSection;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContentSectionsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('page_key')->searchable()->sortable(),
                TextColumn::make('title')->searchable()->placeholder('—'),
                TextColumn::make('section_key')->searchable(),
                TextColumn::make('heading')->searchable()->limit(45),
                TextColumn::make('sort_order')->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->when(
                array_key_exists((string) request()->query('page_key'), ContentSection::pageOptions()),
                fn (Builder $query): Builder => $query->where('page_key', request()->query('page_key')),
            ))
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Edit Section'),
                DeleteAction::make()
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->tooltip('Delete Section')
                    ->requiresConfirmation(),
            ])
            ->defaultSort('sort_order')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('page section')->pluralModelLabel('page sections');

        return SheStyleUi::decorateListTable($table);
    }
}
