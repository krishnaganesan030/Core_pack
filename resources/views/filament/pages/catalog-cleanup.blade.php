<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Dry-Run Preview Report" description="Shows exact counts of unreferenced demo catalog items that can be removed while strictly preserving all orders and order-referenced items.">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-900/40 dark:bg-rose-950/20">
                    <h3 class="text-sm font-semibold text-rose-800 dark:text-rose-300">Removable (Unreferenced by Orders)</h3>
                    <dl class="mt-3 space-y-1.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Products</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['removable']['products_count'] ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Categories</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['removable']['categories_count'] ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Media Files</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['removable']['media_count'] ?? 0 }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                    <h3 class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Strictly Preserved</h3>
                    <dl class="mt-3 space-y-1.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Orders</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['preserved']['orders_count'] ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Order Items</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['preserved']['order_items_count'] ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Order-Referenced Products</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['preserved']['protected_products_count'] ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600 dark:text-gray-400">Order-Referenced Categories</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ $preview['preserved']['protected_categories_count'] ?? 0 }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <x-filament::button color="gray" wire:click="refreshPreview">
                    Refresh Preview
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section heading="Execute Order-Safe Cleanup" description="Type CLEANUP CATALOG and complete Cloudflare Turnstile verification to proceed.">
            <form wire:submit="runCleanup" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-950 dark:text-white" for="confirmationPhrase">
                        Type <code>CLEANUP CATALOG</code> to confirm
                    </label>
                    <input
                        id="confirmationPhrase"
                        type="text"
                        wire:model="confirmationPhrase"
                        placeholder="CLEANUP CATALOG"
                        class="fi-input mt-1.5 block w-full max-w-md rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-white/5"
                    >
                    @error('confirmationPhrase')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div wire:ignore>
                    <div
                        id="cf-turnstile-widget"
                        class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.site_key') }}"
                        data-callback="onTurnstileSuccess"
                        data-expired-callback="onTurnstileExpired"
                    ></div>
                </div>
                @error('turnstileToken')
                    <p class="text-sm text-danger-600">{{ $message }}</p>
                @enderror

                <div>
                    <x-filament::button type="submit" color="danger">
                        Run Order-Safe Catalog Cleanup
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>
    </div>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script>
        function onTurnstileSuccess(token) {
            @this.set('turnstileToken', token);
        }
        function onTurnstileExpired() {
            @this.set('turnstileToken', '');
        }
        window.addEventListener('reset-turnstile', function () {
            if (window.turnstile) {
                window.turnstile.reset('#cf-turnstile-widget');
            }
        });
    </script>
</x-filament-panels::page>
