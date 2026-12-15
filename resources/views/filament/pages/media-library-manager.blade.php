<x-filament-panels::page>
    @php
        $data = $this->browserData;
        $subfolders = $data['subfolders'];
        $files = $data['files'];
        $breadcrumbs = $data['breadcrumbs'];
        $preview = $this->previewAsset;
    @endphp

    <div class="space-y-4">
        {{-- Recent 5 Folders & Recent 5 Files (User-based) --}}
        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
                    Recent Folders
                </div>
                <div class="flex flex-wrap gap-2">
                    @forelse ($this->recentFolders as $folderRow)
                        <button
                            type="button"
                            wire:click="openFolder(@js($folderRow->folder))"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200 hover:border-primary-500"
                        >
                            <x-filament::icon icon="heroicon-o-folder" class="size-3.5 text-amber-500" />
                            <span>{{ $folderRow->folder }}</span>
                            <span class="rounded bg-gray-200 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold">{{ $folderRow->file_count }}</span>
                        </button>
                    @empty
                        <span class="text-xs text-gray-400">No folders yet.</span>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
                    Recent Files
                </div>
                <div class="flex flex-wrap gap-2">
                    @forelse ($this->recentFiles as $rFile)
                        <button
                            type="button"
                            wire:click="openPreview({{ $rFile->id }})"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200 hover:border-primary-500"
                        >
                            <span class="truncate max-w-[160px]">{{ basename((string) $rFile->original_filename) }}</span>
                        </button>
                    @empty
                        <span class="text-xs text-gray-400">No files yet.</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- File Manager Toolbar --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                {{-- Breadcrumbs --}}
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium">
                    <button
                        type="button"
                        wire:click="openFolder('')"
                        class="rounded-md px-2.5 py-1 {{ $currentPath === '' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' }}"
                    >
                        All Media
                    </button>
                    @foreach ($breadcrumbs as $crumb)
                        <span class="text-gray-400">/</span>
                        <button
                            type="button"
                            wire:click="openFolder(@js($crumb['path']))"
                            class="rounded-md px-2.5 py-1 {{ $loop->last ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' }}"
                        >
                            {{ $crumb['label'] }}
                        </button>
                    @endforeach
                </div>

                {{-- Search, Filter & Grid/List Switcher --}}
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search filename or extension..."
                        class="rounded-lg border border-gray-200 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs focus:border-primary-500 focus:outline-none"
                    />

                    <select
                        wire:model.live="fileType"
                        class="rounded-lg border border-gray-200 dark:border-white/15 bg-white dark:bg-gray-950 px-3 py-1.5 text-xs focus:border-primary-500 focus:outline-none"
                    >
                        <option value="all">All Types</option>
                        <option value="image">All Images</option>
                        <option value="video">All Videos</option>
                        <option value="png">PNG (.png)</option>
                        <option value="jpeg">JPG / JPEG</option>
                        <option value="webp">WebP (.webp)</option>
                        <option value="mp4">MP4 (.mp4)</option>
                        <option value="webm">WebM (.webm)</option>
                    </select>

                    <div class="inline-flex rounded-lg border border-gray-200 dark:border-white/15 p-0.5 bg-gray-50 dark:bg-white/5">
                        <button
                            type="button"
                            wire:click="setViewMode('grid')"
                            class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $viewMode === 'grid' ? 'bg-[#1F4D1A] text-white shadow-2xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300' }}"
                        >
                            <x-filament::icon icon="heroicon-o-squares-2x2" class="size-3.5" />
                            Grid
                        </button>
                        <button
                            type="button"
                            wire:click="setViewMode('list')"
                            class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $viewMode === 'list' ? 'bg-[#1F4D1A] text-white shadow-2xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300' }}"
                        >
                            <x-filament::icon icon="heroicon-o-list-bullet" class="size-3.5" />
                            List
                        </button>
                    </div>
                </div>
            </div>

            {{-- Folders Grid --}}
            @if ($subfolders !== [])
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">
                        Folders ({{ count($subfolders) }})
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach ($subfolders as $folderPath => $count)
                            <div class="group flex items-center justify-between gap-2 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 p-3 hover:border-primary-500 transition">
                                <button
                                    type="button"
                                    wire:click="openFolder(@js($folderPath))"
                                    class="flex items-center gap-2.5 min-w-0 flex-1 text-left"
                                >
                                    <x-filament::icon icon="heroicon-s-folder" class="size-7 shrink-0 text-amber-500" />
                                    <div class="min-w-0">
                                        <div class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100">
                                            {{ basename($folderPath) }}
                                        </div>
                                        <div class="text-[11px] text-gray-500">{{ $count }} items</div>
                                    </div>
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteFolderByPath(@js($folderPath))"
                                    wire:confirm="Delete folder '{{ basename($folderPath) }}' and all {{ $count }} file(s) inside it?"
                                    title="Delete folder"
                                    class="opacity-70 hover:opacity-100 text-rose-600 p-1 rounded hover:bg-rose-50 dark:hover:bg-rose-950/40"
                                >
                                    <x-filament::icon icon="heroicon-m-trash" class="size-4" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Files (Grid or List View) --}}
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">
                    Files ({{ $files->count() }})
                </div>

                @if ($files->isEmpty())
                    <div class="rounded-xl border border-dashed border-gray-200 dark:border-white/10 p-8 text-center text-xs text-gray-400">
                        No files in this location.
                    </div>
                @elseif ($viewMode === 'grid')
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @foreach ($files as $file)
                            @php $url = ($file->media()->first()?->getUrl() ?? ''); @endphp
                            <div class="group rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-950 overflow-hidden flex flex-col">
                                <button
                                    type="button"
                                    wire:click="openPreview({{ $file->id }})"
                                    class="aspect-square bg-gray-100 dark:bg-white/5 flex items-center justify-center overflow-hidden"
                                >
                                    @if ($file->isImage() && $url)
                                        <img src="{{ $url }}" alt="{{ $file->title }}" class="h-full w-full object-cover group-hover:scale-105 transition" />
                                    @else
                                        <x-filament::icon icon="heroicon-o-film" class="size-10 text-gray-400" />
                                    @endif
                                </button>
                                <div class="p-2.5 space-y-1 flex-1 flex flex-col justify-between">
                                    <div>
                                        <div class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100" title="{{ $file->original_filename }}">
                                            {{ basename((string) $file->original_filename) }}
                                        </div>
                                        <div class="text-[11px] text-gray-500">
                                            {{ number_format(($file->file_size ?? 0) / 1024, 1).' KB' }} · {{ $file->mediables->count() }} linked
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between pt-1 border-t border-gray-100 dark:border-white/5">
                                        <a href="{{ $url }}" target="_blank" download class="text-[11px] font-medium text-primary-600 hover:underline">
                                            Download
                                        </a>
                                        <button
                                            type="button"
                                            wire:click="deleteAsset({{ $file->id }})"
                                            wire:confirm="Delete this file permanently?"
                                            class="text-[11px] font-medium text-rose-600 hover:underline"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 dark:bg-white/5 text-gray-500 uppercase text-[11px]">
                                <tr>
                                    <th class="px-3 py-2">Preview</th>
                                    <th class="px-3 py-2">File</th>
                                    <th class="px-3 py-2">Type / Size</th>
                                    <th class="px-3 py-2">Usage</th>
                                    <th class="px-3 py-2 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="">
                                @foreach ($files as $file)
                                    @php $url = ($file->media()->first()?->getUrl() ?? ''); @endphp
                                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/5">
                                        <td class="px-3 py-2">
                                            @if ($file->isImage() && $url)
                                                <img src="{{ $url }}" alt="{{ $file->title }}" class="size-10 rounded-lg object-cover" />
                                            @else
                                                <x-filament::icon icon="heroicon-o-film" class="size-8 text-gray-400" />
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="font-semibold text-gray-800 dark:text-gray-100">{{ basename((string) $file->original_filename) }}</div>
                                            <div class="text-[11px] text-gray-400">{{ $file->original_filename }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-gray-600 dark:text-gray-300">
                                            {{ $file->mime_type }} · {{ number_format(($file->file_size ?? 0) / 1024, 1).' KB' }}
                                        </td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                {{ $file->mediables->count() }} linked
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-right space-x-2">
                                            <button type="button" wire:click="openPreview({{ $file->id }})" class="text-primary-600 hover:underline">View</button>
                                            <a href="{{ $url }}" target="_blank" download class="text-gray-600 hover:underline">Download</a>
                                            <button type="button" wire:click="deleteAsset({{ $file->id }})" wire:confirm="Delete this file?" class="text-rose-600 hover:underline">Delete</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- File Preview Modal --}}
    @if ($preview)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" wire:click.self="closePreview">
            <div class="w-full max-w-2xl rounded-2xl bg-white dark:bg-gray-900 p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-bold text-gray-900 dark:text-white truncate">
                        {{ basename((string) $preview->original_filename) }}
                    </div>
                    <button type="button" wire:click="closePreview" class="text-gray-400 hover:text-gray-600 text-sm font-bold">✕</button>
                </div>
                <div class="max-h-[60vh] overflow-hidden rounded-xl bg-gray-100 dark:bg-white/5 flex items-center justify-center">
                    @if ($preview->isImage())
                        <img src="{{ ($preview->media()->first()?->getUrl() ?? '') }}" alt="{{ $preview->title }}" class="max-h-[55vh] object-contain" />
                    @else
                        <video src="{{ ($preview->media()->first()?->getUrl() ?? '') }}" controls class="max-h-[55vh] w-full"></video>
                    @endif
                </div>
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>{{ $preview->original_filename }} · {{ number_format(($preview->file_size ?? 0) / 1024, 1).' KB' }}</span>
                    <a href="{{ ($preview->media()->first()?->getUrl() ?? '') }}" download class="rounded-lg bg-gray-900 text-white px-3 py-1.5 font-semibold">Download</a>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
