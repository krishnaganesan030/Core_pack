<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Services\ProductTaxCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogApiController extends Controller
{
    public function attributes(): JsonResponse
    {
        $attributes = Cache::remember('catalog_attributes_payload', 3600, function (): array {
            return ProductAttribute::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['name', 'slug', 'type', 'options', 'is_required'])
                ->map(fn (ProductAttribute $attr): array => [
                    'name' => $attr->name,
                    'slug' => $attr->slug,
                    'type' => $attr->type,
                    'options' => $attr->options ?? [],
                    'is_required' => (bool) $attr->is_required,
                ])
                ->all();
        });

        return $this->success($attributes);
    }

    public function categories(): JsonResponse
    {
        $data = Cache::remember('catalog_categories_payload_v2', 3600, function (): array {
            $categories = Category::query()->where('is_active', true)->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query->where('is_active', true)
                    ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
                    ->orderBy('sort_order')->orderBy('name')])
                ->withCount(['products' => fn ($query) => $query->where('status', 'active')])
                ->orderBy('sort_order')->orderBy('name')->get();

            return $categories->map(function (Category $category): array {
                $children = $category->children->map(fn (Category $child): array => [
                    'id' => $child->id,
                    'sort_order' => (int) $child->sort_order,
                    'name' => $child->name,
                    'slug' => $child->slug,
                    'image' => $this->mediaUrl($child->image_path),
                    'image_alt' => $child->image_alt_text ?: $child->name,
                    'product_count' => (int) ($child->products_count ?? 0),
                ])->values()->all();

                $totalCount = (int) $category->products_count + (int) $category->children->sum('products_count');

                return [
                    'id' => $category->id,
                    'sort_order' => (int) $category->sort_order,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'image' => $this->mediaUrl($category->image_path),
                    'image_alt' => $category->image_alt_text ?: $category->name,
                    'product_count' => $totalCount,
                    'children' => $children,
                ];
            })->all();
        });

        return $this->success($data);
    }

    public function banners(): JsonResponse
    {
        $data = Cache::remember('catalog_banners_payload', 1800, function (): array {
            $banners = Banner::query()->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->orderBy('sort_order')->orderBy('id')->get();

            return $banners->map(fn (Banner $banner): array => [
                'id' => $banner->id,
                'sort_order' => (int) $banner->sort_order,
                'title' => $banner->title,
                'description' => $banner->description,
                'image' => $this->mediaUrl($banner->image_path),
                'image_alt' => $banner->image_alt_text ?: $banner->title,
                'button_label' => $banner->button_label,
                'button_url' => $banner->button_url,
            ])->all();
        });

        return $this->success($data);
    }

    public function products(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'parent_category_id' => ['nullable', 'integer', 'min:1'],
            'child_category_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', Rule::in(['featured', 'price_asc', 'price_desc', 'newest', 'name'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
            'featured' => ['nullable', 'boolean'],
        ]);

        $searchQuery = trim((string) ($filters['q'] ?? ''));
        $hasSearch = filled($searchQuery);
        $searchValid = mb_strlen($searchQuery) >= 3;

        if ($request->routeIs('api.public.search') && $hasSearch && ! $searchValid) {
            return $this->success([
                'current_page' => 1,
                'per_page' => (int) ($filters['per_page'] ?? 12),
                'total' => 0,
                'last_page' => 1,
                'data' => [],
                'min_characters_required' => 3,
                'query' => $searchQuery,
            ], 'Search query must be at least 3 characters.');
        }

        $products = Product::query()->where('status', 'active')
            ->with([
                'category:id,name,slug,parent_id',
                'category.parent:id,name,slug',
                'images' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'variants' => fn ($query) => $query->where('is_active', true),
                'tax:id,name,rate_basis_points,is_active,is_inclusive',
            ])
            ->when($hasSearch && $searchValid, fn ($query) => $query->where(fn ($matches) => $matches->where('name', 'like', '%'.$searchQuery.'%')->orWhere('short_description', 'like', '%'.$searchQuery.'%')->orWhere('description', 'like', '%'.$searchQuery.'%')))
            ->when(isset($filters['parent_category_id']), fn ($query) => $query->whereHas('category', fn ($c) => $c->where('id', (int) $filters['parent_category_id'])->orWhere('parent_id', (int) $filters['parent_category_id'])))
            ->when(isset($filters['child_category_id']), fn ($query) => $query->where('category_id', (int) $filters['child_category_id']))
            ->when(isset($filters['category_id']) && ! isset($filters['parent_category_id']) && ! isset($filters['child_category_id']), fn ($query) => $query->whereHas('category', fn ($c) => $c->where('id', (int) $filters['category_id'])->orWhere('parent_id', (int) $filters['category_id'])))
            ->when($filters['category'] ?? null, function ($query, string $catParam): void {
                if (is_numeric($catParam)) {
                    $catId = (int) $catParam;
                    $query->whereHas('category', fn ($c) => $c->where('id', $catId)->orWhere('parent_id', $catId));
                } else {
                    $slugs = [$catParam];
                    if ($catParam === 'jewelry') {
                        $slugs[] = 'jewellery';
                    } elseif ($catParam === 'jewellery') {
                        $slugs[] = 'jewelry';
                    }
                    $query->whereHas('category', fn ($category) => $category->whereIn('slug', $slugs)
                        ->orWhere('slug', 'like', "%{$catParam}%")
                        ->orWhereHas('parent', fn ($parent) => $parent->whereIn('slug', $slugs)->orWhere('slug', 'like', "%{$catParam}%"))
                    );
                }
            })
            ->when(isset($filters['min_price']), function ($query) use ($filters) {
                $val = (int) $filters['min_price'];
                $minor = $val < 100000 ? $val * 100 : $val;

                return $query->whereRaw('COALESCE(sale_price_minor, price_minor) >= ?', [$minor]);
            })
            ->when(isset($filters['max_price']), function ($query) use ($filters) {
                $val = (int) $filters['max_price'];
                $minor = $val < 100000 ? $val * 100 : $val;

                return $query->whereRaw('COALESCE(sale_price_minor, price_minor) <= ?', [$minor]);
            })
            ->when(isset($filters['featured']), fn ($query) => $query->where('is_featured', (bool) $filters['featured']));

        match ($filters['sort'] ?? 'featured') {
            'price_asc' => $products->orderByRaw('COALESCE(sale_price_minor, price_minor) ASC')->orderBy('id'),
            'price_desc' => $products->orderByRaw('COALESCE(sale_price_minor, price_minor) DESC')->orderBy('id'),
            'newest' => $products->orderByDesc('created_at')->orderByDesc('id'),
            'name' => $products->orderBy('name')->orderBy('id'),
            default => $products->orderByDesc('is_featured')->orderByDesc('created_at')->orderByDesc('id'),
        };

        $page = $products->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();

        return $this->success([
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
            'data' => $page->getCollection()->map(fn (Product $product): array => $this->productData($product)),
        ]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::query()->where('status', 'active')
            ->with([
                'category:id,name,slug,parent_id',
                'category.parent:id,name,slug',
                'images' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'variants' => fn ($query) => $query->where('is_active', true),
                'tax:id,name,rate_basis_points,is_active,is_inclusive',
            ])
            ->where('slug', $slug)->firstOrFail();

        return $this->success([
            'product' => $this->productData($product, true),
        ]);
    }

    /** @return array<string, mixed> */
    private function productData(Product $product, bool $detailed = false): array
    {
        $taxBasisPoints = $product->effectiveTaxRateBasisPoints() ?? app(ProductTaxCalculationService::class)->rateForUnitPrice((int) ($product->sale_price_minor ?? $product->price_minor));
        $taxPercent = intdiv($taxBasisPoints, 100);
        $taxName = $product->tax?->name ?? ($taxPercent === 5 ? 'GST 5% (Under ₹2,500)' : 'GST 18% (₹2,500 and above)');

        $priceMinor = (int) ($product->sale_price_minor ?? $product->price_minor);
        $priceRupees = round($priceMinor / 100, 2);
        $mrpMinor = $product->mrp_minor === null ? null : (int) $product->mrp_minor;
        $mrpRupees = $mrpMinor !== null ? round($mrpMinor / 100, 2) : null;
        $primaryImage = $product->images->firstWhere('is_primary', true) ?: $product->images->first();

        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'product_title' => $product->product_title ?? $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'short_description' => $product->short_description,
            'price' => $priceRupees,
            'formatted_price' => '₹'.number_format($priceRupees, 0),
            'currency' => $product->currency ?: 'INR',
            'tax_name' => $taxName,
            'tax_rate_percent' => $taxPercent,
            'tax_inclusive' => $product->isTaxInclusive(),
            'stock_quantity' => (int) $product->stock_quantity,
            'availability' => $this->isAvailable($product) ? 'in_stock' : 'out_of_stock',
            'is_popular' => (bool) $product->is_popular,
            'is_featured' => (bool) $product->is_featured,
            'is_new_arrival' => (bool) $product->is_new_arrival,
            'image' => $this->mediaUrl($primaryImage?->path),
            'image_alt' => $primaryImage?->alt_text ?: $product->name,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
                'parent_id' => $product->category->parent_id,
                'parent_name' => $product->category->parent?->name,
                'parent_slug' => $product->category->parent?->slug,
            ] : null,
            'images' => $product->images->sortBy('sort_order')->map(fn ($image): array => [
                'url' => $this->mediaUrl($image->path),
                'alt' => $image->alt_text,
                'is_primary' => (bool) $image->is_primary,
                'sort_order' => (int) $image->sort_order,
            ])->values(),
        ];

        if ($mrpRupees !== null && $mrpRupees > $priceRupees) {
            $data['mrp'] = $mrpRupees;
            $data['formatted_mrp'] = '₹'.number_format($mrpRupees, 0);
        }

        if ($detailed) {
            $data['description'] = $product->description;

            $specifications = $product->specifications;
            if (is_string($specifications)) {
                $specifications = json_decode($specifications, true);
            }
            $formattedSpecs = [];
            if (is_array($specifications) && ! empty($specifications)) {
                foreach ($specifications as $k => $v) {
                    if (is_array($v) && (isset($v['label']) || isset($v['key']))) {
                        $key = $v['key'] ?? $v['label'] ?? null;
                        $val = $v['value'] ?? '';
                        if ($key !== null && $key !== '') {
                            $formattedSpecs[(string) $key] = (string) $val;
                        }
                    } elseif (is_scalar($v)) {
                        $formattedSpecs[(string) $k] = (string) $v;
                    }
                }
            }
            $data['specifications'] = ! empty($formattedSpecs) ? $formattedSpecs : (object) [];

            if ($product->relationLoaded('variants') && $product->variants->isNotEmpty()) {
                $data['variants'] = $product->variants->map(function ($variant) use ($product): array {
                    $variantBasisPoints = app(ProductTaxCalculationService::class)->rateForUnitPrice((int) ($variant->price_minor ?? $product->sale_price_minor ?? $product->price_minor));
                    $variantRatePercent = intdiv($variantBasisPoints, 100);
                    $variantTaxName = $product->tax?->name ?? ($variantRatePercent === 5 ? 'GST 5% (Under ₹2,500)' : 'GST 18% (₹2,500 and above)');
                    $variantRupees = $variant->price_minor === null ? null : round(((int) $variant->price_minor) / 100, 2);

                    return [
                        'id' => $variant->id,
                        'sku' => $variant->sku,
                        'options' => $variant->options ?? [],
                        'price' => $variantRupees,
                        'formatted_price' => $variantRupees !== null ? '₹'.number_format($variantRupees, 0) : null,
                        'tax_name' => $variantTaxName,
                        'tax_rate_percent' => $variantRatePercent,
                        'tax_inclusive' => false,
                        'availability' => $variant->stock_quantity > 0 ? 'in_stock' : 'out_of_stock',
                    ];
                })->values();
            }
        }

        return $data;
    }

    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://', '/']) ? $path : '/storage/'.ltrim($path, '/');
    }

    private function isAvailable(Product $product): bool
    {
        if ($product->stock_quantity > 0) {
            return true;
        }

        return $product->variants->contains(fn ($variant): bool => $variant->is_active && $variant->stock_quantity > 0);
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Catalog data retrieved.', 'data' => $data]);
    }
}
