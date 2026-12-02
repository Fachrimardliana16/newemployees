<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
        @if ($canCreate)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">
                + Tambah {{ $meta['label'] }}
            </button>
        @endif
    </div>

    @php($activeMasterFilters = (filled($search) ? 1 : 0) + (filled($status) ? 1 : 0))

    <x-panel.filter
        :active="$activeMasterFilters"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label class="panel-label" for="master-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input
                        id="master-search"
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        class="panel-input pl-10"
                        placeholder="Kata kunci…"
                    >
                </div>
            </div>

            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select
                    model="status"
                    :options="['1' => 'Aktif', '0' => 'Nonaktif']"
                    :selected="$status"
                    placeholder="Semua status"
                    empty-label="Semua status"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
            <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[620px] text-left text-sm">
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
                                <td class="px-5 py-3" data-label="{{ $column['label'] }}">
                                    @if (($column['type'] ?? 'text') === 'boolean')
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $value,
                                            'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $value,
                                        ])>{{ $value ? 'Aktif' : 'Nonaktif' }}</span>
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900">
                                            {{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}
                                        </span>
                                    @elseif (! empty($column['muted']))
                                        <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                            {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 70) : '—' }}
                                        </span>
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
                                    @if ($canUpdate)
                                        <button
                                            type="button"
                                            wire:click="openEdit({{ $recordId }})"
                                            class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50"
                                        >
                                            Edit
                                        </button>
                                    @endif
                                    @if ($canDelete)
                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $recordId }})"
                                            class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                        >
                                            Hapus
                                        </button>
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
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">
                    {{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}
                </h3>

                <form wire:submit="save" class="mt-4 space-y-4">
                    @foreach ($meta['fields'] as $field)
                        <div>
                            @if ($field['type'] === 'toggle')
                                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                    <input
                                        type="checkbox"
                                        wire:model="form.{{ $field['name'] }}"
                                        class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                                    >
                                    {{ $field['label'] }}
                                </label>
                            @else
                                <label class="panel-label" for="field-{{ $field['name'] }}">{{ $field['label'] }}</label>

                                @if ($field['type'] === 'textarea')
                                    <textarea
                                        id="field-{{ $field['name'] }}"
                                        wire:model="form.{{ $field['name'] }}"
                                        rows="3"
                                        class="panel-input"
                                    ></textarea>
                                @elseif ($field['type'] === 'select')
                                    @php($options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []))
                                    <x-panel.search-select
                                        :model="'form.'.$field['name']"
                                        :options="$options"
                                        :selected="$form[$field['name']] ?? ''"
                                        :placeholder="'Pilih '.$field['label']"
                                        :empty-label="'Pilih '.$field['label']"
                                        :search-placeholder="'Cari '.$field['label'].'…'"
                                        allow-empty
                                    />
                                @elseif ($field['type'] === 'number')
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                                        <input
                                            id="field-{{ $field['name'] }}"
                                            type="number"
                                            min="{{ $field['min'] ?? 0 }}"
                                            step="{{ $field['step'] ?? 1 }}"
                                            wire:model="form.{{ $field['name'] }}"
                                            class="panel-input pl-9"
                                        >
                                    </div>
                                @else
                                    <input
                                        id="field-{{ $field['name'] }}"
                                        type="text"
                                        wire:model="form.{{ $field['name'] }}"
                                        class="panel-input"
                                    >
                                @endif
                            @endif

                            @error('form.'.$field['name'])
                                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="flex justify-end gap-2 pt-2">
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
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Data <span class="font-semibold text-slate-700">{{ data_get($deleting, 'name', data_get($deleting, 'service_grade', $meta['label'])) }}</span>
                    akan dihapus. Tindakan ini tidak bisa dibatalkan.
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled">
                        Ya, hapus
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
