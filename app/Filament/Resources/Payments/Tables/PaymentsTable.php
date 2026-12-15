<?php

namespace App\Filament\Resources\Payments\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('provider')->placeholder('Not configured'),
                TextColumn::make('method')->placeholder('Not configured'),
                TextColumn::make('status')->badge(),
                TextColumn::make('amount_minor')->label('Amount')->formatStateUsing(fn (int $state): string => '₹'.number_format($state / 100, 2)),
                TextColumn::make('provider_reference')->searchable()->placeholder('—'),
                TextColumn::make('verified_at')->dateTime()->placeholder('Unverified'),
            ])
            ->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'authorized' => 'Authorized', 'paid' => 'Paid', 'failed' => 'Failed', 'partially_refunded' => 'Partially refunded', 'refunded' => 'Refunded'])]);
    }
}
