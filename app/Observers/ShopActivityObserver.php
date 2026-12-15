<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AdminAlertService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShopActivityObserver
{
    public function created(Model $model): void
    {
        $this->record('created', $model, [], $model->getAttributes());

        if ($model instanceof Order) {
            DB::afterCommit(fn (): mixed => app(AdminAlertService::class)->notify('New order placed', 'A new order is ready for review.', 'orders.manage'));
        }

        if ($model instanceof InventoryMovement) {
            DB::afterCommit(fn (): mixed => $this->notifyInventoryChange($model));
        }
    }

    public function updated(Model $model): void
    {
        $this->record('updated', $model, $model->getPrevious(), $model->getChanges());

        if ($model instanceof Order && $model->wasChanged('status')) {
            DB::afterCommit(fn (): mixed => app(AdminAlertService::class)->notify('Order status changed', 'An order status was updated.', 'orders.manage'));
        }

        if ($model instanceof Product && $model->wasChanged('stock_quantity') && $model->stock_quantity <= $model->low_stock_threshold) {
            DB::afterCommit(fn (): mixed => app(AdminAlertService::class)->notifyLowStock($model));
        }
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model, $model->getAttributes(), []);
    }

    /** @param array<string, mixed> $previousValues
     * @param  array<string, mixed>  $newValues
     */
    private function record(string $action, Model $model, array $previousValues, array $newValues): void
    {
        $sensitiveFields = ['password', 'remember_token', 'two_factor_secret', 'api_token', 'token', 'secret', 'provider_payload'];
        $privateValueFields = [...$sensitiveFields, 'email', 'phone', 'shipping_address_snapshot', 'billing_address_snapshot', 'customer_note', 'message'];
        $changedFields = array_values(array_unique([...array_keys($previousValues), ...array_keys($newValues)]));
        $safeFields = array_values(array_filter($changedFields, fn (string $field): bool => ! in_array($field, $sensitiveFields, true)));
        $valueFields = array_values(array_diff($safeFields, $privateValueFields));
        $previous = array_intersect_key($previousValues, array_flip($valueFields));
        $new = array_intersect_key($newValues, array_flip($valueFields));

        if ($model instanceof Setting && preg_match('/password|secret|token|api[_-]?key|private[_-]?key/i', (string) $model->key) === 1) {
            $valueFields = [];
            $previous = [];
            $new = [];
        }

        $userId = null;
        try {
            $userId = Auth::id();
        } catch (\Throwable) {
            $userId = null;
        }

        ActivityLog::query()->create([
            'user_id' => $userId,
            'action' => class_basename($model).'_'.$action,
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'properties' => ['changed_fields' => $safeFields, 'previous' => $previous, 'new' => $new],
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private function notifyInventoryChange(InventoryMovement $movement): void
    {
        $alerts = app(AdminAlertService::class);
        $alerts->notify('Inventory changed', 'A product stock quantity was updated.', ['products.manage', 'inventory_movements.manage']);
        $product = Product::query()->find($movement->product_id);

        if ($product && $product->stock_quantity <= $product->low_stock_threshold) {
            $alerts->notifyLowStock($product);
        }
    }
}
