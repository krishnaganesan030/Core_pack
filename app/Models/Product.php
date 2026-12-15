<?php

namespace App\Models;

use App\Models\Concerns\HasMediaAssets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasMediaAssets;
    protected $fillable = ['category_id', 'brand_id', 'tax_id', 'name', 'product_title', 'slug', 'sku', 'short_description', 'description', 'specifications', 'material', 'color', 'size', 'weight_grams', 'dimensions', 'care_instructions', 'mrp_minor', 'price_minor', 'sale_price_minor', 'tax_rate_basis_points', 'currency', 'stock_quantity', 'low_stock_threshold', 'shipping_weight_grams', 'shipping_class', 'estimated_delivery', 'status', 'is_active', 'is_featured', 'is_new_arrival', 'is_trending', 'is_best_seller', 'is_popular', 'is_flash_sale', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['specifications' => 'array', 'is_featured' => 'boolean', 'is_new_arrival' => 'boolean', 'is_trending' => 'boolean', 'is_best_seller' => 'boolean', 'is_flash_sale' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (empty($product->product_title) && filled($product->name)) {
                $product->product_title = $product->name;
            } elseif (empty($product->name) && filled($product->product_title)) {
                $product->name = $product->product_title;
            }
            if ($product->price_minor && blank($product->sale_price_minor)) {
                $product->sale_price_minor = $product->price_minor;
            }
            if ($product->price_minor && blank($product->mrp_minor)) {
                $product->mrp_minor = $product->price_minor;
            }
            if ($product->isDirty('is_best_seller')) {
                $product->is_trending = $product->is_best_seller;
            }
        });

        static::saved(function (): void {
            Cache::forget('site_home_payload');
            Cache::forget('site_home_payload_v2');
            Cache::forget('site_sections_home');
            Cache::forget('site_sections_v2_home');
        });

        static::deleted(function (): void {
            Cache::forget('site_home_payload');
            Cache::forget('site_home_payload_v2');
            Cache::forget('site_sections_home');
            Cache::forget('site_sections_v2_home');
        });
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    public function setIsActiveAttribute(mixed $value): void
    {
        $isActive = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        $this->attributes['status'] = $isActive ? 'active' : 'inactive';
    }

    public function getIsPopularAttribute(): bool
    {
        return (bool) ($this->is_best_seller || $this->is_trending);
    }

    public function setIsPopularAttribute(mixed $value): void
    {
        $isPopular = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        $this->attributes['is_best_seller'] = $isPopular;
        $this->attributes['is_trending'] = $isPopular;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function effectiveTaxRateBasisPoints(): ?int
    {
        if ($this->tax_id !== null) {
            return $this->tax?->is_active ? (int) $this->tax->rate_basis_points : null;
        }

        return $this->tax_rate_basis_points === null ? null : (int) $this->tax_rate_basis_points;
    }

    public function isTaxInclusive(): bool
    {
        return $this->tax_id !== null && (bool) $this->tax?->is_inclusive;
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'product_id')->where('is_primary', true);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_product');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'product_id');
    }
}
