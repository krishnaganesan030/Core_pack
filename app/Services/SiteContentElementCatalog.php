<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiteContentElementCatalog
{
    /** @var array<string, list<string>> */
    private const CATEGORIES = [
        'Text' => ['heading', 'subheading', 'paragraph', 'plain_text', 'rich_text', 'label', 'description', 'helper_text', 'caption', 'quote'],
        'Buttons and links' => ['button', 'submit_button', 'reset_button', 'text_link', 'icon_button', 'multiple_buttons', 'cta', 'external_link', 'internal_page_link'],
        'Form controls' => ['text_input', 'email_input', 'password_input', 'number_input', 'telephone_input', 'url_input', 'search_input', 'textarea', 'checkbox', 'checkbox_group', 'radio_button', 'radio_group', 'dropdown', 'multi_select', 'date_picker', 'time_picker', 'datetime_picker', 'hidden_field', 'otp_input', 'file_upload', 'multiple_file_upload', 'image_upload'],
        'Media' => ['image', 'multiple_images', 'desktop_image', 'mobile_image', 'image_gallery', 'video', 'video_url', 'banner', 'background_image', 'image_with_text', 'text_with_image', 'icon', 'icon_with_text'],
        'Layout' => ['container', 'row', 'column', 'two_column_layout', 'three_column_layout', 'grid', 'card', 'tabs', 'accordion', 'modal', 'header_area', 'footer_area', 'reusable_content_group'],
        'Store data' => ['product_display', 'product_grid', 'product_carousel', 'category_display', 'collection_display', 'featured_products', 'product_image', 'newsletter_subscription_area', 'contact_information', 'testimonial', 'faq_accordion', 'social_media_links', 'map_embed'],
        'Other' => ['divider', 'spacer', 'information_box', 'feature_list', 'custom_html', 'custom_content_block'],
    ];

    /** @return array<string, list<string>> */
    private const PAGE_BINDINGS = [
        'auth_login' => ['auth.login.email', 'auth.login.password', 'auth.login.submit', 'auth.password.forgot', 'auth.register.link'],
        'auth_register' => ['auth.register.name', 'auth.register.email', 'auth.register.password', 'auth.register.submit', 'auth.login.link'],
        'auth_reset_password' => ['auth.password.email', 'auth.password.send_otp', 'auth.password.resend_otp', 'auth.login.link'],
        'auth_otp' => ['auth.otp.code', 'auth.otp.resend', 'auth.otp.verify'],
        'auth_new_password' => ['auth.password.new', 'auth.password.confirm', 'auth.password.reset'],
        'password_update' => ['auth.password.forgot'],
        'auth_logout' => ['auth.logout.submit', 'auth.logout.cancel'],
        'auth_logout_confirm' => ['auth.logout.confirm', 'auth.logout.cancel'],
        'cart' => ['cart.items', 'cart.subtotal', 'cart.total', 'cart.checkout'],
        'address' => ['customer.addresses', 'customer.address.create', 'customer.address.update', 'customer.address.delete'],
        'address_add' => ['customer.address.create'],
        'wishlist' => ['customer.wishlist', 'customer.wishlist.remove'],
        'orders' => ['customer.orders', 'customer.order.details'],
        'order_detail' => ['customer.order.details', 'customer.order.invoice', 'customer.order.return'],
        'order_placed' => ['customer.order.details', 'customer.order.invoice'],
        'order_shipped' => ['customer.order.details', 'customer.order.tracking', 'customer.order.invoice'],
        'cancel_order' => ['customer.order.cancel'],
        'return_order' => ['customer.order.return'],
        'home' => ['catalog.products', 'catalog.categories', 'catalog.collections', 'newsletter.subscribe'],
        'category_listing' => ['catalog.products', 'catalog.categories'],
        'shop_all' => ['catalog.products'],
        'product_detail' => ['catalog.product', 'cart.items.add', 'customer.wishlist.add'],
        'search' => ['catalog.products.search'],
        'faq' => ['content.faqs'],
        'journal' => ['content.journals'],
        'journal_article' => ['content.journal'],
        'contact' => ['content.contact.submit', 'site.contact_details'],
    ];

    /** @return array<string, list<string>> */
    public function categories(): array
    {
        return self::CATEGORIES;
    }

    /** @return array<string, string> */
    public function types(): array
    {
        $types = [];

        foreach (self::CATEGORIES as $elementTypes) {
            foreach ($elementTypes as $type) {
                $types[$type] = Str::headline($type);
            }
        }

        return $types;
    }

    /** @return list<string> */
    public function bindingsFor(string $pageKey): array
    {
        return self::PAGE_BINDINGS[$pageKey] ?? [];
    }

    /** @return array<string, string> */
    public function propertyDefinitions(string $type): array
    {
        $common = [
            'content' => 'Content',
            'css_class' => 'CSS class',
            'html_id' => 'HTML ID',
            'width' => 'Width',
            'alignment' => 'Alignment',
            'margin' => 'Margin',
            'padding' => 'Padding',
            'background_color' => 'Background color',
            'text_color' => 'Text color',
        ];

        $specific = match ($type) {
            'heading', 'subheading' => ['level' => 'Heading level'],
            'button', 'submit_button', 'reset_button', 'text_link', 'icon_button', 'multiple_buttons', 'cta', 'external_link', 'internal_page_link' => [
                'action_type' => 'Action type', 'binding' => 'Approved action binding', 'url' => 'Destination URL', 'target' => 'Open link in', 'style' => 'Style', 'size' => 'Size', 'icon' => 'Icon', 'icon_position' => 'Icon position',
            ],
            'text_input', 'email_input', 'password_input', 'number_input', 'telephone_input', 'url_input', 'search_input', 'textarea', 'checkbox', 'checkbox_group', 'radio_button', 'radio_group', 'dropdown', 'multi_select', 'date_picker', 'time_picker', 'datetime_picker', 'hidden_field', 'otp_input', 'file_upload', 'multiple_file_upload', 'image_upload' => [
                'binding' => 'Approved field binding', 'placeholder' => 'Placeholder', 'default_value' => 'Default value', 'help_text' => 'Help text', 'required' => 'Required', 'disabled' => 'Disabled', 'read_only' => 'Read only', 'minimum' => 'Minimum', 'maximum' => 'Maximum', 'minimum_length' => 'Minimum length', 'maximum_length' => 'Maximum length', 'options' => 'Options', 'multiple' => 'Allow multiple', 'accepted_file_types' => 'Accepted file types', 'maximum_file_size' => 'Maximum file size (KB)',
            ],
            'image', 'multiple_images', 'desktop_image', 'mobile_image', 'image_gallery', 'video', 'video_url', 'banner', 'background_image', 'image_with_text', 'text_with_image', 'icon', 'icon_with_text', 'product_image' => [
                'image_path' => 'Image path', 'mobile_image_path' => 'Mobile image path', 'video_path' => 'Video path', 'video_url' => 'Hosted video URL', 'alt_text' => 'Alt text', 'title' => 'Media title', 'url' => 'Link URL', 'object_fit' => 'Object fit', 'height' => 'Height',
            ],
            'container', 'row', 'column', 'two_column_layout', 'three_column_layout', 'grid', 'card', 'tabs', 'accordion', 'modal', 'header_area', 'footer_area', 'reusable_content_group' => [
                'layout' => 'Layout', 'columns' => 'Columns', 'gap' => 'Gap',
            ],
            'product_display', 'product_grid', 'product_carousel', 'category_display', 'collection_display', 'featured_products', 'newsletter_subscription_area', 'contact_information', 'testimonial', 'faq_accordion', 'social_media_links', 'map_embed' => [
                'binding' => 'Approved data binding', 'limit' => 'Items to show', 'columns' => 'Columns', 'sort' => 'Sort order', 'url' => 'Approved destination URL',
            ],
            'divider', 'spacer' => ['height' => 'Height'],
            'information_box', 'feature_list', 'custom_content_block' => ['content' => 'Content', 'binding' => 'Approved data binding'],
            'custom_html' => ['html' => 'Sanitized HTML'],
            default => [],
        };

        return $common + $specific;
    }

    public function propertyFieldType(string $type, string $property): string
    {
        if (in_array($property, ['required', 'disabled', 'read_only', 'multiple'], true)) {
            return 'boolean';
        }

        if (in_array($property, ['content', 'html', 'help_text', 'default_value', 'options'], true)) {
            return 'textarea';
        }

        if ($property === 'binding') {
            return 'binding';
        }

        if (in_array($property, ['url', 'video_url'], true)) {
            return 'url';
        }

        if (in_array($property, ['image_path', 'mobile_image_path', 'video_path'], true)) {
            return 'media';
        }

        if ($property === 'background_color' || $property === 'text_color') {
            return 'color';
        }

        if ($property === 'level') {
            return 'level';
        }

        if ($property === 'alignment') {
            return 'alignment';
        }

        return 'text';
    }

    /** @return array<string, mixed> */
    public function makeElement(string $type, string $pageKey): array
    {
        abort_unless(array_key_exists($type, $this->types()), 422, 'Unsupported content element type.');

        return [
            'id' => (string) Str::uuid(),
            'name' => $type.'_'.Str::lower(Str::random(6)),
            'type' => $type,
            'label' => Str::headline($type),
            'properties' => [],
            'visible' => true,
            'active' => true,
            'children' => [],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function normalizeElements(mixed $elements, string $pageKey, int $depth = 0, ?array &$knownIds = null): array
    {
        $knownIds ??= [];

        if (! is_array($elements) || ! array_is_list($elements) || count($elements) > 100 || $depth > 2) {
            $this->fail('elements', 'The element list is invalid or exceeds the supported nesting limit.');
        }

        $normalized = [];

        foreach ($elements as $element) {
            if (! is_array($element)) {
                $this->fail('elements', 'Each element must be an object.');
            }

            $type = $element['type'] ?? null;
            $id = $element['id'] ?? null;
            $name = $element['name'] ?? null;
            $label = $element['label'] ?? null;
            $properties = $element['properties'] ?? [];
            $children = $element['children'] ?? [];

            if (! is_string($type) || ! array_key_exists($type, $this->types())) {
                $this->fail('elements', 'An element uses an unsupported type.');
            }

            if (! is_string($id) || ! Str::isUuid($id) || isset($knownIds[$id])) {
                $this->fail('elements', 'Each element must have a unique valid identifier.');
            }

            if (! is_string($name) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/', $name)) {
                $this->fail('elements', 'Element names must use lowercase letters, numbers, and underscores.');
            }

            if (! is_string($label) || mb_strlen($label) > 120 || ! is_array($properties)) {
                $this->fail('elements', 'Element labels or properties are invalid.');
            }

            if (! is_bool($element['visible'] ?? true) || ! is_bool($element['active'] ?? true)) {
                $this->fail('elements', 'Element visibility and status values must be boolean.');
            }

            $knownIds[$id] = true;

            if (count($knownIds) > 200) {
                $this->fail('elements', 'A section cannot contain more than 200 elements, including nested elements.');
            }

            $propertyNames = array_keys($this->propertyDefinitions($type));
            $unknownProperties = array_diff(array_keys($properties), $propertyNames);

            if ($unknownProperties !== []) {
                $this->fail('elements', 'An element contains unsupported properties.');
            }

            $this->validateProperties($properties, $type, $pageKey);
            $isLayout = in_array($type, self::CATEGORIES['Layout'], true);

            if (! $isLayout && $children !== []) {
                $this->fail('elements', 'Only layout elements can contain child elements.');
            }

            $normalized[] = [
                'id' => $id,
                'name' => $name,
                'type' => $type,
                'label' => $label,
                'properties' => $this->sanitizeProperties($properties, $type),
                'visible' => (bool) ($element['visible'] ?? true),
                'active' => (bool) ($element['active'] ?? true),
                'children' => $this->normalizeElements($children, $pageKey, $depth + 1, $knownIds),
            ];
        }

        return $normalized;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publicElements(mixed $elements, string $pageKey): array
    {
        try {
            $normalized = $this->normalizeElements($elements, $pageKey);
        } catch (ValidationException) {
            return [];
        }

        return $this->visibleElements($normalized);
    }

    /** @param array<string, mixed> $properties */
    private function validateProperties(array $properties, string $type, string $pageKey): void
    {
        foreach ($properties as $key => $value) {
            if (preg_match('/secret|password|token|credential|private|api[_\.]?key/i', (string) $key)) {
                $this->fail('elements', 'Secret or credential properties are not allowed.');
            }

            if ($key === 'binding' && (! is_string($value) || ! in_array($value, $this->bindingsFor($pageKey), true))) {
                $this->fail('elements', 'The selected field or action binding is not supported on this page.');
            }

            if (in_array($key, ['url', 'video_url'], true) && $value !== null && $value !== '' && ! $this->isSafeUrl($value)) {
                $this->fail('elements', 'Only an internal path or an HTTP(S) URL is allowed.');
            }

            if (in_array($key, ['image_path', 'mobile_image_path', 'video_path'], true) && $value !== null && $value !== '' && (! is_string($value) || ! $this->isSafeStoragePath($value))) {
                $this->fail('elements', 'Media references must be safe storage paths.');
            }

            if ($key === 'css_class' && (! is_string($value) || ! preg_match('/^[a-zA-Z0-9_ -]{0,120}$/', $value))) {
                $this->fail('elements', 'CSS classes may contain only letters, numbers, spaces, hyphens and underscores.');
            }

            if ($key === 'html_id' && (! is_string($value) || ! preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,99}$/', $value))) {
                $this->fail('elements', 'HTML IDs must use letters, numbers, hyphens and underscores.');
            }

            if (in_array($key, ['required', 'disabled', 'read_only', 'multiple'], true) && ! is_bool($value)) {
                $this->fail('elements', 'Boolean properties must be true or false.');
            }

            if ($key === 'html' && $type === 'custom_html' && ! is_string($value)) {
                $this->fail('elements', 'HTML content must be text.');
            }

            if (is_string($value) && mb_strlen($value) > ($key === 'html' ? 20000 : 2048)) {
                $this->fail('elements', 'A property value is too long.');
            }

            if (is_array($value) && count($value) > 100) {
                $this->fail('elements', 'A property contains too many values.');
            }
        }
    }

    /** @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private function sanitizeProperties(array $properties, string $type): array
    {
        if ($type === 'custom_html' && isset($properties['html'])) {
            $properties['html'] = $this->sanitizeHtml((string) $properties['html']);
        }

        if (isset($properties['options']) && is_string($properties['options'])) {
            $properties['options'] = collect(preg_split('/\r\n|\r|\n/', $properties['options']) ?: [])
                ->mapWithKeys(function (string $option): array {
                    [$value, $label] = array_pad(explode('|', $option, 2), 2, null);
                    $value = trim($value);

                    return $value === '' ? [] : [$value => trim($label ?? $value)];
                })->all();
        }

        foreach (['image_path', 'mobile_image_path', 'video_path'] as $mediaKey) {
            if (isset($properties[$mediaKey]) && is_string($properties[$mediaKey]) && $this->isSafeStoragePath($properties[$mediaKey])) {
                $properties[$mediaKey] = Storage::disk('public')->url($properties[$mediaKey]);
            }
        }

        return $properties;
    }

    /** @param list<array<string, mixed>> $elements
     * @return list<array<string, mixed>>
     */
    private function visibleElements(array $elements): array
    {
        return collect($elements)
            ->filter(fn (array $element): bool => ($element['visible'] ?? true) && ($element['active'] ?? true))
            ->map(function (array $element): array {
                $element['children'] = $this->visibleElements($element['children'] ?? []);

                return $element;
            })
            ->values()
            ->all();
    }

    private function sanitizeHtml(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $allowedTags = ['a', 'b', 'blockquote', 'br', 'code', 'div', 'em', 'h2', 'h3', 'h4', 'i', 'li', 'ol', 'p', 'span', 'strong', 'u', 'ul'];
        $root = $document->getElementsByTagName('div')->item(0);

        if (! $root) {
            return '';
        }

        $this->sanitizeHtmlNode($root, $allowedTags);
        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    /** @param list<string> $allowedTags */
    private function sanitizeHtmlNode(DOMNode $node, array $allowedTags): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (! in_array(strtolower($child->tagName), $allowedTags, true)) {
                    $child->parentNode?->removeChild($child);

                    continue;
                }

                $href = strtolower($child->tagName) === 'a' ? $child->getAttribute('href') : null;

                while ($child->attributes->length > 0) {
                    $child->removeAttributeNode($child->attributes->item(0));
                }

                if ($href && $this->isSafeUrl($href)) {
                    $child->setAttribute('href', $href);
                    $child->setAttribute('rel', 'noopener noreferrer');
                }

                $this->sanitizeHtmlNode($child, $allowedTags);
            }
        }
    }

    private function isSafeUrl(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/[\r\n\\\\]/', $value)) {
            return false;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_URL)
            && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function isSafeStoragePath(string $path): bool
    {
        return ! str_starts_with($path, '/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && preg_match('/^[a-zA-Z0-9_\/-]+\.[a-zA-Z0-9]{2,8}$/', $path) === 1;
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
