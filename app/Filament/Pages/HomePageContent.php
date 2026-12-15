<?php

namespace App\Filament\Pages;

use App\Models\ContentSection;
use App\Models\Product;
use App\Models\Setting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class HomePageContent extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.home-page-content';

    protected static ?string $title = 'Home Page Content';

    protected static ?string $slug = 'home-page-content';

    protected static ?string $navigationLabel = 'Home Page Content';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    /** @var array<string, mixed> */
    public array $sections = [];

    /** @var array<string, mixed> */
    public array $uploads = [];

    /** @var array<int, string> */
    public array $availableProducts = [];

    public string $activeSection = 'hero';

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('content_sections.manage') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->loadSections();
        $this->loadProducts();
    }

    public function setActiveSection(string $sectionKey): void
    {
        $this->activeSection = $sectionKey;
    }

    public function loadSections(): void
    {
        $dbSections = ContentSection::query()
            ->where('page_key', 'home')
            ->get()
            ->keyBy('section_key');

        $sourcePath = database_path('seeders/data/source_content.json');
        $source = is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];
        $sourceHomeSections = collect($source['home_sections'] ?? [])->keyBy('key');

        $keys = [
            'hero',
            'featured_collections',
            'loved_for_a_reason',
            'two_promotional_cards',
            'featured_products_1',
            'gift_promotion_image_text',
            'promotional_category_banners',
            'gift_highlight_banner',
            'featured_products_2',
            'large_gift_promotion_banner',
            'newsletter_subscription',
            'footer',
        ];

        $sections = [];

        foreach ($keys as $key) {
            $record = $dbSections->get($key);
            $default = $sourceHomeSections->get($key, []);
            $settings = $record?->settings ?? ($default['settings'] ?? []);

            $sections[$key] = [
                'heading' => (string) ($record?->heading ?? ($default['heading'] ?? '')),
                'tagline' => (string) ($record?->tagline ?? ($default['tagline'] ?? '')),
                'subline' => (string) ($record?->subline ?? ($default['subline'] ?? '')),
                'body' => (string) ($record?->body ?? ($default['body'] ?? '')),
                'button_label' => (string) ($record?->button_label ?? ($default['button_label'] ?? '')),
                'button_url' => (string) ($record?->button_url ?? ($default['button_url'] ?? '')),
                'image_path' => (string) ($record?->image_path ?? ($default['image_path'] ?? '')),
                'image_alt_text' => (string) ($record?->image_alt_text ?? ($default['image_alt_text'] ?? '')),
                'cards' => array_map(function (array $c): array {
                    $sub = $c['subtitle'] ?? $c['description'] ?? $c['tagline'] ?? '';
                    $c['title'] = $c['title'] ?? $c['label'] ?? '';
                    $c['subtitle'] = (string) $sub;
                    unset($c['label'], $c['tagline'], $c['description']);

                    return $c;
                }, (array) ($settings['cards'] ?? ($default['settings']['cards'] ?? []))),
                'gallery_images' => $settings['gallery_images'] ?? ($default['settings']['gallery_images'] ?? []),
                'product_ids' => array_map('intval', (array) ($settings['product_ids'] ?? ($default['settings']['product_ids'] ?? []))),
                'contact_email' => (string) ($settings['contact_email'] ?? ($default['settings']['contact_email'] ?? 'career@accessories.com')),
                'contact_phone' => (string) ($settings['contact_phone'] ?? ($default['settings']['contact_phone'] ?? '+91 98765 43210')),
                'contact_address' => (string) ($settings['contact_address'] ?? ($default['settings']['contact_address'] ?? '123 Fashion Street, Design District, Mumbai, Maharashtra 400001')),
                'copyright' => (string) ($settings['copyright'] ?? ($default['settings']['copyright'] ?? '© '.date('Y').' Accessories. All rights reserved.')),
            ];
        }

        $this->sections = $sections;
    }

    public function loadProducts(): void
    {
        $this->availableProducts = Product::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, $id) => [(int) $id => $name])
            ->toArray();
    }

    public function toggleProduct(string $sectionKey, int $productId): void
    {
        if (! isset($this->sections[$sectionKey]['product_ids'])) {
            $this->sections[$sectionKey]['product_ids'] = [];
        }

        $current = array_map('intval', (array) $this->sections[$sectionKey]['product_ids']);

        if (in_array($productId, $current, true)) {
            $this->sections[$sectionKey]['product_ids'] = array_values(array_filter($current, fn (int $id): bool => $id !== $productId));
        } else {
            $current[] = $productId;
            $this->sections[$sectionKey]['product_ids'] = array_values($current);
        }
    }

    public function save(): void
    {
        $this->processUploads();

        $titles = [
            'hero' => 'Main Hero Banner',
            'featured_collections' => 'Featured Collections',
            'loved_for_a_reason' => 'Loved for a Reason',
            'two_promotional_cards' => 'Two Promotional Cards',
            'featured_products_1' => 'Featured Products Carousel 1',
            'gift_promotion_image_text' => 'Gift Promotion (Image & Text)',
            'promotional_category_banners' => 'Promotional Category Banners',
            'gift_highlight_banner' => 'Gift Highlight Banner',
            'featured_products_2' => 'Featured Products Carousel 2',
            'large_gift_promotion_banner' => 'Large Gift Promotion Banner',
            'newsletter_subscription' => 'Newsletter Subscription',
            'footer' => 'Footer',
        ];

        foreach ($this->sections as $key => $data) {
            $settings = [];

            if ($key === 'featured_collections' || $key === 'two_promotional_cards' || $key === 'promotional_category_banners') {
                $settings['cards'] = array_map(function (array $c): array {
                    $sub = $c['subtitle'] ?? $c['description'] ?? $c['tagline'] ?? null;
                    $c['title'] = $c['title'] ?? $c['label'] ?? '';
                    $c['subtitle'] = filled($sub) ? (string) $sub : null;
                    unset($c['label'], $c['tagline'], $c['description']);

                    return $c;
                }, (array) ($data['cards'] ?? []));
            }

            if ($key === 'loved_for_a_reason') {
                $settings['gallery_images'] = $data['gallery_images'] ?? [];
            }

            if ($key === 'featured_products_1' || $key === 'featured_products_2') {
                $settings['product_ids'] = array_values(array_map('intval', (array) ($data['product_ids'] ?? [])));
            }

            if ($key === 'footer') {
                $settings = [
                    'brand_statement' => $data['heading'] ?? 'Accessories',
                    'about_text' => $data['body'] ?? '',
                    'contact_email' => $data['contact_email'] ?? 'career@accessories.com',
                    'contact_phone' => $data['contact_phone'] ?? '+91 98765 43210',
                    'contact_address' => $data['contact_address'] ?? '123 Fashion Street, Design District, Mumbai, Maharashtra 400001',
                    'copyright' => $data['copyright'] ?? '© '.date('Y').' Accessories. All rights reserved.',
                ];

                Setting::updateOrCreate(['key' => 'copyright_text'], ['value' => $settings['copyright'], 'is_pending' => false]);
                Setting::updateOrCreate(['key' => 'contact_email'], ['value' => $settings['contact_email'], 'is_pending' => false]);
                Setting::updateOrCreate(['key' => 'contact_phone'], ['value' => $settings['contact_phone'], 'is_pending' => false]);
                Setting::updateOrCreate(['key' => 'company_address'], ['value' => $settings['contact_address'], 'is_pending' => false]);
                Setting::updateOrCreate(['key' => 'footer_about_text'], ['value' => $settings['about_text'], 'is_pending' => false]);
            }

            $sortOrder = array_search($key, array_keys($titles), true);

            ContentSection::updateOrCreate(
                ['page_key' => 'home', 'section_key' => $key],
                [
                    'title' => $titles[$key] ?? $key,
                    'heading' => $data['heading'] ?? null,
                    'tagline' => $data['tagline'] ?? null,
                    'subline' => $data['subline'] ?? null,
                    'body' => $data['body'] ?? null,
                    'button_label' => $data['button_label'] ?? null,
                    'button_url' => $data['button_url'] ?? null,
                    'image_path' => ! empty($data['image_path']) ? $data['image_path'] : null,
                    'image_alt_text' => $data['image_alt_text'] ?? null,
                    'settings' => $settings,
                    'sort_order' => $sortOrder !== false ? $sortOrder : 0,
                    'is_active' => true,
                ]
            );
        }

        $this->clearCaches();
        $this->uploads = [];

        Notification::make()
            ->title('Home Page content updated successfully')
            ->success()
            ->send();
    }

    private function processUploads(): void
    {
        // 1. Direct section image uploads
        foreach (['hero', 'loved_for_a_reason', 'gift_promotion_image_text', 'gift_highlight_banner', 'large_gift_promotion_banner', 'newsletter_subscription'] as $sectionKey) {
            if (isset($this->uploads[$sectionKey]) && $this->uploads[$sectionKey]) {
                $this->validate(["uploads.{$sectionKey}" => ['image', 'max:5120']]);
                $path = $this->uploads[$sectionKey]->storePublicly('content/images', 'public');
                $this->sections[$sectionKey]['image_path'] = $path;
            }
        }

        // 2. Collection cards uploads
        if (isset($this->uploads['featured_collections']) && is_array($this->uploads['featured_collections'])) {
            foreach ($this->uploads['featured_collections'] as $cardIndex => $file) {
                if ($file) {
                    $this->validate(["uploads.featured_collections.{$cardIndex}" => ['image', 'max:5120']]);
                    $path = $file->storePublicly('content/images', 'public');
                    $this->sections['featured_collections']['cards'][$cardIndex]['image_path'] = $path;
                }
            }
        }

        // 3. Two promotional cards uploads
        if (isset($this->uploads['two_promotional_cards']) && is_array($this->uploads['two_promotional_cards'])) {
            foreach ($this->uploads['two_promotional_cards'] as $cardIndex => $file) {
                if ($file) {
                    $this->validate(["uploads.two_promotional_cards.{$cardIndex}" => ['image', 'max:5120']]);
                    $path = $file->storePublicly('content/images', 'public');
                    $this->sections['two_promotional_cards']['cards'][$cardIndex]['image_path'] = $path;
                }
            }
        }

        // 4. Promotional category banners uploads
        if (isset($this->uploads['promotional_category_banners']) && is_array($this->uploads['promotional_category_banners'])) {
            foreach ($this->uploads['promotional_category_banners'] as $cardIndex => $file) {
                if ($file) {
                    $this->validate(["uploads.promotional_category_banners.{$cardIndex}" => ['image', 'max:5120']]);
                    $path = $file->storePublicly('content/images', 'public');
                    $this->sections['promotional_category_banners']['cards'][$cardIndex]['image_path'] = $path;
                }
            }
        }

        // 5. Loved for a reason gallery uploads
        if (isset($this->uploads['loved_gallery']) && is_array($this->uploads['loved_gallery'])) {
            foreach ($this->uploads['loved_gallery'] as $galleryIndex => $file) {
                if ($file) {
                    $this->validate(["uploads.loved_gallery.{$galleryIndex}" => ['image', 'max:5120']]);
                    $path = $file->storePublicly('content/images', 'public');
                    $this->sections['loved_for_a_reason']['gallery_images'][$galleryIndex]['image_path'] = $path;
                }
            }
        }
    }

    private function clearCaches(): void
    {
        Cache::forget('site_home_payload');
        Cache::forget('site_footer_payload');
        Cache::forget('site_sections_home');
        Cache::forget('site_sections_footer');
        Cache::forget('cms:page:sections:home');
        Cache::forget('cms:page:sections:footer');
    }

    public function getImageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : Storage::disk('public')->url($path);
    }
}
