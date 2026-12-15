<?php

namespace App\Services;

use App\Models\Cart;

class CartPricingService
{
    /** @return array{items: array<int, array<string, mixed>>, subtotal_minor: int, discount_minor: int, shipping_minor: ?int, tax_minor: int, total_minor: int, tax_configured: bool, shipping_configured: bool} */
    public function summarize(Cart $cart, ?string $couponCode = null, ?int $customerId = null): array
    {
        $items = [];
        $subtotal = 0;
        $tax = 0;

        foreach ($cart->items as $cartItem) {
            $product = $cartItem->product;

            if (! $product || $product->status !== 'active') {
                continue;
            }

            $variant = $cartItem->variant;
            $unitPrice = $variant?->price_minor ?? $product->sale_price_minor ?? $product->price_minor;
            $taxCalculation = app(ProductTaxCalculationService::class)->calculateLine(
                $unitPrice,
                (int) $cartItem->quantity,
                $product?->effectiveTaxRateBasisPoints()
            );
            $lineTotal = $taxCalculation['line_subtotal_minor'];
            $subtotal += $lineTotal;
            $tax += $taxCalculation['line_tax_minor'];

            $items[] = [
                'cart_item' => $cartItem,
                'product' => $product,
                'unit_price_minor' => $unitPrice,
                'line_total_minor' => $lineTotal,
                ...$taxCalculation,
                'tax_rate_percent' => intdiv($taxCalculation['tax_rate_basis_points'], 100),
            ];
        }

        $discount = 0;

        if ($couponCode !== null && $couponCode !== '') {
            $coupon = app(CouponService::class)->findValid($couponCode, $subtotal, $customerId);
            $discount = app(CouponService::class)->discountFor($coupon, $subtotal, $customerId);
        }

        $shipping = app(ShopSettingsService::class)->shippingMinor($subtotal);

        return [
            'items' => $items,
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'shipping_minor' => $shipping,
            'tax_minor' => $tax,
            'total_minor' => max(0, $subtotal - $discount + $shipping + $tax),
            'tax_configured' => true,
            'shipping_configured' => $shipping !== null,
        ];
    }
}
