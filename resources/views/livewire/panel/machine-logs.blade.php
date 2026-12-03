<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Log Mesin Presensi</h1>
            <p class="mt-1 text-sm text-slate-500">Data absensi mentah dari mesin fingerprint/ADMS. Log yang sah otomatis tersinkron ke kehadiran saat diterima, tanpa proses manual.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="panel-btn-secondary px-3 py-2 text-xs">
                    <x-panel.icon name="printer" class="h-4 w-4" />
                    Cetak
                    <x-panel.icon name="chevron-down" class="h-3.5 w-3.5 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                </button>

                <div x-show="open" x-cloak x-transition class="absolute right-0 z-40 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                    <button type="button" wire:click="openReport" x-on:click="open = false" class="flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left hover:bg-slate-50">
                        <x-panel.icon name="printer" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <span>
                            <span class="block text-sm font-semibold text-slate-700">Cetak Laporan</span>
                            <span class="block text-xs text-slate-400">Analisa atau rekap log</span>
                        </span>
                    </button>
                    <button type="button" wire:click="openLogPrint" x-on:click="open = false" class="flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left hover:bg-slate-50">
                        <x-panel.icon name="document-text" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <span>
                            <span class="block text-sm font-semibold text-slate-700">Cetak Log</span>
                            <span class="block text-xs text-slate-400">Data mentah mesin</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="panel-btn-secondary px-3 py-2 text-xs">
                    <x-panel.icon name="cog" class="h-4 w-4" />
                    Pengaturan
                    <x-panel.icon name="chevron-down" class="h-3.5 w-3.5 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                </button>

                <div x-show="open" x-cloak x-transition class="absolute right-0 z-40 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                    <button type="button" wire:click="detectDuplicates" x-on:click="open = false" class="flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left hover:bg-slate-50">
                        <x-panel.icon name="search" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <span>
                            <span class="block text-sm font-semibold text-slate-700">Deteksi Duplikat</span>
                            <span class="block text-xs text-slate-400">Analisis log 7 hari terakhir</span>
                        </span>
                    </button>
                    @if ($canDelete)
                        <div class="my-1 border-t border-slate-100"></div>
                        <button type="button" wire:click="openCleanup" x-on:click="open = false" class="flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left text-rose-700 hover:bg-rose-50">
                            <x-panel.icon name="trash" class="mt-0.5 h-4 w-4 shrink-0" />
                            <span>
                                <span class="block text-sm font-semibold">Bersihkan Log Lama</span>
                                <span class="block text-xs text-rose-500">Hapus log lama permanen</span>
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-panel.filter
        :active="filled($search) + filled($machineId) + filled($employeeId) + filled($dateFrom) + filled($dateTo) + filled($trashed)"
        :summary="'Menampilkan '.$logs->count().' dari '.$logs->total().' baris'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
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
                <x-panel.search-select
                    model="machineId"
                    :options="$machines->all()"
                    :selected="$machineId"
                    placeholder="Semua mesin"
                    empty-label="Semua mesin"
                    search-placeholder="Cari mesin…"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Pegawai</label>
                <x-panel.search-select
                    model="employeeId"
                    :options="$employees->all()"
                    :selected="$employeeId"
                    placeholder="Semua pegawai"
                    empty-label="Semua pegawai"
                    search-placeholder="Cari pegawai…"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Dari tanggal</label>
                <input type="date" wire:model.live="dateFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Sampai tanggal</label>
                <input type="date" wire:model.live="dateTo" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Data terhapus</label>
                <select wire:model.live="trashed" class="panel-input">
                    <option value="">Tidak termasuk</option>
                    <option value="with">Termasuk terhapus</option>
                    <option value="only">Hanya terhapus</option>
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} log dipilih</span>
            <button type="button" wire:click="markSelectedDuplicates" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white">Tandai duplikat</button>
            <button type="button" wire:click="exportSelected" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white">Export Excel</button>
            @if ($canDelete)
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkDelete" wire:confirm="Hapus log terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus</button>
                @endif
                @if ($trashed !== '')
                    <button type="button" wire:click="bulkRestore" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan</button>
                @endif
                @if ($trashed === 'only' || $trashed === 'with')
                    <button type="button" wire:click="bulkForceDelete" wire:confirm="Hapus permanen log terpilih?" class="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-semibold text-white">Hapus permanen</button>
                @endif
            @endif
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[1040px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Mesin</th>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">PIN</th>
                        <th class="px-5 py-3 font-semibold">Tipe</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $isTrashed = method_exists($log, 'trashed') && $log->trashed();
                            $typeLabel = match ((string) $log->type) {
                                '0' => 'Masuk',
                                '1' => 'Keluar',
                                '2' => 'Break Out',
                                '3' => 'Break In',
                                '4' => 'Overtime In',
                                '5' => 'Overtime Out',
                                default => 'Type '.$log->type,
                            };
                            $typeTone = match ((string) $log->type) {
                                '0' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                '1' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                default => 'bg-slate-100 text-slate-600 ring-slate-200',
                            };
                        @endphp
                        <tr wire:key="machine-log-{{ $log->id }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $log->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600" data-label="Waktu">
                                {{ $log->timestamp?->translatedFormat('d M Y') }}
                                <span class="font-semibold text-slate-900">{{ $log->timestamp?->format('H:i:s') }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Mesin">{{ $log->machine?->name ?? $log->serial_number ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Lokasi">{{ $log->machine?->officeLocation?->name ?? '—' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900" data-label="Pegawai">
                                {{ $log->employee?->name ?? 'Tidak Terdaftar' }}
                                @if ($isTrashed)
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">Terhapus</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="PIN">{{ $log->pin ?: '—' }}</td>
                            <td class="px-5 py-3" data-label="Tipe">
                                <span class="panel-badge {{ $typeTone }} ring-1">{{ $typeLabel }}</span>
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    <x-panel.action-button icon="eye" label="Lihat detail" wire:click="openDetail({{ $log->id }})" />
                                    @if ($canDelete)
                                        @if ($isTrashed)
                                            <x-panel.action-button icon="arrow-path" label="Pulihkan" tone="emerald" wire:click="restoreRecord({{ $log->id }})" />
                                            <x-panel.action-button icon="trash" label="Hapus permanen" tone="rose" wire:click="forceDeleteRecord({{ $log->id }})" wire:confirm="Hapus permanen log ini?" />
                                        @else
                                            <x-panel.action-button icon="trash" label="Hapus" tone="rose" wire:click="deleteRecord({{ $log->id }})" wire:confirm="Hapus log ini?" />
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada log mesin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </div>

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Log Mesin</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $detail->timestamp?->translatedFormat('l, d F Y H:i:s') }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Mesin</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->machine?->name ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Serial</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->serial_number ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Lokasi</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->machine?->officeLocation?->name ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pegawai</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->employee?->name ?? 'Tidak Terdaftar' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">PIN</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->pin ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tipe</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->type ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Raw Payload</dt><dd class="mt-1 whitespace-pre-wrap break-words rounded-xl bg-slate-50 p-3 font-mono text-xs text-slate-600">{{ $detail->raw_payload ?: '—' }}</dd></div>
                </dl>
                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeDetail" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showCleanup)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Bersihkan Log Lama</h3>
                <p class="mt-1 text-sm text-slate-500">Log yang lebih lama dari periode ini akan dihapus permanen untuk menghemat penyimpanan.</p>
                <form wire:submit="cleanupOld" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Hapus log lebih dari</label>
                        <select wire:model="cleanupForm.months" class="panel-input">
                            <option value="3">3 Bulan</option>
                            <option value="6">6 Bulan</option>
                            <option value="12">1 Tahun</option>
                            <option value="24">2 Tahun</option>
                        </select>
                        @error('cleanupForm.months') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeCleanup" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:confirm="Hapus permanen log lama? Tindakan ini tidak dapat dibatalkan.">Hapus Log</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showLogPrint)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Cetak Log Mentah</h3>
                <p class="mt-1 text-sm text-slate-500">Cetak data log mentah dari mesin. Persempit filter untuk menghindari data terlalu besar.</p>

                <form method="get" action="{{ route('attendance.logs.report.pdf') }}" target="_blank" class="mt-5 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="panel-label">Dari tanggal</label>
                            <input type="date" name="from_date" wire:model="logPrintForm.from_date" class="panel-input" required>
                        </div>
                        <div>
                            <label class="panel-label">Sampai tanggal</label>
                            <input type="date" name="to_date" wire:model="logPrintForm.to_date" class="panel-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="panel-label">Pegawai <span class="font-normal text-slate-400">(opsional)</span></label>
                        <x-panel.multi-select
                            model="logPrintForm.employee_ids"
                            :options="$employees->all()"
                            :selected="$logPrintForm['employee_ids'] ?? []"
                            placeholder="Semua pegawai"
                            search-placeholder="Cari pegawai…"
                            name="employee_id[]"
                        />
                        <p class="mt-1 text-xs text-slate-400">Centang pegawai yang ingin dicetak. Kosongkan untuk semua pegawai.</p>
                    </div>

                    <div>
                        <label class="panel-label">Mesin</label>
                        <x-panel.search-select
                            model="logPrintForm.attendance_machine_id"
                            :options="$machines->all()"
                            :selected="$logPrintForm['attendance_machine_id'] ?? ''"
                            placeholder="Semua mesin"
                            empty-label="Semua mesin"
                            search-placeholder="Cari mesin…"
                            name="attendance_machine_id"
                            allow-empty
                            live
                        />
                    </div>

                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                        Cetak dibatasi maksimal 5.000 baris. Jika data lebih banyak, persempit rentang tanggal, pegawai, atau mesin.
                    </p>

                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4">
                        <button type="button" wire:click="closeLogPrint" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">
                            <x-panel.icon name="printer" class="h-4 w-4" />
                            Cetak Log
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showReport)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Cetak / Export Laporan</h3>
                <form wire:submit="runReport" class="mt-5 space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="panel-label">Dari tanggal</label>
                            <input type="date" wire:model="reportForm.from_date" class="panel-input">
                            @error('reportForm.from_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="panel-label">Sampai tanggal</label>
                            <input type="date" wire:model="reportForm.to_date" class="panel-input">
                            @error('reportForm.to_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="panel-label">Pegawai <span class="font-normal text-slate-400">(opsional)</span></label>
                        <x-panel.multi-select
                            model="reportForm.employee_ids"
                            :options="$employees->all()"
                            :selected="$reportForm['employee_ids'] ?? []"
                            placeholder="Semua pegawai"
                            search-placeholder="Cari pegawai…"
                        />
                        <p class="mt-1 text-xs text-slate-400">Centang pegawai yang ingin dicetak. Kosongkan untuk semua pegawai.</p>
                    </div>

                    <div>
                        <label class="panel-label">Mesin</label>
                        <x-panel.search-select
                            model="reportForm.attendance_machine_id"
                            :options="$machines->all()"
                            :selected="$reportForm['attendance_machine_id'] ?? ''"
                            placeholder="Semua mesin"
                            empty-label="Semua mesin"
                            search-placeholder="Cari mesin…"
                            allow-empty
                            live
                        />
                    </div>

                    <div>
                        <label class="panel-label">Jenis Laporan</label>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="reportForm.report_type" value="summary_pdf" class="peer sr-only">
                                <span class="flex h-full flex-col gap-1 rounded-xl border border-slate-200 px-3 py-3 text-xs text-slate-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800">
                                    <span class="font-bold">Analisa Kehadiran</span>
                                    <span class="text-[11px] text-slate-500">PDF persentase</span>
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="reportForm.report_type" value="log_pdf" class="peer sr-only">
                                <span class="flex h-full flex-col gap-1 rounded-xl border border-slate-200 px-3 py-3 text-xs text-slate-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800">
                                    <span class="font-bold">Rekap Log PDF</span>
                                    <span class="text-[11px] text-slate-500">Dengan kop</span>
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="reportForm.report_type" value="log_excel" class="peer sr-only">
                                <span class="flex h-full flex-col gap-1 rounded-xl border border-slate-200 px-3 py-3 text-xs text-slate-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800">
                                    <span class="font-bold">Rekap Excel</span>
                                    <span class="text-[11px] text-slate-500">Data mentah</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4">
                        <button type="button" wire:click="closeReport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Cetak / Export</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('open-url', (event) => {
                const url = typeof event === 'string' ? event : (event.url ?? event.detail?.url);
                if (url) window.open(url, '_blank');
            });
        });
    </script>
</div>
