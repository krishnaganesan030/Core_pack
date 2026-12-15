<x-filament-panels::page>
    <div class="ss-appearance-manager space-y-8">
        <!-- Top Header Banner -->
        <div class="rounded-3xl border border-slate-200/80 bg-gradient-to-r from-white via-slate-50 to-white p-7 shadow-sm dark:border-white/10 dark:from-gray-900 dark:via-gray-900 dark:to-gray-900">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 border border-rose-200/60 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40">
                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                            Multi-Template Design Engine
                        </span>
                        <span class="text-xs text-slate-400">Filament 5 Architecture</span>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Admin Panel Theme &amp; Design Switching</h2>
                    <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400 max-w-3xl leading-relaxed">
                        Select a complete administrative design system for the Accessories backend. Choose between four modern e-commerce templates or the classic default framework. All existing data, APIs, permissions, and business logic remain 100% untouched.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <x-filament::button wire:click="quickToggle" color="gray" icon="heroicon-o-arrows-right-left" outlined class="rounded-xl">
                        Cycle Next Template
                    </x-filament::button>
                    <x-filament::button wire:click="applyTheme" icon="heroicon-o-check" color="primary" class="rounded-xl shadow-md">
                        Apply Selected Template
                    </x-filament::button>
                </div>
            </div>
        </div>

        <!-- Section: 4 Modern E-commerce Templates -->
        <div>
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Modern E-commerce Templates</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Four bespoke design systems tailored for women's luxury accessories</p>
                </div>
                <span class="text-xs font-medium text-slate-400">4 Templates Available</span>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Template 1: Luxury Boutique Admin -->
                <div 
                    wire:click="selectTheme('shestyle')"
                    class="group relative cursor-pointer overflow-hidden rounded-3xl border-2 transition-all duration-200 {{ $selectedTheme === 'shestyle' || $selectedTheme === 'luxury' ? 'border-rose-500 bg-white ring-4 ring-rose-500/10 shadow-xl dark:border-rose-400 dark:bg-gray-900' : 'border-slate-200/80 bg-white hover:border-slate-300 shadow-sm dark:border-white/10 dark:bg-gray-900' }}"
                >
                    @if($selectedTheme === 'shestyle' || $selectedTheme === 'luxury')
                        <div class="absolute right-4 top-4 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-[#1F4D1A] text-[#A3E635] shadow-md">
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                        </div>
                    @endif

                    <!-- Visual Preview Mockup: Monochrome & Forest Lime Brand Theme -->
                    <div class="h-48 border-b border-zinc-200 bg-gradient-to-br from-[#000000] to-[#1F4D1A] p-4 relative overflow-hidden">
                        <div class="flex h-full w-full rounded-xl bg-[#F7F7F7] p-2.5 border border-zinc-200 shadow-inner text-zinc-900">
                            <!-- Mini Sidebar -->
                            <div class="w-16 flex-shrink-0 bg-[#000000] rounded-lg p-1.5 space-y-1.5 border-r border-zinc-800">
                                <div class="h-3 w-8 rounded bg-gradient-to-r from-[#1F4D1A] to-[#A3E635] mb-2"></div>
                                <div class="h-2 w-full rounded-full bg-[#1F4D1A] border-l-2 border-[#A3E635]"></div>
                                <div class="h-2 w-10 rounded bg-zinc-800"></div>
                                <div class="h-2 w-11 rounded bg-zinc-800"></div>
                                <div class="h-2 w-8 rounded bg-zinc-800"></div>
                            </div>
                            <!-- Mini Content -->
                            <div class="flex-1 pl-3 space-y-2">
                                <div class="flex items-center justify-between border-b border-zinc-200 pb-1.5">
                                    <div class="h-3 w-20 rounded bg-[#111111]"></div>
                                    <div class="h-4 w-12 rounded-full bg-[#ECFCCB] border border-[#A3E635]"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <div class="h-7 rounded-lg bg-white border border-zinc-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-[#111111]"></div></div>
                                    <div class="h-7 rounded-lg bg-white border border-zinc-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-[#1F4D1A]"></div></div>
                                    <div class="h-7 rounded-lg bg-white border border-zinc-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-[#A3E635]"></div></div>
                                </div>
                                <div class="h-14 rounded-lg bg-white border border-zinc-200 p-1.5 space-y-1 shadow-sm">
                                    <div class="h-1.5 w-full rounded bg-zinc-100"></div>
                                    <div class="h-1.5 w-full rounded bg-zinc-100"></div>
                                    <div class="h-1.5 w-3/4 rounded bg-lime-50"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme Details -->
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-lime-50 px-3 py-1 text-xs font-semibold text-[#1F4D1A] border border-lime-200 dark:bg-lime-950/40 dark:text-lime-300">
                                Template 1 · Official Brand Theme
                            </span>
                            <span class="text-xs font-mono text-slate-400">ID: shestyle</span>
                        </div>

                        <h4 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">Accessories Brand Theme (Monochrome &amp; Forest Lime)</h4>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Official storefront matching theme: Pure black navigation, forest green &amp; lime accents, crisp white cards, and bold geometric typography.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] text-slate-600 dark:border-white/5 dark:text-slate-400">
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#1F4D1A]"></span>
                                Crisp White Surfaces
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#1F4D1A]"></span>
                                Deep Navy Blue Sidebar
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#F59E0B]"></span>
                                Golden Yellow Accents
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#1F4D1A]"></span>
                                Royal Blue Action Buttons
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Template 2: Modern SaaS Admin -->
                <div 
                    wire:click="selectTheme('saas')"
                    class="group relative cursor-pointer overflow-hidden rounded-3xl border-2 transition-all duration-200 {{ $selectedTheme === 'saas' ? 'border-emerald-600 bg-white ring-4 ring-emerald-500/10 shadow-xl dark:border-emerald-500 dark:bg-gray-900' : 'border-slate-200/80 bg-white hover:border-slate-300 shadow-sm dark:border-white/10 dark:bg-gray-900' }}"
                >
                    @if($selectedTheme === 'saas')
                        <div class="absolute right-4 top-4 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-white shadow-md">
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                        </div>
                    @endif

                    <!-- Visual Preview Mockup: Modern SaaS -->
                    <div class="h-48 border-b border-slate-200 bg-[#0F172A] p-4 relative overflow-hidden">
                        <div class="flex h-full w-full rounded-xl bg-[#F8FAFC] p-2.5 border border-slate-200 shadow-inner text-slate-900">
                            <!-- Mini Sidebar -->
                            <div class="w-16 flex-shrink-0 bg-[#0F172A] rounded-lg p-1.5 space-y-1.5 border-r border-slate-800">
                                <div class="h-3 w-8 rounded bg-emerald-500 mb-2"></div>
                                <div class="h-2 w-full rounded bg-emerald-600"></div>
                                <div class="h-2 w-10 rounded bg-slate-800"></div>
                                <div class="h-2 w-11 rounded bg-slate-800"></div>
                                <div class="h-2 w-8 rounded bg-slate-800"></div>
                            </div>
                            <!-- Mini Content -->
                            <div class="flex-1 pl-3 space-y-2">
                                <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                                    <div class="h-3 w-20 rounded bg-slate-800 font-sans"></div>
                                    <div class="h-4 w-12 rounded bg-emerald-100 border border-emerald-200"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <div class="h-7 rounded-lg bg-white border border-slate-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-emerald-600"></div></div>
                                    <div class="h-7 rounded-lg bg-white border border-slate-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-emerald-500"></div></div>
                                    <div class="h-7 rounded-lg bg-white border border-slate-200 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-slate-400"></div></div>
                                </div>
                                <div class="h-14 rounded-lg bg-white border border-slate-200 p-1.5 space-y-1 shadow-sm">
                                    <div class="h-1.5 w-full rounded bg-slate-100"></div>
                                    <div class="h-1.5 w-full rounded bg-slate-100"></div>
                                    <div class="h-1.5 w-3/4 rounded bg-slate-100"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme Details -->
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Template 2 · Commercial E-commerce SaaS
                            </span>
                            <span class="text-xs font-mono text-slate-400">ID: saas</span>
                        </div>

                        <h4 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">Modern SaaS Admin</h4>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            A clean commercial cloud interface with deep obsidian slate navigation, crisp neutral surfaces, vibrant electric indigo &amp; violet accents, geometric typography, and structured tables.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] text-slate-600 dark:border-white/5 dark:text-slate-400">
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Crisp Slate Surfaces
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Electric Indigo Accents
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Geometric Sans Typography
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Structured Data Tables
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Template 3: Futuristic Glass Admin -->
                <div 
                    wire:click="selectTheme('glass')"
                    class="group relative cursor-pointer overflow-hidden rounded-3xl border-2 transition-all duration-200 {{ $selectedTheme === 'glass' ? 'border-cyan-500 bg-white ring-4 ring-cyan-500/10 shadow-xl dark:border-cyan-400 dark:bg-gray-900' : 'border-slate-200/80 bg-white hover:border-slate-300 shadow-sm dark:border-white/10 dark:bg-gray-900' }}"
                >
                    @if($selectedTheme === 'glass')
                        <div class="absolute right-4 top-4 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-cyan-500 text-white shadow-md">
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                        </div>
                    @endif

                    <!-- Visual Preview Mockup: Futuristic Glass -->
                    <div class="h-48 border-b border-cyan-500/20 bg-gradient-to-br from-[#0B1120] via-[#0F172A] to-[#1E1B4B] p-4 relative overflow-hidden">
                        <div class="flex h-full w-full rounded-xl bg-[#0F172A]/80 backdrop-blur-md p-2.5 border border-cyan-500/30 shadow-[0_0_20px_rgba(6,182,212,0.15)] text-white">
                            <!-- Mini Sidebar -->
                            <div class="w-16 flex-shrink-0 bg-slate-900/90 rounded-lg p-1.5 space-y-1.5 border-r border-cyan-500/20">
                                <div class="h-3 w-8 rounded bg-cyan-400 shadow-[0_0_8px_rgba(6,182,212,0.8)] mb-2"></div>
                                <div class="h-2 w-full rounded bg-cyan-500 shadow-[0_0_6px_rgba(6,182,212,0.6)]"></div>
                                <div class="h-2 w-10 rounded bg-slate-700/60"></div>
                                <div class="h-2 w-11 rounded bg-slate-700/60"></div>
                                <div class="h-2 w-8 rounded bg-slate-700/60"></div>
                            </div>
                            <!-- Mini Content -->
                            <div class="flex-1 pl-3 space-y-2">
                                <div class="flex items-center justify-between border-b border-cyan-500/20 pb-1.5">
                                    <div class="h-3 w-20 rounded bg-cyan-200"></div>
                                    <div class="h-4 w-12 rounded-full bg-cyan-500/20 border border-cyan-400/40"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <div class="h-7 rounded-lg bg-slate-800/80 border border-cyan-500/30 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-cyan-400"></div></div>
                                    <div class="h-7 rounded-lg bg-slate-800/80 border border-cyan-500/30 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-teal-400"></div></div>
                                    <div class="h-7 rounded-lg bg-slate-800/80 border border-cyan-500/30 p-1 shadow-sm"><div class="h-1.5 w-6 rounded bg-purple-400"></div></div>
                                </div>
                                <div class="h-14 rounded-lg bg-slate-800/60 border border-cyan-500/20 p-1.5 space-y-1">
                                    <div class="h-1.5 w-full rounded bg-slate-700/80"></div>
                                    <div class="h-1.5 w-full rounded bg-slate-700/80"></div>
                                    <div class="h-1.5 w-3/4 rounded bg-slate-700/80"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme Details -->
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-800 border border-cyan-200/60 dark:bg-cyan-950/40 dark:text-cyan-300">
                                Template 3 · Layered Translucent Cyber-Glass
                            </span>
                            <span class="text-xs font-mono text-slate-400">ID: glass</span>
                        </div>

                        <h4 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">Futuristic Glass Admin</h4>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            A next-generation spatial glassmorphism interface with subtle frosted navigation, translucent floating surfaces, ambient neon cyan glowing indicators, and luminous modern widgets.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] text-slate-600 dark:border-white/5 dark:text-slate-400">
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span>
                                Translucent Frosted Glass
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span>
                                Neon Cyan &amp; Teal Glows
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span>
                                Ambient Layered Lighting
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span>
                                Floating Metric Cards
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Template 4: Minimal Editorial Admin -->
                <div 
                    wire:click="selectTheme('editorial')"
                    class="group relative cursor-pointer overflow-hidden rounded-3xl border-2 transition-all duration-200 {{ $selectedTheme === 'editorial' ? 'border-neutral-900 bg-white ring-4 ring-neutral-900/10 shadow-xl dark:border-white dark:bg-gray-900' : 'border-slate-200/80 bg-white hover:border-slate-300 shadow-sm dark:border-white/10 dark:bg-gray-900' }}"
                >
                    @if($selectedTheme === 'editorial')
                        <div class="absolute right-4 top-4 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-black text-white shadow-md">
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                        </div>
                    @endif

                    <!-- Visual Preview Mockup: Minimal Editorial -->
                    <div class="h-48 border-b border-neutral-300 bg-neutral-950 p-4 relative overflow-hidden">
                        <div class="flex h-full w-full rounded bg-white p-2.5 border border-neutral-300 shadow-inner text-black">
                            <!-- Mini Sidebar -->
                            <div class="w-16 flex-shrink-0 bg-neutral-950 rounded-sm p-1.5 space-y-1.5 border-r border-neutral-800">
                                <div class="h-3 w-8 bg-white mb-2"></div>
                                <div class="h-2 w-full bg-white"></div>
                                <div class="h-2 w-10 bg-neutral-700"></div>
                                <div class="h-2 w-11 bg-neutral-700"></div>
                                <div class="h-2 w-8 bg-neutral-700"></div>
                            </div>
                            <!-- Mini Content -->
                            <div class="flex-1 pl-3 space-y-2">
                                <div class="flex items-center justify-between border-b border-neutral-200 pb-1.5">
                                    <div class="h-3 w-24 bg-black font-serif"></div>
                                    <div class="h-3 w-10 border border-black bg-white"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <div class="h-7 bg-white border border-black p-1"><div class="h-1.5 w-6 bg-black"></div></div>
                                    <div class="h-7 bg-white border border-neutral-300 p-1"><div class="h-1.5 w-6 bg-neutral-400"></div></div>
                                    <div class="h-7 bg-white border border-neutral-300 p-1"><div class="h-1.5 w-6 bg-rose-400"></div></div>
                                </div>
                                <div class="h-14 bg-white border border-neutral-300 p-1.5 space-y-1">
                                    <div class="h-1.5 w-full bg-neutral-100"></div>
                                    <div class="h-1.5 w-full bg-neutral-100"></div>
                                    <div class="h-1.5 w-3/4 bg-neutral-100"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme Details -->
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-900 border border-neutral-300 dark:bg-neutral-800 dark:text-neutral-200">
                                Template 4 · High-Fashion Editorial
                            </span>
                            <span class="text-xs font-mono text-slate-400">ID: editorial</span>
                        </div>

                        <h4 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">Minimal Editorial Admin</h4>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            A clean, high-fashion editorial design inspired by luxury print magazines. Spacious monochrome surfaces, bold serif headlines, razor-thin structured borders, and generous white space.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] text-slate-600 dark:border-white/5 dark:text-slate-400">
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                                Architectural Monochrome
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                                Editorial Serif Headlines
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                                Razor-Thin Grid Borders
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                                Spacious Clean Typography
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Official Core Fallback -->
        <div>
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Framework Core Fallback</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Original standard Filament 5 administrative design</p>
            </div>

            <!-- Option 5: Default Filament Theme -->
            <div 
                wire:click="selectTheme('default')"
                class="group relative cursor-pointer overflow-hidden rounded-3xl border-2 transition-all duration-200 {{ $selectedTheme === 'default' ? 'border-emerald-600 bg-white ring-4 ring-emerald-500/10 shadow-xl dark:border-emerald-500 dark:bg-gray-900' : 'border-slate-200/80 bg-white hover:border-slate-300 shadow-sm dark:border-white/10 dark:bg-gray-900' }}"
            >
                @if($selectedTheme === 'default')
                    <div class="absolute right-4 top-4 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-white shadow-md">
                        <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                    </div>
                @endif

                <div class="flex flex-col md:flex-row items-center">
                    <div class="w-full md:w-64 h-36 bg-slate-900 p-3 flex-shrink-0 flex items-center justify-center border-b md:border-b-0 md:border-r border-slate-800">
                        <div class="flex h-full w-full rounded bg-slate-950 p-2 border border-slate-800">
                            <div class="w-12 border-r border-slate-800 pr-1.5 space-y-1">
                                <div class="h-2 w-6 rounded bg-emerald-500 mb-1"></div>
                                <div class="h-1.5 w-full rounded bg-slate-700"></div>
                                <div class="h-1.5 w-8 rounded bg-slate-800"></div>
                            </div>
                            <div class="flex-1 pl-2 space-y-1.5">
                                <div class="h-2 w-14 rounded bg-slate-700"></div>
                                <div class="grid grid-cols-2 gap-1">
                                    <div class="h-5 rounded bg-slate-800 border border-slate-700"></div>
                                    <div class="h-5 rounded bg-slate-800 border border-slate-700"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 flex-1">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Original Standard Core
                            </span>
                            <span class="text-xs font-mono text-slate-400">ID: default</span>
                        </div>
                        <h4 class="mt-2 text-base font-bold text-slate-900 dark:text-white">Default Filament Theme</h4>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            The original unaltered Filament 5 interface with standard slate navigation, native Tailwind utilities, and traditional tabular lists as an official rollback option.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
