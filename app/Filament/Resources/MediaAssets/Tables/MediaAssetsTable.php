<?php

namespace App\Filament\Resources\MediaAssets\Tables;

use App\Models\MediaAsset;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class MediaAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query, $livewire): void {
                $path = trim((string) ($livewire->currentFolderPath ?? ''), '/');
                if ($path === '') {
                    // At root level, show only files without subfolders (so folders are browsed via File Manager above)
                    $query->where('original_filename', 'not like', '%/%');
                } else {
                    $prefix = $path.'/';
                    $query->where('original_filename', 'like', $prefix.'%')
                        ->where('original_filename', 'not like', $prefix.'%/%');
                }
            })
            ->contentGrid(fn ($livewire): ?array => ($livewire->viewMode ?? 'list') === 'tile'
                ? ['md' => 3, 'xl' => 4]
                : null)
            ->columns([
                TextColumn::make('preview')
                    ->label('Preview')
                    ->state(function (MediaAsset $record): string {
                        $url = $record->previewUrl();
                        if (! $url) {
                            return '<span class="text-xs text-slate-400">N/A</span>';
                        }
                        if ($record->isVideo()) {
                            return '<span class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-bold text-lime-400">VIDEO</span>';
                        }

                        return '<img src="'.e($url).'" alt="'.e($record->alt_text ?? $record->title).'" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;" />';
                    })
                    ->html(),

                TextColumn::make('title')
                    ->label('Title & File')
                    ->searchable(['title', 'alt_text', 'original_filename', 'file_hash'])
                    ->sortable()
                    ->description(fn (MediaAsset $record): string => $record->original_filename.($record->width ? " · {$record->width}×{$record->height}px" : '')),

                TextColumn::make('folder')
                    ->label('Folder')
                    ->badge()
                    ->sortable(),

                TextColumn::make('mime_type')
                    ->label('Type / Size')
                    ->formatStateUsing(fn (string $state, MediaAsset $record): string => $state.' · '.number_format($record->file_size / 1024, 1).' KB')
                    ->sortable(),

                TextColumn::make('file_hash')
                    ->label('SHA-256')
                    ->formatStateUsing(fn (string $state): string => substr($state, 0, 12).'…')
                    ->copyable()
                    ->copyMessage('Full SHA-256 hash copied')
                    ->tooltip(fn (MediaAsset $record): string => $record->file_hash),

                TextColumn::make('mediables_count')
                    ->label('Usage')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn (int $state): string => $state.' linked')
                    ->sortable(),

                TextColumn::make('uploader.name')
                    ->label('Uploaded By')
                    ->placeholder('System'),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime('M j, Y')
                    ->sortable(),
            ])
            ->groups([
                \Filament\Tables\Grouping\Group::make('folder')
                    ->label('Folder')
                    ->collapsible(),
            ])
            ->defaultGroup(fn ($livewire): ?string => ($livewire->viewMode ?? 'list') === 'tile' ? null : 'folder')
            ->collapsedGroupsByDefault()
            ->filters([
                SelectFilter::make('folder')
                    ->label('Folder')
                    ->options(fn (): array => MediaAsset::query()
                        ->whereNotNull('folder')
                        ->distinct()
                        ->orderBy('folder')
                        ->pluck('folder', 'folder')
                        ->all()),
                SelectFilter::make('type')
                    ->label('File Type')
                    ->options([
                        'image' => 'All Images',
                        'video' => 'All Videos',
                        'png' => 'PNG (.png)',
                        'jpeg' => 'JPG / JPEG (.jpg, .jpeg)',
                        'webp' => 'WebP (.webp)',
                        'mp4' => 'MP4 (.mp4)',
                        'webm' => 'WebM (.webm)',
                    ])
                    ->query(function ($query, array $data) {
                        $val = $data['value'] ?? null;
                        match ($val) {
                            'image' => $query->where('mime_type', 'like', 'image/%'),
                            'video' => $query->where('mime_type', 'like', 'video/%'),
                            'png' => $query->where('mime_type', 'image/png'),
                            'jpeg' => $query->where('mime_type', 'image/jpeg'),
                            'webp' => $query->where('mime_type', 'image/webp'),
                            'mp4' => $query->where('mime_type', 'video/mp4'),
                            'webm' => $query->where('mime_type', 'video/webm'),
                            default => null,
                        };
                    }),
                SelectFilter::make('uploaded_by')
                    ->label('Uploader')
                    ->options(fn (): array => User::query()->whereIn('role', ['admin', 'staff'])->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('safe_delete')
                    ->label('Delete')
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Delete Media Asset')
                    ->modalDescription(fn (MediaAsset $record): string => $record->activeAttachmentsCount() > 0
                        ? "Warning: This asset is currently attached to {$record->activeAttachmentsCount()} active product(s)/page(s)!"
                        : 'Are you sure you want to permanently delete this asset from storage?')
                    ->schema(fn (MediaAsset $record): array => $record->activeAttachmentsCount() > 0 ? [
                        Toggle::make('force_delete')
                            ->label('Force delete and detach from active products/pages')
                            ->default(false),
                    ] : [])
                    ->action(function (MediaAsset $record, array $data): void {
                        $inUse = $record->activeAttachmentsCount();
                        if ($inUse > 0 && empty($data['force_delete'])) {
                            Notification::make()
                                ->title('Deletion blocked — Asset is in active use')
                                ->body("'{$record->title}' is linked to {$inUse} active record(s). Enable Force Delete if you intend to detach and remove it.")
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()
                            ->title('Media asset deleted')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_safe_delete')
                        ->label('Delete Selected')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->schema([
                            Toggle::make('force_delete')
                                ->label('Force delete even if attached to active products/pages')
                                ->default(false),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $force = ! empty($data['force_delete']);
                            $deleted = 0;
                            $blocked = 0;

                            foreach ($records as $record) {
                                /** @var MediaAsset $record */
                                if ($record->activeAttachmentsCount() > 0 && ! $force) {
                                    $blocked++;

                                    continue;
                                }
                                $record->delete();
                                $deleted++;
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->title("Deleted {$deleted} asset(s)")
                                    ->success()
                                    ->send();
                            }

                            if ($blocked > 0) {
                                Notification::make()
                                    ->title("Skipped {$blocked} in-use asset(s)")
                                    ->body('Assets attached to active products/pages were protected. Re-run with Force Delete enabled to remove them.')
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }
}
