<?php

namespace App\Console\Commands;

use App\Services\OrderStatusSchedulerService;
use Illuminate\Console\Command;

class AdvanceOrderStatusesCommand extends Command
{
    protected $signature = 'orders:advance-statuses {--force : Execute progression even when the scheduler toggle is disabled}';

    protected $description = 'Advance due active orders through delivery tracking stages according to Store Settings';

    public function handle(OrderStatusSchedulerService $scheduler): int
    {
        $force = (bool) $this->option('force');

        if (! $force && ! $scheduler->isEnabled()) {
            $this->info('Order status scheduler is inactive. Exiting without modifying orders.');

            return self::SUCCESS;
        }

        $result = $scheduler->advanceDueOrders(force: $force);

        $this->info(sprintf(
            'Order scheduler completed: checked %d active order(s), updated %d, skipped %d.',
            $result['checked'],
            $result['updated'],
            $result['skipped'],
        ));

        return self::SUCCESS;
    }
}
