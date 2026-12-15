<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($statuses as $integration)
            @php
                $status = strtolower($integration['status']);
                $statusColor = str_contains($status, 'missing')
                    ? 'danger'
                    : (str_contains($status, 'pending') || str_contains($status, 'demo')
                        ? 'warning'
                        : (str_contains($status, 'unverified') || str_contains($status, 'not tested')
                            ? 'info'
                            : 'success'));
                $statusIcon = match ($statusColor) {
                    'danger', 'warning' => 'heroicon-o-exclamation-triangle',
                    'info' => 'heroicon-o-information-circle',
                    default => 'heroicon-o-check-circle',
                };
            @endphp
            <x-filament::section :heading="$integration['area']" class="h-full">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-filament::badge :color="$statusColor">{{ $integration['status'] }}</x-filament::badge>
                    <x-filament::icon :icon="$statusIcon" class="size-5 text-emerald-600" />
                </div>
                <p class="mt-4 text-sm leading-6 text-slate-600">{{ $integration['detail'] }}</p>
            </x-filament::section>
        @endforeach
    </div>
    <x-filament::section heading="Credential handling" icon="heroicon-o-lock-closed">
        <p class="text-sm leading-6 text-slate-600">
            Provider passwords and API keys must be supplied through environment secrets or the deployment secret manager.
            They are not editable in Store Settings and are never returned by public content APIs.
        </p>
    </x-filament::section>
</x-filament-panels::page>
