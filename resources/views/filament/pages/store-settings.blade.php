<x-filament-panels::page>
    <style>
        .ss-store-settings-form .fi-input {
            border: 1px solid #d1d5db !important;
            border-radius: 0.5rem !important;
            padding: 0.55rem 0.75rem !important;
            background-color: #ffffff !important;
            font-size: 0.875rem !important;
            line-height: 1.35 !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .ss-store-settings-form .fi-input:focus {
            outline: none !important;
            border-color: #1F4D1A !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
        }
        .ss-store-settings-form .ss-sticky-bar {
            background-color: #ffffff !important;
            z-index: 30;
        }
    </style>
    <form wire:submit="save" class="ss-store-settings-form space-y-6">
        <div class="ss-sticky-bar sticky top-16 z-30 flex items-center justify-between p-4 bg-white border border-gray-200 dark:border-white/10 rounded-xl shadow-sm">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Store Settings</span>
            </div>
            <x-filament::button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="save">Save changes</x-filament::button>
        </div>

        @php
            $generalDescription = 'Single source of truth for store identity and contact details, and for the '
                . implode(', ', array_map(fn (string $t): string => '{'.'{'.$t.'}'.'}', ['site_name', 'company_name', 'support_email', 'contact_phone', 'company_address', 'support_hours']))
                . ' placeholders you can use in Site Content, CMS / Policy pages, and Email Templates.';
        @endphp
        <x-filament::section heading="General Settings" :description="$generalDescription">
            @php($generalFields = [
                'site_name' => 'Store / Site name',
                'company_name' => 'Company name',
                'contact_email' => 'Contact email',
                'contact_phone' => 'Contact phone',
                'support_availability' => 'Support availability',
                'support_hours' => 'Support hours',
                'company_address' => 'Company address',
                'support_message' => 'Customer support message',
                'copyright_text' => 'Copyright text',
            ])
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($generalFields as $key => $label)
                    <label class="space-y-2 {{ in_array($key, ['company_address', 'support_message', 'copyright_text'], true) ? 'md:col-span-2' : '' }}" for="{{ $key }}">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                        @if ($key === 'company_address' || $key === 'support_message' || $key === 'copyright_text')
                            <textarea id="{{ $key }}" wire:model="settings.{{ $key }}" rows="{{ $key === 'company_address' || $key === 'support_message' ? 3 : 2 }}" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5"></textarea>
                        @else
                            <input id="{{ $key }}" wire:model="settings.{{ $key }}" type="{{ $key === 'contact_email' ? 'email' : 'text' }}" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                        @endif
                        @php($fieldPlaceholderKey = match ($key) {
                            'site_name' => 'site_name',
                            'company_name' => 'company_name',
                            'contact_email' => 'support_email',
                            'contact_phone' => 'contact_phone',
                            'support_hours' => 'support_hours',
                            'company_address' => 'company_address',
                            default => null,
                        })
                        @if ($fieldPlaceholderKey)
                            <span class="block text-xs text-gray-500">Placeholder: <code class="font-mono text-emerald-700">&#123;&#123;{{ $fieldPlaceholderKey }}&#125;&#125;</code></span>
                        @endif
                        @error("settings.{$key}") <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    </label>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Logo Settings" description="Choose from Media Library or upload from your device.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($logoSettings as $key => $label)
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                            @if (! empty($settings[$key]))
                                <button
                                    type="button"
                                    wire:click="removeLogo('{{ $key }}')"
                                    wire:confirm="Remove {{ $label }}?"
                                    class="text-xs font-semibold text-rose-600 hover:underline"
                                >
                                    Delete
                                </button>
                            @endif
                        </div>

                        @if (! empty($settings[$key]))
                            <div class="flex h-24 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5">
                                <img class="max-h-16 max-w-full object-contain" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings[$key]) }}" alt="{{ $label }} preview">
                            </div>
                        @endif

                        <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-white/15 p-4 text-center space-y-1.5 bg-gray-50/40 dark:bg-white/5">
                            <button
                                type="button"
                                wire:click="openLogoMediaPicker('{{ $key }}')"
                                class="text-xs font-semibold text-amber-700 hover:underline"
                            >
                                Choose media
                            </button>
                            <div class="text-[11px] text-gray-400">or</div>
                            <label for="upload-{{ $key }}" class="inline-block cursor-pointer text-xs font-semibold text-amber-700 hover:underline">
                                Upload from device
                                <input id="upload-{{ $key }}" type="file" wire:model="uploads.{{ $key }}" accept=".jpg,.jpeg,.png,.webp" class="hidden">
                            </label>
                        </div>
                        @error("uploads.{$key}") <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        @if ($activeLogoPickerKey)
            @php($pData = $this->pickerBrowserData)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" wire:click.self="closeLogoMediaPicker">
                <div class="w-full max-w-2xl max-h-[80vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 p-5 space-y-3 shadow-xl">
                    <div class="flex items-center justify-between shrink-0">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">Choose from Media Library</span>
                        <button type="button" wire:click="closeLogoMediaPicker" class="text-sm font-bold text-gray-400 hover:text-gray-600">✕</button>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                        <div class="flex flex-wrap items-center gap-1 text-xs">
                            <button type="button" wire:click="openPickerFolder('')" class="rounded px-2 py-0.5 {{ $mediaPickerPath === '' ? 'bg-[#1F4D1A] text-white font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">All Media</button>
                            @foreach ($pData['breadcrumbs'] as $crumb)
                                <span class="text-gray-400">/</span>
                                <button type="button" wire:click="openPickerFolder(@js($crumb['path']))" class="rounded px-2 py-0.5 {{ $loop->last ? 'bg-[#1F4D1A] text-white font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">{{ $crumb['label'] }}</button>
                            @endforeach
                        </div>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="mediaPickerSearch"
                            placeholder="Search filename..."
                            class="rounded-lg border border-gray-200 dark:border-white/15 px-3 py-1.5 text-xs"
                        />
                    </div>
                    <div class="overflow-y-auto space-y-3 flex-1 pr-1">
                        @if ($pData['subfolders'] !== [])
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach ($pData['subfolders'] as $fPath => $fCount)
                                    <button type="button" wire:click="openPickerFolder(@js($fPath))" class="flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-left hover:border-[#1F4D1A]">
                                        <x-filament::icon icon="heroicon-s-folder" class="size-5 text-amber-500 shrink-0" />
                                        <span class="truncate text-xs font-semibold text-gray-800">{{ basename($fPath) }}</span>
                                        <span class="ml-auto text-[10px] text-gray-500">{{ $fCount }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                            @foreach ($pData['files'] as $pAsset)
                                @php($pUrl = $pAsset->media()->first()?->getUrl() ?? '')
                                <button
                                    type="button"
                                    wire:click="selectMediaForLogo({{ $pAsset->id }})"
                                    class="rounded-xl border border-gray-200 dark:border-white/10 p-1.5 hover:border-[#1F4D1A] transition text-left"
                                >
                                    <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden mb-1">
                                        @if ($pUrl)
                                            <img src="{{ $pUrl }}" alt="{{ $pAsset->title }}" class="h-full w-full object-cover" />
                                        @endif
                                    </div>
                                    <div class="truncate text-[10px] font-medium text-gray-700 dark:text-gray-200">{{ basename((string) $pAsset->original_filename) }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <x-filament::section heading="Theme & Frontend Customization" description="Configure primary & secondary brand colors, storefront typography, and custom CSS & JavaScript (served to the storefront via GET /api/site-settings/design).">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Primary Color -->
                <div class="space-y-2">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="primary_color">Primary Brand Color</label>
                    <div class="flex items-center gap-3">
                        <input type="color" wire:model.live="settings.primary_color" class="h-10 w-14 cursor-pointer rounded border border-gray-300 p-1 dark:border-white/10 dark:bg-white/5">
                        <input id="primary_color" wire:model="settings.primary_color" type="text" placeholder="#111111" class="fi-input block w-full rounded-lg border-gray-300 font-mono shadow-sm dark:border-white/10 dark:bg-white/5">
                    </div>
                    @error('settings.primary_color') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    <p class="text-xs text-gray-500">Main storefront accent color for buttons, active tabs, and highlights.</p>
                </div>

                <!-- Secondary Color -->
                <div class="space-y-2">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="secondary_color">Secondary Brand Color</label>
                    <div class="flex items-center gap-3">
                        <input type="color" wire:model.live="settings.secondary_color" class="h-10 w-14 cursor-pointer rounded border border-gray-300 p-1 dark:border-white/10 dark:bg-white/5">
                        <input id="secondary_color" wire:model="settings.secondary_color" type="text" placeholder="#F59E0B" class="fi-input block w-full rounded-lg border-gray-300 font-mono shadow-sm dark:border-white/10 dark:bg-white/5">
                    </div>
                    @error('settings.secondary_color') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    <p class="text-xs text-gray-500">Secondary accent color for badges, star ratings, and alerts.</p>
                </div>

                <!-- Base Font Family -->
                <div class="space-y-2">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="font_family_base">Base Font Family (Body)</label>
                    <input id="font_family_base" wire:model="settings.font_family_base" type="text" placeholder="Poppins" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                    @error('settings.font_family_base') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    <p class="text-xs text-gray-500">e.g. Poppins, Inter, Montserrat, or sans-serif.</p>
                </div>

                <!-- Heading Font Family -->
                <div class="space-y-2">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="font_family_heading">Heading Font Family</label>
                    <input id="font_family_heading" wire:model="settings.font_family_heading" type="text" placeholder="Playfair Display" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                    @error('settings.font_family_heading') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    <p class="text-xs text-gray-500">e.g. Playfair Display, Cinzel, or Cormorant Garamond.</p>
                </div>
            </div>

            <!-- Custom CSS -->
            <div class="mt-6 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="custom_css">Custom CSS Overrides</label>
                    <span class="text-xs text-gray-400 font-mono">Injected into storefront &lt;head&gt;</span>
                </div>
                <textarea
                    id="custom_css"
                    wire:model="settings.custom_css"
                    rows="5"
                    placeholder="/* Custom CSS overrides */&#10;:root {&#10;  --storefront-radius: 8px;&#10;}&#10;.btn-primary {&#10;  border-radius: var(--storefront-radius);&#10;}"
                    class="fi-input block w-full rounded-lg border-gray-300 font-mono text-xs shadow-sm dark:border-white/10 dark:bg-white/5"
                ></textarea>
                @error('settings.custom_css') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                <p class="text-xs text-gray-500">Custom CSS rules injected at runtime into the frontend storefront without touching theme files.</p>
            </div>

            <!-- Enable Custom JS Toggle & Editor Card -->
            <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-white/10 dark:bg-white/5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-gray-950 dark:text-white">Custom JavaScript Injection</h4>
                            <span
                                x-data="{ enabled: @entangle('settings.custom_js_enabled') }"
                                x-text="(enabled == '1' || enabled === true) ? 'Active' : 'Disabled'"
                                :class="(enabled == '1' || enabled === true)
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border-emerald-300'
                                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 border-gray-300'"
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors"
                            >Active</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            When enabled, the custom JavaScript below is served via <code class="rounded bg-gray-200 px-1 py-0.5 text-[11px] font-mono dark:bg-gray-700">GET /api/site-settings/design</code> for the storefront to execute.
                        </p>
                    </div>

                    <!-- Interactive Switch -->
                    <div
                        x-data="{
                            enabled: @entangle('settings.custom_js_enabled'),
                            toggle() {
                                this.enabled = (this.enabled == '1' || this.enabled === true) ? '0' : '1';
                            }
                        }"
                        class="flex items-center gap-3 shrink-0"
                    >
                        <span class="text-xs font-semibold tracking-wide text-gray-700 dark:text-gray-300" x-text="(enabled == '1' || enabled === true) ? 'ON' : 'OFF'"></span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="(enabled == '1' || enabled === true) ? 'true' : 'false'"
                            @click="toggle()"
                            class="relative inline-flex h-7 w-12 cursor-pointer items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-primary-600 focus:ring-offset-2"
                            :style="(enabled == '1' || enabled === true) ? 'background-color: #1F4D1A;' : 'background-color: #D1D5DB;'"
                        >
                            <span
                                class="inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                                :style="(enabled == '1' || enabled === true) ? 'transform: translateX(24px);' : 'transform: translateX(4px);'"
                            ></span>
                        </button>
                    </div>
                </div>

                <!-- Custom JS Textarea -->
                <div class="mt-4 space-y-2">
                    <label class="text-sm font-medium text-gray-950 dark:text-white" for="custom_js">
                        JavaScript Code
                    </label>
                    <textarea
                        id="custom_js"
                        wire:model="settings.custom_js"
                        rows="6"
                        placeholder="// Custom JavaScript (e.g. Google Analytics, Meta Pixel, chat widget scripts)&#10;document.addEventListener('DOMContentLoaded', function() {&#10;    console.log('Storefront ready');&#10;});"
                        class="fi-input block w-full rounded-lg border-gray-300 font-mono text-xs shadow-sm dark:border-white/10 dark:bg-white/5"
                    ></textarea>
                    @error('settings.custom_js') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-gray-500">Do not include <code>&lt;script&gt;</code> tags. Enter pure JavaScript only.</p>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Social Media Links" description="Only valid public profile URLs are saved.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($socialSettings as $key => $label)
                    <label class="space-y-2" for="{{ $key }}">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                        <input id="{{ $key }}" wire:model="settings.{{ $key }}" type="url" placeholder="https://" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                        @error("settings.{$key}") <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    </label>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Store Settings" description="Order numbering prefix, default shipping carrier, and checkout rate configurations.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ([
                    'order_prefix' => 'Order number prefix (e.g. ACC, ORD, SHS)',
                    'shipping_carrier_default' => 'Default shipping carrier / provider (e.g. BlueDart, Delhivery Express, Standard Delivery)',
                    'currency_code' => 'Currency code',
                    'currency_symbol' => 'Currency symbol',
                    'gstin' => 'GSTIN',
                    'minimum_order_amount' => 'Minimum order amount (₹)',
                    'free_shipping_threshold' => 'Free shipping threshold (₹)',
                    'shipping_flat' => 'Flat shipping rate (₹)',
                ] as $key => $label)
                    <label class="space-y-2" for="{{ $key }}">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                        <input id="{{ $key }}" wire:model="settings.{{ $key }}" type="{{ str_ends_with($key, '_amount') || str_contains($key, 'threshold') || $key === 'shipping_flat' ? 'number' : 'text' }}" @if (str_ends_with($key, '_amount') || str_contains($key, 'threshold') || $key === 'shipping_flat') min="0" step="0.01" @endif class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                        @error("settings.{$key}") <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    </label>
                @endforeach
                <label class="space-y-2 md:col-span-2" for="store_state">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Supplier state (GST Supply Location) <span class="text-danger-600">*</span></span>
                    <select id="store_state" wire:model="settings.store_state" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                        <option value="">Select Supplier State</option>
                        @foreach ([
                            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
                            'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
                            'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
                            'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan',
                            'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
                            'Uttarakhand', 'West Bengal',
                        ] as $indianState)
                            <option value="{{ $indianState }}">{{ $indianState }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Compared against each customer's shipping state: same state &rarr; CGST + SGST, other Indian states &rarr; IGST.</p>
                    @error('settings.store_state') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
            </div>
        </x-filament::section>

        <x-filament::section heading="Order Status Auto-Scheduler" description="Automatically advance active orders through the 5 delivery tracking stages across your delivery timeline. Disabled by default until enabled for QA or automated progression.">
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50/50 p-4 dark:border-white/10 dark:bg-white/5">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">Scheduler Status:</span>
                        <x-filament::badge :color="$scheduler['enabled'] ? 'success' : 'gray'">
                            {{ $scheduler['status_label'] }}
                        </x-filament::badge>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2" for="order_scheduler_enabled">
                        <x-filament::input.checkbox id="order_scheduler_enabled" wire:model.live="settings.order_scheduler_enabled" />
                        <span class="text-sm font-medium text-gray-950 dark:text-white">Enable automatic stage updates for active orders</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-950 dark:text-white" for="shipping_delivery_days">Estimated Delivery Timeline (Days)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                id="shipping_delivery_days"
                                type="number"
                                min="1"
                                max="60"
                                wire:model.live="settings.shipping_delivery_days"
                            />
                        </x-filament::input.wrapper>
                        @error('settings.shipping_delivery_days') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                        <p class="text-xs text-gray-500">Total delivery window from Order Placed to Delivered (1–60 days).</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-950 dark:text-white" for="order_scheduler_unit">Scheduler Timing Mode</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="order_scheduler_unit" wire:model.live="settings.order_scheduler_unit">
                                <option value="days">Days (Normal — e.g. 6 days real-time delivery)</option>
                                <option value="minutes">Minutes per Day (QA Fast Testing — 1 day = 1 minute)</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('settings.order_scheduler_unit') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                        <p class="text-xs text-gray-500">Switch to Minutes mode during QA testing to test all 3 stages in minutes.</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="text-sm font-medium text-gray-950 dark:text-white">Stage Schedule Preview</div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach ($scheduler['stages'] as $stage)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-xs dark:border-white/10 dark:bg-white/5">
                                <span class="text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ $stage['step'] }}. {{ $stage['label'] }}
                                </span>
                                <x-filament::badge color="gray">
                                    {{ $stage['offset_label'] }}
                                </x-filament::badge>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4 dark:border-white/10">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Default carrier: <strong class="text-gray-800 dark:text-gray-200">{{ $scheduler['carrier'] }}</strong>
                        · Timeline: <strong class="text-gray-800 dark:text-gray-200">{{ $scheduler['delivery_days'] }} {{ $scheduler['unit'] === 'minutes' ? \Illuminate\Support\Str::plural('minute', $scheduler['delivery_days']).' (QA fast mode)' : \Illuminate\Support\Str::plural('day', $scheduler['delivery_days']) }}</strong>
                        · Continues smoothly from any manual admin status change.
                    </p>
                    <x-filament::button
                        type="button"
                        color="primary"
                        icon="heroicon-o-play"
                        wire:click="runOrderSchedulerNow"
                        wire:loading.attr="disabled"
                        wire:target="runOrderSchedulerNow"
                    >
                        Run Scheduler Now
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Payment Settings" description="Manual payment details feed the existing payment-info API. Gateway credentials must be set in deployment secrets.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach (['bank_name' => 'Bank name', 'bank_account_name' => 'Account holder name', 'bank_account_number' => 'Account number', 'bank_ifsc' => 'IFSC code', 'upi_id' => 'UPI ID'] as $key => $label)
                    <label class="space-y-2" for="{{ $key }}">
                        <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                        <input id="{{ $key }}" wire:model="settings.{{ $key }}" type="text" autocomplete="off" class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                        @error("settings.{$key}") <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                    </label>
                @endforeach
            </div>
            <div class="mt-5 rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-400/20 dark:bg-warning-400/10 dark:text-warning-200">
                Payment mode: <strong>{{ str($paymentMode)->headline() }}</strong>. Live gateway mode, provider secret keys, and webhook secrets are deployment-managed. The current checkout API does not place customer orders or verify gateway payments.
            </div>
        </x-filament::section>

        <x-filament::section heading="SMTP Settings" description="Configure SMTP email delivery and test outgoing mail. When SMTP is Inactive, email dispatch is safely suppressed across the entire store.">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50/50 p-4 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-3">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">SMTP Status:</span>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $smtp['enabled'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' }}">
                        {{ $smtp['status_label'] }}
                    </span>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" wire:model="settings.smtp_enabled" value="1" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Allow outgoing SMTP emails</span>
                </label>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                <label class="space-y-2" for="smtp_host">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">SMTP Host</span>
                    <input id="smtp_host" wire:model="settings.smtp_host" type="text" placeholder="smtp.mailtrap.io" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_host') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="space-y-2" for="smtp_port">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Port</span>
                    <input id="smtp_port" wire:model="settings.smtp_port" type="text" placeholder="2525 / 587" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_port') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="space-y-2" for="smtp_encryption">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Encryption</span>
                    <input id="smtp_encryption" wire:model="settings.smtp_encryption" type="text" placeholder="tls / ssl" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_encryption') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="space-y-2" for="smtp_username">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Username</span>
                    <input id="smtp_username" wire:model="settings.smtp_username" type="text" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_username') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="space-y-2" for="smtp_password">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Password (Masked)</span>
                    <input id="smtp_password" wire:model="settings.smtp_password" type="password" placeholder="•••••••••••• (leave blank to keep)" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_password') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="space-y-2" for="smtp_from_address">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Sender Email (From)</span>
                    <input id="smtp_from_address" wire:model="settings.smtp_from_address" type="email" placeholder="care@accessories.com" @disabled(! ($settings['smtp_enabled'] ?? false)) class="fi-input block w-full rounded-lg border-gray-300 shadow-sm disabled:bg-gray-100 disabled:cursor-not-allowed dark:border-white/10 dark:bg-white/5">
                    @error('settings.smtp_from_address') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end border-t border-gray-200 pt-5 dark:border-white/10">
                <label class="w-full space-y-2 sm:max-w-md" for="testEmail">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">Send test email to</span>
                    <input id="testEmail" wire:model="testEmail" type="email" required class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5">
                    @error('testEmail') <span class="text-sm text-danger-600">{{ $message }}</span> @enderror
                </label>
                <x-filament::button type="button" wire:click="sendTestEmail" icon="heroicon-o-paper-airplane">Send Test Email</x-filament::button>
            </div>
        </x-filament::section>

    </form>
</x-filament-panels::page>
