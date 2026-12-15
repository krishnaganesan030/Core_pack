<x-filament-widgets::widget>
    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
                Recent 5 Folders (Your Uploads)
            </div>
            @if ($recentFolders->isEmpty())
                <div class="text-xs text-gray-400">No folders uploaded yet.</div>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($recentFolders as $folderRow)
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200">
                            <span>{{ $folderRow->folder }}</span>
                            <span class="rounded bg-gray-200 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold">{{ $folderRow->file_count }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
                Recent 5 Files (Your Uploads)
            </div>
            @if ($recentFiles->isEmpty())
                <div class="text-xs text-gray-400">No files uploaded yet.</div>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($recentFiles as $file)
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200">
                            <span class="truncate max-w-[160px]" title="{{ $file->original_filename }}">{{ basename((string) $file->original_filename) }}</span>
                            <span class="text-[10px] text-gray-400">{{ $file->folder }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
