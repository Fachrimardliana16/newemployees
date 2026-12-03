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

    <x-panel.filter
        :active="filled($search) ? 1 : 0"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <label class="panel-label" for="admin-search">Cari</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <x-panel.icon name="search" class="h-5 w-5" />
            </span>
            <input id="admin-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Kata kunci…">
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[720px] text-left text-sm">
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
                        <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" class="hover:bg-slate-50/70">
                            @foreach ($meta['columns'] as $column)
                                @php($value = data_get($row, $column['field']))
                                <td class="px-5 py-3">
                                    @if (($column['type'] ?? 'text') === 'boolean')
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $value,
                                            'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $value,
                                        ])>{{ $value ? 'Aktif' : 'Nonaktif' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'map')
                                        <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $column['map'][$value ?? ''] ?? ($value ?: '—') }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900">{{ $value !== null ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                    @else
                                        <span @class([
                                            'font-semibold text-slate-900' => ! empty($column['primary']),
                                            'text-slate-600' => empty($column['primary']),
                                        ])>{{ $value !== null && $value !== '' ? $value : '—' }}{{ $value !== null && $value !== '' ? ($column['suffix'] ?? '') : '' }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-panel.action-button icon="eye" label="Lihat detail" wire:click="openView({{ $recordId }})" />
                                    @if ($canUpdate)
                                        <x-panel.action-button icon="pencil" label="Edit data" tone="brand" wire:click="openEdit({{ $recordId }})" />
                                    @endif
                                    @if ($canDelete)
                                        <x-panel.action-button icon="trash" label="Hapus data" tone="rose" wire:click="confirmDelete({{ $recordId }})" />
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
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                        <p class="mt-1 text-sm text-slate-500">Data hanya dapat dilihat dari panel ini.</p>
                    </div>
                    <button type="button" wire:click="closeView" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <dl class="mt-5 space-y-3">
                    @foreach ($meta['columns'] as $column)
                        @php($value = data_get($viewing, $column['field']))
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $column['label'] }}</dt>
                            <dd class="text-right text-sm font-medium text-slate-800">
                                @if (($column['type'] ?? 'text') === 'boolean')
                                    {{ $value ? 'Aktif' : 'Nonaktif' }}
                                @elseif (($column['type'] ?? 'text') === 'map')
                                    {{ $column['map'][$value ?? ''] ?? ($value ?: '—') }}
                                @elseif (($column['type'] ?? 'text') === 'money')
                                    {{ $value !== null ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}
                                @else
                                    {{ $value !== null && $value !== '' ? $value : '—' }}{{ $value !== null && $value !== '' ? ($column['suffix'] ?? '') : '' }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}</h3>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($meta['fields'] as $field)
                        @php($visible = ! isset($field['show_when']) || ! in_array($form[$field['show_when']['field']] ?? null, $field['show_when']['not_in'] ?? [], true))

                        @if ($visible)
                            <div class="{{ in_array($field['type'], ['textarea', 'checkbox'], true) ? 'sm:col-span-2' : '' }}">
                                @if ($field['type'] === 'toggle')
                                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                        <input type="checkbox" wire:model="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                                        {{ $field['label'] }}
                                    </label>
                                @else
                                    <label class="panel-label">{{ $field['label'] }}</label>

                                    @if ($field['type'] === 'textarea')
                                        <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                                    @elseif ($field['type'] === 'select')
                                        @php($options = is_callable($field['options'] ?? null) ? ($field['options'])($form) : ($field['options'] ?? []))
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
                                        @php($options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []))
                                        <div class="grid max-h-48 gap-2 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                                            @foreach ($options as $optionValue => $optionLabel)
                                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                                    <input type="checkbox" wire:model="form.{{ $field['name'] }}" value="{{ $optionValue }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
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
                            wire:ignore
                            x-data="locationPicker({
                                lat: {{ is_numeric($form['latitude'] ?? null) ? $form['latitude'] : -6.2 }},
                                lng: {{ is_numeric($form['longitude'] ?? null) ? $form['longitude'] : 106.8 }}
                            })"
                            x-init="init()"
                            class="sm:col-span-2"
                        >
                            <label class="panel-label">Pilih Lokasi di Peta</label>
                            <div x-ref="map" class="h-72 w-full overflow-hidden rounded-xl border border-slate-200"></div>
                            <p class="mt-1 text-xs text-slate-500">Klik peta untuk mengisi latitude dan longitude secara otomatis.</p>
                        </div>
                    @endif

                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">{{ $editingId ? 'Simpan perubahan' : 'Simpan' }}</button>
                    </div>
                </form>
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
