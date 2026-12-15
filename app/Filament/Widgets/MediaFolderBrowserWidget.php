<?php

namespace App\Filament\Widgets;

use App\Models\MediaAsset;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class MediaFolderBrowserWidget extends Widget
{
    protected string $view = 'filament.widgets.media-folder-browser';

    protected int|string|array $columnSpan = 'full';

    public string $currentPath = '';

    #[On('media-folder-changed')]
    public function setCurrentPath(string $path): void
    {
        $this->currentPath = trim($path, '/');
    }

    public function openFolder(string $path): void
    {
        $this->currentPath = trim($path, '/');
        $this->dispatch('media-folder-selected', path: $this->currentPath);
    }

    public function getViewData(): array
    {
        $prefix = $this->currentPath !== '' ? $this->currentPath.'/' : '';
        $prefixLen = strlen($prefix);

        $subfolders = [];
        $directFileCount = 0;

        $rows = MediaAsset::query()
            ->when($prefix !== '', fn ($q) => $q->where('original_filename', 'like', $prefix.'%'))
            ->pluck('original_filename');

        foreach ($rows as $orig) {
            $orig = ltrim(str_replace('\\', '/', (string) $orig), '/');
            if ($prefix !== '' && ! str_starts_with(strtolower($orig), strtolower($prefix))) {
                continue;
            }

            $rest = substr($orig, $prefixLen);
            if ($rest === '' || $rest === false) {
                continue;
            }

            if (str_contains($rest, '/')) {
                $nextFolder = explode('/', $rest)[0];
                if ($nextFolder !== '') {
                    $key = $prefix.$nextFolder;
                    $subfolders[$key] = ($subfolders[$key] ?? 0) + 1;
                }
            } else {
                $directFileCount++;
            }
        }

        ksort($subfolders);

        $breadcrumbs = [];
        if ($this->currentPath !== '') {
            $acc = '';
            foreach (explode('/', $this->currentPath) as $seg) {
                $acc = $acc === '' ? $seg : $acc.'/'.$seg;
                $breadcrumbs[] = ['label' => $seg, 'path' => $acc];
            }
        }

        return [
            'subfolders' => $subfolders,
            'directFileCount' => $directFileCount,
            'breadcrumbs' => $breadcrumbs,
        ];
    }
}
