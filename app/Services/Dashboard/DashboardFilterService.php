<?php

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;

class DashboardFilterService
{
    /** @return array<string, string> */
    public function periodLabels(): array
    {
        return [
            '7d' => 'Last 7 Days',
            '15d' => 'Last 15 Days',
            '30d' => 'Last 30 Days',
            '3m' => 'Last 3 Months',
            '6m' => 'Last 6 Months',
            'year' => 'Last 1 Year',
        ];
    }

    /** @return array<string, array<string, string>> */
    public static function defaultSectionFilters(): array
    {
        return [
            'product' => ['parent_category_id' => '', 'child_category_id' => '', 'status' => '', 'stock_status' => ''],
            'contact' => ['status' => '', 'search' => ''],
            'newsletter' => ['subscription_status' => '', 'search' => ''],
            'recent_orders' => ['order_status' => '', 'payment_status' => ''],
            'recent_customers' => ['search' => '', 'registration_period' => '', 'status' => ''],
            'category_chart' => ['parent_category_id' => '', 'child_category_id' => ''],
            'order_distribution' => [],
            'revenue' => [],
        ];
    }

    /** @return array{valid: bool, error: ?string, label: string, start: CarbonImmutable, end: CarbonImmutable, prev_start: CarbonImmutable, prev_end: CarbonImmutable} */
    public function resolveDateRange(string $period, string $customFrom = '', string $customTo = ''): array
    {
        $now = CarbonImmutable::now();

        if ($period === 'custom') {
            try {
                $start = CarbonImmutable::parse($customFrom)->startOfDay();
                $end = CarbonImmutable::parse($customTo)->endOfDay();
                if ($end->lt($start)) {
                    $start = $now->subDays(29)->startOfDay();
                    $end = $now->endOfDay();

                    return [
                        'valid' => false,
                        'error' => 'End date cannot be earlier than start date.',
                        'label' => 'Last 30 Days',
                        'start' => $start,
                        'end' => $end,
                        'prev_start' => $start->subDays(30),
                        'prev_end' => $start->subSecond(),
                    ];
                }
                $days = max(1, (int) $start->diffInDays($end) + 1);

                return [
                    'valid' => true,
                    'error' => null,
                    'label' => 'Custom Range',
                    'start' => $start,
                    'end' => $end,
                    'prev_start' => $start->subDays($days),
                    'prev_end' => $start->subSecond(),
                ];
            } catch (\Throwable) {
                $start = $now->subDays(29)->startOfDay();
                $end = $now->endOfDay();

                return [
                    'valid' => false,
                    'error' => 'Invalid custom date format.',
                    'label' => 'Last 30 Days',
                    'start' => $start,
                    'end' => $end,
                    'prev_start' => $start->subDays(30),
                    'prev_end' => $start->subSecond(),
                ];
            }
        }

        $days = match ($period) {
            '7d' => 7,
            '15d' => 15,
            '3m' => 90,
            '6m' => 180,
            'year' => 365,
            default => 30,
        };

        $start = $now->subDays($days - 1)->startOfDay();
        $end = $now->endOfDay();

        return [
            'valid' => true,
            'error' => null,
            'label' => $this->periodLabels()[$period] ?? 'Last 30 Days',
            'start' => $start,
            'end' => $end,
            'prev_start' => $start->subDays($days),
            'prev_end' => $start->subSecond(),
        ];
    }

    /** @param array<string, array<string, mixed>> $filters */
    public function countActiveFilters(array $filters): int
    {
        $count = 0;
        foreach ($filters as $section) {
            if (! is_array($section)) {
                continue;
            }
            foreach ($section as $val) {
                if ($val !== '' && $val !== null) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
