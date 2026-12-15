<?php

namespace App\Filament\Resources\Collections\Tables;

use App\Filament\Support\SheStyleUi;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CollectionsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Cover')
                    ->disk('public')
                    ->square()
                    ->size(50)
                    ->extraImgAttributes(['class' => 'rounded-xl shadow-xs border border-slate-200/80']),
                TextColumn::make('name')
                    ->label('Collection Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Catalog Size')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => "{$state} Products"),
                TextColumn::make('sort_order')
                    ->label('Display Order')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state): string => "Order #{$state}")
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Edit Collection'),
            ]);

        return SheStyleUi::decorateListTable($table);
    }
}
