<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Absensi</h1>
            <p class="mt-1 text-sm text-slate-500">Rekap kehadiran pegawai, input bypass manual, sinkronisasi nama, dan cetak laporan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="openReportModal('detail')" class="panel-btn-secondary text-xs">Cetak Laporan</button>
            <button type="button" wire:click="openReportModal('summary')" class="panel-btn-soft text-xs">Analisa Kehadiran (PDF)</button>
            @if ($canCreate)
                <button type="button" wire:click="syncUnknownNames" wire:confirm="Cocokkan ulang nama 'Unknown' berdasarkan PIN pegawai?" class="panel-btn-secondary text-xs">Sinkronkan Nama</button>
                <button type="button" wire:click="openManualModal" class="panel-btn-primary">+ Input Absensi Manual</button>
            @endif
        </div>
    </div>

    @php
        $activeAttendanceFilters = (filled($search) ? 1 : 0)
            + (filled($state) ? 1 : 0)
            + (filled($status) ? 1 : 0)
            + (filled($withinRadius) ? 1 : 0)
            + (filled($officeLocationId) ? 1 : 0)
            + (filled($trashed) ? 1 : 0);
    @endphp

    <x-panel.filter
        :active="$activeAttendanceFilters"
        :summary="'Menampilkan '.$records->count().' dari '.$records->total().' catatan'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="panel-label" for="att-from">Dari tanggal</label>
                <input id="att-from" type="date" wire:model.live="startDate" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="att-to">Sampai tanggal</label>
                <input id="att-to" type="date" wire:model.live="endDate" class="panel-input">
            </div>
            <div class="md:col-span-2">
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
            <div>
                <label class="panel-label">Lokasi Kantor</label>
                <x-panel.search-select
                    model="officeLocationId"
                    :options="$officeLocations"
                    :selected="$officeLocationId"
                    placeholder="Semua lokasi"
                    empty-label="Semua lokasi"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Dalam Radius</label>
                <x-panel.search-select
                    model="withinRadius"
                    :options="['1' => 'Ya (Dalam Radius)', '0' => 'Tidak (Di Luar Radius)']"
                    :selected="$withinRadius"
                    placeholder="Semua"
                    empty-label="Semua"
                    :searchable="false"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Data Arsip</label>
                <x-panel.search-select
                    model="trashed"
                    :options="['with' => 'Aktif + Arsip', 'only' => 'Hanya Arsip']"
                    :selected="$trashed"
                    placeholder="Aktif saja"
                    empty-label="Aktif saja"
                    :searchable="false"
                    allow-empty
                    live
                />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-slate-500">
            <span><strong class="text-slate-900">{{ number_format($totalInRange, 0, ',', '.') }}</strong> catatan</span>
            <span>·</span>
            <span><strong class="text-slate-900">{{ number_format($uniqueEmployees, 0, ',', '.') }}</strong> pegawai</span>
            <button type="button" wire:click="resetFilters" class="panel-action panel-action-primary px-2 py-1">Reset</button>
        </div>
    </x-panel.filter>

    @if ($canDelete)
        <div class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2 text-slate-600">
                <span class="font-semibold text-slate-900 tabular-nums">{{ count($selectedIds) }}</span> dipilih
                <button type="button" wire:click="selectAllVisible" class="panel-action panel-action-primary">Pilih semua di halaman ini</button>
                @if (count($selectedIds) > 0)
                    <button type="button" wire:click="clearSelection" class="panel-action panel-action-neutral">Bersihkan</button>
                @endif
            </div>
            <button type="button" wire:click="deleteSelected" wire:confirm="Pindahkan catatan terpilih ke arsip?" wire:loading.attr="disabled" class="panel-btn-danger-soft panel-btn-sm" @disabled(count($selectedIds) === 0)>Hapus terpilih</button>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <x-panel.table-skeleton
        rows="7"
        cols="6"
        targets="perPage,search,state,status,source,dateFrom,dateTo,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,state,status,source,dateFrom,dateTo,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[920px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete)
                            <th class="w-10 px-3 py-3">
                                <input type="checkbox" wire:click="selectAllVisible" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua">
                            </th>
                        @endif
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="employee_name" label="Pegawai" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="attendance_time" label="Waktu" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="state" label="Jenis" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="attendance_status" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Lokasi & Radius</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        @php
                            $photoPath = $record->photo_checkin ?? $record->photo_checkout ?? $record->picture;
                            $isTrashed = method_exists($record, 'trashed') && $record->trashed();
                        @endphp
                        <tr wire:key="att-row-{{ $record->id }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            @if ($canDelete)
                                <td class="px-3 py-3" data-label="">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $record->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @disabled($isTrashed)>
                                </td>
                            @endif
                            <td class="px-5 py-3" data-label="Pegawai">
                                <div class="flex items-center gap-3">
                                    @if ($photoPath)
                                        <x-panel.lazy-image
                                            :src="\App\Support\PanelFiles::url($photoPath)"
                                            :alt="$record->employee_name"
                                            wrapper-class="h-9 w-9 rounded-full ring-1 ring-slate-200 dark:ring-slate-700"
                                            fallback-class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700"
                                        />
                                    @endif
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            {{ $record->employee_name }}
                                            @if ($isTrashed)
                                                <span class="ml-1 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Arsip</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-slate-500">PIN {{ $record->pin ?: '—' }}@if ($record->device) · {{ \Illuminate\Support\Str::limit($record->device, 20) }}@endif</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Waktu">
                                {{ $record->attendance_time?->translatedFormat('d M Y') }}
                                <span class="font-semibold text-slate-900">{{ $record->attendance_time?->format('H:i') }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jenis">{{ \App\Support\PanelFormat::attendanceState($record->state) }}</td>
                            <td class="px-5 py-3" data-label="Status"><x-panel.status-badge type="attendance" :status="$record->attendance_status" /></td>
                            <td class="max-w-[240px] px-5 py-3 text-slate-600" data-label="Lokasi & Radius">
                                <p class="truncate">{{ $record->officeLocation?->name ?: ($record->location_address ?: '—') }}</p>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                    @if ($record->distance_from_office !== null)
                                        <span class="text-slate-400">{{ $record->distance_from_office }} m</span>
                                    @endif
                                    @if ($record->is_within_radius !== null)
                                        <span @class([
                                            'panel-badge ring-1',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-200' => (bool) $record->is_within_radius,
                                            'bg-rose-50 text-rose-700 ring-rose-200' => ! (bool) $record->is_within_radius,
                                        ])>{{ $record->is_within_radius ? 'Dalam Radius' : 'Luar Radius' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openView({{ $record->id }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if (! $isTrashed)
                                        <a href="{{ route('attendance.print', $record->id) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary">Slip</a>
                                        @if ($canDelete)
                                            <button type="button" wire:click="confirmDelete({{ $record->id }})" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @elseif ($canDelete)
                                        <button type="button" wire:click="restore({{ $record->id }})" class="panel-action panel-action-success">Pulihkan</button>
                                        <button type="button" wire:click="forceDelete({{ $record->id }})" wire:confirm="Hapus permanen catatan beserta fotonya?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canDelete ? 7 : 6 }}" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada catatan absensi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
        @endif
    </div>

    @if ($showManualModal)
        <div class="panel-modal-backdrop" wire:click.self="closeManualModal">
            <div class="panel-modal-sheet max-w-2xl">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Input Kehadiran Manual</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Bypass GPS untuk kasus khusus seperti izin datang terlambat atau kendala perangkat.</p>
                    </div>
                    <button type="button" wire:click="closeManualModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveManualAttendance" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai</label>
                        <x-panel.search-select model="manualForm.employee_id" :options="$employees" :selected="$manualForm['employee_id'] ?? ''" placeholder="Pilih Pegawai" empty-label="Pilih Pegawai" allow-empty />
                        @error('manualForm.employee_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="man-state">Status Kehadiran</label>
                        <select id="man-state" wire:model="manualForm.state" class="panel-input">
                            <option value="in">Masuk (Check In)</option>
                            <option value="out">Keluar (Check Out)</option>
                            <option value="dl_in">Dinas Luar (M)</option>
                            <option value="dl_out">Dinas Luar (P)</option>
                            <option value="ot_in">Lembur (M)</option>
                            <option value="ot_out">Lembur (P)</option>
                        </select>
                        @error('manualForm.state') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="man-time">Waktu Kehadiran</label>
                        <input id="man-time" type="datetime-local" wire:model="manualForm.attendance_time" class="panel-input">
                        @error('manualForm.attendance_time') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="man-status">Ketepatan Waktu</label>
                        <select id="man-status" wire:model="manualForm.attendance_status" class="panel-input">
                            <option value="on_time">Tepat Waktu</option>
                            <option value="late">Terlambat</option>
                            <option value="early">Terlalu Cepat</option>
                        </select>
                        @error('manualForm.attendance_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Lokasi Kantor (Opsional)</label>
                        <x-panel.search-select model="manualForm.office_location_id" :options="$officeLocations" :selected="$manualForm['office_location_id'] ?? ''" placeholder="Pilih Lokasi" empty-label="Tanpa Lokasi" allow-empty />
                        @error('manualForm.office_location_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label" for="man-note">Catatan / Alasan Bypass</label>
                        <textarea id="man-note" rows="3" wire:model="manualForm.verification" class="panel-input" placeholder="Contoh: Izin datang terlambat karena mengurus dokumen"></textarea>
                        @error('manualForm.verification') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label" for="man-photo">Foto Bukti Kehadiran</label>
                        <input id="man-photo" type="file" wire:model="manualPhoto" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="mt-1 text-xs text-slate-400">JPG/PNG/WEBP, maks. 5 MB.</p>
                        @error('manualPhoto') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer sm:col-span-2">
                        <button type="button" wire:click="closeManualModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan Kehadiran</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showReportModal)
        @php
            $reportRouteName = $reportType === 'summary' ? 'attendance.summary.report' : 'attendance.report';
            $reportParams = array_filter([
                'from_date' => $reportFrom ?: null,
                'to_date' => $reportTo ?: null,
                'employee_id' => $reportEmployeeId ?: null,
                'office_location_id' => $reportType === 'detail' && $reportOfficeLocationId !== '' ? $reportOfficeLocationId : null,
            ]);
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeReportModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">{{ $reportType === 'summary' ? 'Analisa Kehadiran (PDF)' : 'Cetak Laporan Kehadiran' }}</h3>
                    <button type="button" wire:click="closeReportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="panel-label" for="rep-from">Dari Tanggal</label>
                            <input id="rep-from" type="date" wire:model.live="reportFrom" class="panel-input">
                        </div>
                        <div>
                            <label class="panel-label" for="rep-to">Sampai Tanggal</label>
                            <input id="rep-to" type="date" wire:model.live="reportTo" class="panel-input">
                        </div>
                    </div>
                    <div>
                        <label class="panel-label">Pegawai (Opsional)</label>
                        <x-panel.search-select model="reportEmployeeId" :options="$employees" :selected="$reportEmployeeId" placeholder="Semua pegawai" empty-label="Semua pegawai" allow-empty live />
                    </div>
                    @if ($reportType === 'detail')
                        <div>
                            <label class="panel-label">Lokasi Kantor (Opsional)</label>
                            <x-panel.search-select model="reportOfficeLocationId" :options="$officeLocations" :selected="$reportOfficeLocationId" placeholder="Semua lokasi" empty-label="Semua lokasi" allow-empty live />
                        </div>
                    @endif
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeReportModal" class="panel-btn-secondary">Batal</button>
                    <a href="{{ route($reportRouteName, $reportParams) }}" target="_blank" rel="noopener" wire:click="closeReportModal" class="panel-btn-primary">Buka Laporan</a>
                </div>
            </div>
        </div>
    @endif

    @if ($viewing)
        @php
            $viewPhoto = $viewing->photo_checkin ?? $viewing->photo_checkout ?? $viewing->picture;
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Kehadiran</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $viewing->employee_name }} · PIN {{ $viewing->pin ?: '—' }}</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4 space-y-4">
                    @if ($viewPhoto)
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                            <img src="{{ \App\Support\PanelFiles::url($viewPhoto) }}" alt="Foto kehadiran" loading="lazy" decoding="async" class="max-h-64 w-full object-contain">
                        </div>
                    @endif
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Waktu</dt><dd class="font-semibold text-slate-800">{{ $viewing->attendance_time?->translatedFormat('d M Y H:i:s') }}</dd></div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Jenis</dt><dd class="font-semibold text-slate-800">{{ \App\Support\PanelFormat::attendanceState($viewing->state) }}</dd></div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Status</dt><dd><x-panel.status-badge type="attendance" :status="$viewing->attendance_status" /></dd></div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Lokasi</dt><dd class="text-right font-medium text-slate-800">{{ $viewing->officeLocation?->name ?: ($viewing->location_address ?: '—') }}</dd></div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Perangkat / Sumber</dt><dd class="text-right font-medium text-slate-800">{{ $viewing->device ?: '—' }} ({{ $viewing->source ?: 'machine' }})</dd></div>
                        @if ($viewing->verification)
                            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Catatan</dt><dd class="max-w-[65%] text-right font-medium text-slate-800">{{ $viewing->verification }}</dd></div>
                        @endif
                    </dl>
                    @if ($viewing->check_latitude && $viewing->check_longitude)
                        <a href="https://www.google.com/maps?q={{ $viewing->check_latitude }},{{ $viewing->check_longitude }}" target="_blank" rel="noopener" class="panel-btn-soft w-full justify-center text-xs">Buka Koordinat di Google Maps</a>
                    @endif
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <h3 class="text-lg font-bold text-slate-900">Hapus catatan kehadiran?</h3>
                <p class="mt-1.5 text-sm text-slate-500">Data milik <strong class="text-slate-700">{{ $deleting->employee_name }}</strong> akan dipindahkan ke arsip dan dapat dipulihkan kembali.</p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
