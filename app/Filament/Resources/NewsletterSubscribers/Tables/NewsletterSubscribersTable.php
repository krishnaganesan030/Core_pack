<?php

namespace App\Filament\Resources\NewsletterSubscribers\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class NewsletterSubscribersTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('status')
                    ->state(fn ($record): string => $record->unsubscribed_at ? 'Unsubscribed' : 'Subscribed')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Subscribed' ? 'success' : 'gray'),
                TextColumn::make('subscribed_at')->label('Subscribed')->dateTime('M j, Y g:i A')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Unsubscribed')->dateTime('M j, Y g:i A')->placeholder('—'),
            ])
            ->filters([
                Filter::make('status')
                    ->schema([Select::make('value')->label('Status')->options(['subscribed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'])->placeholder('All statuses')->searchable()])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'subscribed' => $query->whereNull('unsubscribed_at'),
                        'unsubscribed' => $query->whereNotNull('unsubscribed_at'),
                        default => $query,
                    }),
                DateRangeFilter::make(['subscribed_at' => 'Subscribed date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                Action::make('toggle_subscription')
                    ->label(fn (NewsletterSubscriber $record): string => $record->unsubscribed_at ? 'Subscribe' : 'Unsubscribe')
                    ->icon(fn (NewsletterSubscriber $record): string => $record->unsubscribed_at ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle')
                    ->color(fn (NewsletterSubscriber $record): string => $record->unsubscribed_at ? 'success' : 'warning')
                    ->action(fn (NewsletterSubscriber $record) => $record->update($record->unsubscribed_at
                        ? ['unsubscribed_at' => null, 'subscribed_at' => $record->subscribed_at ?? now()]
                        : ['unsubscribed_at' => now()])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('subscribe')
                        ->label('Subscribe selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each(fn (NewsletterSubscriber $record) => $record->update([
                            'unsubscribed_at' => null,
                            'subscribed_at' => $record->subscribed_at ?? now(),
                        ]))),
                    BulkAction::make('unsubscribe')
                        ->label('Unsubscribe selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->action(fn (Collection $records) => $records->each(fn (NewsletterSubscriber $record) => $record->update([
                            'unsubscribed_at' => now(),
                        ]))),
                    DeleteBulkAction::make(),
                ])->extraAttributes(['class' => 'ss-bulk-pill']),
            ])
            ->defaultSort('subscribed_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('subscriber')->pluralModelLabel('subscribers');

        return SheStyleUi::decorateListTable($table);
    }
}
