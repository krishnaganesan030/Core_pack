<?php

namespace App\Services\Dashboard;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DashboardChartService
{
    /** @return array<string, mixed> */
    public function buildPerformanceSeries(array $dateRange, array $filters = []): array
    {
        /** @var CarbonImmutable $start */
        $start = $dateRange['start'];
        /** @var CarbonImmutable $end */
        $end = $dateRange['end'];

        $orders = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->get(['id', 'total_minor', 'status', 'created_at']);

        $days = max(1, (int) $start->diffInDays($end) + 1);
        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $start->addDays($i);
            $key = $d->format('Y-m-d');
            $buckets[$key] = [
                'label' => $d->format('M j'),
                'full_label' => $d->format('M j, Y'),
                'revenue' => 0.0,
                'order_count' => 0,
            ];
        }

        foreach ($orders as $o) {
            $k = $o->created_at->format('Y-m-d');
            if (isset($buckets[$k])) {
                $buckets[$k]['revenue'] += ((int) $o->total_minor) / 100;
                $buckets[$k]['order_count']++;
            }
        }

        $totalRev = array_sum(array_column($buckets, 'revenue'));
        $totalOrd = array_sum(array_column($buckets, 'order_count'));
        $fulfilled = $orders->where('status', 'delivered')->count();
        $maxRev = max(1.0, max(array_column($buckets, 'revenue') ?: [1.0]));
        $maxOrd = max(1, max(array_column($buckets, 'order_count') ?: [1]));

        $count = max(1, count($buckets));
        $plotW = 1092.0;
        $stepW = $plotW / $count;
        $barW = min(28.0, max(6.0, $stepW * 0.55));
        $depthX = min(7.0, $barW * 0.25);

        $points = collect();
        $idx = 0;
        $revMaPoints = [];
        $ordLinePoints = [];
        $ordMaPoints = [];
        $revList = array_column($buckets, 'revenue');
        $ordList = array_column($buckets, 'order_count');

        foreach ($buckets as $b) {
            $cx = 64.0 + ($idx + 0.5) * $stepW;
            $barH = ($b['revenue'] / $maxRev) * 242.0;
            $barY = 272.0 - $barH;
            $barX = $cx - ($barW / 2.0);

            $sliceStart = max(0, $idx - 2);
            $revMa = array_sum(array_slice($revList, $sliceStart, $idx - $sliceStart + 1)) / ($idx - $sliceStart + 1);
            $ordMa = array_sum(array_slice($ordList, $sliceStart, $idx - $sliceStart + 1)) / ($idx - $sliceStart + 1);

            $revMaY = 272.0 - (($revMa / $maxRev) * 242.0);
            $ordY = 272.0 - (($b['order_count'] / $maxOrd) * 242.0);
            $ordMaY = 272.0 - (($ordMa / $maxOrd) * 242.0);

            $revMaPoints[] = round($cx, 1).','.round($revMaY, 1);
            $ordLinePoints[] = round($cx, 1).','.round($ordY, 1);
            $ordMaPoints[] = round($cx, 1).','.round($ordMaY, 1);

            $aov = $b['order_count'] > 0 ? $b['revenue'] / $b['order_count'] : 0.0;

            $points->push([
                'label' => $b['label'],
                'full_label' => $b['full_label'],
                'revenue' => $b['revenue'],
                'rev_formatted' => '₹'.number_format($b['revenue'], 2),
                'rev_ma_formatted' => '₹'.number_format($revMa, 2),
                'order_count' => $b['order_count'],
                'ord_formatted' => $b['order_count'].' orders',
                'ord_ma' => round($ordMa, 1),
                'aov_formatted' => '₹'.number_format($aov, 2),
                'x' => round($cx, 1),
                'bar_x' => round($barX, 1),
                'bar_y' => round($barY, 1),
                'bar_w' => round($barW, 1),
                'bar_h' => round($barH, 1),
                'depth_x' => round($depthX, 1),
                'rev_ma_y' => round($revMaY, 1),
                'ord_y' => round($ordY, 1),
                'rev_top_pts' => round($barX, 1).','.round($barY, 1).' '.round($barX + $depthX, 1).','.round($barY - $depthX, 1).' '.round($barX + $barW + $depthX, 1).','.round($barY - $depthX, 1).' '.round($barX + $barW, 1).','.round($barY, 1),
                'rev_side_pts' => round($barX + $barW, 1).','.round($barY, 1).' '.round($barX + $barW + $depthX, 1).','.round($barY - $depthX, 1).' '.round($barX + $barW + $depthX, 1).','.round(272 - $depthX, 1).' '.round($barX + $barW, 1).',272',
            ]);
            $idx++;
        }

        $avgRev = $totalRev / $count;
        $avgOrd = $totalOrd / $count;
        $peakRev = $points->sortByDesc('revenue')->first();
        $peakOrd = $points->sortByDesc('order_count')->first();

        return [
            'chartPoints' => $points,
            'hasRevenueData' => $totalRev > 0,
            'hasOrderChartData' => $totalOrd > 0,
            'total_revenue_formatted' => '₹'.number_format($totalRev, 2),
            'avg_daily_rev_formatted' => '₹'.number_format($avgRev, 0),
            'avg_order_value_formatted' => '₹'.number_format($totalOrd > 0 ? $totalRev / $totalOrd : 0, 2),
            'peak_rev_label' => $peakRev['label'] ?? '—',
            'peak_rev_formatted' => $peakRev['rev_formatted'] ?? '₹0.00',
            'total_orders' => $totalOrd,
            'avg_daily_orders_formatted' => number_format($avgOrd, 1),
            'fulfilled_orders' => $fulfilled,
            'fulfilled_rate' => $totalOrd > 0 ? round(($fulfilled / $totalOrd) * 100, 1) : 0,
            'peak_ord_label' => $peakOrd['label'] ?? '—',
            'peak_ord_count' => $peakOrd['order_count'] ?? 0,
            'avgRevY' => round(272.0 - (($avgRev / $maxRev) * 242.0), 1),
            'avgOrdY' => round(272.0 - (($avgOrd / $maxOrd) * 242.0), 1),
            'revMaPath' => count($revMaPoints) > 1 ? 'M '.implode(' L ', $revMaPoints) : '',
            'ordLinePath' => count($ordLinePoints) > 1 ? 'M '.implode(' L ', $ordLinePoints) : '',
            'ordMaPath' => count($ordMaPoints) > 1 ? 'M '.implode(' L ', $ordMaPoints) : '',
            'ordAreaPath' => count($ordLinePoints) > 1 ? 'M '.$points->first()['x'].',272 L '.implode(' L ', $ordLinePoints).' L '.$points->last()['x'].',272 Z' : '',
            'revYLabels' => [
                '₹'.number_format($maxRev, 0),
                '₹'.number_format($maxRev * 0.75, 0),
                '₹'.number_format($maxRev * 0.5, 0),
                '₹'.number_format($maxRev * 0.25, 0),
                '₹0',
            ],
            'ordYLabels' => [
                (string) $maxOrd,
                (string) round($maxOrd * 0.75),
                (string) round($maxOrd * 0.5),
                (string) round($maxOrd * 0.25),
                '0',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function buildOrderStatusDistribution(array $dateRange, array $filters = [], string $selectedSlice = ''): array
    {
        $orders = Order::query()
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->get(['status', 'total_minor']);

        $total = $orders->count();
        $colors = [
            'confirmed' => '#3695FF',
            'shipped' => '#713BFF',
            'in_transit' => '#F59E36',
            'out_for_delivery' => '#13B99A',
            'delivered' => '#16B981',
            'cancelled' => '#F04452',
            'returned' => '#8992A8',
        ];

        $items = [];
        foreach ($orders->groupBy('status') as $status => $group) {
            $rev = $group->sum('total_minor') / 100;
            $items[] = [
                'key' => $status,
                'label' => str($status)->replace('_', ' ')->title()->toString(),
                'count' => $group->count(),
                'pct' => $total > 0 ? round(($group->count() / $total) * 100, 1) : 0,
                'revenue_formatted' => '₹'.number_format($rev, 2),
                'color' => $colors[$status] ?? '#713BFF',
                'selected' => $selectedSlice === $status,
                'dimmed' => $selectedSlice !== '' && $selectedSlice !== $status,
            ];
        }

        return [
            'hasData' => $total > 0,
            'arcs' => [],
            'items' => $items,
            'selectedItem' => $selectedSlice !== '' ? collect($items)->firstWhere('key', $selectedSlice) : null,
            'centerCount' => $total,
            'centerTitle' => 'Orders',
        ];
    }
}
