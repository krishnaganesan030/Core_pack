<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-64 flex-1">
                <label for="site-content-search" class="mb-1 block text-xs font-medium text-slate-600">Find a page</label>
                <input id="site-content-search" type="search" wire:model.live.debounce.250ms="searchTerm" placeholder="Search page names" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none focus:ring-2 focus:ring-[#1F4D1A]/20">
            </div>
            <div class="w-full sm:w-48">
                <label for="site-content-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select id="site-content-status" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">All statuses</option>
                    <option value="Published">Published</option>
                    <option value="Draft">Draft</option>
                </select>
            </div>
        </div>

        @foreach ($groups as $group)
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">{{ $group['title'] }}</h3>
                </div>
                <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($group['pages'] as $page)
                        <a href="{{ $page['edit_url'] }}" class="group rounded-lg border border-slate-200 p-4 transition hover:border-[#1F4D1A] hover:bg-lime-50/40">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h4 class="font-medium text-slate-900">{{ $page['title'] }}</h4>
                                    <p class="mt-1 text-xs text-slate-500">{{ $page['section_count'] }} {{ \Illuminate\Support\Str::plural('section', $page['section_count']) }}</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $page['status'] }}</span>
                            </div>
                            <span class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-[#1F4D1A]">Edit content <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        @foreach ($screenGroups as $group)
            <details class="group rounded-xl border border-slate-200 bg-white shadow-sm" @if ($showAdditionalScreens) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 font-semibold text-slate-800 hover:bg-slate-50" aria-label="Toggle {{ $group['title'] }}">
                    <div class="flex items-center gap-2">
                        <span>{{ $group['title'] }}</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-normal text-slate-600">{{ count($group['pages']) }} screens</span>
                    </div>
                    <span class="inline-flex size-7 items-center justify-center rounded-lg text-[#1F4D1A] transition group-hover:bg-lime-50" aria-hidden="true">
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4 transition-transform duration-200 group-open:rotate-180" />
                    </span>
                </summary>
                <div class="border-t border-slate-100 p-4">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($group['pages'] as $page)
                            <a href="{{ $page['edit_url'] }}" class="group rounded-lg border border-slate-200 p-4 transition hover:border-[#1F4D1A] hover:bg-lime-50/40">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h4 class="font-medium text-slate-900">{{ $page['title'] }}</h4>
                                        <p class="mt-1 text-xs text-slate-500">{{ $page['section_count'] }} {{ \Illuminate\Support\Str::plural('section', $page['section_count']) }}</p>
                                    </div>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $page['status'] }}</span>
                                </div>
                                <span class="mt-4 inline-flex text-sm font-medium text-[#1F4D1A]">Edit content →</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </details>
        @endforeach

        @if ($groups->isEmpty() && $screenGroups->isEmpty() && $additionalPages->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-10 text-center">
                <h2 class="font-semibold text-slate-900">No pages match</h2>
                <p class="mt-1 text-sm text-slate-600">Try a different page name or status.</p>
            </div>
        @endif

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div>
                <h3 class="font-medium text-slate-900">Legal policies</h3>
                <p class="mt-1 text-sm text-slate-600">Terms, privacy, shipping, returns, and other policy pages are managed in CMS Pages.</p>
            </div>
            <span class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600">{{ $policyCount }} policies</span>
        </section>
    </div>
</x-filament-panels::page>
