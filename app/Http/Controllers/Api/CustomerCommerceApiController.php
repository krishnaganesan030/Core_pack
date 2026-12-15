<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\CancellationRequest;
use App\Models\Cart;
use App\Models\ContentSection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\CartPricingService;
use App\Services\CheckoutOrderService;
use App\Services\EmailTemplateRenderer;
use App\Services\OrderStatusSchedulerService;
use App\Services\OrderStatusService;
use App\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerCommerceApiController extends Controller
{
    public const PREDEFINED_RETURN_REASONS = [
        'Accidentally placed order',
        'Discovered a cheaper price elsewhere',
        'No longer want the item',
        'Order was placed by mistake',
        'Shipping is delayed',
        'Other (please specify)',
    ];

    public function dashboard(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        [$firstName, $lastName] = array_pad(preg_split('/\s+/', trim($customer->name), 2) ?: [], 2, '');
        $initials = collect(preg_split('/\s+/', trim($customer->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'AS';

        $sections = ContentSection::query()
            ->where('page_key', 'account_dashboard')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('section_key');

        // Header greeting
        $headerSec = $sections->get('header_greeting');
        $headerHeading = $headerSec?->heading ?: 'Your little corner.';
        $headerRawTagline = $headerSec?->tagline ?: 'Welcome back, {customer_name}. Your details, your orders and all your favourite finishing touches, in one place.';
        $headerSubtitle = str_replace(
            ['{customer_name}', '{name}', '{firstName}'],
            [$firstName ?: $customer->name, $customer->name, $firstName ?: $customer->name],
            $headerRawTagline
        );
        $headerLogoutLabel = $headerSec?->button_label ?: 'LOG OUT';
        $headerLogoutUrl = $headerSec?->button_url ?: '/logout';
        $headerPasswordLabel = $headerSec?->settings['secondary_button_label'] ?? 'UPDATE PASSWORD';
        $headerPasswordUrl = $headerSec?->settings['secondary_button_url'] ?? '/account/password';

        // Profile card & sidebar
        $profileSec = $sections->get('profile_card');
        $profileCardTitle = $profileSec?->heading ?: 'Profile Overview';
        $profileUpdateBtnLabel = $profileSec?->button_label ?: 'UPDATE PROFILE ↗';
        $profileUpdateBtnUrl = $profileSec?->button_url ?: '/account/profile';
        $profileHelpText = $profileSec?->tagline ?: 'Need a little help with your account?';
        $profileContactBtnLabel = $profileSec?->settings['secondary_button_label'] ?? 'CONTACT US ↗';
        $profileContactBtnUrl = $profileSec?->settings['secondary_button_url'] ?? '/contact';
        $profileMenuItems = $profileSec?->settings['menu_items'] ?? [
            ['id' => 'profile', 'label' => 'Profile', 'url' => '/account/profile', 'icon' => 'user', 'is_active' => true],
            ['id' => 'orders', 'label' => 'Orders', 'url' => '/account/orders', 'icon' => 'box', 'is_active' => false],
            ['id' => 'addresses', 'label' => 'Address book', 'url' => '/account/addresses', 'icon' => 'map-pin', 'is_active' => false],
            ['id' => 'password', 'label' => 'Password', 'url' => '/account/password', 'icon' => 'lock', 'is_active' => false],
            ['id' => 'logout', 'label' => 'LOG OUT', 'url' => '/logout', 'icon' => 'arrow-left-on-rectangle', 'is_active' => false],
        ];

        // Stats overview
        $statsSec = $sections->get('stats_overview');
        $statCards = $statsSec?->settings['cards'] ?? [];
        $ordersCount = $customer->orders()->count();
        $addressesCount = $customer->addresses()->count();
        $wishlistCount = $this->wishlistFor($customer)->items()->count();

        $stats = [
            [
                'id' => 'orders',
                'label' => $statCards[0]['title'] ?? 'Orders placed',
                'count' => $ordersCount,
                'count_formatted' => str_pad((string) $ordersCount, 2, '0', STR_PAD_LEFT),
                'url' => '/account/orders',
            ],
            [
                'id' => 'addresses',
                'label' => $statCards[1]['title'] ?? 'Saved addresses',
                'count' => $addressesCount,
                'count_formatted' => str_pad((string) $addressesCount, 2, '0', STR_PAD_LEFT),
                'url' => '/account/addresses',
            ],
            [
                'id' => 'wishlist',
                'label' => $statCards[2]['title'] ?? 'Wishlist favourites',
                'count' => $wishlistCount,
                'count_formatted' => str_pad((string) $wishlistCount, 2, '0', STR_PAD_LEFT),
                'url' => '/account/wishlist',
            ],
        ];

        // Latest order
        $latestOrderSec = $sections->get('latest_order');
        $latestOrderTitle = $latestOrderSec?->heading ?: 'Your latest little joy.';
        $latestOrderViewAllLabel = $latestOrderSec?->button_label ?: 'VIEW ALL ORDERS ↗';
        $latestOrderViewAllUrl = $latestOrderSec?->button_url ?: '/account/orders';
        $latestOrderViewBtnLabel = $latestOrderSec?->settings['view_order_button_label'] ?? 'VIEW ORDER ↗';

        $latestOrderRecord = $customer->orders()
            ->with(['items:id,order_id,product_name,quantity,image_path'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->first();

        $latestOrderData = null;
        if ($latestOrderRecord) {
            $itemCount = (int) ($latestOrderRecord->items_count ?: $latestOrderRecord->items->sum('quantity'));
            $placedDate = $latestOrderRecord->placed_at ?? $latestOrderRecord->created_at;
            $itemsSummary = $latestOrderRecord->items->take(2)->pluck('product_name')->filter()->implode(' + ');
            $totalFormatted = '₹'.number_format(((int) $latestOrderRecord->total_minor) / 100, 0);

            $latestOrderData = [
                'id' => $latestOrderRecord->id,
                'order_number' => '#'.($latestOrderRecord->number ?: ('ACC-'.str_pad((string) $latestOrderRecord->id, 5, '0', STR_PAD_LEFT))),
                'number' => $latestOrderRecord->number ?: ('ACC-'.str_pad((string) $latestOrderRecord->id, 5, '0', STR_PAD_LEFT)),
                'placed_text' => 'Placed '.($placedDate ? $placedDate->format('d F Y') : 'recently').' · '.$itemCount.' '.Str::plural('item', $itemCount),
                'status' => $latestOrderRecord->status,
                'status_badge' => strtoupper($latestOrderRecord->status).' · '.($latestOrderRecord->updated_at ? $latestOrderRecord->updated_at->format('d M') : ''),
                'items_summary' => $itemsSummary ?: 'Jewelry & Accessories',
                'paid_summary' => 'Paid '.$totalFormatted.' · '.($latestOrderRecord->shipping_carrier ?: 'Standard delivery'),
                'total' => round(((int) $latestOrderRecord->total_minor) / 100, 2),
                'formatted_total' => $totalFormatted,
                'currency' => $latestOrderRecord->currency ?: 'INR',
                'view_order_button' => [
                    'label' => $latestOrderViewBtnLabel,
                    'url' => '/account/orders/'.$latestOrderRecord->id,
                ],
            ];
        }

        // Default address
        $addressSec = $sections->get('default_address');
        $addressTitle = $addressSec?->heading ?: 'Home sweet home.';
        $addressBookBtnLabel = $addressSec?->button_label ?: 'ADDRESS BOOK ↗';
        $addressBookBtnUrl = $addressSec?->button_url ?: '/account/addresses';

        $defaultAddressRecord = $customer->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();

        $defaultAddressData = null;
        if ($defaultAddressRecord) {
            $cityStateZip = trim(implode(', ', array_filter([
                $defaultAddressRecord->city,
                trim(($defaultAddressRecord->state ?? '').' '.($defaultAddressRecord->postal_code ?? '')),
                $defaultAddressRecord->country_code === 'IN' || empty($defaultAddressRecord->country_code) ? 'India' : $defaultAddressRecord->country_code,
            ])));

            $defaultAddressData = [
                'id' => $defaultAddressRecord->id,
                'name' => $defaultAddressRecord->recipient_name ?: $customer->name,
                'street' => trim($defaultAddressRecord->line_1.($defaultAddressRecord->line_2 ? ', '.$defaultAddressRecord->line_2 : '')),
                'city_state_zip' => $cityStateZip,
                'phone' => $defaultAddressRecord->phone ?: $customer->phone,
                'formatted_address' => $defaultAddressRecord->formatted_address,
                'is_default' => (bool) $defaultAddressRecord->is_default,
            ];
        }

        // Security card
        $securitySec = $sections->get('security_card');
        $securityTitle = $securitySec?->heading ?: 'Keep it just for you.';
        $securityDesc = $securitySec?->body ?: 'A strong password keeps your account safe. You can update yours any time.';
        $securityBtnLabel = $securitySec?->button_label ?: 'CHANGE PASSWORD ↗';
        $securityBtnUrl = $securitySec?->button_url ?: '/account/password';

        return $this->success([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'first_name' => $firstName ?: $customer->name,
                'last_name' => $lastName,
                'initials' => $initials,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'member_since' => $customer->created_at ? $customer->created_at->format('F Y') : 'May 2025',
                'member_since_badge' => 'MEMBER SINCE '.strtoupper($customer->created_at ? $customer->created_at->format('F Y') : 'MAY 2025'),
            ],
            'header' => [
                'heading' => $headerHeading,
                'subtitle' => $headerSubtitle,
                'buttons' => [
                    [
                        'id' => 'logout',
                        'label' => $headerLogoutLabel,
                        'url' => $headerLogoutUrl,
                        'action' => 'logout',
                        'variant' => 'danger',
                    ],
                    [
                        'id' => 'update_password',
                        'label' => $headerPasswordLabel,
                        'url' => $headerPasswordUrl,
                        'variant' => 'warning',
                    ],
                ],
            ],
            'profile_card' => [
                'title' => $profileCardTitle,
                'update_profile_button' => [
                    'label' => $profileUpdateBtnLabel,
                    'url' => $profileUpdateBtnUrl,
                ],
                'navigation' => $profileMenuItems,
                'help_card' => [
                    'text' => $profileHelpText,
                    'button' => [
                        'label' => $profileContactBtnLabel,
                        'url' => $profileContactBtnUrl,
                    ],
                ],
            ],
            'stats' => $stats,
            'latest_order' => [
                'card_title' => $latestOrderTitle,
                'view_all_button' => [
                    'label' => $latestOrderViewAllLabel,
                    'url' => $latestOrderViewAllUrl,
                ],
                'order' => $latestOrderData,
                'empty_state' => $latestOrderData === null ? [
                    'text' => $latestOrderSec?->settings['empty_text'] ?? 'No orders placed yet. Discover our latest collection to add a touch of sparkle.',
                    'button' => [
                        'label' => $latestOrderSec?->settings['empty_button_label'] ?? 'SHOP NEW ARRIVALS ↗',
                        'url' => $latestOrderSec?->settings['empty_button_url'] ?? '/shop',
                    ],
                ] : null,
            ],
            'default_address' => [
                'card_title' => $addressTitle,
                'address_book_button' => [
                    'label' => $addressBookBtnLabel,
                    'url' => $addressBookBtnUrl,
                ],
                'address' => $defaultAddressData,
                'empty_state' => $defaultAddressData === null ? [
                    'text' => $addressSec?->settings['empty_text'] ?? 'No default address saved yet.',
                    'button' => [
                        'label' => $addressSec?->settings['empty_button_label'] ?? 'ADD AN ADDRESS ↗',
                        'url' => $addressSec?->settings['empty_button_url'] ?? '/account/addresses/new',
                    ],
                ] : null,
            ],
            'security_card' => [
                'card_title' => $securityTitle,
                'description' => $securityDesc,
                'change_password_button' => [
                    'label' => $securityBtnLabel,
                    'url' => $securityBtnUrl,
                ],
            ],
            'sections' => $sections->values()->map(fn (ContentSection $s): array => [
                'key' => $s->section_key,
                'title' => $s->title,
                'heading' => $s->heading,
                'tagline' => $s->tagline,
                'body' => $s->body,
                'button_label' => $s->button_label,
                'button_url' => $s->button_url,
                'settings' => $s->settings,
            ])->all(),
        ], 'Customer dashboard retrieved.');
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->success($this->profileData($this->customer($request)));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        $firstName = trim((string) ($request->input('first_name') ?? $request->input('firstName') ?? ''));
        $lastName = trim((string) ($request->input('last_name') ?? $request->input('lastName') ?? ''));
        if (! $request->filled('name') && ($firstName !== '' || $lastName !== '')) {
            $request->merge(['name' => trim($firstName.' '.$lastName)]);
        }

        if (! $request->filled('date_of_birth')) {
            $dobAlias = $request->input('dob') ?? $request->input('dateOfBirth');
            if (filled($dobAlias)) {
                $request->merge(['date_of_birth' => $dobAlias]);
            }
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other', 'prefer_not_to_say'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $oldAvatar = $customer->avatar_path;
        if (isset($data['avatar'])) {
            $data['avatar_path'] = $data['avatar']->store('customer-avatars', 'public');
            unset($data['avatar']);
        }

        $emailChanged = isset($data['email']) && $data['email'] !== $customer->email;

        if ($emailChanged) {
            $customer->email_verified_at = null;
            DB::table('api_access_tokens')->where('user_id', $customer->id)->delete();
        }

        $customer->update($data);

        if ($oldAvatar && $customer->avatar_path !== $oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $this->success($this->profileData($customer->fresh()), 'Profile updated.');
    }

    public function updatePassword(Request $request, EmailTemplateRenderer $emailTemplates): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $customer = $this->customer($request);

        if (! Hash::check($data['current_password'], $customer->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }

        $customer->update(['password' => $data['password']]);
        DB::table('api_access_tokens')->where('user_id', $customer->id)->where('id', '!=', $request->attributes->get('customer_api_token_id'))->delete();
        $emailTemplates->sendTo($customer->email, 'password-changed', 'Your password changed', 'Hello {{ customer_name }}, your password was changed.', ['customer_name' => $customer->name]);

        return $this->success(null, 'Password updated.');
    }

    public function addresses(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        $addresses = $customer->addresses()->orderByDesc('is_default')->orderBy('id')->take(50)->get();

        // If customer has saved addresses but none is marked default, automatically promote the first one to default
        if ($addresses->isNotEmpty() && ! $addresses->contains('is_default', true)) {
            $first = $addresses->first();
            $first->update(['is_default' => true]);
            $first->is_default = true;
            $addresses = $customer->addresses()->orderByDesc('is_default')->orderBy('id')->take(50)->get();
        }

        return $this->success($addresses);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        if ($customer->addresses()->count() >= 50) {
            throw ValidationException::withMessages(['addresses' => 'Maximum limit of 50 saved addresses reached.']);
        }

        $data = $this->validatedAddress($request);

        $address = DB::transaction(function () use ($customer, $data): Address {
            // First address is ALWAYS default; or if explicitly requested, unset prior defaults
            if (($data['is_default'] ?? false) || ! $customer->addresses()->exists()) {
                $customer->addresses()->update(['is_default' => false]);
                $data['is_default'] = true;
            }

            return $customer->addresses()->create($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Address created.',
            'data' => $this->formatAddressResponse($address, $customer->email),
        ], 201);
    }

    public function updateAddress(Request $request, int $address): JsonResponse
    {
        $customer = $this->customer($request);
        $record = $customer->addresses()->findOrFail($address);
        $data = $this->validatedAddress($request, false);

        DB::transaction(function () use ($customer, $record, $data): void {
            if (($data['is_default'] ?? false) === true) {
                $customer->addresses()->where('id', '!=', $record->id)->update(['is_default' => false]);
            }

            $record->update($data);

            // Ensure customer with saved addresses always has at least one default
            if (! $customer->addresses()->where('is_default', true)->exists()) {
                $record->update(['is_default' => true]);
            }
        });

        return $this->success($record->fresh(), 'Address updated.');
    }

    public function deleteAddress(Request $request, int $address): JsonResponse
    {
        $customer = $this->customer($request);
        $record = $customer->addresses()->findOrFail($address);
        $wasDefault = $record->is_default;
        $record->delete();

        if ($wasDefault || ! $customer->addresses()->where('is_default', true)->exists()) {
            $customer->addresses()->orderBy('id')->first()?->update(['is_default' => true]);
        }

        return $this->success(null, 'Address deleted.');
    }

    public function setDefaultAddress(Request $request, int $address): JsonResponse
    {
        $customer = $this->customer($request);
        $record = $customer->addresses()->findOrFail($address);

        DB::transaction(function () use ($customer, $record): void {
            $customer->addresses()->where('id', '!=', $record->id)->update(['is_default' => false]);
            $record->update(['is_default' => true]);
        });

        return $this->success($record->fresh(), 'Default address updated.');
    }

    public function wishlist(Request $request): JsonResponse
    {
        $wishlist = $this->wishlistFor($this->customer($request));
        $items = $wishlist->items()->with(['product.images', 'product.category'])->whereHas('product', fn ($query) => $query->where('status', 'active'))->paginate(20);

        return $this->success([
            'current_page' => $items->currentPage(),
            'per_page' => $items->perPage(),
            'total' => $items->total(),
            'data' => $items->getCollection()->map(function (WishlistItem $item): array {
                $product = $item->product;
                $priceMinor = (int) ($product->sale_price_minor ?? $product->price_minor);
                $priceRupees = round($priceMinor / 100, 2);
                $primaryImage = $product->images->firstWhere('is_primary', true) ?: $product->images->first();

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $product->name,
                    'product_title' => $product->product_title ?? $product->name,
                    'slug' => $product->slug,
                    'price' => $priceRupees,
                    'formatted_price' => '₹'.number_format($priceRupees, 0),
                    'in_stock' => $product->stock_quantity > 0,
                    'availability' => $product->stock_quantity > 0 ? 'in_stock' : 'out_of_stock',
                    'currency' => $product->currency ?: 'INR',
                    'image' => $this->mediaUrl($primaryImage?->path),
                    'image_alt' => $primaryImage?->alt_text ?: $product->name,
                    'category' => $product->category ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name,
                        'slug' => $product->category->slug,
                    ] : null,
                ];
            }),
        ]);
    }

    public function addWishlistItem(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('status', 'active')]]);
        $wishlist = $this->wishlistFor($this->customer($request));
        $item = $wishlist->items()->firstOrCreate(['product_id' => $data['product_id']]);
        $item->load(['product.images', 'product.category']);

        $product = $item->product;
        $priceMinor = (int) ($product->sale_price_minor ?? $product->price_minor);
        $priceRupees = round($priceMinor / 100, 2);
        $primaryImage = $product->images->firstWhere('is_primary', true) ?: $product->images->first();

        return response()->json([
            'success' => true,
            'message' => 'Product saved to wishlist.',
            'data' => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $product->name,
                'product_title' => $product->product_title ?? $product->name,
                'slug' => $product->slug,
                'price' => $priceRupees,
                'formatted_price' => '₹'.number_format($priceRupees, 0),
                'currency' => $product->currency ?: 'INR',
                'image' => $this->mediaUrl($primaryImage?->path),
                'image_alt' => $primaryImage?->alt_text ?: $product->name,
            ],
        ], 201);
    }

    public function removeWishlistItem(Request $request, int $product): JsonResponse
    {
        $this->wishlistFor($this->customer($request))->items()->where('product_id', $product)->delete();

        return $this->success(null, 'Product removed from wishlist.');
    }

    public function cart(Request $request, CartPricingService $pricing): JsonResponse
    {
        $filters = $request->validate(['coupon' => ['nullable', 'string', 'max:100']]);
        $cart = $this->cartFor($this->customer($request));
        $summary = $pricing->summarize($cart, $filters['coupon'] ?? null, $this->customer($request)->id);

        return $this->success($this->cartData($cart, $summary));
    }

    public function checkoutQuote(Request $request, CartPricingService $pricing): JsonResponse
    {
        $data = $request->validate(['coupon' => ['nullable', 'string', 'max:100']]);
        $customer = $this->customer($request);
        $cart = $this->cartFor($customer);
        $summary = $pricing->summarize($cart, $data['coupon'] ?? null, $customer->id);

        $cartData = $this->cartData($cart, $summary);
        $shippingConfigured = $summary['shipping_configured'];

        $settingEnabled = Setting::query()->where('key', 'checkout_enabled')->where('is_pending', false)->value('value');
        $isMockMode = config('shestyle.payment.mode') === 'mock';

        $checkoutAvailable = false;
        $paymentConfigured = false;
        $unavailableReason = 'Checkout is not enabled until tax, shipping, merchant and payment settings are approved.';

        if ($cart->items->isEmpty()) {
            $unavailableReason = 'Your cart is empty.';
        } elseif ($settingEnabled !== null ? filter_var($settingEnabled, FILTER_VALIDATE_BOOLEAN) : (bool) config('shestyle.checkout_enabled', false)) {
            $checkoutAvailable = true;
            $paymentConfigured = true;
            $unavailableReason = null;
        } elseif ($shippingConfigured && $isMockMode) {
            $checkoutAvailable = true;
            $paymentConfigured = true;
            $unavailableReason = null;
        }

        $defaultAddress = $customer->addresses()->where('is_default', true)->first()
            ?? $customer->addresses()->orderBy('id')->first();

        $taxBreakdown = app(\App\Services\TaxCalculationService::class)->calculateForOrder(
            (float) ($cartData['subtotal'] ?? 0),
            $defaultAddress?->state,
        );

        $cartData['tax'] = $taxBreakdown['total_tax_amount'];
        $cartData['formatted_tax'] = '₹'.number_format($taxBreakdown['total_tax_amount'], 2);
        $cartData['total'] = round((float) ($cartData['subtotal'] ?? 0) + (float) ($cartData['shipping'] ?? 0) + $taxBreakdown['total_tax_amount'], 2);
        $cartData['formatted_total'] = '₹'.number_format($cartData['total'], 2);
        $cartData['tax_breakdown'] = $taxBreakdown;
        if (isset($cartData['items']) && is_array($cartData['items'])) {
            $cartData['items'] = array_map(
                fn (array $item): array => array_filter($item, fn (mixed $v): bool => $v !== null),
                $cartData['items'],
            );
        }

        $addressData = $defaultAddress
            ? array_filter($defaultAddress->toArray(), fn (mixed $v): bool => $v !== null)
            : null;

        return $this->success(array_filter([
            'pricing' => $cartData,
            'default_address' => $addressData,
            'checkout_available' => $checkoutAvailable,
            'payment_provider_configured' => $paymentConfigured,
            'payment_provider' => $paymentConfigured ? config('shestyle.payment.provider', 'mock') : null,
            'available_payment_methods' => $paymentConfigured ? [
                ['id' => 'manual_payment', 'name' => 'Manual Payment', 'type' => 'offline'],
                ['id' => 'online_payment', 'name' => 'Online Payment', 'type' => 'online'],
            ] : [],
            'unavailable_reason' => $unavailableReason,
        ], fn (mixed $v): bool => $v !== null));
    }

    public function addCartItem(Request $request, CartPricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('status', 'active')],
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $customer = $this->customer($request);
        $product = Product::query()->where('status', 'active')->findOrFail($data['product_id']);
        $variant = isset($data['variant_id']) ? ProductVariant::query()->where('product_id', $product->id)->where('is_active', true)->findOrFail($data['variant_id']) : null;
        $stock = (int) ($variant?->stock_quantity ?? $product->stock_quantity);

        if ($stock < $data['quantity']) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not available.']);
        }

        $cart = $this->cartFor($customer);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id, 'product_variant_id' => $variant?->id]);
        $item->quantity = (int) $item->quantity + $data['quantity'];

        if ($item->quantity > $stock) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
        }

        $item->save();
        $cart->load(['items.product.images', 'items.variant']);

        return response()->json(['success' => true, 'message' => 'Product added to cart.', 'data' => $this->cartData($cart, $pricing->summarize($cart, null, $customer->id))], 201);
    }

    public function updateCartItem(Request $request, int $item, CartPricingService $pricing): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $customer = $this->customer($request);
        $cart = $this->cartFor($customer);
        $line = $cart->items()->with(['product', 'variant'])->findOrFail($item);

        if (! $line->product || $line->product->status !== 'active' || ($line->variant && ! $line->variant->is_active)) {
            throw ValidationException::withMessages(['product' => 'This cart item is no longer available.']);
        }

        $stock = (int) ($line->variant?->stock_quantity ?? $line->product?->stock_quantity);

        if ($data['quantity'] > $stock) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not available.']);
        }

        $line->update(['quantity' => $data['quantity']]);
        $cart->load(['items.product.images', 'items.variant']);

        return $this->success($this->cartData($cart, $pricing->summarize($cart, null, $customer->id)), 'Cart updated.');
    }

    public function removeCartItem(Request $request, int $item, CartPricingService $pricing): JsonResponse
    {
        $customer = $this->customer($request);
        $cart = $this->cartFor($customer);
        $cart->items()->findOrFail($item)->delete();
        $cart->load(['items.product.images', 'items.variant']);

        return $this->success($this->cartData($cart, $pricing->summarize($cart, null, $customer->id)), 'Cart item removed.');
    }

    public function orders(Request $request): JsonResponse
    {
        $orders = $this->customer($request)->orders()
            ->with(['items:id,order_id,product_name,image_path,image_alt_text'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(10);

        return $this->success([
            'current_page' => $orders->currentPage(),
            'per_page' => $orders->perPage(),
            'total' => $orders->total(),
            'data' => $orders->getCollection()->map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'shipping_carrier' => $order->shipping_carrier,
                'tracking_number' => $order->tracking_number,
                'item_count' => (int) $order->items_count,
                'items_preview' => $order->items->take(3)->map(fn (OrderItem $item): array => [
                    'product_name' => $item->product_name,
                    'image' => $this->mediaUrl($item->image_path),
                    'image_alt' => $item->image_alt_text ?: $item->product_name,
                ])->values(),
                'total' => round(((int) $order->total_minor) / 100, 2),
                'formatted_total' => '₹'.number_format(((int) $order->total_minor) / 100, 0),
                'currency' => $order->currency ?: 'INR',
                'placed_at' => $order->placed_at?->toIso8601String(),
            ]),
        ]);
    }

    public function order(Request $request, int $order): JsonResponse
    {
        $record = $this->customer($request)->orders()->with(['items', 'payments', 'statusHistory' => fn ($query) => $query->where('visible_to_customer', true)->orderBy('created_at')])->findOrFail($order);

        return $this->success($this->formatOrder($record));
    }

    public function placeOrder(Request $request, CheckoutOrderService $checkoutOrderService, PaymentService $paymentService): JsonResponse
    {
        $customer = $this->customer($request);

        $data = $request->validate([
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $customer->id)],
            'shipping_address' => ['nullable', 'array'],
            'shipping_address.recipient_name' => ['required_with:shipping_address', 'string', 'max:255'],
            'shipping_address.phone' => ['required_with:shipping_address', 'string', 'max:30'],
            'shipping_address.line_1' => ['required_with:shipping_address', 'string', 'max:255'],
            'shipping_address.line_2' => ['nullable', 'string', 'max:255'],
            'shipping_address.city' => ['required_with:shipping_address', 'string', 'max:255'],
            'shipping_address.state' => ['required_with:shipping_address', 'string', 'max:255'],
            'shipping_address.postal_code' => ['required_with:shipping_address', 'string', 'max:20'],
            'shipping_address.country_code' => ['required_with:shipping_address', 'string', 'size:2'],
            'billing_address' => ['nullable', 'array'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:100'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'checkout_key' => ['nullable', 'string', 'max:255'],
        ]);

        $paymentMethod = $data['payment_method'] ?? 'mock_card';

        // Idempotency check: if checkout_key is provided and order exists, return it
        if (! empty($data['checkout_key'])) {
            $existingOrder = $customer->orders()->where('checkout_key', $data['checkout_key'])->first();
            if ($existingOrder) {
                $paymentInfo = $paymentService->initiate($existingOrder, $paymentMethod);

                return response()->json([
                    'success' => true,
                    'message' => 'Existing order retrieved.',
                    'data' => [
                        'order' => $this->formatOrder($existingOrder->fresh(['items', 'payments', 'statusHistory'])),
                        'payment' => $paymentInfo,
                    ],
                ], 200);
            }
        }

        $cart = $this->cartFor($customer);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $address = null;
        if (! empty($data['address_id'])) {
            $saved = $customer->addresses()->findOrFail($data['address_id']);
            $address = [
                'recipient_name' => $saved->recipient_name,
                'phone' => $saved->phone,
                'line_1' => $saved->line_1,
                'line_2' => $saved->line_2,
                'city' => $saved->city,
                'state' => $saved->state,
                'postal_code' => $saved->postal_code,
                'country_code' => $saved->country_code,
            ];
        } elseif (! empty($data['shipping_address'])) {
            $address = $data['shipping_address'];
        } else {
            $default = $customer->addresses()->where('is_default', true)->first()
                ?? $customer->addresses()->first();
            if ($default) {
                $address = [
                    'recipient_name' => $default->recipient_name,
                    'phone' => $default->phone,
                    'line_1' => $default->line_1,
                    'line_2' => $default->line_2,
                    'city' => $default->city,
                    'state' => $default->state,
                    'postal_code' => $default->postal_code,
                    'country_code' => $default->country_code,
                ];
            }
        }

        if (! $address) {
            throw ValidationException::withMessages([
                'shipping_address' => 'A valid shipping address or saved address_id is required.',
            ]);
        }

        $paymentMethod = $data['payment_method'] ?? 'mock_card';
        $checkoutKey = $data['checkout_key'] ?? (string) Str::uuid();

        $order = $checkoutOrderService->place(
            address: $address,
            email: $customer->email,
            paymentMethod: $paymentMethod,
            couponCode: $data['coupon_code'] ?? null,
            checkoutKey: $checkoutKey,
            customer: $customer,
            guestSessionKey: '',
        );

        if (! empty($data['customer_note'])) {
            $order->update(['customer_note' => $data['customer_note']]);
        }

        if (! empty($data['billing_address'])) {
            $order->update(['billing_address_snapshot' => $data['billing_address']]);
        }

        $order->update(['payment_status' => 'paid']);

        return response()->json([
            'success' => true,
            'message' => 'Order placed successfully.',
            'data' => [
                'order' => $this->formatOrder($order->fresh(['items', 'payments', 'statusHistory'])),
            ],
        ], 201);
    }

    public function initiateOrderPayment(Request $request, int $order, PaymentService $paymentService): JsonResponse
    {
        $customer = $this->customer($request);
        $record = $customer->orders()->findOrFail($order);

        if ($record->payment_status === 'paid') {
            throw ValidationException::withMessages(['payment' => 'This order is already paid.']);
        }

        if ($record->status === 'cancelled') {
            throw ValidationException::withMessages(['payment' => 'Cannot pay for a cancelled order.']);
        }

        $data = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        $paymentInfo = $paymentService->initiate($record, $data['payment_method'] ?? 'mock_card');

        return $this->success($paymentInfo, 'Payment initiated.');
    }

    public function orderPaymentStatus(Request $request, int $order, PaymentService $paymentService): JsonResponse
    {
        $customer = $this->customer($request);
        $record = $customer->orders()->with('payments')->findOrFail($order);
        $payment = $record->payments()->latest()->first();

        return $this->success([
            'order_id' => $record->id,
            'order_number' => $record->number,
            'order_status' => $record->status,
            'payment_status' => $record->payment_status,
            'total' => round(((int) $record->total_minor) / 100, 2),
            'formatted_total' => '₹'.number_format(((int) $record->total_minor) / 100, 0),
            'currency' => $record->currency,
            'payment' => $payment ? [
                'id' => $payment->id,
                'provider' => $payment->provider,
                'reference' => $payment->provider_reference,
                'method' => $payment->method,
                'status' => $payment->status,
                'amount' => round(((int) $payment->amount_minor) / 100, 2),
                'formatted_amount' => '₹'.number_format(((int) $payment->amount_minor) / 100, 0),
                'currency' => $payment->currency,
                'verified_at' => $payment->verified_at?->toIso8601String(),
                'payload' => $payment->provider_payload,
            ] : null,
        ], 'Payment status retrieved.');
    }

    public function mockPayOrder(Request $request, int $order, PaymentService $paymentService): JsonResponse
    {
        if (config('shestyle.payment.mode') !== 'mock') {
            return response()->json([
                'success' => false,
                'message' => 'Demo payment simulation is only permitted when SHESTYLE_PAYMENT_MODE=mock.',
            ], 403);
        }

        $customer = $this->customer($request);
        $record = $customer->orders()->findOrFail($order);

        $data = $request->validate([
            'action' => ['sometimes', 'required', Rule::in(['success', 'failure', 'pending', 'paid', 'failed'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $outcome = match ($data['action'] ?? 'success') {
            'paid', 'success' => 'success',
            'failed', 'failure' => 'failure',
            default => 'pending',
        };

        $updatedOrder = $paymentService->simulate($record, $outcome, $data['note'] ?? null);

        $message = match ($outcome) {
            'success' => 'Demo payment succeeded. Order confirmed.',
            'failure' => 'Demo payment failed.',
            default => 'Demo payment set to pending.',
        };

        return $this->success([
            'order' => $this->formatOrder($updatedOrder),
            'outcome' => $outcome,
            'payment_status' => $updatedOrder->payment_status,
            'order_status' => $updatedOrder->status,
        ], $message);
    }

    public function mockPaymentCallback(Request $request, PaymentService $paymentService): JsonResponse
    {
        if (config('shestyle.payment.mode') !== 'mock') {
            return response()->json([
                'success' => false,
                'message' => 'Mock payment callback is only permitted when SHESTYLE_PAYMENT_MODE=mock.',
            ], 403);
        }

        $data = $request->validate([
            'reference' => ['required', 'string'],
            'action' => ['sometimes', 'required', Rule::in(['success', 'failure', 'pending', 'paid', 'failed'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = Payment::query()->where('provider_reference', $data['reference'])->first();

        if (! $payment || ! $payment->order) {
            return response()->json(['success' => false, 'message' => 'Payment reference not found.'], 404);
        }

        $outcome = match ($data['action'] ?? 'success') {
            'paid', 'success' => 'success',
            'failed', 'failure' => 'failure',
            default => 'pending',
        };

        $order = $paymentService->simulate($payment->order, $outcome, $data['note'] ?? 'Mock callback received.');

        return $this->success([
            'order_id' => $order->id,
            'order_number' => $order->number,
            'order_status' => $order->status,
            'payment_status' => $order->payment_status,
        ], 'Mock payment callback processed.');
    }

    public function orderTracking(Request $request, int $order): JsonResponse
    {
        $record = $this->customer($request)->orders()->with(['statusHistory' => fn ($query) => $query->where('visible_to_customer', true)->orderBy('created_at')])->findOrFail($order);

        $statusLabel = match ($record->status) {
            'pending_payment' => 'Pending Payment',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancellation_requested' => 'Cancellation Requested',
            'cancelled' => 'Cancelled',
            'return_requested' => 'Return Requested',
            'returned' => 'Returned',
            'refund_pending' => 'Refund Pending',
            'refunded' => 'Refunded',
            default => ucfirst(str_replace('_', ' ', $record->status)),
        };

        $scheduler = app(OrderStatusSchedulerService::class);
        $tracking = $scheduler->trackingSummary($record);
        $deliveryDays = $scheduler->configuredDeliveryDays() ?? 6;
        $orderBaseDate = $record->placed_at ?? $record->created_at ?? now();
        $estimatedDeliveryDate = $orderBaseDate->copy()->addDays($deliveryDays)->format('d F Y');

        return $this->success([
            'order_number' => $record->number,
            'status' => $record->status,
            'status_label' => $statusLabel,
            'status_headline' => $tracking['status_headline'],
            'status_description' => $tracking['status_description'],
            'timeline' => $tracking['timeline'],
            'can_return' => $record->status === 'delivered',
            'available_return_reasons' => self::PREDEFINED_RETURN_REASONS,
            'shipping_carrier' => $tracking['shipping_carrier'],
            'delivery_days' => $deliveryDays,
            'scheduler_enabled' => $tracking['scheduler_enabled'],
            'estimated_delivery' => $tracking['estimated_delivery'],
            'estimated_delivery_date' => $estimatedDeliveryDate,
            'expected_delivery_at' => $tracking['expected_delivery_at'],
            'next_stage' => $tracking['next_stage'],
            'next_stage_label' => $tracking['next_stage_label'],
            'next_stage_at' => $tracking['next_stage_at'],
            'tracking_number' => $record->tracking_number,
            'events' => $record->statusHistory->map(fn ($entry): array => [
                'status' => $entry->to_status,
                'note' => $entry->note,
                'created_at' => $entry->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function invoice(Request $request, int $order): JsonResponse
    {
        $record = $this->customer($request)->orders()->with(['items.product', 'payments', 'statusHistory' => fn ($query) => $query->where('visible_to_customer', true)->orderBy('created_at')])->findOrFail($order);
        $scheduler = app(OrderStatusSchedulerService::class);
        $tracking = $scheduler->trackingSummary($record);
        $deliveryDays = $scheduler->configuredDeliveryDays() ?? 6;
        $orderBaseDate = $record->placed_at ?? $record->created_at ?? now();
        $estimatedDeliveryDate = $orderBaseDate->copy()->addDays($deliveryDays)->format('d F Y');

        $invoiceNumber = $record->invoice_number;
        $invoiceDate = ($record->placed_at ?? $record->created_at)?->format('d F Y') ?? now()->format('d F Y');
        $gstin = '27AATCM9687K1Z7';
        $transactionId = $record->payments->first()?->provider_reference;
        if (empty($transactionId) || $transactionId === $record->number) {
            $year = $record->placed_at?->format('Y') ?? date('Y');
            $transactionId = 'TXN-'.$year.'-'.strtoupper(substr(hash('sha256', (string) $record->id.$record->number), 0, 12));
        }
        $paymentMethod = $record->payments->first()?->method ?? 'Online Transfer';
        $paymentStatus = $record->payment_status === 'paid' ? 'Paid' : ucfirst($record->payment_status);

        $items = $record->items->map(function (OrderItem $item): array {
            $unitPriceRupees = round(((int) $item->unit_price_minor) / 100, 2);
            $lineTotalRupees = round(((int) $item->line_total_minor) / 100, 2);

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'quantity' => (int) $item->quantity,
                'unit_price' => $unitPriceRupees,
                'formatted_unit_price' => '₹'.number_format($unitPriceRupees, 0),
                'line_total' => $lineTotalRupees,
                'formatted_line_total' => '₹'.number_format($lineTotalRupees, 0),
                'image' => $this->mediaUrl($item->image_path),
                'image_alt' => $item->image_alt_text ?: $item->product_name,
            ];
        });

        $subtotalRupees = round(((int) $record->subtotal_minor) / 100, 2);
        $shippingRupees = round(((int) $record->shipping_minor) / 100, 2);
        $taxRupees = round(((int) $record->tax_minor) / 100, 2);
        $discountRupees = round(((int) $record->discount_minor) / 100, 2);
        $totalRupees = round(((int) $record->total_minor) / 100, 2);

        try {
            $companySettings = Setting::query()->whereIn('key', ['site_name', 'company_name', 'company_address', 'contact_email', 'contact_phone', 'gstin'])
                ->where('is_pending', false)->pluck('value', 'key');
        } catch (\Throwable) {
            $companySettings = collect();
        }

        $supplierName = $companySettings->get('company_name') ?: ($companySettings->get('site_name') ?: config('app.name', 'Accessories'));
        $supplierAddress = $companySettings->get('company_address') ?: '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India';
        $supplierEmail = $companySettings->get('contact_email') ?: 'care@accessories.com';
        $supplierPhone = $companySettings->get('contact_phone') ?: '+91 80 4567 8900';
        $supplierGstin = $companySettings->get('gstin') ?: $gstin;
        $amountPaidRupees = $record->payment_status === 'paid' ? $totalRupees : 0.0;
        $amountDueRupees = $record->payment_status === 'paid' ? 0.0 : $totalRupees;

        $shippingAddress = ! empty($record->shipping_address_snapshot) ? $record->shipping_address_snapshot : null;
        $billingAddress = ! empty($record->billing_address_snapshot) ? $record->billing_address_snapshot : $shippingAddress;

        return $this->success([
            'invoice_number' => $invoiceNumber,
            'invoice_date' => $invoiceDate,
            'order_number' => $record->number,
            'order_status' => $record->status,
            'payment_status' => $record->payment_status,
            'payment_method' => $paymentMethod,
            'payment_summary' => "{$paymentMethod} / {$paymentStatus}",
            'transaction_id' => $transactionId,
            'gstin' => $supplierGstin,
            'supplier_details' => [
                'name' => $supplierName,
                'address' => $supplierAddress,
                'email' => $supplierEmail,
                'phone' => $supplierPhone,
                'gstin' => $supplierGstin,
            ],
            'customer_details' => [
                'name' => $shippingAddress['recipient_name'] ?? $record->user?->name,
                'phone' => $shippingAddress['phone'] ?? $record->user?->phone,
                'email' => $record->user?->email,
            ],
            'shipping_address' => $shippingAddress,
            'billing_address' => $billingAddress,
            'items' => $items,
            'subtotal' => $subtotalRupees,
            'formatted_subtotal' => '₹'.number_format($subtotalRupees, 0),
            'shipping' => $shippingRupees,
            'formatted_shipping' => $shippingRupees === 0.0 ? 'FREE' : '₹'.number_format($shippingRupees, 0),
            'tax' => $taxRupees,
            'formatted_tax' => '₹'.number_format($taxRupees, 0),
            'discount' => $discountRupees,
            'formatted_discount' => '₹'.number_format($discountRupees, 0),
            'total' => $totalRupees,
            'formatted_total' => '₹'.number_format($totalRupees, 0),
            'amount_paid' => $amountPaidRupees,
            'formatted_amount_paid' => '₹'.number_format($amountPaidRupees, 0),
            'amount_due' => $amountDueRupees,
            'formatted_amount_due' => '₹'.number_format($amountDueRupees, 0),
            'currency' => $record->currency,
            'shipping_carrier' => $tracking['shipping_carrier'],
            'delivery_days' => $deliveryDays,
            'scheduler_enabled' => $tracking['scheduler_enabled'],
            'estimated_delivery' => $tracking['estimated_delivery'],
            'estimated_delivery_date' => $estimatedDeliveryDate,
            'expected_delivery_at' => $tracking['expected_delivery_at'],
            'merchant_identity_configured' => true,
            'document_available' => true,
            'invoice_url' => url('/api/customer/orders/'.$record->id.'/invoice'),
        ]);
    }

    public function requestCancellation(Request $request, int $order, OrderStatusService $statuses): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);
        $customer = $this->customer($request);
        $record = $customer->orders()->findOrFail($order);

        if ($record->status === 'cancelled' || CancellationRequest::query()->where('order_id', $record->id)->where('status', 'approved')->exists()) {
            throw ValidationException::withMessages(['order' => 'This order has already been cancelled.']);
        }

        if ($record->status === 'delivered') {
            throw ValidationException::withMessages(['order' => 'Delivered orders cannot be cancelled. You may submit a return request instead.']);
        }

        if ($record->status === 'shipped') {
            throw ValidationException::withMessages(['order' => 'Orders that have already shipped cannot be cancelled.']);
        }

        if (CancellationRequest::query()->where('order_id', $record->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['order' => 'A cancellation request is already awaiting review.']);
        }

        $cancellation = DB::transaction(function () use ($record, $customer, $data, $statuses): CancellationRequest {
            $note = $data['reason'].(($data['comments'] ?? '') !== '' ? ': '.$data['comments'] : '');
            $statuses->requestCancellation($record, $customer->id, $note);

            $req = CancellationRequest::query()->create([
                'order_id' => $record->id,
                'user_id' => $customer->id,
                'reason' => $data['reason'],
                'comments' => $data['comments'] ?? null,
                'status' => 'pending',
            ]);

            $statuses->approveCancellation($req, $customer->id, 'Auto-approved on submission');

            return $req->fresh();
        });

        return response()->json(['success' => true, 'message' => 'Cancellation request submitted.', 'data' => $cancellation], 201);
    }

    public function requestReturn(Request $request, int $order, OrderStatusService $statuses): JsonResponse
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'reason' => ['required', 'string', 'max:255'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'refund_method' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $customer = $this->customer($request);
        $record = $customer->orders()->with('items')->findOrFail($order);
        $item = $record->items->firstWhere('id', $data['order_item_id']);

        if (! $item || $data['quantity'] > $item->quantity) {
            throw ValidationException::withMessages(['order_item_id' => 'The selected product is not part of this order or the requested quantity is unavailable.']);
        }

        if ($record->status !== 'delivered') {
            throw ValidationException::withMessages(['order' => 'A return can be requested only for a delivered order.']);
        }

        $deliveryHistory = $record->statusHistory()
            ->where('to_status', 'delivered')
            ->latest('created_at')
            ->first();

        $deliveredAt = $deliveryHistory?->created_at ?? ($record->status === 'delivered' ? $record->updated_at : null);

        if ($deliveredAt && $deliveredAt->isBefore(now()->subDays(7))) {
            throw ValidationException::withMessages(['order' => 'The return window for this order has expired. Returns must be requested within 7 days of delivery.']);
        }

        if (ReturnRequest::query()->where('order_id', $record->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['order' => 'A return request is already awaiting review for this order.']);
        }

        if (ReturnRequest::query()->where('order_id', $record->id)->where('order_item_id', $item->id)->where('status', 'approved')->exists()) {
            throw ValidationException::withMessages(['order_item_id' => 'This product has already been returned.']);
        }

        $evidencePath = $request->file('photo')?->store('return-evidence', 'local');

        try {
            $returnRequest = DB::transaction(function () use ($record, $item, $customer, $data, $evidencePath, $statuses): ReturnRequest {
                $return = ReturnRequest::query()->create([
                    'order_id' => $record->id,
                    'order_item_id' => $item->id,
                    'user_id' => $customer->id,
                    'quantity' => $data['quantity'],
                    'reason' => $data['reason'],
                    'comments' => $data['comments'] ?? null,
                    'refund_method' => $data['refund_method'] ?? null,
                    'evidence_path' => $evidencePath,
                    'status' => 'pending',
                ]);
                $statuses->transition($record, 'return_requested', 'Customer requested return: '.$data['reason'], $customer->id);
                $statuses->approveReturn($return, $customer->id, 'Auto-approved on submission');

                return $return->fresh();
            });
        } catch (\Throwable $exception) {
            if ($evidencePath !== null) {
                Storage::disk('local')->delete($evidencePath);
            }

            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Return request submitted.',
            'data' => [
                'request' => $returnRequest,
                'available_return_reasons' => self::PREDEFINED_RETURN_REASONS,
                'estimated_refund' => null,
                'refund_estimate_configured' => false,
            ],
        ], 201);
    }

    /** @return array<string, mixed> */
    /** @return array<string, mixed> */
    private function formatAddressResponse(Address $address, ?string $email = null): array
    {
        return [
            'id' => $address->id,
            'user_id' => $address->user_id,
            'full_name' => $address->full_name,
            'email' => $address->email ?? $email,
            'phone' => $address->phone,
            'address_line1' => $address->address_line1,
            'address_line2' => $address->address_line2,
            'city' => $address->city,
            'district' => $address->district,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
            'label' => $address->label,
            'is_default' => (bool) $address->is_default,
            'formatted_address' => $address->formatted_address,
            'created_at' => $address->created_at,
            'updated_at' => $address->updated_at,
        ];
    }

    private function validatedAddress(Request $request, bool $required = true): array
    {
        $presence = $required ? 'required' : 'sometimes';

        $normalized = [
            'full_name' => $request->input('full_name', $request->input('recipient_name')),
            'address_line1' => $request->input('address_line1', $request->input('line_1')),
            'address_line2' => $request->input('address_line2', $request->input('line_2')),
            'country' => $request->input('country', $request->input('country_code')),
        ];

        $request->merge(array_filter($normalized, fn ($v): bool => $v !== null));

        return $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'full_name' => [$presence, 'string', 'max:255'],
            'phone' => [$presence, 'string', 'max:30'],
            'address_line1' => [$presence, 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => [$presence, 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'state' => [$presence, 'string', 'max:255'],
            'postal_code' => [$presence, 'string', 'max:20'],
            'country' => [$presence, 'string', 'max:100'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }

    private function customer(Request $request): User
    {
        /** @var User $customer */
        $customer = $request->user();

        return $customer;
    }

    private function wishlistFor(User $customer): Wishlist
    {
        return Wishlist::query()->firstOrCreate(['user_id' => $customer->id], ['name' => 'My Wishlist']);
    }

    private function cartFor(User $customer): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $customer->id], ['currency' => 'INR'])
            ->load(['items.product.images', 'items.product.tax', 'items.variant']);
    }

    /** @param array<string, mixed> $summary
     * @return array<string, mixed>
     */
    private function cartData(Cart $cart, array $summary): array
    {
        $items = collect($summary['items'])->map(function (array $line): array {
            $unitPriceRupees = round($line['unit_price_minor'] / 100, 2);
            $lineTotalRupees = round($line['line_total_minor'] / 100, 2);

            return [
                'id' => $line['cart_item']->id,
                'product_id' => $line['product']->id,
                'name' => $line['product']->name,
                'product_title' => $line['product']->product_title ?? $line['product']->name,
                'slug' => $line['product']->slug,
                'price' => $unitPriceRupees,
                'formatted_price' => '₹'.number_format($unitPriceRupees, 0),
                'quantity' => (int) $line['cart_item']->quantity,
                'line_total' => $lineTotalRupees,
                'formatted_line_total' => '₹'.number_format($lineTotalRupees, 0),
                'currency' => $line['product']->currency ?: 'INR',
                'image' => $this->mediaUrl($line['product']->images->firstWhere('is_primary', true)?->path ?: $line['product']->images->first()?->path),
                'image_alt' => $line['product']->images->firstWhere('is_primary', true)?->alt_text ?: ($line['product']->images->first()?->alt_text ?: $line['product']->name),
            ];
        })->values();

        $subtotalRupees = round($summary['subtotal_minor'] / 100, 2);
        $shippingRupees = round($summary['shipping_minor'] / 100, 2);
        $taxRupees = round($summary['tax_minor'] / 100, 2);
        $totalRupees = round($summary['total_minor'] / 100, 2);
        $totalQuantity = (int) $items->sum('quantity');

        return [
            'items' => $items,
            'item_count' => $totalQuantity,
            'subtotal' => $subtotalRupees,
            'formatted_subtotal' => '₹'.number_format($subtotalRupees, 0),
            'shipping' => $shippingRupees,
            'formatted_shipping' => $summary['shipping_minor'] === 0 ? 'FREE' : '₹'.number_format($shippingRupees, 0),
            'tax' => $taxRupees,
            'formatted_tax' => '₹'.number_format($taxRupees, 0),
            'total' => $totalRupees,
            'formatted_total' => '₹'.number_format($totalRupees, 0),
            'currency' => $cart->currency ?: 'INR',
        ];
    }

    /** @return array<string, mixed> */
    private function formatOrder(Order $record): array
    {
        $statusLabel = match ($record->status) {
            'pending_payment' => 'Pending Payment',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancellation_requested' => 'Cancellation Requested',
            'cancelled' => 'Cancelled',
            'return_requested' => 'Return Requested',
            'returned' => 'Returned',
            'refund_pending' => 'Refund Pending',
            'refunded' => 'Refunded',
            default => ucfirst(str_replace('_', ' ', $record->status)),
        };

        $scheduler = app(OrderStatusSchedulerService::class);
        $tracking = $scheduler->trackingSummary($record);
        $deliveryDays = $scheduler->configuredDeliveryDays() ?? 6;
        $orderBaseDate = $record->placed_at ?? $record->created_at ?? now();
        $estimatedDeliveryDate = $orderBaseDate->copy()->addDays($deliveryDays)->format('d F Y');

        return [
            'id' => $record->id,
            'number' => $record->number,
            'status' => $record->status,
            'status_label' => $statusLabel,
            'status_headline' => $tracking['status_headline'],
            'status_description' => $tracking['status_description'],
            'timeline' => $tracking['timeline'],
            'can_return' => $record->status === 'delivered',
            'available_return_reasons' => self::PREDEFINED_RETURN_REASONS,
            'payment_status' => $record->payment_status,
            'payment_method' => $record->payments->first()?->method,
            'tracking_number' => $record->tracking_number,
            'shipping_carrier' => $tracking['shipping_carrier'],
            'delivery_days' => $deliveryDays,
            'scheduler_enabled' => $tracking['scheduler_enabled'],
            'estimated_delivery' => $tracking['estimated_delivery'],
            'estimated_delivery_date' => $estimatedDeliveryDate,
            'expected_delivery_at' => $tracking['expected_delivery_at'],
            'next_stage' => $tracking['next_stage'],
            'next_stage_label' => $tracking['next_stage_label'],
            'next_stage_at' => $tracking['next_stage_at'],
            'shipping_address' => ! empty($record->shipping_address_snapshot) ? $record->shipping_address_snapshot : null,
            'billing_address' => ! empty($record->billing_address_snapshot) ? $record->billing_address_snapshot : null,
            'items' => $record->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'name' => $item->product_name,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'image' => $this->mediaUrl($item->image_path),
                'image_alt' => $item->image_alt_text ?: $item->product_name,
                'options' => $item->options ?? [],
                'quantity' => (int) $item->quantity,
                'price' => round(((int) $item->unit_price_minor) / 100, 2),
                'formatted_price' => '₹'.number_format(((int) $item->unit_price_minor) / 100, 0),
                'line_total' => round(((int) $item->line_total_minor) / 100, 2),
                'formatted_line_total' => '₹'.number_format(((int) $item->line_total_minor) / 100, 0),
            ]),
            'subtotal' => round(((int) $record->subtotal_minor) / 100, 2),
            'formatted_subtotal' => '₹'.number_format(((int) $record->subtotal_minor) / 100, 0),
            'discount' => round(((int) $record->discount_minor) / 100, 2),
            'formatted_discount' => '₹'.number_format(((int) $record->discount_minor) / 100, 0),
            'shipping' => round(((int) $record->shipping_minor) / 100, 2),
            'formatted_shipping' => ((int) $record->shipping_minor) === 0 ? 'FREE' : '₹'.number_format(((int) $record->shipping_minor) / 100, 0),
            'tax' => round(((int) $record->tax_minor) / 100, 2),
            'formatted_tax' => '₹'.number_format(((int) $record->tax_minor) / 100, 0),
            'total' => round(((int) $record->total_minor) / 100, 2),
            'formatted_total' => '₹'.number_format(((int) $record->total_minor) / 100, 0),
            'currency' => $record->currency,
            'placed_at' => $record->placed_at?->toIso8601String(),
            'status_history' => $record->statusHistory->map(fn ($entry): array => [
                'status' => $entry->to_status,
                'note' => $entry->note,
                'created_at' => $entry->created_at?->toIso8601String(),
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function profileData(User $customer): array
    {
        [$firstName, $lastName] = array_pad(preg_split('/\s+/', trim($customer->name), 2) ?: [], 2, '');
        $initials = collect(preg_split('/\s+/', trim($customer->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'AS';

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'initials' => $initials,
            'email' => $customer->email,
            'email_verified' => $customer->email_verified_at !== null,
            'is_email_verified' => $customer->email_verified_at !== null,
            'phone' => $customer->phone,
            'gender' => $customer->gender,
            'date_of_birth' => $customer->date_of_birth?->toDateString(),
            'member_since' => $customer->created_at?->format('F Y') ?? 'May 2025',
            'member_since_badge' => 'MEMBER SINCE '.strtoupper($customer->created_at?->format('F Y') ?? 'MAY 2025'),
            'orders_count' => $customer->orders()->count(),
            'addresses_count' => $customer->addresses()->count(),
            'wishlist_count' => $this->wishlistFor($customer)->items()->count(),
            'avatar' => $customer->avatar_path ? $this->mediaUrl($customer->avatar_path) : null,
            'dashboard_ui' => [
                'header_title' => 'Your little corner.',
                'latest_order_title' => 'Your latest little joy.',
                'default_address_title' => 'Home sweet home.',
                'security_title' => 'Keep it just for you.',
            ],
        ];
    }

    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
            ? $path
            : '/storage/'.ltrim($path, '/');
    }

    private function success(mixed $data, string $message = 'Request completed.'): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data]);
    }
}
