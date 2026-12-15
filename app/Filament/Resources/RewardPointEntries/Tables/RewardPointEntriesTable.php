<?php

namespace App\Filament\Resources\RewardPointEntries\Tables;

use App\Models\RewardPointEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RewardPointEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Customer')->searchable(),
                TextColumn::make('points_delta')->label('Points change')->sortable(),
                TextColumn::make('reason')->badge(),
                TextColumn::make('order.number')->label('Order')->placeholder('Manual entry'),
                TextColumn::make('expires_at')->dateTime()->placeholder('No expiry'),
            ])
            ->filters([
                SelectFilter::make('reason')->options(fn (): array => RewardPointEntry::query()->distinct()->orderBy('reason')->pluck('reason', 'reason')->all()),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
