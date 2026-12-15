<?php

namespace App\Http\Controllers\Api;

use App\Actions\SendNewsletterCampaign;
use App\Http\Controllers\Controller;
use App\Mail\ContactMessageReply;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\ContentSection;
use App\Models\EmailTemplate;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\NavigationItem;
use App\Models\NewsletterSubscriber;
use App\Models\ProductAttribute;
use App\Models\Setting;
use App\Models\Tax;
use App\Services\SiteContentElementCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminContentApiController extends Controller
{
    /** @var array<string, class-string<Model>> */
    private const MODELS = [
        'journal-categories' => BlogCategory::class,
        'journals' => Blog::class,
        'cms-pages' => CmsPage::class,
        'navigation-items' => NavigationItem::class,
        'site-content' => ContentSection::class,
        'faq-categories' => FaqCategory::class,
        'faqs' => Faq::class,
        'contact-messages' => ContactMessage::class,
        'newsletter-subscriptions' => NewsletterSubscriber::class,
        'product-attributes' => ProductAttribute::class,
        'taxes' => Tax::class,
        'email-templates' => EmailTemplate::class,
    ];

    /** @var array<string, string> */
    private const PERMISSIONS = [
        'journal-categories' => 'journal_categories.manage',
        'journals' => 'blogs.manage',
        'cms-pages' => 'cms_pages.manage',
        'navigation-items' => 'content_sections.manage',
        'site-content' => 'content_sections.manage',
        'faq-categories' => 'faq_categories.manage',
        'faqs' => 'faqs.manage',
        'contact-messages' => 'contact_messages.manage',
        'newsletter-subscriptions' => 'newsletter_subscribers.manage',
        'product-attributes' => 'product_attributes.manage',
        'taxes' => 'taxes.manage',
        'email-templates' => 'email_templates.manage',
    ];

    /** @var array<string, list<string>> */
    private const SEARCH_FIELDS = [
        'journal-categories' => ['name', 'slug'],
        'journals' => ['title', 'slug', 'excerpt', 'body', 'author_name'],
        'cms-pages' => ['title', 'slug', 'body'],
        'navigation-items' => ['label', 'url', 'location'],
        'site-content' => ['page_key', 'section_key', 'title', 'heading', 'body', 'image_alt_text'],
        'faq-categories' => ['name', 'slug'],
        'faqs' => ['category', 'question', 'answer'],
        'contact-messages' => ['name', 'email', 'phone', 'subject', 'message'],
        'newsletter-subscriptions' => ['email'],
        'product-attributes' => ['name', 'slug', 'type'],
        'taxes' => ['name'],
        'email-templates' => ['name', 'key', 'subject'],
    ];

    public function index(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);

        foreach ($request->query->all() as $key => $val) {
            if (is_string($val) && str_starts_with($val, '{{') && str_ends_with($val, '}}')) {
                $request->query->remove($key);
            }
        }

        $statusOptions = match ($resource) {
            'journals' => ['active', 'inactive', 'draft', 'published'],
            'cms-pages' => ['draft', 'published'],
            'faqs' => ['active', 'inactive', 'draft', 'published', 'unpublished'],
            'contact-messages' => ['unread', 'read', 'replied'],
            'newsletter-subscriptions' => ['subscribed', 'unsubscribed'],
            'journal-categories', 'faq-categories' => ['active', 'inactive', 'published', 'draft'],
            'product-attributes', 'taxes', 'email-templates' => ['active', 'inactive'],
            default => [],
        };
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in($statusOptions)],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'page_key' => ['nullable', 'string', Rule::in(array_keys(ContentSection::pageOptions()))],
            'is_active' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string', Rule::in(['text', 'number', 'select', 'color'])],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'updated_from' => ['nullable', 'date'],
            'updated_until' => ['nullable', 'date', 'after_or_equal:updated_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $modelClass = self::MODELS[$resource];
        $query = $modelClass::query();

        if ($resource === 'journals') {
            $query->with('category');
        }

        if ($resource === 'journal-categories') {
            $query->withCount('blogs');
        }

        if ($resource === 'faq-categories') {
            $query->withCount('faqs');
        }

        if ($resource === 'faqs') {
            $query->with('categoryRecord');
        }

        $search = $filters['q'] ?? $filters['search'] ?? null;

        if ($search !== null) {
            $fields = self::SEARCH_FIELDS[$resource];
            $query->where(function (Builder $nestedQuery) use ($fields, $search): void {
                foreach ($fields as $field) {
                    $nestedQuery->orWhere($field, 'like', '%'.$search.'%');
                }
            });
        }

        $this->applyFilters($query, $resource, $filters);
        if (in_array($resource, ['faq-categories', 'faqs', 'journal-categories', 'site-content'], true)) {
            $query->orderBy('sort_order')->orderBy('id');
        } else {
            $query->orderByDesc('id');
        }
        $records = $query->paginate((int) ($filters['per_page'] ?? 15));

        return $this->success('Records retrieved successfully.', [
            'items' => $records->getCollection()->map(fn (Model $record): array => $this->serialize($record, $resource))->values(),
            'pagination' => [
                'current_page' => $records->currentPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'last_page' => $records->lastPage(),
            ],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        $record = $this->findRecord($request, $resource);

        return $this->success('Record retrieved successfully.', $this->serialize($record, $resource));
    }

    public function store(Request $request, SiteContentElementCatalog $elements): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        $data = Validator::make($request->all(), $this->rules($resource))->validate();
        $data = $this->storeMedia($request, $resource, $data);

        if ($resource === 'site-content' && array_key_exists('elements', $data)) {
            $data['elements'] = $elements->normalizeElements($data['elements'] ?? [], (string) $data['page_key']);
        }

        if ($resource === 'newsletter-subscriptions') {
            $data['subscribed_at'] ??= now();
        }

        if ($resource === 'faqs' && array_key_exists('status', $data)) {
            $data['is_published'] = in_array(strtolower((string) $data['status']), ['active', 'published'], true);
            unset($data['status']);
        }

        if ($resource === 'journals' && array_key_exists('short_description', $data)) {
            $data['excerpt'] ??= $data['short_description'];
            unset($data['short_description']);
        }

        if (in_array($resource, ['journals', 'cms-pages'], true) && in_array(strtolower((string) ($data['status'] ?? '')), ['published', 'active'], true)) {
            $data['published_at'] ??= now();
        }

        $modelClass = self::MODELS[$resource];
        $record = $modelClass::query()->create($data);
        if ($resource === 'faq-categories') {
            $record->loadCount('faqs');
        } elseif ($resource === 'journal-categories') {
            $record->loadCount('blogs');
        }
        $this->invalidateCmsPageCacheFor($record, $resource);

        return $this->success('Record created successfully.', $this->serialize($record, $resource), 201);
    }

    public function update(Request $request, SiteContentElementCatalog $elements): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        $record = $this->findRecord($request, $resource);
        $data = Validator::make($request->all(), $this->rules($resource, $record, partial: true))->validate();
        $data = $this->storeMedia($request, $resource, $data, $record);

        if ($resource === 'site-content' && array_key_exists('elements', $data)) {
            $data['elements'] = $elements->normalizeElements($data['elements'] ?? [], (string) $record->page_key);
        }

        if ($resource === 'faqs' && array_key_exists('status', $data)) {
            $data['is_published'] = in_array(strtolower((string) $data['status']), ['active', 'published'], true);
            unset($data['status']);
        }

        if ($resource === 'journals' && array_key_exists('short_description', $data)) {
            $data['excerpt'] = $data['short_description'];
            unset($data['short_description']);
        }

        if (in_array($resource, ['journals', 'cms-pages'], true) && in_array(strtolower((string) ($data['status'] ?? '')), ['published', 'active'], true)) {
            $data['published_at'] ??= $record->published_at ?? now();
        }

        $record->update($data);
        $record->refresh();
        if ($resource === 'faq-categories') {
            $record->loadCount('faqs');
        } elseif ($resource === 'journal-categories') {
            $record->loadCount('blogs');
        }
        $this->invalidateCmsPageCacheFor($record, $resource);

        return $this->success('Record updated successfully.', $this->serialize($record, $resource));
    }

    public function destroy(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        $record = $this->findRecord($request, $resource);

        if ($resource === 'cms-pages' && $record->page_key !== null) {
            return $this->error('System page records cannot be deleted. Unpublish or deactivate the page instead.', 409);
        }

        if ($resource === 'journal-categories' && $record->blogs()->withTrashed()->exists()) {
            return $this->error('This category still has journals and cannot be deleted.', 409);
        }

        if ($resource === 'faq-categories' && $record->faqs()->exists()) {
            return $this->error('This category still has FAQs and cannot be deleted.', 409);
        }

        if (! ($record instanceof Blog)) {
            $this->deleteMedia($record, $resource);
        }

        $this->invalidateCmsPageCacheFor($record, $resource);
        $record->delete();

        return $this->success('Record deleted successfully.', null);
    }

    public function publish(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        abort_unless(in_array($resource, ['journals', 'cms-pages', 'faqs'], true), 404);
        $record = $this->findRecord($request, $resource);

        $record->update(match ($resource) {
            'journals', 'cms-pages' => [
                'status' => 'published',
                'published_at' => $record->published_at ?? now(),
                ...($resource === 'cms-pages' ? ['is_active' => true] : []),
            ],
            'faqs' => ['is_published' => true],
        });
        $this->invalidateCmsPageCacheFor($record, $resource);

        return $this->success('Record published successfully.', $this->serialize($record->refresh(), $resource));
    }

    public function unpublish(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        abort_unless(in_array($resource, ['journals', 'cms-pages', 'faqs'], true), 404);
        $record = $this->findRecord($request, $resource);

        $record->update(match ($resource) {
            'journals', 'cms-pages' => ['status' => 'draft'],
            'faqs' => ['is_published' => false],
        });
        $this->invalidateCmsPageCacheFor($record, $resource);

        return $this->success('Record unpublished successfully.', $this->serialize($record->refresh(), $resource));
    }

    public function status(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $this->authorizeResource($request, $resource);
        $record = $this->findRecord($request, $resource);
        $field = match ($resource) {
            'site-content' => 'is_active',
            'contact-messages' => 'status',
            'newsletter-subscriptions' => 'status',
            default => abort(404),
        };
        $allowed = match ($resource) {
            'contact-messages' => ['unread', 'read', 'replied'],
            'newsletter-subscriptions' => ['subscribed', 'unsubscribed'],
            default => null,
        };
        $rules = $resource === 'site-content'
            ? ['is_active' => ['required', 'boolean']]
            : ['status' => ['required', 'string', Rule::in($allowed ?? [])]];
        $data = Validator::make($request->all(), $rules)->validate();

        if ($resource === 'newsletter-subscriptions') {
            $record->update($data['status'] === 'subscribed'
                ? ['unsubscribed_at' => null, 'subscribed_at' => $record->subscribed_at ?? now()]
                : ['unsubscribed_at' => now()]);
        } else {
            $record->update([$field => $data[$field]]);
        }

        $this->invalidateCmsPageCacheFor($record, $resource);

        return $this->success('Status updated successfully.', $this->serialize($record->refresh(), $resource));
    }

    public function bulkStatus(Request $request): JsonResponse
    {
        $this->authorizeResource($request, 'newsletter-subscriptions');
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:newsletter_subscribers,id'],
            'status' => ['required', 'string', Rule::in(['subscribed', 'unsubscribed'])],
        ]);
        $records = NewsletterSubscriber::query()->whereIn('id', $data['ids'])->get();
        $records->each(fn (NewsletterSubscriber $record) => $record->update($data['status'] === 'subscribed'
            ? ['unsubscribed_at' => null, 'subscribed_at' => $record->subscribed_at ?? now()]
            : ['unsubscribed_at' => now()]));

        return $this->success('Subscriber statuses updated successfully.', [
            'status' => $data['status'],
            'updated_count' => $records->count(),
        ]);
    }

    public function sendNewsletter(Request $request, SendNewsletterCampaign $sendNewsletterCampaign): JsonResponse
    {
        $this->authorizeResource($request, 'newsletter-subscriptions');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        try {
            $result = $sendNewsletterCampaign->handle($data['title'], $data['content']);
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('The newsletter could not be sent. Please try again later.', 502);
        }

        if ($result['total'] > 0 && $result['sent'] === 0 && $result['failed'] > 0) {
            return $this->error('The newsletter could not be sent. Please try again later.', 502);
        }

        return $this->success('Newsletter sent successfully.', [
            'sent_count' => $result['sent'],
            'failed_count' => $result['failed'],
            'total' => $result['total'],
        ]);
    }

    public function reply(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        abort_unless($resource === 'contact-messages', 404);
        $this->authorizeResource($request, $resource);
        $record = $this->findRecord($request, $resource);
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        try {
            Mail::to($record->email)->send(new ContactMessageReply(
                contactName: $record->name,
                replySubject: $data['subject'],
                replyBody: $data['body'],
            ));
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('The reply could not be sent. Please try again later.', 502);
        }

        $record->update(['status' => 'replied']);

        return $this->success('Reply sent successfully.', $this->serialize($record->refresh(), $resource));
    }

    public function export(Request $request): StreamedResponse
    {
        $resource = $this->resource($request);
        abort_unless(in_array($resource, ['contact-messages', 'newsletter-subscriptions'], true), 404);
        $this->authorizeResource($request, $resource);
        $modelClass = self::MODELS[$resource];
        $filename = $resource.'-'.now()->format('Ymd-His').'.csv';
        $columns = $resource === 'contact-messages'
            ? ['id', 'name', 'email', 'phone', 'subject', 'message', 'status', 'created_at']
            : ['id', 'email', 'subscribed_at', 'unsubscribed_at'];

        return response()->streamDownload(function () use ($modelClass, $columns): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $columns);
            $modelClass::query()->orderBy('id')->chunkById(500, function ($records) use ($stream, $columns): void {
                foreach ($records as $record) {
                    fputcsv($stream, array_map(fn (string $column): mixed => $record->{$column}, $columns));
                }
            });
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function rules(string $resource, ?Model $record = null, bool $partial = false): array
    {
        $unique = fn (string $table, string $column) => Rule::unique($table, $column)->ignore($record?->getKey());
        $required = fn (array $rules): array => $partial ? ['sometimes', ...$rules] : ['required', ...$rules];
        $pageKey = request('page_key', $record?->page_key);
        $faqCategory = request('category', $record?->category);

        return match ($resource) {
            'journal-categories' => [
                'name' => $required(['string', 'max:255']),
                'slug' => $required(['string', 'max:255', $unique('blog_categories', 'slug')]),
                'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
                'image_alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
                'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'published', 'draft'])],
            ],
            'journals' => [
                'blog_category_id' => $required(['integer', 'exists:blog_categories,id']),
                'title' => $required(['string', 'max:255']),
                'slug' => $required(['string', 'max:255', $unique('blogs', 'slug')]),
                'short_description' => ['sometimes', 'nullable', 'string', 'max:5000'],
                'excerpt' => ['sometimes', 'nullable', 'string', 'max:5000'],
                'body' => $required(['string']),
                'editorial_highlight' => ['sometimes', 'nullable', 'string', 'max:500'],
                'cover_image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
                'cover_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'cover_image_alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
                'author_name' => ['sometimes', 'nullable', 'string', 'max:255'],
                'reading_time_minutes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:999'],
                'is_featured' => ['sometimes', 'boolean'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'draft', 'published'])],
                'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
                'meta_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
                'published_at' => ['sometimes', 'nullable', 'date'],
            ],
            'cms-pages' => [
                'title' => $required(['string', 'max:255']),
                'slug' => $required(['string', 'max:255', $unique('cms_pages', 'slug')]),
                'page_key' => $partial ? ['prohibited'] : ['sometimes', 'nullable', 'string', Rule::in(array_keys(ContentSection::pageOptions())), Rule::unique('cms_pages', 'page_key')],
                'page_type' => ['sometimes', 'nullable', 'string', Rule::in(['auth', 'account', 'storefront', 'content', 'policy'])],
                'body' => ['sometimes', 'nullable', 'string'],
                'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
                'featured_image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
                'featured_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'status' => ['sometimes', 'string', Rule::in(['draft', 'published'])],
                'is_active' => ['sometimes', 'nullable', 'boolean'],
                'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
                'meta_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
                'source_metadata' => ['sometimes', 'nullable', 'array'],
                'published_at' => ['sometimes', 'nullable', 'date'],
            ],
            'navigation-items' => [
                'location' => $required(['string', Rule::in(['header', 'footer'])]),
                'label' => $required(['string', 'max:120']),
                'url' => $required(['string', 'max:255']),
                'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:navigation_items,id'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'is_visible' => ['sometimes', 'boolean'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'site-content' => [
                'page_key' => $partial
                    ? ['prohibited']
                    : $required(['string', Rule::in(array_keys(ContentSection::pageOptions()))]),
                'section_key' => $required(['string', 'max:100', Rule::unique('content_sections', 'section_key')->where('page_key', $pageKey)->ignore($record?->getKey())]),
                'title' => ['sometimes', 'nullable', 'string', 'max:255'],
                'heading' => ['sometimes', 'nullable', 'string', 'max:255'],
                'tagline' => ['sometimes', 'nullable', 'string', 'max:255'],
                'subline' => ['sometimes', 'nullable', 'string', 'max:500'],
                'body' => ['sometimes', 'nullable', 'string'],
                'button_label' => ['sometimes', 'nullable', 'string', 'max:100'],
                'button_url' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:2048',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($value === null || $value === '') {
                            return;
                        }

                        if (! is_string($value)) {
                            $fail('The :attribute must be an internal path or an HTTP(S) URL.');

                            return;
                        }

                        $isInternalPath = str_starts_with($value, '/')
                            && ! str_starts_with($value, '//')
                            && ! str_contains($value, '\\')
                            && ! preg_match('/[\r\n]/', $value);
                        $isSecureUrl = filter_var($value, FILTER_VALIDATE_URL)
                            && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);

                        if (! $isInternalPath && ! $isSecureUrl) {
                            $fail('The :attribute must be an internal path or an HTTP(S) URL.');
                        }
                    },
                ],
                'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
                'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'video_path' => ['sometimes', 'nullable', 'string', 'max:255'],
                'video' => ['sometimes', 'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:102400'],
                'video_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
                'tags' => ['sometimes', 'nullable', 'array'],
                'tags.*' => ['string', 'max:100'],
                'settings' => ['sometimes', 'nullable', 'array'],
                'form_fields' => ['sometimes', 'nullable', 'array', 'max:30'],
                'form_fields.*.key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*$/', 'distinct'],
                'form_fields.*.label' => ['required', 'string', 'max:100'],
                'form_fields.*.placeholder' => ['sometimes', 'nullable', 'string', 'max:255'],
                'form_fields.*.type' => ['required', Rule::in(['text', 'email', 'tel', 'password', 'textarea', 'select', 'checkbox', 'button', 'link'])],
                'form_fields.*.required' => ['sometimes', 'boolean'],
                'form_fields.*.url' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:2048',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($value === null || $value === '') {
                            return;
                        }

                        if (! is_string($value)) {
                            $fail('The :attribute must be an internal path or an HTTP(S) URL.');

                            return;
                        }

                        $isInternalPath = str_starts_with($value, '/')
                            && ! str_starts_with($value, '//')
                            && ! str_contains($value, '\\')
                            && ! preg_match('/[\r\n]/', $value);
                        $isSecureUrl = filter_var($value, FILTER_VALIDATE_URL)
                            && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);

                        if (! $isInternalPath && ! $isSecureUrl) {
                            $fail('The :attribute must be an internal path or an HTTP(S) URL.');
                        }
                    },
                ],
                'form_fields.*.options' => ['required_if:form_fields.*.type,select', 'sometimes', 'nullable', 'array', 'min:1', 'max:50'],
                'form_fields.*.options.*' => ['string', 'max:255'],
                'form_fields.*.sort_order' => ['sometimes', 'integer', 'min:0'],
                'elements' => ['sometimes', 'nullable', 'array', 'max:100'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
                'starts_at' => ['sometimes', 'nullable', 'date'],
                'ends_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:starts_at'],
            ],
            'faq-categories' => [
                'name' => $required(['string', 'max:255', $unique('faq_categories', 'name')]),
                'slug' => $required(['string', 'max:255', $unique('faq_categories', 'slug')]),
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'published', 'draft'])],
            ],
            'faqs' => [
                'category' => $required(['string', 'max:120', Rule::exists('faq_categories', 'name')]),
                'question' => $required(['string', 'max:500', Rule::unique('faqs', 'question')->where('category', $faqCategory)->ignore($record?->getKey())]),
                'answer' => $required(['string']),
                'sort_order' => ['sometimes', 'integer', 'min:0'],
                'is_published' => ['sometimes', 'boolean'],
                'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'published', 'draft', 'unpublished'])],
            ],
            'contact-messages' => [
                'name' => $required(['string', 'max:255']),
                'email' => $required(['email', 'max:255']),
                'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
                'message' => $required(['string', 'max:10000']),
                'status' => ['sometimes', 'string', Rule::in(['unread', 'read', 'replied'])],
            ],
            'newsletter-subscriptions' => [
                'email' => $required(['email', 'max:255', $unique('newsletter_subscribers', 'email')]),
                'subscribed_at' => ['sometimes', 'nullable', 'date'],
                'unsubscribed_at' => ['sometimes', 'nullable', 'date'],
            ],
            'product-attributes' => [
                'name' => $required(['string', 'max:120', $unique('product_attributes', 'name')]),
                'slug' => $required(['string', 'max:120', 'alpha_dash', $unique('product_attributes', 'slug')]),
                'type' => $required([Rule::in(['text', 'number', 'select', 'color'])]),
                'options' => ['sometimes', 'nullable', 'array', 'max:100'],
                'options.*' => ['string', 'max:120'],
                'is_required' => ['sometimes', 'boolean'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'taxes' => [
                'name' => $required(['string', 'max:120', $unique('taxes', 'name')]),
                'rate_basis_points' => $required(['integer', 'min:0', 'max:10000']),
                'is_active' => ['sometimes', 'boolean'],
                'is_inclusive' => ['sometimes', 'boolean'],
            ],
            'email-templates' => [
                'key' => $required(['string', 'max:120', 'alpha_dash', $unique('email_templates', 'key')]),
                'name' => $required(['string', 'max:120']),
                'subject' => $required(['string', 'max:255']),
                'body' => $required(['string', 'max:50000']),
                'available_variables' => ['sometimes', 'nullable', 'array', 'max:50'],
                'available_variables.*' => ['string', 'max:80', 'alpha_dash'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            default => abort(404),
        };
    }

    /** @param array<string, mixed> $filters */
    private function applyFilters(Builder $query, string $resource, array $filters): void
    {
        if (isset($filters['status'])) {
            match ($resource) {
                'newsletter-subscriptions' => $query->when($filters['status'] === 'subscribed', fn (Builder $builder) => $builder->whereNull('unsubscribed_at'))
                    ->when($filters['status'] === 'unsubscribed', fn (Builder $builder) => $builder->whereNotNull('unsubscribed_at')),
                'faqs' => $query->where('is_published', in_array($filters['status'], ['active', 'published'], true)),
                'journals', 'journal-categories', 'faq-categories' => in_array($filters['status'], ['active', 'published'], true)
                    ? $query->whereIn('status', ['active', 'published'])
                    : $query->whereIn('status', ['inactive', 'draft']),
                default => $query->where('status', $filters['status']),
            };
        }

        if ($resource === 'faqs' && isset($filters['is_published'])) {
            $query->where('is_published', $filters['is_published']);
        }

        if ($resource === 'site-content') {
            $query->where('section_key', '!=', 'figma_screen_copy');
            if (isset($filters['page_key'])) {
                $query->where('page_key', $filters['page_key']);
            }
            if (isset($filters['is_active'])) {
                $query->where('is_active', $filters['is_active']);
            }
        }

        if (in_array($resource, ['product-attributes', 'taxes', 'email-templates'], true)) {
            if (isset($filters['is_active'])) {
                $query->where('is_active', $filters['is_active']);
            }

            if (isset($filters['status'])) {
                $query->where('is_active', $filters['status'] === 'active');
            }
        }

        if ($resource === 'product-attributes' && isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if ($resource === 'journals' && isset($filters['category_id'])) {
            $query->where('blog_category_id', $filters['category_id']);
        }

        if ($resource === 'faqs' && isset($filters['category_id'])) {
            $categoryName = FaqCategory::query()->whereKey($filters['category_id'])->value('name');
            $query->where('category', $categoryName ?? '');
        }

        if ($resource === 'faqs' && isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if ($resource === 'journals' && isset($filters['category'])) {
            $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $filters['category']));
        }

        if (isset($filters['from'])) {
            $query->whereDate($resource === 'newsletter-subscriptions' ? 'subscribed_at' : 'created_at', '>=', $filters['from']);
        }

        if (isset($filters['until'])) {
            $query->whereDate($resource === 'newsletter-subscriptions' ? 'subscribed_at' : 'created_at', '<=', $filters['until']);
        }

        if (isset($filters['updated_from'])) {
            $query->whereDate('updated_at', '>=', $filters['updated_from']);
        }

        if (isset($filters['updated_until'])) {
            $query->whereDate('updated_at', '<=', $filters['updated_until']);
        }
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function storeMedia(Request $request, string $resource, array $data, ?Model $record = null): array
    {
        $uploads = match ($resource) {
            'journal-categories' => ['image' => 'image_path'],
            'journals' => ['cover_image' => 'cover_image_path'],
            'site-content' => ['image' => 'image_path', 'video' => 'video_path'],
            'cms-pages' => ['featured_image' => 'featured_image_path'],
            default => [],
        };

        foreach ($uploads as $input => $attribute) {
            if (! $request->hasFile($input)) {
                unset($data[$input]);

                continue;
            }

            $oldPath = $record?->{$attribute};
            $data[$attribute] = $request->file($input)->store(match ($input) {
                'image' => $resource === 'journal-categories' ? 'journal-categories' : 'content/images',
                'cover_image' => 'blogs',
                'featured_image' => 'content/images',
                'video' => 'content/videos',
            }, 'public');
            unset($data[$input]);

            if ($oldPath && ! Str::startsWith($oldPath, ['http://', 'https://'])) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        return $data;
    }

    private function deleteMedia(Model $record, string $resource): void
    {
        $attributes = match ($resource) {
            'journal-categories' => ['image_path'],
            'journals' => ['cover_image_path'],
            'site-content' => ['image_path', 'video_path'],
            'cms-pages' => ['featured_image_path'],
            default => [],
        };

        foreach ($attributes as $attribute) {
            $path = $record->{$attribute};

            if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function invalidateCmsPageCacheFor(Model $record, string $resource): void
    {
        if (! in_array($resource, ['site-content', 'cms-pages'], true)) {
            return;
        }

        $pageKey = $record instanceof CmsPage ? $record->page_key : $record->page_key;

        if (! is_string($pageKey) || $pageKey === '') {
            return;
        }

        Cache::forget('site_home_payload');
        Cache::forget('site_about_payload');
        Cache::forget('site_sections_'.$pageKey);
        Cache::forget('cms:page:sections:'.$pageKey);
        Cache::forget('cms:page:sections:v2:'.$pageKey);
        Cache::forget('cms:page:status:'.$pageKey);
    }

    private function resource(Request $request): string
    {
        $resource = (string) $request->route('resource');
        abort_unless(isset(self::MODELS[$resource]), 404);

        return $resource;
    }

    private function authorizeResource(Request $request, string $resource): void
    {
        abort_unless($request->user()?->canManage(self::PERMISSIONS[$resource]) ?? false, 403, 'You are not authorized to manage this section.');
    }

    private function findRecord(Request $request, string $resource): Model
    {
        $recordId = $request->route('record');
        abort_unless(is_numeric($recordId) && (int) $recordId > 0, 404);
        $modelClass = self::MODELS[$resource];
        $query = $modelClass::query();

        if ($resource === 'journals') {
            $query->with('category');
        }

        if ($resource === 'journal-categories') {
            $query->withCount('blogs');
        }

        if ($resource === 'faq-categories') {
            $query->withCount('faqs');
        }

        if ($resource === 'faqs') {
            $query->with('categoryRecord');
        }

        return $query->findOrFail((int) $recordId);
    }

    /** @return array<string, mixed> */
    private function serialize(Model $record, string $resource): array
    {
        $data = $record->toArray();

        if ($resource === 'faq-categories') {
            $isActive = in_array(strtolower((string) ($record->status ?? 'active')), ['active', 'published'], true);

            return [
                'id' => $record->id,
                'name' => $record->name,
                'slug' => $record->slug,
                'sort_order' => (int) ($record->sort_order ?? 0),
                'faqs_count' => (int) ($record->faqs_count ?? $record->faqs()->count()),
                'status' => $isActive ? 'active' : 'inactive',
                'status_label' => $isActive ? 'Active' : 'Inactive',
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        }

        if ($resource === 'faqs') {
            $isActive = (bool) $record->is_published;

            return [
                'id' => $record->id,
                'category' => $record->category,
                'category_detail' => $record->categoryRecord ? [
                    'id' => $record->categoryRecord->id,
                    'name' => $record->categoryRecord->name,
                    'slug' => $record->categoryRecord->slug,
                    'sort_order' => (int) ($record->categoryRecord->sort_order ?? 0),
                ] : null,
                'question' => $record->question,
                'answer' => $record->answer,
                'sort_order' => (int) ($record->sort_order ?? 0),
                'status' => $isActive ? 'active' : 'inactive',
                'status_label' => $isActive ? 'Active' : 'Inactive',
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        }

        if ($resource === 'journal-categories') {
            $isActive = in_array(strtolower((string) ($record->status ?? 'active')), ['active', 'published'], true);
            $count = (int) ($record->blogs_count ?? $record->blogs()->count());

            return [
                'id' => $record->id,
                'name' => $record->name,
                'slug' => $record->slug,
                'image_path' => $record->image_path,
                'image_url' => $record->image_path ? url('storage/'.$record->image_path) : null,
                'sort_order' => (int) ($record->sort_order ?? 0),
                'journals_count' => $count,
                'status' => $isActive ? 'active' : 'inactive',
                'status_label' => $isActive ? 'Active' : 'Inactive',
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        }

        if ($resource === 'journals') {
            $category = $record->category;
            $isActive = in_array(strtolower((string) ($record->status ?? 'active')), ['active', 'published'], true);

            return [
                'id' => $record->id,
                'blog_category_id' => $record->blog_category_id,
                'category_detail' => $category ? [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'sort_order' => (int) ($category->sort_order ?? 0),
                ] : null,
                'title' => $record->title,
                'slug' => $record->slug,
                'short_description' => $record->excerpt,
                'body' => $record->body,
                'cover_image_path' => $record->cover_image_path,
                'cover_image_url' => $record->cover_image_path ? url('storage/'.$record->cover_image_path) : null,
                'cover_image_alt_text' => $record->cover_image_alt_text,
                'author_name' => $record->author_name,
                'reading_time_minutes' => $record->reading_time_minutes,
                'is_featured' => (bool) ($record->is_featured ?? false),
                'sort_order' => (int) ($record->sort_order ?? 0),
                'status' => $isActive ? 'active' : 'inactive',
                'status_label' => $isActive ? 'Active' : 'Inactive',
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        }

        if ($resource === 'newsletter-subscriptions') {
            $data['status'] = $record->unsubscribed_at ? 'unsubscribed' : 'subscribed';
        }

        if ($resource === 'site-content') {
            $data['key'] = $record->section_key;
            $data['section_name'] = $record->title ?: Str::headline((string) $record->section_key);
            if ($record->image_path) {
                $data['image'] = url('storage/'.$record->image_path);
                if ($record->image_alt_text || $record->heading || $record->title) {
                    $data['image_alt'] = $record->image_alt_text ?: ($record->heading ?: $record->title);
                }
            } else {
                unset($data['image_path'], $data['image_alt_text'], $data['image_alt']);
            }
            if ($record->page_key === 'contact' && $record->section_key === 'contact_form') {
                $fields = $this->normalizeContactFormFieldsForApi($record->settings ?? []);
                $data['settings'] = array_merge($record->settings ?? [], ['fields' => $fields]);
                $data['field_names'] = array_map(fn (array $f): string => $f['label'], $fields);
            }
            if ($record->page_key === 'contact' && in_array($record->section_key, ['contact_info', 'contact_details'], true)) {
                $data['store_settings_contact'] = $this->storeContactDefaults();
            }
            if ($record->page_key === 'footer') {
                $footerRows = Setting::query()
                    ->whereIn('key', ['site_name', 'footer_logo', 'company_name', 'copyright_text'])
                    ->where('is_pending', false)
                    ->pluck('value', 'key');
                $data['footer_settings'] = $this->stripNulls(array_merge($this->storeContactDefaults(), [
                    'brand_name' => $footerRows->get('site_name') ?: config('app.name', 'Accessories'),
                    'logo_url' => $footerRows->get('footer_logo') ? url('storage/'.$footerRows->get('footer_logo')) : null,
                    'company_name' => $footerRows->get('company_name') ?: 'Creative Company',
                    'copyright_text' => $footerRows->get('copyright_text') ?: ('© '.now()->year.' Creative Company. All rights reserved.'),
                ]));
            }
            if (! in_array($record->page_key, ['contact', 'branding'], true) || empty($data['form_fields'])) {
                unset($data['form_fields']);
            }
            if (empty($data['tags'])) {
                unset($data['tags']);
            }
            if (empty($data['elements'])) {
                unset($data['elements']);
            }
            if (empty($data['video_path']) && empty($data['video_url'])) {
                unset($data['video_path'], $data['video_url']);
            }
            if (empty($data['settings'])) {
                unset($data['settings']);
            }
        }

        return $this->stripNulls($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function stripNulls(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->stripNulls($value) : $value;
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<array<string, mixed>>
     */
    private function normalizeContactFormFieldsForApi(array $settings): array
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

    /** @return array<string, string> */
    private function storeContactDefaults(): array
    {
        $rows = Setting::query()
            ->whereIn('key', ['contact_email', 'contact_phone', 'support_availability', 'support_hours', 'company_address'])
            ->where('is_pending', false)
            ->pluck('value', 'key');

        return [
            'contact_email' => $rows->get('contact_email') ?: 'career@accessories.com',
            'contact_phone' => $rows->get('contact_phone') ?: '+91 80 4567 8900',
            'support_availability' => $rows->get('support_availability') ?: 'Monday–Saturday',
            'support_hours' => $rows->get('support_hours') ?: '10 AM–6 PM IST',
            'company_address' => $rows->get('company_address') ?: '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India',
        ];
    }

    private function success(string $message, mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
