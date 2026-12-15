<?php

namespace App\Filament\Widgets;

use App\Models\MediaAsset;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class RecentMediaSummaryWidget extends Widget
{
    protected string $view = 'filament.widgets.recent-media-summary';

    protected int|string|array $columnSpan = 'full';

    public function getViewData(): array
    {
        $userId = Auth::id();

        $recentFolders = MediaAsset::query()
            ->when($userId, fn ($q) => $q->where('uploaded_by', $userId))
            ->whereNotNull('folder')
            ->selectRaw('folder, MAX(created_at) as last_uploaded_at, COUNT(*) as file_count')
            ->groupBy('folder')
            ->orderByDesc('last_uploaded_at')
            ->limit(5)
            ->get();

        $recentFiles = MediaAsset::query()
            ->when($userId, fn ($q) => $q->where('uploaded_by', $userId))
            ->latest('created_at')
            ->limit(5)
            ->get();

        return [
            'recentFolders' => $recentFolders,
            'recentFiles' => $recentFiles,
        ];
    }
}
