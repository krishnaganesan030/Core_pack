<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex justify-end">
            <x-filament::button wire:click="markAllAsRead" color="primary" outlined icon="heroicon-o-check">
                Mark all as read
            </x-filament::button>
        </div>

        @forelse ($this->getNotifications() as $notification)
            @php($data = $notification->data)
            <article @class(['rounded-xl border p-4 shadow-sm transition-colors', 'border-emerald-200 bg-emerald-50/60' => is_null($notification->read_at), 'border-slate-200 bg-white' => filled($notification->read_at)])>
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div class="flex min-w-0 items-start gap-3">
                        <span @class(['mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg', 'bg-emerald-100 text-emerald-700' => is_null($notification->read_at), 'bg-slate-100 text-slate-500' => filled($notification->read_at)]) aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-bell" class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-slate-900">{{ $data['title'] ?? 'Store notification' }}</p>
                                <x-filament::badge :color="is_null($notification->read_at) ? 'primary' : 'gray'">
                                    {{ is_null($notification->read_at) ? 'Unread' : 'Read' }}
                                </x-filament::badge>
                            </div>
                            @if (filled($data['body'] ?? null))
                                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $data['body'] }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    @if (is_null($notification->read_at))
                        <x-filament::button wire:click="markAsRead('{{ $notification->id }}')" size="sm" color="gray" class="shrink-0">
                            Mark read
                        </x-filament::button>
                    @endif
                </div>
            </article>
        @empty
            <x-filament::section class="text-center">
                <span class="mx-auto mb-3 flex size-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <x-filament::icon icon="heroicon-o-bell-slash" class="size-5" />
                </span>
                <h2 class="font-semibold text-slate-900">You’re all caught up</h2>
                <p class="mt-1 text-sm text-slate-600">Order and inventory alerts will appear here.</p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
