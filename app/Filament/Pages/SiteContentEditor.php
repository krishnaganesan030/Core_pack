<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Blog;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\ContentSection;
use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SiteContentBuilderService;
use App\Services\SiteContentElementCatalog;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

class SiteContentEditor extends Page
{
    use WithFileUploads;

    /** @var array<string, string> */
    private const HOME_SECTION_TITLES = [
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
    ];

    protected string $view = 'filament.pages.site-content-editor';

    protected static ?string $title = 'Site Content Builder';

    protected static ?string $slug = 'site-content-editor';

    protected static ?string $navigationLabel = 'Site Content Builder';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed> */
    public array $builderState = [];

    public bool $categoryProductModalOpen = false;

    public ?int $categoryProductModalSlot = null;

    public ?string $categoryProductModalSectionId = null;

    public string $categoryProductModalCategoryName = '';

    /** @var list<array<string, mixed>> */
    public array $categoryModalProducts = [];

    /** @var list<int> */
    #[Locked]
    public array $deletedSectionIds = [];

    #[Locked]
    public string $pageKey = 'home';

    public ?string $selectedSectionId = null;

    public ?string $selectedElementId = null;

    public string $elementSearch = '';

    public string $elementCategory = 'Text';

    public string $newElementType = 'heading';

    public bool $previewMode = false;

    public mixed $mediaUpload = null;

    /** @var array<int, mixed> */
    public array $cardMediaUploads = [];

    /** @var array<int, mixed> */
    public array $galleryMediaUploads = [];

    /** @var array<string, mixed> */
    public array $footerContactIconUploads = [];

    /** @var array<string, mixed>|null */
    private ?array $cachedFaqPreview = null;

    /** @var array<string, mixed>|null */
    private ?array $cachedFooterPreview = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('content_sections.manage') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(SiteContentBuilderService $builder, ?string $page_key = null): void
    {
        $this->authorizeBuilderAccess();
        $requestedPageKey = $page_key ?? (string) (request()->query('page_key') ?: request('page_key', $this->pageKey ?: 'home'));

        abort_unless(array_key_exists($requestedPageKey, ContentSection::pageOptions()), 404);

        $this->pageKey = $requestedPageKey;
        $page = CmsPage::query()->where('page_key', $this->pageKey)->first();
        $metadata = $builder->pageMetadata($this->pageKey);
        $sections = ContentSection::query()
            ->where('page_key', $this->pageKey)
            ->where('section_key', '!=', 'figma_screen_copy')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $sourceSections = $this->pageSourceSections($this->pageKey);
        $sourceKeys = collect($sourceSections)->pluck('key')->sort()->values()->all();
        $storedKeys = $sections->pluck('section_key')->sort()->values()->all();
        $keysMismatch = $sourceSections !== [] && $sourceKeys !== $storedKeys;
        $useSourceSections = ($sections->isEmpty() || $keysMismatch) && $sourceSections !== [];

        if ($useSourceSections) {
            $existingByKey = $sections->keyBy('section_key');
            $this->deletedSectionIds = $sections->whereNotIn('section_key', $sourceKeys)->pluck('id')->all();

            $builderSections = collect($sourceSections)->map(function (array $section, int $index) use ($existingByKey): array {
                $existing = $existingByKey->get($section['key']);

                return [
                    'id' => (string) Str::uuid(),
                    'record_id' => $existing?->id,
                    'section_key' => $section['key'],
                    'title' => $existing?->title ?? ($section['title'] ?? Str::headline($section['key'])),
                    'heading' => $existing?->heading ?? ($section['heading'] ?? null),
                    'tagline' => ($existing?->tagline && in_array(strtoupper(trim((string) $existing->tagline)), ['OUR STORY', 'THE WAY WE SEE IT', 'SPECIAL PRICES'], true))
                        ? null
                        : ($existing?->tagline ?? ($section['tagline'] ?? null)),
                    'subline' => $existing?->subline ?: ($section['subline'] ?? ($section['eyebrow'] ?? ($existing?->tagline && in_array(strtoupper(trim((string) $existing->tagline)), ['OUR STORY', 'THE WAY WE SEE IT', 'SPECIAL PRICES', 'THE LATEST / STYLE NOTES', 'NEWSLETTER'], true) ? $existing->tagline : null))),
                    'body' => $existing?->body ?? ($section['body'] ?? null),
                    'button_label' => $existing?->button_label ?? ($section['button_label'] ?? null),
                    'button_url' => $existing?->button_url ?? ($section['button_url'] ?? null),
                    'image_path' => $existing?->image_path ?? ($section['image_path'] ?? null),
                    'image_alt_text' => $existing?->image_alt_text ?? ($section['image_alt_text'] ?? null),
                    'video_path' => $existing?->video_path ?? null,
                    'video_url' => $existing?->video_url ?? null,
                    'tags' => $existing?->tags ?? ($section['tags'] ?? []),
                    'settings' => $existing?->settings ?? ($section['settings'] ?? []),
                    'form_fields' => $existing?->form_fields ?? ($section['form_fields'] ?? []),
                    'elements' => $existing?->elements ?? [],
                    'is_active' => (bool) ($existing?->is_active ?? true),
                    'sort_order' => (int) ($existing?->sort_order ?? ($section['sort_order'] ?? $index)),
                ];
            })->all();
        } else {
            $builderSections = $sections->isEmpty() ? $builder->starterSections($this->pageKey) : $sections->map(fn (ContentSection $section): array => [
                'id' => (string) Str::uuid(),
                'record_id' => $section->id,
                'section_key' => $section->section_key,
                'title' => $section->title ?? ($this->pageKey === 'home'
                    ? (self::HOME_SECTION_TITLES[$section->section_key] ?? Str::headline($section->section_key))
                    : Str::headline($section->section_key)),
                'heading' => $section->heading,
                'tagline' => $section->tagline,
                'subline' => $section->subline,
                'body' => $section->body,
                'button_label' => $section->button_label,
                'button_url' => $section->button_url,
                'image_path' => $section->image_path ?? ($this->pageKey === 'home' && $section->section_key === 'hero' && Storage::disk('public')->exists('content/images/home-hero.jpg')
                    ? 'content/images/home-hero.jpg'
                    : ($this->pageKey === 'journal' && $section->section_key === 'hero' && Storage::disk('public')->exists('content/images/journal-hero.jpg')
                        ? 'content/images/journal-hero.jpg'
                        : null)),
                'image_alt_text' => $section->image_alt_text ?? ($this->pageKey === 'home' && $section->section_key === 'hero'
                    ? 'A model wearing gold statement jewelry and a white blazer'
                    : ($this->pageKey === 'journal' && $section->section_key === 'hero'
                        ? 'Journal editorial hero banner'
                        : null)),
                'video_path' => $section->video_path,
                'video_url' => $section->video_url,
                'tags' => $section->tags ?? [],
                'settings' => $section->settings ?? [],
                'form_fields' => $section->form_fields ?? [],
                'elements' => $section->elements ?? [],
                'is_active' => (bool) $section->is_active,
                'sort_order' => (int) $section->sort_order,
            ])->values()->all();
        }

        foreach ($builderSections as &$bSec) {
            if (in_array($bSec['section_key'] ?? '', ['featured_products_1', 'featured_products_2'], true) && empty($bSec['settings']['cards'])) {
                $isCarousel2 = ($bSec['section_key'] === 'featured_products_2');
                $cQuery = Product::query()
                    ->with(['primaryImage', 'images'])
                    ->where('status', 'active')
                    ->where('is_featured', true);

                if ($isCarousel2) {
                    $c1Ids = Product::query()
                        ->where('status', 'active')
                        ->where('is_featured', true)
                        ->orderBy('id')
                        ->take(8)
                        ->pluck('id')
                        ->all();

                    $featuredProducts = $cQuery->whereNotIn('id', $c1Ids)
                        ->orderBy('id')
                        ->take(8)
                        ->get();
                } else {
                    $featuredProducts = $cQuery->orderBy('id')->take(8)->get();
                }

                $bSec['settings']['cards'] = $featuredProducts->map(function (Product $p): array {
                    $rawPrice = (float) (($p->sale_price_minor ?? $p->price_minor) / 100);
                    $price = floor($rawPrice) == $rawPrice ? (int) $rawPrice : $rawPrice;

                    return [
                        'title' => $p->name,
                        'subtitle' => (string) $price,
                        'url' => '/product/'.$p->slug,
                        'image_path' => $p->primaryImage?->path ?? $p->images->first()?->path,
                        'button_label' => 'Add to bag',
                    ];
                })->values()->all();
            }

            if (($bSec['section_key'] ?? '') === 'contact_form') {
                $bSec['settings']['fields'] = $this->normalizeContactFormFields($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'footer') {
                $bSec['settings'] = $this->normalizeFooterSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'header') {
                $bSec['settings'] = $this->normalizeHeaderSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'auth_login') {
                $bSec['settings'] = $this->normalizeAuthLoginSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'auth_register') {
                $bSec['settings'] = $this->normalizeAuthRegisterSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'auth_reset_password') {
                $bSec['settings'] = $this->normalizeAuthResetPasswordSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'auth_otp') {
                $bSec['settings'] = $this->normalizeAuthOtpSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'auth_new_password') {
                $bSec['settings'] = $this->normalizeAuthNewPasswordSettings($bSec['settings'] ?? []);
            }

            if ($this->pageKey === 'journal_detail' && ($bSec['section_key'] ?? '') === 'related_blogs') {
                $bSec['settings'] = $this->normalizeJournalDetailRelatedSettings($bSec['settings'] ?? []);
            }

            if (! empty($bSec['settings']['cards']) && is_array($bSec['settings']['cards'])) {
                foreach ($bSec['settings']['cards'] as &$c) {
                    $cTitle = $c['title'] ?? $c['label'] ?? '';
                    $cDesc = $c['subtitle'] ?? $c['tagline'] ?? $c['description'] ?? '';
                    $c['title'] = $cTitle;
                    $c['subtitle'] = $cDesc;
                    unset($c['label'], $c['tagline'], $c['description']);
                }
                unset($c);
            }
        }
        unset($bSec);

        $this->builderState = [
            'page' => [
                'title' => $page?->title ?? $metadata['title'],
                'slug' => $page?->slug ?? $metadata['slug'],
                'page_type' => $page?->page_type ?? $metadata['page_type'],
                'description' => $page?->description ?? ContentSection::pageDescriptions()[$this->pageKey] ?? '',
                'status' => $page?->status ?? 'draft',
                'is_active' => $page?->is_active ?? true,
                'meta_title' => $page?->meta_title,
                'meta_description' => $page?->meta_description,
                'featured_image_path' => $page?->featured_image_path,
            ],
            'sections' => $builderSections,
        ];

        $this->selectedSectionId = $this->builderState['sections'][0]['id'] ?? null;
        $this->previewMode = (bool) request()->query('preview', false);
        $this->heading = '';
        $this->subheading = '';
    }

    public function addReturnReason(int $sIndex): void
    {
        $reasons = $this->builderState['sections'][$sIndex]['settings']['reasons'] ?? [];
        if (! is_array($reasons)) {
            $reasons = [];
        }
        $reasons[] = '';
        $this->builderState['sections'][$sIndex]['settings']['reasons'] = array_values($reasons);
    }

    public function removeReturnReason(int $sIndex, int $rIndex): void
    {
        $reasons = $this->builderState['sections'][$sIndex]['settings']['reasons'] ?? [];
        if (! is_array($reasons) || ! isset($reasons[$rIndex])) {
            return;
        }
        unset($reasons[$rIndex]);
        $this->builderState['sections'][$sIndex]['settings']['reasons'] = array_values($reasons);
    }

    public function reorderReturnReasons(int $sIndex, int $fromIndex, int $toIndex): void
    {
        $reasons = $this->builderState['sections'][$sIndex]['settings']['reasons'] ?? [];
        if (! is_array($reasons) || ! isset($reasons[$fromIndex]) || ! isset($reasons[$toIndex])) {
            return;
        }
        $moved = array_splice($reasons, $fromIndex, 1);
        array_splice($reasons, $toIndex, 0, $moved);
        $this->builderState['sections'][$sIndex]['settings']['reasons'] = array_values($reasons);
    }

    public function addSection(): void
    {
        $this->authorizeBuilderAccess();

        $sectionId = (string) Str::uuid();
        $this->builderState['sections'][] = [
            'id' => $sectionId,
            'record_id' => null,
            'section_key' => 'section_'.(count($this->builderState['sections']) + 1),
            'title' => 'New section',
            'heading' => null,
            'tagline' => null,
            'subline' => null,
            'body' => null,
            'button_label' => null,
            'button_url' => null,
            'image_path' => null,
            'image_alt_text' => null,
            'video_path' => null,
            'video_url' => null,
            'tags' => [],
            'settings' => [],
            'form_fields' => [],
            'elements' => [],
            'is_active' => true,
        ];

        $this->selectedSectionId = $sectionId;
        $this->selectedElementId = null;
    }

    public function addSectionCard(?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        abort_if($sectionIndex === null, 422);

        $isFaq = $this->pageKey === 'faq' && (($this->builderState['sections'][$sectionIndex]['section_key'] ?? '') === 'faq_categories');
        $card = [
            'title' => $isFaq ? 'New Category' : 'New card',
            'subtitle' => null,
            'button_label' => 'Explore',
            'url' => '/shop',
        ];
        if ($isFaq) {
            $card['questions'] = [
                ['question' => 'New question?', 'answer' => 'Answer details here.'],
            ];
        }

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] ??= [];
        $this->builderState['sections'][$sectionIndex]['settings']['cards'][] = $card;
    }

    public function removeSectionCard(int $cardIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        abort_if($sectionIndex === null, 422);
        abort_if(! isset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]), 404);

        unset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]);
        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($this->builderState['sections'][$sectionIndex]['settings']['cards']);
    }

    public function addFaqQuestion(int $cardIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        abort_if($sectionIndex === null, 422);
        abort_if(! isset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]), 404);

        $this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions'] ??= [];
        $this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions'][] = [
            'question' => '',
            'answer' => '',
        ];
    }

    public function removeFaqQuestion(int $cardIndex, int $qIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        abort_if($sectionIndex === null, 422);
        abort_if(! isset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions'][$qIndex]), 404);

        unset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions'][$qIndex]);
        $this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions'] = array_values(
            $this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex]['questions']
        );
    }

    public function uploadSectionCardImage(int $cardIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex])) {
            Notification::make()->title('Card not found')->warning()->send();

            return;
        }

        $upload = $this->cardMediaUploads[$cardIndex] ?? null;
        if (! $upload) {
            Notification::make()
                ->title('No file selected')
                ->body('Please choose an image file for this card first.')
                ->warning()
                ->send();

            return;
        }

        try {
            Validator::make(['image' => $upload], [
                'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif', 'max:10240'],
            ])->validate();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Upload validation failed')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $imagePath = $upload->store('content/images', 'public');
        $card = &$this->builderState['sections'][$sectionIndex]['settings']['cards'][$cardIndex];
        $card['image_path'] = $imagePath;
        $card['image_alt_text'] = $card['image_alt_text'] ?? ($card['label'] ?? 'Homepage card image');
        unset($card, $this->cardMediaUploads[$cardIndex]);

        $recordId = $this->builderState['sections'][$sectionIndex]['record_id'] ?? null;
        if ($recordId && ($sectionModel = ContentSection::query()->find($recordId))) {
            $sectionModel->update(['settings' => $this->builderState['sections'][$sectionIndex]['settings']]);
            $this->clearPageCaches();
        }

        Notification::make()->title('Card image uploaded successfully.')->success()->send();
    }

    public function addGalleryImage(?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $sectionConfig = $this->getSectionFieldConfig($this->builderState['sections'][$sectionIndex]);
        $maxGallery = (int) ($sectionConfig['gallery_max'] ?? 12);

        $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'] ??= [];
        if (count($this->builderState['sections'][$sectionIndex]['settings']['gallery_images']) >= $maxGallery) {
            Notification::make()
                ->title("Maximum {$maxGallery} images allowed")
                ->warning()
                ->send();

            return;
        }

        $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'][] = [
            'image_path' => null,
            'alt_text' => 'Editorial campaign image',
        ];
    }

    public function reorderGalleryImages(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        $this->authorizeBuilderAccess();
        $images = $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'] ?? null;
        if (! is_array($images) || ! isset($images[$fromIndex], $images[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($images, $fromIndex, 1);
        array_splice($images, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'] = array_values($images);
    }

    public function uploadGalleryImage(int $imageIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex]['settings']['gallery_images'][$imageIndex])) {
            Notification::make()->title('Gallery item not found')->warning()->send();

            return;
        }

        $upload = $this->galleryMediaUploads[$imageIndex] ?? null;
        if (! $upload) {
            Notification::make()
                ->title('No file selected')
                ->body('Please choose an image file for this gallery item first.')
                ->warning()
                ->send();

            return;
        }

        try {
            Validator::make(['image' => $upload], [
                'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif', 'max:10240'],
            ])->validate();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Upload validation failed')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'][$imageIndex]['image_path'] = $upload->store('content/images', 'public');
        unset($this->galleryMediaUploads[$imageIndex]);

        Notification::make()->title('Gallery image uploaded successfully.')->success()->send();
    }

    public function removeGalleryImage(int $imageIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        abort_if($sectionIndex === null, 422);
        abort_if(! isset($this->builderState['sections'][$sectionIndex]['settings']['gallery_images'][$imageIndex]), 404);

        unset($this->builderState['sections'][$sectionIndex]['settings']['gallery_images'][$imageIndex]);
        $this->builderState['sections'][$sectionIndex]['settings']['gallery_images'] = array_values($this->builderState['sections'][$sectionIndex]['settings']['gallery_images']);
    }

    public function addElement(string $type): void
    {
        $this->authorizeBuilderAccess();
        abort_unless(app(SiteContentElementCatalog::class)->types()[$type] ?? false, 422);

        if ($this->findSectionIndex($this->selectedSectionId) === null) {
            $this->addSection();
        }

        $sectionIndex = $this->findSectionIndex($this->selectedSectionId);
        abort_if($sectionIndex === null, 422);

        $element = app(SiteContentElementCatalog::class)->makeElement($type, $this->pageKey);
        $this->builderState['sections'][$sectionIndex]['elements'][] = $element;
        $this->selectedElementId = $element['id'];
        $this->newElementType = $type;
    }

    public function addChildElement(string $parentId, string $type): void
    {
        $this->authorizeBuilderAccess();
        abort_unless(app(SiteContentElementCatalog::class)->types()[$type] ?? false, 422);

        $location = $this->findElementLocation($parentId);
        abort_if($location === null, 404);
        $section = $this->builderState['sections'][$location['section']];
        $parent = data_get($section, $location['path']);

        abort_unless(in_array($parent['type'] ?? null, ['container', 'row', 'column', 'two_column_layout', 'three_column_layout', 'grid', 'card', 'tabs', 'accordion', 'modal', 'header_area', 'footer_area', 'reusable_content_group'], true), 422);

        $child = app(SiteContentElementCatalog::class)->makeElement($type, $this->pageKey);
        $childrenPath = $location['path'].'.children';
        $children = data_get($this->builderState['sections'][$location['section']], $childrenPath, []);
        $children[] = $child;
        data_set($this->builderState['sections'][$location['section']], $childrenPath, $children);
        $this->selectedElementId = $child['id'];
        $this->selectedSectionId = $section['id'];
    }

    public function selectSection(string $sectionId): void
    {
        $this->authorizeBuilderAccess();
        abort_if($this->findSectionIndex($sectionId) === null, 404);
        $this->selectedSectionId = $sectionId;
        $this->selectedElementId = null;
    }

    public function selectPageSettings(): void
    {
        $this->authorizeBuilderAccess();
        $this->selectedSectionId = null;
        $this->selectedElementId = null;
    }

    public function selectElement(string $sectionId, string $elementId): void
    {
        $this->authorizeBuilderAccess();
        abort_if($this->findSectionIndex($sectionId) === null, 404);
        abort_if($this->findElementLocation($elementId) === null, 404);
        $this->selectedSectionId = $sectionId;
        $this->selectedElementId = $elementId;
    }

    public function removeElement(string $elementId): void
    {
        $this->authorizeBuilderAccess();
        $location = $this->findElementLocation($elementId);
        abort_if($location === null, 404);

        $elementsPath = $location['path'];
        $lastIndex = (int) Str::afterLast($elementsPath, '.');
        $parentPath = Str::beforeLast($elementsPath, '.');
        $elements = data_get($this->builderState['sections'][$location['section']], $parentPath);
        array_splice($elements, $lastIndex, 1);
        data_set($this->builderState['sections'][$location['section']], $parentPath, $elements);
        $this->selectedElementId = null;
    }

    public function duplicateElement(string $elementId): void
    {
        $this->authorizeBuilderAccess();
        $location = $this->findElementLocation($elementId);
        abort_if($location === null, 404);

        $elementPath = $location['path'];
        $lastIndex = (int) Str::afterLast($elementPath, '.');
        $parentPath = Str::beforeLast($elementPath, '.');
        $elements = data_get($this->builderState['sections'][$location['section']], $parentPath);
        $duplicate = $elements[$lastIndex];
        $this->rekeyElements([$duplicate]);
        $duplicate['name'] = Str::limit($duplicate['name'].'_copy', 64, '');
        array_splice($elements, $lastIndex + 1, 0, [$duplicate]);
        data_set($this->builderState['sections'][$location['section']], $parentPath, $elements);
        $this->selectedElementId = $duplicate['id'];
    }

    public function deleteSection(string $sectionId): void
    {
        $this->authorizeBuilderAccess();
        $sectionIndex = $this->findSectionIndex($sectionId);
        abort_if($sectionIndex === null, 404);

        $section = $this->builderState['sections'][$sectionIndex];

        if ($section['record_id']) {
            $this->deletedSectionIds[] = (int) $section['record_id'];
        }

        array_splice($this->builderState['sections'], $sectionIndex, 1);
        $this->selectedSectionId = $this->builderState['sections'][max(0, $sectionIndex - 1)]['id'] ?? ($this->builderState['sections'][0]['id'] ?? null);
        $this->selectedElementId = null;
    }

    public function duplicateSection(string $sectionId): void
    {
        $this->authorizeBuilderAccess();
        $sectionIndex = $this->findSectionIndex($sectionId);
        abort_if($sectionIndex === null, 404);

        $duplicate = $this->builderState['sections'][$sectionIndex];
        $duplicate['id'] = (string) Str::uuid();
        $duplicate['record_id'] = null;
        $duplicate['section_key'] = Str::limit($duplicate['section_key'].'_copy', 100, '');
        $this->rekeyElements($duplicate['elements']);
        array_splice($this->builderState['sections'], $sectionIndex + 1, 0, [$duplicate]);
        $this->selectedSectionId = $duplicate['id'];
        $this->selectedElementId = null;
    }

    public function toggleElementVisibility(string $elementId): void
    {
        $this->authorizeBuilderAccess();
        $location = $this->findElementLocation($elementId);
        abort_if($location === null, 404);
        $element = data_get($this->builderState['sections'][$location['section']], $location['path']);
        data_set($this->builderState['sections'][$location['section']], $location['path'].'.visible', ! ($element['visible'] ?? true));
    }

    public function moveSection(string $sourceId, string $targetId): void
    {
        $this->authorizeBuilderAccess();
        $this->moveListItem($this->builderState['sections'], $sourceId, $targetId, 'id');
    }

    public function moveElement(string $sourceSectionId, string $elementId, string $targetSectionId, ?string $beforeElementId = null): void
    {
        $this->authorizeBuilderAccess();
        $sourceIndex = $this->findSectionIndex($sourceSectionId);
        $targetIndex = $this->findSectionIndex($targetSectionId);
        abort_if($sourceIndex === null || $targetIndex === null, 404);

        $sourceElements = $this->builderState['sections'][$sourceIndex]['elements'];
        $elementIndex = collect($sourceElements)->search(fn (array $item): bool => ($item['id'] ?? null) === $elementId);
        abort_if($elementIndex === false, 404);

        $element = $sourceElements[$elementIndex];
        array_splice($sourceElements, $elementIndex, 1);
        $this->builderState['sections'][$sourceIndex]['elements'] = $sourceElements;
        $targetElements = $this->builderState['sections'][$targetIndex]['elements'];
        $targetPosition = $beforeElementId
            ? collect($targetElements)->search(fn (array $item): bool => ($item['id'] ?? null) === $beforeElementId)
            : false;
        array_splice($targetElements, $targetPosition === false ? count($targetElements) : $targetPosition, 0, [$element]);
        $this->builderState['sections'][$targetIndex]['elements'] = $targetElements;
        $this->selectedSectionId = $targetSectionId;
        $this->selectedElementId = $elementId;
    }

    public function applyStarterLayout(SiteContentBuilderService $builder): void
    {
        $this->authorizeBuilderAccess();
        $this->deletedSectionIds = array_values(array_unique(array_merge(
            $this->deletedSectionIds,
            collect($this->builderState['sections'])->pluck('record_id')->filter()->map(fn (mixed $id): int => (int) $id)->all(),
        )));
        $this->builderState['sections'] = $builder->starterSections($this->pageKey);
        $this->selectedSectionId = $this->builderState['sections'][0]['id'] ?? null;
        $this->selectedElementId = null;
        $this->previewMode = false;
    }

    public function saveDraft(): void
    {
        $this->saveContent('draft');
    }

    public function publish(): void
    {
        $this->saveContent('published');
    }

    public function preview(): void
    {
        $this->authorizeBuilderAccess();
        $this->previewMode = ! $this->previewMode;
    }

    public function uploadMedia(string $target = 'section', string $property = 'image_path', ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();

        $target = in_array($target, ['page', 'section', 'element'], true) ? $target : 'section';
        $property = in_array($property, ['featured_image_path', 'image_path', 'mobile_image_path', 'video_path'], true) ? $property : 'image_path';

        if (! $this->mediaUpload) {
            Notification::make()
                ->title('No file selected')
                ->body('Please choose an image file before clicking Upload.')
                ->warning()
                ->send();

            return;
        }

        $isVideo = $property === 'video_path';
        $rules = $isVideo
            ? ['mediaUpload' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:102400']]
            : ['mediaUpload' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif', 'max:10240']];

        try {
            Validator::make(['mediaUpload' => $this->mediaUpload], $rules, [
                'mediaUpload.mimes' => 'The file must be an image (jpg, jpeg, png, webp, svg, gif).',
                'mediaUpload.max' => 'The file size must not exceed 10MB.',
            ])->validate();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Upload validation failed')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $directory = $isVideo ? 'content/videos' : 'content/images';
        $storedPath = $this->mediaUpload->store($directory, 'public');

        if ($target === 'page') {
            $this->builderState['page'][$property] = $storedPath;
            if (! empty($this->builderState['page']['id'])) {
                CmsPage::query()->whereKey($this->builderState['page']['id'])->update([$property => $storedPath]);
                $this->clearPageCaches();
            }
        } elseif ($target === 'section') {
            $targetId = $sectionId ?: $this->selectedSectionId;
            $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
            if (isset($this->builderState['sections'][$sectionIndex])) {
                $this->builderState['sections'][$sectionIndex][$property] = $storedPath;
                $recordId = $this->builderState['sections'][$sectionIndex]['record_id'] ?? null;
                if ($recordId && ($sectionModel = ContentSection::query()->find($recordId))) {
                    $sectionModel->update([$property => $storedPath]);
                    $this->clearPageCaches();
                }
            }
            if ($this->pageKey === 'footer' && $property === 'image_path') {
                try {
                    Setting::query()->updateOrCreate(
                        ['key' => 'footer_logo'],
                        ['value' => $storedPath, 'is_pending' => false]
                    );
                } catch (\Throwable) {
                }
            }
        } else {
            $location = $this->selectedElementId ? $this->findElementLocation($this->selectedElementId) : null;
            if ($location) {
                $this->setElementProperty($location, $property, $storedPath);
            }
        }

        $this->mediaUpload = null;

        Notification::make()
            ->title('File uploaded successfully')
            ->body('The image has been attached. Remember to click "Save draft" or "Publish" to save changes.')
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        if ($this->selectedSectionId === null && ! empty($this->builderState['sections'])) {
            $this->selectedSectionId = $this->builderState['sections'][0]['id'] ?? null;
        }

        $sectionIndex = $this->findSectionIndex($this->selectedSectionId);
        $selectedSection = $sectionIndex === null ? null : $this->builderState['sections'][$sectionIndex];

        $fieldConfigs = [];
        foreach ($this->builderState['sections'] ?? [] as $sec) {
            $fieldConfigs[$sec['id']] = $this->getSectionFieldConfig($sec);
        }

        $journalBlogs = collect();
        $allCategories = collect();
        $allProducts = collect();
        $journalHighlightBlogId = null;
        $journalHighlightBlog = null;
        $journalLatestReadonly = collect();

        $journalDetailSocialLinks = [];

        if (in_array($this->pageKey, ['journal', 'home', 'journal_detail'], true)) {
            $journalBlogs = $this->publishedBlogs();
        }

        if ($this->pageKey === 'journal_detail') {
            $socialRows = Setting::query()
                ->whereIn('key', ['social_facebook', 'social_instagram', 'social_x', 'social_linkedin', 'social_youtube', 'social_pinterest'])
                ->where('is_pending', false)
                ->pluck('value', 'key');
            $journalDetailSocialLinks = [
                'Facebook' => $socialRows->get('social_facebook') ?: 'Not set in Settings',
                'Instagram' => $socialRows->get('social_instagram') ?: 'Not set in Settings',
                'X / Twitter' => $socialRows->get('social_x') ?: 'Not set in Settings',
                'LinkedIn' => $socialRows->get('social_linkedin') ?: 'Not set in Settings',
                'YouTube' => $socialRows->get('social_youtube') ?: 'Not set in Settings',
                'Pinterest' => $socialRows->get('social_pinterest') ?: 'Not set in Settings',
            ];
        }

        if ($this->pageKey === 'home') {
            $allCategories = Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('name')->get();
            $allProducts = Product::query()
                ->with(['category', 'primaryImage', 'images'])
                ->where('status', 'active')
                ->where('is_featured', true)
                ->orderBy('name')
                ->get();
        }

        if ($this->pageKey === 'journal') {
            $topSec = collect($this->builderState['sections'] ?? [])->firstWhere('section_key', 'top_featured_story');
            $journalHighlightBlog = $this->resolveHighlightBlog($topSec, $journalBlogs);
            $journalHighlightBlogId = $journalHighlightBlog?->id;
            $journalLatestReadonly = $journalBlogs
                ->when($journalHighlightBlogId !== null, fn ($items) => $items->reject(fn (Blog $blog): bool => $blog->id === $journalHighlightBlogId))
                ->take(3)
                ->values();
        }

        return [
            'builderState' => $this->builderState,
            'pageKey' => $this->pageKey,
            'pageTitle' => $this->builderState['page']['title'] ?? ContentSection::pageOptions()[$this->pageKey],
            'backUrl' => SiteContent::getUrl(),
            'previewMode' => $this->previewMode,
            'selectedSectionId' => $this->selectedSectionId,
            'selectedSection' => $selectedSection,
            'selectedSectionIndex' => $sectionIndex,
            'fieldConfig' => $this->getSectionFieldConfig($selectedSection),
            'fieldConfigs' => $fieldConfigs,
            'footerPreview' => $this->pageKey === 'footer' ? $this->footerPreviewData() : [],
            'headerPreview' => $this->pageKey === 'header' ? $this->headerPreviewData() : [],
            'faqPreview' => $this->pageKey === 'faq' ? $this->faqPreviewData() : [],
            'journalBlogs' => $journalBlogs,
            'allCategories' => $allCategories,
            'allProducts' => $allProducts,
            'socialSettings' => $journalDetailSocialLinks,
            'journalHighlightBlogId' => $journalHighlightBlogId,
            'journalHighlightBlog' => $journalHighlightBlog,
            'journalLatestReadonly' => $journalLatestReadonly,
            'journalDetailSocialLinks' => $journalDetailSocialLinks,
        ];
    }

    public function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $clean = ltrim($path, '/');
        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('storage/'.$clean);
    }

    /** @return array<string, bool|string> */
    public function getSectionFieldConfig(?array $section): array
    {
        if (! $section) {
            return [];
        }

        $pageKey = $this->pageKey;
        $sectionKey = $section['section_key'] ?? '';

        $config = [
            'has_title' => true,
            'has_heading' => true,
            'heading_label' => 'Headline / Main Heading',
            'has_eyebrow' => false,
            'eyebrow_label' => 'Eyebrow',
            'has_tagline' => false,
            'tagline_label' => 'Subtitle / Tagline',
            'has_body' => false,
            'body_label' => 'Body Copy / Narrative Text',
            'has_button' => false,
            'button_label_title' => 'Button Text',
            'button_url_title' => 'Button Link',
            'has_image' => false,
            'image_label' => 'Section Photo',
            'image_position' => 'right',
            'has_cards' => ! empty($section['settings']['cards']),
            'card_has_icon' => false,
            'card_has_eyebrow' => false,
            'card_has_subtitle' => true,
            'card_has_button' => false,
            'card_has_image' => false,
            'has_form_fields' => ! empty($section['form_fields']),
        ];

        if ($pageKey === 'about') {
            if ($sectionKey === 'hero') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Main Headline';
                $config['has_tagline'] = false;
                $config['has_body'] = true;
                $config['body_label'] = 'Hero Description';
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Right-side Banner Photo';
            } elseif ($sectionKey === 'our_story') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Story Heading';
                $config['has_body'] = true;
                $config['body_label'] = 'Story Narrative';
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Left-side Story Photo';
            } elseif ($sectionKey === 'values') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Right-Side Subtitle';
                $config['has_cards'] = true;
                $config['card_has_icon'] = false;
                $config['card_has_eyebrow'] = false;
                $config['card_has_subtitle'] = true;
                $config['card_has_body'] = false;
                $config['card_has_button'] = false;
                $config['card_has_image'] = false;
            } elseif ($sectionKey === 'our_point_of_view') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_body'] = true;
                $config['body_label'] = 'Narrative Copy';
                $config['has_button'] = false;
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Right-side Editorial Photo';
            } elseif ($sectionKey === 'loved_for_a_reason') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Right-Side Subtitle';
                $config['has_body'] = false;
                $config['has_button'] = false;
                $config['has_image'] = false;
                $config['has_gallery'] = false;
                $config['has_cards'] = true;
                $config['card_has_icon'] = false;
                $config['card_has_eyebrow'] = false;
                $config['card_has_subtitle'] = true;
                $config['card_has_body'] = false;
                $config['card_has_button'] = false;
                $config['card_has_image'] = false;
            } elseif ($sectionKey === 'the_way_we_see_it_2') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_body'] = true;
                $config['body_label'] = 'Narrative Copy';
                $config['has_button'] = false;
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Left-side Editorial Photo';
            } elseif ($sectionKey === 'newsletter_subscription') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Banner Headline';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_email_placeholder'] = true;
                $config['has_button'] = true;
                $config['button_label_title'] = 'Subscribe Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = false;
            }
        } elseif ($pageKey === 'journal') {
            if ($sectionKey === 'hero') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Headline';
                $config['has_tagline'] = false;
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Hero Banner Photo';
            } elseif ($sectionKey === 'top_featured_story') {
                $config['has_heading'] = false;
                $config['has_eyebrow'] = false;
                $config['has_tagline'] = false;
                $config['has_button'] = false;
                $config['has_image'] = false;
                $config['is_journal_highlight'] = true;
            } elseif ($sectionKey === 'featured_stories') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Title';
                $config['has_cards'] = false;
                $config['is_journal_latest_readonly'] = true;
            } elseif ($sectionKey === 'newsletter_subscription') {
                $config['has_eyebrow'] = false;
                $config['has_heading'] = true;
                $config['heading_label'] = 'Headline';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Guidance Message';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Submit Button Text';
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Newsletter Banner Photo';
            }
        } elseif (in_array($pageKey, ['order_return', 'order_cancel'], true)) {
            $config['has_heading'] = true;
            $config['heading_label'] = $pageKey === 'order_return' ? 'Return Page Heading' : 'Cancellation Page Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle / Guidance Message';
            $config['has_body'] = true;
            $config['body_label'] = 'Instructions / Policy Note';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Submit Button Text';
            $config['button_url_title'] = 'Submit / Back Route';
            $config['is_order_return'] = true;
        } elseif ($pageKey === 'cart_checkout') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'cart_header') {
                $config['is_cart_header'] = true;
            } elseif ($sectionKey === 'cart_bag') {
                $config['is_cart_bag'] = true;
            } elseif ($sectionKey === 'cart_checkout_steps') {
                $config['is_cart_checkout_steps'] = true;
            } elseif ($sectionKey === 'cart_summary') {
                $config['is_cart_summary'] = true;
            } else {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Cart & Checkout Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle / Bag Note';
                $config['has_body'] = true;
                $config['body_label'] = 'Checkout Summary / Shipping Note';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Checkout Button Text';
                $config['button_url_title'] = 'Checkout Route';
                $config['is_cart_checkout'] = true;
            }
        } elseif ($pageKey === 'tax_invoice') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'invoice_header') {
                $config['is_invoice_header'] = true;
                $config['has_heading'] = true;
                $config['heading_label'] = 'Invoice Title';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Invoice Subtitle / Tax Label';
                $config['has_body'] = true;
                $config['body_label'] = 'Invoice Footer / Declaration Note';
            } elseif ($sectionKey === 'invoice_parties') {
                $config['is_invoice_parties'] = true;
            } elseif ($sectionKey === 'invoice_summary') {
                $config['is_invoice_summary'] = true;
            } elseif ($sectionKey === 'invoice_footer') {
                $config['is_invoice_footer'] = true;
            }
        } elseif ($pageKey === 'customer_account') {
            $config['has_heading'] = false;
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'account_header') {
                $config['is_account_header'] = true;
            } elseif ($sectionKey === 'account_profile') {
                $config['is_account_profile'] = true;
            } elseif ($sectionKey === 'account_orders') {
                $config['is_account_orders'] = true;
            } elseif ($sectionKey === 'account_security') {
                $config['is_account_security'] = true;
            } elseif ($sectionKey === 'account_newsletter') {
                $config['is_account_newsletter'] = true;
            }
        } elseif ($pageKey === 'order_cancel') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'cancel_header') {
                $config['is_order_return_header'] = true;
            } elseif ($sectionKey === 'cancel_reasons') {
                $config['is_order_return_reasons'] = true;
            } elseif ($sectionKey === 'cancel_refund') {
                $config['is_order_return_refund'] = true;
            }
        } elseif ($pageKey === 'order_return') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'return_header') {
                $config['is_order_return_header'] = true;
            } elseif ($sectionKey === 'return_reasons') {
                $config['is_order_return_reasons'] = true;
            } elseif ($sectionKey === 'return_photos') {
                $config['is_order_return_photos'] = true;
            } elseif ($sectionKey === 'return_refund') {
                $config['is_order_return_refund'] = true;
            }
        } elseif ($pageKey === 'product_detail') {
            $config['has_heading'] = false;
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if (in_array($sectionKey, ['overview', 'product_overview'], true)) {
                $config['is_product_detail_overview'] = true;
            } elseif (in_array($sectionKey, ['detail_labels', 'product_tabs'], true)) {
                $config['is_product_detail_tabs'] = true;
            } elseif ($sectionKey === 'featured_products') {
                $config['is_product_detail_featured'] = true;
            }
        } elseif ($pageKey === 'journal_detail') {
            if ($sectionKey === 'article_header') {
                $config['has_heading'] = false;
                $config['has_tagline'] = false;
                $config['has_button'] = false;
                $config['has_image'] = false;
                $config['is_journal_detail_dynamic'] = true;
                $config['has_share_label'] = true;
            } elseif ($sectionKey === 'related_blogs') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = false;
                $config['has_button'] = true;
                $config['button_label_title'] = 'View All Button Text';
                $config['button_url_title'] = 'View All Link';
                $config['has_image'] = false;
                $config['is_journal_detail_related'] = true;
            } elseif ($sectionKey === 'newsletter_subscription') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Banner Headline';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_email_placeholder'] = true;
                $config['has_button'] = true;
                $config['button_label_title'] = 'Subscribe Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = false;
            }
        } elseif ($pageKey === 'contact') {
            if ($sectionKey === 'hero') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Page Title (e.g. LET\'S CONNECT.)';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Intro Subtitle (Right Side)';
                $config['has_image'] = false;
            } elseif ($sectionKey === 'contact_details') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Banner Heading (e.g. Real people. Thoughtful answers.)';
                $config['has_tagline'] = false;
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Left-Side Banner Photo';
                $config['has_cards'] = false;
                $config['has_contact_info_blocks'] = true;
            } elseif ($sectionKey === 'contact_form') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Form Heading (e.g. Let\'s talk.)';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Form Subtitle';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Submit Button Text (e.g. SEND MESSAGE)';
                $config['button_url_title'] = 'Optional Redirect URL';
                $config['has_contact_form_config'] = true;
            }
        } elseif ($pageKey === 'faq') {
            if ($sectionKey === 'hero') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Headline';
                $config['has_tagline'] = false;
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Right-side Hero Photo';
            } elseif ($sectionKey === 'faq_categories') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Title';
                $config['has_cards'] = true;
                $config['card_has_subtitle'] = false;
                $config['card_has_button'] = false;
                $config['card_has_image'] = false;
                $config['card_has_eyebrow'] = false;
            } else {
                $config['has_heading'] = true;
            }
        } elseif ($pageKey === 'home') {
            if ($sectionKey === 'hero') {
                $config['has_heading'] = false;
                $config['has_split_heading'] = true;
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Action Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Right-side Hero Photo';
            } elseif ($sectionKey === 'featured_collections') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Section Subtitle';
                $config['has_cards'] = false;
                $config['is_home_category_quad'] = true;
            } elseif ($sectionKey === 'effortless_accents') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Left-side Editorial Photo';
            } elseif ($sectionKey === 'featured_products_1') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_button'] = false;
                $config['has_cards'] = false;
                $config['is_home_featured_products'] = true;
            } elseif ($sectionKey === 'distinctly_yours') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = true;
                $config['image_position'] = 'right';
                $config['image_label'] = 'Banner Background Photo';
            } elseif ($sectionKey === 'little_accents') {
                $config['has_eyebrow'] = true;
                $config['eyebrow_label'] = 'Eyebrow Label';
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading';
                $config['has_body'] = true;
                $config['body_label'] = 'Narrative Copy';
                $config['has_button'] = false;
                $config['has_gallery'] = true;
                $config['gallery_max'] = 3;
                $config['gallery_label'] = 'Left-side Collage Photos (Max 3 Images)';
            } elseif ($sectionKey === 'newsletter_subscription') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Banner Headline';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['has_email_placeholder'] = true;
                $config['has_button'] = true;
                $config['button_label_title'] = 'Subscribe Button Text';
                $config['button_url_title'] = 'Button Link';
                $config['has_image'] = true;
                $config['image_position'] = 'left';
                $config['image_label'] = 'Left-side Newsletter Photo';
            }
        } elseif ($pageKey === 'auth_login') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle';
            $config['has_auth_login_fields'] = true;
            $config['has_button'] = true;
            $config['button_label_title'] = 'Login Button Text';
            $config['button_url_title'] = 'Redirect URL';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side Login Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'auth_register') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle';
            $config['has_auth_register_fields'] = true;
            $config['has_button'] = true;
            $config['button_label_title'] = 'Register Button Text';
            $config['button_url_title'] = 'Redirect URL';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side Register Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'auth_reset_password') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle';
            $config['has_auth_reset_password_fields'] = true;
            $config['has_button'] = true;
            $config['button_label_title'] = 'Submit Button Text';
            $config['button_url_title'] = 'Redirect URL';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side Forgot Password Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'auth_otp') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle';
            $config['has_auth_otp_fields'] = true;
            $config['has_button'] = true;
            $config['button_label_title'] = 'Continue Button Text';
            $config['button_url_title'] = 'Redirect URL';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side OTP Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'auth_new_password') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle';
            $config['has_auth_new_password_fields'] = true;
            $config['has_button'] = true;
            $config['button_label_title'] = 'Confirm Button Text';
            $config['button_url_title'] = 'Redirect URL';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side New Password Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'auth_logout_confirm') {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Confirmation Title';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Confirmation Message';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Logout Button Text';
            $config['button_url_title'] = 'Logout Link';
            $config['has_image'] = false;
            $config['has_form_fields'] = false;
        } elseif (str_starts_with($pageKey, 'auth_')) {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Headline';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle / Guidance Message';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Action Button Text';
            $config['has_image'] = true;
            $config['image_position'] = 'right';
            $config['image_label'] = 'Auth Side Banner Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'not_found') {
            $config['has_eyebrow'] = true;
            $config['eyebrow_label'] = 'Error Code (e.g. 404)';
            $config['has_heading'] = true;
            $config['heading_label'] = 'Headline (e.g. Oops! This page slipped away)';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Description Message';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Button Text';
            $config['button_url_title'] = 'Button Link';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Left-side 404 Photo';
            $config['has_form_fields'] = false;
        } elseif ($pageKey === 'search') {
            if ($sectionKey === 'search_hero') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Page Headline (e.g. YOUR EVERYDAY.)';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Search Box Heading (e.g. Search Your Favourites)';
                $config['has_search_bar_placeholder'] = true;
                $config['has_button'] = true;
                $config['button_label_title'] = 'Search Button Text';
                $config['button_url_title'] = 'Search Route';
                $config['has_image'] = false;
            } elseif ($sectionKey === 'featured_products') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Section Heading (e.g. Essential Series)';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle';
                $config['is_search_featured_dynamic'] = true;
                $config['has_image'] = false;
            }
        } elseif (str_ends_with($pageKey, '_empty')) {
            $config['has_heading'] = true;
            $config['heading_label'] = 'Empty State Title';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Helpful Guidance Message';
            $config['has_subline'] = true;
            $config['subline_label'] = 'Additional Guidance Message';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Button Text';
            $config['button_url_title'] = 'Button Link';
            $config['has_image'] = true;
            $config['image_position'] = 'left';
            $config['image_label'] = 'Empty State Graphic / Illustration';
            $config['has_form_fields'] = false;
        } elseif (in_array($pageKey, ['order_return', 'order_cancel'], true)) {
            $config['has_heading'] = true;
            $config['heading_label'] = $pageKey === 'order_return' ? 'Return Page Heading' : 'Cancellation Page Heading';
            $config['has_tagline'] = true;
            $config['tagline_label'] = 'Subtitle / Guidance Message';
            $config['has_body'] = true;
            $config['body_label'] = 'Instructions / Policy Note';
            $config['has_button'] = true;
            $config['button_label_title'] = 'Submit Button Text';
            $config['button_url_title'] = 'Submit / Back Route';
            $config['is_order_return'] = true;
        } elseif ($pageKey === 'cart_checkout') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'cart_header') {
                $config['is_cart_header'] = true;
            } elseif ($sectionKey === 'cart_bag') {
                $config['is_cart_bag'] = true;
            } elseif ($sectionKey === 'cart_checkout_steps') {
                $config['is_cart_checkout_steps'] = true;
            } elseif ($sectionKey === 'cart_summary') {
                $config['is_cart_summary'] = true;
            } else {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Cart & Checkout Heading';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle / Bag Note';
                $config['has_body'] = true;
                $config['body_label'] = 'Checkout Summary / Shipping Note';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Checkout Button Text';
                $config['button_url_title'] = 'Checkout Route';
                $config['is_cart_checkout'] = true;
            }
        } elseif ($pageKey === 'tax_invoice') {
            $config['hidden_fields'] = ['title', 'subtitle', 'content', 'button_label', 'button_link', 'image', 'secondary_image', 'items'];
            if ($sectionKey === 'invoice_header') {
                $config['is_invoice_header'] = true;
                $config['has_heading'] = true;
                $config['heading_label'] = 'Invoice Title';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Invoice Subtitle / Tax Label';
                $config['has_body'] = true;
                $config['body_label'] = 'Invoice Footer / Declaration Note';
            } elseif ($sectionKey === 'invoice_parties') {
                $config['is_invoice_parties'] = true;
            } elseif ($sectionKey === 'invoice_summary') {
                $config['is_invoice_summary'] = true;
            } elseif ($sectionKey === 'invoice_footer') {
                $config['is_invoice_footer'] = true;
            }
        } elseif ($pageKey === 'customer_account') {
            if ($sectionKey === 'header_greeting') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Main Greeting Headline';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle / Welcome Note ({customer_name} supported)';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Primary Button (e.g. LOG OUT)';
                $config['button_url_title'] = 'Primary Button Link';
                $config['has_secondary_button'] = true;
                $config['secondary_button_label_title'] = 'Secondary Button (e.g. UPDATE PASSWORD)';
                $config['secondary_button_url_title'] = 'Secondary Button Link';
            } elseif ($sectionKey === 'profile_card') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Profile Card Title';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Help Note / Question';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Profile Button (e.g. UPDATE PROFILE ↗)';
                $config['button_url_title'] = 'Profile Button Link';
                $config['has_secondary_button'] = true;
                $config['secondary_button_label_title'] = 'Contact Link (e.g. CONTACT US ↗)';
                $config['secondary_button_url_title'] = 'Contact Link URL';
            } elseif ($sectionKey === 'stats_overview') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Stats Overview Title';
                $config['has_cards'] = true;
                $config['card_has_subtitle'] = true;
                $config['card_has_button'] = false;
                $config['card_has_image'] = false;
                $config['card_has_icon'] = false;
            } elseif ($sectionKey === 'latest_order') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Latest Order Card Title';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle / Helper Note';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Header Link (e.g. VIEW ALL ORDERS ↗)';
                $config['button_url_title'] = 'Header Link URL';
                $config['has_item_view_button'] = true;
                $config['item_view_button_label_title'] = 'Order Detail Link (e.g. VIEW ORDER ↗)';
            } elseif ($sectionKey === 'default_address') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Default Address Card Title';
                $config['has_tagline'] = true;
                $config['tagline_label'] = 'Subtitle / Helper Note';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Action Button (e.g. ADDRESS BOOK ↗)';
                $config['button_url_title'] = 'Action Button URL';
            } elseif ($sectionKey === 'security_card') {
                $config['has_heading'] = true;
                $config['heading_label'] = 'Password Card Title';
                $config['has_body'] = true;
                $config['body_label'] = 'Security Advisory / Description';
                $config['has_button'] = true;
                $config['button_label_title'] = 'Action Button (e.g. CHANGE PASSWORD ↗)';
                $config['button_url_title'] = 'Action Button URL';
            }
        } elseif (in_array($pageKey, ['footer', 'header'], true)) {
            $config['has_heading'] = false;
            $config['has_body'] = false;
            $config['has_image'] = false;
        } else {
            $config['has_eyebrow'] = filled($section['tagline'] ?? null) && (str_contains($section['tagline'], 'STORY') || str_contains($section['tagline'], 'SEE IT'));
            $config['has_tagline'] = filled($section['tagline'] ?? null) && ! $config['has_eyebrow'];
            $config['has_body'] = filled($section['body'] ?? null);
            $config['has_button'] = filled($section['button_label'] ?? null);
            $config['has_image'] = filled($section['image_path'] ?? null);
        }

        return $config;
    }

    /** @return list<array<string, mixed>> */
    private function pageSourceSections(string $pageKey): array
    {
        $sourcePath = database_path('seeders/data/source_content.json');

        if (! is_file($sourcePath)) {
            return [];
        }

        $source = json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR);

        if ($pageKey === 'home') {
            return $source['home_sections'] ?? [];
        }

        return $source['site_pages'][$pageKey] ?? [];
    }

    /** @return array{categories: list<string>, grouped_faqs: array<string, list<array<string, mixed>>>} */
    private function faqPreviewData(): array
    {
        if ($this->cachedFaqPreview !== null) {
            return $this->cachedFaqPreview;
        }

        $groupedFaqs = [];

        // 1. Prioritize live data entered in builderState sections
        $sections = $this->builderState['sections'] ?? [];
        $catSection = collect($sections)->firstWhere('section_key', 'faq_categories');
        $cards = $catSection['settings']['cards'] ?? [];

        if (! empty($cards)) {
            foreach ($cards as $card) {
                $catName = $card['title'] ?? $card['label'] ?? null;
                if (! $catName) {
                    continue;
                }
                $questions = [];
                if (! empty($card['questions']) && is_array($card['questions'])) {
                    foreach ($card['questions'] as $q) {
                        if (! empty($q['question'])) {
                            $questions[] = [
                                'question' => $q['question'],
                                'answer' => $q['answer'] ?? '',
                            ];
                        }
                    }
                }
                $groupedFaqs[$catName] = $questions;
            }
        }

        // 2. Fallback to Faq model in DB if builderState has no categories
        if (empty($groupedFaqs)) {
            try {
                $dbFaqs = Faq::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get();
                if ($dbFaqs->isNotEmpty()) {
                    foreach ($dbFaqs as $faq) {
                        $cat = $faq->category ?: 'General';
                        $groupedFaqs[$cat][] = [
                            'question' => $faq->question,
                            'answer' => $faq->answer,
                        ];
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 3. Fallback to the 4 canonical categories if DB is also empty
        if (empty($groupedFaqs)) {
            $groupedFaqs = [
                'Orders & delivery' => [
                    ['question' => 'How can I track my order?', 'answer' => 'Once your order is on its way, we will email you a tracking link. You can also sign in to your account and open Orders to see the latest delivery update. Please allow up to 24 hours for tracking to become active.'],
                    ['question' => 'How long does delivery take?', 'answer' => 'Standard domestic delivery usually takes 3–5 working days. Express delivery options are available at checkout for 1–2 working days.'],
                    ['question' => 'Can I change or cancel my order?', 'answer' => 'You can modify or cancel your order within 2 hours of placing it by visiting your account or contacting customer support immediately.'],
                    ['question' => 'Do you offer international shipping?', 'answer' => 'Yes, we ship to over 60 countries worldwide with secure tracked international courier services.'],
                ],
                'Returns & exchanges' => [
                    ['question' => 'What is your return policy?', 'answer' => 'We offer a 14-day hassle-free return window for unworn items in their original packaging.'],
                    ['question' => 'How do I start a return or exchange?', 'answer' => 'Head to your account Orders page, select the items you wish to return, and generate an instant return label.'],
                    ['question' => 'When will I receive my refund?', 'answer' => 'Refunds are processed within 3–5 business days after our quality team inspects the returned piece.'],
                ],
                'Jewelry & care' => [
                    ['question' => 'How do I care for gold vermeil and silver pieces?', 'answer' => 'Keep your pieces away from direct moisture, perfumes, and harsh chemicals. Store them in the provided soft pouch when not in use.'],
                    ['question' => 'Are your accessories hypoallergenic?', 'answer' => 'Yes, all our pieces are nickel-free, lead-free, and crafted with skin-safe hypoallergenic metals.'],
                    ['question' => 'Do you offer a warranty on accessories?', 'answer' => 'Every order comes with a 1-year warranty covering manufacturing and craftsmanship defects.'],
                ],
                'Gifting & your account' => [
                    ['question' => 'Can I include a gift message or luxury gift box?', 'answer' => 'Complimentary signature gift boxes and personalized handwritten notes can be selected during checkout.'],
                    ['question' => 'How do I reset my password?', 'answer' => 'Click "Forgot Password" on the Sign In page and follow the link sent to your registered email.'],
                    ['question' => 'Do you sell digital gift cards?', 'answer' => 'Yes, digital gift cards from ₹500 to ₹10,000 are delivered instantly via email.'],
                ],
            ];
        }

        return $this->cachedFaqPreview = [
            'categories' => array_keys($groupedFaqs),
            'grouped_faqs' => $groupedFaqs,
        ];
    }

    /** @return array<string, mixed> */
    private function footerPreviewData(): array
    {
        if ($this->cachedFooterPreview !== null) {
            return $this->cachedFooterPreview;
        }
        $sourcePath = database_path('seeders/data/source_content.json');
        $source = is_file($sourcePath)
            ? json_decode(file_get_contents($sourcePath), true, flags: JSON_THROW_ON_ERROR)
            : [];

        $navigation = collect($source['footer']['quick_links'] ?? [])->map(fn (array $link): array => [
            'label' => $link['label'],
            'url' => $link['url'],
            'children' => [],
        ]);

        try {
            $dbNav = NavigationItem::query()->where('location', 'footer')->where('is_active', true)->where('is_visible', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get();
            if ($dbNav->isNotEmpty()) {
                $navigation = $dbNav->map(fn (NavigationItem $item): array => [
                    'label' => $item->label,
                    'url' => $item->url,
                    'children' => [],
                ]);
            }
        } catch (\Throwable) {
            // fallback
        }

        $settings = [];
        try {
            $settings = Setting::query()->whereIn('key', [
                'site_name', 'store_name', 'footer_logo', 'company_name', 'company_address', 'contact_email', 'contact_phone', 'copyright_text',
            ])->where('is_pending', false)->pluck('value', 'key')->all();
        } catch (\Throwable) {
        }

        $footerSection = collect($this->builderState['sections'] ?? [])->firstWhere('section_key', 'description') ?? ($this->builderState['sections'][0] ?? null);
        $brandName = filled($settings['site_name'] ?? null) ? $settings['site_name'] : ($settings['store_name'] ?? 'Accessories');
        $logoUrl = ! empty($settings['footer_logo']) ? $this->imageUrl($settings['footer_logo']) : null;
        $aboutText = filled($footerSection['body'] ?? null) ? $footerSection['body'] : ($source['footer']['copy'] ?? '');
        $companyName = $settings['company_name'] ?? 'Creative Company';
        $companyAddress = $settings['company_address'] ?? '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India';
        $contactEmail = $settings['contact_email'] ?? 'career@accessories.com';
        $contactPhone = $settings['contact_phone'] ?? '+91 80 4567 8900';
        $copyright = $settings['copyright_text'] ?? ('© '.now()->year.' '.$companyName.'. All rights reserved.');

        $policies = collect();
        try {
            $dbPolicies = CmsPage::query()->where('page_type', 'policy')->where('status', 'published')->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', true))->orderBy('id')->get();
            if ($dbPolicies->isNotEmpty()) {
                $policies = $dbPolicies->map(fn (CmsPage $page): array => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                ]);
            }
        } catch (\Throwable) {
            // fallback
        }

        $categoryList = collect();
        try {
            $dbCategories = Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
            if ($dbCategories->isNotEmpty()) {
                $categoryList = $dbCategories->map(fn (Category $cat): array => [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                ])->values();
            }
        } catch (\Throwable) {
            // fallback
        }

        return $this->cachedFooterPreview = [
            'brand_name' => $brandName,
            'company_name' => $companyName,
            'logo_url' => $logoUrl,
            'about_text' => $aboutText,
            'navigation' => $navigation,
            'categories' => $categoryList,
            'policies' => $policies,
            'contact' => [
                'company_name' => $companyName,
                'address' => $companyAddress,
                'email' => $contactEmail,
                'phone' => $contactPhone,
            ],
            'social_links' => [],
            'copyright' => $copyright,
            'management_links' => [
                'Categories' => CategoryResource::getUrl(),
                'Contact, logo and social settings' => StoreSettings::getUrl(),
            ],
        ];
    }

    private function saveContent(string $status): void
    {
        $this->authorizeBuilderAccess();
        abort_unless(in_array($status, ['draft', 'published'], true), 422);

        $page = CmsPage::query()->where('page_key', $this->pageKey)->first();

        if ($this->mediaUpload) {
            $directory = 'content/images';
            $storedPath = $this->mediaUpload->store($directory, 'public');
            $sectionIndex = $this->findSectionIndex($this->selectedSectionId) ?? 0;
            if (isset($this->builderState['sections'][$sectionIndex])) {
                $this->builderState['sections'][$sectionIndex]['image_path'] = $storedPath;
            }
            if ($this->pageKey === 'footer') {
                try {
                    Setting::query()->updateOrCreate(
                        ['key' => 'footer_logo'],
                        ['value' => $storedPath, 'is_pending' => false]
                    );
                } catch (\Throwable) {
                }
            }
            $this->mediaUpload = null;
        }

        $pageData = $this->builderState['page'] ?? [];
        $pageValidated = Validator::make($pageData, [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('cms_pages', 'slug')->ignore($page?->id)],
            'page_type' => ['required', Rule::in(['auth', 'account', 'storefront', 'content', 'policy'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'featured_image_path' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $sections = $this->builderState['sections'] ?? [];
        Validator::make(['sections' => $sections], [
            'sections' => ['array', 'max:50'],
            'sections.*.id' => ['required', 'string', 'uuid', 'distinct'],
            'sections.*.record_id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'sections.*.section_key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*$/', 'distinct'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.heading' => ['nullable', 'string', 'max:255'],
            'sections.*.tagline' => ['nullable', 'string', 'max:255'],
            'sections.*.subline' => ['nullable', 'string', 'max:500'],
            'sections.*.body' => ['nullable', 'string', 'max:50000'],
            'sections.*.button_label' => ['nullable', 'string', 'max:100'],
            'sections.*.button_url' => ['nullable', 'string', 'max:2048'],
            'sections.*.image_path' => ['nullable', 'string', 'max:255'],
            'sections.*.image_alt_text' => ['nullable', 'string', 'max:255'],
            'sections.*.video_path' => ['nullable', 'string', 'max:255'],
            'sections.*.video_url' => ['nullable', 'url', 'max:2048'],
            'sections.*.tags' => ['nullable', 'array', 'max:50'],
            'sections.*.form_fields' => ['nullable', 'array', 'max:30'],
            'sections.*.elements' => ['nullable', 'array', 'max:100'],
            'sections.*.is_active' => ['required', 'boolean'],
        ])->validate();

        $normalizedSections = [];

        foreach (array_values($sections) as $position => $section) {
            $recordId = $section['record_id'] ?? null;

            if ($recordId && ! ContentSection::query()->where('page_key', $this->pageKey)->whereKey($recordId)->exists()) {
                throw (new ModelNotFoundException)->setModel(ContentSection::class, [(string) $recordId]);
            }

            $normalizedSections[] = [
                'data' => $section,
                'position' => $position,
                'elements' => app(SiteContentElementCatalog::class)->normalizeElements($section['elements'] ?? [], $this->pageKey),
                'settings' => $this->normalizeSectionSettings($section['settings'] ?? []),
            ];
        }

        $pageValidated['page_key'] = $this->pageKey;
        $pageValidated['status'] = $status;
        $pageValidated['is_active'] = (bool) $pageValidated['is_active'];
        $pageValidated['published_at'] = $status === 'published' ? ($page?->published_at ?? now()) : $page?->published_at;

        if ($this->pageKey === 'journal') {
            $normalizedSections = $this->syncJournalSectionsForSave($normalizedSections);
        }

        DB::transaction(function () use ($pageValidated, $normalizedSections): void {
            $page = CmsPage::query()->updateOrCreate(['page_key' => $this->pageKey], $pageValidated);

            if ($this->deletedSectionIds !== []) {
                ContentSection::query()
                    ->where('page_key', $this->pageKey)
                    ->whereIn('id', $this->deletedSectionIds)
                    ->delete();
            }

            foreach ($normalizedSections as $item) {
                $sectionData = $item['data'];
                $sectionConfig = $this->getSectionFieldConfig($sectionData);
                $hasFormFields = (bool) ($sectionConfig['has_form_fields'] ?? false);
                $section = ($sectionData['record_id'] ?? null)
                    ? ContentSection::query()->where('page_key', $this->pageKey)->findOrFail($sectionData['record_id'])
                    : new ContentSection;
                $computedHeading = $sectionData['heading'] ?? null;
                if (($sectionConfig['has_split_heading'] ?? false) && is_array($item['settings'])) {
                    $computedHeading = trim(implode(' ', array_filter([
                        $item['settings']['heading_line_1'] ?? '',
                        $item['settings']['heading_line_2'] ?? '',
                        $item['settings']['heading_line_3'] ?? '',
                    ], fn (string $v): bool => trim($v) !== '')));
                }

                $section->fill([
                    'page_key' => $this->pageKey,
                    'section_key' => $sectionData['section_key'],
                    'title' => $sectionData['title'],
                    'heading' => $computedHeading,
                    'tagline' => $sectionData['tagline'] ?? null,
                    'subline' => $sectionData['subline'] ?? null,
                    'body' => $sectionData['body'] ?? null,
                    'button_label' => $sectionData['button_label'] ?? null,
                    'button_url' => $sectionData['button_url'] ?? null,
                    'image_path' => $sectionData['image_path'] ?? null,
                    'image_alt_text' => filled($sectionData['image_alt_text'] ?? null)
                        ? $sectionData['image_alt_text']
                        : ($sectionData['title'] ?? ($sectionData['heading'] ?? null)),
                    'video_path' => $sectionData['video_path'] ?? null,
                    'video_url' => $sectionData['video_url'] ?? null,
                    'tags' => $sectionData['tags'] ?? [],
                    'settings' => $item['settings'],
                    'form_fields' => $hasFormFields ? ($sectionData['form_fields'] ?? []) : [],
                    'elements' => $item['elements'],
                    'is_active' => (bool) $sectionData['is_active'],
                    'sort_order' => $item['position'],
                ])->save();
            }

        });

        $this->clearPageCaches();

        if ($this->pageKey === 'footer') {
            $footerLogo = $normalizedSections[0]['data']['image_path'] ?? null;
            if ($footerLogo) {
                try {
                    Setting::query()->updateOrCreate(
                        ['key' => 'footer_logo'],
                        ['value' => $footerLogo, 'is_pending' => false]
                    );
                } catch (\Throwable) {
                }
            }
        }

        $this->deletedSectionIds = [];
        $this->reloadBuilderState();

        Notification::make()
            ->success()
            ->title($status === 'published' ? 'Page published' : 'Draft saved')
            ->body($this->builderState['page']['title'].' is '.$status.'.')
            ->send();
    }

    private function reloadBuilderState(): void
    {
        $currentSectionKey = null;
        if ($this->selectedSectionId) {
            $currentIdx = $this->findSectionIndex($this->selectedSectionId);
            if ($currentIdx !== null) {
                $currentSectionKey = $this->builderState['sections'][$currentIdx]['section_key'] ?? null;
            }
        }

        $sections = ContentSection::query()
            ->where('page_key', $this->pageKey)
            ->where('section_key', '!=', 'figma_screen_copy')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $builderSections = $sections->map(function (ContentSection $section): array {
            $settings = $section->settings ?? [];
            if ($section->section_key === 'contact_form') {
                $settings['fields'] = $this->normalizeContactFormFields($settings);
            }
            if ($this->pageKey === 'footer') {
                $settings = $this->normalizeFooterSettings($settings);
            }
            if ($this->pageKey === 'header') {
                $settings = $this->normalizeHeaderSettings($settings);
            }
            if ($this->pageKey === 'auth_login') {
                $settings = $this->normalizeAuthLoginSettings($settings);
            }
            if ($this->pageKey === 'auth_register') {
                $settings = $this->normalizeAuthRegisterSettings($settings);
            }
            if ($this->pageKey === 'auth_reset_password') {
                $settings = $this->normalizeAuthResetPasswordSettings($settings);
            }
            if ($this->pageKey === 'auth_otp') {
                $settings = $this->normalizeAuthOtpSettings($settings);
            }
            if ($this->pageKey === 'auth_new_password') {
                $settings = $this->normalizeAuthNewPasswordSettings($settings);
            }
            if ($this->pageKey === 'journal_detail' && $section->section_key === 'related_blogs') {
                $settings = $this->normalizeJournalDetailRelatedSettings($settings);
            }

            return [
                'id' => (string) Str::uuid(),
                'record_id' => $section->id,
                'section_key' => $section->section_key,
                'title' => $section->title,
                'heading' => $section->heading,
                'tagline' => $section->tagline,
                'subline' => $section->subline,
                'body' => $section->body,
                'button_label' => $section->button_label,
                'button_url' => $section->button_url,
                'image_path' => $section->image_path,
                'image_alt_text' => $section->image_alt_text,
                'video_path' => $section->video_path,
                'video_url' => $section->video_url,
                'tags' => $section->tags ?? [],
                'settings' => $settings,
                'form_fields' => $section->form_fields ?? [],
                'elements' => $section->elements ?? [],
                'is_active' => (bool) $section->is_active,
                'sort_order' => (int) $section->sort_order,
            ];
        })->values()->all();

        $this->builderState['sections'] = $builderSections;

        if ($currentSectionKey) {
            $matched = collect($builderSections)->firstWhere('section_key', $currentSectionKey);
            $this->selectedSectionId = $matched['id'] ?? ($builderSections[0]['id'] ?? null);
        } else {
            $this->selectedSectionId = $builderSections[0]['id'] ?? null;
        }

        $this->mediaUpload = null;
    }

    /** @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private function normalizeSectionSettings(array $settings): array
    {
        foreach (['background_color', 'text_color'] as $colorKey) {
            if (isset($settings[$colorKey]) && ! preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $settings[$colorKey])) {
                Validator::make(['settings.'.$colorKey => $settings[$colorKey]], ['settings.'.$colorKey => ['regex:/^#[0-9a-fA-F]{3,8}$/']])->validate();
            }
        }

        Validator::make(['settings' => $settings], [
            'settings.success_message' => ['nullable', 'string', 'max:255'],
            'settings.success_message_variant' => ['nullable', Rule::in(['success'])],
            'settings.source_document' => ['nullable', 'string', 'max:255'],
            'settings.source_paragraphs' => ['nullable', 'array', 'max:100'],
            'settings.features' => ['nullable', 'array', 'max:50'],
            'settings.product_source' => ['nullable', Rule::in(['featured'])],
            'settings.selected_blog_id' => ['nullable', 'integer'],
            'settings.cards' => ['nullable', 'array', 'max:20'],
            'settings.cards.*.title' => ['nullable', 'string', 'max:100'],
            'settings.cards.*.blog_id' => ['nullable', 'integer'],
            'settings.cards.*.category_id' => ['nullable', 'integer'],
            'settings.cards.*.product_id' => ['nullable', 'integer'],
            'settings.cards.*.product_name' => ['nullable', 'string', 'max:255'],
            'settings.cards.*.category' => ['nullable', 'string', 'max:120'],
            'settings.cards.*.label' => ['nullable', 'string', 'max:100'],
            'settings.cards.*.icon' => ['nullable', 'string', 'max:50'],
            'settings.cards.*.eyebrow' => ['nullable', 'string', 'max:100'],
            'settings.cards.*.subtitle' => ['nullable', 'string', 'max:500'],
            'settings.cards.*.tagline' => ['nullable', 'string', 'max:500'],
            'settings.cards.*.description' => ['nullable', 'string', 'max:500'],
            'settings.cards.*.button_label' => ['nullable', 'string', 'max:100'],
            'settings.cards.*.url' => ['nullable', 'string', 'max:2048'],
            'settings.cards.*.image_path' => ['nullable', 'string', 'max:255'],
            'settings.cards.*.image_alt_text' => ['nullable', 'string', 'max:255'],
            'settings.cards.*.questions' => ['nullable', 'array', 'max:50'],
            'settings.cards.*.questions.*.question' => ['nullable', 'string', 'max:255'],
            'settings.cards.*.questions.*.answer' => ['nullable', 'string', 'max:5000'],
            'settings.secondary_button_label' => ['nullable', 'string', 'max:100'],
            'settings.secondary_button_url' => ['nullable', 'string', 'max:2048'],
            'settings.view_order_button_label' => ['nullable', 'string', 'max:100'],
            'settings.email_placeholder' => ['nullable', 'string', 'max:255'],
            'settings.heading_line_1' => ['nullable', 'string', 'max:120'],
            'settings.heading_line_2' => ['nullable', 'string', 'max:120'],
            'settings.heading_line_3' => ['nullable', 'string', 'max:120'],
            'settings.footer_tagline' => ['nullable', 'string', 'max:255'],
            'settings.quick_links_heading' => ['nullable', 'string', 'max:100'],
            'settings.categories_heading' => ['nullable', 'string', 'max:100'],
            'settings.policies_heading' => ['nullable', 'string', 'max:100'],
            'settings.contact_heading' => ['nullable', 'string', 'max:100'],
            'settings.category_ids' => ['nullable', 'array', 'max:50'],
            'settings.category_ids.*' => ['integer'],
            'settings.category_order' => ['nullable', 'array', 'max:50'],
            'settings.category_order.*' => ['integer'],
            'settings.policy_ids' => ['nullable', 'array', 'max:50'],
            'settings.policy_ids.*' => ['integer'],
            'settings.policy_order' => ['nullable', 'array', 'max:50'],
            'settings.policy_order.*' => ['integer'],
            'settings.quick_links' => ['nullable', 'array', 'max:20'],
            'settings.quick_links.*.label' => ['nullable', 'string', 'max:100'],
            'settings.quick_links.*.url' => ['nullable', 'string', 'max:255'],
            'settings.quick_links.*.enabled' => ['nullable', 'boolean'],
            'settings.email_label' => ['nullable', 'string', 'max:100'],
            'settings.password_label' => ['nullable', 'string', 'max:100'],
            'settings.password_placeholder' => ['nullable', 'string', 'max:100'],
            'settings.forgot_password_label' => ['nullable', 'string', 'max:100'],
            'settings.forgot_password_url' => ['nullable', 'string', 'max:255'],
            'settings.register_prompt_text' => ['nullable', 'string', 'max:120'],
            'settings.register_link_text' => ['nullable', 'string', 'max:100'],
            'settings.register_link_url' => ['nullable', 'string', 'max:255'],
            'settings.share_label' => ['nullable', 'string', 'max:100'],
            'settings.card_button_label' => ['nullable', 'string', 'max:100'],
            'settings.max_blogs' => ['nullable', 'integer', 'min:1', 'max:12'],
            'settings.blog_ids' => ['nullable', 'array', 'max:50'],
            'settings.blog_ids.*' => ['integer'],
            'settings.blog_order' => ['nullable', 'array', 'max:50'],
            'settings.blog_order.*' => ['integer'],
            'settings.gallery_images' => ['nullable', 'array', 'max:12'],
            'settings.gallery_images.*.image_path' => ['required', 'string', 'max:255'],
            'settings.gallery_images.*.alt_text' => ['required', 'string', 'max:255'],
            'settings.fields' => ['nullable', 'array', 'max:20'],
            'settings.fields.*.key' => ['nullable', 'string', 'max:50'],
            'settings.fields.*.type' => ['nullable', 'string', 'max:30'],
            'settings.fields.*.label' => ['nullable', 'string', 'max:120'],
            'settings.fields.*.placeholder' => ['nullable', 'string', 'max:500'],
            'settings.fields.*.required' => ['nullable', 'boolean'],
        ])->validate();

        if (! empty($settings['fields']) && is_array($settings['fields'])) {
            $settings['fields'] = $this->normalizeContactFormFields($settings);
            foreach ($settings['fields'] as $field) {
                $fKey = $field['key'] ?? '';
                if ($fKey === 'inquiry') {
                    $settings['inquiry_options'] = $field['placeholder'];
                    $settings['inquiry_required'] = $field['required'];
                } elseif (in_array($fKey, ['name', 'email', 'phone', 'message'], true)) {
                    $settings[$fKey.'_placeholder'] = $field['placeholder'];
                    $settings[$fKey.'_required'] = $field['required'];
                }
            }
        }

        if (isset($settings['css_class']) && ! preg_match('/^[a-zA-Z0-9_ -]{0,120}$/', (string) $settings['css_class'])) {
            Validator::make(['settings.css_class' => $settings['css_class']], ['settings.css_class' => ['regex:/^[a-zA-Z0-9_ -]{0,120}$/']])->validate();
        }

        if (is_array($settings['cards'] ?? null)) {
            $settings['cards'] = array_map(function (array $card): array {
                $title = $card['title'] ?? $card['label'] ?? '';
                $subtitle = $card['subtitle'] ?? $card['tagline'] ?? $card['description'] ?? null;
                $card['title'] = $title;
                $card['subtitle'] = filled($subtitle) ? (string) $subtitle : null;
                unset($card['label'], $card['tagline'], $card['description']);

                if (isset($card['questions']) && is_array($card['questions'])) {
                    $card['questions'] = array_values(array_filter($card['questions'], fn ($q) => ! empty($q['question'] ?? null)));
                }

                return $card;
            }, $settings['cards']);
        }

        return $settings;
    }

    /** @return array<string, mixed>|null */
    private function findElementLocation(string $elementId): ?array
    {
        foreach ($this->builderState['sections'] ?? [] as $sectionIndex => $section) {
            $path = $this->findElementPath($section['elements'] ?? [], $elementId, 'elements');

            if ($path !== null) {
                return ['section' => $sectionIndex, 'path' => $path];
            }
        }

        return null;
    }

    /** @param list<array<string, mixed>> $elements */
    private function findElementPath(array $elements, string $elementId, string $path): ?string
    {
        foreach ($elements as $index => $element) {
            $elementPath = $path.'.'.$index;

            if (($element['id'] ?? null) === $elementId) {
                return $elementPath;
            }

            $childPath = $this->findElementPath($element['children'] ?? [], $elementId, $elementPath.'.children');

            if ($childPath !== null) {
                return $childPath;
            }
        }

        return null;
    }

    private function elementStatePath(array $location, string $suffix): string
    {
        return 'builderState.sections.'.$location['section'].'.'.$location['path'].'.'.$suffix;
    }

    private function setElementProperty(array $location, string $property, mixed $value): void
    {
        data_set($this->builderState['sections'][$location['section']], $location['path'].'.properties.'.$property, $value);
    }

    private function findSectionIndex(?string $sectionId): ?int
    {
        if (! $sectionId) {
            return null;
        }

        $index = collect($this->builderState['sections'] ?? [])->search(fn (array $section): bool => ($section['id'] ?? null) === $sectionId);

        return $index === false ? null : $index;
    }

    private function authorizeBuilderAccess(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /** @param list<array<string, mixed>> $elements */
    private function rekeyElements(array &$elements): void
    {
        foreach ($elements as &$element) {
            $element['id'] = (string) Str::uuid();
            $element['children'] = $element['children'] ?? [];
            $this->rekeyElements($element['children']);
        }
    }

    /** @param array<int, array<string, mixed>> $items */
    private function moveListItem(array &$items, string $sourceId, string $targetId, string $idKey): void
    {
        $sourceIndex = collect($items)->search(fn (array $item): bool => ($item[$idKey] ?? null) === $sourceId);
        $targetIndex = collect($items)->search(fn (array $item): bool => ($item[$idKey] ?? null) === $targetId);
        abort_if($sourceIndex === false || $targetIndex === false, 404);

        $item = $items[$sourceIndex];
        array_splice($items, $sourceIndex, 1);

        if ($sourceIndex < $targetIndex) {
            $targetIndex--;
        }

        array_splice($items, $targetIndex, 0, [$item]);
    }

    /** @return array<string, string> */
    private function filteredElementTypes(SiteContentElementCatalog $catalog): array
    {
        $typeKeys = $catalog->categories()[$this->elementCategory] ?? [];
        $types = array_intersect_key($catalog->types(), array_flip($typeKeys));

        if (trim($this->elementSearch) === '') {
            return $types;
        }

        return array_filter($types, fn (string $label): bool => str_contains(mb_strtolower($label), mb_strtolower(trim($this->elementSearch))));
    }

    public function selectHighlightBlog(int|string|null $blogId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $blogs = $this->publishedBlogs();
        $selectedBlog = $blogId ? $blogs->firstWhere('id', (int) $blogId) : null;

        if (! $selectedBlog) {
            unset($this->builderState['sections'][$sectionIndex]['settings']['selected_blog_id']);

            return;
        }

        $this->applyBlogToHighlightSection($this->builderState['sections'][$sectionIndex], $selectedBlog);
        $this->syncFeaturedStoriesSectionInState($selectedBlog->id, $blogs);
    }

    public function selectHomeSectionBlog(int $cardIndex, int|string|null $blogId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $blogs = $this->publishedBlogs();
        $selectedBlog = $blogId ? $blogs->firstWhere('id', (int) $blogId) : null;

        if (! $selectedBlog) {
            return;
        }

        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? [];
        $existingButton = $cards[$cardIndex]['button_label'] ?? 'EXPLORE';
        $categoryName = $selectedBlog->category?->name ?: 'Style Notes';

        $cards[$cardIndex] = [
            'blog_id' => $selectedBlog->id,
            'eyebrow' => $categoryName,
            'title' => $selectedBlog->title,
            'subtitle' => $selectedBlog->excerpt,
            'button_label' => filled($existingButton) ? $existingButton : 'EXPLORE',
            'url' => '/blog/'.$selectedBlog->slug,
            'image_path' => $selectedBlog->cover_image_path,
            'image_alt_text' => $selectedBlog->cover_image_alt_text ?: $selectedBlog->title,
        ];

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
    }

    public function selectHomeFeaturedCategory(int $slotIndex, int|string|null $categoryId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $category = $categoryId ? Category::query()->where('is_active', true)->find((int) $categoryId) : null;
        if (! $category) {
            return;
        }

        $sampleProduct = Product::query()
            ->with(['primaryImage', 'images'])
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('category_id', $category->id)
                ->orWhereHas('category', fn ($cq) => $cq->where('parent_id', $category->id)))
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->first();

        $productWithDesc = Product::query()
            ->where('status', 'active')
            ->whereNotNull('short_description')
            ->where('short_description', '!=', '')
            ->where(fn ($q) => $q->where('category_id', $category->id)
                ->orWhereHas('category', fn ($cq) => $cq->where('parent_id', $category->id)))
            ->orderBy('id')
            ->first();

        $subtitle = filled($category->description)
            ? (string) $category->description
            : ($productWithDesc?->short_description ?: 'Explore our curated '.$category->name.' collection.');

        $imagePath = $category->image_path
            ?: ($sampleProduct?->primaryImage?->path ?? $sampleProduct?->images->first()?->path);

        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? [];
        $existingButton = $cards[$slotIndex]['button_label'] ?? 'Explore';

        $cards[$slotIndex] = [
            'category_id' => $category->id,
            'title' => $category->name,
            'subtitle' => $subtitle,
            'button_label' => filled($existingButton) ? $existingButton : 'Explore',
            'url' => '/shop?category='.$category->slug,
            'image_path' => $imagePath,
            'image_alt_text' => $category->image_alt_text ?: $category->name,
        ];

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
    }

    public function addHomeFeaturedProduct(int|string|null $productId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $product = $productId ? Product::query()->with(['category', 'primaryImage', 'images'])->where('status', 'active')->where('is_featured', true)->find((int) $productId) : null;
        if (! $product) {
            return;
        }

        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? [];
        $alreadyExists = collect($cards)->contains(fn (array $c): bool => (int) ($c['product_id'] ?? 0) === $product->id);
        if ($alreadyExists) {
            return;
        }

        $price = $product->price_paise
            ? '₹'.number_format(((int) $product->price_paise) / 100, 0)
            : '';

        $cards[] = [
            'product_id' => $product->id,
            'category' => $product->category?->name ?? 'Uncategorized',
            'title' => $product->name,
            'subtitle' => $price,
            'url' => '/product/'.$product->slug,
            'image_path' => $product->primaryImage?->path ?? $product->images->first()?->path,
            'image_alt_text' => $product->name,
            'button_label' => 'Add to bag',
        ];

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
    }

    public function removeHomeCard(int $cardIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? [];
        if (isset($cards[$cardIndex])) {
            unset($cards[$cardIndex]);
            $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
        }
    }

    public function reorderHomeCards(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        $this->authorizeBuilderAccess();
        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? null;
        if (! is_array($cards) || ! isset($cards[$fromIndex], $cards[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($cards, $fromIndex, 1);
        array_splice($cards, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
    }

    public function openCategoryProductModal(int $slotIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $slotCard = $this->builderState['sections'][$sectionIndex]['settings']['cards'][$slotIndex] ?? [];
        $categoryId = $slotCard['category_id'] ?? null;

        if (! $categoryId && ! empty($slotCard['url']) && str_contains((string) $slotCard['url'], 'category=')) {
            $catSlug = trim(Str::before(Str::after((string) $slotCard['url'], 'category='), '&'));
            $categoryId = Category::query()->where('slug', $catSlug)->value('id');
        }

        if (! $categoryId) {
            return;
        }

        $category = Category::query()->find((int) $categoryId);
        $products = Product::query()
            ->with(['primaryImage', 'images'])
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('category_id', (int) $categoryId)
                ->orWhereHas('category', fn ($cq) => $cq->where('parent_id', (int) $categoryId)))
            ->orderBy('name')
            ->get();

        $this->categoryProductModalOpen = true;
        $this->categoryProductModalSlot = $slotIndex;
        $this->categoryProductModalSectionId = $targetId;
        $this->categoryProductModalCategoryName = $category?->name ?? 'Category';
        $this->categoryModalProducts = $products->map(function (Product $p): array {
            $imgPath = $p->primaryImage?->path ?? $p->images->first()?->path;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price_paise ? '₹'.number_format(((int) $p->price_paise) / 100, 0) : '',
                'short_description' => $p->short_description,
                'image_path' => $imgPath,
                'image_url' => $this->imageUrl($imgPath),
            ];
        })->values()->all();
    }

    public function closeCategoryProductModal(): void
    {
        $this->categoryProductModalOpen = false;
        $this->categoryProductModalSlot = null;
        $this->categoryProductModalSectionId = null;
        $this->categoryProductModalCategoryName = '';
        $this->categoryModalProducts = [];
    }

    public function selectCategoryProduct(int $slotIndex, int $productId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);

        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $product = Product::query()->with(['primaryImage', 'images'])->where('status', 'active')->find($productId);
        if (! $product) {
            return;
        }

        $cards = $this->builderState['sections'][$sectionIndex]['settings']['cards'] ?? [];
        if (! isset($cards[$slotIndex])) {
            return;
        }

        $imgPath = $product->primaryImage?->path ?? $product->images->first()?->path;
        $cards[$slotIndex]['product_id'] = $product->id;
        $cards[$slotIndex]['product_name'] = $product->name;
        if ($imgPath) {
            $cards[$slotIndex]['image_path'] = $imgPath;
            $cards[$slotIndex]['image_alt_text'] = $product->name;
        }

        $this->builderState['sections'][$sectionIndex]['settings']['cards'] = array_values($cards);
        $this->closeCategoryProductModal();
    }

    /** @return Collection<int, Blog> */
    private function publishedBlogs(): Collection
    {
        return Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->with('category')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    /** @param array<string, mixed>|null $section
     * @param  Collection<int, Blog>  $blogs
     */
    private function resolveHighlightBlog(?array $section, Collection $blogs): ?Blog
    {
        if (! $section || $blogs->isEmpty()) {
            return null;
        }

        $selectedId = $section['settings']['selected_blog_id'] ?? null;
        if ($selectedId) {
            $matched = $blogs->firstWhere('id', (int) $selectedId);
            if ($matched) {
                return $matched;
            }
        }

        $buttonUrl = (string) ($section['button_url'] ?? '');
        if ($buttonUrl !== '') {
            $slug = trim(Str::afterLast($buttonUrl, '/'));
            $matchedBySlug = $blogs->firstWhere('slug', $slug);
            if ($matchedBySlug) {
                return $matchedBySlug;
            }
        }

        $heading = trim((string) ($section['heading'] ?? ''));
        if ($heading !== '') {
            $matchedByTitle = $blogs->firstWhere('title', $heading);
            if ($matchedByTitle) {
                return $matchedByTitle;
            }
        }

        return $blogs->first();
    }

    /** @param array<string, mixed> $section */
    private function applyBlogToHighlightSection(array &$section, Blog $blog): void
    {
        $categoryName = strtoupper((string) ($blog->category?->name ?: 'STYLE NOTES'));
        $section['settings']['selected_blog_id'] = $blog->id;
        $section['subline'] = 'THE LATEST / '.$categoryName;
        $section['heading'] = $blog->title;
        $section['tagline'] = $blog->excerpt;
        $section['button_label'] = filled($section['button_label'] ?? null) ? $section['button_label'] : 'READ STORY ↗';
        $section['button_url'] = '/blog/'.$blog->slug;
        $section['image_path'] = $blog->cover_image_path;
        $section['image_alt_text'] = $blog->cover_image_alt_text ?: $blog->title;
    }

    /** @param Collection<int, Blog> $blogs */
    private function syncFeaturedStoriesSectionInState(?int $highlightBlogId, Collection $blogs): void
    {
        foreach ($this->builderState['sections'] as &$sec) {
            if (($sec['section_key'] ?? '') !== 'featured_stories') {
                continue;
            }

            $sec['settings']['cards'] = $blogs
                ->when($highlightBlogId !== null, fn ($items) => $items->reject(fn (Blog $b): bool => $b->id === $highlightBlogId))
                ->take(3)
                ->values()
                ->map(fn (Blog $b): array => $this->blogToCard($b))
                ->all();
        }
        unset($sec);
    }

    /** @param list<array<string, mixed>> $normalizedSections
     * @return list<array<string, mixed>>
     */
    private function syncJournalSectionsForSave(array $normalizedSections): array
    {
        $blogs = $this->publishedBlogs();
        if ($blogs->isEmpty()) {
            return $normalizedSections;
        }

        $highlightBlog = null;
        foreach ($normalizedSections as &$item) {
            if (($item['data']['section_key'] ?? '') !== 'top_featured_story') {
                continue;
            }

            $mergedSection = array_merge($item['data'], ['settings' => $item['settings']]);
            $highlightBlog = $this->resolveHighlightBlog($mergedSection, $blogs);
            if ($highlightBlog) {
                $this->applyBlogToHighlightSection($mergedSection, $highlightBlog);
                $item['data']['subline'] = $mergedSection['subline'];
                $item['data']['heading'] = $mergedSection['heading'];
                $item['data']['tagline'] = $mergedSection['tagline'];
                $item['data']['button_label'] = $mergedSection['button_label'];
                $item['data']['button_url'] = $mergedSection['button_url'];
                $item['data']['image_path'] = $mergedSection['image_path'];
                $item['data']['image_alt_text'] = $mergedSection['image_alt_text'];
                $item['settings']['selected_blog_id'] = $highlightBlog->id;
            }
        }
        unset($item);

        $highlightId = $highlightBlog?->id;
        foreach ($normalizedSections as &$item) {
            if (($item['data']['section_key'] ?? '') !== 'featured_stories') {
                continue;
            }

            $item['settings']['cards'] = $blogs
                ->when($highlightId !== null, fn ($items) => $items->reject(fn (Blog $b): bool => $b->id === $highlightId))
                ->take(3)
                ->values()
                ->map(fn (Blog $b): array => $this->blogToCard($b))
                ->all();
        }
        unset($item);

        return $normalizedSections;
    }

    /** @return array<string, mixed> */
    private function blogToCard(Blog $blog): array
    {
        $categoryName = strtoupper((string) ($blog->category?->name ?: 'STYLE NOTES'));
        $readTime = $blog->reading_time_minutes ? ' • '.$blog->reading_time_minutes.' MIN READ' : '';

        return [
            'eyebrow' => $categoryName.$readTime,
            'title' => $blog->title,
            'subtitle' => $blog->excerpt,
            'button_label' => 'READ STORY ↗',
            'url' => '/blog/'.$blog->slug,
            'image_path' => $blog->cover_image_path,
            'image_alt_text' => $blog->cover_image_alt_text ?: $blog->title,
        ];
    }

    public function reorderContactFormFields(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        $fields = $this->builderState['sections'][$sectionIndex]['settings']['fields'] ?? null;
        if (! is_array($fields) || ! isset($fields[$fromIndex], $fields[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($fields, $fromIndex, 1);
        array_splice($fields, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings']['fields'] = array_values($fields);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<int, array{key: string, type: string, label: string, placeholder: string, required: bool}>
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

        $existingFields = $settings['fields'] ?? null;
        if (is_array($existingFields) && $existingFields !== []) {
            $normalized = [];
            foreach ($existingFields as $idx => $field) {
                if (! is_array($field)) {
                    continue;
                }
                $key = (string) ($field['key'] ?? 'field_'.$idx);
                $def = $defaults[$key] ?? ['type' => 'text', 'label' => 'Field '.($idx + 1), 'placeholder' => '', 'required' => false];
                $normalized[] = [
                    'key' => $key,
                    'type' => (string) ($field['type'] ?? $def['type']),
                    'label' => trim((string) ($field['label'] ?? $def['label'])) !== '' ? (string) $field['label'] : $def['label'],
                    'placeholder' => (string) ($field['placeholder'] ?? $def['placeholder']),
                    'required' => (bool) ($field['required'] ?? $def['required']),
                ];
            }

            if ($normalized !== []) {
                return $normalized;
            }
        }

        return [
            [
                'key' => 'name',
                'type' => 'text',
                'label' => 'Full Name',
                'placeholder' => filled($settings['name_placeholder'] ?? null) ? (string) $settings['name_placeholder'] : $defaults['name']['placeholder'],
                'required' => (bool) ($settings['name_required'] ?? true),
            ],
            [
                'key' => 'email',
                'type' => 'email',
                'label' => 'Email Address',
                'placeholder' => filled($settings['email_placeholder'] ?? null) ? (string) $settings['email_placeholder'] : $defaults['email']['placeholder'],
                'required' => (bool) ($settings['email_required'] ?? true),
            ],
            [
                'key' => 'inquiry',
                'type' => 'select',
                'label' => 'How Can We Help?',
                'placeholder' => filled($settings['inquiry_options'] ?? null) ? (string) $settings['inquiry_options'] : $defaults['inquiry']['placeholder'],
                'required' => (bool) ($settings['inquiry_required'] ?? true),
            ],
            [
                'key' => 'phone',
                'type' => 'tel',
                'label' => 'Phone Number',
                'placeholder' => filled($settings['phone_placeholder'] ?? null) ? (string) $settings['phone_placeholder'] : $defaults['phone']['placeholder'],
                'required' => (bool) ($settings['phone_required'] ?? false),
            ],
            [
                'key' => 'message',
                'type' => 'textarea',
                'label' => 'Your Message',
                'placeholder' => filled($settings['message_placeholder'] ?? null) ? (string) $settings['message_placeholder'] : $defaults['message']['placeholder'],
                'required' => (bool) ($settings['message_required'] ?? true),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeFooterSettings(array $settings): array
    {
        $allCategoryIds = Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $allPolicyIds = CmsPage::query()->where('page_type', 'policy')->where('status', 'published')->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', true))->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        $catOrder = array_values(array_unique(array_merge(
            array_values(array_intersect(array_map('intval', $settings['category_order'] ?? []), $allCategoryIds)),
            $allCategoryIds
        )));
        $polOrder = array_values(array_unique(array_merge(
            array_values(array_intersect(array_map('intval', $settings['policy_order'] ?? []), $allPolicyIds)),
            $allPolicyIds
        )));

        $settings['category_order'] = $catOrder;
        $settings['policy_order'] = $polOrder;
        $settings['category_ids'] = isset($settings['category_ids']) && is_array($settings['category_ids'])
            ? array_values(array_map('intval', $settings['category_ids']))
            : $allCategoryIds;
        $settings['policy_ids'] = isset($settings['policy_ids']) && is_array($settings['policy_ids'])
            ? array_values(array_map('intval', $settings['policy_ids']))
            : $allPolicyIds;

        if (empty($settings['quick_links']) || ! is_array($settings['quick_links'])) {
            $dbNav = NavigationItem::query()->where('location', 'footer')->where('is_active', true)->where('is_visible', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get();
            if ($dbNav->count() > 1) {
                $settings['quick_links'] = $dbNav->map(fn (NavigationItem $item): array => [
                    'label' => $item->label,
                    'url' => $item->url,
                    'enabled' => true,
                ])->values()->all();
            } else {
                $settings['quick_links'] = [
                    ['label' => 'Shop', 'url' => '/shop', 'enabled' => true],
                    ['label' => 'About Us', 'url' => '/about', 'enabled' => true],
                    ['label' => 'Journal', 'url' => '/journal', 'enabled' => true],
                    ['label' => 'FAQ', 'url' => '/faq', 'enabled' => true],
                    ['label' => 'Contact Us', 'url' => '/contact', 'enabled' => true],
                ];
            }
        }

        $settings['footer_tagline'] ??= '';
        $settings['quick_links_heading'] ??= 'Quick Links';
        $settings['categories_heading'] ??= 'Categories';
        $settings['policies_heading'] ??= 'Policies';
        $settings['contact_heading'] ??= 'Contact';

        return $settings;
    }

    public function toggleFooterItem(string $key, int $id, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        if (! in_array($key, ['category_ids', 'policy_ids'], true)) {
            return;
        }
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $current = array_map('intval', $this->builderState['sections'][$sectionIndex]['settings'][$key] ?? []);
        if (in_array($id, $current, true)) {
            $current = array_values(array_diff($current, [$id]));
        } else {
            $current[] = $id;
        }

        $this->builderState['sections'][$sectionIndex]['settings'][$key] = array_values($current);
    }

    public function addFooterQuickLink(?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $this->builderState['sections'][$sectionIndex]['settings']['quick_links'] ??= [];
        $this->builderState['sections'][$sectionIndex]['settings']['quick_links'][] = [
            'label' => 'New Link',
            'url' => '/',
            'enabled' => true,
        ];
    }

    public function removeFooterQuickLink(int $linkIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $links = $this->builderState['sections'][$sectionIndex]['settings']['quick_links'] ?? [];
        if (isset($links[$linkIndex])) {
            unset($links[$linkIndex]);
            $this->builderState['sections'][$sectionIndex]['settings']['quick_links'] = array_values($links);
        }
    }

    public function reorderFooterList(int $sectionIndex, string $listKey, int $fromIndex, int $toIndex): void
    {
        $this->authorizeBuilderAccess();
        if (! in_array($listKey, ['quick_links', 'category_order', 'policy_order'], true)) {
            return;
        }
        $items = $this->builderState['sections'][$sectionIndex]['settings'][$listKey] ?? null;
        if (! is_array($items) || ! isset($items[$fromIndex], $items[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($items, $fromIndex, 1);
        array_splice($items, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings'][$listKey] = array_values($items);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeAuthLoginSettings(array $settings): array
    {
        $defaults = [
            'email_label' => 'EMAIL ADDRESS',
            'email_placeholder' => 'you@example.com',
            'password_label' => 'PASSWORD',
            'password_placeholder' => '••••••••••••',
            'forgot_password_label' => 'Forgot Password?',
            'forgot_password_url' => '/forgot-password',
            'register_prompt_text' => "DON'T HAVE AN ACCOUNT?",
            'register_link_text' => 'REGISTER',
            'register_link_url' => '/register',
        ];

        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k]) || trim((string) $settings[$k]) === '') {
                $settings[$k] = $v;
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeAuthRegisterSettings(array $settings): array
    {
        $defaults = [
            'name_label' => 'NAME',
            'name_placeholder' => 'Enter your name',
            'email_label' => 'EMAIL ADDRESS',
            'email_placeholder' => 'you@example.com',
            'password_label' => 'PASSWORD',
            'password_placeholder' => '••••••••••',
            'confirm_password_label' => 'CONFIRM PASSWORD',
            'confirm_password_placeholder' => '••••••••••',
            'terms_label' => 'I agree to Terms & Conditions',
            'terms_url' => '/terms-and-conditions',
            'login_prompt_text' => 'ALREADY HAVE AN ACCOUNT?',
            'login_link_text' => 'LOGIN',
            'login_link_url' => '/login',
        ];

        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k]) || trim((string) $settings[$k]) === '') {
                $settings[$k] = $v;
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeAuthResetPasswordSettings(array $settings): array
    {
        $defaults = [
            'email_label' => 'EMAIL ID',
            'email_placeholder' => 'Enter your Email ID',
            'resend_otp_label' => 'Resend OTP',
        ];

        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k]) || trim((string) $settings[$k]) === '') {
                $settings[$k] = $v;
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeAuthOtpSettings(array $settings): array
    {
        if (! isset($settings['otp_length']) || (int) $settings['otp_length'] < 1) {
            $settings['otp_length'] = 4;
        } else {
            $settings['otp_length'] = (int) $settings['otp_length'];
        }

        if (! isset($settings['resend_otp_label']) || trim((string) $settings['resend_otp_label']) === '') {
            $settings['resend_otp_label'] = 'Resend OTP';
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeAuthNewPasswordSettings(array $settings): array
    {
        $defaults = [
            'new_password_label' => 'NEW PASSWORD',
            'new_password_placeholder' => '••••••••••••',
            'confirm_password_label' => 'CONFIRM PASSWORD',
            'confirm_password_placeholder' => '••••••••••••',
        ];

        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k]) || trim((string) $settings[$k]) === '') {
                $settings[$k] = $v;
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeJournalDetailRelatedSettings(array $settings): array
    {
        $allBlogIds = Blog::query()
            ->whereIn('status', ['published', 'active'])
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $blogOrder = array_values(array_unique(array_merge(
            array_values(array_intersect(array_map('intval', $settings['blog_order'] ?? []), $allBlogIds)),
            $allBlogIds
        )));

        $settings['blog_order'] = $blogOrder;
        $settings['blog_ids'] = isset($settings['blog_ids']) && is_array($settings['blog_ids']) && $settings['blog_ids'] !== []
            ? array_values(array_map('intval', $settings['blog_ids']))
            : array_slice($allBlogIds, 0, 3);
        $settings['max_blogs'] = max(1, (int) ($settings['max_blogs'] ?? 3));
        $settings['card_button_label'] = filled($settings['card_button_label'] ?? null) ? (string) $settings['card_button_label'] : 'Read story';

        return $settings;
    }

    public function toggleJournalDetailBlog(int $blogId, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId);
        if ($sectionIndex === null || ! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $current = array_map('intval', $this->builderState['sections'][$sectionIndex]['settings']['blog_ids'] ?? []);
        if (in_array($blogId, $current, true)) {
            $current = array_values(array_diff($current, [$blogId]));
        } else {
            $current[] = $blogId;
        }

        $this->builderState['sections'][$sectionIndex]['settings']['blog_ids'] = array_values($current);
    }

    public function reorderJournalDetailBlogs(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        $this->authorizeBuilderAccess();
        $items = $this->builderState['sections'][$sectionIndex]['settings']['blog_order'] ?? null;
        if (! is_array($items) || ! isset($items[$fromIndex], $items[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($items, $fromIndex, 1);
        array_splice($items, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings']['blog_order'] = array_values($items);
    }

    public function uploadFooterContactIcon(string $iconKey, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        if (! in_array($iconKey, ['company_icon', 'address_icon', 'email_icon', 'phone_icon'], true)) {
            return;
        }

        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $upload = $this->footerContactIconUploads[$iconKey] ?? null;
        if (! $upload) {
            Notification::make()
                ->title('No icon selected')
                ->body('Please choose an SVG/icon file before clicking Upload.')
                ->warning()
                ->send();

            return;
        }

        try {
            Validator::make(['icon' => $upload], [
                'icon' => ['required', 'file', 'mimes:svg,png,webp,jpg,jpeg', 'max:2048'],
            ])->validate();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Icon upload failed')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $storedPath = $upload->store('content/icons', 'public');
        $this->builderState['sections'][$sectionIndex]['settings'][$iconKey] = $storedPath;
        unset($this->footerContactIconUploads[$iconKey]);

        $recordId = $this->builderState['sections'][$sectionIndex]['record_id'] ?? null;
        if ($recordId && ($sectionModel = ContentSection::query()->find($recordId))) {
            $sectionModel->update(['settings' => $this->builderState['sections'][$sectionIndex]['settings']]);
            $this->clearPageCaches();
        }

        Notification::make()
            ->title('Icon uploaded')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    private function headerPreviewData(): array
    {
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

        return [
            'brand_name' => $brandName,
            'logo_url' => filled($logoPath) ? $this->imageUrl((string) $logoPath) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function normalizeHeaderSettings(array $settings): array
    {
        $defaultScroll = ['BAGS', 'JEWELLERY', 'WATCHES', 'SUNGLASSES', 'SCARVES'];
        $scrollTexts = array_values(is_array($settings['scroll_texts'] ?? null) ? $settings['scroll_texts'] : []);
        for ($i = 0; $i < 5; $i++) {
            $scrollTexts[$i] = isset($scrollTexts[$i]) && trim((string) $scrollTexts[$i]) !== ''
                ? trim((string) $scrollTexts[$i])
                : $defaultScroll[$i];
        }
        $settings['scroll_texts'] = array_slice($scrollTexts, 0, 5);

        $defaultMenus = [
            ['label' => 'HOME', 'url' => '/', 'enabled' => true],
            ['label' => 'SHOP', 'url' => '/shop', 'enabled' => true],
            ['label' => 'ABOUT', 'url' => '/about', 'enabled' => true],
            ['label' => 'JOURNAL', 'url' => '/journal', 'enabled' => true],
            ['label' => 'FAQ', 'url' => '/faq', 'enabled' => true],
            ['label' => 'CONTACT', 'url' => '/contact', 'enabled' => true],
        ];
        $menuItems = is_array($settings['menu_items'] ?? null) && $settings['menu_items'] !== []
            ? array_values($settings['menu_items'])
            : $defaultMenus;

        $settings['menu_items'] = array_map(fn (mixed $item): array => [
            'label' => trim((string) ($item['label'] ?? '')),
            'url' => trim((string) ($item['url'] ?? '/')),
            'enabled' => (bool) ($item['enabled'] ?? true),
        ], $menuItems);

        $settings['show_search'] = (bool) ($settings['show_search'] ?? true);
        $settings['show_account'] = (bool) ($settings['show_account'] ?? true);
        $settings['show_wishlist'] = (bool) ($settings['show_wishlist'] ?? true);
        $settings['show_cart'] = (bool) ($settings['show_cart'] ?? true);

        return $settings;
    }

    public function addHeaderMenuItem(?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        $items = $this->builderState['sections'][$sectionIndex]['settings']['menu_items'] ?? [];
        $items[] = ['label' => 'New Menu', 'url' => '/shop', 'enabled' => true];
        $this->builderState['sections'][$sectionIndex]['settings']['menu_items'] = array_values($items);
    }

    public function removeHeaderMenuItem(int $itemIndex, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex]['settings']['menu_items'][$itemIndex])) {
            return;
        }

        unset($this->builderState['sections'][$sectionIndex]['settings']['menu_items'][$itemIndex]);
        $this->builderState['sections'][$sectionIndex]['settings']['menu_items'] = array_values(
            $this->builderState['sections'][$sectionIndex]['settings']['menu_items']
        );
    }

    public function reorderHeaderMenuItems(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        $this->authorizeBuilderAccess();
        $items = $this->builderState['sections'][$sectionIndex]['settings']['menu_items'] ?? null;
        if (! is_array($items) || ! isset($items[$fromIndex], $items[$toIndex]) || $fromIndex === $toIndex) {
            return;
        }

        $moved = array_splice($items, $fromIndex, 1);
        array_splice($items, $toIndex, 0, $moved);

        $this->builderState['sections'][$sectionIndex]['settings']['menu_items'] = array_values($items);
    }

    public function removeFooterContactIcon(string $iconKey, ?string $sectionId = null): void
    {
        $this->authorizeBuilderAccess();
        if (! in_array($iconKey, ['company_icon', 'address_icon', 'email_icon', 'phone_icon'], true)) {
            return;
        }

        $targetId = $sectionId ?: $this->selectedSectionId;
        $sectionIndex = $this->findSectionIndex($targetId) ?? 0;
        if (! isset($this->builderState['sections'][$sectionIndex])) {
            return;
        }

        unset($this->builderState['sections'][$sectionIndex]['settings'][$iconKey]);

        $recordId = $this->builderState['sections'][$sectionIndex]['record_id'] ?? null;
        if ($recordId && ($sectionModel = ContentSection::query()->find($recordId))) {
            $sectionModel->update(['settings' => $this->builderState['sections'][$sectionIndex]['settings']]);
            $this->clearPageCaches();
        }
    }

    private function clearPageCaches(): void
    {
        Cache::forget('site_home_payload');
        Cache::forget('site_home_payload_v2');
        Cache::forget('site_about_payload');
        Cache::forget('site_faqs_payload');
        Cache::forget('site_faq_page_payload');
        Cache::forget('site_content_faq_payload');
        Cache::forget('site_auth_pages_payload');
        Cache::forget('site_branding_payload');
        Cache::forget('site_sections_'.$this->pageKey);
        Cache::forget('site_sections_v2_'.$this->pageKey);
        Cache::forget('cms:page:sections:'.$this->pageKey);
        Cache::forget('cms:page:sections:v2:'.$this->pageKey);
        Cache::forget('cms:page:status:'.$this->pageKey);
        Cache::forget('site_footer_payload');
        Cache::forget('site_navigation_footer_payload');
        Cache::forget('site_header_payload');
        Cache::forget('site_navigation_header_payload');
    }
}
