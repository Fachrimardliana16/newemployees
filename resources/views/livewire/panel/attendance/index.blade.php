<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Absensi</h1>
        <p class="mt-1 text-sm text-slate-500">Rekap kehadiran pegawai berdasarkan rentang tanggal.</p>
    </div>

    @php($activeAttendanceFilters = (filled($search) ? 1 : 0) + (filled($state) ? 1 : 0) + (filled($status) ? 1 : 0))

    <x-panel.filter
        :active="$activeAttendanceFilters"
        :summary="'Menampilkan '.$records->count().' dari '.$records->total().' catatan'"
    >
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div>
                <label class="panel-label" for="att-from">Dari tanggal</label>
                <input id="att-from" type="date" wire:model.live="startDate" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="att-to">Sampai tanggal</label>
                <input id="att-to" type="date" wire:model.live="endDate" class="panel-input">
            </div>
            <div class="xl:col-span-2">
                <label class="panel-label" for="att-search">Cari pegawai</label>
                <input id="att-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama atau PIN">
            </div>
            <div>
                <label class="panel-label">Jenis</label>
                <x-panel.search-select
                    model="state"
                    :options="[
                        'check_in' => 'Masuk',
                        'check_out' => 'Keluar',
                        'ot_in' => 'Lembur masuk',
                        'ot_out' => 'Lembur keluar',
                        'dl_in' => 'Dinas luar (berangkat)',
                        'dl_out' => 'Dinas luar (kembali)',
                        'in' => 'Masuk (data lama)',
                        'out' => 'Keluar (data lama)',
                    ]"
                    :selected="$state"
                    placeholder="Semua"
                    empty-label="Semua"
                    search-placeholder="Cari jenis…"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select
                    model="status"
                    :options="['on_time' => 'Tepat waktu', 'late' => 'Terlambat', 'early_out' => 'Pulang cepat', 'early' => 'Pulang cepat (data lama)']"
                    :selected="$status"
                    placeholder="Semua"
                    empty-label="Semua"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-slate-500">
            <span><strong class="text-slate-900">{{ number_format($totalInRange, 0, ',', '.') }}</strong> catatan</span>
            <span>·</span>
            <span><strong class="text-slate-900">{{ number_format($uniqueEmployees, 0, ',', '.') }}</strong> pegawai</span>
            <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:text-brand-800">Reset</button>
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Jenis</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3" data-label="Pegawai">
                                <p class="font-semibold text-slate-900">{{ $record->employee_name }}</p>
                                <p class="text-xs text-slate-500">PIN {{ $record->pin ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Waktu">
                                {{ $record->attendance_time?->translatedFormat('d M Y') }}
                                <span class="font-semibold text-slate-900">{{ $record->attendance_time?->format('H:i') }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jenis">{{ \App\Support\PanelFormat::attendanceState($record->state) }}</td>
                            <td class="px-5 py-3" data-label="Status"><x-panel.status-badge type="attendance" :status="$record->attendance_status" /></td>
                            <td class="max-w-[220px] truncate px-5 py-3 text-slate-600" data-label="Lokasi">{{ $record->location_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada catatan absensi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
        @endif
    </div>
</div>
