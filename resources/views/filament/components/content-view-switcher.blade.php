@php
    $supportedRoutes = [
        'filament.admin.resources.products.index',
        'filament.admin.resources.collections.index',
        'filament.admin.resources.banners.index',
        'filament.admin.resources.brands.index',
        'filament.admin.resources.blogs.index',
        'filament.admin.resources.journal.index',
        'filament.admin.resources.journal-categories.index',
        'filament.admin.resources.cms-pages.index',
        'filament.admin.resources.faqs.index',
        'filament.admin.resources.faq-categories.index',
    ];
    $currentRoute = request()->route()?->getName() ?? '';
@endphp

@if ($currentRoute === 'filament.admin.resources.categories.index')
    <script>
        document.documentElement.classList.remove('ss-card-view');
        document.documentElement.classList.add('ss-list-view');
        try { localStorage.removeItem('ss-view-categories'); } catch (e) {}
    </script>
@endif

@if (in_array($currentRoute, $supportedRoutes, true))
    @php
        $routeSlug = str($currentRoute)->after('filament.admin.resources.')->before('.')->toString();
        $storageKey = 'ss-view-' . $routeSlug;
    @endphp
    <div
        class="ss-content-view-switcher inline-flex items-center gap-1 rounded-xl border border-slate-200/80 bg-white p-1 shadow-sm dark:border-white/10 dark:bg-gray-900"
        x-data="{
            storageKey: @js($storageKey),
            view: 'cards',
            init() {
                const stored = localStorage.getItem(this.storageKey) || localStorage.getItem('shestyle-content-list-view');
                this.view = (stored === 'compact') ? 'compact' : 'cards';
                this.applyView();
            },
            setView(v) {
                this.view = v;
                this.applyView();
            },
            applyView() {
                const isCards = this.view === 'cards';
                const isCompact = this.view === 'compact';
                document.documentElement.classList.toggle('ss-card-view', isCards);
                document.documentElement.classList.toggle('ss-list-view', isCompact);
                localStorage.setItem(this.storageKey, this.view);
                localStorage.setItem('shestyle-content-list-view', this.view);
            }
        }"
        x-init="init()"
        role="group"
        aria-label="Choose presentation layout"
    >
        <button 
            type="button" 
            class="ss-content-view-button inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition"
            :class="view === 'cards' ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-gray-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-gray-800'"
            @click="setView('cards')" 
            :aria-pressed="view === 'cards'"
            title="Modern Card Grid View"
        >
            <x-filament::icon icon="heroicon-o-squares-2x2" class="h-3.5 w-3.5" />
            <span class="inline">Grid</span>
        </button>

        <button 
            type="button" 
            class="ss-content-view-button inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition"
            :class="view === 'compact' ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-gray-900' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-gray-800'"
            @click="setView('compact')" 
            :aria-pressed="view === 'compact'"
            title="Compact Horizontal List View"
        >
            <x-filament::icon icon="heroicon-o-bars-3" class="h-3.5 w-3.5" />
            <span class="inline">List</span>
        </button>
    </div>
@endif
