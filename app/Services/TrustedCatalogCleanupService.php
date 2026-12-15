<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TrustedCatalogCleanupService
{
    public const CONFIRMATION_PHRASE = 'CLEANUP CATALOG';

    public function isTrustedAdmin(?User $user): bool
    {
        if (! $user || blank($user->email)) {
            return false;
        }

        $raw = (string) config('services.trusted_admin.emails', '');
        $allowed = collect(explode(',', $raw))
            ->map(fn (string $email): string => mb_strtolower(trim($email)))
            ->filter()
            ->values();

        if ($allowed->isEmpty()) {
            return false;
        }

        return $allowed->contains(mb_strtolower(trim((string) $user->email)));
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function verifyTurnstile(?string $token, ?string $ip = null): array
    {
        if (blank($token)) {
            return ['success' => false, 'message' => 'Please complete the Cloudflare Turnstile verification.'];
        }

        $secret = (string) config('services.turnstile.secret_key', '');
        $verifyUrl = (string) config('services.turnstile.verify_url', 'https://challenges.cloudflare.com/turnstile/v0/siteverify');

        if (blank($secret)) {
            return ['success' => false, 'message' => 'Turnstile secret key is not configured.'];
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post($verifyUrl, array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            if (! $response->successful()) {
                return ['success' => false, 'message' => 'Turnstile verification service unavailable.'];
            }

            $payload = $response->json();

            if (! is_array($payload) || ! ($payload['success'] ?? false)) {
                return ['success' => false, 'message' => 'Turnstile verification failed or expired. Please try again.'];
            }

            return ['success' => true, 'message' => 'Verified.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Unable to verify Turnstile token: '.$e->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(): array
    {
        $protectedProductIds = OrderItem::query()
            ->whereNotNull('product_id')
            ->distinct()
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->values();

        $removableProductsQuery = Product::query()
            ->when($protectedProductIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $protectedProductIds));

        $removableProductIds = (clone $removableProductsQuery)->pluck('id');

        $protectedCategoryIds = $protectedProductIds->isNotEmpty()
            ? Product::query()->whereIn('id', $protectedProductIds)->whereNotNull('category_id')->distinct()->pluck('category_id')
            : collect();

        $removableCategoriesQuery = Category::query()
            ->when($protectedCategoryIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $protectedCategoryIds));

        $removableCategoryIds = (clone $removableCategoriesQuery)->pluck('id');

        $removableMediaQuery = Media::query()->where(function ($q) use ($removableProductIds, $removableCategoryIds): void {
            $q->where('model_type', \App\Models\MediaAsset::class)
                ->orWhere(function ($sub) use ($removableProductIds): void {
                    $sub->where('model_type', Product::class)->whereIn('model_id', $removableProductIds);
                })
                ->orWhere(function ($sub) use ($removableCategoryIds): void {
                    $sub->where('model_type', Category::class)->whereIn('model_id', $removableCategoryIds);
                });
        });

        return [
            'removable' => [
                'products_count' => $removableProductIds->count(),
                'categories_count' => $removableCategoryIds->count(),
                'media_count' => (clone $removableMediaQuery)->count(),
                'sample_products' => (clone $removableProductsQuery)->limit(10)->pluck('name', 'id')->all(),
                'sample_categories' => (clone $removableCategoriesQuery)->limit(10)->pluck('name', 'id')->all(),
            ],
            'preserved' => [
                'orders_count' => Order::query()->count(),
                'order_items_count' => OrderItem::query()->count(),
                'protected_products_count' => $protectedProductIds->count(),
                'protected_categories_count' => $protectedCategoryIds->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(User $admin, string $ipAddress): array
    {
        $preview = $this->preview();

        $deleted = DB::transaction(function () use ($preview): array {
            $protectedProductIds = OrderItem::query()
                ->whereNotNull('product_id')
                ->distinct()
                ->pluck('product_id')
                ->map(fn ($id): int => (int) $id)
                ->values();

            $removableProductIds = Product::query()
                ->when($protectedProductIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $protectedProductIds))
                ->pluck('id');

            $protectedCategoryIds = $protectedProductIds->isNotEmpty()
                ? Product::query()->whereIn('id', $protectedProductIds)->whereNotNull('category_id')->distinct()->pluck('category_id')
                : collect();

            $removableCategoryIds = Category::query()
                ->when($protectedCategoryIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $protectedCategoryIds))
                ->pluck('id');

            $mediaItems = Media::query()->where(function ($q) use ($removableProductIds, $removableCategoryIds): void {
                $q->where('model_type', \App\Models\MediaAsset::class)
                    ->orWhere(function ($sub) use ($removableProductIds): void {
                        $sub->where('model_type', Product::class)->whereIn('model_id', $removableProductIds);
                    })
                    ->orWhere(function ($sub) use ($removableCategoryIds): void {
                        $sub->where('model_type', Category::class)->whereIn('model_id', $removableCategoryIds);
                    });
            })->get();

            $mediaDeleted = 0;
            foreach ($mediaItems as $media) {
                $disk = $media->disk ?: 'public';
                $relativePath = $media->getPathRelativeToRoot();
                if ($relativePath && Storage::disk($disk)->exists($relativePath)) {
                    Storage::disk($disk)->delete($relativePath);
                }
                $media->delete();
                $mediaDeleted++;
            }

            $productsDeleted = $removableProductIds->isNotEmpty()
                ? Product::query()->whereIn('id', $removableProductIds)->delete()
                : 0;

            $categoriesDeleted = $removableCategoryIds->isNotEmpty()
                ? Category::query()->whereIn('id', $removableCategoryIds)->delete()
                : 0;

            return [
                'products_deleted' => $productsDeleted,
                'categories_deleted' => $categoriesDeleted,
                'media_deleted' => $mediaDeleted,
                'preview' => $preview,
            ];
        });

        ActivityLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'catalog.cleanup.executed',
            'description' => "Trusted admin {$admin->email} executed order-safe catalog cleanup.",
            'properties' => [
                'admin_email' => $admin->email,
                'ip_address' => $ipAddress,
                'deleted' => [
                    'products' => $deleted['products_deleted'],
                    'categories' => $deleted['categories_deleted'],
                    'media' => $deleted['media_deleted'],
                ],
                'preserved' => $preview['preserved'],
                'executed_at' => now()->toIso8601String(),
            ],
        ]);

        return $deleted;
    }
}
