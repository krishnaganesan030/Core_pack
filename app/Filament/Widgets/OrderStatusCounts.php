<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatusCounts extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $statuses = Order::query()
            ->select('status')
            ->selectRaw('COUNT(*) as status_count')
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('status_count', 'status');

        if ($statuses->isEmpty()) {
            return [Stat::make('Order statuses', 'No orders')->description('There are no order records yet')->color('gray')];
        }

        return $statuses->map(fn (int|string $count, string $status): Stat => Stat::make('Orders: '.str($status)->headline(), number_format((int) $count))
            ->description('Current order status count')
            ->color(match ($status) {
                'cancelled', 'failed' => 'danger',
                'delivered', 'returned' => 'success',
                'pending_payment', 'refund_pending' => 'warning',
                default => 'info',
            }))->values()->all();
    }
}
