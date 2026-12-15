<?php

namespace App\Filament\Pages;

use App\Filament\Pages\SiteContent;
use App\Models\Blog;
use App\Models\CmsPage;
use App\Models\ContentSection;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class JournalPageSettings extends Page
{
    protected string $view = 'filament.pages.journal-page-settings';

    protected static ?string $title = 'Journal Page';

    protected static ?string $slug = 'journal-page';

    public string $pageStatus = 'active';

    /** @var array<string, mixed> */
    public array $state = [
        'hero' => [
            'heading' => '',
            'tagline' => '',
        ],
        'journal_grid' => [
            'featured_blog_id' => '',
            'eyebrow_primary' => '',
            'eyebrow_accent' => '',
            'featured_button_label' => '',
            'max_blogs' => 3,
            'button_label' => '',
        ],
        'newsletter' => [
            'subline' => '',
            'heading' => '',
            'tagline' => '',
            'email_placeholder' => '',
            'button_label' => '',
        ],
    ];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('blogs.manage') ?? false;
    }

    public function mount(): void
    {
        $page = CmsPage::query()->where('page_key', 'journal')->first();
        $rawStatus = strtolower((string) ($page?->status ?? 'active'));
        $this->pageStatus = in_array($rawStatus, ['active', 'published'], true) ? 'active' : 'inactive';

        $sections = ContentSection::query()
            ->where('page_key', 'journal')
            ->get()
            ->keyBy('section_key');

        $hero = $sections->get('hero');
        $cover = $sections->get('cover_story');
        $grid = $sections->get('journal_grid');
        $newsletter = $sections->get('newsletter');

        $featuredBlogId = Blog::query()
            ->where('is_featured', true)
            ->value('id') ?? ($cover?->settings['featured_blog_id'] ?? '');

        $this->state = [
            'hero' => [
                'heading' => $hero?->heading ?? '',
                'tagline' => $hero?->tagline ?? '',
            ],
            'journal_grid' => [
                'featured_blog_id' => (string) $featuredBlogId,
                'eyebrow_primary' => $cover?->settings['eyebrow_primary'] ?? '',
                'eyebrow_accent' => $cover?->settings['eyebrow_accent'] ?? '',
                'featured_button_label' => $cover?->button_label ?? '',
                'max_blogs' => max(1, (int) ($grid?->settings['max_blogs'] ?? 3)),
                'button_label' => $grid?->button_label ?? '',
            ],
            'newsletter' => [
                'subline' => $newsletter?->subline ?? '',
                'heading' => $newsletter?->heading ?? '',
                'tagline' => $newsletter?->tagline ?? '',
                'email_placeholder' => $newsletter?->settings['email_placeholder'] ?? '',
                'button_label' => $newsletter?->button_label ?? '',
                'button_url' => $newsletter?->button_url ?? '',
            ],
        ];
    }

    public function setFeaturedBlog(int $blogId): void
    {
        $this->state['journal_grid']['featured_blog_id'] = (string) $blogId;
    }

    /**
     * Dynamically updates Blog sort_order integers from drag-and-drop.
     *
     * @param  array<int, int|string>  $orderedBlogIds
     */
    public function reorderBlogs(array $orderedBlogIds): void
    {
        $featuredId = filled($this->state['journal_grid']['featured_blog_id'] ?? null)
            ? (int) $this->state['journal_grid']['featured_blog_id']
            : null;

        $ids = collect($orderedBlogIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        foreach ($ids as $index => $blogId) {
            Blog::query()->whereKey($blogId)->update(['sort_order' => $index + 1]);
        }

        $nonFeaturedIds = $ids->when($featuredId !== null, fn ($c) => $c->reject(fn (int $id): bool => $id === $featuredId))->values()->all();

        ContentSection::query()->updateOrCreate(
            ['page_key' => 'journal', 'section_key' => 'journal_grid'],
            [
                'title' => 'Journal Grid',
                'button_label' => filled($this->state['journal_grid']['button_label'] ?? null)
                    ? trim((string) $this->state['journal_grid']['button_label'])
                    : null,
                'settings' => [
                    'max_blogs' => max(1, (int) ($this->state['journal_grid']['max_blogs'] ?? 3)),
                    'blog_ids' => $nonFeaturedIds,
                ],
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        Cache::forget('site_journal_page_payload');

        Notification::make()
            ->success()
            ->title('Blog display order updated')
            ->send();
    }

    public function save(): void
    {
        $this->persist($this->pageStatus);
    }

    /** @return array<int, array{id: int, title: string, slug: string}> */
    public function availableBlogs(): array
    {
        return Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->get(['id', 'title', 'slug'])
            ->map(fn (Blog $blog): array => [
                'id' => $blog->id,
                'title' => $blog->title,
                'slug' => $blog->slug,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, title: string, category: string, sort_order: int, is_featured: bool}> */
    public function gridBlogs(): array
    {
        $featuredId = filled($this->state['journal_grid']['featured_blog_id'] ?? null)
            ? (int) $this->state['journal_grid']['featured_blog_id']
            : null;

        return Blog::query()
            ->with('category:id,name')
            ->whereIn('status', ['published', 'active'])
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->get(['id', 'blog_category_id', 'title', 'sort_order'])
            ->map(fn (Blog $blog): array => [
                'id' => $blog->id,
                'title' => $blog->title,
                'category' => $blog->category?->name ?? 'Uncategorised',
                'sort_order' => (int) $blog->sort_order,
                'is_featured' => $featuredId !== null && $blog->id === $featuredId,
            ])
            ->all();
    }

    public function backUrl(): string
    {
        return SiteContent::getUrl();
    }

    private function persist(string $status): void
    {
        $isActive = $status === 'active';

        CmsPage::query()->updateOrCreate(
            ['page_key' => 'journal'],
            [
                'title' => 'Journal',
                'slug' => 'journal',
                'page_type' => 'content',
                'status' => $status,
                'is_active' => $isActive,
            ]
        );

        $hero = $this->state['hero'];
        ContentSection::query()->updateOrCreate(
            ['page_key' => 'journal', 'section_key' => 'hero'],
            [
                'title' => 'Page Header',
                'heading' => filled($hero['heading'] ?? null) ? trim((string) $hero['heading']) : null,
                'tagline' => filled($hero['tagline'] ?? null) ? trim((string) $hero['tagline']) : null,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $grid = $this->state['journal_grid'];
        $featuredId = filled($grid['featured_blog_id'] ?? null) ? (int) $grid['featured_blog_id'] : null;

        Blog::query()->where('is_featured', true)->update(['is_featured' => false]);
        if ($featuredId !== null) {
            Blog::query()->whereKey($featuredId)->update(['is_featured' => true]);
        }

        ContentSection::query()->updateOrCreate(
            ['page_key' => 'journal', 'section_key' => 'cover_story'],
            [
                'title' => 'Cover Story Banner',
                'button_label' => filled($grid['featured_button_label'] ?? null) ? trim((string) $grid['featured_button_label']) : null,
                'settings' => [
                    'eyebrow_primary' => trim((string) ($grid['eyebrow_primary'] ?? '')),
                    'eyebrow_accent' => trim((string) ($grid['eyebrow_accent'] ?? '')),
                    'featured_blog_id' => $featuredId,
                ],
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $orderedNonFeaturedIds = Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->when($featuredId !== null, fn ($q) => $q->whereKeyNot($featuredId))
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        ContentSection::query()->updateOrCreate(
            ['page_key' => 'journal', 'section_key' => 'journal_grid'],
            [
                'title' => 'Journal Grid',
                'button_label' => filled($grid['button_label'] ?? null) ? trim((string) $grid['button_label']) : null,
                'settings' => [
                    'max_blogs' => max(1, (int) ($grid['max_blogs'] ?? 3)),
                    'blog_ids' => $orderedNonFeaturedIds,
                ],
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        $news = $this->state['newsletter'];
        ContentSection::query()->updateOrCreate(
            ['page_key' => 'journal', 'section_key' => 'newsletter'],
            [
                'title' => 'Newsletter',
                'subline' => filled($news['subline'] ?? null) ? trim((string) $news['subline']) : null,
                'heading' => filled($news['heading'] ?? null) ? trim((string) $news['heading']) : null,
                'tagline' => filled($news['tagline'] ?? null) ? trim((string) $news['tagline']) : null,
                'button_label' => filled($news['button_label'] ?? null) ? trim((string) $news['button_label']) : null,
                'button_url' => filled($news['button_url'] ?? null) ? trim((string) $news['button_url']) : null,
                'settings' => [
                    'email_placeholder' => trim((string) ($news['email_placeholder'] ?? '')),
                ],
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        Cache::forget('site_journal_page_payload');

        Notification::make()
            ->success()
            ->title('Journal page settings saved')
            ->send();
    }
}
