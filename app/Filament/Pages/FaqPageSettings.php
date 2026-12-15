<?php

namespace App\Filament\Pages;

use App\Filament\Pages\SiteContent;
use App\Models\CmsPage;
use App\Models\ContentSection;
use App\Models\Faq;
use App\Models\FaqCategory;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class FaqPageSettings extends Page
{
    protected string $view = 'filament.pages.faq-page-settings';

    protected static ?string $title = 'FAQ Page';

    protected static ?string $slug = 'faq-page';

    public string $pageStatus = 'active';

    /** @var array<string, mixed> */
    public array $state = [
        'hero' => [
            'heading' => '',
            'tagline' => '',
        ],
        'faq_display' => [
            'max_categories' => 4,
            'max_questions_per_category' => 4,
        ],
        'cta' => [
            'heading' => '',
            'tagline' => '',
            'button_label' => '',
            'button_url' => '',
        ],
    ];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('faqs.manage') ?? false;
    }

    public function mount(): void
    {
        $page = CmsPage::query()->where('page_key', 'faq')->first();
        $rawStatus = strtolower((string) ($page?->status ?? 'active'));
        $this->pageStatus = in_array($rawStatus, ['active', 'published'], true) ? 'active' : 'inactive';

        $sections = ContentSection::query()
            ->where('page_key', 'faq')
            ->get()
            ->keyBy('section_key');

        $hero = $sections->get('hero');
        $display = $sections->get('faq_display');
        $cta = $sections->get('cta');

        $this->state = [
            'hero' => [
                'heading' => $hero?->heading ?? '',
                'tagline' => $hero?->tagline ?? '',
            ],
            'faq_display' => [
                'max_categories' => max(1, (int) ($display?->settings['max_categories'] ?? 4)),
                'max_questions_per_category' => max(1, (int) ($display?->settings['max_questions_per_category'] ?? 4)),
            ],
            'cta' => [
                'heading' => $cta?->heading ?? '',
                'tagline' => $cta?->tagline ?? '',
                'button_label' => $cta?->button_label ?? '',
                'button_url' => $cta?->button_url ?? '',
            ],
        ];
    }

    /**
     * Dynamically updates parent FaqCategory sort_order integers while preserving child relationships.
     *
     * @param  array<int, int|string>  $orderedCategoryIds
     */
    public function reorderParentCategories(array $orderedCategoryIds): void
    {
        $ids = collect($orderedCategoryIds)->map(fn ($id): int => (int) $id)->filter()->unique()->values();

        foreach ($ids as $index => $catId) {
            FaqCategory::query()->whereKey($catId)->update(['sort_order' => $index + 1]);
        }

        Cache::forget('site_faqs_payload');
        Cache::forget('site_faq_page_payload');

        Notification::make()
            ->success()
            ->title('Category sort order updated')
            ->send();
    }

    /**
     * Dynamically updates child Faq sort_order integers strictly within the same parent category.
     *
     * @param  array<int, int|string>  $orderedFaqIds
     */
    public function reorderChildFaqs(int $categoryId, array $orderedFaqIds): void
    {
        $category = FaqCategory::query()->find($categoryId);
        if (! $category) {
            return;
        }

        $ids = collect($orderedFaqIds)->map(fn ($id): int => (int) $id)->filter()->unique()->values();

        foreach ($ids as $index => $faqId) {
            Faq::query()
                ->whereKey($faqId)
                ->where('category', $category->name)
                ->update(['sort_order' => $index + 1]);
        }

        Cache::forget('site_faqs_payload');
        Cache::forget('site_faq_page_payload');

        Notification::make()
            ->success()
            ->title("Updated question order for {$category->name}")
            ->send();
    }

    /** @return array<int, array{id: int, name: string, sort_order: int, status: string, faqs: array<int, array{id: int, question: string, sort_order: int, is_published: bool}>}> */
    public function parentChildTree(): array
    {
        $faqsByCategory = Faq::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'category', 'question', 'sort_order', 'is_published'])
            ->groupBy('category');

        return FaqCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'sort_order', 'status'])
            ->map(function (FaqCategory $cat) use ($faqsByCategory): array {
                $children = $faqsByCategory->get($cat->name, collect());
                $isActive = in_array(strtolower((string) $cat->status), ['active', 'published'], true);

                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'sort_order' => (int) $cat->sort_order,
                    'status' => $isActive ? 'Active' : 'Inactive',
                    'faqs' => $children->map(fn (Faq $faq): array => [
                        'id' => $faq->id,
                        'question' => $faq->question,
                        'sort_order' => (int) $faq->sort_order,
                        'is_published' => (bool) $faq->is_published,
                    ])->values()->all(),
                ];
            })
            ->all();
    }

    public function save(): void
    {
        $isActive = $this->pageStatus === 'active';

        CmsPage::query()->updateOrCreate(
            ['page_key' => 'faq'],
            [
                'title' => 'FAQ',
                'slug' => 'faq',
                'page_type' => 'content',
                'status' => $this->pageStatus,
                'is_active' => $isActive,
            ]
        );

        $hero = $this->state['hero'];
        ContentSection::query()->updateOrCreate(
            ['page_key' => 'faq', 'section_key' => 'hero'],
            [
                'title' => 'Page Header',
                'heading' => filled($hero['heading'] ?? null) ? trim((string) $hero['heading']) : null,
                'tagline' => filled($hero['tagline'] ?? null) ? trim((string) $hero['tagline']) : null,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $display = $this->state['faq_display'];
        ContentSection::query()->updateOrCreate(
            ['page_key' => 'faq', 'section_key' => 'faq_display'],
            [
                'title' => 'Display & Ordering',
                'settings' => [
                    'max_categories' => max(1, (int) ($display['max_categories'] ?? 4)),
                    'max_questions_per_category' => max(1, (int) ($display['max_questions_per_category'] ?? 4)),
                ],
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $cta = $this->state['cta'];
        ContentSection::query()->updateOrCreate(
            ['page_key' => 'faq', 'section_key' => 'cta'],
            [
                'title' => 'Bottom Contact CTA',
                'heading' => filled($cta['heading'] ?? null) ? trim((string) $cta['heading']) : null,
                'tagline' => filled($cta['tagline'] ?? null) ? trim((string) $cta['tagline']) : null,
                'button_label' => filled($cta['button_label'] ?? null) ? trim((string) $cta['button_label']) : null,
                'button_url' => filled($cta['button_url'] ?? null) ? trim((string) $cta['button_url']) : null,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        Cache::forget('site_faqs_payload');
        Cache::forget('site_faq_page_payload');

        Notification::make()
            ->success()
            ->title('FAQ page settings saved')
            ->send();
    }

    public function backUrl(): string
    {
        return SiteContent::getUrl();
    }
}
