<x-filament-panels::page>
    <div
        x-data="{ lightboxUrl: null, lightboxAlt: '' }"
        @keydown.escape.window="lightboxUrl = null"
        @click="if ($event.target.tagName === 'IMG' && $event.target.src && ! $event.target.closest('[data-lightbox-modal]')) { lightboxUrl = $event.target.src; lightboxAlt = $event.target.alt || 'Image preview'; }"
        class="space-y-6"
    >
        <style>
            .fi-page img { cursor: zoom-in; }
        </style>
        <!-- Full Image Lightbox Modal -->
        <div
            data-lightbox-modal
            x-show="lightboxUrl"
            x-cloak
            @click.self="lightboxUrl = null"
            style="position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.8); display: flex; align-items: center; justify-content: center; padding: 1.5rem;"
        >
            <div style="position: relative; background: #ffffff; border-radius: 1rem; padding: 2.25rem 1.5rem 1.5rem; max-width: 90vw; max-height: 90vh; min-width: 280px; min-height: 220px; display: flex; align-items: center; justify-content: center; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4);">
                <button
                    type="button"
                    @click="lightboxUrl = null"
                    style="position: absolute; top: 0.625rem; right: 0.625rem; z-index: 10; width: 2rem; height: 2rem; border-radius: 9999px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.875rem; font-weight: 700; cursor: pointer; border: none;"
                    aria-label="Close image preview"
                >
                    ✕
                </button>
                <img :src="lightboxUrl" :alt="lightboxAlt" style="max-width: 82vw; max-height: 78vh; min-width: 140px; min-height: 140px; object-fit: contain; border-radius: 0.5rem; cursor: default;">
            </div>
        </div>
        <!-- Header Banner (Clean & Focused) -->
        <header class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <a href="{{ $backUrl }}" class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Back to Site Content">
                    <x-filament::icon icon="heroicon-o-arrow-left" class="size-4" />
                </a>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $pageTitle }}</h1>
                    <span class="inline-flex items-center rounded-md bg-[#111111] px-2.5 py-0.5 text-xs font-semibold text-white">{{ ucfirst($builderState['page']['status'] ?? 'published') }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <x-filament::button size="sm" color="primary" icon="heroicon-o-check" wire:click="publish">
                    Save &amp; Publish
                </x-filament::button>
            </div>
        </header>

        @php $errorBag = $errors ?? session('errors'); @endphp
        @if ($errorBag && $errorBag->any())
            <section class="rounded-xl border border-red-200 bg-red-50 p-4" role="alert" aria-labelledby="site-content-errors-title">
                <h2 id="site-content-errors-title" class="text-sm font-semibold text-red-900">Please review these fields before saving</h2>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-800">
                    @foreach ($errorBag->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($previewMode)
            <!-- High-Fidelity Storefront Preview (Matching Figma Specifications) -->
            <div class="overflow-hidden rounded-2xl border border-slate-300 bg-slate-100 shadow-xl">
                <!-- Browser Bar -->
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-200/80 px-4 py-2.5">
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-red-400"></span>
                        <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                        <span class="h-3 w-3 rounded-full bg-green-400"></span>
                    </div>
                    <div class="rounded-md bg-white px-4 py-1 text-xs text-slate-500 shadow-inner">
                        https://shestyle.com/{{ $pageKey }}
                    </div>
                    <div class="text-xs text-slate-400">Storefront Live Preview</div>
                </div>

                <!-- Storefront Header -->
                <header class="border-b border-slate-100 bg-white px-6 py-4 shadow-sm">
                    <div class="mx-auto flex max-w-6xl items-center justify-between">
                        <nav class="hidden space-x-6 text-xs font-semibold uppercase tracking-wider text-slate-700 md:flex">
                            <span>Home</span>
                            <span>Shop</span>
                            <span class="{{ $pageKey === 'about' ? 'text-emerald-600 underline underline-offset-4' : '' }}">About</span>
                            <span class="{{ $pageKey === 'journal' ? 'text-emerald-600 underline underline-offset-4' : '' }}">Journal</span>
                            <span class="{{ $pageKey === 'faq' ? 'text-emerald-600 underline underline-offset-4' : '' }}">FAQ</span>
                            <span class="{{ $pageKey === 'contact' ? 'text-emerald-600 underline underline-offset-4' : '' }}">Contact</span>
                        </nav>
                        <div class="font-serif text-2xl font-bold italic tracking-wide text-slate-900">
                            Accessories
                        </div>
                        <div class="flex items-center gap-4 text-slate-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                    </div>
                </header>

                <!-- Page Content Area -->
                <main class="bg-white">
                    @if ($pageKey === 'footer')
                        <!-- Footer Preview -->
                        <div class="bg-black px-6 py-12 text-white sm:px-12">
                            <div class="mx-auto max-w-6xl text-center">
                                <h2 class="font-serif text-4xl italic tracking-wide text-white">{{ $footerPreview['brand_name'] ?? 'Accessories' }}</h2>
                                @if (! empty($footerPreview['about_text']))
                                    <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-white/70">{{ $footerPreview['about_text'] }}</p>
                                @endif
                            </div>
                            <div class="mx-auto mt-10 grid max-w-6xl gap-8 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <h3 class="font-semibold text-white">Quick Links</h3>
                                    <ul class="mt-4 space-y-2 text-sm text-white/80">
                                        @forelse ($footerPreview['navigation'] as $item)
                                            <li>{{ data_get($item, 'label') }}</li>
                                        @empty
                                            <li class="text-white/50">Shop, About Us, Journal, FAQ, Contact Us</li>
                                        @endforelse
                                    </ul>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Categories</h3>
                                    <ul class="mt-4 space-y-2 text-sm text-white/80">
                                        @forelse ($footerPreview['categories'] as $category)
                                            <li>{{ data_get($category, 'name') }}</li>
                                        @empty
                                            <li class="text-white/50">Handbags, Statement Makers, Modern Classics, The Golden Edit</li>
                                        @endforelse
                                    </ul>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Policies</h3>
                                    <ul class="mt-4 space-y-2 text-sm text-white/80">
                                        @forelse ($footerPreview['policies'] as $policy)
                                            <li>{{ data_get($policy, 'title') }}</li>
                                        @empty
                                            <li class="text-white/50">Terms & Conditions, Privacy Policy, Shipping & Delivery</li>
                                        @endforelse
                                    </ul>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Contact</h3>
                                    <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                                        @if (! empty($footerPreview['contact']['company_name']))
                                            <li class="font-medium text-white">{{ $footerPreview['contact']['company_name'] }}</li>
                                        @endif
                                        @if (! empty($footerPreview['contact']['address']))
                                            <li class="text-xs leading-relaxed text-white/70">{{ $footerPreview['contact']['address'] }}</li>
                                        @endif
                                        @if (! empty($footerPreview['contact']['email']))
                                            <li><a href="mailto:{{ $footerPreview['contact']['email'] }}" class="text-white/80 hover:text-white">{{ $footerPreview['contact']['email'] }}</a></li>
                                        @endif
                                        @if (! empty($footerPreview['contact']['phone']))
                                            <li><a href="tel:{{ $footerPreview['contact']['phone'] }}" class="text-white/80 hover:text-white">{{ $footerPreview['contact']['phone'] }}</a></li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            <p class="mt-10 border-t border-white/15 pt-5 text-center text-xs text-white/50">{{ $footerPreview['copyright'] }}</p>
                        </div>

                    @elseif ($pageKey === 'home')
                        <!-- High-Fidelity Home Storefront Preview (All 12 Figma Sections) -->
                        @php
                            $secMap = collect($builderState['sections'])->keyBy('section_key');
                            $heroSec = $secMap->get('hero') ?? [];
                            $collSec = $secMap->get('featured_collections') ?? [];
                            $lovedSec = $secMap->get('loved_for_a_reason') ?? [];
                            $promoCardsSec = $secMap->get('two_promotional_cards') ?? [];
                            $prodCarousel1 = $secMap->get('featured_products_1') ?? [];
                            $giftPromoSec = $secMap->get('gift_promotion_image_text') ?? [];
                            $promoCatSec = $secMap->get('promotional_category_banners') ?? [];
                            $giftHighlightSec = $secMap->get('gift_highlight_banner') ?? [];
                            $prodCarousel2 = $secMap->get('featured_products_2') ?? [];
                            $largeGiftSec = $secMap->get('large_gift_promotion_banner') ?? [];
                            $newsSec = $secMap->get('newsletter_subscription') ?? [];
                            $footerSec = $secMap->get('footer') ?? [];
                            $heroImg = $heroSec['image_path'] ?? 'content/images/home-hero.jpg';
                        @endphp

                        <!-- Section 01: Hero Banner -->
                        <section class="relative overflow-hidden bg-slate-900 text-white min-h-[460px] flex items-center">
                            @if ($heroImg)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($heroImg) }}" alt="Hero banner" class="absolute inset-0 h-full w-full object-cover opacity-60">
                            @endif
                            <div class="relative z-10 max-w-2xl px-8 py-16 sm:px-14">
                                <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-semibold uppercase tracking-wider backdrop-blur-sm">New Season Collection</span>
                                <h1 class="mt-4 font-sans text-4xl sm:text-6xl font-bold tracking-tight text-white">{{ $heroSec['heading'] ?: 'Hero Heading' }}</h1>
                                @if (! empty($heroSec['tagline']))
                                    <p class="mt-3 text-sm sm:text-base text-slate-200 leading-relaxed">{{ $heroSec['tagline'] }}</p>
                                @endif
                                <div class="mt-8">
                                    <a href="{{ $heroSec['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-white px-8 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-xl transition hover:bg-slate-100">
                                        {{ $heroSec['button_label'] ?: 'EXPLORE NOW' }}
                                    </a>
                                </div>
                            </div>
                        </section>

                        <!-- Section 02: Featured Collections -->
                        <section class="bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl">
                                <div class="text-center max-w-xl mx-auto mb-10">
                                    <h2 class="font-serif text-3xl font-bold text-slate-900">{{ $collSec['heading'] ?: 'Featured collections' }}</h2>
                                    <p class="mt-2 text-xs text-slate-500">{{ $collSec['tagline'] ?: 'These products are made sustainably based on durability and standards.' }}</p>
                                </div>
                                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                    @php
                                        $fCards = $collSec['settings']['cards'] ?? [
                                            ['title' => 'Handbags', 'image_path' => 'content/images/home-handbag.jpg'],
                                            ['title' => 'Statement Makers', 'image_path' => 'content/images/home-statement-collection.jpg'],
                                            ['title' => 'Modern Classics', 'image_path' => 'content/images/home-classics.jpg'],
                                            ['title' => 'The Golden Edit', 'image_path' => 'content/images/home-golden-edit.jpg'],
                                        ];
                                    @endphp
                                    @foreach ($fCards as $col)
                                        @php
                                            $colTitle = $col['title'] ?? $col['label'] ?? 'Collection';
                                            $colImg = $col['image_path'] ?? 'content/images/home-handbag.jpg';
                                        @endphp
                                        <div class="group overflow-hidden rounded-2xl border border-slate-100 bg-slate-50 text-center transition hover:shadow-md">
                                            <div class="aspect-square w-full overflow-hidden bg-slate-100">
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($colImg) }}" alt="{{ $colTitle }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                            </div>
                                            <p class="p-3 text-xs font-bold text-slate-900">{{ $colTitle }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        <!-- Section 03: Loved for a Reason (Blue Collage) -->
                        @php
                            $gImages = $lovedSec['settings']['gallery_images'] ?? [];
                            $hLoved1 = $gImages[0]['image_path'] ?? 'content/images/home-loved-gallery-01.jpg';
                            $hLoved2 = $gImages[1]['image_path'] ?? 'content/images/home-loved-gallery-02.jpg';
                            $hLoved3 = $gImages[2]['image_path'] ?? 'content/images/home-loved-gallery-03.jpg';
                            $hLoved4 = $gImages[3]['image_path'] ?? ($lovedSec['image_path'] ?? 'content/images/home-loved-gallery-04.jpg');
                        @endphp
                        <section class="bg-[#002fbb] text-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-8 lg:grid-cols-12 items-center">
                                <div class="lg:col-span-3 grid grid-cols-2 lg:grid-cols-1 gap-3">
                                    <div class="overflow-hidden rounded-lg bg-emerald-900/40 border border-emerald-400/20">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hLoved1) }}" alt="Left Side Image 1" class="h-28 w-full object-cover">
                                    </div>
                                    <div class="overflow-hidden rounded-lg bg-emerald-900/40 border border-emerald-400/20">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hLoved2) }}" alt="Left Side Image 2" class="h-32 w-full object-cover">
                                    </div>
                                    <div class="overflow-hidden rounded-lg bg-emerald-900/40 border border-emerald-400/20 col-span-2 lg:col-span-1">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hLoved3) }}" alt="Left Side Image 3" class="h-28 w-full object-cover">
                                    </div>
                                </div>
                                <div class="lg:col-span-6 text-center px-4 space-y-4">
                                    <h2 class="font-serif italic text-4xl sm:text-5xl font-bold tracking-tight text-white">{{ $lovedSec['heading'] ?: 'Loved for a Reason.' }}</h2>
                                    <p class="text-xs sm:text-sm leading-relaxed text-emerald-100 max-w-md mx-auto">{{ $lovedSec['body'] ?: ($lovedSec['tagline'] ?: 'The pieces you keep coming back to. Discover the accessories making their way into everyone\'s everyday rotation. Your favorite finishing touches, now at special prices.') }}</p>
                                    <div class="pt-3">
                                        <a href="{{ $lovedSec['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-white px-7 py-2.5 text-xs font-bold uppercase tracking-wider text-emerald-900 shadow-md">
                                            {{ $lovedSec['button_label'] ?: 'Explore the edit' }}
                                        </a>
                                    </div>
                                </div>
                                <div class="lg:col-span-3">
                                    <div class="overflow-hidden rounded-lg bg-emerald-900/40 border border-emerald-400/20">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hLoved4) }}" alt="Right Side Image" class="h-64 w-full object-cover">
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 04: Two Promotional Cards -->
                        <section class="bg-slate-50 px-6 py-12 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-6 md:grid-cols-2">
                                @php
                                    $pCards = $promoCardsSec['settings']['cards'] ?? [
                                        [
                                            'eyebrow' => 'PROMOTION',
                                            'title' => 'Everyday Essentials',
                                            'tagline' => 'Confidence In Every Detail. Find the finishing touches that feel like you.',
                                            'button_label' => 'Shop now →',
                                            'image_path' => 'content/images/home-essentials.jpg',
                                        ],
                                        [
                                            'eyebrow' => 'HIGHLIGHT',
                                            'title' => 'A little art in every fold',
                                            'tagline' => 'Let The Little Things Say More. Curated everyday statement accessories.',
                                            'button_label' => 'Explore edit →',
                                            'image_path' => 'content/images/home-editorial-art.jpg',
                                        ],
                                    ];
                                @endphp
                                @foreach ($pCards as $pCard)
                                    <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-100 shadow-sm flex flex-col justify-between min-h-[220px]">
                                        <div class="p-8">
                                            <span class="text-xs font-bold uppercase text-emerald-600">{{ !empty($pCard['eyebrow']) ? $pCard['eyebrow'] : ($loop->first ? 'Confidence In Every Detail' : 'Let The Little Things Say More') }}</span>
                                            <h3 class="font-serif text-2xl font-bold text-slate-900 mt-2">{{ $pCard['title'] ?? $pCard['label'] ?? 'Everyday Essentials' }}</h3>
                                            <p class="text-xs text-slate-600 mt-2">{{ !empty($pCard['tagline']) ? $pCard['tagline'] : ($loop->first ? 'Confidence In Every Detail. Find the finishing touches that feel like you.' : 'Curated everyday statement accessories.') }}</p>
                                            <a href="{{ $pCard['url'] ?? '/shop' }}" class="mt-4 inline-block text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $pCard['button_label'] ?? 'Shop now →' }}</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <!-- Section 05: Featured Products Carousel 1 -->
                        <section class="bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl">
                                <div class="flex items-center justify-between mb-8">
                                    <div>
                                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-slate-900">{{ $prodCarousel1['heading'] ?: 'Featured collections' }}</h2>
                                        <p class="text-xs text-slate-500 mt-1">{{ $prodCarousel1['tagline'] ?: 'These products are made sustainably based on durability and standards.' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $prodCarousel1['button_url'] ?: '/shop' }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 mr-2">{{ $prodCarousel1['button_label'] ?: 'View all products →' }}</a>
                                        <button type="button" class="flex size-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 hover:border-slate-300 hover:text-slate-700">←</button>
                                        <button type="button" class="flex size-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 hover:border-slate-300 hover:text-slate-700">→</button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                                    @php
                                        $carouselCards1 = $prodCarousel1['settings']['cards'] ?? [
                                            ['title' => 'Aura Sculpted Ring', 'tagline' => '₹ 1,800', 'image_path' => 'content/images/home-golden-edit.jpg'],
                                            ['title' => 'Pearl Light Ring', 'tagline' => '₹ 1,990', 'image_path' => 'content/images/home-loved-gallery-02.jpg'],
                                            ['title' => 'Rose Crystal Ring', 'tagline' => '₹ 2,180', 'image_path' => 'content/images/contact-rings-reference.jpg'],
                                            ['title' => 'Golden Signet Ring', 'tagline' => '₹ 2,370', 'image_path' => 'content/images/home-statement.jpg'],
                                            ['title' => 'Twist Band Ring', 'tagline' => '₹ 2,560', 'image_path' => 'content/images/home-classics.jpg'],
                                            ['title' => 'Dainty Heart Necklace', 'tagline' => '₹ 2,075', 'image_path' => 'content/images/home-loved-gallery-04.jpg'],
                                        ];
                                    @endphp
                                    @foreach ($carouselCards1 as $prod)
                                        <div class="group rounded-2xl border border-slate-100 bg-white p-3 text-center shadow-sm">
                                            <div class="relative mb-3 aspect-square overflow-hidden rounded-xl bg-slate-100">
                                                <button type="button" class="absolute right-2 top-2 z-10 flex size-6 items-center justify-center rounded-full bg-white/80 text-slate-400 hover:text-rose-500">♡</button>
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($prod['image_path'] ?? 'content/images/home-golden-edit.jpg') }}" alt="{{ $prod['title'] ?? 'Product' }}" class="h-full w-full object-cover">
                                            </div>
                                            <p class="truncate text-xs font-semibold text-slate-900">{{ $prod['title'] ?? $prod['label'] ?? 'Product' }}</p>
                                            <p class="mt-1 text-xs font-bold text-slate-900">{{ $prod['tagline'] ?? $prod['subtitle'] ?? '₹ 8,990' }}</p>
                                            <button type="button" class="mt-2.5 w-full rounded-lg bg-amber-400 py-1.5 text-xs font-bold uppercase tracking-wider text-slate-900 hover:bg-amber-500">ADD</button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        <!-- Section 06: Gift Promotion (Image & Text) -->
                        <section class="bg-stone-50 px-6 py-14 sm:px-12 border-y border-stone-200/60">
                            <div class="mx-auto max-w-6xl grid gap-8 md:grid-cols-2 items-center">
                                <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-stone-200/80">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($giftPromoSec['image_path'] ?? 'content/images/gift-promo-model.jpg') }}" alt="Gift promotion" class="h-80 w-full object-cover">
                                </div>
                                <div class="space-y-4 max-w-md">
                                    <span class="rounded-full bg-stone-200/80 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-stone-700">Gifts & Celebrations</span>
                                    <h2 class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">{{ $giftPromoSec['heading'] ?: 'Beautiful Things, Meant to Be Given.' }}</h2>
                                    <p class="text-xs sm:text-sm leading-relaxed text-slate-600">{{ $giftPromoSec['body'] ?: 'Whether marking a milestone or finding a quiet everyday piece, discover curated accessories designed to be loved and worn on repeat.' }}</p>
                                    <div class="pt-2">
                                        <a href="{{ $giftPromoSec['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-slate-900 px-7 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-md hover:bg-slate-800">
                                            {{ $giftPromoSec['button_label'] ?: 'EXPLORE GIFTS' }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 07: Promotional Category Banners -->
                        <section class="bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-6 md:grid-cols-2">
                                @php
                                    $catBanners = $promoCatSec['settings']['cards'] ?? [
                                        ['title' => 'Statement Makers', 'image_path' => 'content/images/home-style-statement.jpg', 'url' => '/shop?category=statement-makers'],
                                        ['title' => 'Modern Classics', 'image_path' => 'content/images/home-style-classics.jpg', 'url' => '/shop?category=modern-classics'],
                                    ];
                                @endphp
                                @foreach ($catBanners as $banner)
                                    @php
                                        $bTitle = $banner['title'] ?? $banner['label'] ?? 'Category';
                                        $bImg = $banner['image_path'] ?? 'content/images/home-style-statement.jpg';
                                    @endphp
                                    <div class="relative overflow-hidden rounded-2xl bg-slate-900 text-white min-h-[260px] flex items-end p-8 shadow-sm group">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($bImg) }}" alt="{{ $bTitle }}" class="absolute inset-0 h-full w-full object-cover opacity-75 transition duration-500 group-hover:scale-105">
                                        <div class="relative z-10">
                                            <h3 class="font-serif text-3xl font-bold text-white">{{ $bTitle }}</h3>
                                            <a href="{{ $banner['url'] ?? '/shop' }}" class="mt-3 inline-block rounded-full bg-white px-6 py-2 text-xs font-bold uppercase tracking-wider text-slate-900 shadow hover:bg-slate-100">
                                                {{ $banner['button_label'] ?? 'EXPLORE' }}
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <!-- Section 08: Gift Highlight Banner -->
                        <section class="bg-[#18181b] text-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-8 md:grid-cols-2 items-center">
                                <div class="space-y-4 max-w-md">
                                    <span class="rounded-full bg-amber-400/20 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-300">Gift Packaging</span>
                                    <h2 class="font-serif text-3xl sm:text-5xl font-bold tracking-tight text-white">{{ $giftHighlightSec['heading'] ?: 'Meant to Be Given.' }}</h2>
                                    <p class="text-xs sm:text-sm leading-relaxed text-zinc-300">{{ $giftHighlightSec['body'] ?: 'Every piece arrives beautifully wrapped in signature SheStyle packaging, ready to celebrate birthdays, milestones, and personal moments.' }}</p>
                                    <div class="pt-2">
                                        <a href="{{ $giftHighlightSec['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-white px-7 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 shadow hover:bg-zinc-100">
                                            {{ $giftHighlightSec['button_label'] ?: 'DISCOVER THE EDIT' }}
                                        </a>
                                    </div>
                                </div>
                                <div class="overflow-hidden rounded-2xl border border-zinc-700 bg-zinc-800">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($giftHighlightSec['image_path'] ?? 'content/images/home-gift-campaign.jpg') }}" alt="Gift Highlight" class="h-72 w-full object-cover">
                                </div>
                            </div>
                        </section>

                        <!-- Section 09: Featured Products Carousel 2 -->
                        <section class="bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl">
                                <div class="flex items-center justify-between mb-8">
                                    <div>
                                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-slate-900">{{ $prodCarousel2['heading'] ?: 'New Arrivals & Trending' }}</h2>
                                        <p class="text-xs text-slate-500 mt-1">{{ $prodCarousel2['tagline'] ?: 'Fresh seasonal drops thoughtfully chosen for everyday layering.' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $prodCarousel2['button_url'] ?: '/shop' }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 mr-2">{{ $prodCarousel2['button_label'] ?: 'View all products →' }}</a>
                                        <button type="button" class="flex size-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 hover:border-slate-300 hover:text-slate-700">←</button>
                                        <button type="button" class="flex size-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 hover:border-slate-300 hover:text-slate-700">→</button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                                    @php
                                        $carouselCards2 = $prodCarousel2['settings']['cards'] ?? [
                                            ['title' => 'Pearl Collar Necklace', 'tagline' => '₹ 2,265', 'image_path' => 'content/images/home-loved-gallery-01.jpg'],
                                            ['title' => 'Sculpted Rose Necklace', 'tagline' => '₹ 2,455', 'image_path' => 'content/images/home-statement.jpg'],
                                            ['title' => 'Gold Statement Hoops', 'tagline' => '₹ 4,990', 'image_path' => 'content/images/about-hero-reference.jpg'],
                                            ['title' => 'Layered Pendant Necklace', 'tagline' => '₹ 8,990', 'image_path' => 'content/images/home-golden-edit.jpg'],
                                            ['title' => 'Classic Pearl Choker', 'tagline' => '₹ 12,490', 'image_path' => 'content/images/home-loved-gallery-03.jpg'],
                                            ['title' => 'Bold Stacking Rings', 'tagline' => '₹ 3,490', 'image_path' => 'content/images/contact-rings-reference.jpg'],
                                        ];
                                    @endphp
                                    @foreach ($carouselCards2 as $prod)
                                        <div class="group rounded-2xl border border-slate-100 bg-white p-3 text-center shadow-sm">
                                            <div class="relative mb-3 aspect-square overflow-hidden rounded-xl bg-slate-100">
                                                <button type="button" class="absolute right-2 top-2 z-10 flex size-6 items-center justify-center rounded-full bg-white/80 text-slate-400 hover:text-rose-500">♡</button>
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($prod['image_path'] ?? 'content/images/home-loved-gallery-01.jpg') }}" alt="{{ $prod['title'] ?? 'Product' }}" class="h-full w-full object-cover">
                                            </div>
                                            <p class="truncate text-xs font-semibold text-slate-900">{{ $prod['title'] ?? $prod['label'] ?? 'Product' }}</p>
                                            <p class="mt-1 text-xs font-bold text-slate-900">{{ $prod['tagline'] ?? $prod['subtitle'] ?? '₹ 8,990' }}</p>
                                            <button type="button" class="mt-2.5 w-full rounded-lg bg-amber-400 py-1.5 text-xs font-bold uppercase tracking-wider text-slate-900 hover:bg-amber-500">ADD</button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        <!-- Section 10: Large Gift Promotion Banner -->
                        <section class="relative overflow-hidden bg-slate-950 text-white min-h-[360px] flex items-center px-6 py-14 sm:px-12">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($largeGiftSec['image_path'] ?? 'content/images/home-gift.jpg') }}" alt="Large gift banner" class="absolute inset-0 h-full w-full object-cover opacity-60">
                            <div class="relative z-10 max-w-xl mx-auto text-center space-y-4">
                                <h2 class="font-serif text-3xl sm:text-5xl font-bold tracking-tight text-white">{{ $largeGiftSec['heading'] ?: 'Gifts That Say Everything' }}</h2>
                                <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">{{ $largeGiftSec['body'] ?: 'Explore our gift guide for hand-selected jewelry sets, customizable stacks, and radiant gold vermeil treasures.' }}</p>
                                <div class="pt-3">
                                    <a href="{{ $largeGiftSec['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-white px-8 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-xl hover:bg-slate-100">
                                        {{ $largeGiftSec['button_label'] ?: 'SHOP GIFT GUIDE' }}
                                    </a>
                                </div>
                            </div>
                        </section>

                        <!-- Section 11: Newsletter Subscription -->
                        <section class="border-t border-slate-100 bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-8 md:grid-cols-2 items-center">
                                <div class="space-y-4 max-w-md">
                                    <h2 class="font-serif text-3xl font-bold italic tracking-tight text-slate-900 sm:text-4xl">
                                        {{ $newsSec['heading'] ?: 'Create Something Amazing' }}
                                    </h2>
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $newsSec['tagline'] ?: 'Bring your jewelry style to life with handcrafted, sustainable everyday accessories.' }}</p>
                                    <div class="pt-2 flex gap-2">
                                        <input type="email" disabled placeholder="Your email address" class="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-400">
                                        <button type="button" class="rounded-full bg-amber-400 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-sm">
                                            {{ $newsSec['button_label'] ?: 'SUBMIT' }}
                                        </button>
                                    </div>
                                </div>
                                <div class="overflow-hidden rounded-2xl bg-slate-50 border border-slate-100">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($newsSec['image_path'] ?? 'content/images/home-newsletter.jpg') }}" alt="Newsletter photo" class="h-64 w-full object-cover">
                                </div>
                            </div>
                        </section>

                    @elseif ($pageKey === 'faq')
                        @php
                            $secMap = collect($builderState['sections'])->keyBy('section_key');
                            $heroSec = $secMap->get('hero') ?? [];
                            $catSec = $secMap->get('faq_categories') ?? [];
                            $heroImg = $heroSec['image_path'] ?? 'content/images/faq-hero-reference.jpg';

                            // Live synchronization with current entered data in editor
                            $liveGroupedFaqs = [];
                            if (! empty($catSec['settings']['cards'])) {
                                foreach ($catSec['settings']['cards'] as $c) {
                                    $catName = $c['title'] ?? $c['label'] ?? null;
                                    if ($catName) {
                                        $questions = [];
                                        if (! empty($c['questions']) && is_array($c['questions'])) {
                                            foreach ($c['questions'] as $q) {
                                                if (! empty($q['question'])) {
                                                    $questions[] = [
                                                        'question' => $q['question'],
                                                        'answer' => $q['answer'] ?? '',
                                                    ];
                                                }
                                            }
                                        }
                                        $liveGroupedFaqs[$catName] = $questions;
                                    }
                                }
                            }
                            $groupedFaqs = ! empty($liveGroupedFaqs) ? $liveGroupedFaqs : ($faqPreview['grouped_faqs'] ?? []);
                            $categoriesList = ! empty($groupedFaqs) ? array_keys($groupedFaqs) : ($faqPreview['categories'] ?? []);
                        @endphp

                        <!-- FAQ Hero Banner -->
                        <section class="bg-[#fcfbf9] px-6 py-12 sm:px-12 border-b border-stone-200/60">
                            <div class="mx-auto max-w-6xl grid md:grid-cols-2 gap-8 items-center">
                                <div class="space-y-4">
                                    <div class="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        <span>Home</span> / <span class="text-slate-900 font-bold">FAQ</span>
                                    </div>
                                    <h1 class="font-serif italic text-4xl sm:text-6xl font-bold tracking-tight text-slate-900">
                                        {{ $heroSec['heading'] ?: 'A little clarity.' }}
                                    </h1>
                                    @if (! empty($heroSec['tagline']))
                                        <p class="text-sm text-slate-600 leading-relaxed">{{ $heroSec['tagline'] }}</p>
                                    @endif
                                </div>
                                @if ($heroImg)
                                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-stone-100">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($heroImg) }}" alt="{{ $heroSec['image_alt_text'] ?? 'FAQ Hero' }}" class="h-64 sm:h-72 w-full object-cover">
                                    </div>
                                @endif
                            </div>
                        </section>

                        <!-- FAQ Content Area: Category Navigation Pills (Left) & Q&A Accordions (Right) -->
                        <section class="bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid md:grid-cols-12 gap-10">
                                <!-- Left Navigation Pills -->
                                <div class="md:col-span-4 space-y-2">
                                    <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-2 space-y-1">
                                        @foreach ($categoriesList as $catIdx => $categoryName)
                                            <button type="button" class="w-full flex items-center justify-between rounded-lg px-4 py-3 text-left text-xs {{ $catIdx === 0 ? 'bg-[#002fbb] font-bold text-white shadow-sm' : 'font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition' }}">
                                                <span>{!! $categoryName !!}</span>
                                                <span>›</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Right FAQ Accordions -->
                                <div class="md:col-span-8 space-y-8">
                                    @foreach ($groupedFaqs as $categoryName => $faqs)
                                        <div class="space-y-4">
                                            <h3 class="font-serif text-2xl font-bold text-slate-900">{!! $categoryName !!}</h3>
                                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200/80 bg-white">
                                                @forelse ($faqs as $fIndex => $faq)
                                                    <div class="p-4 {{ $fIndex === 0 ? 'space-y-2' : 'flex items-center justify-between' }}">
                                                        @if ($fIndex === 0)
                                                            <div class="flex items-center justify-between font-semibold text-xs text-emerald-900">
                                                                <span>{{ $faq['question'] }}</span>
                                                                <span class="text-sm font-bold">−</span>
                                                            </div>
                                                            <p class="text-xs text-slate-600 leading-relaxed">{{ $faq['answer'] }}</p>
                                                        @else
                                                            <span class="font-semibold text-xs text-slate-800">{{ $faq['question'] }}</span>
                                                            <span class="text-sm font-bold text-slate-400">+</span>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <div class="p-4 text-xs italic text-slate-400">No questions added to this category yet.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                    @elseif ($pageKey === 'journal')
                        @php
                            $secMap = collect($builderState['sections'])->keyBy('section_key');
                            $heroSec = $secMap->get('hero') ?? [];
                            $topStorySec = $secMap->get('top_featured_story') ?? [];
                            $storiesSec = $secMap->get('featured_stories') ?? [];
                            $newsSec = $secMap->get('newsletter_subscription') ?? [];
                            $heroImg = ! empty($heroSec['image_path']) ? $heroSec['image_path'] : null;
                            $topStoryImg = $topStorySec['image_path'] ?? 'content/images/home-essentials-reference.jpg';
                            $newsImg = $newsSec['image_path'] ?? 'content/images/home-golden-edit.jpg';
                        @endphp

                        <!-- Journal Hero Banner -->
                        <section class="bg-[#fcfbf9] px-6 py-12 sm:px-12 border-b border-stone-200/60">
                            <div class="mx-auto max-w-6xl {{ $heroImg ? 'grid md:grid-cols-2 gap-8 items-center' : 'text-center' }}">
                                <div class="space-y-4">
                                    <div class="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        <span>Home</span> / <span class="text-slate-900 font-bold">Journal</span>
                                    </div>
                                    <div class="inline-block rounded-xl bg-amber-400 px-4 py-1.5 shadow-sm">
                                        <h1 class="font-serif italic text-3xl sm:text-5xl font-bold tracking-tight text-slate-900">
                                            {{ $heroSec['heading'] ?: 'Journal.' }}
                                        </h1>
                                    </div>
                                    @if (! empty($heroSec['tagline']))
                                        <p class="text-sm text-slate-600 leading-relaxed">{{ $heroSec['tagline'] }}</p>
                                    @endif
                                </div>
                                @if ($heroImg)
                                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-stone-100">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($heroImg) }}" alt="{{ $heroSec['image_alt_text'] ?? 'Journal Hero' }}" class="h-64 sm:h-72 w-full object-cover">
                                    </div>
                                @endif
                            </div>
                        </section>

                        <!-- Top Featured Story (Split Layout) -->
                        <section class="bg-white px-6 py-14 sm:px-12 border-b border-slate-100">
                            <div class="mx-auto max-w-6xl grid md:grid-cols-12 gap-8 items-center">
                                <div class="md:col-span-6 overflow-hidden rounded-2xl bg-slate-100 shadow-sm">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($topStoryImg) }}" alt="{{ $topStorySec['image_alt_text'] ?? 'Top Story' }}" class="h-80 w-full object-cover">
                                </div>
                                <div class="md:col-span-6 space-y-4 md:pl-6">
                                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                                        {{ $topStorySec['subline'] ?: ($topStorySec['eyebrow'] ?? 'THE LATEST / STYLE NOTES') }}
                                    </span>
                                    <h2 class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 leading-snug">
                                        {{ $topStorySec['heading'] ?: 'The art of the everyday stack' }}
                                    </h2>
                                    <p class="text-sm text-slate-600 leading-relaxed">
                                        {{ $topStorySec['tagline'] ?: 'A few favourite pieces. Endless ways to make them your own. Our guide to layering necklaces, stacking rings, and styling earrings.' }}
                                    </p>
                                    <p class="text-xs font-semibold text-slate-400">12 OCTOBER 2026 • 5 MIN READ</p>
                                    <div class="pt-2">
                                        <a href="{{ $topStorySec['button_url'] ?: '/blog' }}" class="inline-block rounded-full bg-slate-900 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm hover:bg-slate-800">
                                            {{ $topStorySec['button_label'] ?: 'READ THE STORY ↗' }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Recent Stories Grid (3 Cards) -->
                        <section class="bg-slate-50/50 px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl space-y-8">
                                <div class="flex items-center justify-between">
                                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-slate-900">
                                        {{ $storiesSec['heading'] ?: 'Stories for your style' }}
                                    </h2>
                                    <a href="/blog" class="text-xs font-bold uppercase tracking-wider text-emerald-700 hover:text-emerald-800">View all stories →</a>
                                </div>

                                @php
                                    $recentCards = ! empty($storiesSec['settings']['cards']) ? $storiesSec['settings']['cards'] : [
                                        ['eyebrow' => 'STYLE NOTES • 5 MIN READ', 'label' => 'The art of the everyday stack', 'tagline' => 'A few favourite pieces. Endless ways to make them your own.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/home-essentials-reference.jpg'],
                                        ['eyebrow' => 'COLLECTIONS • 4 MIN READ', 'label' => 'Modern classics for every occasion', 'tagline' => 'For big milestones and little thank-yous: find a gift that says exactly what you mean.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/home-style-classics.jpg'],
                                        ['eyebrow' => 'JEWELRY CARE • 3 MIN READ', 'label' => 'How to care for fine vermeil jewelry', 'tagline' => 'The small everyday rituals that help your most-loved jewelry stay beautiful for longer.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/contact-rings-reference.jpg'],
                                        ['eyebrow' => 'GIFT GUIDE • 4 MIN READ', 'label' => 'Beautiful things, meant to be given', 'tagline' => 'Curated accessories that feel personal from the moment they are opened.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/home-classics.jpg'],
                                        ['eyebrow' => 'STYLE NOTES • 4 MIN READ', 'label' => 'A little more statement', 'tagline' => 'Sculptural rings, bold hoops, and textures designed to stand out.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/home-statement.jpg'],
                                        ['eyebrow' => 'OUR WORLD • 6 MIN READ', 'label' => 'Your own kind of golden', 'tagline' => 'How warmth, skin tone, and everyday lighting transform gold accessories.', 'button_label' => 'READ STORY ↗', 'url' => '/blog', 'image_path' => 'content/images/home-golden-edit.jpg'],
                                    ];
                                @endphp
                                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($recentCards as $card)
                                        <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm hover:shadow-md transition flex flex-col justify-between">
                                            <div>
                                                @if (! empty($card['image_path']))
                                                    <div class="aspect-[4/3] w-full overflow-hidden bg-slate-100">
                                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($card['image_path']) }}" alt="{{ $card['label'] ?? 'Article' }}" class="h-full w-full object-cover">
                                                    </div>
                                                @endif
                                                <div class="p-5 space-y-2">
                                                    @if (! empty($card['eyebrow']))
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">{{ $card['eyebrow'] }}</span>
                                                    @endif
                                                    <h3 class="font-serif text-lg font-bold text-slate-900 leading-snug">{{ $card['title'] ?? $card['label'] ?? '' }}</h3>
                                                    @if (! empty($card['subtitle']) || ! empty($card['tagline']))
                                                        <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed">{{ $card['subtitle'] ?? $card['tagline'] }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="p-5 pt-0">
                                                <a href="{{ $card['url'] ?? '#' }}" class="inline-flex items-center text-xs font-bold text-emerald-700 hover:text-emerald-800">
                                                    {{ $card['button_label'] ?: 'READ STORY ↗' }}
                                                </a>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        <!-- Newsletter Subscription Banner -->
                        <section class="border-t border-slate-100 bg-white px-6 py-14 sm:px-12">
                            <div class="mx-auto max-w-6xl grid gap-8 md:grid-cols-2 items-center">
                                <div class="overflow-hidden rounded-2xl bg-slate-50 border border-slate-100">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($newsImg) }}" alt="Newsletter photo" class="h-64 w-full object-cover">
                                </div>
                                <div class="space-y-4 max-w-md">
                                    <h2 class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                                        {{ $newsSec['heading'] ?: 'Create Something Amazing' }}
                                    </h2>
                                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                                        {{ $newsSec['tagline'] ?: 'Sign up for updates, special offers, and styling tips delivered straight to your inbox.' }}
                                    </p>
                                    <div class="pt-2 flex gap-2">
                                        <input type="email" disabled placeholder="Your email address" class="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-400">
                                        <button type="button" class="rounded-full bg-slate-900 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm">
                                            {{ $newsSec['button_label'] ?: 'SUBMIT' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </section>

                    @elseif ($pageKey === 'contact')
                        @php
                            $secMap = collect($builderState['sections'])->keyBy('section_key');
                            $heroSec = $secMap->get('hero') ?? [];
                            $detailsSec = $secMap->get('contact_details') ?? [];
                            $formSec = $secMap->get('contact_form') ?? [];
                            $bannerImg = $detailsSec['image_path'] ?? null;
                            $info = $detailsSec['settings'] ?? [];
                            $fCfg = $formSec['settings'] ?? [];
                        @endphp

                        <!-- Section 1: Page Header (Breadcrumbs + Bold Uppercase Title + Right Subtitle) -->
                        <section class="bg-white px-6 pt-10 pb-8 sm:px-12 border-b border-zinc-200">
                            <div class="mx-auto max-w-6xl space-y-4">
                                <div class="text-xs text-zinc-400">
                                    <span>Home</span> <span class="mx-1">/</span> <span class="text-zinc-900 font-medium">Contact us</span>
                                </div>
                                <div class="grid md:grid-cols-12 gap-6 items-center">
                                    <div class="md:col-span-7">
                                        <h1 class="font-sans text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-black">
                                            {{ $heroSec['heading'] ?: "LET'S CONNECT." }}
                                        </h1>
                                    </div>
                                    <div class="md:col-span-5">
                                        <p class="text-xs sm:text-sm text-zinc-500 leading-relaxed">
                                            {{ $heroSec['tagline'] ?: "A question about a piece, an order or your next everyday favourite? We're here for all the little things." }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 2: Contact Info Banner (Left Photo + Right Black Card with 3 Columns) -->
                        @php
                            $storeSettings = \App\Models\Setting::query()
                                ->whereIn('key', ['contact_email', 'contact_phone', 'support_availability', 'support_hours', 'company_address'])
                                ->where('is_pending', false)
                                ->pluck('value', 'key');
                            $previewEmail = $storeSettings->get('contact_email') ?: 'hello@accessories.in';
                            $previewPhone = $storeSettings->get('contact_phone') ?: '+91 98765 43210';
                            $previewHours = trim(($storeSettings->get('support_availability') ?: 'Monday–Saturday') . ', ' . ($storeSettings->get('support_hours') ?: '10am–6pm IST.'), ', ');
                            $previewAddress = $storeSettings->get('company_address') ?: '24, 12th Main, Indiranagar, Bengaluru, Karnataka 560038, India.';
                        @endphp
                        <section class="bg-white px-6 py-10 sm:px-12">
                            <div class="mx-auto max-w-6xl grid md:grid-cols-12 overflow-hidden border border-zinc-200 bg-black text-white">
                                <div class="md:col-span-4 bg-zinc-100 min-h-[260px]">
                                    @if ($bannerImg)
                                        <img src="{{ $this->imageUrl($bannerImg) }}" alt="{{ $detailsSec['image_alt_text'] ?? 'Contact Banner' }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full min-h-[260px] items-center justify-center text-xs text-zinc-400">No photo uploaded</div>
                                    @endif
                                </div>
                                <div class="md:col-span-8 p-8 sm:p-12 flex flex-col justify-center space-y-8 bg-black">
                                    <h2 class="font-sans text-2xl sm:text-3xl font-bold text-white">
                                        {{ $detailsSec['heading'] ?: 'Real people. Thoughtful answers.' }}
                                    </h2>
                                    <div class="grid sm:grid-cols-3 gap-6">
                                        <div class="space-y-1.5">
                                            <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-zinc-400">{{ $info['email_label'] ?: 'EMAIL US' }}</span>
                                            <p class="text-xs font-semibold text-white">{{ $previewEmail }}</p>
                                            <p class="text-[11px] text-zinc-400 leading-relaxed">{{ $info['email_note'] ?: 'For orders, styling advice and everything in between.' }}</p>
                                        </div>
                                        <div class="space-y-1.5">
                                            <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-zinc-400">{{ $info['phone_label'] ?: 'CALL US' }}</span>
                                            <p class="text-xs font-semibold text-white">{{ $previewPhone }}</p>
                                            <p class="text-[11px] text-zinc-400 leading-relaxed">{{ $previewHours }}</p>
                                        </div>
                                        <div class="space-y-1.5">
                                            <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-zinc-400">{{ $info['studio_label'] ?: 'OUR STUDIO' }}</span>
                                            <p class="text-xs font-semibold text-white">{{ $info['studio_title'] ?: 'Come say hello.' }}</p>
                                            <p class="text-[11px] text-zinc-400 leading-relaxed">{{ $previewAddress }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 3: Contact Form ("Let's talk.") -->
                        <section class="bg-white px-6 pb-14 sm:px-12">
                            <div class="mx-auto max-w-6xl bg-[#F5F5F5] p-8 sm:p-12 space-y-6">
                                <div>
                                    <h3 class="font-sans text-2xl font-bold text-black">
                                        {{ $formSec['heading'] ?: "Let's talk." }}
                                    </h3>
                                    <p class="mt-1 text-xs text-zinc-500">
                                        {{ $formSec['tagline'] ?: "Tell us a little about what you need. We'll get back to you within 1 working day." }}
                                    </p>
                                </div>

                                <div class="space-y-4">
                                    @php
                                        $previewFields = ! empty($fCfg['fields']) && is_array($fCfg['fields']) ? $fCfg['fields'] : [
                                            ['key' => 'name', 'type' => 'text', 'label' => 'Full name', 'placeholder' => $fCfg['name_placeholder'] ?: 'Your full name', 'required' => $fCfg['name_required'] ?? true],
                                            ['key' => 'email', 'type' => 'email', 'label' => 'Email address', 'placeholder' => $fCfg['email_placeholder'] ?: 'you@example.com', 'required' => $fCfg['email_required'] ?? true],
                                            ['key' => 'inquiry', 'type' => 'select', 'label' => 'How can we help?', 'placeholder' => $fCfg['inquiry_options'] ?: 'Order inquiry', 'required' => $fCfg['inquiry_required'] ?? true],
                                            ['key' => 'phone', 'type' => 'tel', 'label' => 'Phone number', 'placeholder' => $fCfg['phone_placeholder'] ?: 'e.g. AC10482', 'required' => $fCfg['phone_required'] ?? false],
                                            ['key' => 'message', 'type' => 'textarea', 'label' => 'Your message', 'placeholder' => $fCfg['message_placeholder'] ?: 'Tell us how we can help...', 'required' => $fCfg['message_required'] ?? true],
                                        ];
                                    @endphp
                                    <div class="grid sm:grid-cols-2 gap-4">
                                        @foreach ($previewFields as $pField)
                                            @php
                                                $pType = $pField['type'] ?? 'text';
                                                $pLabel = $pField['label'] ?: 'Field';
                                                $pPlaceholder = $pField['placeholder'] ?? '';
                                                $pRequired = (bool) ($pField['required'] ?? false);
                                            @endphp
                                            <div @class(['sm:col-span-2' => $pType === 'textarea'])>
                                                <label class="block text-[11px] font-medium text-zinc-700">{{ $pLabel }} @if ($pRequired)<span class="text-red-500">*</span>@endif</label>
                                                @if ($pType === 'select')
                                                    <select disabled class="mt-1 w-full border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-700">
                                                        <option>{{ collect(explode(',', (string) ($pPlaceholder ?: 'Order inquiry')))->map(fn ($o) => trim($o))->first() }}</option>
                                                    </select>
                                                @elseif ($pType === 'textarea')
                                                    <textarea rows="4" disabled placeholder="{{ $pPlaceholder }}" class="mt-1 w-full border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-400"></textarea>
                                                @else
                                                    <input type="{{ $pType }}" disabled placeholder="{{ $pPlaceholder }}" class="mt-1 w-full border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-400">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="pt-2">
                                        <button type="button" class="inline-flex items-center gap-2 rounded-full bg-black px-7 py-2.5 text-[11px] font-bold uppercase tracking-wider text-white">
                                            {{ $formSec['button_label'] ?: 'SEND MESSAGE' }} <span>↗</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </section>

                    @elseif (in_array($pageKey, ['cart_empty', 'wishlist_empty', 'search_empty', 'orders_empty', 'address_empty'], true))
                        <!-- Empty State Figma Preview -->
                        @php
                            $firstSection = $builderState['sections'][0] ?? [];
                            $graphicSvg = match ($pageKey) {
                                'address_empty' => 'site-content/empty-address-book.svg',
                                'orders_empty' => 'site-content/empty-orders.svg',
                                'cart_empty' => 'site-content/empty-cart.svg',
                                'wishlist_empty' => 'site-content/empty-wishlist.svg',
                                'search_empty' => 'site-content/empty-search.svg',
                                default => null,
                            };
                            $displayGraphic = ! empty($firstSection['image_path']) ? $firstSection['image_path'] : $graphicSvg;
                        @endphp
                        <div class="px-6 py-12 sm:px-12 bg-white">
                            <!-- Breadcrumb & Back Navigation -->
                            <div class="mx-auto max-w-5xl mb-8 flex items-center justify-between">
                                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                                    <span>HOME</span>
                                    <span>/</span>
                                    @if ($pageKey === 'address_empty')
                                        <span>ACCOUNT DASHBOARD</span>
                                        <span>/</span>
                                        <span>ADDRESS BOOK</span>
                                        <span>/</span>
                                        <span class="rounded-full bg-amber-400 px-3 py-0.5 text-xs font-semibold text-slate-900">ADD ADDRESS</span>
                                    @elseif ($pageKey === 'orders_empty')
                                        <span>ACCOUNT DASHBOARD</span>
                                        <span>/</span>
                                        <span class="text-slate-900 font-semibold">ORDERS</span>
                                    @elseif ($pageKey === 'cart_empty')
                                        <span class="text-slate-900 font-semibold">CART</span>
                                    @elseif ($pageKey === 'wishlist_empty')
                                        <span class="text-slate-900 font-semibold">WISHLIST</span>
                                    @elseif ($pageKey === 'search_empty')
                                        <span class="text-slate-900 font-semibold">SEARCH</span>
                                    @else
                                        <span class="text-slate-900 font-semibold">{{ $builderState['page']['title'] }}</span>
                                    @endif
                                </div>
                                @if (in_array($pageKey, ['address_empty', 'orders_empty'], true))
                                    <a href="/account/dashboard" class="inline-flex items-center text-xs font-bold uppercase tracking-wider text-slate-700 hover:text-slate-900">
                                        &lt; BACK
                                    </a>
                                @endif
                            </div>

                            <!-- Centered Empty State Box -->
                            <div class="mx-auto max-w-lg text-center py-8">
                                @if ($displayGraphic)
                                    <img src="{{ $this->imageUrl($displayGraphic) }}" alt="{{ $firstSection['image_alt_text'] ?? 'Empty state visual' }}" class="mx-auto h-36 w-auto object-contain mb-6">
                                @else
                                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-amber-50 text-amber-700 mb-6 border border-amber-200">
                                        <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                @endif

                                @if (in_array($pageKey, ['cart_empty', 'wishlist_empty', 'search_empty'], true))
                                    <h2 class="font-serif italic text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                                        {{ $firstSection['heading'] ?: ($pageKey === 'cart_empty' ? 'Your Cart is Empty' : ($pageKey === 'wishlist_empty' ? 'Your Wishlist is Empty' : 'Oops! No items found')) }}
                                    </h2>
                                @else
                                    <h2 class="font-serif text-3xl font-bold tracking-tight text-slate-900">
                                        {{ $firstSection['heading'] ?: ($pageKey === 'address_empty' ? 'Your Address Book is Empty' : 'No Orders Yet') }}
                                    </h2>
                                @endif

                                @if (! empty($firstSection['tagline']))
                                    <p class="mt-3 text-sm text-slate-600 max-w-md mx-auto leading-relaxed">{{ $firstSection['tagline'] }}</p>
                                @endif

                                <div class="mt-8">
                                    <a href="{{ $firstSection['button_url'] ?: '/shop' }}" class="inline-block rounded-full bg-amber-400 px-8 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-sm hover:bg-amber-500 transition">
                                        {{ $firstSection['button_label'] ?: (in_array($pageKey, ['wishlist_empty', 'search_empty'], true) ? 'CONTINUE SHOPPING' : ($pageKey === 'cart_empty' ? 'GO SHOP' : ($pageKey === 'address_empty' ? 'ADD ADDRESS' : 'SHOP NOW'))) }}
                                    </a>
                                </div>
                            </div>

                            @if (in_array($pageKey, ['cart_empty', 'wishlist_empty', 'search_empty'], true))
                                <!-- Featured Collections Row (Figma Page 28, 30, 33) -->
                                <div class="mx-auto max-w-5xl border-t border-slate-100 pt-10 mt-6">
                                    <h3 class="font-serif text-xl font-bold text-slate-900">Featured collections</h3>
                                    <p class="text-xs text-slate-500 mt-1">These products are made sustainably based on durability and standards.</p>
                                    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                        @foreach ([
                                            ['title' => 'Gold Statement Hoops', 'price' => '₹ 4,990', 'img' => 'content/images/home-golden-edit.jpg'],
                                            ['title' => 'Layered Pendant Necklace', 'price' => '₹ 8,990', 'img' => 'content/images/home-statement.jpg'],
                                            ['title' => 'Classic Pearl Choker', 'price' => '₹ 12,490', 'img' => 'content/images/home-classics.jpg'],
                                            ['title' => 'Bold Stacking Rings', 'price' => '₹ 3,490', 'img' => 'content/images/home-handbag.jpg'],
                                        ] as $mockProduct)
                                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-center shadow-sm">
                                                <div class="aspect-square w-full overflow-hidden rounded-lg bg-slate-200/60 mb-3">
                                                    @if (! empty($mockProduct['img']))
                                                        <img src="{{ $this->imageUrl($mockProduct['img']) }}" alt="{{ $mockProduct['title'] }}" class="h-full w-full object-cover">
                                                    @else
                                                        <div class="h-full w-full flex items-center justify-center text-xs text-slate-400">Product Photo</div>
                                                    @endif
                                                </div>
                                                <p class="truncate text-xs font-medium text-slate-900">{{ $mockProduct['title'] }}</p>
                                                <p class="mt-1 text-xs font-bold text-slate-800">{{ $mockProduct['price'] }}</p>
                                                <button type="button" class="mt-2 w-full rounded-md border border-slate-200 bg-white py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">Add to bag</button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                    @elseif ($pageKey === 'not_found')
                        <!-- 404 Page (Figma Page 14 Split Layout) -->
                        @php
                            $firstSection = $builderState['sections'][0] ?? [];
                            $img404 = ! empty($firstSection['image_path']) ? $firstSection['image_path'] : 'content/images/home-golden-edit.jpg';
                        @endphp
                        <div class="min-h-[520px] grid md:grid-cols-2 items-center bg-white">
                            <!-- Left: 3 Gold Rings Photo -->
                            <div class="h-full overflow-hidden bg-slate-100">
                                @if ($img404)
                                    <img src="{{ $this->imageUrl($img404) }}" alt="{{ $firstSection['image_alt_text'] ?? '404 Photo' }}" class="h-full w-full object-cover min-h-[460px]">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xs text-slate-400 min-h-[460px]">404 Editorial Photo</div>
                                @endif
                            </div>
                            <!-- Right: Huge 404 + Oops! This page slipped away -->
                            <div class="p-8 sm:p-14 space-y-5">
                                <div class="font-serif text-7xl sm:text-8xl font-black tracking-tight text-slate-900 leading-none">
                                    4<span class="inline-block relative">0<span class="absolute inset-0 flex items-center justify-center"><span class="h-3 w-3 rounded-full bg-slate-900"></span></span></span>4
                                </div>
                                <h2 class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                                    {{ $firstSection['heading'] ?: 'Oops! This page slipped away' }}
                                </h2>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                                    {{ $firstSection['tagline'] ?: "Looks like this little accessory is missing. Let's help you find something beautiful instead." }}
                                </p>
                                <div class="pt-2">
                                    <a href="{{ $firstSection['button_url'] ?: '/' }}" class="inline-block rounded-full bg-amber-400 px-8 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-sm hover:bg-amber-500 transition">
                                        {{ $firstSection['button_label'] ?: 'BACK TO HOME' }}
                                    </a>
                                </div>
                            </div>
                        </div>

                    @elseif ($pageKey === 'auth_logout_confirm')
                        <!-- Logout Confirmation (Figma Page 46) -->
                        @php $firstSection = $builderState['sections'][0] ?? []; @endphp
                        <div class="px-6 py-12 sm:px-12 bg-white">
                            <!-- Breadcrumb -->
                            <div class="mx-auto max-w-5xl mb-8 flex items-center gap-2 text-xs text-slate-500 font-medium">
                                <span>HOME</span>
                                <span>/</span>
                                <span>ACCOUNT DASHBOARD</span>
                                <span>/</span>
                                <span class="text-slate-900 font-semibold">LOGOUT</span>
                            </div>

                            <div class="mx-auto max-w-5xl rounded-2xl border border-slate-200 bg-white p-8 sm:p-10 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
                                <div class="space-y-3 max-w-2xl text-left">
                                    <h2 class="font-serif italic text-3xl sm:text-4xl font-bold text-slate-900">
                                        {{ $firstSection['heading'] ?: 'Logout' }}
                                    </h2>
                                    <p class="text-sm text-slate-600 leading-relaxed">
                                        {{ $firstSection['tagline'] ?: 'You will be securely signed out of your account. You can sign in again anytime to continue shopping.' }}
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <a href="{{ $firstSection['button_url'] ?: '/logout' }}" class="inline-block rounded-full bg-red-600 px-8 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-sm hover:bg-red-700 transition">
                                        {{ $firstSection['button_label'] ?: 'LOG OUT ↗' }}
                                    </a>
                                </div>
                            </div>
                        </div>

                    @elseif ($pageKey === 'customer_account')
                        <!-- Customer Account Dashboard Figma High-Fidelity Preview -->
                        @php
                            $secByKey = collect($builderState['sections'])->keyBy('section_key');
                            $headerSec = $secByKey->get('header_greeting', []);
                            $profileSec = $secByKey->get('profile_card', []);
                            $statsSec = $secByKey->get('stats_overview', []);
                            $orderSec = $secByKey->get('latest_order', []);
                            $addressSec = $secByKey->get('default_address', []);
                            $securitySec = $secByKey->get('security_card', []);
                            $statCards = $statsSec['settings']['cards'] ?? [];
                        @endphp
                        <div class="bg-[#faf8f5] px-6 py-8 sm:px-10 space-y-8" style="background-color: #faf8f5; min-height: 100%;">
                            <!-- Breadcrumb & Top Greeting Header -->
                            <div class="mx-auto max-w-6xl space-y-4" style="max-width: 72rem; margin: 0 auto;">
                                <div class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                    <span>HOME</span>
                                    <span>/</span>
                                    <span class="rounded bg-[#f39c12] px-2 py-0.5 text-slate-900 font-bold" style="background-color: #f39c12; border-radius: 4px; padding: 2px 8px; font-weight: 700;">ACCOUNT DASHBOARD</span>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                    <div class="space-y-1.5" style="max-width: 650px;">
                                        <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-slate-900" style="font-family: 'Playfair Display', Georgia, serif; font-style: italic; font-size: 2.75rem; line-height: 1.15; color: #1e293b;">
                                            {{ $headerSec['heading'] ?? 'Your little corner.' }}
                                        </h1>
                                        <p class="text-xs sm:text-sm text-slate-600" style="color: #64748b; font-size: 0.875rem; margin-top: 6px;">
                                            {{ str_replace('{customer_name}', 'Ananya', $headerSec['tagline'] ?? 'Welcome back, Ananya. Your details, your orders and all your favourite finishing touches, in one place.') }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0" style="display: flex; gap: 12px; align-items: center; flex-shrink: 0;">
                                        <button type="button" class="rounded-full px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm" style="background-color: #a31a1a; border-radius: 9999px; padding: 8px 20px; font-size: 11px; font-weight: 700; color: white;">
                                            {{ $headerSec['button_label'] ?? 'LOG OUT' }}
                                        </button>
                                        <button type="button" class="rounded-full px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-sm" style="background-color: #f39c12; border-radius: 9999px; padding: 8px 20px; font-size: 11px; font-weight: 700; color: #0f172a;">
                                            {{ $headerSec['settings']['secondary_button_label'] ?? 'UPDATE PASSWORD' }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Main Grid: Left Profile Sidebar & Right Content Sections -->
                            <div class="mx-auto max-w-6xl flex flex-col lg:flex-row items-start gap-8" style="max-width: 72rem; margin: 0 auto; display: flex; flex-direction: row; gap: 28px; align-items: flex-start; width: 100%;">
                                <!-- Left Sidebar Card (Fixed 300px width) -->
                                <aside class="space-y-4" style="width: 300px; min-width: 300px; flex-shrink: 0;">
                                    <div class="rounded-3xl p-6 space-y-5 border border-stone-200/60 shadow-sm" style="background-color: #f5efe6; border-radius: 1.5rem; padding: 1.5rem;">
                                        <div class="flex items-center gap-3" style="display: flex; align-items: center; gap: 12px;">
                                            <div class="flex h-12 w-12 items-center justify-center rounded-full font-bold text-slate-700 text-sm" style="background-color: #e8d5c4; border-radius: 9999px; width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                                AS
                                            </div>
                                            <div>
                                                <h3 class="font-bold text-slate-900 text-base" style="font-weight: 700; color: #0f172a; font-size: 1rem;">Ananya Sharma</h3>
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500" style="font-size: 10px; color: #64748b; letter-spacing: 0.05em;">MEMBER SINCE MAY 2025</p>
                                            </div>
                                        </div>
                                        <div style="padding-top: 8px;">
                                            <a href="#" class="text-[11px] font-bold uppercase tracking-wider text-slate-900 hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a; text-decoration: none;">
                                                {{ $profileSec['button_label'] ?? 'UPDATE PROFILE ↗' }}
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Navigation Links -->
                                    <nav class="rounded-3xl bg-white p-3 border border-stone-200/60 shadow-sm space-y-1 text-xs font-semibold text-slate-700" style="background-color: #ffffff; border-radius: 1.5rem; padding: 12px; border: 1px solid #e7e5e4;">
                                        <div class="flex items-center gap-3 px-4 py-2.5 text-white shadow-sm" style="background-color: #0d3b66; border-radius: 1rem; color: #ffffff; padding: 10px 16px; display: flex; align-items: center; gap: 12px; font-weight: 600;">
                                            <span>👤</span>
                                            <span>Profile</span>
                                        </div>
                                        <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 rounded-xl cursor-pointer" style="padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #334155;">
                                            <span>📦</span>
                                            <span>Orders</span>
                                        </div>
                                        <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 rounded-xl cursor-pointer" style="padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #334155;">
                                            <span>📍</span>
                                            <span>Address book</span>
                                        </div>
                                        <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 rounded-xl cursor-pointer" style="padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #334155;">
                                            <span>🔒</span>
                                            <span>Password</span>
                                        </div>
                                        <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 rounded-xl cursor-pointer text-slate-500" style="padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #64748b;">
                                            <span>↩</span>
                                            <span>LOG OUT</span>
                                        </div>
                                    </nav>

                                    <!-- Sidebar Help Box -->
                                    <div class="px-4 py-3 space-y-1 text-xs text-slate-600" style="padding: 12px 16px;">
                                        <p style="font-size: 12px; color: #64748b;">{{ $profileSec['tagline'] ?? 'Need a little help with your account?' }}</p>
                                        <a href="#" class="font-bold text-slate-900 uppercase text-[11px] hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a;">
                                            {{ $profileSec['settings']['secondary_button_label'] ?? 'CONTACT US ↗' }}
                                        </a>
                                    </div>
                                </aside>

                                <!-- Right Main Content (Flexible remaining space) -->
                                <div class="space-y-6" style="flex: 1; min-width: 0; width: 100%;">
                                    <!-- Top 3 Stats Badges in Horizontal Row -->
                                    <div class="grid grid-cols-3 gap-4" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                                        <div class="rounded-2xl p-4 flex items-center gap-4 border border-stone-200/60 shadow-sm" style="background-color: #f5efe6; border-radius: 1.25rem; padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 14px;">
                                            <span class="text-3xl font-black text-[#0d3b66]" style="font-size: 1.75rem; font-weight: 900; color: #0d3b66;">03</span>
                                            <span class="text-xs font-semibold text-slate-700 leading-snug" style="font-size: 12px; font-weight: 600; color: #334155;">{{ $statCards[0]['title'] ?? 'Orders placed' }}</span>
                                        </div>
                                        <div class="rounded-2xl p-4 flex items-center gap-4 border border-stone-200/60 shadow-sm" style="background-color: #f5efe6; border-radius: 1.25rem; padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 14px;">
                                            <span class="text-3xl font-black text-[#0d3b66]" style="font-size: 1.75rem; font-weight: 900; color: #0d3b66;">02</span>
                                            <span class="text-xs font-semibold text-slate-700 leading-snug" style="font-size: 12px; font-weight: 600; color: #334155;">{{ $statCards[1]['title'] ?? 'Saved addresses' }}</span>
                                        </div>
                                        <div class="rounded-2xl p-4 flex items-center gap-4 border border-stone-200/60 shadow-sm" style="background-color: #f5efe6; border-radius: 1.25rem; padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 14px;">
                                            <span class="text-3xl font-black text-[#0d3b66]" style="font-size: 1.75rem; font-weight: 900; color: #0d3b66;">06</span>
                                            <span class="text-xs font-semibold text-slate-700 leading-snug" style="font-size: 12px; font-weight: 600; color: #334155;">{{ $statCards[2]['title'] ?? 'Wishlist favourites' }}</span>
                                        </div>
                                    </div>

                                    <!-- Latest Order Card -->
                                    <article class="rounded-3xl p-6 sm:p-7 space-y-4 border border-stone-200/60 shadow-sm" style="background-color: #f5efe6; border-radius: 1.5rem; padding: 1.75rem;">
                                        <div class="flex items-center justify-between border-b border-stone-300/60 pb-3" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #d6d3d1; padding-bottom: 12px;">
                                            <h2 class="text-xl sm:text-2xl font-bold text-slate-900" style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.5rem; color: #0f172a; font-weight: 700;">
                                                {{ $orderSec['heading'] ?? 'Your latest little joy.' }}
                                            </h2>
                                            <a href="#" class="text-xs font-bold uppercase tracking-wider text-slate-900 hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a; text-decoration: none;">
                                                {{ $orderSec['button_label'] ?? 'VIEW ALL ORDERS ↗' }}
                                            </a>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs" style="display: flex; justify-content: space-between; align-items: center; padding-top: 4px;">
                                            <div>
                                                <span class="font-bold uppercase tracking-wider text-[#0d3b66]" style="color: #0d3b66; font-weight: 700; font-size: 11px;">ORDER #ACC-10482</span>
                                                <span class="text-slate-500 ml-2" style="color: #64748b; font-size: 11px; margin-left: 8px;">Placed 18 October 2026 · 2 items</span>
                                            </div>
                                            <span class="rounded px-2.5 py-1 text-[10px] font-bold text-[#0d3b66] uppercase" style="background-color: #dbeafe; color: #0d3b66; border-radius: 4px; padding: 3px 8px; font-weight: 700; font-size: 10px;">DELIVERED · 14 OCT</span>
                                        </div>
                                        <div class="text-xs font-medium text-slate-800 space-y-1" style="padding-top: 6px;">
                                            <p style="font-weight: 600; font-size: 13px; color: #1e293b;">Everyday Chain Necklace + Classic Hoops</p>
                                            <p class="text-slate-500" style="color: #64748b; font-size: 12px;">Paid ₹ 4,490 · Standard delivery</p>
                                        </div>
                                        <div style="padding-top: 8px;">
                                            <a href="#" class="text-xs font-bold uppercase tracking-wider text-slate-900 hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a;">
                                                {{ $orderSec['settings']['view_order_button_label'] ?? 'VIEW ORDER ↗' }}
                                            </a>
                                        </div>
                                    </article>

                                    <!-- Bottom 2-Card Row: Default Address & Password Security -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px;">
                                        <!-- Default Address Card -->
                                        <div class="rounded-3xl bg-white p-6 space-y-4 border border-stone-200/70 shadow-sm" style="background-color: #ffffff; border-radius: 1.5rem; padding: 1.5rem; border: 1px solid #e7e5e4;">
                                            <h3 class="text-lg font-bold text-slate-900" style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #0f172a;">
                                                {{ $addressSec['heading'] ?? 'Home sweet home.' }}
                                            </h3>
                                            <div class="space-y-1 text-xs text-slate-600" style="font-size: 12px; color: #475569; line-height: 1.6;">
                                                <p class="font-bold text-slate-900" style="font-weight: 700; color: #0f172a;">Ananya Sharma</p>
                                                <p>24, Garden View Apartments, Indiranagar</p>
                                                <p>Bengaluru, Karnataka 560038, India</p>
                                                <p>+91 98765 43210</p>
                                            </div>
                                            <div style="padding-top: 8px;">
                                                <a href="#" class="text-xs font-bold uppercase tracking-wider text-slate-900 hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a;">
                                                    {{ $addressSec['button_label'] ?? 'ADDRESS BOOK ↗' }}
                                                </a>
                                            </div>
                                        </div>

                                        <!-- Password & Security Card -->
                                        <div class="rounded-3xl p-6 space-y-4 border border-stone-200/70 shadow-sm" style="background-color: #f4ebcb; border-radius: 1.5rem; padding: 1.5rem; border: 1px solid #e7e5e4;">
                                            <h3 class="text-lg font-bold text-slate-900" style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #0f172a;">
                                                {{ $securitySec['heading'] ?? 'Keep it just for you.' }}
                                            </h3>
                                            <p class="text-xs text-slate-700 leading-relaxed" style="font-size: 12px; color: #334155; line-height: 1.6;">
                                                {{ $securitySec['body'] ?? 'A strong password keeps your account safe. You can update yours any time.' }}
                                            </p>
                                            <div style="padding-top: 12px;">
                                                <button type="button" class="text-xs font-bold uppercase tracking-wider text-slate-900 hover:underline" style="font-size: 11px; font-weight: 700; color: #0f172a; background: none; border: none; padding: 0; cursor: pointer;">
                                                    {{ $securitySec['button_label'] ?? 'CHANGE PASSWORD ↗' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    @elseif (in_array($pageKey, ['auth_login', 'auth_register', 'auth_reset_password', 'auth_otp', 'auth_new_password'], true))
                        <!-- Auth Screen Figma Split Layout -->
                        @php $firstSection = $builderState['sections'][0] ?? []; @endphp
                        <div class="grid min-h-[500px] md:grid-cols-2">
                            <!-- Left: Form -->
                            <div class="flex items-center justify-center p-8 sm:p-12">
                                <div class="w-full max-w-md space-y-6">
                                    <div>
                                        <h2 class="font-serif text-3xl font-bold text-slate-900">{{ $firstSection['heading'] ?: 'Log in' }}</h2>
                                        @if (! empty($firstSection['tagline']))
                                            <p class="mt-2 text-sm text-slate-600">{{ $firstSection['tagline'] }}</p>
                                        @endif
                                    </div>
                                    <div class="space-y-4">
                                        @if ($pageKey === 'auth_register')
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 uppercase">Name</label>
                                                <input type="text" disabled placeholder="Enter your name" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-400">
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 uppercase">Email Address</label>
                                            <input type="email" disabled placeholder="you@example.com" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-400">
                                        </div>
                                        @if ($pageKey !== 'auth_reset_password' && $pageKey !== 'auth_otp')
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 uppercase">Password</label>
                                                <input type="password" disabled value="••••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-400">
                                            </div>
                                        @endif
                                        <button type="button" class="w-full rounded-lg bg-emerald-600 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm">
                                            {{ $firstSection['button_label'] ?: 'Submit' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <!-- Right: Lifestyle Photo -->
                            <div class="hidden bg-slate-100 md:block">
                                @if (! empty($firstSection['image_path']))
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($firstSection['image_path']) }}" alt="{{ $firstSection['image_alt_text'] ?? 'Auth banner' }}" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xs text-slate-400">Side banner lifestyle image</div>
                                @endif
                            </div>
                        </div>

                    @else
                        <!-- Dynamic Figma Storefront Sections Preview -->
                        @foreach ($builderState['sections'] as $secIdx => $sec)
                            @if ($sec['is_active'] ?? true)
                                @php $secKey = $sec['section_key'] ?? ''; @endphp

                                @if ($pageKey === 'about' && $secKey === 'values')
                                    <!-- Figma Page 08: Our Values Section (Yellow/Amber Banner) -->
                                    <section class="bg-amber-400 px-6 py-14 text-slate-900 sm:px-12">
                                        <div class="mx-auto max-w-6xl">
                                            <div class="max-w-2xl">
                                                <h2 class="font-serif text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $sec['heading'] ?: 'Little details. Big feeling.' }}</h2>
                                                @if (! empty($sec['tagline']))
                                                    <p class="mt-2 text-sm text-slate-800 leading-relaxed">{{ $sec['tagline'] }}</p>
                                                @endif
                                            </div>

                                            @if (! empty($sec['settings']['cards']))
                                                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                                    @foreach ($sec['settings']['cards'] as $card)
                                                        @php $cardIcon = $card['icon'] ?? 'sparkles'; @endphp
                                                        <article class="rounded-2xl bg-white p-6 shadow-sm">
                                                            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white shadow-sm text-base">
                                                                @if ($cardIcon === 'sparkles') ✨
                                                                @elseif ($cardIcon === 'heart') 🤍
                                                                @elseif ($cardIcon === 'gift') 🎁
                                                                @elseif ($cardIcon === 'shield') 🛡️
                                                                @elseif ($cardIcon === 'truck') 🚚
                                                                @elseif ($cardIcon === 'arrow-path') 🔄
                                                                @else ❓
                                                                @endif
                                                            </div>
                                                            <h3 class="font-bold text-slate-900">{{ $card['title'] ?? $card['label'] ?? '' }}</h3>
                                                            @if (! empty($card['subtitle']) || ! empty($card['tagline']))
                                                                <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $card['subtitle'] ?? $card['tagline'] }}</p>
                                                            @endif
                                                        </article>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </section>

                                @elseif ($pageKey === 'about' && (str_contains($secKey, 'loved') || str_contains(strtolower($sec['title'] ?? ''), 'loved')))
                                    <!-- Figma Page 08: Loved for a Reason Section (Royal Blue Collage: 3 Left Photos, 3 Right Photos, No Eyebrow, No Button) -->
                                    @php
                                        $gImages = $sec['settings']['gallery_images'] ?? [];
                                        $leftImg1 = $gImages[0]['image_path'] ?? 'content/images/about-one.webp';
                                        $leftImg2 = $gImages[1]['image_path'] ?? 'content/images/about-three.webp';
                                        $leftImg3 = $gImages[2]['image_path'] ?? 'content/images/about-two.webp';
                                        $rightImg1 = $gImages[3]['image_path'] ?? 'content/images/work-style-01.webp';
                                        $rightImg2 = $gImages[4]['image_path'] ?? 'content/images/product-01.webp';
                                        $rightImg3 = $gImages[5]['image_path'] ?? 'content/images/work-style-02.webp';
                                        $resolveCollageImg = function(?string $raw) {
                                            if (empty($raw)) return null;
                                            return $this->imageUrl($raw);
                                        };
                                    @endphp
                                    <section class="bg-[#002fbb] text-white px-6 py-14 sm:px-12">
                                        <div class="mx-auto max-w-6xl grid gap-6 lg:grid-cols-12 items-center">
                                            <!-- Left Column: 3 Stacked Photos -->
                                            <div class="lg:col-span-3 grid grid-cols-3 lg:grid-cols-1 gap-3">
                                                @if ($leftImg1)
                                                    <img src="{{ $resolveCollageImg($leftImg1) }}" alt="Left Side Image 1 (Top)" class="h-28 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-24 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Left Image 1 (Top)</div>
                                                @endif
                                                @if ($leftImg2)
                                                    <img src="{{ $resolveCollageImg($leftImg2) }}" alt="Left Side Image 2 (Middle)" class="h-32 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-28 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Left Image 2 (Middle)</div>
                                                @endif
                                                @if ($leftImg3)
                                                    <img src="{{ $resolveCollageImg($leftImg3) }}" alt="Left Side Image 3 (Bottom)" class="h-28 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-24 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Left Image 3 (Bottom)</div>
                                                @endif
                                            </div>

                                            <!-- Center: Script Title and Narrative (No Eyebrow, No Button) -->
                                            <div class="lg:col-span-6 text-center px-4 space-y-4">
                                                <h2 class="font-serif italic text-4xl sm:text-5xl font-bold tracking-tight text-white">{{ $sec['heading'] ?: 'Loved for a Reason.' }}</h2>
                                                @if (! empty($sec['body']))
                                                    <p class="text-xs sm:text-sm leading-relaxed text-emerald-100 max-w-lg mx-auto">{{ $sec['body'] }}</p>
                                                @endif
                                            </div>

                                            <!-- Right Column: 3 Stacked Photos -->
                                            <div class="lg:col-span-3 grid grid-cols-3 lg:grid-cols-1 gap-3">
                                                @if ($rightImg1)
                                                    <img src="{{ $resolveCollageImg($rightImg1) }}" alt="Right Side Image 1 (Top)" class="h-28 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-24 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Right Image 1 (Top)</div>
                                                @endif
                                                @if ($rightImg2)
                                                    <img src="{{ $resolveCollageImg($rightImg2) }}" alt="Right Side Image 2 (Middle)" class="h-32 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-28 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Right Image 2 (Middle)</div>
                                                @endif
                                                @if ($rightImg3)
                                                    <img src="{{ $resolveCollageImg($rightImg3) }}" alt="Right Side Image 3 (Bottom)" class="h-28 w-full rounded-lg object-cover">
                                                @else
                                                    <div class="h-24 w-full rounded-lg bg-emerald-900/60 border border-emerald-400/30 flex items-center justify-center text-[10px] text-emerald-200">Right Image 3 (Bottom)</div>
                                                @endif
                                            </div>
                                        </div>
                                    </section>

                                @elseif ($pageKey === 'about' && $secKey === 'newsletter_subscription')
                                    <!-- Figma Page 08: Newsletter / Promo Banner (Section 06) -->
                                    <section class="border-t border-slate-100 bg-white px-6 py-14 sm:px-12">
                                        <div class="mx-auto max-w-6xl grid gap-8 md:grid-cols-2 items-center">
                                            <div class="space-y-4 max-w-md">
                                                <h2 class="font-serif text-3xl font-bold italic tracking-tight text-slate-900 sm:text-4xl">
                                                    {{ $sec['heading'] ?: 'Create Something Amazing' }}
                                                </h2>
                                                @if (! empty($sec['tagline']))
                                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $sec['tagline'] }}</p>
                                                @endif
                                                <div class="pt-2 flex gap-2">
                                                    <input type="email" disabled placeholder="Your email address" class="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-400">
                                                    <button type="button" class="rounded-full bg-amber-400 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-900 shadow-sm">
                                                        {{ $sec['button_label'] ?: 'SUBMIT' }}
                                                    </button>
                                                </div>
                                            </div>
                                            @if (! empty($sec['image_path']))
                                                <div class="overflow-hidden rounded-2xl bg-slate-50 border border-slate-100">
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sec['image_path']) }}" alt="{{ $sec['image_alt_text'] ?? 'Visual' }}" class="h-64 w-full object-cover">
                                                </div>
                                            @endif
                                        </div>
                                    </section>

                                @else
                                    <!-- Standard Section Layout -->
                                    <section class="border-b border-slate-100 px-6 py-12 last:border-b-0 sm:px-12">
                                        <div class="mx-auto max-w-6xl">
                                            <div class="grid gap-8 md:grid-cols-2 items-center">
                                                <div class="{{ ($secIdx % 2 === 1) ? 'md:order-2' : '' }} space-y-4">
                                                    @if (! empty($sec['subline']))
                                                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">{{ $sec['subline'] }}</span>
                                                    @elseif (! empty($sec['tagline']) && (str_contains($sec['tagline'], 'STORY') || str_contains($sec['tagline'], 'SEE IT') || str_contains($sec['tagline'], 'REASON')))
                                                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">{{ $sec['tagline'] }}</span>
                                                    @endif
                                                    @if (! empty($sec['heading']))
                                                        <h2 class="font-serif text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $sec['heading'] }}</h2>
                                                    @endif
                                                    @if (! empty($sec['tagline']) && ! (str_contains($sec['tagline'], 'STORY') || str_contains($sec['tagline'], 'SEE IT') || str_contains($sec['tagline'], 'REASON')))
                                                        <p class="text-sm font-medium text-slate-700">{{ $sec['tagline'] }}</p>
                                                    @endif
                                                    @if (! empty($sec['body']))
                                                        <p class="whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $sec['body'] }}</p>
                                                    @endif
                                                    @if (! empty($sec['button_label']))
                                                        <div class="pt-2">
                                                            <a href="{{ $sec['button_url'] ?: '#' }}" class="inline-block rounded-lg bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-slate-800">
                                                                {{ $sec['button_label'] }}
                                                            </a>
                                                        </div>
                                                    @endif
                                                </div>

                                                @if (! empty($sec['image_path']))
                                                    <div class="{{ ($secIdx % 2 === 1) ? 'md:order-1' : '' }} overflow-hidden rounded-2xl bg-slate-50 border border-slate-100 shadow-sm">
                                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sec['image_path']) }}" alt="{{ $sec['image_alt_text'] ?? 'Section photo' }}" class="h-64 w-full object-cover">
                                                    </div>
                                                @endif
                                            </div>

                                            @if (! empty($sec['settings']['cards']) && $pageKey !== 'about')
                                                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                    @foreach ($sec['settings']['cards'] as $card)
                                                        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                                                            @if (! empty($card['image_path']))
                                                                <img class="mb-3 h-36 w-full rounded-lg object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($card['image_path']) }}" alt="{{ $card['image_alt_text'] ?? $card['label'] }}">
                                                            @endif
                                                            @if (! empty($card['eyebrow']))
                                                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">{{ $card['eyebrow'] }}</span>
                                                            @endif
                                                            <h3 class="font-bold text-slate-900">{{ $card['title'] ?? $card['label'] ?? '' }}</h3>
                                                            @if (! empty($card['subtitle']) || ! empty($card['tagline']))
                                                                <p class="mt-1 text-xs text-slate-600">{{ $card['subtitle'] ?? $card['tagline'] }}</p>
                                                            @endif
                                                            @if (! empty($card['button_label']))
                                                                <a href="{{ $card['url'] ?? '#' }}" class="mt-3 inline-flex text-xs font-semibold text-emerald-600 hover:underline">{{ $card['button_label'] }} →</a>
                                                            @endif
                                                        </article>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </section>

                                @endif
                            @endif
                        @endforeach
                    @endif
                </main>
            </div>

        @else
            <!-- Horizontal Section Navigation Tabs + Section Panels (Instant Alpine Switch) -->
            @php
                $visibleSections = collect($builderState['sections'])
                    ->reject(fn (array $sec): bool => $pageKey === 'faq' && ($sec['section_key'] ?? '') === 'faq_categories')
                    ->values();
            @endphp
            <div x-data="{ activeSectionId: @entangle('selectedSectionId') }" class="space-y-4">
                @if ($visibleSections->count() > 1)
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-2 shadow-sm" style="scrollbar-width: none; -ms-overflow-style: none;">
                        <style>.site-content-nav::-webkit-scrollbar { display: none; }</style>
                        <nav class="site-content-nav flex space-x-1 overflow-x-auto" aria-label="Sections">
                            @foreach ($visibleSections as $index => $section)
                                <button
                                    type="button"
                                    @click="activeSectionId = '{{ $section['id'] }}'"
                                    class="flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold transition"
                                    :class="activeSectionId === '{{ $section['id'] }}' ? 'bg-[#111111] text-white shadow' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                >
                                    <span
                                        class="flex h-5 w-5 items-center justify-center rounded-full text-[10px]"
                                        :class="activeSectionId === '{{ $section['id'] }}' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                                    >
                                        {{ $index + 1 }}
                                    </span>
                                    {{ $section['title'] ?: 'Section ' . ($index + 1) }}
                                </button>
                            @endforeach
                        </nav>
                    </div>
                @endif

                <!-- Section Panels: Rendered together, toggled instantly (0ms) on client -->
                @forelse ($builderState['sections'] as $sIndex => $section)
                    @if ($pageKey === 'faq' && ($section['section_key'] ?? '') === 'faq_categories')
                        @continue
                    @endif
                    @php
                        $cfg = $fieldConfigs[$section['id']] ?? $this->getSectionFieldConfig($section);
                        $hasImage = $cfg['has_image'] ?? false;
                        $imagePosition = $cfg['image_position'] ?? 'right';
                    @endphp
                    <div
                        x-show="activeSectionId === '{{ $section['id'] }}'"
                        x-cloak
                        wire:key="selected-section-editor-{{ $section['id'] }}"
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5"
                    >
                        <!-- Section Top Header -->
                        <div class="sticky top-[9.25rem] z-10 flex items-center justify-between border-b border-slate-100 bg-white pb-3 pt-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-[#111111] px-2 py-0.5 text-xs font-bold text-white">Section 0{{ $sIndex + 1 }}</span>
                                <h3 class="text-base font-bold text-slate-900">{{ $section['title'] }}</h3>
                            </div>
                        </div>

                        <!-- Side-by-Side Content Grid -->
                        @if ($hasImage)
                            <div class="grid gap-6 md:grid-cols-2 items-start">
                                @if ($imagePosition === 'left')
                                    <!-- Left Column: Image Box Panel -->
                                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-5 space-y-3">
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['image_label'] ?? 'Photo' }}</label>
                                        @php
                                            $imageSrc = $this->imageUrl($section['image_path'] ?? null);
                                        @endphp
                                        @if ($imageSrc)
                                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm flex items-center justify-center">
                                                <img src="{{ $imageSrc }}" alt="{{ $section['image_alt_text'] ?? 'Photo' }}" class="max-h-36 max-w-full object-contain">
                                            </div>
                                        @else
                                            <div class="flex h-36 w-full items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white text-xs text-slate-400">
                                                No photo uploaded
                                            </div>
                                        @endif
                                        <div
                                            x-data="{ targetPath: 'builderState.sections.{{ $sIndex }}.image_path' }"
                                            x-on:media-file-selected.window="
                                                if (window.__activeSiteContentMediaTarget === targetPath) {
                                                    const payload = Array.isArray($event.detail) ? $event.detail[0] : $event.detail;
                                                    if (payload?.path) {
                                                        $wire.set(targetPath, payload.path);
                                                    }
                                                }
                                            "
                                            class="pt-1"
                                        >
                                            <input
                                                type="file"
                                                x-ref="fileInput"
                                                wire:model="mediaUpload"
                                                x-on:change="setTimeout(() => $wire.uploadMedia('section', 'image_path', '{{ $section['id'] }}'), 150)"
                                                accept="image/*,.svg"
                                                class="hidden"
                                            >
                                            <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 p-4 text-center space-y-1">
                                                <button
                                                    type="button"
                                                    x-on:click="window.__activeSiteContentMediaTarget = targetPath; Livewire.dispatch('open-media-file-manager')"
                                                    class="text-xs font-semibold text-amber-700 hover:underline"
                                                >
                                                    Choose media
                                                </button>
                                                <div class="text-[11px] text-slate-400">or</div>
                                                <button
                                                    type="button"
                                                    x-on:click="$refs.fileInput.click()"
                                                    class="text-xs font-semibold text-amber-700 hover:underline"
                                                >
                                                    Upload from device
                                                </button>
                                            </div>
                                        </div>
                                        <div class="pt-1">
                                            <label for="content-section-alt-{{ $section['id'] }}" class="block text-xs font-semibold text-slate-700">Alt Text</label>
                                            <input id="content-section-alt-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.image_alt_text" placeholder="Image description for accessibility" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    </div>
                                @endif

                                <!-- Text Column Panel -->
                                <div class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-5 space-y-4">
                                    @if (! in_array($pageKey, ['contact', 'about', 'home', 'footer', 'header', 'auth_login', 'auth_register', 'auth_reset_password', 'auth_otp', 'auth_new_password', 'journal_detail', 'product_detail', 'order_return', 'order_cancel', 'customer_account', 'tax_invoice', 'cart_checkout', 'not_found', 'search'], true))
                                        <div>
                                            <label for="content-section-title-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Section Name</label>
                                            <input id="content-section-title-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.title" placeholder="e.g. Hero banner" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    @endif

                                    @if ($cfg['has_eyebrow'] ?? false)
                                        <div>
                                            <label for="content-section-eyebrow-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['eyebrow_label'] ?? 'Eyebrow' }}</label>
                                            <input id="content-section-eyebrow-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.subline" placeholder="e.g. OUR STORY" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    @endif

                                    @if ($cfg['has_split_heading'] ?? false)
                                        <div class="grid gap-3 sm:grid-cols-3">
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Headline Line 1</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_1" placeholder="SHINE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-[#1F4D1A]">Headline Line 2 (Green)</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_2" placeholder="EVERY" class="mt-1 w-full rounded-lg border border-lime-400 bg-lime-50/40 px-3 py-2 text-sm font-semibold text-[#1F4D1A] focus:border-[#1F4D1A] focus:outline-none focus:ring-1 focus:ring-[#1F4D1A]">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Headline Line 3</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_3" placeholder="DAY." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        </div>
                                    @elseif ($cfg['has_heading'] ?? true)
                                        <div class="{{ ($cfg['has_eyebrow'] ?? false) ? '' : 'md:col-span-2' }}">
                                            <label for="content-section-heading-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['heading_label'] ?? 'Heading' }}</label>
                                            <input id="content-section-heading-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.heading" placeholder="Enter heading..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    @endif

                                    @if ($cfg['has_tagline'] ?? false)
                                        <div>
                                            <label for="content-section-tagline-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['tagline_label'] ?? 'Subtitle' }}</label>
                                            <textarea id="content-section-tagline-{{ $section['id'] }}" rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.tagline" placeholder="Enter subtitle..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                        </div>
                                    @endif

                                    @if ($cfg['has_subline'] ?? false)
                                        <div>
                                            <label for="content-section-subline-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['subline_label'] ?? 'Additional Guidance Message' }}</label>
                                            <textarea id="content-section-subline-{{ $section['id'] }}" rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.subline" placeholder="Enter additional guidance message..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                        </div>
                                    @endif

                                    @if ($cfg['has_body'] ?? false)
                                        <div>
                                            <label for="content-section-body-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['body_label'] ?? 'Narrative' }}</label>
                                            <textarea id="content-section-body-{{ $section['id'] }}" rows="5" wire:model.blur="builderState.sections.{{ $sIndex }}.body" placeholder="Enter narrative text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_login_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Form Fields</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_label" placeholder="EMAIL ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_placeholder" placeholder="you@example.com" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Password Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.password_label" placeholder="PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Password Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.password_placeholder" placeholder="••••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Forgot Password Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.forgot_password_label" placeholder="Forgot Password?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Forgot Password URL</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.forgot_password_url" placeholder="/forgot-password" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_register_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Form Fields</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Name Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.name_label" placeholder="NAME" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Name Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.name_placeholder" placeholder="Enter your name" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_label" placeholder="EMAIL ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_placeholder" placeholder="you@example.com" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Password Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.password_label" placeholder="PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Password Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.password_placeholder" placeholder="••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Confirm Password Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.confirm_password_label" placeholder="CONFIRM PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Confirm Password Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.confirm_password_placeholder" placeholder="••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Terms Agreement Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.terms_label" placeholder="I agree to Terms & Conditions" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Terms & Conditions URL</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.terms_url" placeholder="/terms-and-conditions" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_reset_password_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Form Fields</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_label" placeholder="EMAIL ID" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Email Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_placeholder" placeholder="Enter your Email ID" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Resend OTP Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.resend_otp_label" placeholder="Resend OTP" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_otp_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">OTP Settings</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">OTP Digits Count</label>
                                                    <input type="number" min="4" max="8" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.otp_length" placeholder="4" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Resend OTP Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.resend_otp_label" placeholder="Resend OTP" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_new_password_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Form Fields</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">New Password Field Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.new_password_label" placeholder="NEW PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">New Password Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.new_password_placeholder" placeholder="••••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Confirm Password Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.confirm_password_label" placeholder="CONFIRM PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Confirm Password Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.confirm_password_placeholder" placeholder="••••••••••••" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if (($cfg['has_email_placeholder'] ?? false) || ($cfg['has_button'] ?? false))
                                        <div class="grid grid-cols-2 gap-3">
                                            @if ($cfg['has_email_placeholder'] ?? false)
                                                <div>
                                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Email Input Placeholder</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_placeholder" placeholder="Enter your email..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                </div>
                                            @endif
                                            @if ($cfg['has_button'] ?? false)
                                                <div>
                                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['button_label_title'] ?? 'Button Text' }}</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.button_label" placeholder="Explore Now" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                </div>
                                                @if ($cfg['has_button_url'] ?? true)
                                                    <div>
                                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['button_url_title'] ?? 'Button Link' }}</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.button_url" placeholder="/shop" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_login_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Register Prompt</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Register Prompt Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.register_prompt_text" placeholder="DON'T HAVE AN ACCOUNT?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Register Link Text</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.register_link_text" placeholder="REGISTER" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Register URL</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.register_link_url" placeholder="/register" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_auth_register_fields'] ?? false)
                                        <div class="border-t border-slate-200/80 pt-4 space-y-3">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Login Prompt</span>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Login Prompt Text</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.login_prompt_text" placeholder="ALREADY HAVE AN ACCOUNT?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Login Link Text</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.login_link_text" placeholder="LOGIN" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Login URL</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.login_link_url" placeholder="/login" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_secondary_button'] ?? false)
                                        <div class="grid grid-cols-2 gap-3 pt-2">
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['secondary_button_label_title'] ?? 'Secondary Button' }}</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.secondary_button_label" placeholder="e.g. UPDATE PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['secondary_button_url_title'] ?? 'Secondary Button Link' }}</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.secondary_button_url" placeholder="/account/password" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cfg['has_item_view_button'] ?? false)
                                        <div class="pt-2">
                                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['item_view_button_label_title'] ?? 'Item Action Link' }}</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_order_button_label" placeholder="VIEW ORDER ↗" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    @endif
                                </div>

                                @if ($imagePosition === 'right')
                                    <!-- Right Column: Image Box Panel -->
                                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-5 space-y-3">
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['image_label'] ?? 'Photo' }}</label>
                                        @php
                                            $imageSrc = $this->imageUrl($section['image_path'] ?? null);
                                        @endphp
                                        @if ($imageSrc)
                                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm flex items-center justify-center">
                                                <img src="{{ $imageSrc }}" alt="{{ $section['image_alt_text'] ?? 'Photo' }}" class="max-h-36 max-w-full object-contain">
                                            </div>
                                        @else
                                            <div class="flex h-36 w-full items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white text-xs text-slate-400">
                                                No photo uploaded
                                            </div>
                                        @endif
                                        <div
                                            x-data="{ targetPath: 'builderState.sections.{{ $sIndex }}.image_path' }"
                                            x-on:media-file-selected.window="
                                                if (window.__activeSiteContentMediaTarget === targetPath) {
                                                    const payload = Array.isArray($event.detail) ? $event.detail[0] : $event.detail;
                                                    if (payload?.path) {
                                                        $wire.set(targetPath, payload.path);
                                                    }
                                                }
                                            "
                                            class="pt-1"
                                        >
                                            <input
                                                type="file"
                                                x-ref="fileInput"
                                                wire:model="mediaUpload"
                                                x-on:change="setTimeout(() => $wire.uploadMedia('section', 'image_path', '{{ $section['id'] }}'), 150)"
                                                accept="image/*,.svg"
                                                class="hidden"
                                            >
                                            <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 p-4 text-center space-y-1">
                                                <button
                                                    type="button"
                                                    x-on:click="window.__activeSiteContentMediaTarget = targetPath; Livewire.dispatch('open-media-file-manager')"
                                                    class="text-xs font-semibold text-amber-700 hover:underline"
                                                >
                                                    Choose media
                                                </button>
                                                <div class="text-[11px] text-slate-400">or</div>
                                                <button
                                                    type="button"
                                                    x-on:click="$refs.fileInput.click()"
                                                    class="text-xs font-semibold text-amber-700 hover:underline"
                                                >
                                                    Upload from device
                                                </button>
                                            </div>
                                        </div>
                                        <div class="pt-1">
                                            <label for="content-section-alt-{{ $section['id'] }}" class="block text-xs font-semibold text-slate-700">Alt Text</label>
                                            <input id="content-section-alt-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.image_alt_text" placeholder="Image description for accessibility" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <!-- No-Image Section: Clean Balanced Grid -->
                            <div class="space-y-4">
                                @if (! in_array($pageKey, ['contact', 'about', 'home', 'footer', 'header', 'auth_login', 'auth_register', 'auth_reset_password', 'auth_otp', 'auth_new_password', 'journal_detail', 'product_detail', 'order_return', 'order_cancel', 'customer_account', 'tax_invoice', 'cart_checkout', 'not_found', 'search'], true))
                                    <div>
                                        <label for="content-section-title-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Section Name</label>
                                        <input id="content-section-title-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.title" placeholder="e.g. Our values" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                    </div>
                                @endif

                                @if (($cfg['has_eyebrow'] ?? false) || ($cfg['has_heading'] ?? true))
                                    <div class="grid gap-4 md:grid-cols-2">
                                        @if ($cfg['has_eyebrow'] ?? false)
                                            <div class="{{ ($cfg['has_heading'] ?? true) ? '' : 'md:col-span-2' }}">
                                                <label for="content-section-eyebrow-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['eyebrow_label'] ?? 'Eyebrow' }}</label>
                                                <input id="content-section-eyebrow-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.subline" placeholder="e.g. OUR STORY" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        @endif

                                        @if ($cfg['has_split_heading'] ?? false)
                                        <div class="grid gap-3 sm:grid-cols-3">
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Headline Line 1</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_1" placeholder="SHINE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-[#1F4D1A]">Headline Line 2 (Green)</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_2" placeholder="EVERY" class="mt-1 w-full rounded-lg border border-lime-400 bg-lime-50/40 px-3 py-2 text-sm font-semibold text-[#1F4D1A] focus:border-[#1F4D1A] focus:outline-none focus:ring-1 focus:ring-[#1F4D1A]">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Headline Line 3</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading_line_3" placeholder="DAY." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        </div>
                                    @elseif ($cfg['has_heading'] ?? true)
                                        <div class="{{ ($cfg['has_eyebrow'] ?? false) ? '' : 'md:col-span-2' }}">
                                            <label for="content-section-heading-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['heading_label'] ?? 'Heading' }}</label>
                                            <input id="content-section-heading-{{ $section['id'] }}" type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.heading" placeholder="Enter heading..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    @endif

                                    </div>
                                @endif

                                @if ($cfg['has_tagline'] ?? false)
                                    <div>
                                        <label for="content-section-tagline-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['tagline_label'] ?? 'Subtitle' }}</label>
                                        <textarea id="content-section-tagline-{{ $section['id'] }}" rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.tagline" placeholder="Enter subtitle..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                    </div>
                                @endif

                                @if ($cfg['has_subline'] ?? false)
                                    <div>
                                        <label for="content-section-subline-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['subline_label'] ?? 'Additional Guidance Message' }}</label>
                                        <textarea id="content-section-subline-{{ $section['id'] }}" rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.subline" placeholder="Enter additional guidance message..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                    </div>
                                @endif

                                @if ($cfg['has_body'] ?? false)
                                    <div>
                                        <label for="content-section-body-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['body_label'] ?? 'Narrative' }}</label>
                                        <textarea id="content-section-body-{{ $section['id'] }}" rows="5" wire:model.blur="builderState.sections.{{ $sIndex }}.body" placeholder="Enter narrative text..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                    </div>
                                @endif

                                @if ($cfg['is_cart_checkout'] ?? false)
                                    <div class="border-t border-slate-200/80 pt-4 space-y-4">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Cart & Checkout Section Labels</h4>
                                        <div class="grid gap-3 md:grid-cols-3">
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Cart Page Title</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cart_page_title" placeholder="CART" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Product Column Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.product_col_label" placeholder="Product" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Quantity Column Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.qty_col_label" placeholder="Quantity" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Total Column Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.total_col_label" placeholder="Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Step 1: Delivery Address Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.step_address_label" placeholder="1. Delivery Address" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Add Address Button Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.add_address_label" placeholder="+ ADD ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Step 2: Payment Method Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.step_payment_label" placeholder="2. Payment Method" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Step 3: Review Order Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.step_review_label" placeholder="3. Review Order" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Order Summary Heading</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.summary_heading" placeholder="Order Summary" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Subtotal Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtotal_label" placeholder="Subtotal" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Shipping Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.shipping_label" placeholder="Standard Shipping" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Estimated Total Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.estimated_total_label" placeholder="Estimated Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Place Order Button Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.place_order_label" placeholder="PLACE ORDER" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Back to Shopping Button Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.back_to_shopping_label" placeholder="BACK TO SHOPPING" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($cfg['is_order_return'] ?? false)
                                    <div class="border-t border-slate-200/80 pt-4 space-y-4">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Order Return Form Details</h4>
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <div class="md:col-span-2">
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">1. Order Number Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.order_number_label" placeholder="ORDER NUMBER:" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">2. Return Reason Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.reason_heading" placeholder="WHY DO YOU WANT TO RETURN THIS PRODUCT?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                        </div>

                                        <div
                                            x-data="{
                                                reasons: @js($section['settings']['reasons'] ?? [
                                                    'Accidentally placed order',
                                                    'Discovered a cheaper price elsewhere',
                                                    'No longer want the item',
                                                    'Order was placed by mistake',
                                                    'Shipping is delayed',
                                                    'Other (please specify)',
                                                ]),
                                                dragEnabled: @js((bool) ($section['settings']['reasons_drag_enabled'] ?? true)),
                                                dragIdx: null,
                                                sync() {
                                                    $wire.set('builderState.sections.{{ $sIndex }}.settings.reasons', this.reasons);
                                                },
                                                toggleDrag() {
                                                    this.dragEnabled = !this.dragEnabled;
                                                    $wire.set('builderState.sections.{{ $sIndex }}.settings.reasons_drag_enabled', this.dragEnabled);
                                                },
                                                dropAt(targetIdx) {
                                                    if (!this.dragEnabled || this.dragIdx === null || this.dragIdx === targetIdx) return;
                                                    const moved = this.reasons.splice(this.dragIdx, 1)[0];
                                                    this.reasons.splice(targetIdx, 0, moved);
                                                    this.dragIdx = null;
                                                    this.sync();
                                                }
                                            }"
                                            class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-2.5"
                                        >
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Return Reasons</h5>
                                                    <p class="text-[11px] text-slate-500">Reorder reasons when dragging is enabled.</p>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        x-on:click="toggleDrag()"
                                                        :class="dragEnabled ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-200 text-slate-600 border-slate-300'"
                                                        class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold"
                                                    >
                                                        <span x-text="dragEnabled ? 'Dragging: Enabled' : 'Dragging: Disabled'"></span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        x-on:click="reasons.push(''); sync()"
                                                        class="rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-800"
                                                    >
                                                        + Add Reason
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="grid gap-2 md:grid-cols-2">
                                                <template x-for="(reason, rIdx) in reasons" :key="rIdx">
                                                    <div
                                                        :draggable="dragEnabled"
                                                        x-on:dragstart="if (dragEnabled) dragIdx = rIdx"
                                                        x-on:dragover.prevent
                                                        x-on:drop.prevent="dropAt(rIdx)"
                                                        :class="dragEnabled ? 'cursor-move' : ''"
                                                        class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5"
                                                    >
                                                        <span x-show="dragEnabled" class="text-slate-400 select-none text-xs">⋮⋮</span>
                                                        <input
                                                            type="text"
                                                            x-model="reasons[rIdx]"
                                                            x-on:blur="sync()"
                                                            placeholder="Enter return reason..."
                                                            class="flex-1 border-0 bg-transparent p-0 text-xs text-slate-800 focus:ring-0"
                                                        >
                                                        <button
                                                            type="button"
                                                            x-on:click="reasons.splice(rIdx, 1); sync()"
                                                            class="text-xs font-bold text-rose-500 hover:text-rose-700 px-1"
                                                            title="Remove"
                                                        >
                                                            ✕
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="grid gap-4 md:grid-cols-2">
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">3. Additional Comments Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.comments_label" placeholder="ADDITIONAL COMMENTS (OPTIONAL)" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Additional Comments Field Placeholder</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.comments_placeholder" placeholder="Explain the issue with the item..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                            @if ($pageKey === 'order_return')
                                                <div>
                                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">4. Upload Products Label</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.upload_heading" placeholder="UPLOAD PRODUCT PHOTOS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Upload Products Sub Heading</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.upload_helper" placeholder="Please upload clear photos showing the current condition or any defects" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                                </div>
                                            @endif
                                            <div class="md:col-span-2">
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">5. Return Method Label</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.refund_heading" placeholder="REFUND METHOD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($cfg['has_contact_form_config'] ?? false)
                                    <div x-data="{ dragFieldIdx: null }" class="border-t border-slate-100 pt-4 space-y-3">
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">Form Fields Configuration</h4>
                                            <p class="text-xs text-slate-500">Drag and drop fields to reorder them. Edit each field's label, placeholder or options, and required status.</p>
                                        </div>

                                        <div class="grid gap-3 md:grid-cols-2">
                                            @foreach (($section['settings']['fields'] ?? []) as $fIndex => $field)
                                                @php
                                                    $isSelectField = ($field['type'] ?? '') === 'select';
                                                    $isTextareaField = ($field['type'] ?? '') === 'textarea';
                                                @endphp
                                                <div
                                                    wire:key="contact-field-{{ $section['id'] }}-{{ $field['key'] ?? $fIndex }}"
                                                    draggable="true"
                                                    @dragstart="dragFieldIdx = {{ $fIndex }}"
                                                    @dragover.prevent="$el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                    @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                    @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (dragFieldIdx !== null && dragFieldIdx !== {{ $fIndex }}) { $wire.reorderContactFormFields({{ $sIndex }}, dragFieldIdx, {{ $fIndex }}); } dragFieldIdx = null"
                                                    @dragend="dragFieldIdx = null"
                                                    @class([
                                                        'rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3 cursor-grab active:cursor-grabbing transition',
                                                        'md:col-span-2' => $isTextareaField,
                                                    ])
                                                >
                                                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                                        <div class="flex items-center gap-2">
                                                            <span class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                            <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Field {{ $fIndex + 1 }}</span>
                                                            @if ($isSelectField)
                                                                <span class="rounded bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-700">Dropdown</span>
                                                            @endif
                                                        </div>
                                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                                            <input type="checkbox" wire:model="builderState.sections.{{ $sIndex }}.settings.fields.{{ $fIndex }}.required" class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]">
                                                            <span>Required</span>
                                                        </label>
                                                    </div>

                                                    <div class="space-y-2.5">
                                                        <div>
                                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Field Label</label>
                                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.fields.{{ $fIndex }}.label" placeholder="Enter field label..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                                                {{ $isSelectField ? 'Dropdown Options (Comma-Separated)' : 'Placeholder Text' }}
                                                            </label>
                                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.fields.{{ $fIndex }}.placeholder" placeholder="{{ $isSelectField ? 'Order inquiry, Styling advice, Returns, Other' : 'Enter placeholder text...' }}" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (($cfg['has_email_placeholder'] ?? false) || ($cfg['has_search_bar_placeholder'] ?? false) || ($cfg['has_button'] ?? false))
                                    <div class="grid grid-cols-2 gap-3">
                                        @if ($cfg['has_email_placeholder'] ?? false)
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Email Input Placeholder</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_placeholder" placeholder="Your email address" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        @endif
                                        @if ($cfg['has_search_bar_placeholder'] ?? false)
                                            <div class="col-span-2">
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Search Input Placeholder</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.search_placeholder" placeholder="Search for accessories..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                        @endif
                                        @if ($cfg['has_button'] ?? false)
                                            <div>
                                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['button_label_title'] ?? 'Button Text' }}</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.button_label" placeholder="Explore Now" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            @if ($cfg['has_button_url'] ?? true)
                                                <div>
                                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['button_url_title'] ?? 'Button Link' }}</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.button_url" placeholder="/shop" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                @endif

                                @if ($cfg['has_secondary_button'] ?? false)
                                    <div class="grid grid-cols-2 gap-3 pt-2">
                                        <div>
                                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['secondary_button_label_title'] ?? 'Secondary Button' }}</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.secondary_button_label" placeholder="e.g. UPDATE PASSWORD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['secondary_button_url_title'] ?? 'Secondary Button Link' }}</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.secondary_button_url" placeholder="/account/password" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                    </div>
                                @endif

                                @if ($cfg['has_item_view_button'] ?? false)
                                    <div class="pt-2">
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $cfg['item_view_button_label_title'] ?? 'Item Action Link' }}</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_order_button_label" placeholder="VIEW ORDER ↗" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($cfg['is_search_featured_dynamic'] ?? false)
                            <div class="mt-6 border-t border-slate-100 pt-5">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 flex items-center justify-between gap-3">
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">Featured Products (Dynamic from Catalog → Products)</h4>
                                        <p class="text-xs text-slate-500">Products marked as Featured in Catalog → Products are automatically displayed in this carousel.</p>
                                    </div>
                                    <a href="/admin/products" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Manage Products ↗</a>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_cart_header'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Page Heading</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading" placeholder="CART" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Subtitle</label>
                                    <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtitle" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_cart_bag'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Bag Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.bag_heading" placeholder="Your Shopping Bag" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Product Column Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.product_col_label" placeholder="Product" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Quantity Column Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.quantity_col_label" placeholder="Quantity" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Total Column Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.total_col_label" placeholder="Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Cart Items:</span> Product thumbnails, titles, quantities, and line totals are loaded dynamically from the customer's cart.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_cart_checkout_steps'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Checkout Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.checkout_heading" placeholder="Secure Checkout" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Add Address Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.add_address_label" placeholder="ADD ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Checkout Subtitle</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.checkout_subtitle" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Step 1 Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.address_step_label" placeholder="1. Delivery Address" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Step 2 Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.payment_step_label" placeholder="2. Secure Payment" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Step 3 Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.review_step_label" placeholder="3. Review Order" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_cart_summary'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Summary Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.summary_heading" placeholder="Order Summary" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Subtotal Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtotal_label" placeholder="Subtotal" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Shipping Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.shipping_label" placeholder="Standard Shipping" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Tax Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.tax_label" placeholder="Tax" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Estimated Total Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.total_label" placeholder="Estimated Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Checkout Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.checkout_button_label" placeholder="PROCEED TO CHECKOUT" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Continue Shopping Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.continue_button_label" placeholder="BACK TO SHOPPING" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_invoice_header'] ?? false)
                            @php
                                $gstinFromSettings = \App\Models\Setting::query()
                                    ->whereIn('key', ['gstin', 'gstin_number', 'tax_id'])
                                    ->value('value') ?? '';
                            @endphp
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Invoice Title</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.invoice_title" placeholder="Tax invoice" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">GSTIN Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.gstin_label" placeholder="GSTIN Number" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">GSTIN Number (From Settings)</label>
                                            <a href="{{ url('/admin/settings') }}" class="text-[11px] font-semibold text-primary-600 hover:underline">Edit →</a>
                                        </div>
                                        <input type="text" value="{{ $gstinFromSettings }}" disabled placeholder="Set in Store Settings" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-600 cursor-not-allowed">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Order ID Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.order_id_label" placeholder="Order ID" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Order Status Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.order_status_label" placeholder="Order Status" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Transaction ID Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.transaction_id_label" placeholder="Transaction ID" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Header & Customer Details:</span> Store Logo (from Store Settings), Order ID, Order Status, Transaction ID, Customer Name, Shipping/Delivery Address, Phone, Email, Line Items, and Totals are loaded dynamically from each Order.</div>
                                </div>
                                @php
                                    $invSettings = \App\Models\Setting::query()
                                        ->whereIn('key', ['site_logo_path', 'logo_path', 'company_name', 'company_address', 'contact_phone', 'support_email'])
                                        ->pluck('value', 'key');
                                    $invLogoPath = $invSettings['site_logo_path'] ?? $invSettings['logo_path'] ?? null;
                                    $invLogoUrl = filled($invLogoPath) ? \Illuminate\Support\Facades\Storage::disk('public')->url($invLogoPath) : null;
                                @endphp
                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Store Logo & Supplier's Details (From Settings — Non-Editable)</span>
                                        <a href="{{ \App\Filament\Pages\StoreSettings::getUrl() }}" class="text-xs font-semibold text-primary-600 hover:underline">Edit in Settings →</a>
                                    </div>
                                    <div class="flex items-center gap-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                        @if ($invLogoUrl)
                                            <img src="{{ $invLogoUrl }}" alt="Store Logo" class="h-10 max-w-[140px] object-contain">
                                        @else
                                            <span class="text-xs text-slate-400">No logo uploaded in Store Settings</span>
                                        @endif
                                        <span class="text-[11px] text-slate-500">Store Logo (pulled from Store Settings)</span>
                                    </div>
                                    <div class="grid gap-3 md:grid-cols-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Company Name (From Settings)</label>
                                            <input type="text" value="{{ $invSettings['company_name'] ?? '' }}" disabled readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Phone Number (From Settings)</label>
                                            <input type="text" value="{{ $invSettings['contact_phone'] ?? '' }}" disabled readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Support Email (From Settings)</label>
                                            <input type="text" value="{{ $invSettings['support_email'] ?? '' }}" disabled readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Company Address (From Settings)</label>
                                            <input type="text" value="{{ $invSettings['company_address'] ?? '' }}" disabled readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Invoice Background Image</h5>
                                    @php
                                        $invBgPath = $section['image_path'] ?? null;
                                        $invBgUrl = filled($invBgPath) ? \Illuminate\Support\Facades\Storage::disk('public')->url($invBgPath) : null;
                                    @endphp
                                    @if ($invBgUrl)
                                        <div class="relative flex h-36 w-full items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-2">
                                            <img src="{{ $invBgUrl }}" alt="{{ $section['image_alt_text'] ?? 'Invoice Background' }}" class="max-h-32 max-w-full object-contain rounded-lg">
                                            <button
                                                type="button"
                                                wire:click="$set('builderState.sections.{{ $sIndex }}.image_path', null)"
                                                title="Remove"
                                                class="absolute top-2 right-2 rounded-full bg-white/90 px-1.5 py-0.5 text-xs font-bold text-rose-600 shadow hover:bg-white"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                    @endif
                                    <div
                                        x-data="{ targetPath: 'builderState.sections.{{ $sIndex }}.image_path' }"
                                        x-on:media-file-selected.window="
                                            if (window.__activeSiteContentMediaTarget === targetPath) {
                                                const payload = Array.isArray($event.detail) ? $event.detail[0] : $event.detail;
                                                if (payload?.path) {
                                                    $wire.set(targetPath, payload.path);
                                                }
                                            }
                                        "
                                    >
                                        <input
                                            type="file"
                                            x-ref="invBgFileInput"
                                            wire:model="mediaUpload"
                                            x-on:change="setTimeout(() => $wire.uploadMedia('section', 'image_path', '{{ $section['id'] }}'), 150)"
                                            accept="image/*,.svg"
                                            class="hidden"
                                        >
                                        <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 p-4 text-center space-y-1">
                                            <button
                                                type="button"
                                                x-on:click="window.__activeSiteContentMediaTarget = targetPath; Livewire.dispatch('open-media-file-manager')"
                                                class="text-xs font-semibold text-amber-700 hover:underline"
                                            >
                                                Choose media
                                            </button>
                                            <div class="text-[11px] text-slate-400">or</div>
                                            <button
                                                type="button"
                                                x-on:click="$refs.invBgFileInput.click()"
                                                class="text-xs font-semibold text-amber-700 hover:underline"
                                            >
                                                Upload from device
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Background Image Alt Text</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.image_alt_text" placeholder="Invoice background image description" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Order, Customer & Supplier Section Labels</h5>
                                    <div class="grid gap-3 md:grid-cols-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Invoice Date Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.invoice_date_label" placeholder="INVOICE DATE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Invoice Number Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.invoice_number_label" placeholder="INVOICE NUMBER" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Estimated Delivery Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.estimated_delivery_label" placeholder="ESTIMATED DELIVERY DATE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Shipping Address Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.shipping_address_label" placeholder="SHIPPING ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Payment Method / Status Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.payment_method_label" placeholder="PAYMENT METHOD / STATUS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Delivery Address Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.delivery_address_label" placeholder="DELIVERY ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Customer Details Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.customer_heading" placeholder="Customer Details" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Supplier Details Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.supplier_heading" placeholder="Supplier's Details" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Line Items & Totals Labels</h5>
                                    <div class="grid gap-3 md:grid-cols-4">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Product Column</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.product_col_label" placeholder="Product" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Quantity Column</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.qty_col_label" placeholder="Quantity" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Price Column</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.price_col_label" placeholder="Price" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Total Amount Column</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.total_col_label" placeholder="Total Amount" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Subtotal Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtotal_label" placeholder="Subtotal" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">GST / Tax Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.gst_label" placeholder="GST/Tax" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Shipping Fee Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.shipping_fee_label" placeholder="Shipping Fee" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Final Total Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.final_total_label" placeholder="Final Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Declaration & Footer Labels</h5>
                                    <div class="grid gap-3 md:grid-cols-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Declaration Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.declaration_heading" placeholder="Declaration" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Contact Prompt</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.contact_prompt" placeholder="For Any Questions Or Issues Related To This Invoice, Feel Free To Contact Us:" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Purchase Made On Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.purchase_made_on_label" placeholder="Purchase Made On" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Thank You Note</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.thank_you_note" placeholder="Thank You For Your Purchase! We Appreciate Your Business." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_invoice_parties'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Supplier Section Heading</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.supplier_heading" placeholder="Supplier's Details" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Order & Customer Info:</span> Invoice Date, Invoice Number, Delivery Date, Payment Method/Status, Shipping/Delivery Address, and Customer Details load dynamically from each Order.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_invoice_summary'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Subtotal Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtotal_label" placeholder="Subtotal" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Tax Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.tax_label" placeholder="GST/Tax" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Shipping Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.shipping_label" placeholder="Shipping Fee" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Final Total Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.final_total_label" placeholder="Final Total" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Amount Paid Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.amount_paid_label" placeholder="Amount Paid" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Amount Due Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.amount_due_label" placeholder="Amount Due" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Line Items:</span> Product rows, quantities, prices, taxes, and totals are calculated dynamically from the Order.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_invoice_footer'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Declaration Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.declaration_heading" placeholder="Declaration" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Contact Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.contact_heading" placeholder="For Any Questions..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Declaration Text</label>
                                    <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.declaration_text" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Thank You Text</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.thank_you_text" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">System-Generated Footer Note</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.system_note" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                @php
                                    $storeSettings = \App\Models\Setting::query()
                                        ->whereIn('key', ['company_name', 'company_address', 'contact_phone', 'contact_email'])
                                        ->pluck('value', 'key');
                                @endphp
                                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-xs font-semibold text-slate-900">Admin / Store Contact Details (From Store Settings — Read Only)</span>
                                        <a href="{{ url('/admin/settings') }}" class="shrink-0 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition">
                                            Edit in Settings →
                                        </a>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Company Name</label>
                                            <input type="text" value="{{ $storeSettings->get('company_name') ?? '' }}" disabled class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Phone</label>
                                            <input type="text" value="{{ $storeSettings->get('contact_phone') ?? '' }}" disabled class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Email</label>
                                            <input type="text" value="{{ $storeSettings->get('contact_email') ?? '' }}" disabled class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Address</label>
                                            <input type="text" value="{{ $storeSettings->get('company_address') ?? '' }}" disabled class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600 cursor-not-allowed">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_account_header'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Main Heading</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading" placeholder="YOUR EVERYDAY." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Welcome Message</label>
                                    <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.welcome_text" placeholder="Welcome back..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none"></textarea>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_account_profile'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Profile Card Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.profile_heading" placeholder="Your profile" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Edit Profile Link Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.edit_profile_label" placeholder="Edit profile" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Edit Profile Link URL</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.edit_profile_link" placeholder="/account/profile" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Orders Stat Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.orders_stat_label" placeholder="Orders placed" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Wishlist Stat Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.wishlist_stat_label" placeholder="Wishlist favourites" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Addresses Stat Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.addresses_stat_label" placeholder="Saved addresses" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Profile & Stats:</span> Customer name, member since date, email, phone, and stat counts are loaded dynamically.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_account_orders'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Section Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.orders_heading" placeholder="Your recent orders" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">View All Link Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_all_label" placeholder="View all orders" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">View Order Link Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_order_label" placeholder="View order" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">View All Link URL</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_all_link" placeholder="/account/orders" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">View Order Link URL</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.view_order_link" placeholder="/account/orders/{id}" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Recent Orders:</span> The customer's latest 3 orders are loaded dynamically.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_account_security'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Address Book Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.address_heading" placeholder="Address book" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Address Subheading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.address_subheading" placeholder="DEFAULT DELIVERY ADDRESS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Manage Addresses Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.manage_addresses_label" placeholder="Manage addresses" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Manage Addresses Link URL</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.manage_addresses_link" placeholder="/account/addresses" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Security Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.security_heading" placeholder="Password & security" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Security Subheading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.security_subheading" placeholder="A LITTLE PEACE OF MIND" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Change Password Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.change_password_label" placeholder="Change password" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Change Password Link URL</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.change_password_link" placeholder="/account/password" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_account_newsletter'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Eyebrow</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.eyebrow" placeholder="THE ACCESSORIES EDIT" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.button_label" placeholder="SUBSCRIBE" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Button Link (API Endpoint)</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.button_link" placeholder="/api/newsletter/subscribe" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Heading</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading" placeholder="A little help with your finishing touches?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Subtitle</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.subtitle" placeholder="New arrivals, styling notes..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_order_return_header'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Page Title</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.page_title" placeholder="Order Details" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Back Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.back_label" placeholder="BACK" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Order Number Prefix</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.order_number_prefix" placeholder="ORDER NUMBER:" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Order Summary:</span> Order number, product thumbnail, title, quantity, and item price are loaded dynamically from the Order.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_order_return_reasons'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Reason Section Heading</label>
                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.reason_heading" placeholder="WHY DO YOU WANT TO RETURN THIS PRODUCT?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                </div>

                                @php
                                    $returnReasons = $section['settings']['reasons'] ?? [];
                                    if (! is_array($returnReasons)) {
                                        $returnReasons = [];
                                    }
                                @endphp
                                <div x-data="{ dragReasonIdx: null, reasonReorderMode: false }" class="space-y-2 pt-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ $pageKey === 'order_cancel' ? 'Cancel Reasons' : 'Return Reasons' }}</label>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click="reasonReorderMode = !reasonReorderMode"
                                                :class="reasonReorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                                class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold transition"
                                            >
                                                <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-3.5" />
                                                <span x-text="reasonReorderMode ? 'Done' : 'Reorder'"></span>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="addReturnReason({{ $sIndex }})"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                + Add Reason
                                            </button>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        @forelse ($returnReasons as $rIdx => $reasonText)
                                            <div
                                                wire:key="return-reason-{{ $section['id'] }}-{{ $rIdx }}"
                                                :draggable="reasonReorderMode ? 'true' : 'false'"
                                                @dragstart="if (!reasonReorderMode) { $event.preventDefault(); return; } dragReasonIdx = {{ $rIdx }}"
                                                @dragover.prevent="if (reasonReorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-emerald-50/40')"
                                                @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-emerald-50/40')"
                                                @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-emerald-50/40'); if (reasonReorderMode && dragReasonIdx !== null && dragReasonIdx !== {{ $rIdx }}) { $wire.reorderReturnReasons({{ $sIndex }}, dragReasonIdx, {{ $rIdx }}); } dragReasonIdx = null"
                                                @dragend="dragReasonIdx = null"
                                                :class="reasonReorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 transition"
                                            >
                                                <span x-show="reasonReorderMode" x-cloak class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                <input
                                                    type="text"
                                                    wire:model.blur="builderState.sections.{{ $sIndex }}.settings.reasons.{{ $rIdx }}"
                                                    placeholder="Enter reason..."
                                                    class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-[#1F4D1A] focus:outline-none"
                                                />
                                                <button
                                                    type="button"
                                                    wire:click="removeReturnReason({{ $sIndex }}, {{ $rIdx }})"
                                                    class="text-xs font-semibold text-rose-600 hover:underline px-1.5"
                                                >
                                                    Remove
                                                </button>
                                            </div>
                                        @empty
                                            <div class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                                                No reasons added yet. Click "+ Add Reason" above.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2 pt-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Comments Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.comments_label" placeholder="ADDITIONAL COMMENTS (OPTIONAL)" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Comments Placeholder</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.comments_placeholder" placeholder="Explain the issue with the item..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_order_return_photos'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Photos Section Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.photos_heading" placeholder="UPLOAD PRODUCT PHOTOS" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Photos Subtitle</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.photos_subtitle" placeholder="Please upload clear photos..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Upload Prompt</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.upload_prompt" placeholder="Click to upload images" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Upload Hint</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.upload_hint" placeholder="Supports JPEG, PNG up to 10MB" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_order_return_refund'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Refund Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.refund_heading" placeholder="REFUND METHOD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Submit Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.submit_label" placeholder="RETURN PRODUCT" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Refund Method Title</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.refund_method_title" placeholder="Refund to Original Payment Method" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Refund Method Subtitle</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.refund_method_subtitle" placeholder="Amount will be credited back..." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div><span class="font-semibold">Dynamic Refund Totals:</span> Item subtotal, return shipping fee, and estimated refund total are calculated dynamically from the Order.</div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_product_detail_overview'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Page Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading" placeholder="SHOP ALL NOW!" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Sub Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.sub_heading" placeholder="A question about a piece, an order or your next everyday favourite?" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">In Stock Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.in_stock_label" placeholder="In Stock" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Tax Note</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.tax_note" placeholder="Tax not included" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div>
                                        <span class="font-semibold">Dynamic Product Data:</span>
                                        Product title, images, gallery thumbnails, short description, price, and stock status are loaded dynamically from each Product record.
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_product_detail_tabs'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Description Tab Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.description_tab_label" placeholder="Product Description" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Specification Tab Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.specification_tab_label" placeholder="Product Specification" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Reviews Tab Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.reviews_tab_label" placeholder="Customer Reviews" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div>
                                        <span class="font-semibold">Dynamic Product Details:</span>
                                        Product description, specifications, and customer reviews are populated dynamically from each Product.
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_product_detail_featured'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Section Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.heading" placeholder="Essential Series" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Sub Heading</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.sub_heading" placeholder="Durable, responsibly made designs created to stay in your collection for years to come." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Card Add Button Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.add_button_label" placeholder="ADD" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div>
                                        <span class="font-semibold">Auto-Populated Featured Products:</span>
                                        Featured / related products are listed dynamically below the product details.
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_journal_detail_dynamic'] ?? false)
                            <div class="mt-6 border-t border-slate-100 pt-5 space-y-5">
                                <!-- Dynamic Data Info Box -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">Article Content &amp; Metadata (Dynamic from Content → Journal)</h4>
                                            <p class="text-xs text-slate-500">Category, Title, Short Description, Author Name, Reading Time, Published Date, Cover Image, and Article Body are pulled dynamically for each blog.</p>
                                        </div>
                                        <a href="/admin/journal" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Manage Journals ↗</a>
                                    </div>
                                    <div class="grid gap-2 sm:grid-cols-4 text-[11px] text-slate-600">
                                        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-medium">Category &amp; Title</div>
                                        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-medium">Author &amp; Reading Time</div>
                                        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-medium">Published Date &amp; Cover Image</div>
                                        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-medium">Rich Article Body</div>
                                    </div>
                                </div>

                                <!-- Share Label & Social Links (Read-Only from Settings) -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">Social Media Links (From Settings)</h4>
                                            <p class="text-xs text-slate-500">Social links displayed below the article are managed in System → Settings.</p>
                                        </div>
                                        <a href="/admin/settings" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit in Settings ↗</a>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Share Section Label</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.share_label" placeholder="SHARE THIS STORY" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($socialSettings ?? [] as $sLabel => $sVal)
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $sLabel }} (From Settings)</label>
                                                <input type="text" value="{{ $sVal }}" disabled readonly class="mt-0.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_journal_detail_related'] ?? false)
                            @php
                                $jdSettings = $section['settings'] ?? [];
                                $selectedBlogIds = array_map('intval', $jdSettings['blog_ids'] ?? []);
                                $blogMap = $journalBlogs->keyBy('id');
                                $orderedBlogIds = $jdSettings['blog_order'] ?? $blogMap->keys()->all();
                            @endphp
                            @php
                                $maxBlogsToShow = max(1, (int) ($jdSettings['max_blogs'] ?? 3));
                                $visibleBlogIds = array_slice($orderedBlogIds, 0, $maxBlogsToShow);
                            @endphp
                            <div x-data="{ dragJdBlogIdx: null, jdReorderMode: false }" class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Blogs to Show</label>
                                        <input type="number" min="1" max="12" wire:model.live="builderState.sections.{{ $sIndex }}.settings.max_blogs" placeholder="3" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Card Link Text</label>
                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.card_button_label" placeholder="Read story" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#1F4D1A] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <x-filament::icon icon="heroicon-o-information-circle" class="size-4 shrink-0 text-emerald-600 mt-0.5" />
                                    <div>
                                        <span class="font-semibold">Auto-Populated Latest Blogs:</span>
                                        The storefront Journal Detail page automatically displays the latest {{ $maxBlogsToShow ?? 3 }} published blogs in this section, excluding the article currently being viewed.
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_journal_highlight'] ?? false)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/50 p-5 space-y-4">
                                <div>
                                    <label for="journal-highlight-select-{{ $section['id'] }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Highlight Journal</label>
                                    <select
                                        id="journal-highlight-select-{{ $section['id'] }}"
                                        wire:change="selectHighlightBlog($event.target.value, '{{ $section['id'] }}')"
                                        class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                    >
                                        <option value="">-- Select a published journal --</option>
                                        @foreach ($journalBlogs as $jBlog)
                                            <option value="{{ $jBlog->id }}" @selected((int) $journalHighlightBlogId === (int) $jBlog->id)>
                                                {{ $jBlog->title }} ({{ $jBlog->category?->name ?? 'Uncategorized' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500">Select the featured journal post from Content → Journal. Its details are populated automatically.</p>
                                </div>

                                @if ($journalHighlightBlog)
                                    @php $hlImg = $this->imageUrl($journalHighlightBlog->cover_image_path); @endphp
                                    <div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-12 items-center">
                                        <div class="sm:col-span-4">
                                            @if ($hlImg)
                                                <img src="{{ $hlImg }}" alt="{{ $journalHighlightBlog->cover_image_alt_text ?: $journalHighlightBlog->title }}" class="h-36 w-full rounded-lg object-cover">
                                            @else
                                                <div class="flex h-36 w-full items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">No cover image</div>
                                            @endif
                                        </div>
                                        <div class="sm:col-span-8 space-y-2">
                                            <span class="inline-block rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                                                THE LATEST / {{ strtoupper($journalHighlightBlog->category?->name ?: 'STYLE NOTES') }}
                                            </span>
                                            <h4 class="text-base font-bold text-slate-900">{{ $journalHighlightBlog->title }}</h4>
                                            @if ($journalHighlightBlog->excerpt)
                                                <p class="text-xs leading-relaxed text-slate-600">{{ $journalHighlightBlog->excerpt }}</p>
                                            @endif
                                            <p class="text-[11px] text-slate-400">Link: /blog/{{ $journalHighlightBlog->slug }}</p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($cfg['is_journal_latest_readonly'] ?? false)
                            <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">Latest 3 Journals (Read Only)</h4>
                                        <p class="text-xs text-slate-500">Automatically shows the latest 3 published blogs from Content → Journal, excluding the selected highlight blog.</p>
                                    </div>
                                </div>

                                @if ($journalLatestReadonly->isNotEmpty())
                                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($journalLatestReadonly as $rBlog)
                                            @php $rImg = $this->imageUrl($rBlog->cover_image_path); @endphp
                                            <article class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-2.5">
                                                @if ($rImg)
                                                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                                        <img src="{{ $rImg }}" alt="{{ $rBlog->cover_image_alt_text ?: $rBlog->title }}" class="h-32 w-full object-cover">
                                                    </div>
                                                @endif
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                                                    {{ strtoupper($rBlog->category?->name ?: 'STYLE NOTES') }}@if ($rBlog->reading_time_minutes) • {{ $rBlog->reading_time_minutes }} MIN READ @endif
                                                </div>
                                                <h5 class="text-sm font-bold text-slate-900">{{ $rBlog->title }}</h5>
                                                @if ($rBlog->excerpt)
                                                    <p class="text-xs leading-relaxed text-slate-600 line-clamp-3">{{ $rBlog->excerpt }}</p>
                                                @endif
                                                <p class="text-[11px] text-slate-400">/blog/{{ $rBlog->slug }}</p>
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500">
                                        No other published journals available. Add or publish more posts in Content → Journal.
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($cfg['is_home_category_quad'] ?? false)
                            <div x-data="{ dragCardIdx: null }" class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Featured Categories (Drag &amp; Drop Order)</h4>
                                    <p class="text-xs text-slate-500">Choose 4 categories and drag cards to reorder them. Subtitle and image are pulled automatically from the category.</p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    @for ($slotIdx = 0; $slotIdx < 4; $slotIdx++)
                                        @php
                                            $slotCard = $section['settings']['cards'][$slotIdx] ?? [];
                                            $selectedCatId = $slotCard['category_id'] ?? null;
                                            if (! $selectedCatId && ! empty($slotCard['url']) && str_contains((string) $slotCard['url'], 'category=')) {
                                                $catSlug = trim(\Illuminate\Support\Str::before(\Illuminate\Support\Str::after((string) $slotCard['url'], 'category='), '&'));
                                                $selectedCatId = $allCategories->firstWhere('slug', $catSlug)?->id;
                                            }
                                            $selectedCat = $selectedCatId ? $allCategories->firstWhere('id', (int) $selectedCatId) : null;
                                            $slotImg = $this->imageUrl($selectedCat?->image_path ?: ($slotCard['image_path'] ?? null));
                                        @endphp
                                        <article
                                            wire:key="home-cat-{{ $section['id'] }}-{{ $slotIdx }}-{{ $selectedCatId ?? 'empty' }}"
                                            draggable="true"
                                            @dragstart="dragCardIdx = {{ $slotIdx }}"
                                            @dragover.prevent="$el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (dragCardIdx !== null && dragCardIdx !== {{ $slotIdx }}) { $wire.reorderHomeCards({{ $sIndex }}, dragCardIdx, {{ $slotIdx }}); } dragCardIdx = null"
                                            @dragend="dragCardIdx = null"
                                            class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3 cursor-grab active:cursor-grabbing transition"
                                        >
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-600">Category</span>
                                                </div>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Select Category</label>
                                                <select
                                                    wire:change="selectHomeFeaturedCategory({{ $slotIdx }}, $event.target.value, '{{ $section['id'] }}')"
                                                    class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                                >
                                                    <option value="">-- Select a category --</option>
                                                    @foreach ($allCategories as $cat)
                                                        <option value="{{ $cat->id }}" @selected((int) $selectedCatId === (int) $cat->id)>
                                                            {{ $cat->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            @if (! empty($slotCard['title']))
                                                <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2">
                                                    @if ($slotImg)
                                                        <div class="flex h-36 items-center justify-center overflow-hidden rounded-lg border border-slate-100 bg-slate-50 p-2">
                                                            <img src="{{ $slotImg }}" alt="{{ $slotCard['image_alt_text'] ?? $slotCard['title'] }}" class="max-h-full max-w-full object-contain">
                                                        </div>
                                                    @endif
                                                    <h5 class="text-sm font-bold text-slate-900">{{ $slotCard['title'] }}</h5>
                                                    <div>
                                                        <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Card Subtitle</label>
                                                        <input
                                                            type="text"
                                                            wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $slotIdx }}.subtitle"
                                                            placeholder="e.g. A little structure for your everyday."
                                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#1F4D1A] focus:outline-none"
                                                        >
                                                    </div>
                                                    <p class="text-[11px] text-slate-400">Link: {{ $slotCard['url'] ?? '' }}</p>
                                                </div>
                                            @endif
                                        </article>
                                    @endfor
                                </div>
                            </div>
                        @endif

                        @if ($categoryProductModalOpen)
                            <div
                                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
                                wire:click.self="closeCategoryProductModal"
                            >
                                <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
                                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                                        <div>
                                            <h3 class="text-base font-bold text-slate-900">Choose Product — {{ $categoryProductModalCategoryName }}</h3>
                                            <p class="text-xs text-slate-500">Select a product within this category to feature on the category card.</p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="closeCategoryProductModal"
                                            class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-600 hover:bg-slate-200"
                                        >
                                            ✕
                                        </button>
                                    </div>

                                    <div class="max-h-[65vh] overflow-y-auto p-6">
                                        @if (! empty($categoryModalProducts))
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                @foreach ($categoryModalProducts as $mProd)
                                                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3 hover:border-[#1F4D1A] transition">
                                                        @if (! empty($mProd['image_url']))
                                                            <img src="{{ $mProd['image_url'] }}" alt="{{ $mProd['name'] }}" class="h-14 w-14 shrink-0 rounded-lg border border-slate-200 object-cover bg-white">
                                                        @else
                                                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white text-[10px] text-slate-400">No img</div>
                                                        @endif
                                                        <div class="min-w-0 flex-1">
                                                            <p class="truncate text-xs font-bold text-slate-900">{{ $mProd['name'] }}</p>
                                                            @if (! empty($mProd['price']))
                                                                <p class="text-[11px] font-semibold text-[#1F4D1A]">{{ $mProd['price'] }}</p>
                                                            @endif
                                                        </div>
                                                        <button
                                                            type="button"
                                                            wire:click="selectCategoryProduct({{ (int) $categoryProductModalSlot }}, {{ (int) $mProd['id'] }}, '{{ $categoryProductModalSectionId }}')"
                                                            class="shrink-0 rounded-lg bg-black px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1F4D1A] transition"
                                                        >
                                                            Select
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                                                No active products found in this category.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($cfg['is_home_featured_products'] ?? false)
                            @php
                                $selectedProductCards = $section['settings']['cards'] ?? [];
                                $selectedProductIds = collect($selectedProductCards)->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->all();
                            @endphp
                            <div x-data="{ dragProdIdx: null }" class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Featured Products (Drag &amp; Drop Order)</h4>
                                    <p class="text-xs text-slate-500">Only products marked as Featured in Catalog → Products appear below. Choose products to add, then drag cards to reorder.</p>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Select Product to Add</label>
                                    <select
                                        x-on:change="if ($event.target.value) { $wire.addHomeFeaturedProduct($event.target.value, '{{ $section['id'] }}'); $event.target.value = ''; }"
                                        class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium focus:border-[#1F4D1A] focus:outline-none"
                                    >
                                        <option value="">-- Choose a product --</option>
                                        @foreach ($allProducts as $prod)
                                            @if (! in_array((int) $prod->id, $selectedProductIds, true))
                                                <option value="{{ $prod->id }}">
                                                    {{ $prod->name }} ({{ $prod->category?->name ?? 'Uncategorized' }}) — ₹{{ number_format(((int) $prod->price_paise) / 100, 0) }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                @if (! empty($selectedProductCards))
                                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($selectedProductCards as $pIdx => $pCard)
                                            @php $pImg = $this->imageUrl($pCard['image_path'] ?? null); @endphp
                                            <article
                                                wire:key="home-prod-{{ $section['id'] }}-{{ $pCard['product_id'] ?? $pIdx }}"
                                                draggable="true"
                                                @dragstart="dragProdIdx = {{ $pIdx }}"
                                                @dragover.prevent="$el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (dragProdIdx !== null && dragProdIdx !== {{ $pIdx }}) { $wire.reorderHomeCards({{ $sIndex }}, dragProdIdx, {{ $pIdx }}); } dragProdIdx = null"
                                                @dragend="dragProdIdx = null"
                                                class="rounded-xl border border-slate-200 bg-white p-4 space-y-2.5 cursor-grab active:cursor-grabbing transition shadow-xs"
                                            >
                                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                        @if (! empty($pCard['category']))
                                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-600">{{ $pCard['category'] }}</span>
                                                        @endif
                                                    </div>
                                                    <button type="button" wire:click="removeHomeCard({{ $pIdx }}, '{{ $section['id'] }}')" class="text-xs font-medium text-red-600 hover:text-red-700">Remove</button>
                                                </div>

                                                @if ($pImg)
                                                    <div class="flex h-36 items-center justify-center overflow-hidden rounded-lg border border-slate-100 bg-slate-50 p-2">
                                                        <img src="{{ $pImg }}" alt="{{ $pCard['image_alt_text'] ?? $pCard['title'] ?? 'Product' }}" class="max-h-full max-w-full object-contain">
                                                    </div>
                                                @endif

                                                <h5 class="text-sm font-bold text-slate-900">{{ $pCard['title'] ?? '' }}</h5>
                                                @if (! empty($pCard['subtitle']))
                                                    <p class="text-xs font-semibold text-[#1F4D1A]">{{ $pCard['subtitle'] }}</p>
                                                @endif
                                                <p class="text-[11px] text-slate-400 truncate">{{ $pCard['url'] ?? '' }}</p>
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                                        No products selected yet. Choose products from the dropdown above.
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($cfg['is_home_blog_pair'] ?? false)
                            <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Select 2 Journal Posts</h4>
                                    <p class="text-xs text-slate-500">Choose any two published journals from Content → Journal to display in this section.</p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    @for ($slotIdx = 0; $slotIdx < 2; $slotIdx++)
                                        @php
                                            $slotCard = $section['settings']['cards'][$slotIdx] ?? [];
                                            $selectedSlotBlogId = $slotCard['blog_id'] ?? null;
                                            if (! $selectedSlotBlogId && ! empty($slotCard['url'])) {
                                                $slotSlug = trim(\Illuminate\Support\Str::afterLast((string) $slotCard['url'], '/'));
                                                $selectedSlotBlogId = $journalBlogs->firstWhere('slug', $slotSlug)?->id;
                                            }
                                            $slotImg = $this->imageUrl($slotCard['image_path'] ?? null);
                                        @endphp
                                        <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                <span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Journal Slot 0{{ $slotIdx + 1 }}</span>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Select Journal</label>
                                                <select
                                                    wire:change="selectHomeSectionBlog({{ $slotIdx }}, $event.target.value, '{{ $section['id'] }}')"
                                                    class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-medium focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                                >
                                                    <option value="">-- Select a published journal --</option>
                                                    @foreach ($journalBlogs as $jBlog)
                                                        <option value="{{ $jBlog->id }}" @selected((int) $selectedSlotBlogId === (int) $jBlog->id)>
                                                            {{ $jBlog->title }} ({{ $jBlog->category?->name ?? 'Uncategorized' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            @if (! empty($slotCard['title']))
                                                <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2">
                                                    @if ($slotImg)
                                                        <div class="overflow-hidden rounded-lg border border-slate-100">
                                                            <img src="{{ $slotImg }}" alt="{{ $slotCard['image_alt_text'] ?? $slotCard['title'] }}" class="h-32 w-full object-cover">
                                                        </div>
                                                    @endif
                                                    @if (! empty($slotCard['eyebrow']))
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">{{ $slotCard['eyebrow'] }}</p>
                                                    @endif
                                                    <h5 class="text-sm font-bold text-slate-900">{{ $slotCard['title'] }}</h5>
                                                    @if (! empty($slotCard['subtitle']))
                                                        <p class="text-xs leading-relaxed text-slate-600 line-clamp-2">{{ $slotCard['subtitle'] }}</p>
                                                    @endif
                                                    <p class="text-[11px] text-slate-400">Link: {{ $slotCard['url'] ?? '' }}</p>
                                                </div>
                                            @endif
                                        </article>
                                    @endfor
                                </div>
                            </div>
                        @endif

                        <!-- Contact Info Banner: Editorial Column Labels (Values pulled read-only from Store Settings) -->
                        @if ($cfg['has_contact_info_blocks'] ?? false)
                            @php
                                $storeContact = \App\Models\Setting::query()
                                    ->whereIn('key', ['contact_email', 'contact_phone', 'support_availability', 'support_hours', 'company_address'])
                                    ->where('is_pending', false)
                                    ->pluck('value', 'key');
                                $roEmail = $storeContact->get('contact_email') ?: 'career@accessories.com';
                                $roPhone = $storeContact->get('contact_phone') ?: '+91 80 4567 8900';
                                $roAvailability = $storeContact->get('support_availability') ?: 'Monday–Saturday';
                                $roSupportHours = $storeContact->get('support_hours') ?: '10 AM–6 PM IST';
                                $roHours = trim($roAvailability . (filled($roSupportHours) ? ', ' . $roSupportHours : ''), ', ');
                                $roAddress = $storeContact->get('company_address') ?: '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India';
                            @endphp
                            <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">Contact Banner Labels</h4>
                                        <p class="text-xs text-slate-500">Email, phone, support hours, and studio address below are read-only previews from <a href="{{ \App\Filament\Pages\StoreSettings::getUrl() }}" class="font-semibold text-[#1F4D1A] underline">Settings</a> (edit them there).</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 lg:grid-cols-3">
                                    <!-- Column 1: Email -->
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <span class="inline-block rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 01 · Email</span>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Eyebrow Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_label" placeholder="EMAIL US" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Email Address (From Settings)</label>
                                            <input type="text" value="{{ $roEmail }}" disabled readonly class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Description / Note</label>
                                            <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.email_note" placeholder="For orders, styling advice and everything in between." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none"></textarea>
                                        </div>
                                    </div>

                                    <!-- Column 2: Phone -->
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <span class="inline-block rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 02 · Phone</span>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Eyebrow Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.phone_label" placeholder="CALL US" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Phone Number (From Settings)</label>
                                            <input type="text" value="{{ $roPhone }}" disabled readonly class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Support Hours (From Settings)</label>
                                            <input type="text" value="{{ $roHours }}" disabled readonly class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">
                                        </div>
                                    </div>

                                    <!-- Column 3: Studio -->
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <span class="inline-block rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 03 · Studio</span>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Eyebrow Label</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.studio_label" placeholder="OUR STUDIO" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Studio Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.studio_title" placeholder="Come say hello." class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Studio Address (From Settings)</label>
                                            <textarea rows="2" disabled readonly class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">{{ $roAddress }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Feature Cards -->
                        @if (! empty($section['settings']['cards']) && ($cfg['has_cards'] ?? true))
                            <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-bold text-slate-900">Feature Cards ({{ count($section['settings']['cards']) }} Items)</h4>
                                    <button type="button" wire:click="addSectionCard('{{ $section['id'] }}')" class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">+ Add Card</button>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($section['settings']['cards'] as $cardIndex => $card)
                                        <article class="relative rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">Card 0{{ $cardIndex + 1 }}</span>
                                                <button type="button" wire:click="removeSectionCard({{ $cardIndex }}, '{{ $section['id'] }}')" class="text-xs font-medium text-red-600 hover:text-red-700">Remove</button>
                                            </div>

                                            @if ($cfg['card_has_image'] ?? false)
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Image / SVG</label>
                                                    @php
                                                        $cImg = $this->imageUrl($card['image_path'] ?? null);
                                                    @endphp
                                                    @if ($cImg)
                                                        <div class="mb-2 flex h-24 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-2">
                                                            <img src="{{ $cImg }}" alt="Card image" class="max-h-full max-w-full object-contain">
                                                        </div>
                                                    @endif
                                                    <div class="flex items-center gap-2">
                                                        <input type="file" wire:model="cardMediaUploads.{{ $cardIndex }}" accept="image/*,.svg" class="w-full text-[11px] text-slate-500 file:mr-2 file:rounded file:border-0 file:bg-emerald-50 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-emerald-700">
                                                        <button type="button" wire:click="uploadSectionCardImage({{ $cardIndex }}, '{{ $section['id'] }}')" wire:loading.attr="disabled" wire:target="cardMediaUploads.{{ $cardIndex }},uploadSectionCardImage" class="shrink-0 rounded bg-emerald-600 px-2 py-1 text-[11px] font-medium text-white hover:bg-emerald-700 disabled:opacity-50">
                                                            <span wire:loading.remove wire:target="cardMediaUploads.{{ $cardIndex }},uploadSectionCardImage">Upload</span>
                                                            <span wire:loading wire:target="cardMediaUploads.{{ $cardIndex }},uploadSectionCardImage">...</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endif

                                            @if ($cfg['card_has_eyebrow'] ?? false)
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Category / Read Time</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.eyebrow" placeholder="e.g. STYLE NOTES • 5 MIN READ" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                </div>
                                            @endif

                                            <div>
                                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Card Title</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.title" placeholder="Card title" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>

                                            @if ($cfg['card_has_subtitle'] ?? true)
                                                <div>
                                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">{{ $cfg['card_subtitle_label'] ?? 'Subtitle / Excerpt' }}</label>
                                                    <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.subtitle" placeholder="{{ $cfg['card_subtitle_placeholder'] ?? 'Card subtitle...' }}" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                                                </div>
                                            @endif

                                            @if ($cfg['card_has_button'] ?? false)
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Button Text</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.button_label" placeholder="Read Story" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Button Link</label>
                                                        <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.url" placeholder="/journal/story" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                                    </div>
                                                </div>
                                            @endif

                                            @if (($section['section_key'] ?? '') === 'faq_categories' || isset($card['questions']) || ! empty($card['questions']))
                                                <div class="mt-2 border-t border-slate-100 pt-2 space-y-2">
                                                    <div class="flex items-center justify-between">
                                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">FAQ Questions ({{ count($card['questions'] ?? []) }})</label>
                                                        <button type="button" wire:click="addFaqQuestion({{ $cardIndex }}, '{{ $section['id'] }}')" class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100">
                                                            + Add Question
                                                        </button>
                                                    </div>
                                                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                                                        @forelse (($card['questions'] ?? []) as $qIndex => $faqQ)
                                                            <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-2 space-y-1 relative group">
                                                                <div class="flex items-center justify-between">
                                                                    <label class="block text-[10px] font-semibold text-slate-600">Q{{ $qIndex + 1 }}: Question</label>
                                                                    <button type="button" wire:click="removeFaqQuestion({{ $cardIndex }}, {{ $qIndex }}, '{{ $section['id'] }}')" class="text-[10px] text-rose-500 hover:text-rose-700 font-medium">
                                                                        Remove
                                                                    </button>
                                                                </div>
                                                                <div>
                                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.questions.{{ $qIndex }}.question" class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs" placeholder="e.g. How can I track my order?">
                                                                </div>
                                                                <div>
                                                                    <label class="block text-[10px] font-semibold text-slate-600">Answer</label>
                                                                    <textarea rows="2" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.cards.{{ $cardIndex }}.questions.{{ $qIndex }}.answer" class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs" placeholder="Enter answer..."></textarea>
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <p class="text-[11px] text-slate-400 italic">No questions in this category. Click "+ Add Question" to create one.</p>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            @endif
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Collage Gallery Photos -->
                        @if (! empty($section['settings']['gallery_images']) || ($cfg['has_gallery'] ?? false))
                            @php
                                $galleryImages = $section['settings']['gallery_images'] ?? [];
                                $galleryMax = (int) ($cfg['gallery_max'] ?? 12);
                            @endphp
                            <div x-data="{ dragGalleryIdx: null }" class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ $cfg['gallery_label'] ?? 'Collage Gallery Photos' }} ({{ count($galleryImages) }} / {{ $galleryMax }})</h4>
                                        <p class="text-xs text-slate-500">
                                            {{ $galleryMax === 3 ? 'Drag and drop images to reorder them (maximum 3 images).' : 'Editorial photos arranged around the collage banner.' }}
                                        </p>
                                    </div>
                                    @if (count($galleryImages) < $galleryMax)
                                        <button type="button" wire:click="addGalleryImage('{{ $section['id'] }}')" class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">+ Add Image</button>
                                    @endif
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($galleryImages as $gIndex => $gImage)
                                        <article
                                            wire:key="gallery-img-{{ $section['id'] }}-{{ $gIndex }}-{{ md5((string) ($gImage['image_path'] ?? $gIndex)) }}"
                                            draggable="true"
                                            @dragstart="dragGalleryIdx = {{ $gIndex }}"
                                            @dragover.prevent="$el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                            @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (dragGalleryIdx !== null && dragGalleryIdx !== {{ $gIndex }}) { $wire.reorderGalleryImages({{ $sIndex }}, dragGalleryIdx, {{ $gIndex }}); } dragGalleryIdx = null"
                                            @dragend="dragGalleryIdx = null"
                                            class="relative rounded-xl border border-slate-200 bg-white p-3 shadow-sm space-y-2.5 cursor-grab active:cursor-grabbing transition"
                                        >
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                    <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold text-white">
                                                        Image {{ $gIndex + 1 }}
                                                    </span>
                                                </div>
                                                <button type="button" wire:click="removeGalleryImage({{ $gIndex }}, '{{ $section['id'] }}')" class="text-[11px] font-medium text-red-600 hover:text-red-700">Remove</button>
                                            </div>

                                            @php
                                                $gImgSrc = $this->imageUrl($gImage['image_path'] ?? null);
                                            @endphp
                                            @if ($gImgSrc)
                                                <div class="flex h-36 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-2">
                                                    <img src="{{ $gImgSrc }}" alt="{{ $gImage['alt_text'] ?? 'Collage image' }}" class="max-h-full max-w-full object-contain">
                                                </div>
                                            @else
                                                <div class="flex h-36 w-full items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-[11px] text-slate-400">
                                                    No photo uploaded
                                                </div>
                                            @endif

                                            <div class="flex items-center gap-1.5">
                                                <input type="file" wire:model="galleryMediaUploads.{{ $gIndex }}" accept="image/*,.svg" class="w-full text-[10px] text-slate-500 file:mr-1.5 file:rounded file:border-0 file:bg-emerald-50 file:px-2 file:py-1 file:text-[10px] file:font-semibold file:text-emerald-700">
                                                <button type="button" wire:click="uploadGalleryImage({{ $gIndex }}, '{{ $section['id'] }}')" wire:loading.attr="disabled" wire:target="galleryMediaUploads.{{ $gIndex }},uploadGalleryImage" class="shrink-0 rounded bg-emerald-600 px-2.5 py-1 text-[10px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                                                    <span wire:loading.remove wire:target="galleryMediaUploads.{{ $gIndex }},uploadGalleryImage">Upload</span>
                                                    <span wire:loading wire:target="galleryMediaUploads.{{ $gIndex }},uploadGalleryImage">...</span>
                                                </button>
                                            </div>

                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-600 uppercase">Image Label / Alt Text</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.gallery_images.{{ $gIndex }}.alt_text" placeholder="e.g. Editorial photo {{ $gIndex + 1 }}" class="mt-0.5 w-full rounded border border-slate-200 px-2 py-1 text-xs focus:border-emerald-500 focus:outline-none">
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Detailed Storefront Header / Menu Settings (When editing Header) -->
                        @if ($pageKey === 'header')
                            @php
                                $hSettings = $section['settings'] ?? [];
                                $scrollTexts = $hSettings['scroll_texts'] ?? ['BAGS', 'JEWELLERY', 'WATCHES', 'SUNGLASSES', 'SCARVES'];
                                $menuItems = $hSettings['menu_items'] ?? [];
                            @endphp
                            <div class="space-y-5">
                                <!-- Read-Only Header Logo from Settings -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <div class="flex items-center justify-between gap-4">
                                        <div>
                                            <span class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Header Logo (From Settings)</span>
                                            <p class="mt-0.5 text-xs text-slate-500">Logo &amp; brand name are pulled dynamically from System → Settings.</p>
                                        </div>
                                        <a href="/admin/settings" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit in Settings ↗</a>
                                    </div>
                                    <div class="mt-3 flex items-center gap-4 rounded-lg border border-slate-200 bg-white px-5 py-4">
                                        @if (! empty($headerPreview['logo_url']))
                                            <img src="{{ $headerPreview['logo_url'] }}" alt="{{ $headerPreview['brand_name'] ?? 'Accessories' }}" class="h-10 max-w-[180px] object-contain">
                                        @else
                                            <span class="text-xl font-semibold tracking-wide text-slate-900">{{ $headerPreview['brand_name'] ?? 'Accessories' }}</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Top Announcement Marquee Scroll Text (5 Women Accessories Words) -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Top Bar Scroll Text (5 Words)</h3>
                                        <p class="text-xs text-slate-500">Displayed in the scrolling announcement bar above the header.</p>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-5">
                                        @for ($wIdx = 0; $wIdx < 5; $wIdx++)
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-600">Word {{ $wIdx + 1 }}</label>
                                                <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.scroll_texts.{{ $wIdx }}" placeholder="Word {{ $wIdx + 1 }}" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium focus:border-[#1F4D1A] focus:outline-none">
                                            </div>
                                        @endfor
                                    </div>
                                </div>

                                <!-- Master Data: Menu Name & Menu Link -->
                                <div x-data="{ dragMenuIdx: null, menuReorderMode: false }" class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 pb-2.5">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Menu Master Data</h3>
                                            <p class="text-xs text-slate-500">Configure Menu Name &amp; Menu Link. Click Reorder to drag and change display order.</p>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button
                                                type="button"
                                                @click="menuReorderMode = !menuReorderMode"
                                                :class="menuReorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                                class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition"
                                            >
                                                <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-3.5" />
                                                <span x-text="menuReorderMode ? 'Done' : 'Reorder'"></span>
                                            </button>
                                            <button type="button" wire:click="addHeaderMenuItem('{{ $section['id'] }}')" class="rounded-lg border border-[#1F4D1A] bg-white px-2.5 py-1 text-xs font-semibold text-[#1F4D1A] hover:bg-lime-50">+ Add Menu</button>
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        @forelse ($menuItems as $mIdx => $mItem)
                                            <div
                                                wire:key="header-menu-{{ $section['id'] }}-{{ $mIdx }}"
                                                :draggable="menuReorderMode ? 'true' : 'false'"
                                                @dragstart="if (!menuReorderMode) { $event.preventDefault(); return; } dragMenuIdx = {{ $mIdx }}"
                                                @dragover.prevent="if (menuReorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (menuReorderMode && dragMenuIdx !== null && dragMenuIdx !== {{ $mIdx }}) { $wire.reorderHeaderMenuItems({{ $sIndex }}, dragMenuIdx, {{ $mIdx }}); } dragMenuIdx = null"
                                                @dragend="dragMenuIdx = null"
                                                :class="menuReorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                                                class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 transition"
                                            >
                                                <span x-show="menuReorderMode" x-cloak class="text-slate-400 select-none text-sm font-bold">⋮⋮</span>
                                                <input type="checkbox" wire:model="builderState.sections.{{ $sIndex }}.settings.menu_items.{{ $mIdx }}.enabled" class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]">
                                                <div class="w-1/3">
                                                    <label class="block text-[9px] font-semibold uppercase tracking-wider text-slate-400">Menu Name</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.menu_items.{{ $mIdx }}.label" placeholder="HOME" class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <div class="flex-1">
                                                    <label class="block text-[9px] font-semibold uppercase tracking-wider text-slate-400">Menu Link</label>
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.menu_items.{{ $mIdx }}.url" placeholder="/shop" class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2.5 py-1 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                </div>
                                                <button type="button" wire:click="removeHeaderMenuItem({{ $mIdx }}, '{{ $section['id'] }}')" class="mt-3 text-xs font-semibold text-red-600 hover:text-red-700">✕</button>
                                            </div>
                                        @empty
                                            <p class="text-xs text-slate-400">No menu items configured.</p>
                                        @endforelse
                                    </div>
                                </div>

                                <!-- Header Action Icons -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-2.5">
                                    <span class="block text-xs font-bold text-slate-900">Header Right-Side Icons</span>
                                    <div class="grid gap-2 sm:grid-cols-4">
                                        @foreach (['show_search' => 'Search (/search)', 'show_account' => 'Account (/account)', 'show_wishlist' => 'Wishlist (/wishlist)', 'show_cart' => 'Cart (/cart)'] as $actKey => $actLabel)
                                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 cursor-pointer">
                                                <input type="checkbox" wire:model="builderState.sections.{{ $sIndex }}.settings.{{ $actKey }}" class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]">
                                                <span>{{ $actLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Detailed Storefront Footer Columns (When editing Footer) -->
                        @if ($pageKey === 'footer')
                            <div class="space-y-5">
                                <!-- Read-Only Footer Logo from Settings -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <div class="flex items-center justify-between gap-4">
                                        <div>
                                            <span class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Footer Logo (From Settings)</span>
                                            <p class="mt-0.5 text-xs text-slate-500">Logo is managed in System → Settings and cannot be uploaded here.</p>
                                        </div>
                                        <a href="{{ $footerPreview['management_links']['Contact, logo and social settings'] ?? '/admin/settings' }}" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit in Settings ↗</a>
                                    </div>
                                    <div class="mt-3 flex items-center gap-4 rounded-lg border border-slate-200 bg-white px-5 py-4">
                                        @if (! empty($footerPreview['logo_url']))
                                            <img src="{{ $footerPreview['logo_url'] }}" alt="{{ $footerPreview['brand_name'] ?? 'Accessories' }}" class="h-12 max-w-[200px] object-contain">
                                        @else
                                            <span class="text-2xl font-semibold tracking-wide text-slate-900">{{ $footerPreview['brand_name'] ?? 'Accessories' }}</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Footer Tagline -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Footer Tagline</label>
                                    <p class="mt-0.5 text-xs text-slate-500">Short brand tagline displayed below the logo in the storefront footer.</p>
                                    <input
                                        type="text"
                                        wire:model.blur="builderState.sections.{{ $sIndex }}.settings.footer_tagline"
                                        placeholder="Curated elegance for your everyday style."
                                        class="mt-2.5 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#1F4D1A] focus:outline-none"
                                    >
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Footer Columns &amp; Content Details</h3>
                                    <p class="text-xs text-slate-500">Edit each column's heading and choose which categories and policies appear in the footer.</p>
                                </div>

                                @php
                                    $fSettings = $section['settings'] ?? [];
                                    $quickLinks = $fSettings['quick_links'] ?? [];
                                    $selectedCategoryIds = array_map('intval', $fSettings['category_ids'] ?? []);
                                    $selectedPolicyIds = array_map('intval', $fSettings['policy_ids'] ?? []);
                                    $categoryMap = collect($footerPreview['categories'] ?? [])->keyBy('id');
                                    $policyMap = collect($footerPreview['policies'] ?? [])->keyBy('id');
                                    $orderedCategoryIds = $fSettings['category_order'] ?? $categoryMap->keys()->all();
                                    $orderedPolicyIds = $fSettings['policy_order'] ?? $policyMap->keys()->all();
                                @endphp
                                <div class="grid gap-4 md:grid-cols-2">
                                    <!-- Column 1: Quick Links (Configurable & Draggable) -->
                                    <article x-data="{ dragQlIdx: null, qlReorderMode: false }" class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                            <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 01</span>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="qlReorderMode = !qlReorderMode"
                                                    :class="qlReorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                                    class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-semibold transition"
                                                    title="Toggle drag-and-drop reorder"
                                                >
                                                    <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-3.5" />
                                                    <span x-text="qlReorderMode ? 'Done' : 'Reorder'"></span>
                                                </button>
                                                <button type="button" wire:click="addFooterQuickLink('{{ $section['id'] }}')" class="rounded-lg border border-[#1F4D1A] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#1F4D1A] hover:bg-lime-50">+ Add Link</button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Column Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.quick_links_heading" placeholder="Quick Links" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2 max-h-60 overflow-y-auto">
                                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Quick Links</span>
                                            @forelse ($quickLinks as $qIdx => $qLink)
                                                <div
                                                    wire:key="footer-ql-{{ $section['id'] }}-{{ $qIdx }}"
                                                    :draggable="qlReorderMode ? 'true' : 'false'"
                                                    @dragstart="if (!qlReorderMode) { $event.preventDefault(); return; } dragQlIdx = {{ $qIdx }}"
                                                    @dragover.prevent="if (qlReorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                    @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                    @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (qlReorderMode && dragQlIdx !== null && dragQlIdx !== {{ $qIdx }}) { $wire.reorderFooterList({{ $sIndex }}, 'quick_links', dragQlIdx, {{ $qIdx }}); } dragQlIdx = null"
                                                    @dragend="dragQlIdx = null"
                                                    :class="qlReorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                                                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/50 p-2 transition"
                                                >
                                                    <span x-show="qlReorderMode" x-cloak class="text-slate-400 select-none text-xs font-bold">⋮⋮</span>
                                                    <input type="checkbox" wire:model="builderState.sections.{{ $sIndex }}.settings.quick_links.{{ $qIdx }}.enabled" class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]">
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.quick_links.{{ $qIdx }}.label" placeholder="Label" class="w-1/3 rounded border border-slate-200 bg-white px-2 py-1 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.quick_links.{{ $qIdx }}.url" placeholder="/path" class="flex-1 rounded border border-slate-200 bg-white px-2 py-1 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                                    <button type="button" wire:click="removeFooterQuickLink({{ $qIdx }}, '{{ $section['id'] }}')" class="text-[11px] font-medium text-red-600 hover:text-red-700">✕</button>
                                                </div>
                                            @empty
                                                <p class="text-xs text-slate-400">No quick links configured.</p>
                                            @endforelse
                                        </div>
                                    </article>

                                    <!-- Column 2: Categories (Choosable & Draggable) -->
                                    <article x-data="{ dragCatIdx: null, catReorderMode: false }" class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                            <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 02</span>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="catReorderMode = !catReorderMode"
                                                    :class="catReorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                                    class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-semibold transition"
                                                    title="Toggle drag-and-drop reorder"
                                                >
                                                    <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-3.5" />
                                                    <span x-text="catReorderMode ? 'Done' : 'Reorder'"></span>
                                                </button>
                                                <a href="{{ $footerPreview['management_links']['Categories'] ?? '/admin/categories' }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">Manage ↗</a>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Column Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.categories_heading" placeholder="Categories" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-1.5 max-h-60 overflow-y-auto">
                                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Choose Categories ({{ count($selectedCategoryIds) }}/{{ $categoryMap->count() }} Selected)</span>
                                            @forelse ($orderedCategoryIds as $cIdx => $catId)
                                                @php $catItem = $categoryMap->get((int) $catId); @endphp
                                                @if ($catItem)
                                                    <div
                                                        wire:key="footer-cat-{{ $section['id'] }}-{{ $catItem['id'] }}"
                                                        :draggable="catReorderMode ? 'true' : 'false'"
                                                        @dragstart="if (!catReorderMode) { $event.preventDefault(); return; } dragCatIdx = {{ $cIdx }}"
                                                        @dragover.prevent="if (catReorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                        @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                        @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (catReorderMode && dragCatIdx !== null && dragCatIdx !== {{ $cIdx }}) { $wire.reorderFooterList({{ $sIndex }}, 'category_order', dragCatIdx, {{ $cIdx }}); } dragCatIdx = null"
                                                        @dragend="dragCatIdx = null"
                                                        :class="catReorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                                                        class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/40 px-2.5 py-1.5 text-xs text-slate-700 transition"
                                                    >
                                                        <label class="inline-flex items-center gap-2 font-medium cursor-pointer">
                                                            <span x-show="catReorderMode" x-cloak class="text-slate-400 select-none text-xs font-bold">⋮⋮</span>
                                                            <input
                                                                type="checkbox"
                                                                wire:click="toggleFooterItem('category_ids', {{ (int) $catItem['id'] }}, '{{ $section['id'] }}')"
                                                                @checked(in_array((int) $catItem['id'], $selectedCategoryIds, true))
                                                                class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]"
                                                            >
                                                            <span>{{ $catItem['name'] }}</span>
                                                        </label>
                                                        <span class="text-[11px] text-slate-400">/shop?category={{ $catItem['slug'] }}</span>
                                                    </div>
                                                @endif
                                            @empty
                                                <p class="text-xs text-slate-400">No active categories found.</p>
                                            @endforelse
                                        </div>
                                    </article>

                                    <!-- Column 3: Policies (Choosable & Draggable) -->
                                    <article x-data="{ dragPolIdx: null, polReorderMode: false }" class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                            <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 03</span>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="polReorderMode = !polReorderMode"
                                                    :class="polReorderMode ? 'border-[#1F4D1A] bg-[#1F4D1A] text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                                    class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-semibold transition"
                                                    title="Toggle drag-and-drop reorder"
                                                >
                                                    <x-filament::icon icon="heroicon-o-arrows-up-down" class="size-3.5" />
                                                    <span x-text="polReorderMode ? 'Done' : 'Reorder'"></span>
                                                </button>
                                                <a href="/admin/cms-pages" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">Manage ↗</a>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Column Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.policies_heading" placeholder="Policies" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-1.5 max-h-60 overflow-y-auto">
                                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Choose Policies ({{ count($selectedPolicyIds) }}/{{ $policyMap->count() }} Selected)</span>
                                            @forelse ($orderedPolicyIds as $pIdx => $polId)
                                                @php $polItem = $policyMap->get((int) $polId); @endphp
                                                @if ($polItem)
                                                    <div
                                                        wire:key="footer-pol-{{ $section['id'] }}-{{ $polItem['id'] }}"
                                                        :draggable="polReorderMode ? 'true' : 'false'"
                                                        @dragstart="if (!polReorderMode) { $event.preventDefault(); return; } dragPolIdx = {{ $pIdx }}"
                                                        @dragover.prevent="if (polReorderMode) $el.classList.add('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                        @dragleave="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60')"
                                                        @drop.prevent="$el.classList.remove('border-[#1F4D1A]', 'bg-lime-50/60'); if (polReorderMode && dragPolIdx !== null && dragPolIdx !== {{ $pIdx }}) { $wire.reorderFooterList({{ $sIndex }}, 'policy_order', dragPolIdx, {{ $pIdx }}); } dragPolIdx = null"
                                                        @dragend="dragPolIdx = null"
                                                        :class="polReorderMode ? 'cursor-grab active:cursor-grabbing' : ''"
                                                        class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/40 px-2.5 py-1.5 text-xs text-slate-700 transition"
                                                    >
                                                        <label class="inline-flex items-center gap-2 font-medium cursor-pointer">
                                                            <span x-show="polReorderMode" x-cloak class="text-slate-400 select-none text-xs font-bold">⋮⋮</span>
                                                            <input
                                                                type="checkbox"
                                                                wire:click="toggleFooterItem('policy_ids', {{ (int) $polItem['id'] }}, '{{ $section['id'] }}')"
                                                                @checked(in_array((int) $polItem['id'], $selectedPolicyIds, true))
                                                                class="rounded border-slate-300 text-[#1F4D1A] focus:ring-[#1F4D1A]"
                                                            >
                                                            <span>{{ $polItem['title'] }}</span>
                                                        </label>
                                                        <span class="text-[11px] text-slate-400">/policies/{{ $polItem['slug'] }}</span>
                                                    </div>
                                                @endif
                                            @empty
                                                <p class="text-xs text-slate-400">No policies published.</p>
                                            @endforelse
                                        </div>
                                    </article>

                                    <!-- Column 4: Contact (Read-Only from Store Settings) -->
                                    <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                            <span class="rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Column 04</span>
                                            <a href="{{ $footerPreview['management_links']['Contact, logo and social settings'] ?? '/admin/settings' }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100">Edit in Settings ↗</a>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Column Heading</label>
                                            <input type="text" wire:model.blur="builderState.sections.{{ $sIndex }}.settings.contact_heading" placeholder="Contact" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#1F4D1A] focus:outline-none">
                                        </div>
                                        <div class="space-y-3">
                                            @php
                                                $contactIconItems = [
                                                    ['icon_key' => 'company_icon', 'label' => 'Company Name (From Settings)', 'type' => 'input', 'value' => $footerPreview['contact']['company_name'] ?? 'Creative Company'],
                                                    ['icon_key' => 'address_icon', 'label' => 'Address (From Settings)', 'type' => 'textarea', 'value' => $footerPreview['contact']['address'] ?? '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India'],
                                                    ['icon_key' => 'email_icon', 'label' => 'Email (From Settings)', 'type' => 'input', 'value' => $footerPreview['contact']['email'] ?? 'career@accessories.com'],
                                                    ['icon_key' => 'phone_icon', 'label' => 'Phone (From Settings)', 'type' => 'input', 'value' => $footerPreview['contact']['phone'] ?? '+91 80 4567 8900'],
                                                ];
                                            @endphp
                                            @foreach ($contactIconItems as $cItem)
                                                @php
                                                    $iconPath = $section['settings'][$cItem['icon_key']] ?? null;
                                                    $iconSrc = $this->imageUrl($iconPath);
                                                @endphp
                                                <div class="rounded-lg border border-slate-200/80 bg-white p-2.5 space-y-2">
                                                    <div>
                                                        <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $cItem['label'] }}</label>
                                                        @if ($cItem['type'] === 'textarea')
                                                            <textarea rows="2" disabled readonly class="mt-0.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">{{ $cItem['value'] }}</textarea>
                                                        @else
                                                            <input type="text" value="{{ $cItem['value'] }}" disabled readonly class="mt-0.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">
                                                        @endif
                                                    </div>
                                                    <div class="flex items-center justify-between gap-2 pt-0.5">
                                                        <div class="flex items-center gap-2 min-w-0">
                                                            @if ($iconSrc)
                                                                <img src="{{ $iconSrc }}" alt="Icon" class="size-7 rounded-full border border-slate-200 bg-slate-900 p-1 object-contain shrink-0">
                                                            @else
                                                                <span class="inline-flex size-7 items-center justify-center rounded-full border border-dashed border-slate-300 bg-slate-50 text-[9px] font-semibold text-slate-400 shrink-0">SVG</span>
                                                            @endif
                                                            <input type="file" accept=".svg,image/svg+xml,image/png,image/webp" wire:model="footerContactIconUploads.{{ $cItem['icon_key'] }}" class="block w-full text-[11px] text-slate-600 file:mr-2 file:rounded file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-[10px] file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                                        </div>
                                                        <div class="flex items-center gap-1 shrink-0">
                                                            <button type="button" wire:click="uploadFooterContactIcon('{{ $cItem['icon_key'] }}', '{{ $section['id'] }}')" wire:loading.attr="disabled" class="rounded bg-[#1F4D1A] px-2 py-1 text-[10px] font-semibold text-white hover:bg-[#173a13]">Upload</button>
                                                            @if ($iconSrc)
                                                                <button type="button" wire:click="removeFooterContactIcon('{{ $cItem['icon_key'] }}', '{{ $section['id'] }}')" class="rounded border border-red-200 bg-white px-2 py-1 text-[10px] font-semibold text-red-600 hover:bg-red-50">✕</button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </article>
                                </div>

                                <!-- Bottom Copyright Bar (From Settings) -->
                                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Bottom Copyright Text (From Settings)</label>
                                    <input type="text" value="{{ $footerPreview['copyright'] ?? '' }}" disabled readonly class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-600">
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">
                        No sections available for this page.
                    </div>
                @endforelse
            </div>
        @endif
    </div>

    @livewire(\App\Livewire\MediaFileManagerModal::class)
</x-filament-panels::page>
