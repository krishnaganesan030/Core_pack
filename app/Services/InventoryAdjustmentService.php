<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryAdjustmentService
{
    public function adjust(Product $product, int $delta, string $reason, ?int $userId): InventoryMovement
    {
        if ($delta === 0) {
            throw ValidationException::withMessages(['quantity_delta' => 'Enter a non-zero quantity adjustment.']);
        }

        return DB::transaction(function () use ($product, $delta, $reason, $userId): InventoryMovement {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $quantityAfter = $lockedProduct->stock_quantity + $delta;

            if ($quantityAfter < 0) {
                throw ValidationException::withMessages(['quantity_delta' => 'This adjustment would make stock negative.']);
            }

            $lockedProduct->update(['stock_quantity' => $quantityAfter]);

            return InventoryMovement::query()->create([
                'product_id' => $lockedProduct->id,
                'user_id' => $userId,
                'quantity_delta' => $delta,
                'quantity_after' => $quantityAfter,
                'reason' => $reason,
            ]);
        });
    }
}
