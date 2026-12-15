<?php

namespace App\Filament\Forms\Components;

use App\Models\MediaAsset;
use App\Services\MediaDeduplicationService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MediaLibraryPicker
{
    /**
     * Reusable Filament v5 Media Library Picker supporting both existing library selection (Tab A)
     * and validated + deduplicated direct upload into MediaAsset (Tab B).
     *
     * @param  'id'|'path'  $valueMode  Store MediaAsset ID(s) or relative public storage path(s)
     */
    public static function make(
        string $name,
        string $label = 'Media Asset',
        bool $multiple = false,
        string $folder = 'general',
        string $valueMode = 'id'
    ): Select {
        return Select::make($name)
            ->label($label)
            ->multiple($multiple)
            ->searchable()
            ->preload()
            ->allowHtml()
            ->options(fn (): array => static::formatOptions($valueMode))
            ->getSearchResultsUsing(fn (string $search): array => static::formatOptions($valueMode, $search))
            ->suffixAction(
                Action::make($name.'_media_library_modal')
                    ->label('Media Library')
                    ->icon('heroicon-o-photo')
                    ->modalHeading('Centralized Media Library')
                    ->modalWidth('3xl')
                    ->schema([
                        Tabs::make('media_picker_tabs')->tabs([
                            Tab::make('Tab A: Pick Existing Asset')
                                ->icon('heroicon-o-rectangle-stack')
                                ->schema([
                                    Select::make('picked_asset')
                                        ->label('Search Media Library (Title, Alt Text, or SHA-256 Hash)')
                                        ->multiple($multiple)
                                        ->searchable()
                                        ->allowHtml()
                                        ->options(fn (): array => static::formatOptions($valueMode))
                                        ->getSearchResultsUsing(fn (string $search): array => static::formatOptions($valueMode, $search)),
                                ]),
                            Tab::make('Tab B: Upload New Asset')
                                ->icon('heroicon-o-arrow-up-tray')
                                ->schema([
                                    Group::make([
                                        FileUpload::make('new_upload')
                                            ->label('Upload Image or Video')
                                            ->disk('local')
                                            ->directory('temp-picker-uploads')
                                            ->preserveFilenames(),
                                        TextInput::make('upload_title')
                                            ->label('Asset Title (Optional)')
                                            ->maxLength(255),
                                        TextInput::make('upload_alt_text')
                                            ->label('Alt Text (Optional)')
                                            ->maxLength(255),
                                    ]),
                                ]),
                        ]),
                    ])
                    ->action(function (array $data, Set $set, Select $component) use ($name, $multiple, $folder, $valueMode): void {
                        $uploadedRel = $data['new_upload'] ?? null;
                        if (is_array($uploadedRel)) {
                            $uploadedRel = reset($uploadedRel) ?: null;
                        }

                        if (! empty($uploadedRel) && Storage::disk('local')->exists($uploadedRel)) {
                            $fullTempPath = Storage::disk('local')->path($uploadedRel);
                            try {
                                $result = app(MediaDeduplicationService::class)->ingestFile(
                                    $fullTempPath,
                                    basename($fullTempPath),
                                    [
                                        'title' => $data['upload_title'] ?? null,
                                        'alt_text' => $data['upload_alt_text'] ?? null,
                                        'folder' => $folder,
                                        'uploaded_by' => Auth::id(),
                                    ]
                                );

                                $asset = $result['asset'];
                                $val = $valueMode === 'path' ? $asset->relativePublicPath() : $asset->id;

                                if ($multiple) {
                                    $existing = (array) ($component->getState() ?? []);
                                    $set($name, array_values(array_unique(array_filter(array_merge($existing, [$val])))));
                                } else {
                                    $set($name, $val);
                                }

                                Notification::make()
                                    ->title($result['status'] === 'REUSED_EXISTING' ? 'Existing identical asset reused' : 'Asset uploaded to Media Library')
                                    ->body($asset->title)
                                    ->success()
                                    ->send();
                            } finally {
                                Storage::disk('local')->delete($uploadedRel);
                            }

                            return;
                        }

                        if (! empty($data['picked_asset'])) {
                            $set($name, $data['picked_asset']);
                        }
                    })
            );
    }

    /** @return array<int|string, string> */
    private static function formatOptions(string $valueMode = 'id', ?string $search = null): array
    {
        $query = MediaAsset::query()
            ->with('media')
            ->latest('id')
            ->limit(50);

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('title', 'like', $term)
                    ->orWhere('alt_text', 'like', $term)
                    ->orWhere('original_filename', 'like', $term)
                    ->orWhere('file_hash', 'like', $term);
            });
        }

        $options = [];
        foreach ($query->get() as $asset) {
            $key = $valueMode === 'path' ? ($asset->relativePublicPath() ?? (string) $asset->id) : $asset->id;
            $thumb = $asset->previewUrl();
            $imgTag = $thumb && $asset->isImage()
                ? '<img src="'.e($thumb).'" style="width:28px;height:28px;object-fit:cover;border-radius:4px;display:inline-block;vertical-align:middle;margin-right:8px;" />'
                : '';
            $sizeKb = round($asset->file_size / 1024, 1);
            $options[$key] = $imgTag.'<span>'.e($asset->title).' <small style="color:#64748b;">('.e($asset->folder).' · '.$sizeKb.' KB)</small></span>';
        }

        return $options;
    }
}
