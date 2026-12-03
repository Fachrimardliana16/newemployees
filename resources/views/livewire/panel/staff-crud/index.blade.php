<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canCreate)
                <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Tambah {{ $meta['label'] }}</button>
            @endif
            @foreach ($meta['reports'] ?? [] as $report)
                <a href="{{ route($report['route'], $report['params'] ?? []) }}" target="_blank" class="panel-btn-secondary">{{ $report['label'] }}</a>
            @endforeach
            @if ($module === 'jadwal-khusus' && $canCreate)
                <button type="button" wire:click="openHolidayImport" class="panel-btn-secondary">Import Libur Nasional</button>
            @endif
            @if ($module === 'mesin-absensi' && $canUpdate)
                <button type="button" wire:click="syncAllMachines" wire:confirm="Kirim perintah tarik data ke semua mesin online?" class="panel-btn-secondary">Auto-Sync Semua Mesin</button>
                <button type="button" wire:click="fixAllMachineClocks" wire:confirm="Kirim perintah restart ke semua mesin yang jamnya tidak sinkron?" class="panel-btn-secondary">Perbaiki Semua Jam</button>
            @endif
        </div>
    </div>

    @php($statsCards = ! empty($interviewStats) ? $interviewStats : $moduleStats)
    @if (! empty($statsCards))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statsCards as $stat)
                <x-panel.stat-card :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" :icon="$stat['icon']" />
            @endforeach
        </div>
    @endif

    @if ($readOnly)
        <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            Modul ini hanya dapat dilihat. Proses payroll dihitung oleh sistem dan tidak boleh diubah manual.
        </div>
    @endif

    @if ($module === 'interview')
        <div class="flex flex-wrap gap-2">
            @foreach (['' => 'Semua', 'scheduled' => 'Terjadwal', 'passed' => 'Lulus', 'failed' => 'Tidak Lulus', 'pending' => 'Menunggu'] as $key => $label)
                <button type="button" wire:click="$set('interviewTab', '{{ $key }}')" @class([
                    'rounded-xl px-3 py-1.5 text-xs font-semibold transition',
                    'bg-brand-700 text-white' => $interviewTab === $key,
                    'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => $interviewTab !== $key,
                ])>{{ $label }}</button>
            @endforeach
        </div>
    @endif

    @if ($hasAppliedTab)
        <div class="flex flex-wrap gap-2">
            @foreach (['' => 'Semua', 'pending' => 'Usulan', 'applied' => 'Selesai'] as $key => $label)
                <button type="button" wire:click="$set('appliedTab', '{{ $key }}')" @class([
                    'rounded-xl px-3 py-1.5 text-xs font-semibold transition',
                    'bg-brand-700 text-white' => $appliedTab === $key,
                    'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => $appliedTab !== $key,
                ])>{{ $label }}</button>
            @endforeach
        </div>
    @endif

    <x-panel.filter
        :active="filled($search) + filled($interviewResultFilter) + count(array_filter($filterValues)) + filled($dateFrom) + filled($dateTo) + filled($trashedFilter)"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="panel-label" for="staff-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="staff-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nama pegawai atau kata kunci…">
                </div>
            </div>
            @if ($module === 'interview')
                <div>
                    <label class="panel-label" for="interview-result-filter">Hasil</label>
                    <select id="interview-result-filter" wire:model.live="interviewResultFilter" class="panel-input">
                        <option value="">Semua hasil</option>
                        <option value="pending">Menunggu</option>
                        <option value="passed">Lulus</option>
                        <option value="failed">Gagal</option>
                    </select>
                </div>
            @endif

            @foreach ($meta['filters'] ?? [] as $filterField => $filter)
                <div>
                    <label class="panel-label" for="filter-{{ $filterField }}">{{ $filter['label'] }}</label>
                    <select id="filter-{{ $filterField }}" wire:model.live="filterValues.{{ $filterField }}" class="panel-input">
                        <option value="">Semua</option>
                        @php($filterOptions = is_callable($filter['options'] ?? null) ? ($filter['options'])() : ($filter['options'] ?? []))
                        @foreach ($filterOptions as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach

            @if (! empty($meta['filter_date']))
                <div>
                    <label class="panel-label" for="filter-date-from">Dari Tanggal</label>
                    <input id="filter-date-from" type="date" wire:model.live="dateFrom" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="filter-date-to">Sampai Tanggal</label>
                    <input id="filter-date-to" type="date" wire:model.live="dateTo" class="panel-input">
                </div>
            @endif

            @if ($supportsTrashed)
                <div>
                    <label class="panel-label" for="filter-trashed">Data Terhapus</label>
                    <select id="filter-trashed" wire:model.live="trashedFilter" class="panel-input">
                        <option value="">Tidak termasuk</option>
                        <option value="with">Termasuk terhapus</option>
                        <option value="only">Hanya terhapus</option>
                    </select>
                </div>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
            <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:text-brand-800">Reset</button>
        </div>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} data dipilih</span>
            @if ($canDelete && $trashedFilter !== 'only')
                <button type="button" wire:click="bulkDelete" wire:confirm="Hapus data terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus terpilih</button>
            @endif
            @if ($module === 'mesin-absensi' && $canUpdate)
                <button type="button" wire:click="bulkMachineCommand('sync_logs')" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white">Tarik data</button>
                <button type="button" wire:click="bulkMachineCommand('sync_users')" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white">Tarik user</button>
                <button type="button" wire:click="bulkMachineCommand('check_time')" class="rounded-lg bg-slate-600 px-3 py-1.5 text-xs font-semibold text-white">Cek jam</button>
                <button type="button" wire:click="bulkMachineCommand('restart')" wire:confirm="Restart semua mesin terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Restart</button>
            @endif
            @if ($supportsTrashed && $canDelete)
                @if ($trashedFilter !== '')
                    <button type="button" wire:click="bulkRestoreRecords" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan terpilih</button>
                @endif
                @if ($trashedFilter === 'only' || $trashedFilter === 'with')
                    <button type="button" wire:click="bulkForceDeleteRecords" wire:confirm="Hapus permanen data terpilih?" class="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-semibold text-white">Hapus permanen terpilih</button>
                @endif
            @endif
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[1080px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        @foreach ($meta['columns'] as $column)
                            <th class="px-5 py-3 font-semibold">{{ $column['label'] }}</th>
                        @endforeach
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php($recordId = $row->getKey())
                        @php($isTrashed = method_exists($row, 'trashed') && $row->trashed())
                    <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $recordId }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            </td>
                            @foreach ($meta['columns'] as $column)
                                @php($value = data_get($row, $column['field']))
                                <td class="px-5 py-3" data-label="{{ $column['label'] }}">
                                    @if (($column['type'] ?? 'text') === 'boolean')
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $value,
                                            'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $value,
                                        ])>{{ $value ? 'Ya' : 'Tidak' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'date')
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900">{{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'image')
                                        @if ($value)
                                            <a href="{{ \App\Support\PanelFiles::url($value) }}" target="_blank" class="inline-block">
                                                <img src="{{ \App\Support\PanelFiles::url($value) }}" alt="" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">
                                            </a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    @elseif (($column['type'] ?? 'text') === 'datetime')
                                        <span class="text-slate-600">{{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y H:i') : '—' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $column['map'][$value ?? ''] ?? ($value ?: '—') }}</span>
                                    @else
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    @if ($module === 'interview')
                                        <x-panel.action-button icon="eye" label="Lihat interview" wire:click="openInterviewView({{ $recordId }})" />
                                        @if ($canUpdate)
                                            <x-panel.action-button icon="pencil" label="Update hasil" tone="emerald" wire:click="openInterviewResult({{ $recordId }})" />
                                        @endif
                                        @if (($row->status ?? null) === 'completed')
                                            <x-panel.action-button icon="printer" label="Cetak hasil" href="{{ route('job-applications.print-interview-result', $row->job_application_id) }}" target="_blank" />
                                        @endif
                                    @else
                                        @if ($module === 'mesin-absensi' && ! $isTrashed)
                                            <x-panel.action-button icon="cog" label="Perintah mesin & log" tone="brand" wire:click="openMachineCommands({{ $recordId }})" />
                                        @endif
                                        <x-panel.action-button icon="eye" label="Lihat detail" wire:click="openDetail({{ $recordId }})" />
                                    @endif

                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <x-panel.action-button icon="arrow-path" label="Pulihkan" tone="emerald" wire:click="restoreRecord({{ $recordId }})" />
                                            <x-panel.action-button icon="trash" label="Hapus permanen" tone="rose" wire:click="forceDeleteRecord({{ $recordId }})" wire:confirm="Hapus permanen data ini?" />
                                        @endif
                                    @else
                                        @if ($module === 'kontrak' && $canUpdate && $row->is_active && $row->masterAgreement && stripos((string) $row->masterAgreement->name, 'PKWT') !== false && stripos((string) $row->masterAgreement->name, 'PKWTT') === false)
                                            <x-panel.action-button icon="arrow-path" label="Perpanjang kontrak" tone="amber" wire:click="openRenew({{ $recordId }})" />
                                        @endif

                                        @if ($module === 'kenaikan-golongan' && $canUpdate && ($row->status ?? null) === 'submitted')
                                            <x-panel.action-button icon="check" label="Setujui" tone="emerald" wire:click="approvePromotion({{ $recordId }})" wire:confirm="Setujui kenaikan golongan ini?" />
                                            <x-panel.action-button icon="x" label="Tolak" tone="rose" wire:click="openRejectPromotion({{ $recordId }})" />
                                        @endif

                                        @if ($canApply && ! (bool) ($row->is_applied ?? false))
                                            <x-panel.action-button icon="check" label="Realisasi" tone="emerald" wire:click="openApply({{ $recordId }})" />
                                        @endif
                                        @if ($canUpdate)
                                            <x-panel.action-button icon="pencil" label="Edit" tone="brand" wire:click="openEdit({{ $recordId }})" />
                                        @endif
                                        @if ($canDelete)
                                            <x-panel.action-button icon="trash" label="Hapus" tone="rose" wire:click="confirmDelete({{ $recordId }})" />
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($meta['columns']) + 2 }}" class="px-5 py-12 text-center text-sm text-slate-400">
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

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}</h3>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        <div class="{{ in_array($field['type'], ['textarea'], true) ? 'sm:col-span-2' : '' }}">
                            @if ($field['type'] === 'toggle')
                                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                    <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                                    {{ $field['label'] }}
                                </label>
                            @else
                                <label class="panel-label">{{ $field['label'] }}</label>

                                @if ($field['type'] === 'textarea')
                                    <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                @elseif (in_array($field['type'], ['select', 'employee'], true))
                                    @php($options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []))
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$options"
                                        :selected="$form[$field['name']] ?? ''"
                                        :placeholder="'Pilih '.$field['label']"
                                        :empty-label="'Pilih '.$field['label']"
                                        :search-placeholder="'Cari '.$field['label'].'…'"
                                        allow-empty
                                        live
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
                                        class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700"
                                    >
                                    <p class="mt-1 text-xs text-slate-400">Maks. 10 MB ({{ $field['mimes'] }}).</p>
                                    @if (! empty($existing[$field['name']]))
                                        <a href="{{ \App\Support\PanelFiles::url($existing[$field['name']]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:text-brand-800">File sudah ada — lihat</a>
                                    @endif
                                @else
                                    <input type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @endif
                            @endif

                            @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                            @error('uploads.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">{{ $editingId ? 'Simpan perubahan' : 'Simpan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showInterviewResult)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Update Hasil Interview</h3>
                <form wire:submit="saveInterviewResult" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Hasil</label>
                        <select wire:model="interviewResultForm.result" class="panel-input">
                            <option value="passed">Lulus</option>
                            <option value="failed">Gagal</option>
                        </select>
                        @error('interviewResultForm.result') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Nilai</label>
                        <input type="number" wire:model="interviewResultForm.score" class="panel-input">
                        @error('interviewResultForm.score') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Feedback / Catatan</label>
                        <textarea wire:model="interviewResultForm.feedback" rows="3" class="panel-input"></textarea>
                        @error('interviewResultForm.feedback') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeInterviewResult" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Hasil</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showInterviewView && $viewInterview)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Detail Proses Interview</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($viewInterviewFields as $label => $value)
                        <div class="{{ in_array($label, ['Catatan Internal', 'Feedback'], true) ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeInterviewView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showApply && $applyConfig)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Realisasi {{ $meta['label'] }}</h3>
                <form wire:submit="saveApply" class="mt-4 space-y-4">
                    @if ($applyConfig['number'])
                        <div>
                            <label class="panel-label">{{ $applyConfig['number_label'] }}</label>
                            <input type="text" wire:model="applyForm.number" class="panel-input">
                            @error('applyForm.number') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="panel-label">{{ $applyConfig['date_label'] }}</label>
                        <input type="date" wire:model="applyForm.date" class="panel-input">
                        @error('applyForm.date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($module === 'kgb')
                        <div>
                            <label class="panel-label">Keterangan Tambahan</label>
                            <textarea wire:model="applyForm.notes" rows="2" class="panel-input"></textarea>
                        </div>
                    @endif
                    <div>
                        <label class="panel-label">{{ $applyConfig['doc_label'] }}</label>
                        <input type="file" wire:model="applyUploads.{{ $applyConfig['doc'] }}" accept=".pdf,.jpg,.jpeg,.png" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                        <p class="mt-1 text-xs text-slate-400">PDF/JPG/PNG, maks. 10 MB.</p>
                        @error('applyUploads.'.$applyConfig['doc']) <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeApply" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Realisasi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showRenew)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Perpanjang Kontrak</h3>
                <p class="mt-1 text-sm text-slate-500">Kontrak baru dibuat dan kontrak lama dinonaktifkan.</p>
                <form wire:submit="saveRenew" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Tanggal Mulai Kontrak Baru</label>
                        <input type="date" wire:model="renewForm.new_start_date" class="panel-input">
                        @error('renewForm.new_start_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Durasi Kontrak Baru (tahun)</label>
                        <input type="number" min="1" max="2" wire:model="renewForm.new_duration" class="panel-input">
                        @error('renewForm.new_duration') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Catatan Perpanjangan</label>
                        <textarea wire:model="renewForm.notes" rows="2" class="panel-input"></textarea>
                    </div>
                    <div>
                        <label class="panel-label">Dokumen Kontrak Baru (PDF)</label>
                        <input type="file" wire:model="renewUploads.docs" accept=".pdf" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                        @error('renewUploads.docs') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeRenew" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Perpanjang Kontrak</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showRejectPromotion)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Tolak Kenaikan Golongan</h3>
                <form wire:submit="saveRejectPromotion" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Alasan Penolakan</label>
                        <textarea wire:model="rejectionNote" rows="3" class="panel-input"></textarea>
                        @error('rejectionNote') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeRejectPromotion" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary bg-rose-600 hover:bg-rose-700">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showDetail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($detailFields as $label => $value)
                        <div class="{{ is_scalar($value) && mb_strlen((string) $value) > 80 ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ is_scalar($value) || $value === null ? (filled($value) ? $value : '—') : json_encode($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeDetail" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showMachineCommands && $machineCommandId)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Perintah Mesin</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $machineCommandName }}</p>
                    </div>
                    <button type="button" wire:click="closeMachineCommands" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                @if ($canUpdate)
                    <div class="mt-5 grid gap-2 sm:grid-cols-2">
                        <button type="button" wire:click="machineCommand({{ $machineCommandId }}, 'sync_logs')" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <x-panel.icon name="download" class="h-4 w-4 text-amber-600" />
                            Tarik Data Absensi
                        </button>
                        <button type="button" wire:click="machineCommand({{ $machineCommandId }}, 'sync_users')" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <x-panel.icon name="users" class="h-4 w-4 text-sky-600" />
                            Tarik Data User
                        </button>
                        <button type="button" wire:click="machineCommand({{ $machineCommandId }}, 'check_time')" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <x-panel.icon name="clock" class="h-4 w-4 text-slate-500" />
                            Cek Jam Mesin
                        </button>
                        <button type="button" wire:click="machineCommand({{ $machineCommandId }}, 'set_time')" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <x-panel.icon name="clock" class="h-4 w-4 text-indigo-600" />
                            Paksa Set Waktu
                        </button>
                        <button type="button" wire:click="machineCommand({{ $machineCommandId }}, 'restart')" wire:confirm="Restart mesin ini?" class="flex items-center gap-2 rounded-xl border border-rose-200 px-3 py-2.5 text-left text-xs font-semibold text-rose-700 transition hover:bg-rose-50 sm:col-span-2">
                            <x-panel.icon name="arrow-path" class="h-4 w-4" />
                            Restart Mesin
                        </button>
                    </div>
                @endif

                <button type="button" wire:click="openMachineCommunications({{ $machineCommandId }})" class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    <x-panel.icon name="server-stack" class="h-4 w-4" />
                    Lihat Log Komunikasi & Riwayat Perintah
                </button>

                <div class="mt-5 flex justify-end">
                    <button type="button" wire:click="closeMachineCommands" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showHolidayImport)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Import Libur Nasional</h3>
                <p class="mt-1 text-sm text-slate-500">Ambil data libur nasional Indonesia dan terapkan ke jadwal khusus pegawai.</p>
                <form wire:submit="saveHolidayImport" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Tahun</label>
                        <select wire:model="holidayForm.year" class="panel-input">
                            @for ($year = now()->year - 1; $year <= now()->year + 3; $year++)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endfor
                        </select>
                        @error('holidayForm.year') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Pegawai</label>
                        <x-panel.multi-select
                            model="holidayForm.employees"
                            :options="$holidayEmployees->all()"
                            :selected="$holidayForm['employees'] ?? []"
                            placeholder="Semua pegawai"
                            search-placeholder="Cari nama pegawai…"
                        />
                        <p class="mt-1 text-xs text-slate-400">Kosongkan untuk menerapkan ke semua pegawai.</p>
                        @error('holidayForm.employees.*') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" wire:model="holidayForm.skip_existing" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                        Lewati jika jadwal pada tanggal tersebut sudah ada
                    </label>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeHolidayImport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($machineCommunicationId)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Log Komunikasi Mesin</h3>
                @if (! empty($machineCommands))
                    <div class="mt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Perintah Terakhir</h4>
                        <div class="mt-2 space-y-1">
                            @foreach ($machineCommands as $command)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                                    <span class="font-mono text-slate-700">{{ $command['command'] }}</span>
                                    <span class="font-semibold text-slate-500">{{ $command['status'] }} · {{ $command['time'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="mt-4 space-y-2">
                    @forelse ($machineCommunications as $communication)
                        <div class="rounded-xl border border-slate-200 p-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $communication['direction'] }}</span>
                                <span class="text-xs text-slate-400">{{ $communication['time'] }}</span>
                            </div>
                            @if ($communication['message'] !== '')
                                <p class="mt-1 whitespace-pre-line break-words text-xs text-slate-500">{{ $communication['message'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-400">Belum ada komunikasi tercatat.</p>
                    @endforelse
                </div>
                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeMachineCommunications" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1 text-sm text-slate-500">Data yang dihapus tidak bisa dikembalikan.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
