<?php

namespace App\Services;

use App\Models\Address;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManualOrderService
{
    /** @param array<string, mixed> $data */
    public function create(array $data, int $actorId): Order
    {
        return DB::transaction(function () use ($data, $actorId): Order {
            $customer = User::query()->where('role', 'customer')->find($data['manual_customer_id'] ?? null);

            if (! $customer) {
                throw ValidationException::withMessages(['manual_customer_id' => 'Choose an existing customer account.']);
            }

            $address = Address::query()
                ->where('user_id', $customer->id)
                ->find($data['manual_address_id'] ?? null);

            if (! $address) {
                throw ValidationException::withMessages(['manual_address_id' => 'Choose a saved address for the selected customer.']);
            }

            $billingAddress = ! empty($data['manual_billing_address_id'])
                ? Address::query()->where('user_id', $customer->id)->find($data['manual_billing_address_id'])
                : $address;

            $number = ! empty($data['number'])
                ? (str_starts_with(trim($data['number']), 'ACC-') ? trim($data['number']) : 'ACC-'.trim($data['number']))
                : Order::generateNextNumber();

            $paymentStatus = $data['payment_status'] ?? 'completed';

            $order = Order::query()->create([
                'number' => $number,
                'user_id' => $customer->id,
                'email' => $customer->email,
                'status' => in_array($paymentStatus, ['paid', 'completed'], true) ? 'confirmed' : 'pending_payment',
                'payment_status' => $paymentStatus,
                'shipping_address_snapshot' => Arr::only($address->toArray(), [
                    'recipient_name', 'phone', 'line_1', 'line_2', 'city', 'state', 'postal_code', 'country_code',
                ]),
                'billing_address_snapshot' => $billingAddress ? Arr::only($billingAddress->toArray(), [
                    'recipient_name', 'phone', 'line_1', 'line_2', 'city', 'state', 'postal_code', 'country_code',
                ]) : null,
                'subtotal_minor' => 0,
                'discount_minor' => 0,
                'shipping_minor' => 0,
                'tax_minor' => 0,
                'total_minor' => 0,
                'currency' => 'INR',
                'checkout_key' => (string) Str::uuid(),
                'customer_note' => $data['customer_note'] ?? null,
                'placed_at' => now(),
            ]);

            $totals = $this->reserveItems($order, $data['manual_items'] ?? [], $actorId);
            $shipping = app(ShopSettingsService::class)->shippingMinor($totals['subtotal']);

            if ($shipping === null) {
                throw ValidationException::withMessages(['manual_items' => 'Configure approved shipping charges before creating an order.']);
            }

            $order->update([
                'subtotal_minor' => $totals['subtotal'],
                'tax_minor' => $totals['tax'],
                'shipping_minor' => $shipping,
                'total_minor' => $totals['subtotal'] + $shipping + $totals['tax'],
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'user_id' => $actorId,
                'from_status' => null,
                'to_status' => $paymentStatus === 'paid' ? 'confirmed' : 'pending_payment',
                'note' => $paymentStatus === 'paid' ? 'Order created by staff; status set to Order Placed.' : 'Order created by staff; pending payment.',
                'visible_to_customer' => true,
            ]);

            if ($paymentStatus === 'paid') {
                Payment::query()->create([
                    'order_id' => $order->id,
                    'provider' => 'manual',
                    'provider_reference' => Payment::generateTransactionId(),
                    'method' => $data['payment_method'] ?? 'manual',
                    'status' => 'completed',
                    'verified_at' => now(),
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency,
                    'idempotency_key' => (string) Str::uuid(),
                ]);
            }

            return $order->load('items', 'payments');
        });
    }

    /** @param array<int, array{product_id: int|string, quantity: int|string}> $items */
    public function replaceItems(Order $order, array $items, int $actorId): Order
    {
        return DB::transaction(function () use ($order, $items, $actorId): Order {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending_payment' || $lockedOrder->payment_status !== 'pending') {
                throw ValidationException::withMessages(['manual_items' => 'Order items can be changed only before payment is confirmed.']);
            }

            foreach ($lockedOrder->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $variant = $item->product_variant_id
                    ? ProductVariant::query()->lockForUpdate()->find($item->product_variant_id)
                    : null;
                $quantityAfter = (int) ($variant?->stock_quantity ?? $product->stock_quantity) + $item->quantity;

                if ($variant) {
                    $variant->update(['stock_quantity' => $quantityAfter]);
                } else {
                    $product->update(['stock_quantity' => $quantityAfter]);
                }

                InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'user_id' => $actorId,
                    'quantity_delta' => $item->quantity,
                    'quantity_after' => $quantityAfter,
                    'reason' => 'stock_correction',
                    'reference' => $lockedOrder->number,
                ]);
            }

            $lockedOrder->items()->delete();
            $totals = $this->reserveItems($lockedOrder, $items, $actorId);
            $shipping = app(ShopSettingsService::class)->shippingMinor($totals['subtotal']);

            if ($shipping === null) {
                throw ValidationException::withMessages(['manual_items' => 'Configure approved shipping charges before updating an order.']);
            }

            $lockedOrder->update([
                'subtotal_minor' => $totals['subtotal'],
                'discount_minor' => 0,
                'tax_minor' => $totals['tax'],
                'shipping_minor' => $shipping,
                'total_minor' => $totals['subtotal'] + $shipping + $totals['tax'],
            ]);

            $lockedOrder->payments()->where('status', 'pending')->update(['amount_minor' => $lockedOrder->total_minor]);

            return $lockedOrder->load('items', 'payments');
        });
    }

    public function deletePending(Order $order, int $actorId): bool
    {
        return DB::transaction(function () use ($order, $actorId): bool {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending_payment' || $lockedOrder->payment_status !== 'pending') {
                throw ValidationException::withMessages(['order' => 'Only unpaid pending orders can be deleted.']);
            }

            foreach ($lockedOrder->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $variant = $item->product_variant_id
                    ? ProductVariant::query()->lockForUpdate()->find($item->product_variant_id)
                    : null;
                $quantityAfter = (int) ($variant?->stock_quantity ?? $product->stock_quantity) + $item->quantity;

                if ($variant) {
                    $variant->update(['stock_quantity' => $quantityAfter]);
                } else {
                    $product->update(['stock_quantity' => $quantityAfter]);
                }

                InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'user_id' => $actorId,
                    'quantity_delta' => $item->quantity,
                    'quantity_after' => $quantityAfter,
                    'reason' => 'stock_correction',
                    'reference' => $lockedOrder->number,
                ]);
            }

            return (bool) $lockedOrder->delete();
        });
    }

    /** @param array<int, array{product_id: int|string, quantity: int|string}> $items
     * @return array{subtotal: int, tax: int}
     */
    private function reserveItems(Order $order, array $items, int $actorId): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['manual_items' => 'Add at least one product to the order.']);
        }

        $subtotal = 0;
        $tax = 0;
        $seenProductIds = [];

        foreach ($items as $itemData) {
            $productId = (int) ($itemData['product_id'] ?? 0);
            $quantity = (int) ($itemData['quantity'] ?? 0);

            if ($productId < 1 || $quantity < 1) {
                throw ValidationException::withMessages(['manual_items' => 'Every order item needs a product and a quantity of at least one.']);
            }

            if (in_array($productId, $seenProductIds, true)) {
                throw ValidationException::withMessages(['manual_items' => 'Choose each product once and adjust its quantity.']);
            }

            $seenProductIds[] = $productId;
            $product = Product::query()->with('images')->lockForUpdate()->find($productId);

            if (! $product || $product->status !== 'active') {
                throw ValidationException::withMessages(['manual_items' => 'Choose an active product for every order line.']);
            }

            $variantId = ! empty($itemData['product_variant_id']) ? (int) $itemData['product_variant_id'] : null;
            $variant = $variantId ? $product->variants()->where('is_active', true)->lockForUpdate()->find($variantId) : null;

            if ($variantId && ! $variant) {
                throw ValidationException::withMessages(['manual_items' => "One of the chosen options for {$product->name} is no longer available."]);
            }

            $availableStock = (int) ($variant?->stock_quantity ?? $product->stock_quantity);

            if ($availableStock < $quantity) {
                throw ValidationException::withMessages(['manual_items' => "There is not enough stock for {$product->name}."]);
            }

            $unitPrice = (int) ($variant?->price_minor ?? $product->sale_price_minor ?? $product->price_minor);
            $taxCalculation = app(ProductTaxCalculationService::class)->calculateLine(
                $unitPrice,
                $quantity,
                $product?->effectiveTaxRateBasisPoints()
            );
            $lineTotal = $taxCalculation['line_subtotal_minor'];
            $subtotal += $lineTotal;
            $tax += $taxCalculation['line_tax_minor'];

            $image = $product->images->firstWhere('is_primary', true) ?? $product->images->first();

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'image_path' => $image?->path,
                'image_alt_text' => $image?->alt_text ?: $product->name,
                'quantity' => $quantity,
                'unit_price_minor' => $unitPrice,
                'line_total_minor' => $lineTotal,
                ...$taxCalculation,
            ]);

            $quantityAfter = $availableStock - $quantity;

            if ($variant) {
                $variant->update(['stock_quantity' => $quantityAfter]);
            } else {
                $product->update(['stock_quantity' => $quantityAfter]);
            }

            InventoryMovement::query()->create([
                'product_id' => $product->id,
                'user_id' => $actorId,
                'quantity_delta' => -$quantity,
                'quantity_after' => $quantityAfter,
                'reason' => 'order_reserved',
                'reference' => $order->number,
            ]);
        }

        return ['subtotal' => $subtotal, 'tax' => $tax];
    }
}
