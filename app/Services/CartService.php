<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function current(): Cart
    {
        if (Auth::check()) {
            return Cart::query()->firstOrCreate(
                ['user_id' => Auth::id()],
                ['session_key' => null, 'currency' => 'INR'],
            )->load('items.product.images');
        }

        return Cart::query()->firstOrCreate(
            ['user_id' => null, 'session_key' => session()->getId()],
            ['currency' => 'INR'],
        )->load('items.product.images');
    }

    public function add(Product $product, int $quantity = 1): Cart
    {
        if ($product->status !== 'active') {
            throw ValidationException::withMessages(['product' => 'This product is not available.']);
        }

        if ($quantity < 1 || $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not available.']);
        }

        $cart = $this->current();
        $line = $cart->items()->firstOrNew(['product_id' => $product->id, 'product_variant_id' => null]);
        $newQuantity = (int) $line->quantity + $quantity;

        if ($newQuantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
        }

        $line->quantity = $newQuantity;
        $line->save();

        return $this->current();
    }

    public function setQuantity(CartItem $item, int $quantity): Cart
    {
        if ($quantity < 1 || $quantity > $item->product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not available.']);
        }

        $item->update(['quantity' => $quantity]);

        return $this->current();
    }

    public function remove(CartItem $item): Cart
    {
        $item->delete();

        return $this->current();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    public function mergeGuestCart(string $sessionKey): void
    {
        if (! Auth::check()) {
            return;
        }

        $guest = Cart::query()->whereNull('user_id')->where('session_key', $sessionKey)->with('items.product')->first();

        if (! $guest) {
            return;
        }

        $userCart = Cart::query()->firstOrCreate(['user_id' => Auth::id()], ['currency' => 'INR']);

        foreach ($guest->items as $guestItem) {
            $userItem = $userCart->items()->firstOrNew([
                'product_id' => $guestItem->product_id,
                'product_variant_id' => $guestItem->product_variant_id,
            ]);
            $available = (int) $guestItem->product?->stock_quantity;
            $userItem->quantity = min($available, (int) $userItem->quantity + $guestItem->quantity);

            if ($userItem->quantity > 0) {
                $userItem->save();
            }
        }

        $guest->delete();
    }
}
