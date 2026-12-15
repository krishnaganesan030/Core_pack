@php
    $slug = $record->slug ?? '';
    $colors = match ($slug) {
        'terms-and-conditions', 'terms-conditions' => ['border' => '#111111', 'bg' => '#F4F4F5', 'text' => '#111111', 'badge' => 'Monochrome'],
        'privacy-policy' => ['border' => '#4F46E5', 'bg' => '#EEF2FF', 'text' => '#4F46E5', 'badge' => 'Indigo'],
        'shipping-and-delivery-policy' => ['border' => '#0D9488', 'bg' => '#F0FDFA', 'text' => '#0D9488', 'badge' => 'Teal'],
        'return-and-refund-policy' => ['border' => '#059669', 'bg' => '#ECFDF5', 'text' => '#059669', 'badge' => 'Emerald'],
        'cancellation-policy' => ['border' => '#D97706', 'bg' => '#FFFBEB', 'text' => '#D97706', 'badge' => 'Amber'],
        'grievance-redressal-policy' => ['border' => '#7C3AED', 'bg' => '#F5F3FF', 'text' => '#7C3AED', 'badge' => 'Violet'],
        'risk-factor-policy' => ['border' => '#DC2626', 'bg' => '#FEF2F2', 'text' => '#DC2626', 'badge' => 'Crimson'],
        'cookie-policy' => ['border' => '#0284C7', 'bg' => '#F0F9FF', 'text' => '#0284C7', 'badge' => 'Sky Blue'],
        default => ['border' => '#1F4D1A', 'bg' => '#F0FDF4', 'text' => '#1F4D1A', 'badge' => 'Brand'],
    };

    $rawContent = $record->body ?: ($record->description ?: '');
    $cleanContent = trim(preg_replace('/\s+/', ' ', strip_tags($rawContent)));
    $excerpt = \Illuminate\Support\Str::limit($cleanContent, 160);
@endphp

<div class="ss-cms-cell space-y-2 py-1">
    <div class="flex items-center gap-2.5">
        <span 
            class="flex size-8 shrink-0 items-center justify-center rounded-lg shadow-xs"
            style="background-color: {{ $colors['bg'] }}; color: {{ $colors['text'] }};"
            aria-hidden="true"
        >
            <x-filament::icon icon="heroicon-o-document-text" class="size-4.5" />
        </span>
        <div class="min-w-0 flex-1">
            <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                {{ $title }}
            </h3>
            <p class="font-mono text-[11px] text-slate-400 truncate">
                /{{ $slug }}
            </p>
        </div>
    </div>

    @if (filled($excerpt))
        <div class="ss-cms-card-excerpt rounded-lg bg-slate-50/80 p-2 text-xs leading-relaxed text-slate-600 border border-slate-100">
            {{ $excerpt }}
        </div>
    @endif
</div>
