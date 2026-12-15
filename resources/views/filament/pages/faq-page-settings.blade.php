<x-filament-panels::page>
    @php
        $tree = $this->parentChildTree();
        $tabs = [
            ['key' => 'hero', 'num' => 1, 'label' => 'Page Header'],
            ['key' => 'faq_display', 'num' => 2, 'label' => 'Display & Ordering'],
            ['key' => 'cta', 'num' => 3, 'label' => 'Bottom Contact CTA'],
        ];
    @endphp

    <div
        x-data="{
            activeTab: 'hero',
            dragParentId: null,
            dragChildId: null,
            dragChildParentId: null,
            moveParent(targetId) {
                if (!this.dragParentId || this.dragParentId === targetId) return;
                const container = this.$refs.parentList;
                const items = Array.from(container.querySelectorAll('[data-parent-id]'));
                const draggedEl = items.find(el => Number(el.dataset.parentId) === Number(this.dragParentId));
                const targetEl = items.find(el => Number(el.dataset.parentId) === Number(targetId));
                if (!draggedEl || !targetEl) return;
                const draggedIdx = items.indexOf(draggedEl);
                const targetIdx = items.indexOf(targetEl);
                if (draggedIdx < targetIdx) {
                    targetEl.after(draggedEl);
                } else {
                    targetEl.before(draggedEl);
                }
                const orderedIds = Array.from(container.querySelectorAll('[data-parent-id]')).map(el => Number(el.dataset.parentId));
                this.dragParentId = null;
                $wire.reorderParentCategories(orderedIds);
            },
            moveChild(parentId, targetFaqId) {
                if (!this.dragChildId || Number(this.dragChildParentId) !== Number(parentId) || Number(this.dragChildId) === Number(targetFaqId)) return;
                const container = document.querySelector(`[data-child-list='${parentId}']`);
                if (!container) return;
                const items = Array.from(container.querySelectorAll('[data-faq-id]'));
                const draggedEl = items.find(el => Number(el.dataset.faqId) === Number(this.dragChildId));
                const targetEl = items.find(el => Number(el.dataset.faqId) === Number(targetFaqId));
                if (!draggedEl || !targetEl) return;
                const draggedIdx = items.indexOf(draggedEl);
                const targetIdx = items.indexOf(targetEl);
                if (draggedIdx < targetIdx) {
                    targetEl.after(draggedEl);
                } else {
                    targetEl.before(draggedEl);
                }
                const orderedIds = Array.from(container.querySelectorAll('[data-faq-id]')).map(el => Number(el.dataset.faqId));
                this.dragChildId = null;
                this.dragChildParentId = null;
                $wire.reorderChildFaqs(Number(parentId), orderedIds);
            }
        }"
        class="space-y-6"
    >
        <!-- Top Header Bar -->
        <header class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <a href="{{ $this->backUrl() }}" class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Back to FAQs">
                    <x-filament::icon icon="heroicon-o-arrow-left" class="size-4" />
                </a>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">FAQ Page</h1>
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

        <!-- Section 02: Display & Parent-Child Ordering -->
        <div x-show="activeTab === 'faq_display'" x-cloak class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 02</span>
                <h3 class="text-base font-bold text-slate-900">Display &amp; Parent–Child Ordering</h3>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Categories to Show</label>
                    <input type="number" min="1" max="50" wire:model.blur="state.faq_display.max_categories" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Questions Per Category</label>
                    <input type="number" min="1" max="50" wire:model.blur="state.faq_display.max_questions_per_category" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5 space-y-4">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Parent (Category) &amp; Child (FAQ) Drag-and-Drop Order</h4>
                    <p class="text-xs text-slate-500">Drag categories to reorder parents, or drag questions inside a category to reorder children. Integer sort orders update automatically.</p>
                </div>

                <div x-ref="parentList" class="space-y-4">
                    @forelse ($tree as $parent)
                        <div
                            wire:key="faq-parent-{{ $parent['id'] }}"
                            data-parent-id="{{ $parent['id'] }}"
                            draggable="true"
                            @dragstart.self="dragParentId = {{ $parent['id'] }}; dragChildId = null"
                            @dragover.prevent="if (dragParentId) $el.classList.add('ring-2', 'ring-[#1F4D1A]')"
                            @dragleave="$el.classList.remove('ring-2', 'ring-[#1F4D1A]')"
                            @drop.prevent="$el.classList.remove('ring-2', 'ring-[#1F4D1A]'); if (dragParentId) moveParent({{ $parent['id'] }})"
                            @dragend="dragParentId = null"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3 transition"
                        >
                            <!-- Parent Header -->
                            <div class="flex flex-wrap items-center justify-between gap-2 cursor-grab active:cursor-grabbing">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                    <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                        Order {{ $parent['sort_order'] }}
                                    </span>
                                    <span class="text-sm font-bold text-slate-900">{{ $parent['name'] }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $parent['status'] === 'Active' ? 'bg-[#111111] text-white' : 'bg-zinc-200 text-zinc-600' }}">
                                        {{ $parent['status'] }}
                                    </span>
                                </div>
                                <span class="text-xs font-medium text-slate-500">{{ count($parent['faqs']) }} FAQs</span>
                            </div>

                            <!-- Child FAQs (Strictly Scoped to Same Parent) -->
                            @if (! empty($parent['faqs']))
                                <div data-child-list="{{ $parent['id'] }}" class="space-y-2 pl-6 border-l-2 border-slate-200">
                                    @foreach ($parent['faqs'] as $child)
                                        <div
                                            wire:key="faq-child-{{ $child['id'] }}"
                                            data-faq-id="{{ $child['id'] }}"
                                            draggable="true"
                                            @dragstart.stop="dragChildId = {{ $child['id'] }}; dragChildParentId = {{ $parent['id'] }}; dragParentId = null"
                                            @dragover.prevent.stop="if (dragChildId && Number(dragChildParentId) === {{ $parent['id'] }}) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @dragleave.stop="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @drop.prevent.stop="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); moveChild({{ $parent['id'] }}, {{ $child['id'] }})"
                                            @dragend.stop="dragChildId = null; dragChildParentId = null"
                                            class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2 cursor-grab active:cursor-grabbing transition"
                                        >
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="text-slate-400 select-none text-xs">⋮⋮</span>
                                                <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">#{{ $child['sort_order'] }}</span>
                                                <span class="truncate text-xs font-medium text-slate-800">{{ $child['question'] }}</span>
                                            </div>
                                            <span class="shrink-0 text-[10px] font-semibold {{ $child['is_published'] ? 'text-[#1F4D1A]' : 'text-zinc-400' }}">
                                                {{ $child['is_published'] ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="pl-6 text-xs text-slate-400">No FAQs in this category yet.</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-400">
                            No FAQ categories found. Create categories in Admin → FAQ Categories first.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Section 03: Bottom Contact CTA -->
        <div x-show="activeTab === 'cta'" x-cloak class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 03</span>
                <h3 class="text-base font-bold text-slate-900">Bottom Contact CTA</h3>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">CTA Heading</label>
                    <input type="text" wire:model.blur="state.cta.heading" placeholder="Enter CTA heading..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">CTA Subtitle</label>
                    <textarea rows="2" wire:model.blur="state.cta.tagline" placeholder="Enter CTA subtitle..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Text</label>
                    <input type="text" wire:model.blur="state.cta.button_label" placeholder="Enter button text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Link</label>
                    <input type="text" wire:model.blur="state.cta.button_url" placeholder="Enter button URL..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
