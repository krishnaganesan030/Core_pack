@php
    $targetField = $fieldName ?? 'cover_image_path';
    $existingPath = $get($targetField);
    $existingUrl = is_string($existingPath) && $existingPath !== ''
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($existingPath)
        : '';
@endphp

<div
    x-data="{ selectedPreviewUrl: @js($existingUrl), targetField: @js($targetField) }"
    x-on:media-file-selected.window="
        const payload = Array.isArray($event.detail) ? $event.detail[0] : $event.detail;
        selectedPreviewUrl = payload?.url || '';
        if (payload?.path) {
            $wire.set('data.' + targetField, [payload.path]);
        }
    "
    class="space-y-2"
>
    <template x-if="selectedPreviewUrl">
        <div class="relative flex h-40 w-full items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50 p-2">
            <img :src="selectedPreviewUrl" class="max-h-full max-w-full object-contain rounded-lg" />
            <button
                type="button"
                x-on:click="selectedPreviewUrl = ''; $wire.set('data.' + targetField, null);"
                title="Remove"
                class="absolute top-2 right-2 rounded-full bg-white/90 px-1.5 py-0.5 text-xs font-bold text-rose-600 shadow hover:bg-white"
            >
                ✕
            </button>
        </div>
    </template>

    <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-white/15 p-5 text-center space-y-1.5 bg-gray-50/40 dark:bg-white/5">
        <div class="flex justify-center">
            <x-filament::icon icon="heroicon-o-photo" class="size-7 text-gray-400" />
        </div>
        <div>
            <button
                type="button"
                x-on:click="Livewire.dispatch('open-media-file-manager')"
                class="text-xs font-semibold text-amber-700 hover:underline"
            >
                Choose media
            </button>
        </div>
        <div class="text-[11px] text-gray-400">or</div>
        <div>
            <button
                type="button"
                x-on:click="
                    const fileInput = $el.closest('.fi-section-content, .fi-fo-component-ctn')?.querySelector('input[type=file]');
                    if (fileInput) fileInput.click();
                "
                class="text-xs font-semibold text-amber-700 hover:underline"
            >
                Upload from device
            </button>
        </div>
    </div>

    @livewire('media-file-manager-modal')
</div>
