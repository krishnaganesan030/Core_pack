@php
    $activeTheme = \App\Services\AdminThemeService::getCurrentTheme();
    $ribbonGradientId = 'ss-emerald-ribbon-' . \Illuminate\Support\Str::uuid();
@endphp

@if($activeTheme === 'shestyle' || $activeTheme === 'luxury')
    <div class="ss-sidebar-brand-wrap flex items-center gap-2.5">
        <div class="ss-sidebar-bow-icon flex-shrink-0">
            <svg viewBox="0 0 54 42" fill="none" xmlns="http://www.w3.org/2000/svg" width="36" height="28">
                <defs>
                    <linearGradient id="{{ $ribbonGradientId }}" class="ss-ribbon-gradient" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#A3E635"/>
                        <stop offset="50%" stop-color="#4ADE80"/>
                        <stop offset="100%" stop-color="#1F4D1A"/>
                    </linearGradient>
                </defs>
                <path d="M27 20 C18 10 7 12 11 22 C14 29 27 21 27 21 Z" fill="none" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M27 20 C36 10 47 12 43 22 C40 29 27 21 27 21 Z" fill="none" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="27" cy="20.5" r="3.2" fill="url(#{{ $ribbonGradientId }})"/>
                <path d="M25 23 C22 30 18 36 12 39" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M29 23 C32 30 36 36 42 39" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="ss-sidebar-brand-text flex flex-col">
            <span class="ss-brand-title font-sans text-white text-base font-bold leading-tight tracking-tight">Accessories</span>
            <span class="ss-brand-subtitle text-[10px] text-lime-400 tracking-widest uppercase font-semibold">Studio Admin</span>
        </div>
    </div>
@elseif($activeTheme === 'saas')
    <div class="flex items-center gap-2">
        <div class="flex h-7 w-7 items-center justify-center rounded-md bg-emerald-600 text-white font-bold text-xs shadow-sm">
            ⚡
        </div>
        <div class="flex flex-col">
            <span class="text-xs font-bold tracking-tight text-white font-sans">Accessories</span>
            <span class="text-[9px] text-emerald-300 font-mono uppercase tracking-wider">Ops Platform</span>
        </div>
    </div>
@elseif($activeTheme === 'glass')
    <div class="flex items-center gap-2">
        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-cyan-950/80 text-cyan-300 border border-cyan-500/40 shadow-[0_0_10px_rgba(6,182,212,0.4)] text-xs font-mono font-bold">
            ⌘
        </div>
        <div class="flex flex-col">
            <span class="text-xs font-mono font-bold tracking-wider text-cyan-300">ACCESSORIES</span>
            <span class="text-[9px] text-slate-400 font-mono tracking-widest">COMMAND 01</span>
        </div>
    </div>
@elseif($activeTheme === 'editorial')
    <div class="flex items-center gap-2">
        <div class="flex h-7 w-7 items-center justify-center border border-white bg-black text-white font-serif font-bold text-sm">
            A
        </div>
        <div class="flex flex-col">
            <span class="text-xs font-serif font-bold tracking-widest text-white uppercase">ACCESSORIES</span>
            <span class="text-[9px] text-neutral-400 font-mono tracking-widest uppercase">DISPATCH</span>
        </div>
    </div>
@else
    <div class="ss-sidebar-brand-wrap flex items-center gap-2.5">
        <div class="ss-sidebar-bow-icon flex-shrink-0">
            <svg viewBox="0 0 54 42" fill="none" xmlns="http://www.w3.org/2000/svg" width="36" height="28">
                <defs>
                    <linearGradient id="{{ $ribbonGradientId }}" class="ss-ribbon-gradient" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#FDE047"/>
                        <stop offset="50%" stop-color="#F59E0B"/>
                        <stop offset="100%" stop-color="#D97706"/>
                    </linearGradient>
                </defs>
                <path d="M27 20 C18 10 7 12 11 22 C14 29 27 21 27 21 Z" fill="none" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M27 20 C36 10 47 12 43 22 C40 29 27 21 27 21 Z" fill="none" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="27" cy="20.5" r="3.2" fill="url(#{{ $ribbonGradientId }})"/>
                <path d="M25 23 C22 30 18 36 12 39" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M29 23 C32 30 36 36 42 39" stroke="url(#{{ $ribbonGradientId }})" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="ss-sidebar-brand-text flex flex-col">
            <span class="ss-brand-title font-serif italic text-white text-base font-bold leading-tight">Accessories</span>
            <span class="ss-brand-subtitle text-[10px] text-amber-400 tracking-widest uppercase font-semibold">Atelier Studio</span>
        </div>
    </div>
@endif
