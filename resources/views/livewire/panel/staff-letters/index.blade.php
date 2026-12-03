<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canCreate)
                <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Buat {{ $meta['label'] }}</button>
            @endif
            <button type="button" wire:click="openReport" class="panel-btn-secondary">Cetak Report</button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="panel-card p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $stat['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-panel.icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <x-panel.filter
        :active="filled($search) + filled($statusFilter) + filled($employeeFilter) + filled($positionFilter) + filled($dateFrom) + filled($dateTo) + filled($trashed)"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' surat'"
    >
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label class="panel-label" for="staff-letter-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="staff-letter-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nomor surat, pegawai, atau keterangan…">
                </div>
            </div>
            <div>
                <label class="panel-label">Status</label>
                <select wire:model.live="statusFilter" class="panel-input">
                    <option value="">Semua status</option>
                    <option value="on progress">Berlangsung</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            <div>
                <label class="panel-label">Pegawai</label>
                <select wire:model.live="employeeFilter" class="panel-input">
                    <option value="">Semua pegawai</option>
                    @foreach ($employees as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($type === 'tugas')
                <div>
                    <label class="panel-label">Jabatan</label>
                    <select wire:model.live="positionFilter" class="panel-input">
                        <option value="">Semua jabatan</option>
                        @foreach ($positions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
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
            <div>
                <label class="panel-label">Baris</label>
                <select wire:model.live="perPage" class="panel-input">
                    @foreach ([15, 25, 50, 100] as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} surat dipilih</span>
            @if ($canDelete)
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkDelete" wire:confirm="Hapus surat terpilih yang belum ditandatangani?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus terpilih</button>
                @endif
                @if ($trashed !== '')
                    <button type="button" wire:click="bulkRestore" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan terpilih</button>
                @endif
                @if ($trashed === 'only' || $trashed === 'with')
                    <button type="button" wire:click="bulkForceDelete" wire:confirm="Hapus permanen surat terpilih?" class="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-semibold text-white">Hapus permanen</button>
                @endif
            @endif
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[1180px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        <th class="px-5 py-3 font-semibold">Nomor</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Arsip</th>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">{{ $type === 'tugas' ? 'Tugas' : 'Tujuan' }}</th>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        @if ($type === 'dinas')
                            <th class="px-5 py-3 font-semibold">Biaya</th>
                        @endif
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php($recordId = $row->getKey())
                        @php($isTrashed = method_exists($row, 'trashed') && $row->trashed())
                        @php($days = $row->start_date && $row->end_date ? (int) $row->start_date->diffInDays($row->end_date) + 1 : null)
                        <tr wire:key="staff-letter-{{ $recordId }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $recordId }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            </td>
                            <td class="px-5 py-3" data-label="Nomor">
                                <p class="font-semibold text-slate-900">{{ $row->registration_number }}</p>
                                @if ($isTrashed)
                                    <span class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">Terhapus</span>
                                @endif
                            </td>
                            <td class="px-5 py-3" data-label="Status">
                                @php($statusClass = $row->status === 'selesai' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200')
                                <span class="panel-badge {{ $statusClass }}">{{ $row->status === 'selesai' ? 'Selesai' : 'Berlangsung' }}</span>
                            </td>
                            <td class="px-5 py-3" data-label="Arsip">
                                <div class="flex gap-2 text-xs font-semibold">
                                    <span class="{{ $row->signed_file_path ? 'text-emerald-600' : 'text-slate-300' }}" title="Arsip TTD internal">{{ $row->signed_file_path ? '✓' : '○' }} Internal</span>
                                    <span class="{{ $row->visit_file_path ? 'text-emerald-600' : 'text-slate-300' }}" title="Arsip cap kunjungan">{{ $row->visit_file_path ? '✓' : '○' }} Kunjungan</span>
                                </div>
                            </td>
                            <td class="px-5 py-3" data-label="Pegawai">
                                @if ($type === 'tugas')
                                    <p class="font-semibold text-slate-900">{{ $row->assigningEmployee?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $row->employeePosition?->name ?? '—' }}</p>
                                @else
                                    <p class="font-semibold text-slate-900">{{ $row->employee?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ ($row->total_employees ?? 1) > 1 ? '+'.(($row->total_employees ?? 1) - 1).' pengikut' : 'Sendiri' }}</p>
                                @endif
                            </td>
                            <td class="max-w-[280px] px-5 py-3 text-slate-600" data-label="{{ $type === 'tugas' ? 'Tugas' : 'Tujuan' }}">
                                @if ($type === 'tugas')
                                    <p class="truncate" title="{{ $row->task }}">{{ \Illuminate\Support\Str::limit((string) $row->task, 70) }}</p>
                                @else
                                    <p class="font-medium text-slate-900">{{ $row->destination }}</p>
                                    <p class="truncate text-xs text-slate-500" title="{{ $row->purpose_of_trip }}">{{ \Illuminate\Support\Str::limit((string) $row->purpose_of_trip, 60) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Waktu">
                                {{ $row->start_date?->translatedFormat('d M Y') }} – {{ $row->end_date?->translatedFormat('d M Y') }}
                                @if ($days) <p class="text-xs text-slate-400">{{ $days }} hari</p> @endif
                            </td>
                            @if ($type === 'dinas')
                                <td class="px-5 py-3 font-semibold text-slate-900" data-label="Biaya">Rp {{ number_format((float) $row->total_cost, 0, ',', '.') }}</td>
                            @endif
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openDetail({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Lihat</button>
                                    <button type="button" wire:click="downloadPdf({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Cetak PDF</button>
                                    @if ($row->signed_file_path)
                                        <a href="{{ \App\Support\PanelFiles::url($row->signed_file_path) }}" target="_blank" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Arsip Internal</a>
                                    @endif
                                    @if ($row->visit_file_path)
                                        <a href="{{ \App\Support\PanelFiles::url($row->visit_file_path) }}" target="_blank" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Arsip Kunjungan</a>
                                    @endif
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restoreRecord({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteRecord({{ $recordId }})" wire:confirm="Hapus permanen surat ini?" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus Permanen</button>
                                        @endif
                                    @elseif ($row->status !== 'selesai')
                                        @if ($canUpdate)
                                            @if (! $row->signed_file_path)
                                                <button type="button" wire:click="openUpload({{ $recordId }}, 'signed')" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Arsip TTD</button>
                                            @else
                                                <button type="button" wire:click="openUpload({{ $recordId }}, 'visit')" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Selesaikan</button>
                                            @endif
                                            <button type="button" wire:click="openEdit({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Edit</button>
                                        @endif
                                        @if ($canDelete && ! $row->signed_file_path && ! $row->visit_file_path)
                                            <button type="button" wire:click="confirmDelete({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $type === 'dinas' ? 9 : 8 }}" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada {{ $meta['label'] }}.</td>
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
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Buat' }} {{ $meta['label'] }}</h3>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @continue($field['name'] === 'signatory_employee_id' && ($form['is_manual_signatory'] ?? false))
                        @continue(in_array($field['name'], ['signatory_name', 'signatory_position'], true) && ! ($form['is_manual_signatory'] ?? false))
                        @php($fieldType = $field['type'])
                        <div class="{{ in_array($fieldType, ['textarea'], true) ? 'sm:col-span-2' : '' }}">
                            @if ($fieldType === 'toggle')
                                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                    <input type="checkbox" wire:model.live="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                                    {{ $field['label'] }}
                                </label>
                            @else
                                <label class="panel-label">{{ $field['label'] }}</label>

                                @if ($fieldType === 'textarea')
                                    <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                @elseif ($fieldType === 'employee')
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$employees"
                                        :selected="$form[$field['name']] ?? ''"
                                        placeholder="Pilih pegawai…"
                                        empty-label="Pilih pegawai…"
                                        search-placeholder="Cari nama pegawai…"
                                        allow-empty
                                    />
                                @elseif ($fieldType === 'position')
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$positions"
                                        :selected="$form[$field['name']] ?? ''"
                                        placeholder="Pilih jabatan…"
                                        empty-label="Pilih jabatan…"
                                        search-placeholder="Cari jabatan…"
                                        allow-empty
                                    />
                                @elseif ($fieldType === 'select')
                                    @php($options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []))
                                    @if ($field['name'] === 'signatory_employee_id')
                                        <x-panel.search-select
                                            :model="'form.'.$field['name']"
                                            :options="$signatories"
                                            :selected="$form[$field['name']] ?? ''"
                                            placeholder="Pilih penandatangan…"
                                            empty-label="Pilih penandatangan…"
                                            search-placeholder="Cari penandatangan…"
                                            allow-empty
                                        />
                                    @else
                                        <x-panel.search-select
                                            :model="'form.'.$field['name']"
                                            :options="$options"
                                            :selected="$form[$field['name']] ?? ''"
                                            :placeholder="'Pilih '.$field['label'].'…'"
                                            :empty-label="'Pilih '.$field['label'].'…'"
                                            :search-placeholder="'Cari '.$field['label'].'…'"
                                            allow-empty
                                            live
                                        />
                                    @endif
                                @elseif ($fieldType === 'date')
                                    <input type="date" wire:model.live="form.{{ $field['name'] }}" class="panel-input">
                                @elseif ($fieldType === 'number')
                                    <input type="number" min="0" step="1000" wire:model.live="form.{{ $field['name'] }}" class="panel-input">
                                @else
                                    <input type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @endif
                            @endif

                            @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">Pegawai Tambahan</h4>
                                <p class="text-xs text-slate-500">Tambahkan pegawai lain yang ikut dalam {{ $type === 'tugas' ? 'penugasan' : 'perjalanan' }}.</p>
                            </div>
                            <button type="button" wire:click="addAdditional" class="panel-btn-secondary px-3 py-1.5 text-xs">+ Tambah</button>
                        </div>
                        <div class="mt-2 space-y-2">
                            @forelse ($additionalEmployees as $index => $row)
                                <div wire:key="additional-{{ $index }}" class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-{{ $type === 'dinas' ? 4 : 3 }}">
                                    <div class="sm:col-span-2">
                                        <label class="panel-label">Pegawai</label>
                                        <select wire:model.live="additionalEmployees.{{ $index }}.employee_id" class="panel-input">
                                            <option value="">Pilih pegawai…</option>
                                            @foreach ($employees as $id => $name)
                                                <option value="{{ $id }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                        @error('additionalEmployees.'.$index.'.employee_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="panel-label">Jabatan</label>
                                        <input type="text" wire:model="additionalEmployees.{{ $index }}.position" class="panel-input bg-slate-50" readonly>
                                    </div>
                                    @if ($type === 'dinas')
                                        <div>
                                            <label class="panel-label">Uang Saku/Hari</label>
                                            <input type="number" wire:model="additionalEmployees.{{ $index }}.pocket_money_cost" class="panel-input bg-slate-50" readonly>
                                        </div>
                                    @endif
                                    <div class="flex items-end {{ $type === 'dinas' ? 'sm:col-span-4' : 'sm:col-span-3' }}">
                                        <button type="button" wire:click="removeAdditional({{ $index }})" class="text-xs font-semibold text-rose-700 hover:text-rose-800">Hapus baris</button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada pegawai tambahan.</p>
                            @endforelse
                        </div>
                    </div>

                    @if ($type === 'dinas')
                        <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-4 sm:col-span-2">
                            <h4 class="text-sm font-bold text-brand-900">Ringkasan Biaya Perjalanan</h4>
                            <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                <div class="flex justify-between gap-3"><span class="text-slate-600">Lama perjalanan</span><span class="font-semibold text-slate-900">{{ (int) ($form['trip_duration_days'] ?? 0) }} hari</span></div>
                                <div class="flex justify-between gap-3"><span class="text-slate-600">Total pegawai</span><span class="font-semibold text-slate-900">{{ (int) ($form['total_employees'] ?? 0) }} orang</span></div>
                                <div class="flex justify-between gap-3"><span class="text-slate-600">Uang saku utama / hari</span><span class="font-semibold text-slate-900">Rp {{ number_format((float) ($form['pocket_money_cost'] ?? 0), 0, ',', '.') }}</span></div>
                                <div class="flex justify-between gap-3"><span class="text-slate-600">Akomodasi & cadangan</span><span class="font-semibold text-slate-900">Rp {{ number_format((float) ($form['accommodation_reserve_cost'] ?? 0), 0, ',', '.') }}</span></div>
                                <div class="flex justify-between gap-3 border-t border-brand-200 pt-2 sm:col-span-2"><span class="font-bold text-brand-900">Estimasi Total Biaya</span><span class="text-lg font-bold text-brand-900">Rp {{ number_format((float) ($form['total_cost'] ?? 0), 0, ',', '.') }}</span></div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Bukti Realisasi</h4>
                                    <p class="text-xs text-slate-500">Tambahkan bukti realisasi perjalanan dinas dalam bentuk item per dokumen.</p>
                                </div>
                                <button type="button" wire:click="addBukti" class="panel-btn-secondary px-3 py-1.5 text-xs">+ Tambah Bukti</button>
                            </div>
                            <div class="mt-2 space-y-3">
                                @forelse ($buktiRealisasi as $index => $row)
                                    <div wire:key="bukti-{{ $index }}" class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                                        <div>
                                            <label class="panel-label">Nama Dokumen</label>
                                            <input type="text" wire:model="buktiRealisasi.{{ $index }}.nama_dokumen" class="panel-input">
                                            @error('buktiRealisasi.'.$index.'.nama_dokumen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="panel-label">Nominal</label>
                                            <input type="number" min="0" step="1000" wire:model="buktiRealisasi.{{ $index }}.nominal" class="panel-input">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="panel-label">Keterangan</label>
                                            <textarea wire:model="buktiRealisasi.{{ $index }}.keterangan" rows="2" class="panel-input"></textarea>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="panel-label">Foto Bukti</label>
                                            <input type="file" wire:model="buktiUploads.{{ $index }}" accept=".jpg,.jpeg,.png,.webp" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                                            <p class="mt-1 text-xs text-slate-400">JPG/PNG/WebP, maks. 10 MB.</p>
                                            @error('buktiUploads.'.$index) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                            @if (! empty($row['foto_bukti']))
                                                <a href="{{ \App\Support\PanelFiles::url($row['foto_bukti']) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700">Lihat foto tersimpan</a>
                                            @endif
                                        </div>
                                        <div class="sm:col-span-2">
                                            <button type="button" wire:click="removeBukti({{ $index }})" class="text-xs font-semibold text-rose-700 hover:text-rose-800">Hapus bukti ini</button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada bukti realisasi.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label class="panel-label">Arsip Surat Bertanda Tangan (opsional)</label>
                        <input type="file" wire:model="signedFile" accept=".pdf,.jpg,.jpeg,.png" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                        <p class="mt-1 text-xs text-slate-400">PDF/JPG/PNG, maks. 10 MB.</p>
                        @error('signedFile') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        @if ($editingRecord?->signed_file_path)
                            <a href="{{ \App\Support\PanelFiles::url($editingRecord->signed_file_path) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700">Arsip sudah ada — lihat</a>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">{{ $editingId ? 'Simpan perubahan' : 'Simpan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($uploadingId && $uploading)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">
                    {{ $uploadKind === 'signed' ? 'Unggah Arsip TTD' : 'Selesaikan Kunjungan' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">Surat <span class="font-semibold text-slate-700">{{ $uploading->registration_number }}</span></p>

                <div class="mt-4">
                    <label class="panel-label" for="staff-letter-upload">File (PDF/JPG/PNG)</label>
                    <input id="staff-letter-upload" type="file" wire:model="uploadFile" accept=".pdf,.jpg,.jpeg,.png" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                    @error('uploadFile') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-400">Maks. 10 MB.</p>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelUpload" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="saveUpload" class="panel-btn-primary" wire:loading.attr="disabled">Unggah</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $detail->registration_number }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @continue($field['name'] === 'is_manual_signatory')
                        @php($value = data_get($detail, $field['name']))
                        @if (in_array($field['name'], ['start_date','end_date'], true))
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d F Y') : '—' }}</dd></div>
                        @elseif (in_array($field['name'], ['assigning_employee_id','employee_id'], true))
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $type === 'tugas' ? ($detail->assigningEmployee?->name ?? '—') : ($detail->employee?->name ?? '—') }}</dd></div>
                        @elseif ($field['name'] === 'employee_position_id')
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $detail->employeePosition?->name ?? '—' }}</dd></div>
                        @elseif ($field['name'] === 'signatory_employee_id')
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Penandatangan</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $detail->signatoryEmployee?->name ?? ($detail->signatory_name ?: '—') }}</dd></div>
                        @elseif ($field['name'] === 'status')
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status</dt><dd class="mt-1"><span class="panel-badge {{ $detail->status === 'selesai' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">{{ $detail->status === 'selesai' ? 'Selesai' : 'Berlangsung' }}</span></dd></div>
                        @else
                            <div class="{{ in_array($field['name'], ['task','description','destination_detail','purpose_of_trip','signatory_name','signatory_position','pasal'], true) ? 'sm:col-span-2' : '' }}"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ filled($value) ? $value : '—' }}</dd></div>
                        @endif
                    @endforeach
                </dl>

                @if (! empty($detail->additional_employees_detail))
                    <div class="mt-4">
                        <h4 class="text-sm font-bold text-slate-900">Pegawai Tambahan</h4>
                        <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach ($detail->additional_employees_detail as $additional)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                                    <span class="font-medium text-slate-900">{{ \App\Models\Employee::find($additional['employee_id'] ?? 0)?->name ?? '—' }}</span>
                                    <span class="text-xs text-slate-500">{{ $additional['position'] ?? '—' }} @if (isset($additional['pocket_money_cost'])) · Rp {{ number_format((float) $additional['pocket_money_cost'], 0, ',', '.') }}/hari @endif</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($detail->bukti_realisasi))
                    <div class="mt-4">
                        <h4 class="text-sm font-bold text-slate-900">Bukti Realisasi</h4>
                        <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach ($detail->bukti_realisasi as $bukti)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $bukti['nama_dokumen'] ?? '—' }}</p>
                                        <p class="text-xs text-slate-500">{{ $bukti['keterangan'] ?? '' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-slate-900">Rp {{ number_format((float) ($bukti['nominal'] ?? 0), 0, ',', '.') }}</p>
                                        @if (! empty($bukti['foto_bukti']))
                                            <a href="{{ \App\Support\PanelFiles::url($bukti['foto_bukti']) }}" target="_blank" class="text-xs font-semibold text-brand-700">Lihat foto</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-3 text-sm font-semibold">
                    <button type="button" wire:click="downloadPdf({{ $detail->id }})" class="text-brand-700 hover:text-brand-800">Cetak PDF</button>
                    @if ($detail->signed_file_path)
                        <a href="{{ \App\Support\PanelFiles::url($detail->signed_file_path) }}" target="_blank" class="text-emerald-700 hover:text-emerald-800">Arsip Internal</a>
                    @endif
                    @if ($detail->visit_file_path)
                        <a href="{{ \App\Support\PanelFiles::url($detail->visit_file_path) }}" target="_blank" class="text-emerald-700 hover:text-emerald-800">Arsip Kunjungan</a>
                    @endif
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeDetail" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showReport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Cetak Report {{ $meta['label'] }}</h3>
                <form method="get" action="{{ route($meta['report_route']) }}" target="_blank" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Dari tanggal</label>
                        <input type="date" name="date_from" wire:model="reportForm.date_from" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Sampai tanggal</label>
                        <input type="date" name="date_until" wire:model="reportForm.date_until" class="panel-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai</label>
                        <select name="employee_id" wire:model="reportForm.employee_id" class="panel-input">
                            <option value="">Semua pegawai</option>
                            @foreach ($employees as $id => $name)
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

    @if ($deletingId && $deleting)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1 text-sm text-slate-500">Surat <span class="font-semibold text-slate-700">{{ $deleting->registration_number }}</span> akan dihapus.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
