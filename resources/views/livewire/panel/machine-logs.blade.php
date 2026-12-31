<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Log Mesin Presensi</h1>
            <p class="mt-1 text-sm text-slate-500">Data absensi mentah dari mesin fingerprint/ADMS beserta deteksi duplikat dan ekspor laporan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="detectDuplicates" class="panel-btn-secondary text-xs">Deteksi Duplikat</button>
            <button type="button" wire:click="openReportModal" class="panel-btn-soft text-xs">Cetak / Export</button>
            @if ($canProcess)
                <button type="button" wire:click="autoProcessToday" wire:confirm="Proses otomatis seluruh log hari ini ke tabel kehadiran?" class="panel-btn-primary text-xs">Auto-Proses Hari Ini</button>
            @endif
            @if ($canDelete)
                <button type="button" wire:click="openCleanupModal" class="panel-btn-danger-soft text-xs">Bersihkan Log Lama</button>
            @endif
        </div>
    </div>

    @php
        $activeLogFilters = (filled($search) ? 1 : 0)
            + (filled($machineId) ? 1 : 0)
            + (filled($employeeId) ? 1 : 0)
            + (filled($fromDate) ? 1 : 0)
            + (filled($toDate) ? 1 : 0)
            + (filled($trashed) ? 1 : 0);
    @endphp

    <x-panel.filter
        :active="$activeLogFilters"
        :summary="'Menampilkan '.$logs->count().' dari '.$logs->total().' baris'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="panel-label" for="machine-log-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="machine-log-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nama pegawai, PIN, mesin, atau serial…">
                </div>
            </div>
            <div>
                <label class="panel-label">Mesin</label>
                <x-panel.search-select model="machineId" :options="$machines" :selected="$machineId" placeholder="Semua mesin" empty-label="Semua mesin" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Pegawai</label>
                <x-panel.search-select model="employeeId" :options="$employees" :selected="$employeeId" placeholder="Semua pegawai" empty-label="Semua pegawai" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Data Arsip</label>
                <x-panel.search-select model="trashed" :options="['with' => 'Aktif + Arsip', 'only' => 'Hanya Arsip']" :selected="$trashed" placeholder="Aktif saja" empty-label="Aktif saja" :searchable="false" allow-empty live />
            </div>
            <div>
                <label class="panel-label" for="ml-from">Dari Tanggal</label>
                <input id="ml-from" type="date" wire:model.live="fromDate" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="ml-to">Hingga Tanggal</label>
                <input id="ml-to" type="date" wire:model.live="toDate" class="panel-input">
            </div>
            <div class="flex items-end">
                <button type="button" wire:click="resetFilters" class="panel-action panel-action-primary px-2 py-2">Reset filter</button>
            </div>
        </div>
    </x-panel.filter>

    <x-panel.table-skeleton
        rows="7"
        cols="6"
        targets="perPage,search,machineId,employeeId,fromDate,toDate,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,machineId,employeeId,fromDate,toDate,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[960px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="timestamp" label="Waktu" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="machine" label="Mesin" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="employee" label="Pegawai" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="pin" label="PIN" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="type" label="Tipe" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $isDuplicate = in_array((int) $log->id, $duplicateIds, true);
                            $isTrashed = method_exists($log, 'trashed') && $log->trashed();
                            $typeStr = (string) $log->type;
                        @endphp
                        <tr wire:key="machine-log-{{ $log->id }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed, 'bg-amber-50/40' => $isDuplicate])>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600" data-label="Waktu">
                                {{ $log->timestamp?->translatedFormat('d M Y H:i:s') ?? '—' }}
                                @if ($isDuplicate)
                                    <span class="ml-1.5 panel-badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Duplikat</span>
                                @endif
                                @if ($isTrashed)
                                    <span class="ml-1.5 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Arsip</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Mesin">{{ $log->machine?->name ?? $log->serial_number ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Lokasi">{{ $log->machine?->officeLocation?->name ?? '—' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900" data-label="Pegawai">{{ $log->employee?->name ?? 'Tidak Terdaftar' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="PIN">{{ $log->pin ?: '—' }}</td>
                            <td class="px-5 py-3" data-label="Tipe">
                                <span @class([
                                    'panel-badge ring-1',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => $typeStr === '0',
                                    'bg-amber-50 text-amber-700 ring-amber-200' => $typeStr === '1',
                                    'bg-slate-100 text-slate-600 ring-slate-200' => ! in_array($typeStr, ['0', '1'], true),
                                ])>{{ \App\Livewire\Panel\MachineLogs::typeLabel($typeStr) }}</span>
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openView({{ $log->id }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restoreLog({{ $log->id }})" class="panel-action panel-action-success">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteLog({{ $log->id }})" wire:confirm="Hapus permanen log ini?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                        @endif
                                    @else
                                        @if ($canProcess)
                                            <button type="button" wire:click="processLogToAttendance({{ $log->id }})" class="panel-action panel-action-primary">Proses</button>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" wire:click="deleteLog({{ $log->id }})" wire:confirm="Pindahkan log ini ke arsip?" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada log mesin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </div>

    @if ($viewing)
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Detail Log Mesin</h3>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Waktu</dt><dd class="font-semibold text-slate-800">{{ $viewing->timestamp?->translatedFormat('d M Y H:i:s') }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Mesin / SN</dt><dd class="font-medium text-slate-800">{{ $viewing->machine?->name ?? '—' }} ({{ $viewing->serial_number ?: '—' }})</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Lokasi</dt><dd class="font-medium text-slate-800">{{ $viewing->machine?->officeLocation?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Pegawai / PIN</dt><dd class="font-medium text-slate-800">{{ $viewing->employee?->name ?? 'Tidak Terdaftar' }} ({{ $viewing->pin }})</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Tipe</dt><dd class="font-medium text-slate-800">{{ \App\Livewire\Panel\MachineLogs::typeLabel((string) $viewing->type) }}</dd></div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Raw Payload</dt>
                        <dd class="mt-1 rounded-xl bg-slate-50 p-3 font-mono text-xs text-slate-700 break-all">{{ $viewing->raw_payload ?: '—' }}</dd>
                    </div>
                </dl>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showCleanupModal)
        <div class="panel-modal-backdrop" wire:click.self="closeCleanupModal">
            <div class="panel-modal-sheet max-w-sm">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Bersihkan Log Lama</h3>
                    <button type="button" wire:click="closeCleanupModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="cleanupOldLogs" class="mt-4 space-y-4">
                    <p class="text-xs text-slate-500">Log yang lebih lama dari batas yang dipilih akan dihapus permanen untuk menghemat penyimpanan.</p>
                    <div>
                        <label class="panel-label" for="cl-months">Hapus Log Lebih Dari</label>
                        <select id="cl-months" wire:model="cleanupMonths" class="panel-input">
                            <option value="3">3 Bulan</option>
                            <option value="6">6 Bulan</option>
                            <option value="12">1 Tahun</option>
                            <option value="24">2 Tahun</option>
                        </select>
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeCleanupModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-danger">Hapus Permanen</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showReportModal)
        @php
            $logReportParams = array_filter([
                'from_date' => $reportFrom ?: null,
                'to_date' => $reportTo ?: null,
                'employee_id' => $reportEmployeeId ?: null,
                'attendance_machine_id' => $reportMachineId ?: null,
            ]);
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeReportModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Cetak & Export Log Absensi</h3>
                    <button type="button" wire:click="closeReportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="panel-label" for="lr-from">Dari Tanggal</label>
                            <input id="lr-from" type="date" wire:model.live="reportFrom" class="panel-input">
                        </div>
                        <div>
                            <label class="panel-label" for="lr-to">Sampai Tanggal</label>
                            <input id="lr-to" type="date" wire:model.live="reportTo" class="panel-input">
                        </div>
                    </div>
                    <div>
                        <label class="panel-label">Pegawai (Opsional)</label>
                        <x-panel.search-select model="reportEmployeeId" :options="$employees" :selected="$reportEmployeeId" placeholder="Semua pegawai" empty-label="Semua pegawai" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Mesin Absensi (Opsional)</label>
                        <x-panel.search-select model="reportMachineId" :options="$machines" :selected="$reportMachineId" placeholder="Semua mesin" empty-label="Semua mesin" allow-empty live />
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <a href="{{ route('attendance.summary.report', $logReportParams) }}" target="_blank" rel="noopener" class="panel-btn-secondary text-xs">Analisa (PDF)</a>
                    <a href="{{ route('attendance.logs.report.pdf', $logReportParams) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Rekap Log (PDF)</a>
                    <button type="button" wire:click="exportLogsExcel" class="panel-btn-primary text-xs">Export Excel</button>
                </div>
            </div>
        </div>
    @endif
</div>
