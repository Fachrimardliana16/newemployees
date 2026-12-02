<div
    class="relative"
    x-data
    @click.outside="$wire.set('open', false)"
    wire:poll.30s
>
    <button
        type="button"
        wire:click="$toggle('open')"
        class="relative rounded-xl border border-slate-200 bg-white p-2 text-slate-600 transition hover:bg-slate-50"
        aria-label="Notifikasi"
    >
        <x-panel.icon name="bell" class="h-5 w-5" />
        @if ($unreadCount > 0)
            <span class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <div class="absolute right-0 z-50 mt-2 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <p class="text-sm font-bold text-slate-900">Notifikasi</p>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="text-xs font-semibold text-brand-700 hover:text-brand-800">
                        Tandai semua dibaca
                    </button>
                @endif
            </div>

            <div class="max-h-80 overflow-y-auto">
                @forelse ($notifications as $notification)
                    @php($data = $notification->data)
                    <button
                        type="button"
                        wire:click="openNotification('{{ $notification->id }}')"
                        @class([
                            'flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50',
                            'bg-brand-50/60' => is_null($notification->read_at),
                        ])
                    >
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-panel.icon :name="$data['icon'] ?? 'bell'" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            <span class="mt-0.5 block line-clamp-2 text-xs text-slate-500">{{ $data['body'] ?? '' }}</span>
                            <span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                        </span>
                        @if (is_null($notification->read_at))
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-600"></span>
                        @endif
                    </button>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-slate-400">Belum ada notifikasi.</div>
                @endforelse
            </div>

            <div class="border-t border-slate-100 p-2">
                <a href="{{ \App\Support\PanelContext::route('notification-settings') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    <x-panel.icon name="cog" class="h-4 w-4" />
                    Pengaturan notifikasi
                </a>
            </div>
        </div>
    @endif
</div>
