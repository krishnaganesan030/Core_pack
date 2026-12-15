@php
    $record = $getRecord();
    $formatter = app(\App\Filament\Support\ActivityLogFormatter::class);
    $changes = $formatter->changes($record);
    $timeline = $formatter->timelineForRecord($record);
    $actionLabel = $record->action ? \Illuminate\Support\Str::headline($record->action) : 'Activity';
    $actionTone = $formatter->actionTone((string) $record->action);
    $subjectLabel = $formatter->subjectLabel($record);
    $actorName = $record->user?->name ?? 'System';
    $changedAt = $record->created_at?->format('M j, Y g:i A') ?? '—';
@endphp

<div class="space-y-5">
    {{-- Header summary strip --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::badge :color="$actionTone">
                    {{ $actionLabel }}
                </x-filament::badge>
                <span class="text-sm font-semibold text-slate-900">{{ $subjectLabel }}</span>
            </div>
            <p class="text-xs text-slate-500">
                Changed by <span class="font-medium text-slate-700">{{ $actorName }}</span>
                <span class="mx-1.5 text-slate-300">•</span>
                <span>{{ $changedAt }}</span>
            </p>
        </div>
    </div>

    {{-- Selected Event Changes --}}
    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-4 py-3">
            <h4 class="text-sm font-semibold text-slate-900">What changed</h4>
        </div>

        @if ($changes === [])
            <div class="px-4 py-5 text-sm text-slate-500">
                Only internal system metadata or timestamps were updated in this event.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($changes as $change)
                    <div class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            {{ $change['label'] }}
                        </span>

                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            @if ($change['type'] === 'changed')
                                <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 line-through">
                                    {{ $change['previous'] ?? '—' }}
                                </span>
                                <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4 text-slate-400" />
                                <span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                    {{ $change['new'] ?? '—' }}
                                </span>
                            @elseif ($change['type'] === 'removed')
                                <span class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 line-through">
                                    {{ $change['previous'] ?? '—' }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                    {{ $change['new'] ?? '—' }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Record Timeline --}}
    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <h4 class="text-sm font-semibold text-slate-900">Change timeline</h4>
            <span class="text-xs text-slate-500">{{ count($timeline) }} {{ \Illuminate\Support\Str::plural('event', count($timeline)) }}</span>
        </div>

        <div class="px-4 py-4">
            <ol class="relative ms-3 space-y-5 border-s border-slate-200">
                @foreach ($timeline as $entry)
                    @php
                        $dotClasses = $entry['is_current']
                            ? 'bg-emerald-600 ring-4 ring-emerald-100'
                            : match ($entry['tone']) {
                                'success' => 'bg-emerald-500 ring-4 ring-emerald-50',
                                'danger' => 'bg-rose-500 ring-4 ring-rose-50',
                                default => 'bg-slate-400 ring-4 ring-slate-100',
                            };
                    @endphp
                    <li class="ms-5">
                        <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full {{ $dotClasses }}"></span>

                        <div class="rounded-lg border p-3 {{ $entry['is_current'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-100 bg-slate-50/50' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900">{{ $entry['action_label'] }}</span>
                                    @if ($entry['is_current'])
                                        <x-filament::badge color="primary" size="sm">Selected</x-filament::badge>
                                    @endif
                                </div>
                                <span class="text-xs text-slate-500" title="{{ $entry['when'] }}">
                                    {{ $entry['when'] }}
                                </span>
                            </div>

                            <p class="mt-0.5 text-xs text-slate-500">
                                By {{ $entry['actor'] }}@if ($entry['relative'] !== '') • {{ $entry['relative'] }}@endif
                            </p>

                            @if ($entry['changes'] !== [])
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach (array_slice($entry['changes'], 0, 5) as $item)
                                        <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs text-slate-700">
                                            <span class="font-medium text-slate-500">{{ $item['label'] }}:</span>
                                            @if ($item['type'] === 'changed')
                                                <span class="text-slate-400 line-through">{{ $item['previous'] ?? '—' }}</span>
                                                <span aria-hidden="true">→</span>
                                                <span class="font-semibold text-slate-900">{{ $item['new'] ?? '—' }}</span>
                                            @elseif ($item['type'] === 'removed')
                                                <span class="text-rose-600 line-through">{{ $item['previous'] ?? '—' }}</span>
                                            @else
                                                <span class="font-semibold text-slate-900">{{ $item['new'] ?? '—' }}</span>
                                            @endif
                                        </span>
                                    @endforeach
                                    @if (count($entry['changes']) > 5)
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-500">
                                            +{{ count($entry['changes']) - 5 }} more
                                        </span>
                                    @endif
                                </div>
                            @else
                                <p class="mt-2 text-xs italic text-slate-400">System timestamp update</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
