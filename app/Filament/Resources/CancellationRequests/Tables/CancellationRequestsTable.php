<?php

namespace App\Filament\Resources\CancellationRequests\Tables;

use App\Models\CancellationRequest;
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

class CancellationRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.number')->label('Order')->searchable(),
                TextColumn::make('user.name')->label('Customer')->searchable(),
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
                    ->modalHeading('Approve Order Cancellation')
                    ->modalDescription('Approving this cancellation will mark the order as cancelled, return reserved items to stock, and place any paid amount into refund review.')
                    ->visible(fn (CancellationRequest $record): bool => $record->status === 'pending')
                    ->action(function (CancellationRequest $record, OrderStatusService $service): void {
                        $service->approveCancellation($record, Auth::id() ?? 1);

                        Notification::make()
                            ->success()
                            ->title('Cancellation Approved')
                            ->body("Order #{$record->order->number} cancelled and stock restocked.")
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
                            ->placeholder('Explain why this cancellation request is being rejected...'),
                    ])
                    ->modalHeading('Reject Order Cancellation')
                    ->visible(fn (CancellationRequest $record): bool => $record->status === 'pending')
                    ->action(function (CancellationRequest $record, array $data, OrderStatusService $service): void {
                        $service->rejectCancellation($record, Auth::id() ?? 1, $data['rejection_reason']);

                        Notification::make()
                            ->warning()
                            ->title('Cancellation Rejected')
                            ->body("Order #{$record->order->number} cancellation request was rejected.")
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }
}
