<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($this->module === 'kontrak')
                <button type="button" wire:click="openScheduleReportModal" class="panel-btn-secondary text-xs">Cetak Jadwal Kontrak</button>
            @elseif ($this->module === 'kgb')
                <button type="button" wire:click="openScheduleReportModal" class="panel-btn-secondary text-xs">Cetak Jadwal KGB</button>
                <a href="{{ route('report.career-movement', ['type' => 'psi']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan KGB</a>
            @elseif ($this->module === 'kenaikan-golongan')
                <button type="button" wire:click="openScheduleReportModal" class="panel-btn-secondary text-xs">Cetak Jadwal Golongan</button>
                <a href="{{ route('report.career-movement', ['type' => 'promotion']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan Golongan</a>
            @elseif ($this->module === 'pengangkatan')
                <a href="{{ route('report.career-movement', ['type' => 'appointment']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan Pengangkatan</a>
            @elseif ($this->module === 'mutasi')
                <a href="{{ route('report.career-movement', ['type' => 'mutation']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan Mutasi</a>
            @elseif ($this->module === 'promosi-demosi')
                <a href="{{ route('report.career-movement', ['type' => 'career_movement']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan Promosi/Demosi</a>
            @elseif ($this->module === 'pensiun')
                <a href="{{ route('report.career-movement', ['type' => 'retirement']) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Laporan Pensiun</a>
            @elseif ($this->module === 'laporan-harian')
                <button type="button" wire:click="openDailyReportModal" class="panel-btn-soft text-xs">Cetak Laporan Harian</button>
            @elseif ($this->module === 'payroll' && $canCreate)
                <button type="button" wire:click="openMassPayrollModal" class="panel-btn-soft text-xs">Generasi Payroll Massal</button>
            @elseif ($this->module === 'mesin-absensi' && $canUpdate)
                <button type="button" wire:click="syncAllOnlineMachines" wire:confirm="Kirim perintah tarik log absensi ke semua mesin yang online?" class="panel-btn-secondary text-xs">Auto-Sync Semua Mesin</button>
                <button type="button" wire:click="fixAllMachineTimeDrift" wire:confirm="Kirim perintah restart ke semua mesin yang jamnya tidak sinkron (>20 detik)?" class="panel-btn-soft text-xs">Perbaiki Jam Tidak Sinkron</button>
            @elseif ($this->module === 'jadwal-khusus' && $canCreate)
                <button type="button" wire:click="openHolidayImportModal" class="panel-btn-soft text-xs">Import Libur Nasional</button>
            @endif

            @if ($canCreate)
                <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Tambah {{ $meta['label'] }}</button>
            @endif
        </div>
    </div>

    @if ($isApplyModule)
        <div class="flex gap-2 overflow-x-auto pb-1">
            @foreach (['' => ['Semua', $appliedCounts['all']], 'proposal' => ['Usulan', $appliedCounts['proposal']], 'realized' => ['Realisasi', $appliedCounts['realized']]] as $tabKey => [$tabLabel, $tabCount])
                <button
                    type="button"
                    wire:click="setAppliedTab('{{ $tabKey }}')"
                    @class([
                        'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition',
                        'bg-brand-600 text-white shadow-sm' => $appliedTab === $tabKey,
                        'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $appliedTab !== $tabKey,
                    ])
                >
                    {{ $tabLabel }}
                    <span @class([
                        'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                        'bg-white/20 text-white' => $appliedTab === $tabKey,
                        'bg-slate-100 text-slate-500' => $appliedTab !== $tabKey,
                    ])>{{ number_format($tabCount, 0, ',', '.') }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @if ($readOnly)
        <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            Modul ini hanya dapat dilihat. Proses payroll dihitung oleh sistem dan tidak boleh diubah manual.
        </div>
    @endif

    @php
        $activeFilterCount = (filled($search) ? 1 : 0)
            + ($supportsSoftDeletes && filled($trashed) ? 1 : 0)
            + ($this->module === 'mesin-absensi' && filled($machineHealthFilter) ? 1 : 0)
            + collect($resolvedFilters)->filter(fn ($f) => filled($filters[$f['field']] ?? ''))->count();
    @endphp

    <x-panel.filter
        :active="$activeFilterCount"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label class="panel-label" for="staff-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="staff-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nama pegawai atau kata kunci…">
                </div>
            </div>

            @foreach ($resolvedFilters as $filter)
                <div>
                    <label class="panel-label">{{ $filter['label'] }}</label>
                    <x-panel.search-select
                        :model="'filters.'.$filter['field']"
                        :options="$filter['resolved_options']"
                        :selected="$filters[$filter['field']] ?? ''"
                        :placeholder="'Semua '.$filter['label']"
                        :empty-label="'Semua '.$filter['label']"
                        :search-placeholder="'Cari '.$filter['label'].'…'"
                        allow-empty
                        live
                    />
                </div>
            @endforeach

            @if ($this->module === 'mesin-absensi')
                <div>
                    <label class="panel-label">Kondisi Mesin</label>
                    <x-panel.search-select
                        model="machineHealthFilter"
                        :options="['online' => 'Online Saja', 'drift' => 'Jam Tidak Sinkron (>20d)']"
                        :selected="$machineHealthFilter"
                        placeholder="Semua kondisi"
                        empty-label="Semua kondisi"
                        :searchable="false"
                        allow-empty
                        live
                    />
                </div>
            @endif

            @if ($supportsSoftDeletes)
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
            @endif
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
            <button type="button" wire:click="resetFilters" class="panel-action panel-action-primary px-2 py-1">Reset filter</button>
        </div>
    </x-panel.filter>

    @if ($canDelete && ! $readOnly)
        <div class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2 text-slate-600">
                <span class="font-semibold text-slate-900 tabular-nums">{{ count($selectedIds) }}</span> dipilih
                <button type="button" wire:click="selectAllVisible" class="panel-action panel-action-primary">Pilih semua di halaman ini</button>
                @if (count($selectedIds) > 0)
                    <button type="button" wire:click="clearSelection" class="panel-action panel-action-neutral">Bersihkan</button>
                @endif
            </div>
            <button type="button" wire:click="deleteSelected" wire:confirm="Hapus semua data terpilih?" wire:loading.attr="disabled" class="panel-btn-danger-soft panel-btn-sm" @disabled(count($selectedIds) === 0)>Hapus terpilih</button>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <x-panel.table-skeleton
        rows="6"
        cols="6"
        targets="perPage,search,status,year,month,department,employeeId,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,status,year,month,department,employeeId,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[780px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete && ! $readOnly)
                            <th class="w-10 px-3 py-3">
                                <input type="checkbox" wire:click="selectAllVisible" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua di halaman ini">
                            </th>
                        @endif
                        @foreach ($meta['columns'] as $column)
                            <th class="px-5 py-3">
                                @if (in_array($column['field'], $sortableColumns ?? [], true))
                                    <x-panel.sort-header :field="$column['field']" :label="$column['label']" :sort-field="$sortField" :sort-direction="$sortDirection" />
                                @else
                                    <span class="font-semibold">{{ $column['label'] }}</span>
                                @endif
                            </th>
                        @endforeach
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php
                            $recordId = $row->getKey();
                            $isTrashed = $supportsSoftDeletes && method_exists($row, 'trashed') && $row->trashed();
                            $isApplied = (bool) ($row->is_applied ?? false);
                        @endphp
                        <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            @if ($canDelete && ! $readOnly)
                                <td class="px-3 py-3" data-label="">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $recordId }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih baris {{ $recordId }}" @disabled($isApplied || $isTrashed)>
                                </td>
                            @endif
                            @foreach ($meta['columns'] as $column)
                                @php $value = data_get($row, $column['field']); @endphp
                                <td class="px-5 py-3" data-label="{{ $column['label'] }}">
                                    @if (($column['type'] ?? 'text') === 'boolean')
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $value,
                                            'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $value,
                                        ])>{{ $value ? 'Ya' : 'Tidak' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'online_badge')
                                        <span @class([
                                            'panel-badge ring-1',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-200' => (bool) $value,
                                            'bg-rose-50 text-rose-700 ring-rose-200' => ! (bool) $value,
                                        ])>{{ $value ? 'Online' : 'Offline' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'datetime')
                                        <span class="text-slate-600 whitespace-nowrap">
                                            {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y H:i') : '—' }}
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'date')
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'cut_amount')
                                        <span class="font-semibold text-slate-900 tabular-nums">
                                            @if ($value === null || $value === '')
                                                —
                                            @elseif ($row->calculation_type === 'percentage')
                                                {{ rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') }}%
                                            @else
                                                Rp {{ number_format((float) $value, 0, ',', '.') }}
                                            @endif
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'file')
                                        @if ($value)
                                            <a href="{{ \App\Support\PanelFiles::url($value) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary px-2 py-1">Lihat</a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                    @elseif (! empty($column['muted']))
                                        <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                            {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 60) : '—' }}
                                        </span>
                                    @else
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        </span>
                                        @if (! empty($column['primary']) && $isTrashed)
                                            <span class="ml-1.5 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Arsip</span>
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openView({{ $recordId }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if ($isTrashed)
                                        @if ($canDelete && ! $readOnly)
                                            <button type="button" wire:click="restore({{ $recordId }})" class="panel-action panel-action-success">Pulihkan</button>
                                            @if (! $isApplied)
                                                <button type="button" wire:click="forceDelete({{ $recordId }})" wire:confirm="Hapus permanen data ini beserta file lampirannya?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                            @endif
                                        @endif
                                    @else
                                        @if ($this->module === 'interview' && $canUpdate)
                                            <button type="button" wire:click="openInterviewResult({{ $recordId }})" class="panel-action panel-action-success">Update Hasil</button>
                                        @endif
                                        @if ($this->module === 'interview' && ($row->status ?? '') === 'completed' && ! empty($row->job_application_id))
                                            <a href="{{ route('job-applications.print-interview-result', $row->job_application_id) }}" target="_blank" rel="noopener" class="panel-action panel-action-neutral">Cetak Hasil</a>
                                        @endif
                                        @if ($this->module === 'kontrak' && $canCreate && (bool) ($row->is_active ?? false) && str_contains(strtoupper((string) ($row->masterAgreement?->name ?? '')), 'PKWT') && ! str_contains(strtoupper((string) ($row->masterAgreement?->name ?? '')), 'PKWTT'))
                                            <button type="button" wire:click="openRenewModal({{ $recordId }})" class="panel-action panel-action-primary">Perpanjang</button>
                                        @endif
                                        @if ($this->module === 'kenaikan-golongan' && $canUpdate && ! $isApplied && ($row->status ?? '') !== 'approved')
                                            <button type="button" wire:click="approveRecord({{ $recordId }})" class="panel-action panel-action-success">Setujui</button>
                                            <button type="button" wire:click="openRejectModal({{ $recordId }})" class="panel-action panel-action-danger">Tolak</button>
                                        @endif
                                        @if ($this->module === 'pensiun' && $canUpdate && ! $isApplied && ($row->approval_status ?? '') === 'pending')
                                            <button type="button" wire:click="approveRecord({{ $recordId }})" class="panel-action panel-action-success">Setujui</button>
                                            <button type="button" wire:click="openRejectModal({{ $recordId }})" class="panel-action panel-action-danger">Tolak</button>
                                        @endif
                                        @if ($this->module === 'penilaian-kinerja' && $canUpdate && ($row->status ?? '') !== 'approved')
                                            <button type="button" wire:click="approveRecord({{ $recordId }})" class="panel-action panel-action-success">Setujui</button>
                                        @endif
                                        @if ($this->module === 'payroll' && $canUpdate && in_array($row->payment_status ?? '', ['draft', 'calculated'], true))
                                            <button type="button" wire:click="approvePayroll({{ $recordId }})" class="panel-action panel-action-success">Setujui</button>
                                        @endif
                                        @if ($this->module === 'payroll' && $canUpdate && ($row->payment_status ?? '') !== 'paid')
                                            <button type="button" wire:click="markPayrollPaid({{ $recordId }})" class="panel-action panel-action-primary">Tandai Dibayar</button>
                                        @endif
                                        @if ($this->module === 'mesin-absensi')
                                            <button type="button" wire:click="openMachineComms({{ $recordId }})" class="panel-action panel-action-neutral">Log Komunikasi</button>
                                            @if ($canUpdate)
                                                <button type="button" wire:click="sendMachineCommand({{ $recordId }}, 'sync_logs')" class="panel-action panel-action-primary">Tarik Data</button>
                                                <button type="button" wire:click="sendMachineCommand({{ $recordId }}, 'sync_users')" class="panel-action panel-action-neutral">Tarik User</button>
                                                <button type="button" wire:click="sendMachineCommand({{ $recordId }}, 'reboot')" wire:confirm="Restart mesin ini dari jarak jauh untuk koreksi jam?" class="panel-action panel-action-success">Restart/Jam</button>
                                                <button type="button" wire:click="sendMachineCommand({{ $recordId }}, 'force_set_time')" class="panel-action panel-action-neutral">Set Waktu</button>
                                                <button type="button" wire:click="sendMachineCommand({{ $recordId }}, 'refresh_info')" class="panel-action panel-action-neutral">Cek Info</button>
                                            @endif
                                        @endif
                                        @if ($canApply && ! $isApplied)
                                            <button type="button" wire:click="openApplyModal({{ $recordId }})" class="panel-action panel-action-success">
                                                Realisasikan
                                            </button>
                                        @endif
                                        @if ($canUpdate && ! $isApplied)
                                            <button type="button" wire:click="openEdit({{ $recordId }})" class="panel-action panel-action-primary">Edit</button>
                                        @endif
                                        @if ($canDelete && ! $isApplied)
                                            <button type="button" wire:click="confirmDelete({{ $recordId }})" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($meta['columns']) + ($canDelete && ! $readOnly ? 2 : 1) }}" class="px-5 py-12 text-center text-sm text-slate-400">
                                Belum ada data {{ $meta['label'] }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
        @endif
    </div>

    @if ($viewingId && $viewing)
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-2xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Ringkasan lengkap seluruh kolom data.</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                @php $shownFields = []; @endphp
                <dl class="mt-5 space-y-2.5">
                    @foreach ($meta['columns'] as $column)
                        @php
                            $shownFields[] = $column['field'];
                            $value = data_get($viewing, $column['field']);
                        @endphp
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2.5">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $column['label'] }}</dt>
                            <dd class="max-w-[65%] break-words text-right text-sm font-medium text-slate-800">
                                @if (($column['type'] ?? 'text') === 'boolean')
                                    {{ $value ? 'Ya' : 'Tidak' }}
                                @elseif (($column['type'] ?? 'text') === 'online_badge')
                                    {{ $value ? 'Online' : 'Offline' }}
                                @elseif (($column['type'] ?? 'text') === 'datetime')
                                    {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y H:i') : '—' }}
                                @elseif (($column['type'] ?? 'text') === 'date')
                                    {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                @elseif (($column['type'] ?? 'text') === 'money')
                                    {{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}
                                @elseif (($column['type'] ?? 'text') === 'cut_amount')
                                    @if ($value === null || $value === '')
                                        —
                                    @elseif ($viewing->calculation_type === 'percentage')
                                        {{ rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') }}%
                                    @else
                                        Rp {{ number_format((float) $value, 0, ',', '.') }}
                                    @endif
                                @elseif (($column['type'] ?? 'text') === 'file')
                                    @if ($value)
                                        <a href="{{ \App\Support\PanelFiles::url($value) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary px-2 py-1">Buka Berkas</a>
                                    @else
                                        —
                                    @endif
                                @elseif (($column['type'] ?? 'text') === 'map')
                                    {{ $column['map'][$value] ?? ($value ?: '—') }}
                                @else
                                    {{ $value !== null && $value !== '' ? $value : '—' }}
                                @endif
                            </dd>
                        </div>
                    @endforeach

                    @foreach ($meta['fields'] as $field)
                        @if (in_array($field['name'], $shownFields, true) || in_array($field['type'], ['employee'], true))
                            @continue
                        @endif
                        @php $value = $viewing->getAttribute($field['name']); @endphp
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2.5">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt>
                            <dd class="max-w-[65%] break-words text-right text-sm font-medium text-slate-800">
                                @if ($field['type'] === 'file')
                                    @if ($value)
                                        <a href="{{ \App\Support\PanelFiles::url($value) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary px-2 py-1">Buka Berkas</a>
                                    @else
                                        —
                                    @endif
                                @elseif ($field['type'] === 'toggle')
                                    {{ $value ? 'Ya' : 'Tidak' }}
                                @elseif ($field['type'] === 'date')
                                    {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                @elseif ($field['type'] === 'select')
                                    @php $opts = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []); @endphp
                                    {{ $opts[$value] ?? ($value !== null && $value !== '' ? $value : '—') }}
                                @else
                                    {{ $value !== null && $value !== '' ? $value : '—' }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if ($this->module === 'payroll' && $viewing->relationLoaded('details') && $viewing->details->isNotEmpty())
                    <div class="mt-5">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Rincian Komponen Payroll</h4>
                        <div class="mt-2 overflow-hidden rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">Komponen</th>
                                        <th class="px-3 py-2 font-semibold">Tipe</th>
                                        <th class="px-3 py-2 text-right font-semibold">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($viewing->details as $detail)
                                        <tr>
                                            <td class="px-3 py-2">
                                                <p class="font-semibold text-slate-800">{{ $detail->component_name }}</p>
                                                @if ($detail->calculation_note)
                                                    <p class="text-[11px] text-slate-400">{{ $detail->calculation_note }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">
                                                <span @class([
                                                    'panel-badge ring-1',
                                                    'bg-rose-50 text-rose-700 ring-rose-200' => $detail->component_type === 'deduction',
                                                    'bg-amber-50 text-amber-700 ring-amber-200' => $detail->component_type === 'bonus',
                                                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => ! in_array($detail->component_type, ['deduction', 'bonus'], true),
                                                ])>{{ ucfirst($detail->component_type) }}</span>
                                            </td>
                                            <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $detail->amount, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showForm)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-3xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Lengkapi kolom di bawah lalu simpan perubahan.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @if (! $this->isFieldVisible($field))
                            @continue
                        @endif
                        <div class="{{ in_array($field['type'], ['textarea'], true) ? 'sm:col-span-2' : '' }}">
                            @if ($field['type'] === 'toggle')
                                <label class="panel-check-tile">
                                    <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    {{ $field['label'] }}
                                </label>
                            @else
                                <label class="panel-label">
                                    {{ $field['label'] }}
                                    @if ($this->module === 'pinjaman' && $field['name'] === 'amount')
                                        <span class="ml-1 text-xs font-normal text-slate-500">({{ ($form['calculation_type'] ?? 'fixed') === 'percentage' ? '%' : 'Rp' }})</span>
                                    @endif
                                </label>

                                @if ($field['type'] === 'textarea')
                                    <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                @elseif (in_array($field['type'], ['select', 'employee'], true))
                                    @php $options = is_callable($field['options'] ?? null) ? call_user_func($field['options'], $form) : ($field['options'] ?? []); @endphp
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$options"
                                        :selected="$form[$field['name']] ?? ''"
                                        :placeholder="'Pilih '.$field['label']"
                                        :empty-label="'Pilih '.$field['label']"
                                        :search-placeholder="'Cari '.$field['label'].'…'"
                                        allow-empty
                                        :live="! empty($field['live'])"
                                    />
                                @elseif ($field['type'] === 'date')
                                    <input type="date" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @elseif (in_array($field['type'], ['number', 'integer'], true))
                                    <input type="number" wire:model="form.{{ $field['name'] }}" step="{{ $field['step'] ?? 1 }}" min="0" class="panel-input">
                                @elseif ($field['type'] === 'file')
                                    <input
                                        type="file"
                                        wire:model="uploads.{{ $field['name'] }}"
                                        accept="{{ collect(explode(',', $field['mimes']))->map(fn ($ext) => '.'.trim($ext))->implode(',') }}"
                                        class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-3 text-sm text-slate-600 transition hover:bg-brand-50/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700"
                                    >
                                    <p class="mt-1 text-xs text-slate-400">Maks. 10 MB ({{ $field['mimes'] }}).</p>
                                    @if (! empty($existing[$field['name']]))
                                        <a href="{{ \App\Support\PanelFiles::url($existing[$field['name']]) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:text-brand-800">File sudah ada — lihat</a>
                                    @endif
                                @else
                                    <input type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @endif
                            @endif

                            @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                            @error('uploads.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    @if ($this->module === 'penilaian-kinerja')
                        <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 sm:col-span-2">
                            <p class="text-sm font-bold text-slate-900">Skor Kriteria Penilaian (0–100)</p>
                            <p class="mt-0.5 text-xs text-slate-500">Total skor dan grade (A–E) dihitung otomatis dari rata-rata kriteria.</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-5">
                                @foreach ([
                                    'kualitas_kerja' => 'Kualitas Kerja',
                                    'kuantitas_kerja' => 'Kuantitas Kerja',
                                    'kedisiplinan' => 'Kedisiplinan',
                                    'kerjasama' => 'Kerjasama',
                                    'inisiatif' => 'Inisiatif',
                                ] as $ckey => $clabel)
                                    <div>
                                        <label class="panel-label text-xs" for="crit-{{ $ckey }}">{{ $clabel }}</label>
                                        <input id="crit-{{ $ckey }}" type="number" min="0" max="100" step="any" wire:model.live="criteriaScores.{{ $ckey }}" class="panel-input">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="panel-modal-footer sm:col-span-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">{{ $editingId ? 'Simpan perubahan' : 'Simpan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($interviewResultId)
        <div class="panel-modal-backdrop" wire:click.self="closeInterviewResult">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Update Hasil Interview</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Status lamaran otomatis diperbarui menjadi Sudah Interview.</p>
                    </div>
                    <button type="button" wire:click="closeInterviewResult" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveInterviewResult" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="ir-result">Hasil Akhir</label>
                        <select id="ir-result" wire:model="interviewResultForm.result" class="panel-input">
                            <option value="passed">Lulus</option>
                            <option value="failed">Gagal</option>
                            <option value="pending">Menunggu</option>
                        </select>
                        @error('interviewResultForm.result') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ir-score">Nilai (0–100)</label>
                        <input id="ir-score" type="number" step="any" min="0" max="100" wire:model="interviewResultForm.score" class="panel-input">
                        @error('interviewResultForm.score') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ir-feedback">Feedback / Catatan</label>
                        <textarea id="ir-feedback" rows="3" wire:model="interviewResultForm.feedback" class="panel-input"></textarea>
                        @error('interviewResultForm.feedback') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeInterviewResult" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Hasil</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($applyingId)
        <div class="panel-modal-backdrop" wire:click.self="closeApplyModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Realisasikan {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Perubahan akan langsung diterapkan ke profil pegawai.</p>
                    </div>
                    <button type="button" wire:click="closeApplyModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="confirmApply" class="mt-4 space-y-4">
                    @if ($this->module !== 'pensiun')
                        <div>
                            <label class="panel-label" for="ap-sk">Nomor SK Resmi</label>
                            <input id="ap-sk" type="text" wire:model="applySkNumber" class="panel-input">
                            @error('applySkNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="panel-label" for="ap-date">Tanggal Efektif</label>
                        <input id="ap-date" type="date" wire:model="applyDate" class="panel-input">
                        @error('applyDate') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ap-doc">Dokumen SK (PDF / Gambar)</label>
                        <input id="ap-doc" type="file" wire:model="applyDoc" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="mt-1 text-xs text-slate-500">Wajib bila belum ada dokumen SK pada record ini.</p>
                        @error('applyDoc') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeApplyModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Realisasikan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($rejectingId)
        <div class="panel-modal-backdrop" wire:click.self="closeRejectModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Tolak {{ $meta['label'] }}</h3>
                    <button type="button" wire:click="closeRejectModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="confirmReject" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="rj-reason">Alasan / Catatan Penolakan</label>
                        <textarea id="rj-reason" rows="3" wire:model="rejectReason" class="panel-input"></textarea>
                        @error('rejectReason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeRejectModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-danger">Tolak Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($renewingId)
        <div class="panel-modal-backdrop" wire:click.self="closeRenewModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Perpanjang Kontrak PKWT</h3>
                    <button type="button" wire:click="closeRenewModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveRenewContract" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="rn-start">Tanggal Mulai Kontrak Baru</label>
                        <input id="rn-start" type="date" wire:model="renewStartDate" class="panel-input">
                        @error('renewStartDate') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="rn-dur">Durasi (Tahun, maks. 2)</label>
                        <input id="rn-dur" type="number" min="1" max="2" wire:model="renewDuration" class="panel-input">
                        @error('renewDuration') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="rn-doc">Dokumen SK Perpanjangan</label>
                        <input id="rn-doc" type="file" wire:model="renewDoc" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('renewDoc') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeRenewModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Perpanjangan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showScheduleReportModal)
        @php
            $scheduleRoute = match ($this->module) {
                'kontrak' => 'report.contract-schedule',
                'kgb' => 'report.kgb-schedule',
                'kenaikan-golongan' => 'report.promotion-schedule',
                default => 'report.career-schedule',
            };
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeScheduleReportModal">
            <div class="panel-modal-sheet max-w-sm">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Cetak Jadwal Tahunan</h3>
                    <button type="button" wire:click="closeScheduleReportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4">
                    <label class="panel-label" for="sr-year">Pilih Tahun</label>
                    <select id="sr-year" wire:model.live="reportYear" class="panel-input">
                        @for ($y = now()->year - 1; $y <= now()->year + 5; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeScheduleReportModal" class="panel-btn-secondary">Batal</button>
                    <a href="{{ route($scheduleRoute, ['year' => $reportYear ?: now()->year]) }}" target="_blank" rel="noopener" wire:click="closeScheduleReportModal" class="panel-btn-primary">Buka PDF</a>
                </div>
            </div>
        </div>
    @endif

    @if ($showDailyReportModal)
        <div class="panel-modal-backdrop" wire:click.self="closeDailyReportModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Cetak Laporan Harian</h3>
                    <button type="button" wire:click="closeDailyReportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="dr-from">Dari Tanggal</label>
                        <input id="dr-from" type="date" wire:model.live="dailyReportFrom" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label" for="dr-to">Sampai Tanggal</label>
                        <input id="dr-to" type="date" wire:model.live="dailyReportTo" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Pegawai (Opsional)</label>
                        <x-panel.search-select model="dailyReportEmployeeId" :options="$dailyReportEmployees" :selected="$dailyReportEmployeeId" placeholder="Semua pegawai" empty-label="Semua pegawai" allow-empty live />
                    </div>
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeDailyReportModal" class="panel-btn-secondary">Batal</button>
                    <a href="{{ route('daily-reports.report', array_filter(['from_date' => $dailyReportFrom ?: null, 'to_date' => $dailyReportTo ?: null, 'employee_id' => $dailyReportEmployeeId ?: null])) }}" target="_blank" rel="noopener" wire:click="closeDailyReportModal" class="panel-btn-primary">Buka Laporan</a>
                </div>
            </div>
        </div>
    @endif

    @if ($showMassPayrollModal)
        <div class="panel-modal-backdrop" wire:click.self="closeMassPayrollModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Generasi Payroll Massal</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Hitung otomatis gaji, tunjangan, dan potongan untuk seluruh pegawai aktif.</p>
                    </div>
                    <button type="button" wire:click="closeMassPayrollModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="generateMassPayroll" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="mp-period">Periode Payroll</label>
                        <input id="mp-period" type="month" wire:model="massPayrollPeriod" class="panel-input">
                        @error('massPayrollPeriod') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeMassPayrollModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Ya, Proses Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($machineCommsId && $commsMachine)
        <div class="panel-modal-backdrop" wire:click.self="closeMachineComms">
            <div class="panel-modal-sheet max-w-3xl">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Log Komunikasi: {{ $commsMachine->name }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">SN {{ $commsMachine->serial_number }} · 50 interaksi terbaru dengan server ADMS.</p>
                    </div>
                    <button type="button" wire:click="closeMachineComms" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[600px] text-left text-xs">
                        <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Waktu</th>
                                <th class="px-3 py-2 font-semibold">Tipe / Endpoint</th>
                                <th class="px-3 py-2 font-semibold">Status</th>
                                <th class="px-3 py-2 font-semibold">Payload / Respons</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($machineCommunications as $comm)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $comm->created_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
                                    <td class="px-3 py-2 font-semibold text-slate-800">{{ $comm->getTypeLabel() }} <span class="font-normal text-slate-400">({{ $comm->method }} /{{ $comm->endpoint }})</span></td>
                                    <td class="px-3 py-2">
                                        <span @class([
                                            'panel-badge ring-1',
                                            'bg-rose-50 text-rose-700 ring-rose-200' => $comm->hasError(),
                                            'bg-emerald-50 text-emerald-700 ring-emerald-200' => ! $comm->hasError(),
                                        ])>{{ $comm->response_code ?? ($comm->hasError() ? 'ERR' : 'OK') }}</span>
                                    </td>
                                    <td class="max-w-[260px] truncate px-3 py-2 text-slate-500" title="{{ $comm->error_message ?: $comm->response_body ?: $comm->request_body }}">
                                        {{ \Illuminate\Support\Str::limit((string) ($comm->error_message ?: $comm->response_body ?: $comm->request_body ?: '—'), 80) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-8 text-center text-slate-400">Belum ada log komunikasi mesin.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeMachineComms" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showHolidayImportModal)
        <div class="panel-modal-backdrop" wire:click.self="closeHolidayImportModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Import Libur Nasional</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Ambil kalender libur nasional Indonesia dan terapkan ke jadwal khusus.</p>
                    </div>
                    <button type="button" wire:click="closeHolidayImportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="importNationalHolidays" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="hl-year">Tahun</label>
                        <select id="hl-year" wire:model="holidayYear" class="panel-input">
                            @for ($y = now()->year; $y <= now()->year + 3; $y++)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                        @error('holidayYear') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Pegawai (Opsional)</label>
                        <x-panel.search-select model="holidayEmployeeId" :options="$holidayEmployees" :selected="$holidayEmployeeId" placeholder="Semua pegawai aktif" empty-label="Semua pegawai aktif" allow-empty />
                        @error('holidayEmployeeId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="panel-check-tile">
                        <input type="checkbox" wire:model="holidaySkipExisting" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Lewati jika jadwal sudah ada
                    </label>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeHolidayImportModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Import Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1.5 text-sm text-slate-500">
                    @if ($supportsSoftDeletes)
                        Data akan dipindahkan ke arsip dan dapat dipulihkan kembali.
                    @else
                        Data yang dihapus tidak bisa dikembalikan.
                    @endif
                </p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
