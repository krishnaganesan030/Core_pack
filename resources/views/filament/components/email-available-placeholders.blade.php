@php
    $key = strtolower(trim((string) ($get('key') ?? '')));
    $tokens = match (true) {
        in_array($key, ['welcome', 'welcome-email'], true) => ['{{ customer_name }}', '{{ login_url }}', '{{ shop_url }}'],
        in_array($key, ['password-reset', 'password-reset-success', 'otp', 'verification'], true) => ['{{ customer_name }}', '{{ otp_code }}', '{{ expiry_minutes }}'],
        $key === 'password-changed' => ['{{ customer_name }}', '{{ changed_at }}', '{{ login_url }}'],
        $key === 'order-confirmed' => ['{{ customer_name }}', '{{ order_number }}', '{{ order_total }}', '{{ order_items }}', '{{ order_url }}'],
        $key === 'order-shipped' => ['{{ customer_name }}', '{{ order_number }}', '{{ tracking_number }}', '{{ carrier_name }}', '{{ tracking_url }}', '{{ delivery_date }}'],
        $key === 'order-delivered' => ['{{ customer_name }}', '{{ order_number }}', '{{ delivered_date }}', '{{ review_url }}'],
        $key === 'order-cancelled' => ['{{ customer_name }}', '{{ order_number }}', '{{ cancellation_reason }}', '{{ refund_amount }}'],
        $key === 'order-return-requested' => ['{{ customer_name }}', '{{ order_number }}', '{{ return_reason }}', '{{ return_status }}'],
        $key === 'newsletter' => ['{{ subscriber_name }}', '{{ campaign_title }}', '{{ unsubscribe_url }}'],
        default => ['{{ customer_name }}', '{{ order_number }}', '{{ otp_code }}', '{{ delivery_date }}'],
    };
@endphp

<div x-data="{ copied: null }" class="space-y-2 pt-1">
    <div class="text-xs font-semibold text-gray-700 dark:text-gray-200">
        Dynamic Variables
    </div>
    <p class="text-[11px] text-gray-500 dark:text-gray-400">
        Dynamic placeholders will be replaced with values dynamically.
    </p>
    <div class="flex flex-wrap gap-1.5">
        @foreach ($tokens as $tok)
            <div class="inline-flex items-center rounded-lg border border-gray-200 dark:border-white/15 bg-white dark:bg-gray-900 shadow-2xs overflow-hidden">
                <span class="px-2 py-1 text-xs font-mono text-gray-800 dark:text-gray-200">{{ $tok }}</span>
                <button
                    type="button"
                    x-on:click="(() => { const t = @js($tok); const fb = () => { const ta = document.createElement('textarea'); ta.value = t; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(ta); }; if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).catch(fb); } else { fb(); } })(); copied = @js($tok); setTimeout(() => { if (copied === @js($tok)) copied = null; }, 1500);"
                    class="px-1.5 py-1 text-[11px] border-l border-gray-200 dark:border-white/10 text-gray-500 hover:text-primary-600"
                >
                    <span x-show="copied !== @js($tok)">Copy</span>
                    <span x-show="copied === @js($tok)" class="text-emerald-600 font-semibold">Copied!</span>
                </button>
            </div>
        @endforeach
    </div>
</div>
