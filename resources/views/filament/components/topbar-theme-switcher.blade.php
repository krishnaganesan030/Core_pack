@php
    $currentTheme = \App\Services\AdminThemeService::getCurrentTheme();
    $themes = \App\Services\AdminThemeService::SUPPORTED_THEMES;
@endphp

<div
    class="ss-theme-topbar-dropdown relative flex items-center"
    x-data="{
        open: false,
        theme: document.documentElement.classList.contains('ss-theme-saas') ? 'saas'
            : (document.documentElement.classList.contains('ss-theme-glass') ? 'glass'
            : (document.documentElement.classList.contains('ss-theme-editorial') ? 'editorial'
            : (document.documentElement.classList.contains('ss-theme-default') ? 'default'
            : (localStorage.getItem('shestyle-admin-theme') || @js($currentTheme))))),
        loading: false,
        themeNames: {
            'shestyle': 'Luxury Boutique',
            'luxury': 'Luxury Boutique',
            'saas': 'Modern SaaS',
            'glass': 'Futuristic Glass',
            'editorial': 'Minimal Editorial',
            'default': 'Filament Core'
        },
        init() {
            if (document.documentElement.classList.contains('ss-theme-saas')) {
                this.theme = 'saas';
            } else if (document.documentElement.classList.contains('ss-theme-glass')) {
                this.theme = 'glass';
            } else if (document.documentElement.classList.contains('ss-theme-editorial')) {
                this.theme = 'editorial';
            } else if (document.documentElement.classList.contains('ss-theme-default')) {
                this.theme = 'default';
            } else {
                this.theme = 'shestyle';
            }
        },
        selectTheme(targetTheme) {
            if (this.loading) return;
            this.loading = true;
            this.theme = targetTheme;
            this.open = false;

            const allThemeClasses = ['ss-theme-shestyle', 'ss-theme-luxury', 'ss-theme-saas', 'ss-theme-glass', 'ss-theme-editorial', 'ss-theme-default'];
            allThemeClasses.forEach(cls => document.documentElement.classList.remove(cls));

            if (targetTheme === 'saas') {
                document.documentElement.classList.add('ss-theme-saas');
            } else if (targetTheme === 'glass') {
                document.documentElement.classList.add('ss-theme-glass');
            } else if (targetTheme === 'editorial') {
                document.documentElement.classList.add('ss-theme-editorial');
            } else if (targetTheme === 'default') {
                document.documentElement.classList.add('ss-theme-default');
            } else {
                document.documentElement.classList.add('ss-theme-shestyle', 'ss-theme-luxury');
            }

            localStorage.setItem('shestyle-admin-theme', targetTheme);
            document.cookie = 'admin_theme=' + targetTheme + '; path=/; max-age=31536000; SameSite=Lax';

            fetch('{{ route('admin.theme.switch') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ theme: targetTheme })
            })
            .then(() => {
                window.location.reload();
            })
            .catch(() => {
                window.location.reload();
            });
        }
    }"
    x-init="init()"
    @click.away="open = false"
>
    <!-- Topbar Trigger Pill Button -->
    <button
        type="button"
        @click="open = !open"
        :disabled="loading"
        class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold transition-all duration-200 border shadow-sm cursor-pointer"
        :class="{
            'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100 dark:bg-rose-950/60 dark:text-rose-200': theme === 'shestyle' || theme === 'luxury',
            'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-200': theme === 'saas',
            'bg-cyan-950/80 text-cyan-200 border-cyan-500/40 shadow-[0_0_12px_rgba(6,182,212,0.25)] hover:bg-cyan-900': theme === 'glass',
            'bg-neutral-900 text-white border-neutral-700 hover:bg-black': theme === 'editorial',
            'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200 dark:bg-gray-800 dark:text-slate-300': theme === 'default'
        }"
        title="Change Admin Design Template"
        aria-haspopup="true"
        :aria-expanded="open"
    >
        <!-- Dynamic Indicator Dot -->
        <span class="flex h-2 w-2 relative">
            <template x-if="theme === 'shestyle' || theme === 'luxury'">
                <span class="relative inline-flex rounded-full h-2 w-2 bg-gradient-to-r from-pink-500 to-rose-600"></span>
            </template>
            <template x-if="theme === 'saas'">
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
            </template>
            <template x-if="theme === 'glass'">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-400"></span>
            </template>
            <template x-if="theme === 'editorial'">
                <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
            </template>
            <template x-if="theme === 'default'">
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
            </template>
        </span>

        <!-- Active Theme Label -->
        <span class="font-medium tracking-tight" x-text="themeNames[theme] || 'Theme'"></span>

        <!-- Caret Icon -->
        <svg class="h-3 w-3 opacity-60 transition-transform duration-200" :class="{ 'rotate-180': open, 'animate-spin': loading }" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
    </button>

    <!-- Theme Dropdown Panel -->
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        class="absolute right-0 top-full mt-2 w-72 origin-top-right rounded-2xl border border-slate-200/80 bg-white p-2 shadow-2xl z-50 dark:border-white/10 dark:bg-gray-900"
        style="display: none;"
    >
        <div class="px-3 py-2 border-b border-slate-100 dark:border-white/5">
            <p class="text-xs font-semibold text-slate-900 dark:text-white uppercase tracking-wider">Select Admin Template</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Switch instantly between design systems</p>
        </div>

        <div class="space-y-1 py-1.5">
            <!-- Option 1: Luxury Boutique -->
            <button
                type="button"
                @click="selectTheme('shestyle')"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors"
                :class="(theme === 'shestyle' || theme === 'luxury') ? 'bg-rose-50 text-rose-900 font-bold dark:bg-rose-950/50 dark:text-rose-200' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-gray-800'"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-pink-100 text-pink-700 dark:bg-pink-950/60 dark:text-pink-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </span>
                    <div>
                        <div class="font-medium text-xs">Template 1 – Luxury Boutique</div>
                        <div class="text-[10px] text-slate-500 font-normal">Ivory, deep plum, dusty rose</div>
                    </div>
                </div>
                <template x-if="theme === 'shestyle' || theme === 'luxury'">
                    <span class="h-1.5 w-1.5 rounded-full bg-pink-600"></span>
                </template>
            </button>

            <!-- Option 2: Modern SaaS -->
            <button
                type="button"
                @click="selectTheme('saas')"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors"
                :class="theme === 'saas' ? 'bg-emerald-50 text-emerald-900 font-bold dark:bg-emerald-950/50 dark:text-emerald-200' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-gray-800'"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </span>
                    <div>
                        <div class="font-medium text-xs">Template 2 – Modern SaaS</div>
                        <div class="text-[10px] text-slate-500 font-normal">Obsidian slate, electric indigo</div>
                    </div>
                </div>
                <template x-if="theme === 'saas'">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                </template>
            </button>

            <!-- Option 3: Futuristic Glass -->
            <button
                type="button"
                @click="selectTheme('glass')"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors"
                :class="theme === 'glass' ? 'bg-cyan-50 text-cyan-900 font-bold dark:bg-cyan-950/50 dark:text-cyan-200' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-gray-800'"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                    </span>
                    <div>
                        <div class="font-medium text-xs">Template 3 – Futuristic Glass</div>
                        <div class="text-[10px] text-slate-500 font-normal">Translucent dark glass, neon cyan</div>
                    </div>
                </div>
                <template x-if="theme === 'glass'">
                    <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span>
                </template>
            </button>

            <!-- Option 4: Minimal Editorial -->
            <button
                type="button"
                @click="selectTheme('editorial')"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors"
                :class="theme === 'editorial' ? 'bg-neutral-100 text-neutral-900 font-bold dark:bg-neutral-800 dark:text-white' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-gray-800'"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-neutral-200 text-neutral-900 dark:bg-neutral-700 dark:text-white">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </span>
                    <div>
                        <div class="font-medium text-xs">Template 4 – Minimal Editorial</div>
                        <div class="text-[10px] text-slate-500 font-normal">Monochrome stark, bold serif</div>
                    </div>
                </div>
                <template x-if="theme === 'editorial'">
                    <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                </template>
            </button>

            <!-- Option 5: Default Filament Fallback -->
            <button
                type="button"
                @click="selectTheme('default')"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors border-t border-slate-100 dark:border-white/5 mt-1 pt-2"
                :class="theme === 'default' ? 'bg-emerald-50 text-emerald-900 font-bold dark:bg-emerald-950/50 dark:text-emerald-200' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-gray-800'"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    </span>
                    <div>
                        <div class="font-medium text-xs">Default Filament Theme</div>
                        <div class="text-[10px] text-slate-500 font-normal">Original core fallback</div>
                    </div>
                </div>
                <template x-if="theme === 'default'">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                </template>
            </button>
        </div>

        <div class="p-2 border-t border-slate-100 dark:border-white/5">
            <a href="{{ route('filament.admin.pages.appearance') }}" class="block text-center rounded-lg bg-slate-50 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:bg-gray-800 dark:text-slate-300">
                Open Appearance Settings →
            </a>
        </div>
    </div>
</div>
