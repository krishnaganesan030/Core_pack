<div>
    @if ($open)
        @php($pData = $this->browserData)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" wire:click.self="closeModal">
            <div class="w-full max-w-2xl max-h-[80vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 p-5 space-y-3 shadow-xl">
                <div class="flex items-center justify-between shrink-0">
                    <span class="text-sm font-bold text-gray-900 dark:text-white">Choose from Media Library</span>
                    <button type="button" wire:click="closeModal" class="text-sm font-bold text-gray-400 hover:text-gray-600">✕</button>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-1 text-xs">
                        <button type="button" wire:click="openFolder('')" class="rounded px-2 py-0.5 {{ $currentPath === '' ? 'bg-[#1F4D1A] text-white font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">All Media</button>
                        @foreach ($pData['breadcrumbs'] as $crumb)
                            <span class="text-gray-400">/</span>
                            <button type="button" wire:click="openFolder(@js($crumb['path']))" class="rounded px-2 py-0.5 {{ $loop->last ? 'bg-[#1F4D1A] text-white font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">{{ $crumb['label'] }}</button>
                        @endforeach
                    </div>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search filename..."
                        class="rounded-lg border border-gray-200 dark:border-white/15 px-3 py-1.5 text-xs"
                    />
                </div>
                <div class="overflow-y-auto space-y-3 flex-1 pr-1">
                    @if ($pData['subfolders'] !== [])
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach ($pData['subfolders'] as $fPath => $fCount)
                                <button type="button" wire:click="openFolder(@js($fPath))" class="flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-left hover:border-[#1F4D1A]">
                                    <x-filament::icon icon="heroicon-s-folder" class="size-5 text-amber-500 shrink-0" />
                                    <span class="truncate text-xs font-semibold text-gray-800">{{ basename($fPath) }}</span>
                                    <span class="ml-auto text-[10px] text-gray-500">{{ $fCount }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                        @foreach ($pData['files'] as $pAsset)
                            @php($pUrl = $pAsset->media()->first()?->getUrl() ?? '')
                            <button
                                type="button"
                                wire:click="selectAsset({{ $pAsset->id }})"
                                class="rounded-xl border border-gray-200 dark:border-white/10 p-1.5 hover:border-[#1F4D1A] transition text-left"
                            >
                                <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden mb-1">
                                    @if ($pUrl)
                                        <img src="{{ $pUrl }}" alt="{{ $pAsset->title }}" class="h-full w-full object-cover" />
                                    @endif
                                </div>
                                <div class="truncate text-[10px] font-medium text-gray-700 dark:text-gray-200">{{ basename((string) $pAsset->original_filename) }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
