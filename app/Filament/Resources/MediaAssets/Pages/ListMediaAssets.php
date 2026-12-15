<?php

namespace App\Filament\Resources\MediaAssets\Pages;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\MediaDeduplicationService;
use App\Services\ZipSafeExtractorService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

class ListMediaAssets extends Page
{
    protected static string $resource = MediaAssetResource::class;

    protected string $view = 'filament.pages.media-library-manager';

    protected static ?string $title = 'Media Library';

    #[Url]
    public string $viewMode = 'grid';

    #[Url]
    public string $currentPath = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $fileType = 'all';

    public ?int $previewAssetId = null;

    public function openFolder(string $path): void
    {
        $this->currentPath = trim($path, '/');
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['grid', 'list'], true) ? $mode : 'grid';
    }

    public function openPreview(int $id): void
    {
        $this->previewAssetId = $id;
    }

    public function closePreview(): void
    {
        $this->previewAssetId = null;
    }

    public function deleteAsset(int $id): void
    {
        $asset = MediaAsset::query()->find($id);
        if (! $asset) {
            return;
        }

        $asset->mediables()->delete();
        $asset->delete();

        if ($this->previewAssetId === $id) {
            $this->previewAssetId = null;
        }

        Notification::make()
            ->title('File deleted')
            ->success()
            ->send();
    }

    public function deleteFolderByPath(string $folderPath): void
    {
        $folderPath = trim($folderPath, '/');
        if ($folderPath === '') {
            return;
        }

        $assets = MediaAsset::query()
            ->where('original_filename', 'like', $folderPath.'/%')
            ->orWhere('folder', $folderPath)
            ->get();

        $deleted = 0;
        foreach ($assets as $asset) {
            $asset->mediables()->delete();
            $asset->delete();
            $deleted++;
        }

        if ($this->currentPath === $folderPath || str_starts_with($this->currentPath, $folderPath.'/')) {
            $this->currentPath = '';
        }

        Notification::make()
            ->title('Folder deleted')
            ->body("Deleted {$deleted} file(s) from '{$folderPath}'.")
            ->success()
            ->send();
    }

    #[Computed]
    public function recentFolders()
    {
        $userId = Auth::id();

        return MediaAsset::query()
            ->when($userId, fn ($q) => $q->where('uploaded_by', $userId))
            ->whereNotNull('folder')
            ->where('folder', '!=', '')
            ->selectRaw('folder, MAX(created_at) as last_uploaded_at, COUNT(*) as file_count')
            ->groupBy('folder')
            ->orderByDesc('last_uploaded_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentFiles()
    {
        $userId = Auth::id();

        return MediaAsset::query()
            ->when($userId, fn ($q) => $q->where('uploaded_by', $userId))
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function browserData(): array
    {
        $prefix = $this->currentPath !== '' ? $this->currentPath.'/' : '';
        $prefixLen = strlen($prefix);

        $subfolders = [];
        $directIds = [];

        $query = MediaAsset::query()
            ->when($prefix !== '', fn ($q) => $q->where('original_filename', 'like', $prefix.'%'))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('original_filename', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('mime_type', 'like', $term);
                });
            })
            ->when($this->fileType !== 'all', function ($q): void {
                match ($this->fileType) {
                    'image' => $q->where('mime_type', 'like', 'image/%'),
                    'video' => $q->where('mime_type', 'like', 'video/%'),
                    'png' => $q->where('mime_type', 'image/png'),
                    'jpeg' => $q->where('mime_type', 'image/jpeg'),
                    'webp' => $q->where('mime_type', 'image/webp'),
                    'mp4' => $q->where('mime_type', 'video/mp4'),
                    'webm' => $q->where('mime_type', 'video/webm'),
                    default => null,
                };
            });

        $rows = $query->get(['id', 'original_filename']);

        foreach ($rows as $row) {
            $orig = ltrim(str_replace('\\', '/', (string) $row->original_filename), '/');
            if ($prefix !== '' && ! str_starts_with(strtolower($orig), strtolower($prefix))) {
                continue;
            }

            $rest = substr($orig, $prefixLen);
            if ($rest === '' || $rest === false) {
                continue;
            }

            if (str_contains($rest, '/') && $this->search === '' && $this->fileType === 'all') {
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
            ? MediaAsset::query()->with(['uploader', 'mediables'])->whereIn('id', $directIds)->latest('id')->get()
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

    #[Computed]
    public function previewAsset(): ?MediaAsset
    {
        return $this->previewAssetId ? MediaAsset::query()->with('mediables')->find($this->previewAssetId) : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload_media')
                ->label('Upload Media')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->modalHeading('Upload to Media Library')
                ->modalDescription('Images (max 20 MB), Videos (max 200 MB), or ZIP folders (max 1 GB). Same name + case + extension triggers duplicate alert.')
                ->modalWidth('2xl')
                ->schema([
                    FileUpload::make('files')
                        ->label('Select Image / Video / ZIP Files')
                        ->multiple()
                        ->disk('local')
                        ->directory('temp-media-uploads')
                        ->preserveFilenames()
                        ->maxSize(1048576)
                        ->acceptedFileTypes([
                            'image/*',
                            'video/*',
                            'application/zip',
                            'application/x-zip-compressed',
                            'multipart/x-zip',
                        ])
                        ->required(),
                ])
                ->action(function (array $data, MediaDeduplicationService $deduplicator, ZipSafeExtractorService $zipExtractor): void {
                    $uploadedPaths = (array) ($data['files'] ?? []);
                    $created = 0;
                    $reused = 0;
                    $replaced = 0;
                    $errors = [];
                    $reportDetails = [];

                    foreach ($uploadedPaths as $relPath) {
                        if (! is_string($relPath) || ! Storage::disk('local')->exists($relPath)) {
                            continue;
                        }

                        $fullPath = Storage::disk('local')->path($relPath);
                        $isZip = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) === 'zip';

                        if ($isZip) {
                            $tempDir = storage_path('app/temp-media-uploads/zip_'.uniqid());
                            try {
                                $extracted = $zipExtractor->extract($fullPath, $tempDir);
                                $seenPaths = [];
                                foreach ($extracted as $normalizedKey => $extractedPath) {
                                    if (isset($seenPaths[$extractedPath])) {
                                        continue;
                                    }
                                    $seenPaths[$extractedPath] = true;

                                    try {
                                        $topFolder = str_contains($normalizedKey, '/')
                                            ? trim(explode('/', $normalizedKey)[0])
                                            : pathinfo($fullPath, PATHINFO_FILENAME);

                                        $result = $deduplicator->ingestFile(
                                            $extractedPath,
                                            $normalizedKey,
                                            [
                                                'title' => basename($extractedPath),
                                                'folder' => $topFolder !== '' ? $topFolder : '',
                                                'uploaded_by' => Auth::id(),
                                            ]
                                        );

                                        match ($result['status']) {
                                            'REUSED_EXISTING' => $reused++,
                                            'REPLACED_EXISTING' => $replaced++,
                                            default => $created++,
                                        };

                                        $reportDetails[] = match ($result['status']) {
                                            'REUSED_EXISTING' => "DUPLICATE (SKIPPED): {$normalizedKey} — Already exists in Media Library (same name, case, and extension).",
                                            'REPLACED_EXISTING' => "REPLACED: {$normalizedKey} — Replaced existing file.",
                                            default => "CREATED: {$normalizedKey} — Uploaded successfully.",
                                        };

                                        $this->autoLinkAssetToMatchingProduct($result['asset']);
                                    } catch (ValidationException $e) {
                                        $msg = implode('; ', collect($e->errors())->flatten()->all());
                                        $errors[] = basename($extractedPath).': '.$msg;
                                        $reportDetails[] = "FAILED: {$normalizedKey} — {$msg}";
                                    }
                                }
                            } catch (ValidationException $e) {
                                $errors[] = basename($fullPath).': '.implode('; ', collect($e->errors())->flatten()->all());
                            } finally {
                                $zipExtractor->cleanup($tempDir);
                                Storage::disk('local')->delete($relPath);
                            }

                            continue;
                        }

                        // Single/loose file upload: keep at root (folder = '', NOT 'general')
                        try {
                            $result = $deduplicator->ingestFile(
                                $fullPath,
                                basename($fullPath),
                                [
                                    'title' => basename($fullPath),
                                    'folder' => '',
                                    'uploaded_by' => Auth::id(),
                                ]
                            );

                            match ($result['status']) {
                                'REUSED_EXISTING' => $reused++,
                                'REPLACED_EXISTING' => $replaced++,
                                default => $created++,
                            };

                            $fname = basename($fullPath);
                            $reportDetails[] = match ($result['status']) {
                                'REUSED_EXISTING' => "DUPLICATE (SKIPPED): {$fname} — Already exists in Media Library (same name, case, and extension).",
                                'REPLACED_EXISTING' => "REPLACED: {$fname} — Replaced existing file.",
                                default => "CREATED: {$fname} — Uploaded successfully.",
                            };

                            $this->autoLinkAssetToMatchingProduct($result['asset']);
                        } catch (ValidationException $e) {
                            $msg = implode('; ', collect($e->errors())->flatten()->all());
                            $errors[] = basename($fullPath).': '.$msg;
                            $reportDetails[] = 'FAILED: '.basename($fullPath)." — {$msg}";
                        } finally {
                            Storage::disk('local')->delete($relPath);
                        }
                    }

                    $reportLines = [
                        'Media Upload Report - '.now()->toDateTimeString(),
                        "Created: {$created} | Duplicate Skipped: {$reused} | Replaced: {$replaced} | Failed: ".count($errors),
                        str_repeat('-', 70),
                        ...$reportDetails,
                    ];
                    $reportFilename = 'media-upload-report-'.now()->format('Ymd-His').'.txt';
                    Storage::disk('local')->put('media-upload-reports/'.$reportFilename, implode("\n", $reportLines));

                    if ($created === 0 && $replaced === 0 && $reused > 0) {
                        Notification::make()
                            ->title('Duplicate Alert: Already exists in Media Library')
                            ->body("{$reused} file(s) with the exact same name, case, and extension already exist and were skipped.")
                            ->warning()
                            ->actions([
                                Action::make('download_report')
                                    ->label('Download Report')
                                    ->url(route('media-upload-report.download', ['filename' => $reportFilename]), shouldOpenInNewTab: true),
                            ])
                            ->persistent()
                            ->send();
                    } elseif ($created > 0 || $reused > 0 || $replaced > 0) {
                        Notification::make()
                            ->title('Media upload completed')
                            ->body("Created: {$created} · Duplicate skipped: {$reused} · Replaced: {$replaced} · Failed: ".count($errors))
                            ->success()
                            ->actions([
                                Action::make('download_report')
                                    ->label('Download Report')
                                    ->url(route('media-upload-report.download', ['filename' => $reportFilename]), shouldOpenInNewTab: true),
                            ])
                            ->persistent()
                            ->send();
                    }

                    if ($errors !== []) {
                        Notification::make()
                            ->title('Some files failed validation')
                            ->body(implode("\n", array_slice($errors, 0, 5)))
                            ->danger()
                            ->actions([
                                Action::make('download_error_report')
                                    ->label('Download Error Report')
                                    ->url(route('media-upload-report.download', ['filename' => $reportFilename]), shouldOpenInNewTab: true),
                            ])
                            ->persistent()
                            ->send();
                    }

                    unset($this->browserData, $this->recentFolders, $this->recentFiles);
                }),
        ];
    }

    private function autoLinkAssetToMatchingProduct(MediaAsset $asset): void
    {
        $orig = str_replace('\\', '/', (string) $asset->original_filename);
        $segments = array_values(array_filter(explode('/', $orig), fn (string $s): bool => $s !== ''));
        if (count($segments) < 2) {
            return;
        }

        $folderSlug = Str::slug($segments[count($segments) - 2]);
        if ($folderSlug === '') {
            return;
        }

        $product = Product::query()
            ->whereRaw('LOWER(sku) = ?', [$folderSlug])
            ->first();

        if (! $product && count($segments) >= 3) {
            $catSlug = Str::slug($segments[count($segments) - 3]);
            $sub = $segments[count($segments) - 2];
            $num = preg_replace('/^sku[-_]?/i', '', $sub);
            if ($catSlug !== '' && $num !== '') {
                $combinedSku = 'sku-'.$catSlug.'-'.Str::slug($num);
                $product = Product::query()
                    ->whereRaw('LOWER(sku) = ?', [$combinedSku])
                    ->first();
            }
        }

        if (! $product) {
            return;
        }

        $relPath = $asset->relativePublicPath();
        if (! $relPath || ! $asset->isImage()) {
            return;
        }

        $filename = pathinfo($orig, PATHINFO_FILENAME);
        $isPrimary = $filename === '1'
            || ! ProductImage::query()->where('product_id', $product->id)->where('is_primary', true)->exists();

        $product->attachMediaAsset($asset, $isPrimary ? 'primary_image' : 'gallery', 0, replaceCollection: false);

        ProductImage::query()->firstOrCreate(
            ['product_id' => $product->id, 'path' => $relPath],
            [
                'alt_text' => (string) $product->name,
                'sort_order' => is_numeric($filename) ? (int) $filename : 0,
                'is_primary' => $isPrimary,
            ]
        );
    }
}
