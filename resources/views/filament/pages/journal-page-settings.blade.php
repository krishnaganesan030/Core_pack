<x-filament-panels::page>
    @php
        $blogs = $this->availableBlogs();
        $gridBlogs = $this->gridBlogs();
        $maxBlogs = max(1, (int) ($state['journal_grid']['max_blogs'] ?? 3));
        $tabs = [
            ['key' => 'hero', 'num' => 1, 'label' => 'Page Header'],
            ['key' => 'journal_grid', 'num' => 2, 'label' => 'Featured & Journal Grid'],
            ['key' => 'newsletter', 'num' => 3, 'label' => 'Newsletter'],
        ];
    @endphp

    <div
        x-data="{
            activeTab: 'hero',
            reorderMode: false,
            dragBlogId: null,
            moveBlog(targetId) {
                if (!this.dragBlogId || Number(this.dragBlogId) === Number(targetId)) return;
                const container = this.$refs.blogList;
                const items = Array.from(container.querySelectorAll('[data-blog-id]'));
                const draggedEl = items.find(el => Number(el.dataset.blogId) === Number(this.dragBlogId));
                const targetEl = items.find(el => Number(el.dataset.blogId) === Number(targetId));
                if (!draggedEl || !targetEl) return;
                const draggedIdx = items.indexOf(draggedEl);
                const targetIdx = items.indexOf(targetEl);
                if (draggedIdx < targetIdx) {
                    targetEl.after(draggedEl);
                } else {
                    targetEl.before(draggedEl);
                }
                const orderedIds = Array.from(container.querySelectorAll('[data-blog-id]')).map(el => Number(el.dataset.blogId));
                this.dragBlogId = null;
                $wire.reorderBlogs(orderedIds);
            }
        }"
        class="space-y-6"
    >
        <!-- Top Header Bar -->
        <header class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <a href="{{ $this->backUrl() }}" class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Back to Site Content">
                    <x-filament::icon icon="heroicon-o-arrow-left" class="size-4" />
                </a>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Journal</h1>
                    <x-filament::badge color="{{ $pageStatus === 'active' ? 'success' : 'gray' }}">{{ ucfirst($pageStatus) }}</x-filament::badge>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <select wire:model="pageStatus" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#1F4D1A] focus:outline-none">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <x-filament::button size="sm" color="primary" icon="heroicon-o-check" wire:click="save">
                    Save Changes
                </x-filament::button>
            </div>
        </header>

        <!-- Section Tabs Card -->
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <nav class="flex flex-wrap gap-2">
                @foreach ($tabs as $tab)
                    <button
                        type="button"
                        @click="activeTab = '{{ $tab['key'] }}'"
                        :class="activeTab === '{{ $tab['key'] }}' ? 'bg-[#111111] text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100'"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition"
                    >
                        <span
                            :class="activeTab === '{{ $tab['key'] }}' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'"
                            class="flex size-5 items-center justify-center rounded-full text-[10px] font-bold"
                        >
                            {{ $tab['num'] }}
                        </span>
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </nav>
        </div>

        <!-- Section 01: Page Header -->
        <div x-show="activeTab === 'hero'" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 01</span>
                <h3 class="text-base font-bold text-slate-900">Page Header</h3>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Page Title</label>
                    <input type="text" wire:model.blur="state.hero.heading" placeholder="Enter page title..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Intro Subtitle (Right Side)</label>
                    <textarea rows="2" wire:model.blur="state.hero.tagline" placeholder="Enter intro subtitle..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
                </div>
            </div>
        </div>

        <!-- Section 02: Featured Blog & Journal Grid -->
        <div x-show="activeTab === 'journal_grid'" x-cloak class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 02</span>
                <h3 class="text-base font-bold text-slate-900">Featured Cover Story &amp; Journal Grid</h3>
            </div>

            <!-- Featured Blog (Cover Story) + 2-Color Eyebrow Fields -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-5 space-y-4">
                <h4 class="text-sm font-bold text-slate-900">Featured Blog (Cover Story Banner)</h4>
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Cover Story Label (Gray Text)</label>
                        <input type="text" wire:model.blur="state.journal_grid.eyebrow_primary" placeholder="Enter cover story label..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Accent Label (Green Text)</label>
                        <input type="text" wire:model.blur="state.journal_grid.eyebrow_accent" placeholder="Enter green accent text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Featured Button Text</label>
                        <input type="text" wire:model.blur="state.journal_grid.featured_button_label" placeholder="Enter button text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Journal Grid -->
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Blogs to Show (Below Featured)</label>
                    <input type="number" min="1" max="12" wire:model.live="state.journal_grid.max_blogs" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Card Link Text</label>
                    <input type="text" wire:model.blur="state.journal_grid.button_label" placeholder="Enter card link text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
            </div>

            <!-- All Blogs: Choose 1 Featured + 3 Grid Blogs -->
            <div class="border-t border-slate-100 pt-5 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">All Blogs (Choose 1 Featured + {{ $maxBlogs }} Grid Blogs)</h4>
                        <p class="text-xs text-slate-500">Choose any 1 blog as Featured (Cover Story). The first {{ $maxBlogs }} remaining blogs are shown in the grid below. Click Reorder to drag.</p>
                    </div>
                    <button
                        type="button"
                        @click="reorderMode = !reorderMode"
                        :class="reorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                        title="Toggle drag-and-drop reorder"
                    >
                        <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-4" />
                        <span x-text="reorderMode ? 'Done' : 'Reorder'"></span>
                    </button>
                </div>

                @php $gridShownCount = 0; @endphp
                <div x-ref="blogList" class="space-y-2.5">
                    @forelse ($gridBlogs as $idx => $gBlog)
                        @php
                            $isFeat = (bool) ($gBlog['is_featured'] ?? false);
                            $isShownInGrid = false;
                            if (! $isFeat && $gridShownCount < $maxBlogs) {
                                $isShownInGrid = true;
                                $gridShownCount++;
                            }
                        @endphp
                        <div
                            wire:key="grid-blog-{{ $gBlog['id'] }}"
                            data-blog-id="{{ $gBlog['id'] }}"
                            :draggable="reorderMode ? 'true' : 'false'"
                            @dragstart="if (!reorderMode) { $event.preventDefault(); return; } dragBlogId = {{ $gBlog['id'] }}"
                            @dragover.prevent="if (reorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                            @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                            @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (reorderMode) moveBlog({{ $gBlog['id'] }})"
                            @dragend="dragBlogId = null"
                            :class="reorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                            @class([
                                'flex items-center justify-between gap-3 rounded-xl border px-4 py-3 transition shadow-xs',
                                'border-[#1F4D1A] bg-lime-50/30' => $isFeat,
                                'border-slate-200 bg-white' => ! $isFeat,
                            ])
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span x-show="reorderMode" x-cloak class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                <button
                                    type="button"
                                    wire:click="setFeaturedBlog({{ $gBlog['id'] }})"
                                    @class([
                                        'shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold transition',
                                        'bg-[#1F4D1A] text-white' => $isFeat,
                                        'border border-slate-300 bg-white text-slate-600 hover:border-[#1F4D1A] hover:text-[#1F4D1A]' => ! $isFeat,
                                    ])
                                >
                                    {{ $isFeat ? '★ Featured' : 'Set Featured' }}
                                </button>
                                <span class="truncate text-sm font-semibold text-slate-900">{{ $gBlog['title'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $gBlog['category'] }}</span>
                                @if ($isFeat)
                                    <span class="rounded-full bg-black px-2.5 py-0.5 text-[10px] font-bold text-white">Cover Story</span>
                                @elseif ($isShownInGrid)
                                    <span class="rounded-full bg-lime-100 px-2.5 py-0.5 text-[10px] font-bold text-[#1F4D1A]">Shown</span>
                                @else
                                    <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[10px] font-medium text-zinc-500">Hidden</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                            No blogs available.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Section 03: Newsletter -->
        <div x-show="activeTab === 'newsletter'" x-cloak class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 03</span>
                <h3 class="text-base font-bold text-slate-900">Newsletter Banner</h3>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Eyebrow Label</label>
                    <input type="text" wire:model.blur="state.newsletter.subline" placeholder="Enter eyebrow label..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Heading</label>
                    <input type="text" wire:model.blur="state.newsletter.heading" placeholder="Enter heading..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Subtitle</label>
                <textarea rows="2" wire:model.blur="state.newsletter.tagline" placeholder="Enter subtitle..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Email Input Placeholder</label>
                    <input type="text" wire:model.blur="state.newsletter.email_placeholder" placeholder="Enter email placeholder..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Text</label>
                    <input type="text" wire:model.blur="state.newsletter.button_label" placeholder="Enter button text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Link</label>
                    <input type="text" wire:model.blur="state.newsletter.button_url" placeholder="/newsletter" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
