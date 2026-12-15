<?php

namespace App\Filament\Resources\ReturnRequests\Pages;

use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Models\ReturnRequest;
use App\Services\OrderStatusService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditReturnRequest extends EditRecord
{
    protected static string $resource = ReturnRequestResource::class;

    protected function afterSave(): void
    {
        /** @var ReturnRequest $record */
        $record = $this->getRecord();
        $order = $record->order;

        if ($record->status === 'approved' && $order && $order->status === 'return_requested') {
            app(OrderStatusService::class)->approveReturn($record, Auth::id() ?? 1, $record->comments);
        } elseif ($record->status === 'rejected' && $order && $order->status === 'return_requested') {
            app(OrderStatusService::class)->rejectReturn($record, Auth::id() ?? 1, $record->comments ?: 'Rejected via admin edit.');
        }
    }
}
