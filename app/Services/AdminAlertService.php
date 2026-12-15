<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Filament\Notifications\Notification;

class AdminAlertService
{
    public function __construct(
        protected EmailTemplateRenderer $emailRenderer,
    ) {}

    /** @param string|list<string> $permissions */
    public function notify(string $title, string $body, string|array $permissions): void
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];

        User::query()->where('is_active', true)->whereIn('role', ['admin', 'staff'])->get()
            ->filter(fn (User $user): bool => $user->isAdmin() || collect($permissions)->contains(fn (string $permission): bool => $user->canManage($permission)))
            ->each(function (User $user) use ($title, $body): void {
                $notification = Notification::make()->title($title)->body($body);
                $user->notifyNow($notification->toDatabase());
            });
    }

    public function notifyLowStock(Product $product): void
    {
        $title = 'Low stock alert: '.$product->name;
        $body = "Product {$product->name} (SKU: {$product->sku}) is at or below its low stock threshold. Remaining stock: {$product->stock_quantity}, threshold: {$product->low_stock_threshold}.";

        $this->notify($title, $body, ['products.manage', 'inventory_movements.manage']);

        if ($this->emailRenderer->isSmtpActive()) {
            User::query()->where('is_active', true)->whereIn('role', ['admin', 'staff'])->get()
                ->filter(fn (User $user): bool => $user->isAdmin() || $user->canManage('products.manage'))
                ->each(function (User $admin) use ($product): void {
                    $this->emailRenderer->sendTo(
                        recipient: $admin->email,
                        key: 'low-stock-alert',
                        fallbackSubject: 'Low Stock Alert: {{ product_name }}',
                        fallbackBody: "Hello {{ admin_name }},\n\nThe product **{{ product_name }}** (SKU: `{{ sku }}`) has reached low inventory.\n\n- **Remaining Stock**: {{ current_stock }}\n- **Low Stock Threshold**: {{ threshold }}\n\nPlease restock this item soon in the SheStyle admin catalog.",
                        variables: [
                            'admin_name' => $admin->name,
                            'product_name' => $product->name,
                            'sku' => $product->sku,
                            'current_stock' => $product->stock_quantity,
                            'threshold' => $product->low_stock_threshold,
                        ],
                    );
                });
        }
    }
}
