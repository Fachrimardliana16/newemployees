<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Log Mesin Presensi</h1>
        <p class="mt-1 text-sm text-slate-500">Data absensi mentah yang dikirim mesin fingerprint/ADMS.</p>
    </div>

    <x-panel.filter
        :active="filled($search) ? 1 : 0"
        :summary="'Menampilkan '.$logs->count().' dari '.$logs->total().' baris'"
    >
        <label class="panel-label" for="machine-log-search">Cari</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <x-panel.icon name="search" class="h-5 w-5" />
            </span>
            <input id="machine-log-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nama pegawai, PIN, mesin, atau serial…">
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[860px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Mesin</th>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">PIN</th>
                        <th class="px-5 py-3 font-semibold">Tipe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr wire:key="machine-log-{{ $log->id }}" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600" data-label="Waktu">{{ $log->timestamp?->translatedFormat('d M Y H:i:s') ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Mesin">{{ $log->machine?->name ?? $log->serial_number ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Lokasi">{{ $log->machine?->officeLocation?->name ?? '—' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900" data-label="Pegawai">{{ $log->employee?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="PIN">{{ $log->pin ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tipe">{{ $log->type ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada log mesin.</td>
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
