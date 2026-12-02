<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        @if ($canCreate)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Buat {{ $meta['label'] }}</button>
        @endif
    </div>

    <x-panel.filter
        :active="filled($search) ? 1 : 0"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' surat'"
    >
        <label class="panel-label" for="staff-letter-search">Cari</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <x-panel.icon name="search" class="h-5 w-5" />
            </span>
            <input id="staff-letter-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nomor surat atau keterangan…">
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[980px] text-left text-sm">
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
                        @php($recordId = $row->getKey())
                        <tr wire:key="staff-letter-{{ $recordId }}" class="hover:bg-slate-50/70">
                            @foreach ($meta['columns'] as $column)
                                @php($value = data_get($row, $column['field']))
                                <td class="px-5 py-3" data-label="{{ $column['label'] }}">
                                    @if (($column['type'] ?? 'text') === 'date')
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                        </span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900">{{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        @php($class = match ((string) $value) {
                                            'selesai' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                            default => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                        })
                                        <span class="panel-badge {{ $class }}">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                    @elseif (! empty($column['muted']))
                                        <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                            {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 50) : '—' }}
                                        </span>
                                    @else
                                        <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3" data-label="Aksi">
                                <div class="flex flex-wrap justify-end gap-1">
                                    @if ($row->pdf_file_path)
                                        <a href="{{ \App\Support\PanelFiles::url($row->pdf_file_path) }}" target="_blank" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">PDF</a>
                                    @else
                                        <button type="button" wire:click="generatePdf({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Buat PDF</button>
                                    @endif

                                    @if ($canUpdate && $row->status !== 'selesai')
                                        <button type="button" wire:click="openUpload({{ $recordId }}, 'signed')" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Arsip TTD</button>

                                        <button type="button" wire:click="openUpload({{ $recordId }}, 'visit')" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Selesaikan</button>

                                        <button type="button" wire:click="openEdit({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Edit</button>
                                    @endif

                                    @if ($canDelete && $row->status !== 'selesai' && ! $row->signed_file_path && ! $row->visit_file_path)
                                        <button type="button" wire:click="confirmDelete({{ $recordId }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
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

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Buat' }} {{ $meta['label'] }}</h3>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        <div class="{{ $field['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
                            @if ($field['type'] === 'toggle')
                                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                    <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                                    {{ $field['label'] }}
                                </label>
                            @else
                                <label class="panel-label">{{ $field['label'] }}</label>

                                @if ($field['type'] === 'textarea')
                                    <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                @elseif ($field['type'] === 'employee')
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$employees"
                                        :selected="$form[$field['name']] ?? ''"
                                        placeholder="Pilih pegawai…"
                                        empty-label="Pilih pegawai…"
                                        search-placeholder="Cari nama pegawai…"
                                        allow-empty
                                    />
                                @elseif ($field['type'] === 'position')
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$positions"
                                        :selected="$form[$field['name']] ?? ''"
                                        placeholder="Pilih jabatan…"
                                        empty-label="Pilih jabatan…"
                                        search-placeholder="Cari jabatan…"
                                        allow-empty
                                    />
                                @elseif ($field['type'] === 'date')
                                    <input type="date" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @elseif ($field['name'] === 'status')
                                    <x-panel.search-select
                                        model="form.status"
                                        :options="['on progress' => 'Berlangsung', 'selesai' => 'Selesai']"
                                        :selected="$form['status'] ?? ''"
                                        placeholder="Pilih status…"
                                        search-placeholder="Cari status…"
                                    />
                                @else
                                    <input type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                @endif
                            @endif

                            @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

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
