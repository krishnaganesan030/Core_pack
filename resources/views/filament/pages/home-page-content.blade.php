<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Header Banner -->
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Home Page Content Management</h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="/api/home" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    View Live API →
                </a>
                <button wire:click="save" type="button" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Save All Changes
                </button>
            </div>
        </div>

        <!-- Section Navigation Tabs -->
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-2 shadow-sm">
            <nav class="flex space-x-1" aria-label="Sections">
                @php
                    $tabs = [
                        'hero' => ['1', 'Hero Banner'],
                        'featured_collections' => ['2', 'Collections'],
                        'loved_for_a_reason' => ['3', 'Loved for a Reason'],
                        'two_promotional_cards' => ['4', 'Promo Cards'],
                        'featured_products_1' => ['5', 'Carousel 1'],
                        'gift_promotion_image_text' => ['6', 'Gift Promo'],
                        'promotional_category_banners' => ['7', 'Category Banners'],
                        'gift_highlight_banner' => ['8', 'Gift Highlight'],
                        'featured_products_2' => ['9', 'Carousel 2'],
                        'large_gift_promotion_banner' => ['10', 'Large Gift Banner'],
                        'newsletter_subscription' => ['11', 'Newsletter'],
                        'footer' => ['12', 'Footer'],
                    ];
                @endphp
                @foreach ($tabs as $key => [$num, $label])
                    <button
                        type="button"
                        wire:click="setActiveSection('{{ $key }}')"
                        class="flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold transition {{ $activeSection === $key ? 'bg-emerald-600 text-white shadow' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        <span class="flex h-5 w-5 items-center justify-center rounded-full text-[10px] {{ $activeSection === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $num }}</span>
                        {{ $label }}
                    </button>
                @endforeach
            </nav>
        </div>

        <!-- Section 1: Main Hero Banner -->
        @if ($activeSection === 'hero')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 01</span>
                    <h3 class="text-lg font-bold text-slate-900">Main Hero Banner</h3>
                    <p class="text-xs text-slate-500">The primary banner at the very top of the storefront.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Banner Image</label>
                        <p class="mb-2 text-xs text-slate-500">Model wearing blazer and statement jewelry</p>
                        @if (!empty($sections['hero']['image_path']))
                            <div class="mb-3 overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ $this->getImageUrl($sections['hero']['image_path']) }}" alt="Hero banner" class="h-48 w-full object-cover">
                            </div>
                        @endif
                        <input type="file" wire:model="uploads.hero" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Main Heading</label>
                            <input type="text" wire:model="sections.hero.heading" placeholder="To Every You!" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Top-Right Tagline / Text</label>
                            <textarea wire:model="sections.hero.tagline" rows="2" placeholder="Flagship showcase notes, and practical layout advice written by our flagship interior architects." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Action Button Text</label>
                                <input type="text" wire:model="sections.hero.button_label" placeholder="EXPLORE NOW" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Button Link</label>
                                <input type="text" wire:model="sections.hero.button_url" placeholder="/shop" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 2: Featured Collections -->
        @if ($activeSection === 'featured_collections')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 02</span>
                    <h3 class="text-lg font-bold text-slate-900">Featured Collections</h3>
                    <p class="text-xs text-slate-500">Row of 4 collection cards below the hero banner.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Title</label>
                        <input type="text" wire:model="sections.featured_collections.heading" placeholder="Featured collections" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Subtitle</label>
                        <input type="text" wire:model="sections.featured_collections.subline" placeholder="These products are made sustainably based on durability and standards." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($sections['featured_collections']['cards'] as $index => $card)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                            <span class="text-xs font-bold uppercase text-slate-500">Card 0{{ $index + 1 }}</span>
                            @if (!empty($card['image_path']))
                                <img src="{{ $this->getImageUrl($card['image_path']) }}" class="h-28 w-full rounded-lg object-contain bg-white p-2">
                            @endif
                            <input type="file" wire:model="uploads.featured_collections.{{ $index }}" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-emerald-50 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-emerald-700">

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Collection Name</label>
                                <input type="text" wire:model="sections.featured_collections.cards.{{ $index }}.title" class="mt-0.5 w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Subtitle / Description</label>
                                <textarea wire:model="sections.featured_collections.cards.{{ $index }}.subtitle" rows="2" class="mt-0.5 w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Redirect Link</label>
                                <input type="text" wire:model="sections.featured_collections.cards.{{ $index }}.url" class="mt-0.5 w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Section 3: Loved for a Reason -->
        @if ($activeSection === 'loved_for_a_reason')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 03</span>
                    <h3 class="text-lg font-bold text-slate-900">Loved for a Reason</h3>
                    <p class="text-xs text-slate-500">Blue-themed collage and brand narrative section.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Main Title</label>
                            <input type="text" wire:model="sections.loved_for_a_reason.heading" placeholder="Loved for a Reason." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Description Paragraph</label>
                            <textarea wire:model="sections.loved_for_a_reason.body" rows="4" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Action Button Text</label>
                                <input type="text" wire:model="sections.loved_for_a_reason.button_label" placeholder="WHO WE ARE" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Button Link</label>
                                <input type="text" wire:model="sections.loved_for_a_reason.button_url" placeholder="/about" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Collage Gallery Photos (5 Images)</label>
                        <p class="mb-2 text-xs text-slate-500">Editorial photos arranged in the blue grid</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($sections['loved_for_a_reason']['gallery_images'] as $gIndex => $gImage)
                                <div class="rounded-lg border border-slate-200 p-2 text-center bg-slate-50">
                                    @if (!empty($gImage['image_path']))
                                        <img src="{{ $this->getImageUrl($gImage['image_path']) }}" class="h-16 w-full rounded object-cover mb-1">
                                    @endif
                                    <input type="file" wire:model="uploads.loved_gallery.{{ $gIndex }}" accept="image/*" class="w-full text-[10px] text-slate-500">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 4: Two Promotional Cards -->
        @if ($activeSection === 'two_promotional_cards')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 04</span>
                    <h3 class="text-lg font-bold text-slate-900">Two Promotional Cards</h3>
                    <p class="text-xs text-slate-500">Two side-by-side promotional lifestyle cards.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    @foreach ($sections['two_promotional_cards']['cards'] as $index => $card)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-5 space-y-4">
                            <span class="text-xs font-bold uppercase text-slate-500">Card 0{{ $index + 1 }}</span>
                            @if (!empty($card['image_path']))
                                <img src="{{ $this->getImageUrl($card['image_path']) }}" class="h-44 w-full rounded-lg object-cover">
                            @endif
                            <input type="file" wire:model="uploads.two_promotional_cards.{{ $index }}" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-emerald-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-emerald-700">

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Heading / Title</label>
                                <input type="text" wire:model="sections.two_promotional_cards.cards.{{ $index }}.title" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Button Text</label>
                                    <input type="text" wire:model="sections.two_promotional_cards.cards.{{ $index }}.button_label" placeholder="EXPLORE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Target Link</label>
                                    <input type="text" wire:model="sections.two_promotional_cards.cards.{{ $index }}.url" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Section 5: Featured Products Carousel 1 -->
        @if ($activeSection === 'featured_products_1')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 05</span>
                    <h3 class="text-lg font-bold text-slate-900">Featured Products Carousel 1</h3>
                    <p class="text-xs text-slate-500">First horizontal product slider.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Title</label>
                        <input type="text" wire:model="sections.featured_products_1.heading" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Subtitle</label>
                        <input type="text" wire:model="sections.featured_products_1.subline" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-2">Select Products for Carousel ({{ count($sections['featured_products_1']['product_ids'] ?? []) }} selected)</label>
                    <div class="grid max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-2 md:grid-cols-3 gap-2">
                        @foreach ($availableProducts as $prodId => $prodName)
                            @php $isSelected = in_array($prodId, $sections['featured_products_1']['product_ids'] ?? [], true); @endphp
                            <label class="flex items-center gap-2.5 rounded-lg border p-2 text-xs transition cursor-pointer {{ $isSelected ? 'border-emerald-500 bg-emerald-50 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                <input type="checkbox" wire:click="toggleProduct('featured_products_1', {{ $prodId }})" {{ $isSelected ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600">
                                <span class="truncate">{{ $prodName }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 6: Gift Promotion Image & Text -->
        @if ($activeSection === 'gift_promotion_image_text')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 06</span>
                    <h3 class="text-lg font-bold text-slate-900">Gift Promotion (Image & Text)</h3>
                    <p class="text-xs text-slate-500">Split layout with model photo on left and promotional copy on right.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Promotional Image</label>
                        @if (!empty($sections['gift_promotion_image_text']['image_path']))
                            <div class="mb-3 overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ $this->getImageUrl($sections['gift_promotion_image_text']['image_path']) }}" class="h-56 w-full object-cover">
                            </div>
                        @endif
                        <input type="file" wire:model="uploads.gift_promotion_image_text" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700">
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Heading</label>
                            <input type="text" wire:model="sections.gift_promotion_image_text.heading" placeholder="Beautiful Things, Meant to Be Given." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Description Paragraph</label>
                            <textarea wire:model="sections.gift_promotion_image_text.body" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Action Button Text</label>
                                <input type="text" wire:model="sections.gift_promotion_image_text.button_label" placeholder="FIND THE PERFECT GIFT" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Button Link</label>
                                <input type="text" wire:model="sections.gift_promotion_image_text.button_url" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 7: Promotional Category Banners -->
        @if ($activeSection === 'promotional_category_banners')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 07</span>
                    <h3 class="text-lg font-bold text-slate-900">Promotional Category Banners</h3>
                    <p class="text-xs text-slate-500">Two promotional banners (Statement Makers & Modern Classics).</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    @foreach ($sections['promotional_category_banners']['cards'] as $index => $card)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-5 space-y-4">
                            <span class="text-xs font-bold uppercase text-slate-500">Banner 0{{ $index + 1 }}</span>
                            @if (!empty($card['image_path']))
                                <img src="{{ $this->getImageUrl($card['image_path']) }}" class="h-44 w-full rounded-lg object-cover">
                            @endif
                            <input type="file" wire:model="uploads.promotional_category_banners.{{ $index }}" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-emerald-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-emerald-700">

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Banner Title</label>
                                <input type="text" wire:model="sections.promotional_category_banners.cards.{{ $index }}.title" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Button Text</label>
                                    <input type="text" wire:model="sections.promotional_category_banners.cards.{{ $index }}.button_label" placeholder="EXPLORE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Target Link</label>
                                    <input type="text" wire:model="sections.promotional_category_banners.cards.{{ $index }}.url" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Section 8: Gift Highlight Banner -->
        @if ($activeSection === 'gift_highlight_banner')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 08</span>
                    <h3 class="text-lg font-bold text-slate-900">Gift Highlight Banner</h3>
                    <p class="text-xs text-slate-500">Yellow campaign banner featuring luxury gold watch.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Banner Image</label>
                        @if (!empty($sections['gift_highlight_banner']['image_path']))
                            <div class="mb-3 overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ $this->getImageUrl($sections['gift_highlight_banner']['image_path']) }}" class="h-56 w-full object-cover">
                            </div>
                        @endif
                        <input type="file" wire:model="uploads.gift_highlight_banner" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700">
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Main Heading</label>
                            <input type="text" wire:model="sections.gift_highlight_banner.heading" placeholder="Meant to Be Given." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Description</label>
                            <textarea wire:model="sections.gift_highlight_banner.body" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Action Button Text</label>
                                <input type="text" wire:model="sections.gift_highlight_banner.button_label" placeholder="FIND THE PERFECT GIFT" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Button Link</label>
                                <input type="text" wire:model="sections.gift_highlight_banner.button_url" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 9: Featured Products Carousel 2 -->
        @if ($activeSection === 'featured_products_2')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 09</span>
                    <h3 class="text-lg font-bold text-slate-900">Featured Products Carousel 2</h3>
                    <p class="text-xs text-slate-500">Second horizontal product slider.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Title</label>
                        <input type="text" wire:model="sections.featured_products_2.heading" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Subtitle</label>
                        <input type="text" wire:model="sections.featured_products_2.subline" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-2">Select Products for Carousel ({{ count($sections['featured_products_2']['product_ids'] ?? []) }} selected)</label>
                    <div class="grid max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-2 md:grid-cols-3 gap-2">
                        @foreach ($availableProducts as $prodId => $prodName)
                            @php $isSelected = in_array($prodId, $sections['featured_products_2']['product_ids'] ?? [], true); @endphp
                            <label class="flex items-center gap-2.5 rounded-lg border p-2 text-xs transition cursor-pointer {{ $isSelected ? 'border-emerald-500 bg-emerald-50 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                <input type="checkbox" wire:click="toggleProduct('featured_products_2', {{ $prodId }})" {{ $isSelected ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600">
                                <span class="truncate">{{ $prodName }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 10: Large Gift Promotion Banner -->
        @if ($activeSection === 'large_gift_promotion_banner')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 10</span>
                    <h3 class="text-lg font-bold text-slate-900">Large Gift Promotion Banner</h3>
                    <p class="text-xs text-slate-500">Full-width dramatic model banner with diamond ring and wing ear cuff.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Banner Image</label>
                        @if (!empty($sections['large_gift_promotion_banner']['image_path']))
                            <div class="mb-3 overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ $this->getImageUrl($sections['large_gift_promotion_banner']['image_path']) }}" class="h-56 w-full object-cover">
                            </div>
                        @endif
                        <input type="file" wire:model="uploads.large_gift_promotion_banner" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700">
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Heading</label>
                            <input type="text" wire:model="sections.large_gift_promotion_banner.heading" placeholder="Beautiful Things, Meant to Be Given." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Description Paragraph</label>
                            <textarea wire:model="sections.large_gift_promotion_banner.body" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Action Button Text</label>
                                <input type="text" wire:model="sections.large_gift_promotion_banner.button_label" placeholder="FIND THE PERFECT GIFT" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700">Button Link</label>
                                <input type="text" wire:model="sections.large_gift_promotion_banner.button_url" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 11: Newsletter Subscription -->
        @if ($activeSection === 'newsletter_subscription')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 11</span>
                    <h3 class="text-lg font-bold text-slate-900">Newsletter Subscription</h3>
                    <p class="text-xs text-slate-500">Newsletter signup block near the bottom of the home page.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700">Section Visual</label>
                        @if (!empty($sections['newsletter_subscription']['image_path']))
                            <div class="mb-3 overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ $this->getImageUrl($sections['newsletter_subscription']['image_path']) }}" class="h-44 w-full object-cover">
                            </div>
                        @endif
                        <input type="file" wire:model="uploads.newsletter_subscription" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700">
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Heading</label>
                            <input type="text" wire:model="sections.newsletter_subscription.heading" placeholder="Create Something Amazing" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Subtitle / Description</label>
                            <textarea wire:model="sections.newsletter_subscription.subline" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Button Text</label>
                            <input type="text" wire:model="sections.newsletter_subscription.button_label" placeholder="SUBMIT" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Section 12: Footer -->
        @if ($activeSection === 'footer')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-xs font-semibold uppercase text-emerald-600">Section 12</span>
                    <h3 class="text-lg font-bold text-slate-900">Footer Content</h3>
                    <p class="text-xs text-slate-500">Store footer branding, contact details, and copyright notice.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Brand Statement / Heading</label>
                            <input type="text" wire:model="sections.footer.heading" placeholder="Accessories" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">About Text / Description</label>
                            <textarea wire:model="sections.footer.body" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Copyright Text</label>
                            <input type="text" wire:model="sections.footer.copyright" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Support / Contact Email</label>
                            <input type="email" wire:model="sections.footer.contact_email" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Contact Phone Number</label>
                            <input type="text" wire:model="sections.footer.contact_phone" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700">Company / Store Address</label>
                            <textarea wire:model="sections.footer.contact_address" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500"></textarea>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Floating or Bottom Save Bar -->
        <div class="sticky bottom-4 flex items-center justify-between rounded-xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur">
            <div class="text-xs text-slate-500">
                Editing: <span class="font-semibold text-slate-800">{{ $tabs[$activeSection][1] ?? $activeSection }}</span>
            </div>
            <button wire:click="save" type="button" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                Save All Changes
            </button>
        </div>
    </div>
</x-filament-panels::page>
