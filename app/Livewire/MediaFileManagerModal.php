<?php

namespace App\Livewire;

use App\Models\MediaAsset;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class MediaFileManagerModal extends Component
{
    public bool $open = false;

    public string $currentPath = '';

    public string $search = '';

    #[On('open-media-file-manager')]
    public function openModal(): void
    {
        $this->open = true;
        $this->currentPath = '';
        $this->search = '';
    }

    public function closeModal(): void
    {
        $this->open = false;
    }

    public function openFolder(string $path): void
    {
        $this->currentPath = trim($path, '/');
    }

    public function selectAsset(int $assetId): void
    {
        $asset = MediaAsset::query()->find($assetId);
        if (! $asset) {
            return;
        }

        $this->dispatch('media-file-selected', [
            'id' => $asset->id,
            'path' => $asset->relativePublicPath() ?? '',
            'url' => $asset->media()->first()?->getUrl() ?? '',
        ]);

        $this->open = false;
    }

    #[Computed]
    public function browserData(): array
    {
        $prefix = $this->currentPath !== '' ? $this->currentPath.'/' : '';
        $prefixLen = strlen($prefix);

        $subfolders = [];
        $directIds = [];

        $rows = MediaAsset::query()
            ->where('mime_type', 'like', 'image/%')
            ->when($prefix !== '', fn ($q) => $q->where('original_filename', 'like', $prefix.'%'))
            ->when($this->search !== '', fn ($q) => $q->where('original_filename', 'like', '%'.$this->search.'%'))
            ->get(['id', 'original_filename']);

        foreach ($rows as $row) {
            $orig = ltrim(str_replace('\\', '/', (string) $row->original_filename), '/');
            if ($prefix !== '' && ! str_starts_with(strtolower($orig), strtolower($prefix))) {
                continue;
            }
            $rest = substr($orig, $prefixLen);
            if ($rest === '' || $rest === false) {
                continue;
            }
            if (str_contains($rest, '/') && $this->search === '') {
                $nextFolder = explode('/', $rest)[0];
                if ($nextFolder !== '') {
                    $key = $prefix.$nextFolder;
                    $subfolders[$key] = ($subfolders[$key] ?? 0) + 1;
                }
            } else {
                $directIds[] = $row->id;
            }
        }

        ksort($subfolders);

        $files = $directIds !== []
            ? MediaAsset::query()->whereIn('id', $directIds)->latest('id')->limit(36)->get()
            : collect();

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
            'files' => $files,
            'breadcrumbs' => $breadcrumbs,
        ];
    }

    public function render()
    {
        return view('livewire.media-file-manager-modal');
    }
}
