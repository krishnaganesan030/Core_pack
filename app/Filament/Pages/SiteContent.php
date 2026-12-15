<?php

namespace App\Filament\Pages;

use App\Models\CmsPage;
use App\Models\ContentSection;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

class SiteContent extends Page
{
    protected string $view = 'filament.pages.site-content';

    protected static ?string $title = 'Site Content';

    protected static ?string $navigationLabel = 'Site Content';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 6;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedWindow;

    #[Url(history: true)]
    public string $searchTerm = '';

    #[Url(history: true)]
    public string $statusFilter = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('content_sections.manage') ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $pageRecords = CmsPage::query()->whereNotNull('page_key')->get()->keyBy('page_key');
        $sectionStats = ContentSection::query()
            ->selectRaw('page_key, COUNT(*) as section_count, MAX(updated_at) as last_updated')
            ->groupBy('page_key')
            ->get()
            ->keyBy('page_key');
        $storedSectionKeys = ContentSection::query()->get(['page_key', 'section_key'])
            ->groupBy('page_key')
            ->map(fn ($sections) => $sections->pluck('section_key')->sort()->values()->all());
        $sourcePath = database_path('seeders/data/source_content.json');
        $source = is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];
        $rows = [];

        $canonicalTitles = [
            'home' => 'Home Page',
            'about' => 'About Us',
            'contact' => 'Contact Us',
            'journal' => 'Journal',
            'faq' => 'FAQ',
            'search' => 'Search',
            'header' => 'Menu & Header Settings',
            'footer' => 'Footer',
            'auth_login' => 'Customer Login',
            'auth_register' => 'Create Account',
            'auth_reset_password' => 'Forgot Password',
            'auth_otp' => 'OTP Verification',
            'auth_new_password' => 'Set New Password',
            'auth_logout_confirm' => 'Logout Confirmation',
            'search_empty' => 'Search Empty State',
            'wishlist_empty' => 'Wishlist Empty State',
            'cart_empty' => 'Cart Empty State',
            'orders_empty' => 'Orders Empty State',
            'address_empty' => 'Address Book Empty State',
            'not_found' => '404 Page Not Found',
            'account_dashboard' => 'Customer Account Dashboard',
        ];

        foreach (ContentSection::pageOptions() as $pageKey => $defaultTitle) {
            $page = $pageRecords->get($pageKey);
            $stats = $sectionStats->get($pageKey);
            $sourceSections = $pageKey === 'home'
                ? ($source['home_sections'] ?? [])
                : ($source['site_pages'][$pageKey] ?? []);
            $sourceKeys = collect($sourceSections)->pluck('key')->sort()->values()->all();
            $storedKeys = $storedSectionKeys->get($pageKey, []);
            $usingSourceSections = $sourceSections !== [] && $sourceKeys !== $storedKeys;
            $sectionCount = (int) ($stats?->section_count ?? 0);
            $displayTitle = $canonicalTitles[$pageKey] ?? ($page?->title ?? $defaultTitle);
            $rows[] = [
                'id' => $page?->id,
                'page_key' => $pageKey,
                'title' => $displayTitle,
                'slug' => $page?->slug ?? Str::slug($defaultTitle),
                'page_type' => $page?->page_type ?? $this->defaultPageType($pageKey),
                'status' => $this->pageStatus($page, $stats),
                'updated_at' => $page?->updated_at ?? $stats?->last_updated,
                'section_count' => $sectionCount,
                'edit_url' => match ($pageKey) {
                    'journal' => JournalPageSettings::getUrl(),
                    'faq' => FaqPageSettings::getUrl(),
                    default => SiteContentEditor::getUrl(['page_key' => $pageKey]),
                },
                'preview_url' => SiteContentEditor::getUrl(['page_key' => $pageKey, 'preview' => 1]),
            ];
        }

        $rows = collect($rows)
            ->when(trim($this->searchTerm) !== '', fn ($items) => $items->filter(fn (array $row): bool => str_contains(mb_strtolower($row['title'].' '.$row['slug'].' '.($row['page_key'] ?? '')), mb_strtolower(trim($this->searchTerm)))))
            ->when($this->statusFilter !== '', fn ($items) => $items->where('status', $this->statusFilter))
            ->keyBy('page_key');

        $groups = [
            'Main Storefront Pages' => ['home', 'about', 'contact', 'journal', 'journal_detail', 'faq'],
            'Products & Orders' => ['product_detail', 'order_return', 'order_cancel', 'tax_invoice', 'cart_checkout'],
            'Customer Dashboard & Account Pages' => ['customer_account'],
            'Shared Storefront Content' => ['header', 'footer'],
        ];
        $secondaryGroups = [
            'Customer Sign-in & Authentication Pages' => [
                'auth_login',
                'auth_register',
                'auth_reset_password',
                'auth_otp',
                'auth_new_password',
                'auth_logout_confirm',
            ],
            'Storefront Empty States' => [
                'search',
                'search_empty',
                'wishlist_empty',
                'cart_empty',
                'orders_empty',
                'address_empty',
                'not_found',
            ],
        ];
        $groupedPages = collect($groups)->map(fn (array $keys, string $title): array => [
            'title' => $title,
            'pages' => collect($keys)->map(fn (string $key): ?array => $rows->get($key))->filter()->values(),
        ])->filter(fn (array $group): bool => $group['pages']->isNotEmpty())->values();
        $screenGroups = collect($secondaryGroups)->map(fn (array $keys, string $title): array => [
            'title' => $title,
            'pages' => collect($keys)->map(fn (string $key): ?array => $rows->get($key))->filter()->values(),
        ])->filter(fn (array $group): bool => $group['pages']->isNotEmpty())->values();
        $policyCount = CmsPage::query()->where('page_type', 'policy')->count();

        return [
            'groups' => $groupedPages,
            'screenGroups' => $screenGroups,
            'additionalPages' => collect([]),
            'policyCount' => $policyCount,
            'showAdditionalScreens' => $this->searchTerm !== '' || $this->statusFilter !== '',
        ];
    }

    private function pageStatus(?CmsPage $page, mixed $stats): string
    {
        if ($page) {
            return in_array(strtolower((string) $page->status), ['published', 'active'], true) && ($page->is_active ?? true) ? 'Published' : 'Draft';
        }

        return $stats && (int) $stats->section_count > 0 ? 'Published' : 'Draft';
    }

    private function defaultPageType(string $pageKey): string
    {
        foreach (ContentSection::pageGroups() as $group) {
            if (! in_array($pageKey, $group['page_keys'], true)) {
                continue;
            }

            return match ($group['title']) {
                'Authentication Screens' => 'auth',
                'Customer and Order Screens' => 'account',
                'Storefront Screens' => 'storefront',
                default => 'content',
            };
        }

        return 'content';
    }
}
