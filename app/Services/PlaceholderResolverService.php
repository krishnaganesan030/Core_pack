<?php

namespace App\Services;

use App\Models\PlaceholderVariable;
use App\Models\Setting;
use App\Models\UiFieldConfig;
use Illuminate\Support\Facades\Cache;

class PlaceholderResolverService
{
    /**
     * Extract all {{variable_key}} tokens from a template string.
     *
     * @return list<string>
     */
    public function extractTokens(string $text): array
    {
        if ($text === '' || ! str_contains($text, '{{')) {
            return [];
        }

        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $matches);

        return array_values(array_unique(array_map('strtolower', $matches[1] ?? [])));
    }

    /**
     * Validate tokens in a template against active PlaceholderVariables.
     * Returns any invalid, inactive, or out-of-scope variable keys.
     *
     * @return list<string>
     */
    public function validateTokens(string $text, ?string $allowedCategory = null): array
    {
        $tokens = $this->extractTokens($text);
        if ($tokens === []) {
            return [];
        }

        $registry = $this->getActiveVariables();
        $invalid = [];

        foreach ($tokens as $key) {
            $var = $registry[$key] ?? null;
            if (! $var) {
                $invalid[] = $key;
                continue;
            }

            if ($allowedCategory !== null && $var['category'] !== $allowedCategory && $var['category'] !== 'general') {
                $invalid[] = $key;
            }
        }

        return $invalid;
    }

    /**
     * Safely render placeholders in a template string with zero raw token leakage and XSS escaping.
     *
     * @param  array<string, mixed>  $context
     */
    public function render(?string $template, array $context = [], bool $useSampleFallback = false, bool $escapeHtml = true): string
    {
        if ($template === null || $template === '') {
            return '';
        }

        if (! str_contains($template, '{{')) {
            return $template;
        }

        $registry = $this->getActiveVariables();

        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $matches) use ($registry, $context, $useSampleFallback, $escapeHtml): string {
                $key = strtolower($matches[1]);
                $var = $registry[$key] ?? null;

                $resolved = $this->resolveValue($key, $var, $context, $useSampleFallback);

                return $escapeHtml ? e($resolved) : $resolved;
            },
            $template
        );
    }

    /**
     * @param  array<string, mixed>|null  $var
     * @param  array<string, mixed>  $context
     */
    private function resolveValue(string $key, ?array $var, array $context, bool $useSampleFallback): string
    {
        // 1. Explicit runtime context
        if (array_key_exists($key, $context) && $context[$key] !== null && $context[$key] !== '') {
            return (string) $context[$key];
        }

        // 1b. Store Settings table fallback (e.g. site_name, company_name, support_email, contact_phone, company_address, support_hours)
        $settingValue = Setting::query()->where('key', $key)->value('value');
        if ($settingValue !== null && $settingValue !== '') {
            return (string) $settingValue;
        }

        // 2. Static setting / system computed
        if ($var !== null) {
            $type = $var['resolver_type'] ?? 'static_setting';
            $config = is_array($var['resolver_config'] ?? null) ? $var['resolver_config'] : [];

            if ($type === 'system_computed') {
                if (($config['computed'] ?? null) === 'current_year') {
                    return (string) now()->year;
                }
            }

            if ($type === 'static_setting' && isset($config['default']) && $config['default'] !== '') {
                return (string) $config['default'];
            }

            // 3. Sample value (for admin preview)
            if ($useSampleFallback && ! empty($var['sample_value'])) {
                return (string) $var['sample_value'];
            }

            // 4. Safe default fallback (or sample_value for custom admin-created variables)
            if (isset($var['default_fallback']) && $var['default_fallback'] !== null && $var['default_fallback'] !== '') {
                return (string) $var['default_fallback'];
            }

            if (! empty($var['sample_value'])) {
                return (string) $var['sample_value'];
            }
        }

        // 5. Never leak raw {{token}}
        return '';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getActiveVariables(): array
    {
        return Cache::rememberForever(PlaceholderVariable::CACHE_KEY, function (): array {
            return PlaceholderVariable::query()
                ->where('is_active', true)
                ->orderBy('category')
                ->orderBy('key')
                ->get()
                ->keyBy('key')
                ->map(fn (PlaceholderVariable $v): array => $v->toArray())
                ->all();
        });
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getActiveFieldConfigs(?string $module = null): array
    {
        $all = Cache::rememberForever(UiFieldConfig::CACHE_KEY, function (): array {
            return UiFieldConfig::query()
                ->where('is_active', true)
                ->orderBy('module')
                ->orderBy('field_key')
                ->get()
                ->map(fn (UiFieldConfig $c): array => $c->toArray())
                ->all();
        });

        $filtered = [];
        foreach ($all as $item) {
            if ($module !== null && $item['module'] !== $module) {
                continue;
            }
            $filtered[$item['module'].'.'.$item['field_key']] = $item;
        }

        return $filtered;
    }
}
