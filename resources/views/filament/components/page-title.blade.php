@php
    $currentRouteName = request()->route()?->getName() ?? '';
    $resourceSlug = str($currentRouteName)->after('filament.admin.resources.')->before('.')->toString();
    $pageSlug = str($currentRouteName)->after('filament.admin.pages.')->before('.')->toString();

    $activeNavigationGroup = null;
    $activeNavigationItem = null;

    foreach (\Filament\Facades\Filament::getNavigation() as $navigationGroup) {
        if (! $navigationGroup instanceof \Filament\Navigation\NavigationGroup) {
            continue;
        }

        $activeNavigationItem = collect($navigationGroup->getItems())
            ->first(fn ($navigationItem): bool => $navigationItem->isActive());

        if ($activeNavigationItem !== null) {
            $activeNavigationGroup = $navigationGroup;
            break;
        }
    }

    $activeNavigationItem ??= collect(\Filament\Facades\Filament::getNavigationItems())
        ->first(fn ($navigationItem): bool => $navigationItem->isActive());

    $pageTitle = $activeNavigationItem?->getLabel() ?? match (true) {
        str_starts_with($currentRouteName, 'filament.admin.resources.') => Illuminate\Support\Str::headline($resourceSlug),
        str_starts_with($currentRouteName, 'filament.admin.pages.') && $pageSlug === 'shop-dashboard' => 'Dashboard',
        str_starts_with($currentRouteName, 'filament.admin.pages.') => Illuminate\Support\Str::headline($pageSlug),
        default => 'Admin',
    };

    $navigationGroupLabel = $activeNavigationGroup?->getLabel();
@endphp

<nav class="ss-page-title" aria-label="Breadcrumb">
    <ol class="ss-page-title-list">
        @if ($navigationGroupLabel)
            <li class="ss-page-title-parent">{{ $navigationGroupLabel }}</li>
            <li class="ss-page-title-separator" aria-hidden="true">/</li>
        @endif
        <li class="ss-page-title-current" aria-current="page">{{ $pageTitle }}</li>
    </ol>
</nav>
