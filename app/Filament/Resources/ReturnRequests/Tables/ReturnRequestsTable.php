<?php

namespace App\Filament\Resources\ReturnRequests\Tables;

use App\Models\ReturnRequest;
use App\Services\OrderStatusService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ReturnRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('orderItem.product_name')->label('Product')->searchable(),
                TextColumn::make('user.name')->label('Customer')->searchable(),
                TextColumn::make('quantity')->sortable(),
                TextColumn::make('reason')->searchable()->limit(50),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Product Return')
                    ->modalDescription('Approving this return will mark the order as returned, restock the returned quantity to catalog inventory, and initiate refund review.')
                    ->visible(fn (ReturnRequest $record): bool => $record->status === 'pending')
                    ->action(function (ReturnRequest $record, OrderStatusService $service): void {
                        $service->approveReturn($record, Auth::id() ?? 1);

                        Notification::make()
                            ->success()
                            ->title('Return Approved')
                            ->body("Return for order #{$record->order->number} approved, stock restocked, and placed into refund review.")
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Reason for Rejection')
                            ->required()
                            ->maxLength(1000)
                            ->placeholder('Explain why this return request is being rejected...'),
                    ])
                    ->modalHeading('Reject Product Return')
                    ->visible(fn (ReturnRequest $record): bool => $record->status === 'pending')
                    ->action(function (ReturnRequest $record, array $data, OrderStatusService $service): void {
                        $service->rejectReturn($record, Auth::id() ?? 1, $data['rejection_reason']);

                        Notification::make()
                            ->warning()
                            ->title('Return Rejected')
                            ->body("Return request for order #{$record->order->number} was rejected.")
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }
}
