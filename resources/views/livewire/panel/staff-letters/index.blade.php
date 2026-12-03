<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canCreate)
                <a href="{{ \App\Support\PanelContext::route('staff-letters.create', ['type' => $type]) }}" class="panel-btn-primary">+ Buat {{ $meta['label'] }}</a>
            @endif
            <button type="button" wire:click="openReport" class="panel-btn-secondary">Cetak Report</button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-panel.stat-card :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" :icon="$stat['icon']" />
        @endforeach
    </div>

    <x-panel.filter
        :active="filled($search) + filled($statusFilter) + filled($employeeFilter) + filled($positionFilter) + filled($dateFrom) + filled($dateTo) + filled($trashed)"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' surat'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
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
                <x-panel.search-select
                    model="employeeFilter"
                    :options="$employees->all()"
                    :selected="$employeeFilter"
                    placeholder="Semua pegawai"
                    empty-label="Semua pegawai"
                    search-placeholder="Cari nama pegawai…"
                    allow-empty
                    live
                />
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
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    <x-panel.action-button icon="eye" label="Lihat detail" wire:click="openDetail({{ $recordId }})" />
                                    <x-panel.action-button icon="download" label="Cetak PDF" tone="brand" wire:click="downloadPdf({{ $recordId }})" />
                                    @if ($row->signed_file_path)
                                        <x-panel.action-button icon="folder-open" label="Arsip internal" href="{{ \App\Support\PanelFiles::url($row->signed_file_path) }}" target="_blank" />
                                    @endif
                                    @if ($row->visit_file_path)
                                        <x-panel.action-button icon="folder-open" label="Arsip kunjungan" href="{{ \App\Support\PanelFiles::url($row->visit_file_path) }}" target="_blank" />
                                    @endif
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <x-panel.action-button icon="arrow-path" label="Pulihkan" tone="emerald" wire:click="restoreRecord({{ $recordId }})" />
                                            <x-panel.action-button icon="trash" label="Hapus permanen" tone="rose" wire:click="forceDeleteRecord({{ $recordId }})" wire:confirm="Hapus permanen surat ini?" />
                                        @endif
                                    @elseif ($row->status !== 'selesai')
                                        @if ($canUpdate)
                                            @if (! $row->signed_file_path)
                                                <x-panel.action-button icon="upload" label="Unggah arsip TTD" wire:click="openUpload({{ $recordId }}, 'signed')" />
                                            @endif
                                            <x-panel.action-button icon="check" label="{{ $type === 'tugas' ? 'Selesaikan surat' : 'Selesaikan perjalanan' }}" tone="emerald" wire:click="openUpload({{ $recordId }}, 'visit')" />
                                            <x-panel.action-button icon="pencil" label="Edit surat" tone="brand" href="{{ \App\Support\PanelContext::route('staff-letters.edit', ['type' => $type, 'letter' => $recordId]) }}" />
                                        @endif
                                        @if ($canDelete && ! $row->signed_file_path && ! $row->visit_file_path)
                                            <x-panel.action-button icon="trash" label="Hapus surat" tone="rose" wire:click="confirmDelete({{ $recordId }})" />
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

    @if ($uploadingId && $uploading)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">
                    {{ $uploadKind === 'signed' ? 'Unggah Arsip TTD' : 'Selesaikan '.$meta['label'] }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">Surat <span class="font-semibold text-slate-700">{{ $uploading->registration_number }}</span></p>

                <div class="mt-4 space-y-4">
                    <div class="rounded-xl border border-slate-200 p-3">
                        <label class="panel-label">
                            Arsip Surat Bertanda Tangan
                            @if ($uploadKind !== 'visit' || ! $uploading->signed_file_path)
                                <span class="text-rose-600">*</span>
                            @else
                                <span class="text-slate-400">(opsional, ganti)</span>
                            @endif
                        </label>
                        <x-panel.file-camera model="uploadFile" accept=".pdf,.jpg,.jpeg,.png" hint="PDF/JPG/PNG, maks. 10 MB." />
                        @if ($uploading->signed_file_path)
                            <a href="{{ \App\Support\PanelFiles::url($uploading->signed_file_path) }}" target="_blank" class="mt-2 inline-block text-xs font-semibold text-brand-700">Lihat arsip tersimpan</a>
                        @endif
                    </div>

                    @if ($uploadKind === 'visit' && $type === 'dinas')
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Bukti Realisasi</p>
                                    <p class="text-xs text-slate-500">Lampirkan bukti perjalanan dinas.</p>
                                </div>
                                <button type="button" wire:click="addCompletionBukti" class="panel-btn-secondary px-3 py-1.5 text-xs">+ Tambah</button>
                            </div>

                            <div class="mt-3 space-y-3">
                                @forelse ($completionBukti as $index => $row)
                                    <div wire:key="completion-bukti-{{ $index }}" class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                                        <div>
                                            <label class="panel-label">Nama Dokumen</label>
                                            <input type="text" wire:model="completionBukti.{{ $index }}.nama_dokumen" class="panel-input">
                                            @error('completionBukti.'.$index.'.nama_dokumen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="panel-label">Nominal</label>
                                            <input type="number" min="0" step="1000" wire:model="completionBukti.{{ $index }}.nominal" class="panel-input">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="panel-label">Keterangan</label>
                                            <textarea wire:model="completionBukti.{{ $index }}.keterangan" rows="2" class="panel-input"></textarea>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="panel-label">Foto Bukti</label>
                                            <x-panel.file-camera :model="'completionBuktiUploads.'.$index" accept=".jpg,.jpeg,.png,.webp" hint="JPG/PNG/WebP, maks. 10 MB." />
                                            @if (! empty($row['foto_bukti']))
                                                <a href="{{ \App\Support\PanelFiles::url($row['foto_bukti']) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700">Lihat foto tersimpan</a>
                                            @endif
                                        </div>
                                        <div class="sm:col-span-2">
                                            <button type="button" wire:click="removeCompletionBukti({{ $index }})" class="text-xs font-semibold text-rose-700 hover:text-rose-800">Hapus bukti ini</button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada bukti realisasi.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelUpload" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="saveUpload" class="panel-btn-primary" wire:loading.attr="disabled">{{ $uploadKind === 'visit' ? 'Selesaikan Surat' : 'Unggah' }}</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                        <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                            {{ $detail->registration_number }}
                            <span class="panel-badge {{ $detail->status === 'selesai' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">{{ $detail->status === 'selesai' ? 'Selesai' : 'Berlangsung' }}</span>
                        </p>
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
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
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
                        <x-panel.search-select
                            model="reportForm.employee_id"
                            :options="$employees->all()"
                            :selected="$reportForm['employee_id'] ?? ''"
                            placeholder="Semua pegawai"
                            empty-label="Semua pegawai"
                            search-placeholder="Cari nama pegawai…"
                            name="employee_id"
                            allow-empty
                            live
                        />
                    </div>
                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeReport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Cetak</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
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
