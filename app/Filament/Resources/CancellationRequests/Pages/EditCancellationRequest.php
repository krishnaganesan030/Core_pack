<?php

namespace App\Filament\Resources\CancellationRequests\Pages;

use App\Filament\Resources\CancellationRequests\CancellationRequestResource;
use App\Models\CancellationRequest;
use App\Services\OrderStatusService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditCancellationRequest extends EditRecord
{
    protected static string $resource = CancellationRequestResource::class;

    protected function afterSave(): void
    {
        /** @var CancellationRequest $record */
        $record = $this->getRecord();
        $order = $record->order;

        if ($record->status === 'approved' && $order && $order->status === 'cancellation_requested') {
            app(OrderStatusService::class)->approveCancellation($record, Auth::id() ?? 1, $record->comments);
        } elseif ($record->status === 'rejected' && $order && $order->status === 'cancellation_requested') {
            app(OrderStatusService::class)->rejectCancellation($record, Auth::id() ?? 1, $record->comments ?: 'Rejected via admin edit.');
        }
    }
}
