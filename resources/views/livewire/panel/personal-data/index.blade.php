<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        @if ($employee)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">
                + Tambah {{ $meta['label'] }}
            </button>
        @endif
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-500">
            Akun Anda belum terhubung ke data pegawai. Hubungi bagian kepegawaian.
        </div>
    @else
        <x-panel.filter
            :active="filled($search) ? 1 : 0"
            :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
        >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="panel-label" for="personal-search">Cari</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <x-panel.icon name="search" class="h-5 w-5" />
                        </span>
                        <input
                            id="personal-search"
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            class="panel-input pl-10"
                            placeholder="Kata kunci…"
                        >
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:text-brand-800">Reset</button>
            </div>
        </x-panel.filter>

        <x-panel.table-skeleton
            rows="6"
            cols="5"
            targets="perPage,search,resetFilters,gotoPage,nextPage,previousPage"
        />

        <div
            wire:loading.delay.short.class="hidden"
            wire:target="perPage,search,resetFilters,gotoPage,nextPage,previousPage"
            class="panel-card overflow-hidden"
        >
            <div class="overflow-x-auto">
                <table class="panel-table w-full min-w-[640px] text-left text-sm">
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
                            @php $recordId = $row->getKey(); @endphp
                            <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" class="hover:bg-slate-50/70">
                                @foreach ($meta['columns'] as $column)
                                    @php $value = data_get($row, $column['field']); @endphp
                                    <td class="px-5 py-3">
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
                                        @elseif (($column['type'] ?? 'text') === 'map')
                                            @php
                                                $class = match ((string) $value) {
                                                    'approved', 'selesai', 'completed' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                    'rejected', 'cancelled' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                    'pending', 'on progress' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                                    'in_progress' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
                                                    default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                                                };
                                            @endphp
                                            <span class="panel-badge {{ $class }}">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                        @elseif (($column['type'] ?? 'text') === 'file')
                                            @if ($value)
                                                <a href="{{ \App\Support\PanelFiles::url($value) }}" target="_blank" class="font-semibold text-brand-700 hover:text-brand-800">Lihat</a>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        @elseif (! empty($column['muted']))
                                            <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                                {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 70) : '—' }}
                                            </span>
                                        @else
                                            <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                                {{ $value !== null && $value !== '' ? $value : '—' }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex gap-1">
                                        <button type="button" wire:click="openView({{ $recordId }})" class="panel-action panel-action-neutral">Lihat</button>
                                        @if ($module === 'pensiun' && in_array($row->approval_status, ['approved', 'rejected'], true))
                                            <span class="self-center px-2 text-xs font-semibold text-slate-400">Terkunci</span>
                                        @else
                                            <button type="button" wire:click="openEdit({{ $recordId }})" class="panel-action panel-action-primary">Edit</button>
                                            <button type="button" wire:click="confirmDelete({{ $recordId }})" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($meta['columns']) + 1 }}" class="px-5 py-12 text-center text-sm text-slate-400">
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
                <div class="panel-modal-sheet max-w-xl">
                    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                    <div class="panel-modal-header">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Ringkasan lengkap data pribadi Anda.</p>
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
                                    @elseif (($column['type'] ?? 'text') === 'date')
                                        {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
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
                            @if (in_array($field['name'], $shownFields, true))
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

                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showForm)
            <div class="panel-modal-backdrop">
                <div class="panel-modal-sheet max-w-2xl">
                    <h3 class="text-lg font-bold text-slate-900">
                        {{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}
                    </h3>

                    <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @error('uploads')
                            <p class="text-sm text-rose-600 sm:col-span-2">{{ $message }}</p>
                        @enderror
                        @foreach ($meta['fields'] as $field)
                            <div class="{{ $field['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
                                @if ($field['type'] === 'toggle')
                                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                        <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                                        {{ $field['label'] }}
                                    </label>
                                @else
                                    <label class="panel-label" for="field-{{ $field['name'] }}">{{ $field['label'] }}</label>

                                    @if ($field['type'] === 'textarea')
                                        <textarea id="field-{{ $field['name'] }}" wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                    @elseif ($field['type'] === 'select')
                                        @php $options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []); @endphp
                                        <x-panel.search-select
                                            :model="'form.'.$field['name']"
                                            :options="$options"
                                            :selected="$form[$field['name']] ?? ''"
                                            :placeholder="'Pilih '.$field['label']"
                                            :empty-label="'Pilih '.$field['label']"
                                            :search-placeholder="'Cari '.$field['label'].'…'"
                                            allow-empty
                                        />
                                    @elseif ($field['type'] === 'date')
                                        <input id="field-{{ $field['name'] }}" type="date" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                    @elseif ($field['type'] === 'file')
                                        <input
                                            id="field-{{ $field['name'] }}"
                                            type="file"
                                            wire:model="uploads.{{ $field['name'] }}"
                                            accept="{{ collect(explode(',', $field['mimes']))->map(fn ($ext) => '.'.trim($ext))->implode(',') }}"
                                            class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700"
                                        >
                                        <p class="mt-1 text-xs text-slate-400">Maks. 10 MB ({{ $field['mimes'] }}).</p>
                                        @if (! empty($existing[$field['name']]))
                                            <a href="{{ \App\Support\PanelFiles::url($existing[$field['name']]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:text-brand-800">
                                                File sudah ada — lihat
                                            </a>
                                        @endif
                                    @else
                                        <input id="field-{{ $field['name'] }}" type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                    @endif
                                @endif

                                @error('form.'.$field['name'])
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                                @error('uploads.'.$field['name'])
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                            <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
                                {{ $editingId ? 'Simpan perubahan' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if ($deletingId && $deleting)
            <div class="panel-modal-backdrop">
                <div class="panel-modal-sheet max-w-md">
                    <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                    <p class="mt-1 text-sm text-slate-500">Data yang dihapus tidak bisa dikembalikan.</p>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                        <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">Ya, hapus</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
