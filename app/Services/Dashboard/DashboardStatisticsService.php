<?php

namespace App\Services\Dashboard;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardStatisticsService
{
    /** @return array<string, mixed> */
    public function buildTopKpis(array $dateRange, array $filters = []): array
    {
        $rev = Order::query()->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->sum('total_minor') / 100;
        $orders = Order::query()->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();
        $productsTotal = Product::query()->count();
        $productsNew = Product::query()->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();
        $customersTotal = User::query()->where(fn ($q) => $q->where('role', 'customer')->orWhereNull('role'))->count();
        $customersNew = User::query()->where(fn ($q) => $q->where('role', 'customer')->orWhereNull('role'))->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();

        $flatSpark = ['line' => 'M 0 18 L 22 14 L 44 16 L 66 8 L 88 4'];

        return [
            'revenue' => ['range' => '₹'.number_format($rev, 2), 'growth' => '0%', 'trend' => 'up', 'spark' => $flatSpark],
            'orders' => ['range' => number_format($orders), 'growth' => '0%', 'trend' => 'up', 'spark' => $flatSpark],
            'products' => ['total' => number_format($productsTotal), 'added_in_period' => $productsNew, 'spark' => $flatSpark],
            'customers' => ['total' => number_format($customersTotal), 'new_in_period' => $customersNew, 'spark' => $flatSpark],
        ];
    }

    /** @return array<string, mixed> */
    public function buildSectionStatistics(array $dateRange, array $filters = [], string $prodTile = '', string $contactTile = '', string $newsTile = ''): array
    {
        $totalProducts = Product::query()->count();
        $outOfStock = Product::query()->where('stock_quantity', '<=', 0)->count();
        $lowStock = Product::query()->whereBetween('stock_quantity', [1, 5])->count();
        $inStock = Product::query()->where('stock_quantity', '>', 5)->count();

        $totalContacts = ContactMessage::query()->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();
        $repliedContacts = ContactMessage::query()->where('status', 'replied')->count();
        $readContacts = ContactMessage::query()->where('status', 'read')->count();
        $unreadContacts = ContactMessage::query()->whereIn('status', ['new', 'unread'])->count();

        $totalSubs = NewsletterSubscriber::query()->count();
        $activeSubs = NewsletterSubscriber::query()->whereNull('unsubscribed_at')->count();
        $unsubSubs = NewsletterSubscriber::query()->whereNotNull('unsubscribed_at')->count();

        return [
            'catalog' => [
                'categories_count' => Category::query()->count(),
                'added_in_range' => Product::query()->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
                'tiles' => [
                    ['label' => 'Total Products', 'value' => $totalProducts, 'tone' => 'blue', 'icon' => 'cube', 'url' => ProductResource::getUrl('index')],
                    ['label' => 'Out of Stock', 'value' => $outOfStock, 'tone' => 'red', 'icon' => 'x-circle', 'url' => ProductResource::getUrl('index')],
                    ['label' => 'Low Stock', 'value' => $lowStock, 'tone' => 'orange', 'icon' => 'exclamation', 'url' => ProductResource::getUrl('index')],
                    ['label' => 'In Stock', 'value' => $inStock, 'tone' => 'green', 'icon' => 'check-circle', 'url' => ProductResource::getUrl('index')],
                ],
            ],
            'contact' => [
                'tiles' => [
                    ['label' => 'Total Inquiries', 'value' => $totalContacts, 'tone' => 'blue', 'icon' => 'envelope', 'url' => ContactMessageResource::getUrl('index')],
                    ['label' => 'Responded', 'value' => $repliedContacts, 'tone' => 'green', 'icon' => 'check-circle', 'url' => ContactMessageResource::getUrl('index')],
                    ['label' => 'Need to Respond', 'value' => $readContacts, 'tone' => 'indigo', 'icon' => 'clock', 'url' => ContactMessageResource::getUrl('index')],
                    ['label' => 'Unread', 'value' => $unreadContacts, 'tone' => 'orange', 'icon' => 'bell', 'url' => ContactMessageResource::getUrl('index')],
                ],
            ],
            'newsletter' => [
                'tiles' => [
                    ['label' => 'Total Signups', 'value' => $totalSubs, 'tone' => 'blue', 'icon' => 'paper-airplane', 'url' => NewsletterSubscriberResource::getUrl('index')],
                    ['label' => 'Subscribed', 'value' => $activeSubs, 'tone' => 'green', 'icon' => 'check-circle', 'url' => NewsletterSubscriberResource::getUrl('index')],
                    ['label' => 'Unsubscribed', 'value' => $unsubSubs, 'tone' => 'gray', 'icon' => 'ban', 'url' => NewsletterSubscriberResource::getUrl('index')],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function buildRecentOrders(array $dateRange, array $filters = []): array
    {
        $query = Order::query()->with('user')->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->latest();
        if (! empty($filters['order_status'])) {
            $query->where('status', $filters['order_status']);
        }
        if (! empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        $matchingCount = (clone $query)->count();
        $rows = $query->limit(5)->get()->map(fn (Order $o): array => [
            'number' => $o->number,
            'customer' => $o->user?->name ?? $o->email ?? 'Guest',
            'date' => $o->created_at->format('M j, Y'),
            'payment_status' => ucfirst((string) $o->payment_status),
            'raw_status' => (string) $o->status,
            'status' => str((string) $o->status)->replace('_', ' ')->title()->toString(),
            'amount' => '₹'.number_format(((int) $o->total_minor) / 100, 2),
            'url' => OrderResource::getUrl('edit', ['record' => $o]),
        ]);

        return [
            'rows' => $rows,
            'matching_count' => $matchingCount,
            'view_all_url' => OrderResource::getUrl('index'),
        ];
    }

    /** @return array<string, mixed> */
    public function buildRecentCustomers(array $dateRange, array $filters = []): array
    {
        $query = User::query()->where(fn ($q) => $q->where('role', 'customer')->orWhereNull('role'))->latest();
        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        $matchingCount = (clone $query)->count();
        $rows = $query->limit(5)->get()->map(function (User $u): array {
            $initials = collect(explode(' ', trim((string) $u->name)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');

            return [
                'name' => $u->name,
                'email' => $u->email,
                'initials' => $initials ?: 'CU',
                'joined' => $u->created_at->format('M j, Y'),
                'is_active' => (bool) $u->is_active,
                'status' => $u->is_active ? 'Active' : 'Inactive',
                'url' => UserResource::getUrl('edit', ['record' => $u]),
            ];
        });

        return [
            'rows' => $rows,
            'matching_count' => $matchingCount,
            'view_all_url' => UserResource::getUrl('index'),
        ];
    }
}
