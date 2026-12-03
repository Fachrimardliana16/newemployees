<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Absensi</h1>
            <p class="mt-1 text-sm text-slate-500">Rekap kehadiran pegawai, foto bukti, GPS, serta laporan analisa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canCreate)
                <button type="button" wire:click="openManual" class="panel-btn-primary">+ Input Absensi Manual</button>
            @endif
            <button type="button" wire:click="openReport" class="panel-btn-secondary">Cetak Laporan</button>
            <button type="button" wire:click="openSummary" class="panel-btn-secondary">Analisa Kehadiran</button>
            @if ($canUpdate)
                <button type="button" wire:click="syncNames" wire:confirm="Sinkronkan ulang nama pegawai berdasarkan PIN?" class="panel-btn-secondary">Sinkronkan Nama</button>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($stats as $stat)
            <div class="panel-card p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $stat['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-panel.icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <x-panel.filter
        :active="filled($search) + filled($state) + filled($status) + filled($radius) + filled($trashed)"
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
            <div>
                <label class="panel-label">Dalam radius</label>
                <select wire:model.live="radius" class="panel-input">
                    <option value="">Semua</option>
                    <option value="1">Ya</option>
                    <option value="0">Tidak</option>
                </select>
            </div>
            <div>
                <label class="panel-label">Data terhapus</label>
                <select wire:model.live="trashed" class="panel-input">
                    <option value="">Tidak termasuk</option>
                    <option value="with">Termasuk terhapus</option>
                    <option value="only">Hanya terhapus</option>
                </select>
            </div>
            <div>
                <label class="panel-label">Baris</label>
                <select wire:model.live="perPage" class="panel-input">
                    @foreach ([10, 25, 50, 100] as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-slate-500">
            <span><strong class="text-slate-900">{{ number_format($totalInRange, 0, ',', '.') }}</strong> catatan</span>
            <span>·</span>
            <span><strong class="text-slate-900">{{ number_format($uniqueEmployees, 0, ',', '.') }}</strong> pegawai</span>
            <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:text-brand-800">Reset</button>
        </div>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} catatan dipilih</span>
            @if ($canDelete)
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkDelete" wire:confirm="Hapus catatan terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus terpilih</button>
                @endif
                @if ($trashed !== '')
                    <button type="button" wire:click="bulkRestore" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan terpilih</button>
                @endif
                @if ($trashed === 'only' || $trashed === 'with')
                    <button type="button" wire:click="bulkForceDelete" wire:confirm="Hapus permanen catatan terpilih?" class="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-semibold text-white">Hapus permanen</button>
                @endif
            @endif
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[980px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        <th class="px-5 py-3 font-semibold">Foto</th>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Jenis</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        @php($photo = $record->photo_checkin ?: ($record->photo_checkout ?: $record->picture))
                        @php($isTrashed = method_exists($record, 'trashed') && $record->trashed())
                        <tr wire:key="attendance-{{ $record->id }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $record->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            </td>
                            <td class="px-4 py-3">
                                @if ($photo)
                                    <a href="{{ \App\Support\PanelFiles::url($photo) }}" target="_blank">
                                        <img src="{{ \App\Support\PanelFiles::url($photo) }}" alt="" class="h-10 w-10 rounded-full object-cover ring-1 ring-slate-200">
                                    </a>
                                @else
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-xs text-slate-400">—</span>
                                @endif
                            </td>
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
                            <td class="max-w-[240px] px-5 py-3 text-slate-600" data-label="Lokasi">
                                <p class="truncate">{{ $record->officeLocation?->name ?: ($record->location_address ?: '—') }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $record->distance_from_office !== null ? 'Jarak: '.number_format((int) $record->distance_from_office, 0, ',', '.').' m' : 'Lokasi tidak terdeteksi' }}
                                    @if ($record->is_within_radius !== null)
                                        · {{ $record->is_within_radius ? 'Dalam radius' : 'Di luar radius' }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openDetail({{ $record->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Lihat</button>
                                    @if ($record->check_latitude && $record->check_longitude)
                                        <a href="https://www.google.com/maps?q={{ $record->check_latitude }},{{ $record->check_longitude }}" target="_blank" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-50">Lokasi</a>
                                    @endif
                                    @if (! $isTrashed)
                                        <a href="{{ route('attendance.print', $record) }}" target="_blank" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Cetak</a>
                                    @endif
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restoreRecord({{ $record->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteRecord({{ $record->id }})" wire:confirm="Hapus permanen catatan ini?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endif
                                    @elseif ($canDelete)
                                        <button type="button" wire:click="deleteRecord({{ $record->id }})" wire:confirm="Hapus catatan kehadiran ini?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada catatan absensi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
        @endif
    </div>

    <details class="panel-card p-4 sm:p-5" @if ($activePermissionCount > 0) open @endif>
        <summary class="cursor-pointer text-sm font-bold text-slate-900">Pegawai Izin & Cuti Aktif ({{ $activePermissionCount }})</summary>
        <div class="mt-3 flex flex-wrap items-end gap-3">
            <div>
                <label class="panel-label">Dari tanggal</label>
                <input type="date" wire:model.live="activeFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Sampai tanggal</label>
                <input type="date" wire:model.live="activeTo" class="panel-input">
            </div>
        </div>
        <div class="mt-3 divide-y divide-slate-100">
            @forelse ($activePermissions as $permission)
                <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <div>
                        <span class="font-semibold text-slate-900">{{ $permission->employee?->name ?? '—' }}</span>
                        <span class="text-slate-500"> · {{ $permission->permission?->name ?? 'Izin' }}</span>
                        <p class="text-xs text-slate-400">{{ $permission->start_permission_date?->translatedFormat('d M Y') }} – {{ $permission->end_permission_date?->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="max-w-md truncate text-xs text-slate-500">{{ $permission->permission_desc }}</span>
                </div>
            @empty
                <p class="py-4 text-center text-sm text-slate-400">Tidak ada izin/cuti aktif pada rentang ini.</p>
            @endforelse
        </div>
    </details>

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Kehadiran</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $detail->employee_name }} · PIN {{ $detail->pin ?: '—' }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Waktu</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $detail->attendance_time?->translatedFormat('l, d F Y H:i') }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Jenis</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ \App\Support\PanelFormat::attendanceState($detail->state) }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Ketepatan</dt><dd class="mt-1"><x-panel.status-badge type="attendance" :status="$detail->attendance_status" /></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Perangkat</dt><dd class="mt-1 text-sm text-slate-600">{{ $detail->device ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Lokasi</dt><dd class="mt-1 text-sm text-slate-600">{{ $detail->officeLocation?->name ?: ($detail->location_address ?: '—') }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Jarak</dt><dd class="mt-1 text-sm text-slate-600">{{ $detail->distance_from_office !== null ? number_format((int) $detail->distance_from_office, 0, ',', '.').' meter' : '—' }} · {{ $detail->is_within_radius ? 'Dalam radius' : 'Di luar radius' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Koordinat</dt><dd class="mt-1 text-sm text-slate-600">{{ $detail->check_latitude ?: '—' }}, {{ $detail->check_longitude ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sumber</dt><dd class="mt-1 text-sm text-slate-600">{{ $detail->source ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Verifikasi / Catatan</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $detail->verification ?: '—' }}</dd></div>
                </dl>

                @if ($detail->check_latitude && $detail->check_longitude)
                    <a href="https://www.google.com/maps?q={{ $detail->check_latitude }},{{ $detail->check_longitude }}" target="_blank" class="mt-4 inline-block text-sm font-semibold text-brand-700 hover:text-brand-800">Buka lokasi di Google Maps →</a>
                @endif

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    @foreach (['Foto Check In' => $detail->photo_checkin, 'Foto Check Out' => $detail->photo_checkout, 'Foto Bukti' => $detail->picture] as $label => $photo)
                        @if ($photo)
                            <a href="{{ \App\Support\PanelFiles::url($photo) }}" target="_blank" class="block overflow-hidden rounded-xl border border-slate-200">
                                <img src="{{ \App\Support\PanelFiles::url($photo) }}" alt="{{ $label }}" class="h-40 w-full object-cover">
                                <p class="px-2 py-1 text-xs font-semibold text-slate-600">{{ $label }}</p>
                            </a>
                        @endif
                    @endforeach
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <a href="{{ route('attendance.print', $detail) }}" target="_blank" class="panel-btn-secondary">Cetak Bukti</a>
                    <button type="button" wire:click="closeDetail" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showManual)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Input Kehadiran Manual</h3>
                <p class="mt-1 text-sm text-slate-500">Untuk kasus izin datang terlambat atau kendala GPS. Foto bukti wajib diunggah.</p>

                <form wire:submit="saveManual" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai</label>
                        <select wire:model="manualForm.employee_id" class="panel-input">
                            <option value="">Pilih pegawai…</option>
                            @foreach ($employees as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('manualForm.employee_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Status Kehadiran</label>
                        <select wire:model="manualForm.state" class="panel-input">
                            <option value="in">Masuk (Check In)</option>
                            <option value="out">Keluar (Check Out)</option>
                            <option value="dl_in">Dinas Luar (Masuk)</option>
                            <option value="dl_out">Dinas Luar (Pulang)</option>
                            <option value="ot_in">Lembur (Masuk)</option>
                            <option value="ot_out">Lembur (Pulang)</option>
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Waktu Kehadiran</label>
                        <input type="datetime-local" wire:model="manualForm.attendance_time" class="panel-input">
                        @error('manualForm.attendance_time') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Ketepatan Waktu</label>
                        <select wire:model="manualForm.attendance_status" class="panel-input">
                            <option value="on_time">Tepat Waktu</option>
                            <option value="late">Terlambat</option>
                            <option value="early">Terlalu Cepat</option>
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Lokasi Kantor (opsional)</label>
                        <select wire:model="manualForm.office_location_id" class="panel-input">
                            <option value="">Pilih lokasi…</option>
                            @foreach ($officeLocations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Catatan / Alasan Bypass</label>
                        <textarea wire:model="manualForm.verification" rows="3" class="panel-input" placeholder="Contoh: Izin datang terlambat karena mengurus dokumen"></textarea>
                        @error('manualForm.verification') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Foto Bukti (dengan time mark)</label>
                        <input type="file" wire:model="manualPhoto" accept=".jpg,.jpeg,.png" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                        <p class="mt-1 text-xs text-slate-400">JPG/PNG, maks. 10 MB.</p>
                        @error('manualPhoto') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" wire:click="closeManual" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan Kehadiran</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showReport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Cetak Laporan Kehadiran</h3>
                <form method="get" action="{{ route('attendance.report') }}" target="_blank" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Dari tanggal</label>
                        <input type="date" name="from_date" wire:model="reportForm.from_date" class="panel-input" required>
                    </div>
                    <div>
                        <label class="panel-label">Sampai tanggal</label>
                        <input type="date" name="to_date" wire:model="reportForm.to_date" class="panel-input" required>
                    </div>
                    <div>
                        <label class="panel-label">Pegawai (opsional)</label>
                        <select name="employee_id" wire:model="reportForm.employee_id" class="panel-input">
                            <option value="">Semua pegawai</option>
                            @foreach ($employees as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Lokasi (opsional)</label>
                        <select name="office_location_id" wire:model="reportForm.office_location_id" class="panel-input">
                            <option value="">Semua lokasi</option>
                            @foreach ($officeLocations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" wire:click="closeReport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Cetak</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showSummary)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Analisa Kehadiran (PDF)</h3>
                <form method="get" action="{{ route('attendance.summary.report') }}" target="_blank" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Dari tanggal</label>
                        <input type="date" name="from_date" wire:model="summaryForm.from_date" class="panel-input" required>
                    </div>
                    <div>
                        <label class="panel-label">Sampai tanggal</label>
                        <input type="date" name="to_date" wire:model="summaryForm.to_date" class="panel-input" required>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai (opsional)</label>
                        <select name="employee_id" wire:model="summaryForm.employee_id" class="panel-input">
                            <option value="">Semua pegawai</option>
                            @foreach ($employees as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" wire:click="closeSummary" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Cetak Analisa</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
