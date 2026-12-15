<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Filament\Support\SheStyleUi;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->weight('bold')->color('primary'),
                TextColumn::make('discount_type')->badge()->color('info'),
                TextColumn::make('discount_value')->label('Discount Value')
                    ->formatStateUsing(fn ($state, $record) => $record->discount_type === 'percent' ? "{$state}% OFF" : '₹'.number_format(((int) $state) / 100, 2)),
                TextColumn::make('ends_at')->dateTime()->placeholder('Never expires')->label('Expiry Date'),
                IconColumn::make('is_active')->label('Status')->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50])
            ->filters([SelectFilter::make('discount_type')->options(['fixed' => 'Fixed amount', 'percent' => 'Percentage'])])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Edit Coupon'),
            ]);

        return SheStyleUi::decorateListTable($table);
    }
}
