<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\ContentSection;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\NavigationItem;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\Setting;
use App\Services\EmailTemplateRenderer;
use App\Services\SiteContentBuilderService;
use App\Services\SiteContentElementCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiteApiController extends Controller
{
    public function siteSettings(Request $request): JsonResponse
    {
        $requested = collect(explode(',', (string) ($request->query('section') ?? $request->query('keys') ?? '')))
            ->map(fn (string $s): string => trim($s))
            ->filter()
            ->values()
            ->all();

        $settings = \App\Models\Setting::query()->pluck('value', 'key')->toArray();

        $all = [
            'header' => $this->sections('header')->values()->all(),
            'footer' => $this->sections('footer')->values()->all(),
            'company_info' => [
                'company_name' => $settings['company_name'] ?? null,
                'company_address' => $settings['company_address'] ?? null,
                'store_state' => $settings['store_state'] ?? null,
                'gstin' => $settings['gstin'] ?? null,
            ],
            'site_info' => [
                'site_name' => $settings['site_name'] ?? null,
                'support_email' => $settings['support_email'] ?? null,
                'contact_phone' => $settings['contact_phone'] ?? null,
                'support_hours' => $settings['support_hours'] ?? null,
            ],
            'logos' => [
                'site_logo_path' => $settings['site_logo_path'] ?? ($settings['logo_path'] ?? null),
            ],
            'favicons' => [
                'favicon_path' => $settings['favicon_path'] ?? null,
            ],
            'custom_css' => $settings['custom_css'] ?? '',
            'custom_js' => $settings['custom_js'] ?? '',
            'design_color_codes' => [
                'primary_color' => $settings['primary_color'] ?? '#1F4D1A',
                'secondary_color' => $settings['secondary_color'] ?? '#111827',
            ],
            'design' => [
                'theme' => $settings['theme'] ?? 'default',
            ],
            'banners' => \App\Models\Banner::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ];

        $payload = $requested === []
            ? $all
            : array_intersect_key($all, array_flip($requested));

        return $this->success($payload);
    }

    public function emptyPages(Request $request): JsonResponse
    {
        $pageKey = trim((string) ($request->query('page_key') ?? $request->query('key') ?? ''));
        $keys = ['search_empty', 'wishlist_empty', 'cart_empty', 'orders_empty', 'address_empty', 'not_found'];

        if ($pageKey !== '' && in_array($pageKey, $keys, true)) {
            return $this->success([$pageKey => $this->sections($pageKey)->values()->all()]);
        }

        $data = [];
        foreach ($keys as $k) {
            $data[$k] = $this->sections($k)->values()->all();
        }

        return $this->success($data);
    }

    public function home(): JsonResponse
    {
        $data = Cache::remember('site_home_payload_v2', 1800, function (): array {
            $sections = $this->sections('home')->values()->all();

            return ['sections' => $sections];
        });

        return $this->success($data);
    }

    public function about(): JsonResponse
    {
        $data = Cache::remember('site_about_payload', 3600, fn (): array => [
            'sections' => $this->sections('about')->values()->all(),
        ]);

        return $this->success($data);
    }

    public function branding(): JsonResponse
    {
        $data = Cache::remember('site_branding_payload', 3600, function (): array {
            $settings = Setting::query()
                ->whereIn('key', [
                    'site_name', 'frontend_header_logo', 'footer_logo', 'favicon', 'checkout_logo', 'manual_payment_logo', 'invoice_logo', 'social_facebook',
                    'social_instagram', 'social_x', 'social_linkedin', 'social_youtube', 'social_pinterest',
                    'frontend_custom_css', 'frontend_custom_js',
                ])
                ->where('is_pending', false)
                ->whereNotNull('value')
                ->pluck('value', 'key');

            return [
                'sections' => $this->sections('branding')->values()->all(),
                'site_name' => $settings->get('site_name') ?: config('app.name', 'Accessories'),
                'company_name' => $settings->get('company_name') ?: 'Creative Company',
                'logos' => array_filter([
                    'header' => $settings->get('frontend_header_logo') ? $this->mediaUrl($settings->get('frontend_header_logo')) : null,
                    'footer' => $settings->get('footer_logo') ? $this->mediaUrl($settings->get('footer_logo')) : null,
                    'favicon' => $settings->get('favicon') ? $this->mediaUrl($settings->get('favicon')) : null,
                    'checkout' => $settings->get('checkout_logo') ? $this->mediaUrl($settings->get('checkout_logo')) : null,
                    'manual_payment' => $settings->get('manual_payment_logo') ? $this->mediaUrl($settings->get('manual_payment_logo')) : null,
                    'invoice' => $settings->get('invoice_logo') ? $this->mediaUrl($settings->get('invoice_logo')) : null,
                ]),
                'social_links' => array_filter([
                    'facebook' => $settings->get('social_facebook'),
                    'instagram' => $settings->get('social_instagram'),
                    'x' => $settings->get('social_x'),
                    'linkedin' => $settings->get('social_linkedin'),
                    'youtube' => $settings->get('social_youtube'),
                    'pinterest' => $settings->get('social_pinterest'),
                ]),
                'custom_css' => $settings->get('frontend_custom_css'),
                'custom_js' => $settings->get('frontend_custom_js'),
            ];
        });

        return $this->success($data);
    }

    public function contactPage(): JsonResponse
    {
        return $this->success(['sections' => $this->sections('contact'), 'contact' => $this->contactSettings()]);
    }

    public function contactDetails(): JsonResponse
    {
        return $this->success($this->contactSettings());
    }

    public function submitContact(Request $request, EmailTemplateRenderer $emailTemplates): JsonResponse
    {
        $contactTopics = $this->contactTopicOptions();
        $contactTopicValues = array_keys($contactTopics);
        $subjectRules = ['required', 'string', 'max:255'];

        if ($contactTopicValues !== []) {
            $normalizedTopics = [];
            foreach ($contactTopicValues as $topic) {
                $normalizedTopics[mb_strtolower(trim((string) $topic))] = (string) $topic;
            }
            $subjectRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($normalizedTopics): void {
                if (! is_string($value) || ! isset($normalizedTopics[mb_strtolower(trim($value))])) {
                    $fail('The selected subject is invalid.');
                }
            };
        }

        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['nullable', 'string', 'max:100'],
            'emailid' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => $subjectRules,
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $matchedSubject = $data['subject'];
        if ($contactTopicValues !== []) {
            foreach ($contactTopicValues as $topic) {
                if (mb_strtolower(trim((string) $topic)) === mb_strtolower(trim((string) $data['subject']))) {
                    $matchedSubject = $contactTopics[$topic] ?? $topic;
                    break;
                }
            }
        }

        $message = ContactMessage::query()->create([
            'name' => trim($data['firstname'].' '.($data['lastname'] ?? '')),
            'email' => $data['emailid'],
            'phone' => $data['phone'] ?? null,
            'subject' => $matchedSubject,
            'message' => $data['message'],
            'status' => 'unread',
        ]);

        $emailTemplates->sendTo($message->email, 'contact-confirmation', 'We received your message', 'Hello {{ customer_name }}, we received your message and will respond soon.', ['customer_name' => $message->name]);

        return response()->json(['success' => true, 'message' => 'Your message has been received.'], 201);
    }

    public function authPages(): JsonResponse
    {
        $data = Cache::remember('site_auth_pages_payload', 3600, function (): array {
            $loginSections = $this->sections('auth_login')->values()->map(function (array $sec): array {
                $s = $sec['settings'] ?? [];

                return array_filter([
                    'key' => $sec['key'] ?? 'screen_content',
                    'section_name' => $sec['section_name'] ?? ($sec['title'] ?? 'Login screen'),
                    'heading' => $sec['heading'] ?? null,
                    'tagline' => $sec['tagline'] ?? null,
                    'button_label' => $sec['button_label'] ?? null,
                    'button_url' => $sec['button_url'] ?? null,
                    'image' => $sec['image'] ?? null,
                    'image_alt' => $sec['image_alt'] ?? null,
                    'settings' => [
                        'email_label' => $s['email_label'] ?? 'EMAIL ADDRESS',
                        'email_placeholder' => $s['email_placeholder'] ?? 'you@example.com',
                        'password_label' => $s['password_label'] ?? 'PASSWORD',
                        'password_placeholder' => $s['password_placeholder'] ?? '••••••••••••',
                        'forgot_password_label' => $s['forgot_password_label'] ?? 'Forgot Password?',
                        'forgot_password_url' => $s['forgot_password_url'] ?? '/forgot-password',
                        'register_prompt_text' => $s['register_prompt_text'] ?? "DON'T HAVE AN ACCOUNT?",
                        'register_link_text' => $s['register_link_text'] ?? 'REGISTER',
                        'register_link_url' => $s['register_link_url'] ?? '/register',
                    ],
                ], fn (mixed $v): bool => $v !== null);
            })->all();

            return [
                'login' => $loginSections,
                'register' => $this->sections('auth_register')->values()->all(),
                'forgot_password' => $this->sections('auth_reset_password')->values()->all(),
                'otp' => $this->sections('auth_otp')->values()->all(),
                'new_password' => $this->sections('auth_new_password')->values()->all(),
                'logout_confirm' => $this->sections('auth_logout_confirm')->values()->all(),
                // 'otp' => $this->sections('auth_otp')->values()->all(),
            ];
        });

        return $this->success($data);
    }

    public function pageContent(string $page_key): JsonResponse
    {
        abort_unless(array_key_exists($page_key, ContentSection::pageOptions()), 404);
        abort_unless($this->isPagePublic($page_key), 404);

        $page = CmsPage::query()->where('page_key', $page_key)->first();
        $data = [
            'key' => $page_key,
            'title' => ContentSection::pageOptions()[$page_key],
            'sections' => $this->sections($page_key)->values()->all(),
        ];

        if ($page) {
            $pageData = [
                'title' => $page->title,
                'slug' => $page->slug,
                'page_type' => $page->page_type,
                'description' => $page->description,
                'featured_image' => $page->featured_image_path ? $this->mediaUrl($page->featured_image_path) : null,
            ];

            $data['page'] = $pageData;
        }

        return $this->success($data);
    }

    public function header(): JsonResponse
    {
        try {
            $data = Cache::remember('site_header_payload', 3600, fn (): array => $this->buildHeaderPayload());
        } catch (\Throwable) {
            $data = $this->buildHeaderPayload();
        }

        return $this->success($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildHeaderPayload(): array
    {
        $sections = $this->sections('header')->values()->all();
        $first = $sections[0] ?? [];
        $secSettings = $first['settings'] ?? [];

        $brandName = 'Accessories';
        $logoPath = null;
        try {
            $settings = Setting::query()
                ->whereIn('key', ['site_name', 'frontend_header_logo'])
                ->where('is_pending', false)
                ->pluck('value', 'key');
            $brandName = filled($settings->get('site_name')) ? (string) $settings->get('site_name') : 'Accessories';
            $logoPath = $settings->get('frontend_header_logo');
        } catch (\Throwable) {
        }

        $defaultScroll = ['BAGS', 'JEWELLERY', 'WATCHES', 'SUNGLASSES', 'SCARVES'];
        $scrollTexts = collect($secSettings['scroll_texts'] ?? $defaultScroll)
            ->map(fn (mixed $w): string => trim((string) $w))
            ->filter()
            ->take(5)
            ->values()
            ->all();

        $defaultMenus = [
            ['label' => 'HOME', 'url' => '/', 'enabled' => true],
            ['label' => 'SHOP', 'url' => '/shop', 'enabled' => true],
            ['label' => 'ABOUT', 'url' => '/about', 'enabled' => true],
            ['label' => 'JOURNAL', 'url' => '/journal', 'enabled' => true],
            ['label' => 'FAQ', 'url' => '/faq', 'enabled' => true],
            ['label' => 'CONTACT', 'url' => '/contact', 'enabled' => true],
        ];
        $menuItems = collect($secSettings['menu_items'] ?? $defaultMenus)
            ->filter(fn (mixed $item): bool => is_array($item) && ($item['enabled'] ?? true) && filled($item['label'] ?? null))
            ->map(fn (array $item): array => [
                'label' => trim((string) $item['label']),
                'url' => trim((string) ($item['url'] ?? '/')),
            ])
            ->values()
            ->all();

        return [
            'brand_name' => $brandName,
            'logo_url' => filled($logoPath) ? $this->mediaUrl((string) $logoPath) : null,
            'logo_alt' => $brandName,
            'scroll_texts' => $scrollTexts !== [] ? $scrollTexts : $defaultScroll,
            'menu_items' => $menuItems,
            'actions' => [
                'search' => ['enabled' => (bool) ($secSettings['show_search'] ?? true), 'url' => '/search'],
                'account' => ['enabled' => (bool) ($secSettings['show_account'] ?? true), 'url' => '/account'],
                'wishlist' => ['enabled' => (bool) ($secSettings['show_wishlist'] ?? true), 'url' => '/wishlist'],
                'cart' => ['enabled' => (bool) ($secSettings['show_cart'] ?? true), 'url' => '/cart'],
            ],
        ];
    }

    public function footer(): JsonResponse
    {
        try {
            $data = Cache::remember('site_footer_payload', 3600, fn (): array => $this->buildFooterPayload());
        } catch (\Throwable) {
            $data = $this->buildFooterPayload();
        }

        return $this->success($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFooterPayload(): array
    {
        $sections = $this->sections('footer');
        $source = $this->sourceContent();
        $collectionCards = collect($source['home_sections'] ?? [])->firstWhere('key', 'featured_collections')['settings']['cards'] ?? [];
        $contact = $this->contactSettings();

        $firstSection = $sections->first() ?? [];
        $footerSecSettings = $firstSection['settings'] ?? [];
        $selectedCategoryIds = collect($footerSecSettings['category_ids'] ?? [])->filter()->map(fn ($id): int => (int) $id)->all();
        $categoryOrder = collect($footerSecSettings['category_order'] ?? [])->filter()->map(fn ($id): int => (int) $id)->all();
        $selectedPolicyIds = collect($footerSecSettings['policy_ids'] ?? [])->filter()->map(fn ($id): int => (int) $id)->all();
        $policyOrder = collect($footerSecSettings['policy_order'] ?? [])->filter()->map(fn ($id): int => (int) $id)->all();

        $categories = null;
        try {
            $dbCategories = Category::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->when($selectedCategoryIds !== [], fn ($q) => $q->whereIn('id', $selectedCategoryIds))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
            if ($dbCategories->isNotEmpty()) {
                if ($categoryOrder !== []) {
                    $dbCategories = $dbCategories->sortBy(function (Category $c) use ($categoryOrder): int {
                        $pos = array_search($c->id, $categoryOrder, true);

                        return $pos === false ? PHP_INT_MAX : $pos;
                    })->values();
                }
                $categories = $dbCategories->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ])->values();
            }
        } catch (\Throwable) {
            // database offline or query failed
        }

        if ($categories === null || $categories->isEmpty()) {
            $categories = collect($collectionCards)->map(fn (array $card): array => [
                'name' => $card['title'] ?? $card['label'] ?? '',
                'slug' => Str::slug($card['title'] ?? $card['label'] ?? ''),
            ])->filter(fn (array $category): bool => $category['name'] !== '')->values();
        }

        $brandName = $contact['shop_name'] ?? 'Accessories';
        $companyName = $contact['company_name'] ?? 'Creative Company';

        $footerAboutSetting = null;
        $footerAddressSetting = null;
        $copyrightSetting = null;
        $footerLogoSetting = null;

        try {
            $footerSettings = Setting::query()
                ->whereIn('key', ['footer_logo', 'footer_about_text', 'footer_address', 'copyright_text'])
                ->where('is_pending', false)
                ->pluck('value', 'key');
            $footerLogoSetting = $footerSettings->get('footer_logo');
            $footerAboutSetting = $footerSettings->get('footer_about_text');
            $footerAddressSetting = $footerSettings->get('footer_address');
            $copyrightSetting = $footerSettings->get('copyright_text');
        } catch (\Throwable) {
            // fallback when database is offline
        }

        $logoUrl = filled($footerLogoSetting) ? $this->mediaUrl($footerLogoSetting) : null;
        $logoAlt = $brandName;

        $policies = $this->footerPolicies()->values();
        if ($selectedPolicyIds !== []) {
            $policies = $policies->filter(fn (array $p): bool => in_array((int) ($p['id'] ?? 0), $selectedPolicyIds, true))->values();
        }
        if ($policyOrder !== []) {
            $policies = $policies->sortBy(function (array $p) use ($policyOrder): int {
                $pos = array_search((int) ($p['id'] ?? 0), $policyOrder, true);

                return $pos === false ? PHP_INT_MAX : $pos;
            })->values();
        }

        $configuredQuickLinks = collect($footerSecSettings['quick_links'] ?? [])
            ->filter(fn (mixed $item): bool => is_array($item) && ($item['enabled'] ?? true) && filled($item['label'] ?? null))
            ->map(fn (array $item, int $idx): array => [
                'id' => null,
                'sort_order' => $idx,
                'label' => $item['label'],
                'url' => $item['url'] ?? '/',
                'children' => [],
            ])->values();

        return [
            'brand_name' => $brandName,
            'logo_url' => $logoUrl,
            'logo_alt' => $logoAlt,
            'footer_tagline' => $footerSecSettings['footer_tagline'] ?? null,
            'column_headings' => [
                'quick_links' => $footerSecSettings['quick_links_heading'] ?? 'Quick Links',
                'categories' => $footerSecSettings['categories_heading'] ?? 'Categories',
                'policies' => $footerSecSettings['policies_heading'] ?? 'Policies',
                'contact' => $footerSecSettings['contact_heading'] ?? 'Contact',
            ],
            'sections' => $sections->values()->all(),
            'contact' => $contact,
            'contact_icons' => array_filter([
                'company' => ! empty($footerSecSettings['company_icon']) ? $this->mediaUrl($footerSecSettings['company_icon']) : null,
                'address' => ! empty($footerSecSettings['address_icon']) ? $this->mediaUrl($footerSecSettings['address_icon']) : null,
                'email' => ! empty($footerSecSettings['email_icon']) ? $this->mediaUrl($footerSecSettings['email_icon']) : null,
                'phone' => ! empty($footerSecSettings['phone_icon']) ? $this->mediaUrl($footerSecSettings['phone_icon']) : null,
            ]),
            'about_text' => filled($footerAboutSetting) ? $footerAboutSetting : ($firstSection['body'] ?? ($source['footer']['copy'] ?? null)),
            'address' => filled($footerAddressSetting) ? $footerAddressSetting : ($contact['company_address'] ?? null),
            'navigation' => $configuredQuickLinks->isNotEmpty() ? $configuredQuickLinks->all() : $this->footerNavigationItems()->values()->all(),
            'policies' => $policies->all(),
            'categories' => $categories instanceof \Illuminate\Support\Collection ? $categories->values()->all() : ($categories ?? []),
            'copyright' => filled($copyrightSetting) ? $copyrightSetting : '© '.date('Y').' '.$companyName.'. All rights reserved.',
        ];
    }

    public function navigation(string $location = 'header'): JsonResponse
    {
        abort_unless(in_array($location, ['header', 'footer'], true), 404);

        $data = Cache::remember("site_navigation_{$location}_payload", 3600, function () use ($location): array {
            $items = $this->navigationItems($location)->values()->all();

            if ($location === 'footer' && $items === []) {
                return $this->buildFooterPayload()['navigation'] ?? [];
            }

            if ($location === 'header' && $items === []) {
                return $this->buildHeaderPayload()['menu_items'] ?? [];
            }

            return $items;
        });

        return $this->success($data);
    }

    public function paymentInfo(): JsonResponse
    {
        $keys = ['bank_name', 'bank_account_name', 'bank_account_number', 'bank_ifsc', 'upi_id'];
        $details = Setting::query()->whereIn('key', $keys)->where('is_pending', false)->whereNotNull('value')->pluck('value', 'key')->all();

        if ($details === []) {
            return response()->json(['success' => false, 'message' => 'Manual payment details have not been configured.'], 404);
        }

        return $this->success($details);
    }

    public function shippingMethods(): JsonResponse
    {
        $data = Cache::remember('site_shipping_methods_payload', 3600, function (): array {
            $settings = Setting::query()
                ->whereIn('key', [
                    'shipping_flat_minor',
                    'free_shipping_threshold_minor',
                    'shipping_carrier_default',
                    'shipping_delivery_days',
                    'order_scheduler_enabled',
                    'order_scheduler_unit',
                ])
                ->where('is_pending', false)
                ->pluck('value', 'key');

            $flatSetting = $settings->get('shipping_flat_minor');
            $freeThresholdSetting = $settings->get('free_shipping_threshold_minor');

            $standardRate = $flatSetting !== null && ctype_digit((string) $flatSetting)
                ? (int) $flatSetting
                : (int) config('shestyle.shipping.default_rate_minor', 5000);

            $freeThreshold = $freeThresholdSetting !== null && ctype_digit((string) $freeThresholdSetting)
                ? (int) $freeThresholdSetting
                : (int) config('shestyle.shipping.free_threshold_minor', 150000);

            $expressRate = $standardRate + 10000;
            $carrier = filled($settings->get('shipping_carrier_default'))
                ? trim((string) $settings->get('shipping_carrier_default'))
                : 'Standard Delivery';
            $rawDays = $settings->get('shipping_delivery_days');
            $deliveryDays = ($rawDays !== null && is_numeric($rawDays))
                ? max(1, min(60, (int) $rawDays))
                : 6;
            $schedulerEnabled = in_array(
                strtolower(trim((string) ($settings->get('order_scheduler_enabled') ?? '0'))),
                ['1', 'true', 'yes', 'on'],
                true
            );
            $schedulerUnit = strtolower(trim((string) ($settings->get('order_scheduler_unit') ?? 'days'))) === 'minutes'
                ? 'minutes'
                : 'days';
            $estimatedDelivery = $schedulerUnit === 'minutes'
                ? "{$deliveryDays} ".Str::plural('minute', $deliveryDays).' (QA mode)'
                : "{$deliveryDays} ".Str::plural('business day', $deliveryDays);

            return [
                [
                    'id' => 'standard',
                    'name' => 'Standard Shipping',
                    'code' => 'STANDARD',
                    'carrier' => $carrier,
                    'shipping_carrier_default' => $carrier,
                    'delivery_days' => $deliveryDays,
                    'scheduler_enabled' => $schedulerEnabled,
                    'scheduler_unit' => $schedulerUnit,
                    'rate_minor' => $standardRate,
                    'rate' => round($standardRate / 100, 2),
                    'formatted_rate' => $standardRate === 0 ? 'FREE' : '₹'.number_format($standardRate / 100, 0),
                    'currency' => 'INR',
                    'estimated_delivery' => $estimatedDelivery,
                    'free_threshold_minor' => $freeThreshold,
                    'free_threshold' => round($freeThreshold / 100, 2),
                    'formatted_free_threshold' => '₹'.number_format($freeThreshold / 100, 0),
                    'description' => 'Reliable ground delivery across India.',
                    'is_active' => true,
                ],
                [
                    'id' => 'express',
                    'name' => 'Express Courier',
                    'code' => 'EXPRESS',
                    'carrier' => $carrier,
                    'shipping_carrier_default' => $carrier,
                    'delivery_days' => max(1, min(2, $deliveryDays)),
                    'scheduler_enabled' => $schedulerEnabled,
                    'scheduler_unit' => $schedulerUnit,
                    'rate_minor' => $expressRate,
                    'rate' => round($expressRate / 100, 2),
                    'formatted_rate' => '₹'.number_format($expressRate / 100, 0),
                    'currency' => 'INR',
                    'estimated_delivery' => '1–2 business days',
                    'free_threshold_minor' => null,
                    'free_threshold' => null,
                    'formatted_free_threshold' => null,
                    'description' => 'Priority air delivery for time-sensitive orders.',
                    'is_active' => true,
                ],
            ];
        });

        return $this->success($data, 'Available shipping methods.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower($data['email']);
        $subscriber = NewsletterSubscriber::query()->where('email', $email)->first();

        if ($subscriber && ! $subscriber->unsubscribed_at) {
            return response()->json(['success' => true, 'message' => 'This email is already subscribed.'], 200);
        }

        NewsletterSubscriber::query()->updateOrCreate(['email' => $email], ['subscribed_at' => now(), 'unsubscribed_at' => null]);

        return response()->json(['success' => true, 'message' => 'You are subscribed to our newsletter.'], 201);
    }

    public function faqs(): JsonResponse
    {
        $data = Cache::remember('site_faqs_payload', 3600, fn (): array => $this->groupedFaqsPayload());

        return $this->success($data);
    }

    public function faqPage(): JsonResponse
    {
        $data = Cache::remember('site_faq_page_payload', 3600, function (): array {
            $sections = $this->sections('faq')->values()->all();

            return [
                'sections' => $sections,
                'faq_categories' => $this->groupedFaqsPayload(),
            ];
        });

        return $this->success($data);
    }

    /** @return list<array<string, mixed>> */
    private function groupedFaqsPayload(): array
    {
        $displaySection = ContentSection::query()
            ->where('page_key', 'faq')
            ->where('section_key', 'faq_display')
            ->first();

        $maxCategories = max(1, (int) ($displaySection?->settings['max_categories'] ?? 4));
        $maxQuestions = max(1, (int) ($displaySection?->settings['max_questions_per_category'] ?? 4));
        $categories = FaqCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'status', 'sort_order'])
            ->keyBy('name');

        $storedFaqs = Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $storedFaqs
            ->groupBy('category')
            ->filter(function ($items, string $category) use ($categories): bool {
                $cat = $categories->get($category);

                return $cat === null || in_array(strtolower((string) $cat->status), ['published', 'active'], true);
            })
            ->sortBy(fn ($items, string $category): int => $categories->get($category)?->sort_order ?? PHP_INT_MAX)
            ->take($maxCategories)
            ->map(function ($items, string $category) use ($categories, $maxQuestions): array {
                $cat = $categories->get($category);
                $limited = $items->take($maxQuestions);

                return [
                    'category' => $category,
                    'category_detail' => $cat ? [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => $cat->slug,
                        'sort_order' => (int) $cat->sort_order,
                    ] : null,
                    'total_questions' => $items->count(),
                    'questions' => $limited->map(fn (Faq $faq): array => [
                        'id' => $faq->id,
                        'sort_order' => (int) $faq->sort_order,
                        'question' => $faq->question,
                        'answer' => $faq->answer,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public function policies(): JsonResponse
    {
        $data = Cache::remember('site_policies_payload', 3600, function () {
            $hasDbPolicies = CmsPage::query()->where('page_type', 'policy')->orWhereNull('page_key')->exists();

            $pages = CmsPage::query()->where('status', 'published')->where(fn ($query) => $query->whereNull('page_key')->orWhere('page_type', 'policy'))
                ->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', true))
                ->orderBy('title')->get(['id', 'title', 'slug']);

            if ($pages->isEmpty() && ! $hasDbPolicies) {
                return $this->sourcePolicies()->map(fn (array $policy): array => [
                    'title' => $policy['title'],
                    'slug' => $policy['slug'],
                ])->all();
            }

            return $pages->map(fn (CmsPage $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
            ])->values()->all();
        });

        return $this->success($data);
    }

    public function policy(string $policy_slug): JsonResponse
    {
        $data = Cache::remember("site_policy_{$policy_slug}_payload", 3600, function () use ($policy_slug): array {
            $hasDbPolicies = CmsPage::query()->where('page_type', 'policy')->orWhereNull('page_key')->exists();

            $page = CmsPage::query()->where('status', 'published')->where(fn ($query) => $query->whereNull('page_key')->orWhere('page_type', 'policy'))
                ->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', true))
                ->where('slug', $policy_slug)->first();

            if (! $page) {
                if ($hasDbPolicies) {
                    abort(404);
                }

                $policy = $this->sourcePolicies()->firstWhere('slug', $policy_slug);
                abort_if($policy === null, 404);

                $paragraphs = collect($policy['paragraphs'])->map(fn (string $paragraph): string => str_replace(
                    [
                        'At (Website Name), owned and operated by (Company Name),',
                        'At (Website Name), operated and managed by (Company Name),',
                        '(Website Name)',
                        '(Company Name)',
                        '(mention email)',
                    ],
                    [
                        'At Accessories, owned and operated by Creative Company,',
                        'At Accessories, operated and managed by Creative Company,',
                        'Accessories',
                        'Creative Company',
                        'career@accessories.com',
                    ],
                    $paragraph,
                ))->all();

                return [
                    'title' => $policy['title'],
                    'slug' => $policy['slug'],
                    'body' => implode("\n\n", $paragraphs),
                ];
            }

            $body = app(\App\Services\PlaceholderResolverService::class)->render(
                str_replace(
                    [
                        'At (Website Name), owned and operated by (Company Name),',
                        'At (Website Name), operated and managed by (Company Name),',
                        '(Website Name)',
                        '(Company Name)',
                        '(mention email)',
                    ],
                    [
                        'At Accessories, owned and operated by Creative Company,',
                        'At Accessories, operated and managed by Creative Company,',
                        'Accessories',
                        'Creative Company',
                        'career@accessories.com',
                    ],
                    (string) $page->body,
                ),
                [],
                false,
                false,
            );

            return [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'body' => $body,
            ];
        });

        return $this->success($data);
    }

    public function blogs(Request $request): JsonResponse
    {
        $data = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
            'category' => ['nullable', 'string'],
        ]);

        $hasDbBlogs = Blog::query()->exists();

        if (! $hasDbBlogs) {
            $sourceBlogs = collect($this->sourceContent()['blogs'] ?? [])->values();
            if ($sourceBlogs->isNotEmpty()) {
                $sourceBlogs = $sourceBlogs->when($data['category'] ?? null, fn (Collection $items, string $category) => $items->filter(
                    fn (array $blog): bool => Str::slug($blog['category'] ?? '') === $category,
                )->values());
                $perPage = (int) ($data['per_page'] ?? 6);
                $currentPage = (int) ($data['page'] ?? 1);
                $total = $sourceBlogs->count();
                $sourceCategories = collect($this->sourceContent()['blogs'] ?? [])->pluck('category')->unique()->map(fn (string $name): array => [
                    'id' => null,
                    'name' => $name,
                    'slug' => Str::slug($name),
                ])->values();

                return $this->success([
                    'current_page' => $currentPage,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => max(1, (int) ceil($total / $perPage)),
                    'data' => $sourceBlogs->forPage($currentPage, $perPage)->values()->map(fn (array $blog): array => $this->sourceBlogData($blog))->all(),
                    'categories' => $sourceCategories,
                ]);
            }
        }

        $blogs = Blog::query()->whereIn('status', ['published', 'active'])->where(function ($q): void {
            $q->whereNull('published_at')->orWhere('published_at', '<=', now());
        })
            ->with('category')->when($data['category'] ?? null, fn ($query, string $category) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $category)))
            ->orderBy('sort_order')->orderByDesc('published_at')->paginate((int) ($data['per_page'] ?? 6))->withQueryString();

        return $this->success([
            'current_page' => $blogs->currentPage(),
            'per_page' => $blogs->perPage(),
            'total' => $blogs->total(),
            'last_page' => $blogs->lastPage(),
            'data' => $blogs->getCollection()->map(fn (Blog $blog): array => $this->blogData($blog)),
            'categories' => BlogCategory::query()
                ->whereHas('blogs', fn ($query) => $query->whereIn('status', ['published', 'active'])->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now())))
                ->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function blogPage(): JsonResponse
    {
        $gridSection = ContentSection::query()
            ->where('page_key', 'journal')
            ->where('section_key', 'journal_grid')
            ->first();

        $maxBlogs = max(1, (int) ($gridSection?->settings['max_blogs'] ?? 3));
        $selectedIds = collect($gridSection?->settings['blog_ids'] ?? [])->filter()->map(fn ($id): int => (int) $id)->values();

        $baseQuery = Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->with('category');

        $featuredBlog = (clone $baseQuery)->where('is_featured', true)->first();

        $gridQuery = (clone $baseQuery)
            ->when($featuredBlog !== null, fn ($q) => $q->whereKeyNot($featuredBlog->id));

        if ($selectedIds->isNotEmpty()) {
            $filteredIds = $featuredBlog ? $selectedIds->reject(fn (int $id): bool => $id === $featuredBlog->id)->values() : $selectedIds;
            $byId = (clone $gridQuery)->whereIn('id', $filteredIds->all())->get()->keyBy('id');
            $ordered = $filteredIds->map(fn (int $id) => $byId->get($id))->filter()->values();
            if ($ordered->count() < $maxBlogs) {
                $remaining = (clone $gridQuery)
                    ->whereNotIn('id', $ordered->pluck('id')->all())
                    ->orderBy('sort_order')
                    ->orderByDesc('published_at')
                    ->limit($maxBlogs - $ordered->count())
                    ->get();
                $ordered = $ordered->concat($remaining)->values();
            }
            $featured = $ordered->take($maxBlogs)->map(fn (Blog $blog): array => $this->blogData($blog));
        } else {
            $featured = $gridQuery
                ->orderBy('sort_order')
                ->orderByDesc('published_at')
                ->limit($maxBlogs)
                ->get()
                ->map(fn (Blog $blog): array => $this->blogData($blog));
        }

        return $this->success([
            'sections' => $this->sections('journal'),
            'featured_blog' => $featuredBlog ? $this->blogData($featuredBlog) : null,
            'featured' => $featured,
        ]);
    }

    public function blog(string $blog_slug): JsonResponse
    {
        $hasDbBlogs = Blog::query()->exists();

        $blog = Blog::query()->whereIn('status', ['published', 'active'])->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->with('category')->where('slug', $blog_slug)->first();

        $socialSettings = Setting::query()
            ->whereIn('key', ['social_facebook', 'social_instagram', 'social_x', 'social_linkedin', 'social_youtube', 'social_pinterest'])
            ->where('is_pending', false)
            ->pluck('value', 'key');

        $socialLinks = array_filter([
            'facebook' => $socialSettings->get('social_facebook'),
            'instagram' => $socialSettings->get('social_instagram'),
            'x' => $socialSettings->get('social_x'),
            'linkedin' => $socialSettings->get('social_linkedin'),
            'youtube' => $socialSettings->get('social_youtube'),
            'pinterest' => $socialSettings->get('social_pinterest'),
        ]);

        $sections = $this->sections('journal_detail');

        if (! $blog) {
            if ($hasDbBlogs) {
                abort(404);
            }

            $sourceBlog = collect($this->sourceContent()['blogs'] ?? [])->firstWhere('slug', $blog_slug);
            abort_if($sourceBlog === null, 404);

            $relatedSource = collect($this->sourceContent()['blogs'] ?? [])
                ->reject(fn (array $item): bool => ($item['slug'] ?? '') === $blog_slug)
                ->take(3)
                ->map(fn (array $item): array => $this->sourceBlogData($item))
                ->values();

            return $this->success(array_merge($this->sourceBlogData($sourceBlog, includeBody: true), [
                'sections' => $sections->values()->all(),
                'social_links' => $socialLinks,
                'related_blogs' => $relatedSource,
            ]));
        }

        $relatedSection = ContentSection::query()
            ->where('page_key', 'journal_detail')
            ->where('section_key', 'related_blogs')
            ->first();

        $maxBlogs = max(1, (int) ($relatedSection?->settings['max_blogs'] ?? 3));
        $selectedIds = collect($relatedSection?->settings['blog_ids'] ?? [])
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $blog->id)
            ->values();

        $relatedQuery = Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->whereKeyNot($blog->id)
            ->with('category');

        if ($selectedIds->isNotEmpty()) {
            $byId = (clone $relatedQuery)->whereIn('id', $selectedIds->all())->get()->keyBy('id');
            $ordered = $selectedIds->map(fn (int $id) => $byId->get($id))->filter()->values();
            if ($ordered->count() < $maxBlogs) {
                $remaining = (clone $relatedQuery)
                    ->whereNotIn('id', $ordered->pluck('id')->all())
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit($maxBlogs - $ordered->count())
                    ->get();
                $ordered = $ordered->concat($remaining)->values();
            }
            $relatedBlogs = $ordered->take($maxBlogs)->map(fn (Blog $item): array => $this->blogData($item));
        } else {
            $relatedBlogs = $relatedQuery
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit($maxBlogs)
                ->get()
                ->map(fn (Blog $item): array => $this->blogData($item));
        }

        return $this->success(array_merge($this->blogData($blog, includeBody: true), [
            'sections' => $sections->values()->all(),
            'social_links' => $socialLinks,
            'related_blogs' => $relatedBlogs,
        ]));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function sections(string $page): Collection
    {
        try {
            if (! $this->isPagePublic($page)) {
                return collect();
            }

            $rawSections = Cache::remember("site_sections_v2_{$page}", 3600, function () use ($page): array {
                $dbSections = ContentSection::query()->where('page_key', $page)->where('section_key', '!=', 'figma_screen_copy')->get();
                $activeSections = $dbSections->where('is_active', true)
                    ->filter(fn ($s) => ($s->starts_at === null || $s->starts_at <= now()) && ($s->ends_at === null || $s->ends_at >= now()));
                $disabledKeys = $dbSections->where('is_active', false)->pluck('section_key')->all();

                if (in_array($page, ['home', 'about', 'journal', 'faq', 'contact', 'account_dashboard'], true)) {
                    $sourcePath = database_path('seeders/data/source_content.json');
                    $source = is_file($sourcePath)
                        ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
                        : [];
                    $sourceSections = $page === 'home'
                        ? ($source['home_sections'] ?? [])
                        : ($source['site_pages'][$page] ?? []);

                    if ($sourceSections !== []) {
                        $storedSections = $activeSections->keyBy('section_key');

                        return collect($sourceSections)
                            ->filter(fn (array $section): bool => ! in_array($section['key'] ?? null, $disabledKeys, true))
                            ->values()
                            ->map(function (array $section, int $index) use ($page, $source, $storedSections): array {
                                $stored = $storedSections->get($section['key'] ?? null);

                                if ($stored) {
                                    $data = $this->storedSectionData($stored);

                                    if (empty($data['button_label']) && ! empty($section['button_label'])) {
                                        $data['button_label'] = $section['button_label'];
                                    }
                                    if (empty($data['button_url']) && ! empty($section['button_url'])) {
                                        $data['button_url'] = $section['button_url'];
                                    }
                                    if (empty($data['subline']) && ! empty($section['subline'])) {
                                        $data['subline'] = $section['subline'];
                                    }
                                    if (empty($data['subline']) && ! empty($section['eyebrow'])) {
                                        $data['subline'] = $section['eyebrow'];
                                    }
                                    if (empty($data['body']) && ! empty($section['body'])) {
                                        $data['body'] = $section['body'];
                                    }
                                    if (empty($data['tagline']) && ! empty($section['tagline'])) {
                                        $data['tagline'] = $section['tagline'];
                                    }
                                    if (empty($data['image']) && ! empty($section['image_path'])) {
                                        $data['image'] = $this->mediaUrl($section['image_path']);
                                    }

                                    return $data;
                                }

                                return $this->homeSectionFromSource(array_merge(['sort_order' => $index], $section), (string) ($source['source'] ?? ''));
                            })
                            ->values()
                            ->all();
                    }
                }

                if ($activeSections->isNotEmpty()) {
                    return $activeSections
                        ->sortBy('sort_order')
                        ->map(fn (ContentSection $section): array => $this->storedSectionData($section))
                        ->values()
                        ->all();
                }

                if ($disabledKeys === []) {
                    if ($page === 'footer') {
                        $sourcePath = database_path('seeders/data/source_content.json');
                        $source = is_file($sourcePath)
                            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
                            : [];

                        return [[
                            'key' => 'description',
                            'name' => 'Brand introduction',
                            'sort_order' => 0,
                            'title' => 'Brand introduction',
                            'heading' => 'Accessories',
                            'tagline' => null,
                            'subline' => null,
                            'body' => $source['footer']['copy'] ?? 'Discover your next favourite, explore our collections, and stay connected to a world of individual style.',
                            'button_label' => null,
                            'button_url' => '/shop',
                            'image' => null,
                            'image_alt' => 'Accessories',
                        ]];
                    }

                    try {
                        $builder = app(SiteContentBuilderService::class);
                        $starterSections = $builder->starterSections($page);
                        if ($starterSections !== []) {
                            return collect($starterSections)->map(function (array $starter) use ($page): array {
                                $title = $starter['title'] ?? 'Screen content';
                                $imagePath = $starter['image_path'] ?? null;
                                $data = [
                                    'key' => $starter['section_key'] ?? $starter['key'] ?? 'screen_content',
                                    'name' => $title,
                                    'sort_order' => (int) ($starter['sort_order'] ?? 0),
                                    'title' => $title,
                                    'heading' => $starter['heading'] ?? null,
                                    'tagline' => $starter['tagline'] ?? null,
                                    'button_label' => $starter['button_label'] ?? null,
                                    'button_url' => $starter['button_url'] ?? null,
                                    'image' => $imagePath ? $this->mediaUrl($imagePath) : null,
                                    'image_alt' => $starter['image_alt_text'] ?? ($starter['heading'] ?? $title),
                                ];

                                if (! empty($starter['subline'])) {
                                    $data['subline'] = $starter['subline'];
                                }

                                if (! empty($starter['body'])) {
                                    $data['body'] = $starter['body'];
                                }

                                if (! empty($starter['settings']) && ! str_starts_with($page, 'auth_') && ! str_ends_with($page, '_empty') && $page !== 'not_found') {
                                    $data['settings'] = $starter['settings'];
                                }

                                if (! empty($starter['form_fields']) && in_array($page, ['branding', 'contact'], true)) {
                                    $data['form_fields'] = $starter['form_fields'];
                                }

                                return $data;
                            })->values()->all();
                        }
                    } catch (\Throwable) {
                        // ignore and return empty
                    }
                }

                return [];
            });

            return collect(is_array($rawSections) ? $rawSections : []);
        } catch (\Throwable) {
            $sourcePath = database_path('seeders/data/source_content.json');
            $source = is_file($sourcePath)
                ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
                : [];

            if ($page === 'footer') {
                return collect([[
                    'key' => 'description',
                    'sort_order' => 0,
                    'title' => 'Brand introduction',
                    'heading' => 'Accessories',
                    'tagline' => null,
                    'subline' => null,
                    'body' => $source['footer']['copy'] ?? 'Discover your next favourite, explore our collections, and stay connected to a world of individual style.',
                    'button_label' => null,
                    'button_url' => '/shop',
                    'image' => null,
                    'image_alt' => 'Accessories',
                    'video' => null,
                    'tags' => [],
                    'settings' => [],
                    'form_fields' => [],
                ]]);
            }

            return collect();
        }
    }

    private function storedSectionData(ContentSection $section): array
    {
        $imagePath = $section->image_path ?? ($section->page_key === 'home' && in_array($section->section_key, ['hero', 'hero_1'], true)
            ? 'content/images/home-hero.jpg'
            : null);
        $imagePath = $imagePath && Storage::disk('public')->exists($imagePath) ? $imagePath : null;

        $settings = $this->publicSectionSettings($section->settings ?? [], $section->section_key);
        unset($settings['source_document']);
        if (str_ends_with((string) $section->page_key, '_empty') || $section->page_key === 'not_found') {
            $settings = [];
        }

        if ($section->page_key === 'faq' && in_array($section->section_key, ['faq_categories', 'frequently_asked_questions'], true)) {
            $dbFaqs = Faq::query()->where('is_published', true)->orderBy('sort_order')->get()->groupBy('category');
            if (! empty($settings['cards']) && is_array($settings['cards'])) {
                foreach ($settings['cards'] as &$card) {
                    $catName = $card['title'] ?? $card['label'] ?? null;
                    if ($catName && isset($dbFaqs[$catName])) {
                        $card['questions'] = $dbFaqs[$catName]->map(fn (Faq $f): array => [
                            'id' => $f->id,
                            'question' => $f->question,
                            'answer' => $f->answer,
                        ])->values()->all();
                    }
                }
                unset($card);
            }
        }

        $data = [
            'key' => $section->section_key,
            'section_name' => $section->title ?: Str::headline((string) $section->section_key),
            'heading' => $section->heading,
            'tagline' => $section->tagline,
            'subline' => $section->subline,
            'body' => $section->body,
            'button_label' => $section->button_label,
            'button_url' => $section->button_url ? str_replace('collection=', 'category=', (string) $section->button_url) : null,
            'image' => $imagePath ? $this->mediaUrl($imagePath) : null,
            'image_alt' => $imagePath ? ($section->image_alt_text ?: ($section->heading ?: $section->title)) : null,
        ];

        $video = $section->video_url ?: ($section->video_path ? $this->mediaUrl($section->video_path) : null);
        if ($video) {
            $data['video'] = $video;
        }

        if (! empty($section->tags)) {
            $data['tags'] = $section->tags;
        }

        if ($section->page_key === 'contact' && $section->section_key === 'contact_form') {
            $fields = $this->normalizeContactFormFields($settings);
            $settings['fields'] = $fields;
            $data['field_names'] = array_map(fn (array $f): string => $f['label'], $fields);
        }

        if ($section->page_key === 'contact' && in_array($section->section_key, ['contact_info', 'contact_details'], true)) {
            $contactCfg = $this->contactSettings();
            $data['store_settings_contact'] = [
                'contact_email' => $contactCfg['contact_email'],
                'contact_phone' => $contactCfg['contact_phone'],
                'support_availability' => $contactCfg['support_availability'],
                'support_hours' => $contactCfg['support_hours'],
                'company_address' => $contactCfg['company_address'],
            ];
        }

        if (! empty($settings)) {
            $data['settings'] = $settings;
        }

        if (! empty($section->form_fields) && in_array($section->page_key, ['branding', 'contact'], true)) {
            $data['form_fields'] = $section->form_fields;
        }

        $elements = app(SiteContentElementCatalog::class)->publicElements($section->elements ?? [], (string) $section->page_key);

        if ($elements !== []) {
            $data['elements'] = $elements;
        }

        return array_filter($data, fn (mixed $value): bool => $value !== null);
    }

    /** @param array<string, mixed> $section
     * @return array<string, mixed>
     */
    private function homeSectionFromSource(array $section, string $sourceDocument): array
    {
        $imagePath = $section['image_path'] ?? null;
        $imagePath = $imagePath && Storage::disk('public')->exists($imagePath) ? $imagePath : null;

        $title = $section['title'] ?? Str::headline($section['key']);
        $settings = $this->publicSectionSettings($section['settings'] ?? [], $section['key'] ?? null);
        unset($settings['source_document']);

        $data = [
            'key' => $section['key'],
            'section_name' => $title,
            'heading' => $section['heading'] ?? null,
            'tagline' => $section['tagline'] ?? null,
            'subline' => $section['subline'] ?? ($section['eyebrow'] ?? null),
            'body' => $section['body'] ?? null,
            'button_label' => $section['button_label'] ?? null,
            'button_url' => ! empty($section['button_url']) ? str_replace('collection=', 'category=', (string) $section['button_url']) : null,
            'image' => $imagePath ? $this->mediaUrl($imagePath) : null,
            'image_alt' => $imagePath ? ($section['image_alt_text'] ?? ($section['heading'] ?? $title)) : null,
        ];

        if (! empty($section['tags'])) {
            $data['tags'] = $section['tags'];
        }

        if ($section->page_key === 'contact' && $section->section_key === 'contact_form') {
            $fields = $this->normalizeContactFormFields($settings);
            $settings['fields'] = $fields;
            $data['field_names'] = array_map(fn (array $f): string => $f['label'], $fields);
        }

        if ($section->page_key === 'contact' && in_array($section->section_key, ['contact_info', 'contact_details'], true)) {
            $contactCfg = $this->contactSettings();
            $data['store_settings_contact'] = [
                'contact_email' => $contactCfg['contact_email'],
                'contact_phone' => $contactCfg['contact_phone'],
                'support_availability' => $contactCfg['support_availability'],
                'support_hours' => $contactCfg['support_hours'],
                'company_address' => $contactCfg['company_address'],
            ];
        }

        if (! empty($settings)) {
            $data['settings'] = $settings;
        }

        if (! empty($section['form_fields'])) {
            $data['form_fields'] = $section['form_fields'];
        }

        return $data;
    }

    /** @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private function publicSectionSettings(array $settings, ?string $sectionKey = null): array
    {
        $isProductCarousel = in_array($sectionKey ?? '', ['featured_products_1', 'featured_products_2'], true)
            || ($settings['section_type'] ?? '') === 'product_carousel';

        if (is_array($settings['gallery_images'] ?? null)) {
            $settings['gallery_images'] = collect($settings['gallery_images'])->map(function (array $image): array {
                $imagePath = $image['image_path'] ?? null;
                $image['image'] = $imagePath
                    ? (Storage::disk('public')->exists($imagePath) ? $this->mediaUrl($imagePath) : (Str::startsWith($imagePath, ['http://', 'https://', '/']) ? $imagePath : '/'.ltrim($imagePath, '/')))
                    : null;
                unset($image['image_path']);

                return $image;
            })->all();
        }

        $realProducts = null;
        if ($sectionKey === 'featured_collections') {
            $cards = is_array($settings['cards'] ?? null) ? array_values($settings['cards']) : [];

            $settings['cards'] = collect($cards)->take(4)->map(function (array $card): array {
                $cat = null;
                if (! empty($card['category_id'])) {
                    $cat = Category::query()->where('is_active', true)->find((int) $card['category_id']);
                }
                if (! $cat && ! empty($card['url']) && Str::contains((string) $card['url'], 'category=')) {
                    $slug = trim(Str::after((string) $card['url'], 'category='));
                    $slug = trim(Str::before($slug, '&'));
                    $cat = Category::query()->where('is_active', true)->where('slug', $slug)->first();
                }
                if (! $cat && ! empty($card['title'])) {
                    $cat = Category::query()->where('is_active', true)->where('name', $card['title'])->first();
                }

                $imagePath = $card['image_path'] ?? null;
                $cardImage = $imagePath
                    ? (Storage::disk('public')->exists($imagePath) ? $this->mediaUrl($imagePath) : (Str::startsWith($imagePath, ['http://', 'https://', '/']) ? $imagePath : '/'.ltrim($imagePath, '/')))
                    : null;

                if (! $cat) {
                    return [
                        'url' => ! empty($card['url']) ? str_replace('collection=', 'category=', (string) $card['url']) : '/shop',
                        'title' => $card['title'] ?? $card['label'] ?? '',
                        'subtitle' => $card['subtitle'] ?? $card['description'] ?? null,
                        'button_label' => $card['button_label'] ?? 'Explore',
                        'image_alt_text' => $card['image_alt_text'] ?? ($card['title'] ?? ''),
                        'image' => $cardImage,
                    ];
                }

                $productWithDesc = Product::query()
                    ->where('status', 'active')
                    ->whereNotNull('short_description')
                    ->where('short_description', '!=', '')
                    ->where(fn ($q) => $q->where('category_id', $cat->id)
                        ->orWhereHas('category', fn ($cq) => $cq->where('parent_id', $cat->id)))
                    ->orderBy('id')
                    ->first();

                $sampleProduct = Product::query()
                    ->with(['primaryImage', 'images'])
                    ->where('status', 'active')
                    ->where(fn ($q) => $q->where('category_id', $cat->id)
                        ->orWhereHas('category', fn ($cq) => $cq->where('parent_id', $cat->id)))
                    ->orderByDesc('is_featured')
                    ->orderBy('id')
                    ->first();

                $catImg = $cat->image_path ? $this->mediaUrl($cat->image_path) : null;
                $prodImg = $sampleProduct?->primaryImage?->path
                    ? $this->mediaUrl($sampleProduct->primaryImage->path)
                    : ($sampleProduct?->images->first()?->path ? $this->mediaUrl($sampleProduct->images->first()->path) : null);

                $subtitle = filled($cat->description)
                    ? (string) $cat->description
                    : ($productWithDesc?->short_description ?: ($card['subtitle'] ?? $card['description'] ?? 'Explore our curated '.$cat->name.' collection.'));

                return [
                    'url' => '/shop?category='.$cat->slug,
                    'title' => $cat->name,
                    'subtitle' => $subtitle,
                    'button_label' => $card['button_label'] ?? 'Explore',
                    'image_alt_text' => $cat->image_alt_text ?: $cat->name,
                    'image' => $catImg ?: ($prodImg ?: $cardImage),
                ];
            })->values()->all();

            return $settings;
        }

        if ($isProductCarousel) {
            $prodQuery = Product::query()
                ->with(['primaryImage', 'images'])
                ->where('status', 'active')
                ->where('is_featured', true);

            if ($sectionKey === 'featured_products_2') {
                $carousel1Ids = Product::query()
                    ->where('status', 'active')
                    ->where('is_featured', true)
                    ->orderBy('id')
                    ->take(8)
                    ->pluck('id')
                    ->all();

                $realProducts = $prodQuery->whereNotIn('id', $carousel1Ids)
                    ->orderBy('id')
                    ->take(8)
                    ->get();
            } else {
                $realProducts = $prodQuery->orderBy('id')
                    ->take(8)
                    ->get();
            }
        }

        if ($isProductCarousel) {
            $settings['cards'] = ($realProducts ?? collect())->map(function (Product $p): array {
                $rawPrice = (float) (($p->sale_price_minor ?? $p->price_minor) / 100);
                $price = floor($rawPrice) == $rawPrice ? (int) $rawPrice : $rawPrice;
                $prodImg = $p->primaryImage?->path
                    ? $this->mediaUrl($p->primaryImage->path)
                    : ($p->images->first()?->path ? $this->mediaUrl($p->images->first()->path) : null);

                return [
                    'id' => $p->id,
                    'title' => $p->name,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'url' => '/product/'.$p->slug,
                    'price' => $price,
                    'formatted_price' => '₹'.number_format($rawPrice, 2),
                    'image' => $prodImg,
                    'button_label' => 'Add to bag',
                ];
            })->values()->all();

            // Unify in cards only - remove duplicate products and legacy product_ids
            unset($settings['product_ids'], $settings['products']);
        } elseif (is_array($settings['cards'] ?? null)) {
            $settings['cards'] = collect($settings['cards'])->values()->map(function (array $card): array {
                $imagePath = $card['image_path'] ?? null;
                $card['image'] = $imagePath
                    ? (Storage::disk('public')->exists($imagePath) ? $this->mediaUrl($imagePath) : (Str::startsWith($imagePath, ['http://', 'https://', '/']) ? $imagePath : '/'.ltrim($imagePath, '/')))
                    : null;
                unset($card['image_path']);

                $title = $card['title'] ?? $card['label'] ?? '';
                $subtitle = $card['subtitle'] ?? $card['tagline'] ?? $card['description'] ?? null;

                $card['title'] = $title;
                $card['subtitle'] = filled($subtitle) ? (string) $subtitle : null;

                if (! empty($card['url'])) {
                    $card['url'] = str_replace('collection=', 'category=', (string) $card['url']);
                }

                unset($card['icon'], $card['label'], $card['tagline'], $card['description']);

                return $card;
            })->all();
        }

        foreach (['company_icon', 'address_icon', 'email_icon', 'phone_icon'] as $iconKey) {
            if (! empty($settings[$iconKey]) && is_string($settings[$iconKey])) {
                $settings[$iconKey] = $this->mediaUrl($settings[$iconKey]);
            }
        }

        return $settings;
    }

    private function isPagePublic(string $pageKey): bool
    {
        try {
            $status = Cache::remember('cms:page:status:'.$pageKey, now()->addMinute(), fn (): string => match (true) {
                ! CmsPage::query()->where('page_key', $pageKey)->exists() => 'legacy',
                CmsPage::query()->where('page_key', $pageKey)->whereIn('status', ['published', 'active'])->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', true))->exists() => 'published',
                default => 'hidden',
            });

            return $status !== 'hidden';
        } catch (\Throwable) {
            return true;
        }
    }

    /** @return array<string, string> */
    private function contactTopicOptions(): array
    {
        $section = ContentSection::query()
            ->where('page_key', 'contact')
            ->where('section_key', 'contact_form')
            ->where('is_active', true)
            ->first();

        foreach ($section?->form_fields ?? [] as $field) {
            if (($field['key'] ?? null) === 'subject' && ($field['type'] ?? null) === 'select') {
                return is_array($field['options'] ?? null) ? $field['options'] : [];
            }
        }

        foreach ($section?->settings['fields'] ?? [] as $field) {
            if (($field['key'] ?? null) === 'inquiry' && is_string($field['placeholder'] ?? null) && trim($field['placeholder']) !== '') {
                $opts = array_values(array_filter(array_map('trim', explode(',', $field['placeholder']))));

                return array_combine($opts, $opts);
            }
        }

        if (is_string($section?->settings['inquiry_options'] ?? null) && trim($section->settings['inquiry_options']) !== '') {
            $opts = array_values(array_filter(array_map('trim', explode(',', $section->settings['inquiry_options']))));

            return array_combine($opts, $opts);
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<array<string, mixed>>
     */
    private function normalizeContactFormFields(array $settings): array
    {
        $defaults = [
            'name' => ['type' => 'text', 'label' => 'Full Name', 'placeholder' => 'Your full name', 'required' => true],
            'email' => ['type' => 'email', 'label' => 'Email Address', 'placeholder' => 'you@example.com', 'required' => true],
            'inquiry' => ['type' => 'select', 'label' => 'How Can We Help?', 'placeholder' => 'Order inquiry, Styling advice, Returns, Other', 'required' => true],
            'phone' => ['type' => 'tel', 'label' => 'Phone Number', 'placeholder' => 'e.g. AC10482', 'required' => false],
            'message' => ['type' => 'textarea', 'label' => 'Your Message', 'placeholder' => 'Tell us how we can help...', 'required' => true],
        ];

        $existing = $settings['fields'] ?? null;
        if (is_array($existing) && $existing !== []) {
            $out = [];
            foreach (array_values($existing) as $idx => $field) {
                if (! is_array($field)) {
                    continue;
                }
                $key = (string) ($field['key'] ?? 'field_'.$idx);
                $def = $defaults[$key] ?? ['type' => 'text', 'label' => 'Field '.($idx + 1), 'placeholder' => '', 'required' => false];
                $out[] = [
                    'field_number' => $idx + 1,
                    'field_name' => 'Field '.($idx + 1),
                    'key' => $key,
                    'type' => (string) ($field['type'] ?? $def['type']),
                    'label' => trim((string) ($field['label'] ?? $def['label'])) !== '' ? (string) $field['label'] : $def['label'],
                    'placeholder' => (string) ($field['placeholder'] ?? $def['placeholder']),
                    'required' => (bool) ($field['required'] ?? $def['required']),
                ];
            }
            if ($out !== []) {
                return $out;
            }
        }

        $fallback = [
            ['key' => 'name', 'type' => 'text', 'label' => 'Full Name', 'placeholder' => (string) ($settings['name_placeholder'] ?? $defaults['name']['placeholder']), 'required' => (bool) ($settings['name_required'] ?? true)],
            ['key' => 'email', 'type' => 'email', 'label' => 'Email Address', 'placeholder' => (string) ($settings['email_placeholder'] ?? $defaults['email']['placeholder']), 'required' => (bool) ($settings['email_required'] ?? true)],
            ['key' => 'inquiry', 'type' => 'select', 'label' => 'How Can We Help?', 'placeholder' => (string) ($settings['inquiry_options'] ?? $defaults['inquiry']['placeholder']), 'required' => (bool) ($settings['inquiry_required'] ?? true)],
            ['key' => 'phone', 'type' => 'tel', 'label' => 'Phone Number', 'placeholder' => (string) ($settings['phone_placeholder'] ?? $defaults['phone']['placeholder']), 'required' => (bool) ($settings['phone_required'] ?? false)],
            ['key' => 'message', 'type' => 'textarea', 'label' => 'Your Message', 'placeholder' => (string) ($settings['message_placeholder'] ?? $defaults['message']['placeholder']), 'required' => (bool) ($settings['message_required'] ?? true)],
        ];

        return array_map(fn (array $f, int $idx): array => array_merge([
            'field_number' => $idx + 1,
            'field_name' => 'Field '.($idx + 1),
        ], $f), $fallback, array_keys($fallback));
    }

    private function mediaUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://', '/']) ? $path : '/storage/'.ltrim($path, '/');
    }

    /** @return Collection<int, array<string, mixed>> */
    private function navigationItems(string $location): Collection
    {
        return NavigationItem::query()->where('location', $location)->where('is_active', true)->where('is_visible', true)->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->where('location', $location)->where('is_active', true)->where('is_visible', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')->orderBy('id')->get()->map(fn (NavigationItem $item): array => [
                'id' => $item->id,
                'sort_order' => (int) $item->sort_order,
                'label' => $item->label,
                'url' => $item->url,
                'children' => $item->children->map(fn (NavigationItem $child): array => [
                    'id' => $child->id,
                    'sort_order' => (int) $child->sort_order,
                    'label' => $child->label,
                    'url' => $child->url,
                ])->values(),
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function footerNavigationItems(): Collection
    {
        try {
            $items = $this->navigationItems('footer');
            if ($items->isNotEmpty()) {
                return $items;
            }
        } catch (\Throwable) {
            // database offline or table empty
        }

        $sourcePath = database_path('seeders/data/source_content.json');
        $source = is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];

        return collect($source['footer']['quick_links'] ?? [])->values()->map(fn (array $link, int $index): array => [
            'id' => null,
            'sort_order' => $index,
            'label' => $link['label'],
            'url' => $link['url'],
            'children' => [],
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function footerPolicies(): Collection
    {
        try {
            $cmsPolicies = CmsPage::query()
                ->where('page_type', 'policy')
                ->where('status', 'published')
                ->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', true))
                ->orderBy('id')
                ->get();

            if ($cmsPolicies->isNotEmpty()) {
                return $cmsPolicies->map(fn (CmsPage $page): array => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                ]);
            }
        } catch (\Throwable) {
            // database offline or table empty
        }

        return $this->sourcePolicies()->map(fn (array $policy): array => [
            'title' => $policy['title'],
            'slug' => $policy['slug'],
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function sourcePolicies(): Collection
    {
        $sourcePath = database_path('seeders/data/source_content.json');
        $source = is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];

        return collect($source['policies'] ?? [])->values();
    }

    /** @return array<string, mixed> */
    private function sourceContent(): array
    {
        $sourcePath = database_path('seeders/data/source_content.json');

        return is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];
    }

    /** @return array<string, string> */
    private function contactSettings(): array
    {
        try {
            $settings = Setting::query()->whereIn('key', [
                'site_name', 'company_name', 'company_address', 'business_address', 'contact_phone', 'business_phone',
                'contact_email', 'support_email', 'support_availability', 'support_hours', 'support_message', 'customer_support_message',
            ])->where('is_pending', false)->whereNotNull('value')->pluck('value', 'key')->all();
        } catch (\Throwable) {
            $settings = [];
        }

        $companyName = $this->resolveSettingValue($settings, ['company_name'], 'Creative Company');
        $shopName = $this->resolveSettingValue($settings, ['site_name'], config('app.name', 'Accessories'));
        $contactPhone = $this->resolveSettingValue($settings, ['contact_phone', 'business_phone'], '+91 80 4567 8900');
        $contactEmail = $this->resolveSettingValue($settings, ['contact_email', 'support_email'], 'career@accessories.com');
        $companyAddress = $this->resolveSettingValue($settings, ['company_address', 'business_address'], '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India');
        $supportAvailability = $this->resolveSettingValue($settings, ['support_availability'], 'Monday–Saturday');
        $supportHours = $this->resolveSettingValue($settings, ['support_hours'], '10 AM–6 PM IST');
        $supportMessage = $this->resolveSettingValue($settings, ['support_message', 'customer_support_message'], 'Our care team is available Monday–Saturday, 10 AM–6 PM IST. We usually reply within one working day.');

        try {
            $contactSection = ContentSection::query()->where('page_key', 'contact')->where('section_key', 'contact_details')->first();
            $sectionCards = is_array($contactSection?->settings['cards'] ?? null) ? $contactSection->settings['cards'] : [];
        } catch (\Throwable) {
            $sectionCards = [];
        }

        $cards = [
            [
                'type' => 'meet_us',
                'image' => ! empty($sectionCards[0]['image_path']) ? $this->mediaUrl($sectionCards[0]['image_path']) : null,
                'label' => $sectionCards[0]['title'] ?? $sectionCards[0]['label'] ?? 'MEET US',
                'title' => $companyName,
                'value' => $sectionCards[0]['subtitle'] ?? $sectionCards[0]['value'] ?? $companyAddress,
            ],
            [
                'type' => 'give_us_a_call',
                'image' => ! empty($sectionCards[1]['image_path']) ? $this->mediaUrl($sectionCards[1]['image_path']) : null,
                'label' => $sectionCards[1]['title'] ?? $sectionCards[1]['label'] ?? 'GIVE US A CALL',
                'title' => null,
                'value' => $sectionCards[1]['subtitle'] ?? $sectionCards[1]['value'] ?? $contactPhone,
            ],
            [
                'type' => 'write_to_us',
                'image' => ! empty($sectionCards[2]['image_path']) ? $this->mediaUrl($sectionCards[2]['image_path']) : null,
                'label' => $sectionCards[2]['title'] ?? $sectionCards[2]['label'] ?? 'WRITE TO US',
                'title' => null,
                'value' => $sectionCards[2]['subtitle'] ?? $sectionCards[2]['value'] ?? $contactEmail,
            ],
        ];

        return [
            'company_name' => $companyName,
            'shop_name' => $shopName,
            'store_name' => $shopName,
            'contact_phone' => $contactPhone,
            'contact_email' => $contactEmail,
            'company_address' => $companyAddress,
            'support_availability' => $supportAvailability,
            'support_hours' => $supportHours,
            'customer_support_message' => $supportMessage,
            'support_message' => $supportMessage,
            'contact_cards' => $cards,
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<string>  $keys
     */
    private function resolveSettingValue(array $settings, array $keys, string $default): string
    {
        foreach ($keys as $key) {
            if (isset($settings[$key])) {
                $val = trim((string) $settings[$key]);
                if ($val !== '' && ! (str_starts_with($val, '(') && str_ends_with($val, ')'))) {
                    return $val;
                }
            }
        }

        return $default;
    }

    private function activeSetting(string $key): ?string
    {
        $value = Setting::query()->where('key', $key)->where('is_pending', false)->value('value');

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /** @return array<string, mixed> */
    private function blogData(Blog $blog, bool $includeBody = false): array
    {
        $tags = filled($blog->tags)
            ? collect(explode(',', (string) $blog->tags))->map(fn (string $tag): string => trim($tag))->filter()->values()->all()
            : [];

        $resolver = app(\App\Services\PlaceholderResolverService::class);

        return array_filter([
            'id' => $blog->id,
            'title' => $resolver->render($blog->title, [], false, false),
            'slug' => $blog->slug,
            'excerpt' => $resolver->render($blog->excerpt, [], false, false),
            'body' => $includeBody ? $resolver->render($blog->body, [], false, false) : null,
            'editorial_highlight' => $blog->editorial_highlight !== null ? $resolver->render($blog->editorial_highlight, [], false, false) : null,
            'is_featured' => (bool) $blog->is_featured,
            'category' => $blog->category?->name,
            'category_slug' => $blog->category?->slug,
            'category_detail' => $blog->category ? ['id' => $blog->category->id, 'name' => $blog->category->name, 'slug' => $blog->category->slug] : null,
            'tags' => $tags,
            'image' => $blog->cover_image_path ? $this->mediaUrl($blog->cover_image_path) : null,
            'detail_image' => $blog->detail_image_path ? $this->mediaUrl($blog->detail_image_path) : null,
            'image_alt' => $blog->cover_image_alt_text ?: $blog->title,
            'author' => $blog->author_name,
            'reading_time_minutes' => $blog->reading_time_minutes ?? max(1, (int) ceil(str_word_count(strip_tags($blog->body ?? '')) / 200)),
            'published_at' => $blog->published_at?->toIso8601String(),
        ], fn (mixed $value): bool => $value !== null);
    }

    /** @param array<string, mixed> $blog
     * @return array<string, mixed>
     */
    private function sourceBlogData(array $blog, bool $includeBody = false): array
    {
        $imagePath = $blog['image_path'] ?? null;
        $image = $imagePath && Storage::disk('public')->exists($imagePath) ? $this->mediaUrl($imagePath) : null;
        $category = (string) ($blog['category'] ?? '');
        $body = implode("\n\n", $blog['paragraphs'] ?? []);

        return array_filter([
            'id' => null,
            'title' => $blog['title'] ?? '',
            'slug' => $blog['slug'] ?? '',
            'excerpt' => $blog['excerpt'] ?? '',
            'body' => $includeBody ? $body : null,
            'category' => $category,
            'category_slug' => Str::slug($category),
            'category_detail' => ['id' => null, 'name' => $category, 'slug' => Str::slug($category)],
            'image' => $image,
            'image_alt' => $blog['image_alt_text'] ?? $blog['title'] ?? '',
            'reading_time_minutes' => $blog['reading_time_minutes'] ?? null,
        ], fn (mixed $value): bool => $value !== null);
    }

    public function designSettings(): JsonResponse
    {
        $payload = Cache::remember('site_design_settings_payload', now()->addMinutes(60), function (): array {
            $settings = Setting::query()
                ->whereIn('key', [
                    'primary_color',
                    'secondary_color',
                    'font_family_base',
                    'font_family_heading',
                    'custom_css',
                    'frontend_custom_css',
                    'custom_js_enabled',
                    'custom_js',
                    'frontend_custom_js',
                ])
                ->where('is_pending', false)
                ->pluck('value', 'key');

            $primaryColor = filled($settings->get('primary_color')) ? (string) $settings->get('primary_color') : '#111111';
            $secondaryColor = filled($settings->get('secondary_color')) ? (string) $settings->get('secondary_color') : '#1F4D1A';
            $fontBase = filled($settings->get('font_family_base')) ? (string) $settings->get('font_family_base') : 'Inter';
            $fontHeading = filled($settings->get('font_family_heading')) ? (string) $settings->get('font_family_heading') : 'Montserrat';

            $customCss = (string) ($settings->get('custom_css') ?? $settings->get('frontend_custom_css') ?? '');

            $rawJsEnabled = $settings->get('custom_js_enabled');
            $customJsEnabled = $rawJsEnabled !== null
                ? filter_var($rawJsEnabled, FILTER_VALIDATE_BOOLEAN)
                : true;

            $customJsRaw = (string) ($settings->get('custom_js') ?? $settings->get('frontend_custom_js') ?? '');
            $customJs = $customJsEnabled ? $customJsRaw : '';

            return [
                'primary_color' => $primaryColor,
                'secondary_color' => $secondaryColor,
                'font_family_base' => $fontBase,
                'font_family_heading' => $fontHeading,
                'custom_css' => $customCss,
                'custom_js_enabled' => $customJsEnabled,
                'custom_js' => $customJs,
            ];
        });

        return response()->json(['data' => $payload], 200);
    }

    public function siteSettingsIndex(): JsonResponse
    {
        $settings = Setting::query()
            ->whereIn('key', ['site_name', 'company_name', 'primary_color', 'secondary_color', 'font_family_base', 'font_family_heading'])
            ->where('is_pending', false)
            ->pluck('value', 'key');

        return response()->json([
            'data' => [
                'site_name' => (string) ($settings->get('site_name') ?: config('app.name', 'Accessories')),
                'company_name' => (string) ($settings->get('company_name') ?: 'Creative Company'),
                'primary_color' => (string) ($settings->get('primary_color') ?: '#111111'),
                'secondary_color' => (string) ($settings->get('secondary_color') ?: '#1F4D1A'),
                'font_family_base' => (string) ($settings->get('font_family_base') ?: 'Inter'),
                'font_family_heading' => (string) ($settings->get('font_family_heading') ?: 'Montserrat'),
            ],
        ], 200);
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Content retrieved.',
            'data' => $this->stripNulls($data),
        ]);
    }

    private function stripNulls(mixed $value): mixed
    {
        if ($value instanceof \Illuminate\Contracts\Support\Arrayable) {
            $value = $value->toArray();
        }

        if (! is_array($value)) {
            if (is_string($value) && str_contains($value, '{{')) {
                return render_placeholders($value);
            }

            return $value;
        }

        $isList = array_is_list($value);
        $clean = [];
        foreach ($value as $k => $v) {
            if ($v === null) {
                continue;
            }
            $item = $this->stripNulls($v);
            if ($isList) {
                $clean[] = $item;
            } else {
                $clean[$k] = $item;
            }
        }

        return $clean;
    }
}
