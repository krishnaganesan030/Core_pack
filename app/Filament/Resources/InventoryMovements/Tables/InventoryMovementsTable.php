<?php

namespace App\Filament\Resources\InventoryMovements\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('product.name')->label('Product')->searchable(),
                TextColumn::make('quantity_delta')->label('Change')->sortable(),
                TextColumn::make('quantity_after')->label('Stock after'),
                TextColumn::make('reason')->badge(),
                TextColumn::make('reference')->searchable()->placeholder('—'),
                TextColumn::make('user.name')->label('Recorded by')->placeholder('System'),
            ])
            ->filters([
                SelectFilter::make('reason')->options(['stock_received' => 'Stock received', 'stock_correction' => 'Stock correction', 'damaged' => 'Damaged or written off', 'returned' => 'Returned', 'order_reserved' => 'Order reserved', 'order_cancelled' => 'Order cancelled']),
            ]);
    }
}
