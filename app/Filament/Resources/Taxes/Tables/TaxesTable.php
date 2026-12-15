<?php

namespace App\Filament\Resources\Taxes\Tables;

use App\Filament\Support\DateRangeFilter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TaxesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Taxes\TaxResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('min_order_amount')->label('Min. Order Value (₹)')->money('INR')->sortable(),
                TextColumn::make('max_order_amount')->label('Max. Order Value (₹)')->formatStateUsing(fn ($state): string => $state === null ? 'No limit' : '₹'.number_format((float) $state, 2))->sortable(),
                TextColumn::make('rate_basis_points')->label('Rate (%)')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).'%')->sortable(),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status'),
                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make()->url(fn ($record): string => \App\Filament\Resources\Taxes\TaxResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
