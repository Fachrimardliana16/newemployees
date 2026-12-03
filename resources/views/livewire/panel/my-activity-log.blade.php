<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Log Aktivitas Saya</h1>
        <p class="mt-1 text-sm text-slate-500">Riwayat perubahan data yang Anda lakukan di sistem.</p>
    </div>

    <x-panel.filter
        :active="filled($search) ? 1 : 0"
        :summary="'Menampilkan '.$logs->count().' dari '.$logs->total().' aktivitas'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <label class="panel-label" for="my-log-search">Cari</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <x-panel.icon name="search" class="h-5 w-5" />
            </span>
            <input id="my-log-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Deskripsi atau jenis data…">
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Log</th>
                        <th class="px-5 py-3 font-semibold">Deskripsi</th>
                        <th class="px-5 py-3 font-semibold">Subjek</th>
                        <th class="px-5 py-3 font-semibold">Event</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr wire:key="my-log-{{ $log->id }}" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->log_name ?: '—' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $log->description }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->subject_type ? class_basename($log->subject_type).'#'.$log->subject_id : '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->event ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
