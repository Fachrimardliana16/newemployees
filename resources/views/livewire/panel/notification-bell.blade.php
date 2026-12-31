<div
    class="relative"
    x-data
    @click.outside="$wire.set('open', false)"
    wire:poll.visible.60s
>
    <button
        type="button"
        wire:click="$toggle('open')"
        class="panel-btn-icon relative"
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
        <div class="panel-dropdown absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] origin-top-right animate-[panelSheetPopIn_180ms_cubic-bezier(0.16,1,0.3,1)]">
            <div class="panel-dropdown-header flex items-center justify-between">
                <p class="text-sm font-bold text-[var(--color-text-primary)]">Notifikasi</p>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="panel-action panel-action-primary px-2 py-1">
                        Tandai semua dibaca
                    </button>
                @endif
            </div>

            <div class="max-h-80 divide-y divide-[var(--color-border-subtle)] overflow-y-auto">
                @forelse ($notifications as $notification)
                    @php($data = $notification->data)
                    <button
                        type="button"
                        wire:click="openNotification('{{ $notification->id }}')"
                        @class([
                            'flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-[var(--color-dropdown-hover-bg)]',
                            'border-l-2 border-brand-600 bg-[var(--color-brand-soft-bg)]' => is_null($notification->read_at),
                        ])
                    >
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                            <x-panel.icon :name="$data['icon'] ?? 'bell'" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-[var(--color-text-primary)]">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            <span class="mt-0.5 block line-clamp-2 text-xs text-[var(--color-text-muted)]">{{ $data['body'] ?? '' }}</span>
                            <span class="mt-1 block text-[11px] text-[var(--color-text-muted)]">{{ $notification->created_at?->diffForHumans() }}</span>
                        </span>
                        @if (is_null($notification->read_at))
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-600"></span>
                        @endif
                    </button>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-[var(--color-text-muted)]">Belum ada notifikasi.</div>
                @endforelse
            </div>

            <div class="border-t border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-2">
                <a href="{{ \App\Support\PanelContext::route('notification-settings') }}" class="panel-dropdown-item">
                    <x-panel.icon name="cog" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                    Pengaturan notifikasi
                </a>
            </div>
        </div>
    @endif
</div>
