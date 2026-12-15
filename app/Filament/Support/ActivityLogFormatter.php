<?php

namespace App\Filament\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ActivityLogFormatter
{
    /** @var list<string> */
    private const IGNORED_FIELDS = [
        'id',
        'user_id',
        'admin_id',
        'customer_id',
        'brand_id',
        'category_id',
        'product_id',
        'tax_id',
        'tax_rate_basis_points',
        'weight_grams',
        'shipping_weight_grams',
        'dimensions',
        'checkout_key',
        'source_metadata',
        'provider_payload',
        'available_variables',
        'shipping_address_snapshot',
        'billing_address_snapshot',
        'password',
        'remember_token',
        'two_factor_secret',
        'api_token',
        'token',
        'secret',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /** @var list<string> */
    private const IGNORED_SUFFIXES = [
        '_minor',
        '_tax',
        '_basis_points',
        '_snapshot',
        '_token',
        '_secret',
        '_payload',
        '_metadata',
    ];

    /** @var list<string> */
    private const HEADLINE_VALUE_FIELDS = [
        'status',
        'payment_status',
        'page_type',
        'reason',
        'verification_method',
    ];

    /** @var array<string, string> */
    private const CUSTOM_LABELS = [
        'is_featured' => 'Featured',
        'is_active' => 'Active',
        'is_trending' => 'Trending',
        'is_best_seller' => 'Best seller',
        'is_new_arrival' => 'New arrival',
        'is_flash_sale' => 'Flash sale',
        'shipping_carrier' => 'Shipping carrier',
        'tracking_number' => 'Tracking number',
        'payment_status' => 'Payment status',
        'placed_at' => 'Placed at',
        'stock_quantity' => 'Stock quantity',
        'low_stock_threshold' => 'Low stock threshold',
        'email_verified_at' => 'Email verified at',
    ];

    public function shouldDisplayField(string $field): bool
    {
        $normalized = strtolower(trim($field));

        if ($normalized === '' || in_array($normalized, self::IGNORED_FIELDS, true)) {
            return false;
        }

        if (str_contains($normalized, 'tax') || str_contains($normalized, 'minor')) {
            return false;
        }

        foreach (self::IGNORED_SUFFIXES as $suffix) {
            if (str_ends_with($normalized, $suffix)) {
                return false;
            }
        }

        return true;
    }

    public function labelForField(string $field): string
    {
        $normalized = strtolower(trim($field));

        if (isset(self::CUSTOM_LABELS[$normalized])) {
            return self::CUSTOM_LABELS[$normalized];
        }

        return Str::ucfirst(str_replace('_', ' ', $normalized));
    }

    public function formatValue(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalizedField = strtolower(trim($field));

        if (is_bool($value) || (str_starts_with($normalizedField, 'is_') && in_array($value, [0, 1, '0', '1'], true))) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            if ($value === []) {
                return null;
            }

            $items = array_filter(array_map(
                static fn (mixed $item): string => is_scalar($item) ? (string) $item : '',
                $value,
            ), static fn (string $item): bool => $item !== '');

            if ($items !== [] && count($items) === count($value)) {
                return Str::limit(implode(', ', $items), 90);
            }

            return count($value).' '.Str::plural('item', count($value)).' updated';
        }

        $stringValue = trim((string) $value);

        if ($stringValue === '') {
            return null;
        }

        if (str_ends_with($normalizedField, '_at')) {
            try {
                return Carbon::parse($stringValue)->format('M j, Y g:i A');
            } catch (\Throwable) {
                return $stringValue;
            }
        }

        if ((str_starts_with($stringValue, '{') && str_ends_with($stringValue, '}'))
            || (str_starts_with($stringValue, '[') && str_ends_with($stringValue, ']'))) {
            $decoded = json_decode($stringValue, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                if ($normalizedField === 'settings' && isset($decoded['section_type'])) {
                    return Str::headline((string) $decoded['section_type']).' layout settings';
                }

                return count($decoded).' '.Str::plural('setting', count($decoded)).' configured';
            }
        }

        if (in_array($normalizedField, self::HEADLINE_VALUE_FIELDS, true)) {
            return Str::headline($stringValue);
        }

        return Str::limit(preg_replace('/\s+/', ' ', strip_tags($stringValue)) ?? $stringValue, 120);
    }

    /**
     * Extract filtered, human-readable change items for an activity log entry.
     *
     * @return list<array{field: string, label: string, previous: ?string, new: ?string, type: string}>
     */
    public function changes(ActivityLog $record): array
    {
        $properties = is_array($record->properties) ? $record->properties : [];
        $hasDiffStructure = array_key_exists('changed_fields', $properties)
            || array_key_exists('previous', $properties)
            || array_key_exists('new', $properties);

        if (! $hasDiffStructure) {
            $items = [];

            foreach ($properties as $field => $value) {
                if (! is_string($field) || ! $this->shouldDisplayField($field)) {
                    continue;
                }

                $formatted = $this->formatValue($field, $value);
                if ($formatted === null) {
                    continue;
                }

                $items[] = [
                    'field' => $field,
                    'label' => $this->labelForField($field),
                    'previous' => null,
                    'new' => $formatted,
                    'type' => 'info',
                ];
            }

            return $items;
        }

        $changedFields = is_array($properties['changed_fields'] ?? null) ? $properties['changed_fields'] : [];
        $previousMap = is_array($properties['previous'] ?? null) ? $properties['previous'] : [];
        $newMap = is_array($properties['new'] ?? null) ? $properties['new'] : [];

        $fields = array_values(array_unique(array_filter([
            ...$changedFields,
            ...array_keys($previousMap),
            ...array_keys($newMap),
        ], 'is_string')));

        $actionVerb = Str::afterLast(strtolower((string) $record->action), '_');
        $items = [];

        foreach ($fields as $field) {
            if (! $this->shouldDisplayField($field)) {
                continue;
            }

            $prevFormatted = array_key_exists($field, $previousMap)
                ? $this->formatValue($field, $previousMap[$field])
                : null;
            $newFormatted = array_key_exists($field, $newMap)
                ? $this->formatValue($field, $newMap[$field])
                : null;

            if ($prevFormatted === null && $newFormatted === null) {
                continue;
            }

            if ($actionVerb === 'updated' && $prevFormatted === $newFormatted) {
                continue;
            }

            $type = match (true) {
                $actionVerb === 'deleted' || ($prevFormatted !== null && $newFormatted === null) => 'removed',
                $actionVerb === 'created' || ($prevFormatted === null && $newFormatted !== null) => 'added',
                default => 'changed',
            };

            $items[] = [
                'field' => $field,
                'label' => $this->labelForField($field),
                'previous' => $prevFormatted,
                'new' => $newFormatted,
                'type' => $type,
            ];
        }

        return $items;
    }

    public function summaryFields(ActivityLog $record): string
    {
        $changes = $this->changes($record);

        if ($changes === []) {
            return 'System update';
        }

        $labels = array_column($changes, 'label');

        if (count($labels) > 4) {
            return implode(', ', array_slice($labels, 0, 4)).' +'.(count($labels) - 4).' more';
        }

        return implode(', ', $labels);
    }

    public function summaryValues(ActivityLog $record, string $side): string
    {
        $changes = $this->changes($record);
        $parts = [];

        foreach ($changes as $change) {
            $value = $side === 'previous' ? $change['previous'] : $change['new'];
            if ($value === null) {
                continue;
            }

            $parts[] = "{$change['label']}: {$value}";

            if (count($parts) >= 3) {
                break;
            }
        }

        if ($parts === []) {
            return '—';
        }

        return Str::limit(implode(' · ', $parts), 95);
    }

    public function actionTone(string $action): string
    {
        $lower = strtolower($action);

        return match (true) {
            str_ends_with($lower, '_deleted') || str_contains($lower, 'delete') || str_contains($lower, 'cancel') => 'danger',
            str_ends_with($lower, '_created') || str_contains($lower, 'verified') => 'success',
            default => 'primary',
        };
    }

    public function subjectLabel(ActivityLog $record): string
    {
        $type = $record->subject_type ? Str::headline(class_basename($record->subject_type)) : 'Record';

        return filled($record->subject_id) ? "{$type} #{$record->subject_id}" : $type;
    }

    /**
     * Build chronological timeline entries for the record associated with the given activity log.
     *
     * @return list<array{
     *     id: int|string|null,
     *     is_current: bool,
     *     action_label: string,
     *     tone: string,
     *     actor: string,
     *     when: string,
     *     relative: string,
     *     changes: list<array{field: string, label: string, previous: ?string, new: ?string, type: string}>
     * }>
     */
    public function timelineForRecord(ActivityLog $record, int $limit = 15): array
    {
        if ($record->exists && filled($record->subject_type) && filled($record->subject_id)) {
            /** @var Collection<int, ActivityLog> $logs */
            $logs = ActivityLog::query()
                ->with('user')
                ->where('subject_type', $record->subject_type)
                ->where('subject_id', $record->subject_id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            if ($logs->isNotEmpty() && ! $logs->contains(fn (ActivityLog $entry): bool => $entry->getKey() === $record->getKey())) {
                $logs->prepend($record->loadMissing('user'));
            }
        } else {
            $logs = collect([$record]);
        }

        return $logs->map(function (ActivityLog $entry) use ($record): array {
            $timestamp = $entry->created_at ? Carbon::instance($entry->created_at) : null;

            return [
                'id' => $entry->getKey(),
                'is_current' => $entry->getKey() === $record->getKey(),
                'action_label' => $entry->action ? Str::headline($entry->action) : 'Activity',
                'tone' => $this->actionTone((string) $entry->action),
                'actor' => $entry->user?->name ?? 'System',
                'when' => $timestamp?->format('M j, Y g:i A') ?? '—',
                'relative' => $timestamp?->diffForHumans() ?? '',
                'changes' => $this->changes($entry),
            ];
        })->values()->all();
    }
}
