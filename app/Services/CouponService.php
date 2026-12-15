<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function findValid(string $code, int $subtotalMinor, ?int $customerId): Coupon
    {
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->first();

        if (! $coupon || ! $coupon->is_active || ($coupon->starts_at && $coupon->starts_at->isFuture()) || ($coupon->ends_at && $coupon->ends_at->isPast())) {
            throw ValidationException::withMessages(['coupon_code' => 'This coupon is unavailable or expired.']);
        }

        if ($subtotalMinor < $coupon->minimum_subtotal_minor) {
            throw ValidationException::withMessages(['coupon_code' => 'Your cart does not meet this coupon’s minimum spend.']);
        }

        if ($coupon->usage_limit !== null && CouponRedemption::query()->where('coupon_id', $coupon->id)->count() >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'This coupon has reached its usage limit.']);
        }

        if ($customerId && $coupon->per_customer_limit !== null && CouponRedemption::query()->where('coupon_id', $coupon->id)->where('user_id', $customerId)->count() >= $coupon->per_customer_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'You have already used this coupon the maximum number of times.']);
        }

        return $coupon;
    }

    public function discountFor(Coupon $coupon, int $subtotalMinor, ?int $customerId): int
    {
        $coupon = $this->findValid($coupon->code, $subtotalMinor, $customerId);
        $discount = $coupon->discount_type === 'percent'
            ? intdiv($subtotalMinor * $coupon->discount_value, 10000)
            : $coupon->discount_value;

        if ($coupon->maximum_discount_minor !== null) {
            $discount = min($discount, $coupon->maximum_discount_minor);
        }

        return min($subtotalMinor, $discount);
    }
}
