<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Absensi Saya</h1>
        <p class="mt-1 text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center">
            <p class="text-sm text-slate-500">Akun Anda belum terhubung ke data pegawai. Hubungi administrator HRD.</p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="panel-card p-5">
                <p class="text-sm font-medium text-slate-500">Masuk periode ini</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ (int) ($summary->total_in ?? 0) }}</p>
            </div>
            <div class="panel-card p-5">
                <p class="text-sm font-medium text-slate-500">Keluar periode ini</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ (int) ($summary->total_out ?? 0) }}</p>
            </div>
            <div class="panel-card p-5">
                <p class="text-sm font-medium text-slate-500">Terlambat periode ini</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ (int) ($summary->total_late ?? 0) }}</p>
            </div>
        </div>

        <div class="panel-card">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Hari ini</h2>
            </div>
            <div class="grid gap-3 px-5 py-4 sm:grid-cols-2">
                @php
                    $checkIn = $todayRecords->first(fn ($row) => str_ends_with((string) $row->state, '_in'));
                    $checkOut = $todayRecords->first(fn ($row) => str_ends_with((string) $row->state, '_out'));
                @endphp
                <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                    <span class="text-sm text-slate-600">Masuk</span>
                    <span class="text-sm font-bold text-slate-900">{{ $checkIn?->attendance_time?->format('H:i') ?? '—' }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                    <span class="text-sm text-slate-600">Keluar</span>
                    <span class="text-sm font-bold text-slate-900">{{ $checkOut?->attendance_time?->format('H:i') ?? '—' }}</span>
                </div>
            </div>
        </div>

        <x-panel.filter
            :active="filled($state) || filled($status) || $startDate !== now()->startOfMonth()->toDateString() || $endDate !== now()->toDateString() ? 1 : 0"
            :summary="'Menampilkan '.$records->count().' dari '.$records->total().' catatan'"
        >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="panel-label" for="attendance-from">Dari tanggal</label>
                    <input id="attendance-from" type="date" wire:model.live="startDate" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="attendance-to">Sampai tanggal</label>
                    <input id="attendance-to" type="date" wire:model.live="endDate" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Jenis</label>
                    <x-panel.search-select model="state" :options="$stateOptions" :selected="$state" placeholder="Semua jenis" empty-label="Semua jenis" search-placeholder="Cari jenis…" allow-empty live />
                </div>
                <div>
                    <label class="panel-label">Status</label>
                    <x-panel.search-select model="status" :options="$statusOptions" :selected="$status" placeholder="Semua status" empty-label="Semua status" search-placeholder="Cari status…" allow-empty live />
                </div>
            </div>
            <div class="mt-3">
                <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
            </div>
        </x-panel.filter>

        <x-panel.table-skeleton
            rows="6"
            cols="5"
            targets="perPage,startDate,endDate,state,status,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        />

        <div
            wire:loading.delay.short.class="hidden"
            wire:target="perPage,startDate,endDate,state,status,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        >
        <div class="space-y-3 lg:hidden">
            @forelse ($records as $record)
                <div wire:key="attendance-card-{{ $record->id }}" class="panel-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $record->attendance_time?->translatedFormat('d M Y H:i') }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ \App\Support\PanelFormat::attendanceState($record->state) }} · {{ $record->location_address ?: $record->officeLocation?->name ?: '—' }}</p>
                        </div>
                        <x-panel.status-badge type="attendance" :status="$record->attendance_status" />
                    </div>
                    <div class="mt-3 flex gap-2">
                        <button type="button" wire:click="openDetail({{ $record->id }})" class="panel-btn-secondary flex-1 text-xs">Detail</button>
                        <a href="{{ route('attendance.print', $record->id) }}" target="_blank" rel="noopener" class="panel-btn-secondary flex-1 text-center text-xs">Cetak</a>
                    </div>
                </div>
            @empty
                <div class="panel-card px-6 py-12 text-center text-sm text-slate-400">Belum ada riwayat absensi pada periode ini.</div>
            @endforelse
            @if ($records->hasPages()) <div>{{ $records->links() }}</div> @endif
        </div>

        <div class="panel-card hidden overflow-hidden lg:block">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Riwayat absensi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="panel-table w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="attendance_time" label="Tanggal" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="state" label="Jenis" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="attendance_status" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3 font-semibold">Lokasi</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($records as $record)
                            <tr wire:key="attendance-{{ $record->id }}">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $record->attendance_time?->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ \App\Support\PanelFormat::attendanceState($record->state) }}</td>
                                <td class="px-5 py-3"><x-panel.status-badge type="attendance" :status="$record->attendance_status" /></td>
                                <td class="max-w-[260px] truncate px-5 py-3 text-slate-600">{{ $record->location_address ?: $record->officeLocation?->name ?: '—' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex gap-1">
                                        <button type="button" wire:click="openDetail({{ $record->id }})" class="panel-action panel-action-primary">Detail</button>
                                        <a href="{{ route('attendance.print', $record->id) }}" target="_blank" rel="noopener" class="panel-action panel-action-neutral">Cetak</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">Belum ada riwayat absensi pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($records->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
            @endif
        </div>
        </div>
    @endif

    @if ($selected)
        @php($photo = $selected->photo_checkin ?: $selected->photo_checkout ?: $selected->picture)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Absensi</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $selected->attendance_time?->translatedFormat('l, d F Y H:i') }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup">✕</button>
                </div>

                @if ($photo)
                    <a href="{{ \App\Support\PanelFiles::url($photo) }}" target="_blank" class="mt-4 block overflow-hidden rounded-xl border border-slate-200">
                        <img src="{{ \App\Support\PanelFiles::url($photo) }}" alt="Foto absensi" loading="lazy" decoding="async" class="h-56 w-full object-cover">
                    </a>
                @endif

                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Jenis</dt><dd class="text-sm text-slate-800">{{ \App\Support\PanelFormat::attendanceState($selected->state) }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Status</dt><dd class="text-sm text-slate-800">{{ \App\Support\PanelFormat::attendanceStatus($selected->attendance_status) }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Lokasi kantor</dt><dd class="text-sm text-slate-800">{{ $selected->officeLocation?->name ?? $selected->location_address ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Jarak</dt><dd class="text-sm text-slate-800">{{ $selected->distance_from_office !== null ? $selected->distance_from_office.' m' : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Akurasi GPS</dt><dd class="text-sm text-slate-800">{{ $selected->gps_accuracy !== null ? round($selected->gps_accuracy, 1).' m' : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Sumber</dt><dd class="text-sm text-slate-800">{{ $selected->source ?: '—' }}</dd></div>
                </dl>

                @if ($selected->is_fake_gps_suspected)
                    <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">Lokasi ditandai mencurigakan{{ $selected->gps_flag_reason ? ': '.$selected->gps_flag_reason : '.' }}</p>
                @endif

                <div class="mt-6 flex justify-end gap-2">
                    <a href="{{ route('attendance.print', $selected->id) }}" target="_blank" rel="noopener" class="panel-btn-secondary">Cetak slip</a>
                    <button type="button" wire:click="closeDetail" class="panel-btn-primary">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
