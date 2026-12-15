<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutOrderService
{
    /** @param array<string, string> $address */
    public function place(
        array $address,
        string $email,
        string $paymentMethod,
        ?string $couponCode,
        string $checkoutKey,
        ?User $customer,
        string $guestSessionKey,
    ): Order {
        $existingOrder = Order::query()->where('checkout_key', $checkoutKey)->first();

        if ($existingOrder) {
            return $existingOrder->load('items', 'payments');
        }

        try {
            return DB::transaction(function () use ($address, $email, $paymentMethod, $couponCode, $checkoutKey, $customer, $guestSessionKey): Order {
                $cartQuery = Cart::query()->with(['items.product.images', 'items.product.tax', 'items.variant']);

                if ($customer) {
                    $cartQuery->where('user_id', $customer->id);
                } else {
                    $cartQuery->whereNull('user_id')->where('session_key', $guestSessionKey);
                }

                $cart = $cartQuery->lockForUpdate()->first();

                if (! $cart || $cart->items->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
                }

                $lines = [];
                $subtotal = 0;
                $tax = 0;

                foreach ($cart->items as $cartItem) {
                    $product = Product::query()->lockForUpdate()->find($cartItem->product_id);

                    if (! $product || $product->status !== 'active') {
                        throw ValidationException::withMessages(['cart' => 'One of the products in your cart is no longer available.']);
                    }

                    $variant = $cartItem->product_variant_id
                        ? $product->variants()->where('is_active', true)->lockForUpdate()->find($cartItem->product_variant_id)
                        : null;

                    if ($cartItem->product_variant_id && ! $variant) {
                        throw ValidationException::withMessages(['cart' => 'One of the selected product options is no longer available.']);
                    }

                    $availableStock = (int) ($variant?->stock_quantity ?? $product->stock_quantity);

                    if ($availableStock < $cartItem->quantity) {
                        throw ValidationException::withMessages(['cart' => "There is not enough stock for {$product->name}."]);
                    }

                    $unitPrice = $variant?->price_minor ?? $product->sale_price_minor ?? $product->price_minor;
                    $taxCalculation = app(ProductTaxCalculationService::class)->calculateLine(
                        (int) $unitPrice,
                        (int) $cartItem->quantity,
                        $product?->effectiveTaxRateBasisPoints()
                    );
                    $lineTotal = $taxCalculation['line_subtotal_minor'];
                    $subtotal += $lineTotal;
                    $tax += $taxCalculation['line_tax_minor'];
                    $lines[] = [$cartItem, $product, $variant, $unitPrice, $lineTotal, $taxCalculation];
                }

                $discount = 0;
                $coupon = null;

                if ($couponCode !== null && trim($couponCode) !== '') {
                    $coupon = app(CouponService::class)->findValid($couponCode, $subtotal, $customer?->id);
                    $discount = app(CouponService::class)->discountFor($coupon, $subtotal, $customer?->id);
                }

                $shipping = app(ShopSettingsService::class)->shippingMinor($subtotal);

                if ($shipping === null) {
                    if (config('shestyle.payment.mode') === 'mock' || config('shestyle.shipping.mode') === 'mock') {
                        $shipping = (int) config('shestyle.shipping.default_rate_minor', 0);
                    } else {
                        throw ValidationException::withMessages(['checkout' => 'Shipping charges have not been configured yet. Please contact the store before placing an order.']);
                    }
                }

                $order = Order::query()->create([
                    'number' => Order::generateNextNumber(),
                    'user_id' => $customer?->id,
                    'email' => $email,
                    'status' => 'confirmed',
                    'payment_status' => 'completed',
                    'shipping_address_snapshot' => $address,
                    'billing_address_snapshot' => $address,
                    'subtotal_minor' => $subtotal,
                    'discount_minor' => $discount,
                    'shipping_minor' => $shipping,
                    'tax_minor' => $tax,
                    'total_minor' => max(0, $subtotal - $discount + $shipping + $tax),
                    'currency' => $cart->currency ?: 'INR',
                    'coupon_code' => $coupon?->code,
                    'checkout_key' => $checkoutKey,
                    'placed_at' => now(),
                ]);

                foreach ($lines as [$cartItem, $product, $variant, $unitPrice, $lineTotal, $taxCalculation]) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'image_path' => $product->images->firstWhere('is_primary', true)?->path,
                        'image_alt_text' => $product->images->firstWhere('is_primary', true)?->alt_text ?: $product->name,
                        'options' => $variant?->options,
                        'quantity' => $cartItem->quantity,
                        'unit_price_minor' => $unitPrice,
                        'line_total_minor' => $lineTotal,
                        ...$taxCalculation,
                    ]);

                    $quantityAfter = $availableStock = (int) ($variant?->stock_quantity ?? $product->stock_quantity) - $cartItem->quantity;

                    if ($variant) {
                        $variant->update(['stock_quantity' => $quantityAfter]);
                    } else {
                        $product->update(['stock_quantity' => $quantityAfter]);
                    }

                    InventoryMovement::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'user_id' => $customer?->id,
                        'quantity_delta' => -$cartItem->quantity,
                        'quantity_after' => $quantityAfter,
                        'reason' => 'order_reserved',
                        'reference' => $order->number,
                    ]);
                }

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => 'confirmed',
                    'note' => 'Order placed successfully.',
                    'visible_to_customer' => true,
                ]);

                $provider = config('shestyle.payment.mode') === 'mock' ? 'mock' : null;
                $reference = Payment::generateTransactionId();

                Payment::query()->create([
                    'order_id' => $order->id,
                    'provider' => $provider,
                    'provider_reference' => $reference,
                    'method' => $paymentMethod,
                    'status' => 'pending',
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency ?: 'INR',
                    'idempotency_key' => (string) Str::uuid(),
                    'provider_payload' => $provider === 'mock' ? [
                        'mode' => 'simulated',
                        'order_number' => $order->number,
                        'created_at' => now()->toIso8601String(),
                    ] : null,
                ]);

                $cart->items()->delete();

                return $order->load('items', 'payments');
            });
        } catch (UniqueConstraintViolationException|QueryException $exception) {
            $existingOrder = Order::query()->where('checkout_key', $checkoutKey)->first();

            if ($existingOrder) {
                return $existingOrder->load('items', 'payments');
            }

            throw $exception;
        }
    }
}
