<?php

use App\Services\PlaceholderResolverService;

if (! function_exists('render_placeholders')) {
    /**
     * Render {{placeholder}} tokens safely with XSS escaping and zero raw token leakage.
     *
     * @param  array<string, mixed>  $context
     */
    function render_placeholders(?string $text, array $context = [], bool $useSampleFallback = false): string
    {
        return app(PlaceholderResolverService::class)->render($text, $context, $useSampleFallback);
    }
}
