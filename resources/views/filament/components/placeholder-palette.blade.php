@php
    $targetField = $targetField ?? 'guideline_text';
    $variables = $variables ?? [];
    $categories = $categories ?? [];
@endphp

<div
    x-data="{
        copiedKey: null,
        showPreview: false,
        targetField: @js($targetField),
        insertToken(token) {
            const selector = `[wire\\:model\\.live*='${this.targetField}'], [wire\\:model*='${this.targetField}'], [id*='.${this.targetField}'], [name*='${this.targetField}']`;
            const el = document.querySelector(selector);
            if (el && (el.tagName === 'TEXTAREA' || el.tagName === 'INPUT')) {
                const start = el.selectionStart ?? el.value.length;
                const end = el.selectionEnd ?? el.value.length;
                const before = el.value.slice(0, start);
                const after = el.value.slice(end);
                el.value = before + token + after;
                el.focus();
                el.setSelectionRange(start + token.length, start + token.length);
                el.dispatchEvent(new Event('input', { bubbles: true }));
                return;
            }
            this.copyToken(token);
        },
        copyToken(token) {
            const fallbackCopy = (text) => {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(token).catch(() => fallbackCopy(token));
            } else {
                fallbackCopy(token);
            }
            this.copiedKey = token;
            setTimeout(() => {
                if (this.copiedKey === token) this.copiedKey = null;
            }, 1500);
        }
    }"
    class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 p-3 space-y-2.5"
>
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
            <a
                href="{{ \App\Filament\Pages\StoreSettings::getUrl() }}"
                class="font-medium text-primary-600 hover:underline"
            >
                Manage Placeholders →
            </a>
        </div>
    </div>

    <p class="text-[11px] text-gray-500 dark:text-gray-400">
        Copy and paste these placeholders into your content fields to dynamically insert global site values.
    </p>

    <div class="space-y-3">
        @foreach ($variables as $cat => $items)
            <div class="space-y-1.5">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ $categories[$cat] ?? $cat }}
                </div>
                <div class="space-y-1.5">
                    @foreach ($items as $var)
                        @php
                            $resolvedValue = $var['value'] ?? $var['sample_value'] ?? '';
                        @endphp
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 dark:border-white/15 bg-white dark:bg-gray-900 shadow-2xs overflow-hidden">
                            <button
                                type="button"
                                title="{{ $var['description'] ?? '' }}@if($resolvedValue !== '') — {{ $resolvedValue }}@endif"
                                x-on:click="insertToken(@js($var['token']))"
                                class="flex-1 min-w-0 px-2.5 py-1.5 text-left hover:bg-primary-50 dark:hover:bg-primary-500/10 transition flex flex-col gap-0.5"
                            >
                                <span class="text-xs font-mono font-medium text-gray-800 dark:text-gray-200 truncate">{{ $var['token'] }}</span>
                                @if ($resolvedValue !== '')
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $resolvedValue }}</span>
                                @endif
                            </button>
                            <button
                                type="button"
                                title="Copy {{ $var['token'] }}"
                                x-on:click="copyToken(@js($var['token']))"
                                class="shrink-0 px-2.5 py-1.5 text-[11px] font-medium border-l border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 hover:text-primary-600 hover:bg-gray-50 dark:hover:bg-white/5 self-stretch flex items-center"
                            >
                                <span x-show="copiedKey !== @js($var['token'])">Copy</span>
                                <span x-show="copiedKey === @js($var['token'])" class="text-emerald-600 font-semibold">Copied!</span>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
