<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = ['number', 'user_id', 'reordered_from_order_id', 'email', 'status', 'payment_status', 'shipping_address_snapshot', 'billing_address_snapshot', 'subtotal_minor', 'discount_minor', 'shipping_minor', 'tax_minor', 'total_minor', 'currency', 'coupon_code', 'shipping_carrier', 'tracking_number', 'checkout_key', 'customer_note', 'placed_at'];

    public static function generateNextNumber(): string
    {
        $prefix = null;
        try {
            $prefix = Setting::query()->where('key', 'order_prefix')->where('is_pending', false)->value('value');
        } catch (\Throwable) {
        }
        $prefix = strtoupper(trim((string) $prefix)) ?: 'ACC';
        $prefix = rtrim($prefix, '-');

        $regex = '^'.$prefix.'-[0-9]{4,8}$';
        $existingNumbers = static::query()
            ->where('number', 'REGEXP', $regex)
            ->pluck('number')
            ->map(function (string $num) use ($prefix): ?int {
                if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', $num, $matches)) {
                    $val = (int) $matches[1];
                    if ($val < 1_000_000) {
                        return $val;
                    }
                }

                return null;
            })
            ->filter()
            ->values();

        $max = $existingNumbers->max() ?? 10482;
        $next = max($max + 1, 10484);

        while (static::query()->where('number', $prefix.'-'.$next)->exists()) {
            $next++;
        }

        return $prefix.'-'.$next;
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->number)) {
                $order->number = static::generateNextNumber();
            }

            if (empty($order->checkout_key)) {
                $order->checkout_key = (string) Str::uuid();
            }

            if (empty($order->currency)) {
                $order->currency = 'INR';
            }

            if (empty($order->status)) {
                $order->status = 'confirmed';
            }

            if (empty($order->payment_status)) {
                $order->payment_status = 'pending';
            }

            if (! isset($order->subtotal_minor)) {
                $order->subtotal_minor = 0;
            }

            if (! isset($order->discount_minor)) {
                $order->discount_minor = 0;
            }

            if (! isset($order->shipping_minor)) {
                $order->shipping_minor = 0;
            }

            if (! isset($order->tax_minor)) {
                $order->tax_minor = 0;
            }

            if (! isset($order->total_minor)) {
                $order->total_minor = 0;
            }

            if (empty($order->shipping_address_snapshot)) {
                $order->shipping_address_snapshot = [];
            }

            if (empty($order->email)) {
                $order->email = $order->user?->email ?? 'guest@accessories.test';
            }

            if (empty($order->shipping_carrier)) {
                $carrier = null;
                try {
                    $carrier = Setting::query()->where('key', 'shipping_carrier_default')->where('is_pending', false)->value('value');
                } catch (\Throwable) {
                }
                $order->shipping_carrier = filled($carrier) ? trim((string) $carrier) : 'Standard Delivery (Expected arrival within 3 days)';
            }

            if (empty($order->tracking_number)) {
                $order->tracking_number = (string) (25487700 + mt_rand(1, 99));
            }

            if (empty($order->placed_at)) {
                $order->placed_at = now();
            }
        });
    }

    public function getInvoiceNumberAttribute(): string
    {
        $year = $this->placed_at?->format('Y') ?? ($this->created_at?->format('Y') ?? date('Y'));
        $seq = 9870 + (int) $this->id;

        return sprintf('INV-%s-%06d', $year, $seq);
    }

    protected function casts(): array
    {
        return ['shipping_address_snapshot' => 'array', 'billing_address_snapshot' => 'array', 'placed_at' => 'datetime'];
    }

    public function scopeForRecognizedRevenue(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid')
            ->whereNotIn('status', ['cancelled', 'returned', 'refunded', 'refund_pending']);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }
}
