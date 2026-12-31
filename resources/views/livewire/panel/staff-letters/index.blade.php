<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="exportReport" class="panel-btn-soft text-xs">
                <x-panel.icon name="printer" class="h-4 w-4" />
                Cetak Rekap PDF
            </button>
            @if ($canCreate)
                <a href="{{ \App\Support\PanelContext::route('staff-letters.create', ['type' => $type]) }}" class="panel-btn-primary">+ Buat {{ $meta['label'] }}</a>
            @endif
        </div>
    </div>

    @php
        $activeLetterFilters = (filled($search) ? 1 : 0)
            + (filled($filterStatus) ? 1 : 0)
            + (filled($filterFrom) ? 1 : 0)
            + (filled($filterTo) ? 1 : 0)
            + (filled($trashed) ? 1 : 0);
    @endphp

    <x-panel.filter
        :active="$activeLetterFilters"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' surat'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-2">
                <label class="panel-label" for="staff-letter-search">Cari</label>
                <input id="staff-letter-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nomor surat, tujuan, atau keterangan…">
            </div>
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select model="filterStatus" :options="['on progress' => 'Berlangsung', 'selesai' => 'Selesai']" :selected="$filterStatus" placeholder="Semua status" empty-label="Semua status" :searchable="false" allow-empty live />
            </div>
            <div>
                <label class="panel-label" for="sl-from">Dari Tanggal</label>
                <input id="sl-from" type="date" wire:model.live="filterFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="sl-to">Sampai Tanggal</label>
                <input id="sl-to" type="date" wire:model.live="filterTo" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Data Sampah</label>
                <x-panel.search-select model="trashed" :options="['with' => 'Aktif + Sampah', 'only' => 'Hanya Sampah']" :selected="$trashed" placeholder="Aktif saja" empty-label="Aktif saja" :searchable="false" allow-empty live />
            </div>
        </div>
        <button type="button" wire:click="resetFilters" class="mt-3 panel-action panel-action-primary px-2 py-1">Reset filter</button>
    </x-panel.filter>

    <x-panel.table-skeleton
        rows="6"
        cols="5"
        targets="perPage,search,status,year,month,trashed,resetFilters,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,status,year,month,trashed,resetFilters,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full {{ $type === 'dinas' ? 'min-w-[860px]' : 'min-w-[740px]' }} text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @foreach ($meta['columns'] as $column)
                            <th class="px-5 py-3 font-semibold">{{ $column['label'] }}</th>
                        @endforeach
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php
                            $recordId = $row->getKey();
                            $isTrashed = method_exists($row, 'trashed') && $row->trashed();
                            $extraCount = is_array($row->additional_employee_ids ?? null) ? count($row->additional_employee_ids) : 0;
                        @endphp
                        <tr wire:key="staff-letter-{{ $recordId }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            @foreach ($meta['columns'] as $column)
                                @php $value = data_get($row, $column['field']); @endphp
                                <td class="px-5 py-3" data-label="{{ $column['label'] }}">
                                    @if (($column['type'] ?? 'text') === 'date')
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        @php
                                            $class = match ((string) $value) {
                                                'selesai' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                default => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                            };
                                        @endphp
                                        <span class="panel-badge {{ $class }}">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                    @elseif (! empty($column['muted']))
                                        <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                            {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 50) : '—' }}
                                        </span>
                                    @else
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        </span>
                                        @if (! empty($column['primary']) && $isTrashed)
                                            <span class="ml-1 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Sampah</span>
                                        @endif
                                        @if (in_array($column['field'], ['assigningEmployee.name', 'employee.name'], true) && $extraCount > 0)
                                            <span class="ml-1 text-xs text-slate-500">+{{ $extraCount }} pengikut</span>
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3" data-label="Aksi">
                                <div class="flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openView({{ $recordId }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restore({{ $recordId }})" class="panel-action panel-action-success">Pulihkan</button>
                                            <button type="button" wire:click="forceDelete({{ $recordId }})" wire:confirm="Hapus permanen surat ini beserta file lampirannya?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                        @endif
                                    @else
                                        @if ($row->pdf_file_path)
                                            <a href="{{ \App\Support\PanelFiles::url($row->pdf_file_path) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary">PDF</a>
                                            <button type="button" wire:click="generatePdf({{ $recordId }})" class="panel-action panel-action-neutral" title="Buat ulang PDF">Ulang PDF</button>
                                        @else
                                            <button type="button" wire:click="generatePdf({{ $recordId }})" class="panel-action panel-action-primary">Buat PDF</button>
                                        @endif

                                        @if ($canUpdate && $row->status !== 'selesai')
                                            <button type="button" wire:click="openUpload({{ $recordId }}, 'signed')" class="panel-action panel-action-neutral">Arsip TTD</button>
                                            <button type="button" wire:click="openUpload({{ $recordId }}, 'visit')" class="panel-action panel-action-success">Selesaikan</button>
                                            <a href="{{ \App\Support\PanelContext::route('staff-letters.edit', ['type' => $type, 'letter' => $recordId]) }}" class="panel-action panel-action-primary">Edit</a>
                                        @endif

                                        @if ($canDelete && $row->status !== 'selesai' && ! $row->signed_file_path && ! $row->visit_file_path)
                                            <button type="button" wire:click="confirmDelete({{ $recordId }})" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($meta['columns']) + 1 }}" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada {{ $meta['label'] }}.</td>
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
                        <p class="mt-0.5 text-xs text-slate-500">{{ $viewing->registration_number }}</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <dl class="mt-4 grid gap-3 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Periode</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">
                            {{ $viewing->start_date?->translatedFormat('d M Y') ?? '—' }} – {{ $viewing->end_date?->translatedFormat('d M Y') ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $viewing->status === 'selesai' ? 'Selesai' : 'Berlangsung' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pegawai Utama</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $this->type === 'tugas' ? ($viewing->assigningEmployee?->name ?? '—') : ($viewing->employee?->name ?? '—') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Penandatangan</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $viewing->signatory_name ?: ($viewing->signatoryEmployee?->name ?? '—') }} ({{ $viewing->signatory_position ?: '—' }})</dd>
                    </div>
                    @if ($this->type === 'dinas')
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tujuan</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">{{ $viewing->destination ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Biaya</dt>
                            <dd class="mt-0.5 font-bold text-brand-700 tabular-nums">Rp {{ number_format((float) ($viewing->total_cost ?? 0), 0, ',', '.') }}</dd>
                        </div>
                    @endif
                </dl>

                @if (is_array($viewing->additional_employees_detail) && count($viewing->additional_employees_detail) > 0)
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Pengikut / Pegawai Tambahan</h4>
                        <ul class="mt-2 space-y-1 text-sm text-slate-700">
                            @foreach ($viewing->additional_employees_detail as $item)
                                <li>• {{ $employees[$item['employee_id'] ?? ''] ?? 'Pegawai #'.($item['employee_id'] ?? '-') }} — {{ $item['position'] ?? '—' }}
                                    @if ($this->type === 'dinas' && isset($item['pocket_money_cost']))
                                        <span class="text-xs text-slate-500">(Rp {{ number_format((float) $item['pocket_money_cost'], 0, ',', '.') }}/hari)</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($viewing->pdf_file_path)
                        <a href="{{ \App\Support\PanelFiles::url($viewing->pdf_file_path) }}" target="_blank" rel="noopener" class="panel-btn-soft panel-btn-sm">PDF Surat</a>
                    @endif
                    @if ($viewing->signed_file_path)
                        <a href="{{ \App\Support\PanelFiles::url($viewing->signed_file_path) }}" target="_blank" rel="noopener" class="panel-btn-soft panel-btn-sm">Arsip TTD</a>
                    @endif
                    @if ($viewing->visit_file_path)
                        <a href="{{ \App\Support\PanelFiles::url($viewing->visit_file_path) }}" target="_blank" rel="noopener" class="panel-btn-soft panel-btn-sm">Bukti Kunjungan</a>
                    @endif
                </div>

                @if ($this->type === 'dinas' && is_array($viewing->bukti_realisasi) && count($viewing->bukti_realisasi) > 0)
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Bukti Realisasi</h4>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach ($viewing->bukti_realisasi as $bukti)
                                <li class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2">
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $bukti['nama_dokumen'] ?? 'Bukti' }}</p>
                                        <p class="text-xs text-slate-500">Rp {{ number_format((float) ($bukti['nominal'] ?? 0), 0, ',', '.') }} @if (! empty($bukti['keterangan'])) · {{ $bukti['keterangan'] }} @endif</p>
                                    </div>
                                    @if (! empty($bukti['foto_bukti']))
                                        <a href="{{ \App\Support\PanelFiles::url($bukti['foto_bukti']) }}" target="_blank" rel="noopener" class="panel-action panel-action-primary">Lihat Bukti</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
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
            <div class="panel-modal-sheet max-w-4xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Buat' }} {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Lengkapi informasi surat, pengikut, dan penandatangan.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @php $fname = $field['name']; @endphp

                        @if ($fname === 'signatory_employee_id' && ! empty($form['is_manual_signatory']))
                            @continue
                        @endif
                        @if (in_array($fname, ['signatory_name', 'signatory_position'], true) && empty($form['is_manual_signatory']))
                            @continue
                        @endif

                        <div class="{{ in_array($field['type'], ['textarea', 'toggle'], true) ? 'sm:col-span-2' : '' }}">
                            @if ($field['type'] === 'toggle')
                                <label class="panel-check-tile">
                                    <input type="checkbox" wire:model.live="form.{{ $fname }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                                    <span>{{ $field['label'] }}</span>
                                </label>
                            @else
                                <label class="panel-label">{{ $field['label'] }}</label>

                                @if ($fname === 'shs_category' && $this->type === 'dinas')
                                    <x-panel.search-select
                                        model="form.shs_category"
                                        :options="$shsCategories"
                                        :selected="$form['shs_category'] ?? ''"
                                        placeholder="Pilih kategori SHS…"
                                        empty-label="Tanpa SHS"
                                        allow-empty
                                        live
                                    />
                                @elseif ($fname === 'shs_location' && $this->type === 'dinas')
                                    <x-panel.search-select
                                        model="form.shs_location"
                                        :options="$shsLocationOptions"
                                        :selected="$form['shs_location'] ?? ''"
                                        placeholder="Pilih zona/wilayah SHS…"
                                        empty-label="Tanpa lokasi SHS"
                                        allow-empty
                                        live
                                    />
                                @elseif ($field['type'] === 'textarea')
                                    <textarea wire:model="form.{{ $fname }}" rows="3" class="panel-input"></textarea>
                                @elseif ($field['type'] === 'employee')
                                    <x-panel.search-select
                                        :model="'form.'.$fname"
                                        :options="$fname === 'signatory_employee_id' ? $signatories : $employees"
                                        :selected="$form[$fname] ?? ''"
                                        placeholder="Pilih pegawai…"
                                        empty-label="Pilih pegawai…"
                                        search-placeholder="Cari nama pegawai…"
                                        allow-empty
                                        live
                                    />
                                @elseif ($field['type'] === 'position')
                                    <x-panel.search-select
                                        :model="'form.'.$fname"
                                        :options="$positions"
                                        :selected="$form[$fname] ?? ''"
                                        placeholder="Pilih jabatan…"
                                        empty-label="Pilih jabatan…"
                                        search-placeholder="Cari jabatan…"
                                        allow-empty
                                    />
                                @elseif ($field['type'] === 'date')
                                    <input type="date" wire:model.live="form.{{ $fname }}" class="panel-input">
                                @else
                                    <input type="text" wire:model="form.{{ $fname }}" class="panel-input">
                                @endif
                            @endif

                            @error('form.'.$fname) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    {{-- Repeater Pegawai Tambahan --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:col-span-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-900">Pegawai Tambahan / Pengikut</p>
                                <p class="text-xs text-slate-500">Jabatan dan uang saku SHS terisi otomatis saat memilih pegawai.</p>
                            </div>
                            <button type="button" wire:click="addAdditionalEmployee" class="panel-btn-soft panel-btn-sm">+ Tambah Pengikut</button>
                        </div>

                        @if ($additionalEmployees !== [])
                            <div class="mt-3 space-y-3">
                                @foreach ($additionalEmployees as $idx => $row)
                                    <div wire:key="add-emp-{{ $idx }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-12 sm:items-end">
                                        <div class="{{ $this->type === 'dinas' ? 'sm:col-span-5' : 'sm:col-span-7' }}">
                                            <label class="panel-label text-xs">Pegawai</label>
                                            <x-panel.search-select
                                                :model="'additionalEmployees.'.$idx.'.employee_id'"
                                                :options="$employees"
                                                :selected="$row['employee_id'] ?? ''"
                                                placeholder="Pilih pegawai…"
                                                empty-label="Pilih pegawai…"
                                                search-placeholder="Cari pegawai…"
                                                allow-empty
                                                live
                                            />
                                        </div>
                                        <div class="{{ $this->type === 'dinas' ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                                            <label class="panel-label text-xs">Jabatan</label>
                                            <input type="text" wire:model="additionalEmployees.{{ $idx }}.position" class="panel-input" placeholder="Otomatis">
                                        </div>
                                        @if ($this->type === 'dinas')
                                            <div class="sm:col-span-3">
                                                <label class="panel-label text-xs">Uang Saku/Hari</label>
                                                <input type="number" readonly wire:model="additionalEmployees.{{ $idx }}.pocket_money_cost" class="panel-input bg-slate-50 tabular-nums">
                                            </div>
                                        @endif
                                        <div class="sm:col-span-1 text-right">
                                            <button type="button" wire:click="removeAdditionalEmployee({{ $idx }})" class="panel-action panel-action-danger" title="Hapus baris">Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($this->type === 'dinas')
                        {{-- Biaya & Ringkasan SHS --}}
                        <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 sm:col-span-2">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="panel-label" for="acc-cost">Biaya Akomodasi &amp; Cadangan (Rp)</label>
                                    <input id="acc-cost" type="number" step="any" min="0" wire:model.live.debounce.400ms="form.accommodation_reserve_cost" class="panel-input tabular-nums">
                                    <p class="mt-1 text-xs text-slate-500">Gabungan hotel dan uang cadangan (input manual).</p>
                                </div>
                                <div class="rounded-xl border border-brand-200 bg-white p-3 text-sm">
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Ringkasan Biaya Otomatis</p>
                                    <div class="mt-2 space-y-1 text-xs text-slate-600">
                                        <p class="flex justify-between"><span>Durasi × Jumlah Orang</span><span class="font-semibold text-slate-900 tabular-nums">{{ (int) ($form['trip_duration_days'] ?? 0) }} hari × {{ (int) ($form['total_employees'] ?? 0) }} orang</span></p>
                                        <p class="flex justify-between"><span>Uang Saku Utama / Hari</span><span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) ($form['pocket_money_cost'] ?? 0), 0, ',', '.') }}</span></p>
                                        <p class="flex justify-between"><span>Akomodasi &amp; Cadangan</span><span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) ($form['accommodation_reserve_cost'] ?? 0), 0, ',', '.') }}</span></p>
                                        <p class="flex justify-between border-t border-slate-100 pt-1.5 text-sm font-bold text-brand-700"><span>Total Estimasi</span><span class="tabular-nums">Rp {{ number_format((float) ($form['total_cost'] ?? 0), 0, ',', '.') }}</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Bukti Realisasi Repeater --}}
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:col-span-2">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Bukti Realisasi SPPD</p>
                                    <p class="text-xs text-slate-500">Unggah kwitansi/bukti perjalanan dinas (opsional saat pembuatan).</p>
                                </div>
                                <button type="button" wire:click="addBuktiRealisasi" class="panel-btn-soft panel-btn-sm">+ Tambah Bukti</button>
                            </div>

                            @if ($buktiRealisasi !== [])
                                <div class="mt-3 space-y-3">
                                    @foreach ($buktiRealisasi as $idx => $item)
                                        <div wire:key="bukti-{{ $idx }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-2">
                                            <div>
                                                <label class="panel-label text-xs">Nama Dokumen</label>
                                                <input type="text" wire:model="buktiRealisasi.{{ $idx }}.nama_dokumen" class="panel-input" placeholder="Contoh: Kwitansi Hotel">
                                            </div>
                                            <div>
                                                <label class="panel-label text-xs">Nominal (Rp)</label>
                                                <input type="number" step="any" min="0" wire:model="buktiRealisasi.{{ $idx }}.nominal" class="panel-input tabular-nums">
                                            </div>
                                            <div>
                                                <label class="panel-label text-xs">Foto / File Bukti</label>
                                                <input type="file" wire:model="buktiUploads.{{ $idx }}" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2 text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-600 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white">
                                                @if (! empty($item['foto_bukti']))
                                                    <a href="{{ \App\Support\PanelFiles::url($item['foto_bukti']) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:underline">Lihat file tersimpan</a>
                                                @endif
                                            </div>
                                            <div class="flex flex-col justify-between gap-2">
                                                <div>
                                                    <label class="panel-label text-xs">Keterangan</label>
                                                    <input type="text" wire:model="buktiRealisasi.{{ $idx }}.keterangan" class="panel-input">
                                                </div>
                                                <div class="text-right">
                                                    <button type="button" wire:click="removeBuktiRealisasi({{ $idx }})" class="panel-action panel-action-danger">Hapus Bukti</button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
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

    @if ($uploadingId && $uploading)
        <div class="panel-modal-backdrop" wire:click.self="cancelUpload">
            <div class="panel-modal-sheet {{ $uploadKind === 'visit' && $type === 'dinas' ? 'max-w-2xl' : 'max-w-md' }}">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-[var(--color-text-primary)]">
                            {{ $uploadKind === 'signed' ? 'Unggah Arsip TTD' : 'Selesaikan '.$meta['label'] }}
                        </h3>
                        <p class="mt-0.5 text-sm text-[var(--color-text-secondary)]">Surat <span class="font-semibold text-[var(--color-text-primary)]">{{ $uploading->registration_number }}</span></p>
                    </div>
                    <button type="button" wire:click="cancelUpload" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">
                            {{ $uploadKind === 'signed' ? 'Arsip Surat Bertanda Tangan' : 'Arsip Kunjungan / Surat TTD'.($uploading->signed_file_path ? ' (opsional bila arsip TTD sudah diunggah)' : ' (wajib)') }}
                        </label>
                        <x-panel.file-camera model="uploadFile" />
                    </div>

                    @if ($uploadKind === 'visit' && $type === 'dinas')
                        <div class="rounded-2xl border border-[var(--color-border-default)] bg-[var(--color-surface-subtle)]/50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-[var(--color-text-primary)]">Bukti Realisasi SPPD</p>
                                    <p class="text-xs text-[var(--color-text-muted)]">Unggah kwitansi/nota via file atau kamera (otomatis dioptimalkan ke WebP).</p>
                                </div>
                                <button type="button" wire:click="addCompletionBukti" class="panel-btn-soft panel-btn-sm">+ Tambah Bukti</button>
                            </div>

                            <div class="mt-3 space-y-3">
                                @foreach ($completionBukti as $idx => $item)
                                    <div wire:key="completion-bukti-{{ $idx }}" class="grid gap-3 rounded-xl border border-[var(--color-border-default)] bg-[var(--color-surface-card)] p-3 sm:grid-cols-2">
                                        <div>
                                            <label class="panel-label text-xs">Nama Dokumen</label>
                                            <input type="text" wire:model="completionBukti.{{ $idx }}.nama_dokumen" class="panel-input" placeholder="Contoh: Kwitansi Hotel">
                                        </div>
                                        <div>
                                            <label class="panel-label text-xs">Nominal (Rp)</label>
                                            <input type="number" step="any" min="0" wire:model="completionBukti.{{ $idx }}.nominal" class="panel-input tabular-nums">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="panel-label text-xs">Foto / File Bukti</label>
                                            <x-panel.file-camera :model="'completionBuktiUploads.'.$idx" />
                                            @if (! empty($item['foto_bukti']))
                                                <a href="{{ \App\Support\PanelFiles::url($item['foto_bukti']) }}" target="_blank" rel="noopener" class="mt-1.5 inline-block text-xs font-semibold text-[var(--color-brand-soft-text)] hover:underline">Lihat file tersimpan</a>
                                            @endif
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-end justify-between gap-2">
                                            <div class="flex-1">
                                                <label class="panel-label text-xs">Keterangan</label>
                                                <input type="text" wire:model="completionBukti.{{ $idx }}.keterangan" class="panel-input">
                                            </div>
                                            <button type="button" wire:click="removeCompletionBukti({{ $idx }})" class="panel-action panel-action-danger">Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelUpload" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="saveUpload" class="panel-btn-primary" wire:loading.attr="disabled">
                        {{ $uploadKind === 'signed' ? 'Unggah Arsip' : 'Simpan & Selesaikan' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1 text-sm text-slate-500">Surat <span class="font-semibold text-slate-700">{{ $deleting->registration_number }}</span> akan dipindahkan ke sampah.</p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
