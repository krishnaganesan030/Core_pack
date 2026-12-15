<x-filament-widgets::widget>
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium">
                <button
                    type="button"
                    wire:click="openFolder('')"
                    class="rounded-md px-2 py-1 {{ $currentPath === '' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' }}"
                >
                    All Folders
                </button>
                @foreach ($breadcrumbs as $crumb)
                    <span class="text-gray-400">/</span>
                    <button
                        type="button"
                        wire:click="openFolder(@js($crumb['path']))"
                        class="rounded-md px-2 py-1 {{ $loop->last ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' }}"
                    >
                        {{ $crumb['label'] }}
                    </button>
                @endforeach
            </div>
            <div class="text-xs text-gray-500">
                {{ count($subfolders) }} folder(s) · {{ $directFileCount }} direct file(s)
            </div>
        </div>

        @if ($subfolders !== [])
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                @foreach ($subfolders as $folderPath => $count)
                    <button
                        type="button"
                        wire:click="openFolder(@js($folderPath))"
                        class="flex items-center justify-between gap-2 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 px-3 py-2.5 text-left hover:border-primary-500 hover:bg-primary-50/40 dark:hover:bg-primary-500/10 transition"
                    >
                        <div class="flex items-center gap-2 min-w-0">
                            <x-filament::icon icon="heroicon-o-folder" class="size-5 shrink-0 text-amber-500" />
                            <span class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100">
                                {{ basename($folderPath) }}
                            </span>
                        </div>
                        <span class="shrink-0 rounded-full bg-gray-200 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-gray-700 dark:text-gray-200">
                            {{ $count }}
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
