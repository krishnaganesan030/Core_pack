<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderStatusSchedulerService
{
    /**
     * Linear active delivery stages matching this store's order workflow.
     *
     * @var list<array{key: string, label: string, timeline_name: string, timeline_status: string, fraction: float}>
     */
    public const STAGES = [
        [
            'key' => 'confirmed',
            'label' => 'Order Placed',
            'timeline_name' => 'ORDER PLACED',
            'timeline_status' => 'placed',
            'fraction' => 0.0,
        ],
        [
            'key' => 'shipped',
            'label' => 'Shipped',
            'timeline_name' => 'ORDER SHIPPED',
            'timeline_status' => 'shipped',
            'fraction' => 0.25,
        ],
        [
            'key' => 'in_transit',
            'label' => 'In Transit',
            'timeline_name' => 'IN TRANSIT',
            'timeline_status' => 'in_transit',
            'fraction' => 0.5,
        ],
        [
            'key' => 'out_for_delivery',
            'label' => 'Out for Delivery',
            'timeline_name' => 'OUT FOR DELIVERY',
            'timeline_status' => 'out_for_delivery',
            'fraction' => 0.75,
        ],
        [
            'key' => 'delivered',
            'label' => 'Delivered',
            'timeline_name' => 'DELIVERED',
            'timeline_status' => 'delivered',
            'fraction' => 1.0,
        ],
    ];

    /** @var list<string> */
    public const EXCLUDED_STATUSES = [
        'pending_payment',
        'cancellation_requested',
        'cancelled',
        'return_requested',
        'returned',
        'refund_pending',
        'refunded',
        'delivered',
    ];

    public const DEFAULT_DELIVERY_DAYS = 6;

    public const DEFAULT_UNIT = 'days';

    public const DEFAULT_CARRIER = 'Standard Delivery';

    public function __construct(private ?OrderStatusService $orderStatusService = null)
    {
        $this->orderStatusService = $orderStatusService ?? app(OrderStatusService::class);
    }

    public function isEnabled(): bool
    {
        $raw = $this->settingValue('order_scheduler_enabled');

        if ($raw === null) {
            return false;
        }

        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    public function configuredDeliveryDays(): ?int
    {
        $raw = $this->settingValue('shipping_delivery_days');

        if ($raw === null || ! is_numeric(trim($raw))) {
            return null;
        }

        return max(1, min(60, (int) $raw));
    }

    public function deliveryDays(): int
    {
        return $this->configuredDeliveryDays() ?? self::DEFAULT_DELIVERY_DAYS;
    }

    public function timingUnit(): string
    {
        $raw = strtolower(trim((string) ($this->settingValue('order_scheduler_unit') ?? self::DEFAULT_UNIT)));

        return $raw === 'minutes' ? 'minutes' : 'days';
    }

    public function defaultCarrier(): string
    {
        $carrier = $this->settingValue('shipping_carrier_default');

        return filled($carrier) ? trim((string) $carrier) : self::DEFAULT_CARRIER;
    }

    /**
     * Build the stage schedule offsets for a given delivery window and unit.
     *
     * @return list<array{
     *     step: int,
     *     key: string,
     *     label: string,
     *     timeline_name: string,
     *     timeline_status: string,
     *     fraction: float,
     *     offset_value: float,
     *     offset_seconds: int,
     *     offset_label: string
     * }>
     */
    public function stageSchedule(?int $deliveryDays = null, ?string $unit = null): array
    {
        $days = max(1, min(60, $deliveryDays ?? $this->deliveryDays()));
        $mode = ($unit ?? $this->timingUnit()) === 'minutes' ? 'minutes' : 'days';
        $unitSeconds = $mode === 'minutes' ? 60 : 86400;

        $schedule = [];

        foreach (self::STAGES as $index => $stage) {
            $offsetValue = round($days * $stage['fraction'], 2);
            $offsetSeconds = (int) round($days * $stage['fraction'] * $unitSeconds);
            if ($index > 0 && $offsetSeconds <= ($schedule[$index - 1]['offset_seconds'] ?? 0)) {
                $offsetSeconds = ($schedule[$index - 1]['offset_seconds'] ?? 0) + 1;
            }

            $schedule[] = [
                'step' => $index + 1,
                'key' => $stage['key'],
                'label' => $stage['label'],
                'timeline_name' => $stage['timeline_name'],
                'timeline_status' => $stage['timeline_status'],
                'fraction' => $stage['fraction'],
                'offset_value' => $offsetValue,
                'offset_seconds' => $offsetSeconds,
                'offset_label' => $this->formatOffsetLabel($offsetValue, $mode),
            ];
        }

        return $schedule;
    }

    /**
     * Advance all due active orders along the configured schedule.
     *
     * @return array{
     *     enabled: bool,
     *     checked: int,
     *     updated: int,
     *     skipped: int,
     *     transitions: list<array{order_id: int, order_number: string, from: string, to: string}>
     * }
     */
    public function advanceDueOrders(bool $force = false, ?CarbonImmutable $now = null): array
    {
        if (! $force && ! $this->isEnabled()) {
            return [
                'enabled' => false,
                'checked' => 0,
                'updated' => 0,
                'skipped' => 0,
                'transitions' => [],
            ];
        }

        $now = $now ?? CarbonImmutable::now();
        $deliveryDays = $this->deliveryDays();
        $unit = $this->timingUnit();
        $defaultCarrier = $this->defaultCarrier();
        $schedule = $this->stageSchedule($deliveryDays, $unit);

        $candidates = Order::query()
            ->whereIn('status', ['confirmed', 'placed', 'processing', 'shipped', 'in_transit', 'out_for_delivery'])
            ->orderBy('id')
            ->get(['id']);

        $checked = 0;
        $updated = 0;
        $skipped = 0;
        $transitions = [];

        foreach ($candidates as $candidate) {
            $checked++;

            $orderTransitions = DB::transaction(function () use ($candidate, $now, $deliveryDays, $unit, $defaultCarrier, $schedule): array {
                $lockedOrder = Order::query()
                    ->with(['statusHistory' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')])
                    ->lockForUpdate()
                    ->find($candidate->id);

                if (! $lockedOrder || in_array($lockedOrder->status, self::EXCLUDED_STATUSES, true)) {
                    return [];
                }

                $normalizedStage = $this->normalizeStage($lockedOrder->status);
                $currentIndex = $normalizedStage !== null ? $this->stageIndex($normalizedStage) : null;

                if ($currentIndex === null || $currentIndex >= count($schedule) - 1) {
                    return [];
                }

                $anchorTime = $this->anchorTimestampForStage($lockedOrder, $lockedOrder->status, $normalizedStage);
                $applied = [];
                $maxSteps = count($schedule);

                for ($step = 0; $step < $maxSteps && $currentIndex < count($schedule) - 1; $step++) {
                    $currentStage = $schedule[$currentIndex];
                    $nextStage = $schedule[$currentIndex + 1];
                    $stepSeconds = max(1, $nextStage['offset_seconds'] - $currentStage['offset_seconds']);
                    $dueAt = $anchorTime->addSeconds($stepSeconds);

                    if ($dueAt->gt($now)) {
                        break;
                    }

                    $fromStatus = $lockedOrder->status;
                    $carrier = filled($lockedOrder->shipping_carrier) ? trim((string) $lockedOrder->shipping_carrier) : $defaultCarrier;
                    $windowLabel = $unit === 'minutes'
                        ? "{$deliveryDays}-minute QA schedule"
                        : "{$deliveryDays}-day schedule";
                    $note = "Auto-updated to {$nextStage['label']} via {$carrier} ({$windowLabel}).";

                    $this->orderStatusService->transition($lockedOrder, $nextStage['key'], $note, null, forceAdmin: true);
                    $lockedOrder->refresh();

                    $applied[] = [
                        'order_id' => $lockedOrder->id,
                        'order_number' => $lockedOrder->number,
                        'from' => $fromStatus,
                        'to' => $nextStage['key'],
                    ];

                    $anchorTime = $dueAt;
                    $currentIndex++;
                }

                return $applied;
            });

            if ($orderTransitions !== []) {
                $updated++;
                array_push($transitions, ...$orderTransitions);
            } else {
                $skipped++;
            }
        }

        return [
            'enabled' => true,
            'checked' => $checked,
            'updated' => $updated,
            'skipped' => $skipped,
            'transitions' => $transitions,
        ];
    }

    /**
     * Build dynamic tracking, ETA, next-stage, and timeline metadata for an order.
     *
     * @return array<string, mixed>
     */
    public function trackingSummary(Order $order): array
    {
        $deliveryDays = $this->deliveryDays();
        $enabled = $this->isEnabled();
        $unit = $this->timingUnit();
        $carrier = filled($order->shipping_carrier) ? trim((string) $order->shipping_carrier) : $this->defaultCarrier();
        $schedule = $this->stageSchedule($deliveryDays, $unit);

        $histories = $order->relationLoaded('statusHistory')
            ? $order->statusHistory->sortBy([['created_at', 'desc'], ['id', 'desc']])->values()
            : $order->statusHistory()->orderByDesc('created_at')->orderByDesc('id')->get();

        $placedAt = CarbonImmutable::instance($order->placed_at ?? $order->created_at ?? now());
        $normalizedStage = $this->normalizeStage($order->status);
        $currentIndex = $normalizedStage !== null ? $this->stageIndex($normalizedStage) : null;
        $totalSeconds = $schedule[count($schedule) - 1]['offset_seconds'];

        $deliveredHistory = $this->findLatestHistory($histories, ['delivered']);
        if ($deliveredHistory && $deliveredHistory->created_at) {
            $expectedDeliveryAt = CarbonImmutable::instance($deliveredHistory->created_at);
        } elseif ($currentIndex !== null) {
            $currentOffsetSeconds = $schedule[$currentIndex]['offset_seconds'];
            $anchorAt = $this->anchorTimestampForHistories($histories, $placedAt, $order->status, $normalizedStage);
            $remainingSeconds = max(0, $totalSeconds - $currentOffsetSeconds);
            $expectedDeliveryAt = $anchorAt->addSeconds($remainingSeconds);
        } else {
            $expectedDeliveryAt = $placedAt->addSeconds($totalSeconds);
        }

        $nextStage = null;
        $nextStageLabel = null;
        $nextStageAt = null;

        if ($enabled && $currentIndex !== null && $currentIndex < count($schedule) - 1) {
            $currentStage = $schedule[$currentIndex];
            $next = $schedule[$currentIndex + 1];
            $anchorAt = $this->anchorTimestampForHistories($histories, $placedAt, $order->status, $normalizedStage);
            $stepSeconds = max(1, $next['offset_seconds'] - $currentStage['offset_seconds']);

            $nextStage = $next['key'];
            $nextStageLabel = $next['label'];
            $nextStageAt = $anchorAt->addSeconds($stepSeconds)->toIso8601String();
        }

        $placedHistory = $this->findLatestHistory($histories, ['confirmed', 'placed', 'processing']);
        $shippedHistory = $this->findLatestHistory($histories, ['shipped']);

        $isPlacedCompleted = in_array($order->status, ['confirmed', 'placed', 'processing', 'shipped', 'delivered', 'return_requested', 'returned'], true);
        $isShippedCompleted = in_array($order->status, ['shipped', 'delivered', 'return_requested', 'returned'], true);
        $isDeliveredCompleted = in_array($order->status, ['delivered', 'return_requested', 'returned'], true);

        $timeline = [
            [
                'step' => 1,
                'name' => 'ORDER PLACED',
                'status' => 'placed',
                'completed' => $isPlacedCompleted,
                'current' => in_array($order->status, ['pending_payment', 'confirmed', 'placed', 'processing'], true),
                'tracked_at' => ($placedHistory?->created_at ?? ($isPlacedCompleted ? $placedAt : null))?->toIso8601String(),
                'subtitle' => $isPlacedCompleted ? 'Order confirmed and queued for dispatch.' : 'Awaiting payment confirmation.',
            ],
            [
                'step' => 2,
                'name' => 'ORDER SHIPPED',
                'status' => 'shipped',
                'completed' => $isShippedCompleted,
                'current' => $order->status === 'shipped',
                'tracked_at' => $shippedHistory?->created_at?->toIso8601String(),
                'subtitle' => $isShippedCompleted
                    ? "Handed over to {$carrier}."
                    : "Scheduled via {$carrier} ({$schedule[1]['offset_label']}).",
            ],
            [
                'step' => 3,
                'name' => 'IN TRANSIT',
                'status' => 'in_transit',
                'completed' => in_array($order->status, ['in_transit', 'out_for_delivery', 'delivered'], true),
                'current' => $order->status === 'in_transit',
                'tracked_at' => $order->statusHistory->firstWhere('status', 'in_transit')?->created_at?->toIso8601String(),
                'subtitle' => in_array($order->status, ['in_transit', 'out_for_delivery', 'delivered'], true)
                    ? "In transit with {$carrier}."
                    : "Scheduled ({$schedule[2]['offset_label']}).",
            ],
            [
                'step' => 4,
                'name' => 'OUT FOR DELIVERY',
                'status' => 'out_for_delivery',
                'completed' => in_array($order->status, ['out_for_delivery', 'delivered'], true),
                'current' => $order->status === 'out_for_delivery',
                'tracked_at' => $order->statusHistory->firstWhere('status', 'out_for_delivery')?->created_at?->toIso8601String(),
                'subtitle' => in_array($order->status, ['out_for_delivery', 'delivered'], true)
                    ? 'Out for delivery to your shipping address.'
                    : "Scheduled ({$schedule[3]['offset_label']}).",
            ],
            [
                'step' => 5,
                'name' => 'DELIVERED',
                'status' => 'delivered',
                'completed' => $isDeliveredCompleted,
                'current' => $order->status === 'delivered',
                'tracked_at' => $deliveredHistory?->created_at?->toIso8601String(),
                'subtitle' => $isDeliveredCompleted
                    ? 'Delivered to your shipping address.'
                    : 'Expected by '.$expectedDeliveryAt->format('d F Y').'.',
            ],
        ];

        [$headline, $description] = $this->statusHeadlineAndDescription(
            $order->status,
            $carrier,
            $expectedDeliveryAt,
            $unit,
            $deliveryDays
        );

        $estimatedDelivery = $unit === 'minutes'
            ? "Expected in {$deliveryDays} ".Str::plural('minute', $deliveryDays).' (QA mode)'
            : 'Expected by '.$expectedDeliveryAt->format('d F Y');

        return [
            'shipping_carrier' => $carrier,
            'delivery_days' => $deliveryDays,
            'scheduler_enabled' => $enabled,
            'scheduler_unit' => $unit,
            'estimated_delivery' => $estimatedDelivery,
            'estimated_delivery_date' => $expectedDeliveryAt->format('d F Y'),
            'expected_delivery_at' => $expectedDeliveryAt->toIso8601String(),
            'status_headline' => $headline,
            'status_description' => $description,
            'next_stage' => $nextStage,
            'next_stage_label' => $nextStageLabel,
            'next_stage_at' => $nextStageAt,
            'timeline' => $timeline,
        ];
    }

    public function normalizeStage(string $status): ?string
    {
        return match ($status) {
            'confirmed', 'placed', 'processing' => 'confirmed',
            'shipped' => 'shipped',
            'in_transit' => 'in_transit',
            'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            default => null,
        };
    }

    private function stageIndex(string $normalizedStage): ?int
    {
        foreach (self::STAGES as $index => $stage) {
            if ($stage['key'] === $normalizedStage) {
                return $index;
            }
        }

        return null;
    }

    private function anchorTimestampForStage(Order $order, string $rawStatus, ?string $normalizedStage): CarbonImmutable
    {
        $placedAt = CarbonImmutable::instance($order->placed_at ?? $order->created_at ?? now());

        return $this->anchorTimestampForHistories(
            $order->statusHistory,
            $placedAt,
            $rawStatus,
            $normalizedStage
        );
    }

    /** @param Collection<int, OrderStatusHistory> $histories */
    private function anchorTimestampForHistories(
        Collection $histories,
        CarbonImmutable $fallback,
        string $rawStatus,
        ?string $normalizedStage
    ): CarbonImmutable {
        $matchStatuses = array_values(array_unique(array_filter([$rawStatus, $normalizedStage])));
        $match = $this->findLatestHistory($histories, $matchStatuses);

        if ($match && $match->created_at) {
            return CarbonImmutable::instance($match->created_at);
        }

        return $fallback;
    }

    /**
     * @param  Collection<int, OrderStatusHistory>  $histories
     * @param  list<string>  $statuses
     */
    private function findLatestHistory(Collection $histories, array $statuses): ?OrderStatusHistory
    {
        return $histories
            ->filter(fn (OrderStatusHistory $entry): bool => in_array($entry->to_status, $statuses, true))
            ->sortByDesc(fn (OrderStatusHistory $entry): int => (int) ($entry->created_at?->getTimestamp() ?? 0))
            ->first();
    }

    private function formatOffsetLabel(float $offsetValue, string $mode): string
    {
        if ($offsetValue <= 0.0) {
            return 'Immediate (Order Placed)';
        }

        $formatted = rtrim(rtrim(number_format($offsetValue, 2, '.', ''), '0'), '.');

        if ($mode === 'minutes') {
            return '+'.$formatted.' '.($formatted === '1' ? 'min' : 'mins');
        }

        return 'Day '.$formatted;
    }

    /** @return array{0: string, 1: string} */
    private function statusHeadlineAndDescription(
        string $status,
        string $carrier,
        CarbonImmutable $expectedDeliveryAt,
        string $unit,
        int $deliveryDays
    ): array {
        $etaText = $unit === 'minutes'
            ? "{$deliveryDays} ".Str::plural('minute', $deliveryDays).' (QA mode)'
            : $expectedDeliveryAt->format('d F Y');

        return match ($status) {
            'pending_payment' => [
                'Awaiting Payment',
                'Complete payment to confirm your order and start fulfillment.',
            ],
            'confirmed', 'placed', 'processing' => [
                'Order Placed',
                "Your order is confirmed and being prepared for dispatch via {$carrier}. Expected delivery: {$etaText}.",
            ],
            'shipped' => [
                'Order Shipped',
                "Your order has shipped with {$carrier}. Expected delivery: {$etaText}.",
            ],
            'delivered' => [
                'Delivered',
                'Your order was delivered on '.$expectedDeliveryAt->format('d F Y').'.',
            ],
            'cancellation_requested' => [
                'Cancellation Requested',
                'Your cancellation request is currently under review.',
            ],
            'cancelled' => [
                'Order Cancelled',
                'This order has been cancelled.',
            ],
            'return_requested' => [
                'Return Requested',
                'Your return request has been submitted and is under review.',
            ],
            'returned' => [
                'Returned',
                'The return for this order has been completed.',
            ],
            'refund_pending' => [
                'Refund Pending',
                'Your refund is currently being processed.',
            ],
            'refunded' => [
                'Refunded',
                'The refund for this order has been completed.',
            ],
            default => [
                ucfirst(str_replace('_', ' ', $status)),
                "Tracked via {$carrier}.",
            ],
        };
    }

    private function settingValue(string $key): ?string
    {
        try {
            $value = Setting::query()
                ->where('key', $key)
                ->where('is_pending', false)
                ->value('value');

            return $value !== null && trim((string) $value) !== '' ? (string) $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
