<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        @if ($canCreate)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Tambah {{ $meta['label'] }}</button>
        @endif
    </div>

    @php
        $activeAdminFilters = (filled($search) ? 1 : 0)
            + collect($resolvedFilters)->filter(fn ($f) => filled($filters[$f['field']] ?? ''))->count();
    @endphp

    <x-panel.filter
        :active="$activeAdminFilters"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label class="panel-label" for="admin-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="admin-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Kata kunci…">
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
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
            <button type="button" wire:click="resetFilters" class="panel-action panel-action-primary px-2 py-1">Reset filter</button>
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
            <button type="button" wire:click="deleteSelected" wire:confirm="Hapus data terpilih?" wire:loading.attr="disabled" class="panel-btn-danger-soft panel-btn-sm" @disabled(count($selectedIds) === 0)>Hapus terpilih</button>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete)
                            <th class="w-10 px-3 py-3">
                                <input type="checkbox" wire:click="selectAllVisible" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua di halaman ini">
                            </th>
                        @endif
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
                            @if ($canDelete)
                                <td class="px-3 py-3" data-label="">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $recordId }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih baris {{ $recordId }}">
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
                                        ])>{{ $value ? 'Aktif' : 'Nonaktif' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ $value !== null ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @else
                                        <span @class([
                                            'font-semibold text-slate-900' => ! empty($column['primary']),
                                            'text-slate-600' => empty($column['primary']),
                                        ])>{{ $value !== null && $value !== '' ? $value : '—' }}{{ $value !== null && $value !== '' ? ($column['suffix'] ?? '') : '' }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex gap-1">
                                    <button type="button" wire:click="openView({{ $recordId }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if ($canUpdate)
                                        <button type="button" wire:click="openEdit({{ $recordId }})" class="panel-action panel-action-primary">Edit</button>
                                    @endif
                                    @if ($canDelete)
                                        <button type="button" wire:click="confirmDelete({{ $recordId }})" class="panel-action panel-action-danger">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($meta['columns']) + ($canDelete ? 2 : 1) }}" class="px-5 py-12 text-center text-sm text-slate-400">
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
                        <p class="mt-0.5 text-sm text-slate-500">Data hanya dapat dilihat dari panel ini.</p>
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
                                    {{ $value ? 'Aktif' : 'Nonaktif' }}
                                @elseif (($column['type'] ?? 'text') === 'map')
                                    {{ $column['map'][$value] ?? ($value ?: '—') }}
                                @elseif (($column['type'] ?? 'text') === 'money')
                                    {{ $value !== null ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}
                                @else
                                    {{ $value !== null && $value !== '' ? $value : '—' }}{{ $value !== null && $value !== '' ? ($column['suffix'] ?? '') : '' }}
                                @endif
                            </dd>
                        </div>
                    @endforeach

                    @foreach ($meta['fields'] as $field)
                        @if (in_array($field['name'], $shownFields, true) || $field['type'] === 'select')
                            @continue
                        @endif
                        @php $value = $viewing->getAttribute($field['name']); @endphp
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2.5">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt>
                            <dd class="max-w-[65%] break-words text-right text-sm font-medium text-slate-800">
                                @if ($field['type'] === 'toggle')
                                    {{ $value ? 'Ya' : 'Tidak' }}
                                @elseif ($field['type'] === 'checkbox')
                                    {{ is_array($value) && $value !== [] ? implode(', ', $value) : '—' }}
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
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Lengkapi informasi yang diperlukan lalu simpan.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @if ($this->isFieldVisible($field))
                            <div class="{{ in_array($field['type'], ['textarea', 'checkbox'], true) ? 'sm:col-span-2' : '' }}">
                                @if ($field['type'] === 'toggle')
                                    <label class="panel-check-tile">
                                        <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                        {{ $field['label'] }}
                                    </label>
                                @else
                                    <label class="panel-label">
                                        {{ $field['label'] }}
                                        @if ($this->module === 'komponen-payroll' && $field['name'] === 'default_amount')
                                            <span class="ml-1 text-xs font-normal text-slate-500">({{ ($form['calculation_method'] ?? 'fixed') === 'percentage' ? '%' : 'Rp' }})</span>
                                        @endif
                                    </label>

                                    @if ($field['type'] === 'textarea')
                                        <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                    @elseif ($field['type'] === 'select')
                                        @php $options = is_callable($field['options'] ?? null) ? ($field['options'])($form) : ($field['options'] ?? []); @endphp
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
                                    @elseif ($field['type'] === 'checkbox')
                                        @php $options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []); @endphp
                                        <div class="grid max-h-48 gap-2 overflow-y-auto rounded-2xl border border-slate-200/80 bg-slate-50/40 p-3 sm:grid-cols-2">
                                            @foreach ($options as $optionValue => $optionLabel)
                                                <label class="panel-check-tile bg-white">
                                                    <input type="checkbox" wire:model="form.{{ $field['name'] }}" value="{{ $optionValue }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                                    {{ $optionLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif ($field['type'] === 'time')
                                        <input type="time" wire:model="form.{{ $field['name'] }}" class="panel-input">
                                    @elseif ($field['type'] === 'number')
                                        <input
                                            type="number"
                                            wire:model="form.{{ $field['name'] }}"
                                            step="{{ $field['step'] ?? 1 }}"
                                            @if ($field['min'] !== null) min="{{ $field['min'] }}" @endif
                                            @if ($field['max'] !== null) max="{{ $field['max'] }}" @endif
                                            class="panel-input"
                                        >
                                    @else
                                        <input
                                            type="text"
                                            wire:model="form.{{ $field['name'] }}"
                                            class="panel-input"
                                            @if (! empty($field['readonly'])) readonly @endif
                                        >
                                    @endif
                                @endif

                                @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    @endforeach

                    @if (($meta['permission'] ?? null) === 'master_office_location')
                        <div
                            wire:key="office-map-{{ $editingId ?? 'new' }}"
                            wire:ignore
                            x-data="locationPicker({
                                lat: {{ is_numeric($form['latitude'] ?? null) ? $form['latitude'] : -7.3881 }},
                                lng: {{ is_numeric($form['longitude'] ?? null) ? $form['longitude'] : 109.3639 }},
                                radius: {{ is_numeric($form['radius'] ?? null) ? $form['radius'] : 100 }}
                            })"
                            class="sm:col-span-2"
                        >
                            <label class="panel-label">Pilih Lokasi di Peta</label>
                            <div x-ref="map" class="h-72 w-full overflow-hidden rounded-2xl border border-brand-200/80 shadow-inner"></div>
                            <p class="mt-1.5 text-xs text-slate-500">Klik peta untuk mengisi latitude dan longitude secara otomatis.</p>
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

    @if ($deletingId && $deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1.5 text-sm text-slate-500">Data yang dihapus tidak bisa dikembalikan.</p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
