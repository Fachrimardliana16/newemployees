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

    @php
        $activeMasterFilters = (filled($search) ? 1 : 0)
            + (filled($status) ? 1 : 0)
            + ($supportsSoftDeletes && filled($trashed) ? 1 : 0)
            + collect($resolvedFilters)->filter(fn ($f) => filled($filters[$f['field']] ?? ''))->count();
    @endphp

    <x-panel.filter
        :active="$activeMasterFilters"
        :summary="'Menampilkan '.$items->count().' dari '.$items->total().' data'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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

    <x-panel.table-skeleton
        rows="6"
        cols="5"
        targets="perPage,search,status,department,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,status,department,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[620px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete)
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
                        @endphp
                        <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            @if ($canDelete)
                                <td class="px-3 py-3" data-label="">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $recordId }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih baris {{ $recordId }}" @disabled($isTrashed)>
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
                                    @elseif (($column['type'] ?? 'text') === 'money')
                                        <span class="font-semibold text-slate-900 tabular-nums">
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
                                        @if ($canDelete)
                                            <button type="button" wire:click="restore({{ $recordId }})" class="panel-action panel-action-success">Pulihkan</button>
                                            <button type="button" wire:click="forceDelete({{ $recordId }})" wire:confirm="Hapus permanen data master ini?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                        @endif
                                    @else
                                        @if ($this->module === 'jabatan')
                                            <button type="button" wire:click="openPositionComp({{ $recordId }})" class="panel-action panel-action-success">Tunjangan & Potongan</button>
                                        @endif
                                        @if ($canUpdate)
                                            <button type="button" wire:click="openEdit({{ $recordId }})" class="panel-action panel-action-primary">Edit</button>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" wire:click="confirmDelete({{ $recordId }})" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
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
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    @if ($viewingId && $viewing)
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Ringkasan data master.</p>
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
                                @elseif (($column['type'] ?? 'text') === 'money')
                                    {{ $value !== null && $value !== '' ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}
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
                                    {{ $value ? 'Aktif' : 'Nonaktif' }}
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
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $meta['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Data master dipakai sebagai acuan lintas modul.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-5 space-y-4">
                    @foreach ($meta['fields'] as $field)
                        <div>
                            @if ($field['type'] === 'toggle')
                                <label class="panel-check-tile">
                                    <input
                                        type="checkbox"
                                        wire:model="form.{{ $field['name'] }}"
                                        class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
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
                                @elseif ($field['type'] === 'number')
                                    @if ($field['name'] === 'service_grade')
                                        <input
                                            id="field-{{ $field['name'] }}"
                                            type="number"
                                            min="{{ $field['min'] ?? 0 }}"
                                            @if (isset($field['max'])) max="{{ $field['max'] }}" @endif
                                            step="{{ $field['step'] ?? 1 }}"
                                            wire:model="form.{{ $field['name'] }}"
                                            class="panel-input"
                                        >
                                    @else
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                                            <input
                                                id="field-{{ $field['name'] }}"
                                                type="number"
                                                min="{{ $field['min'] ?? 0 }}"
                                                @if (isset($field['max'])) max="{{ $field['max'] }}" @endif
                                                step="{{ $field['step'] ?? 'any' }}"
                                                wire:model="form.{{ $field['name'] }}"
                                                class="panel-input pl-9"
                                            >
                                        </div>
                                    @endif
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

                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
                            {{ $editingId ? 'Simpan perubahan' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($positionCompId && $positionComp)
        <div class="panel-modal-backdrop" wire:click.self="closePositionComp">
            <div class="panel-modal-sheet max-w-3xl">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Tunjangan & Potongan Jabatan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $positionComp->name }}</p>
                    </div>
                    <button type="button" wire:click="closePositionComp" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 flex gap-2 border-b border-slate-200 pb-3">
                    <button type="button" wire:click="setPositionCompTab('benefits')" @class([
                        'rounded-full px-4 py-1.5 text-xs font-semibold transition',
                        'bg-brand-600 text-white' => $positionCompTab === 'benefits',
                        'bg-slate-100 text-slate-600 hover:bg-slate-200' => $positionCompTab !== 'benefits',
                    ])>Tunjangan ({{ $positionBenefits->count() }})</button>
                    <button type="button" wire:click="setPositionCompTab('cuts')" @class([
                        'rounded-full px-4 py-1.5 text-xs font-semibold transition',
                        'bg-brand-600 text-white' => $positionCompTab === 'cuts',
                        'bg-slate-100 text-slate-600 hover:bg-slate-200' => $positionCompTab !== 'cuts',
                    ])>Potongan ({{ $positionCuts->count() }})</button>
                </div>

                @if ($positionCompTab === 'benefits')
                    <div class="mt-4 space-y-4">
                        @if ($canUpdate)
                            <form wire:submit="savePositionBenefit" class="grid gap-3 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-2">
                                <div>
                                    <label class="panel-label">Jenis Tunjangan</label>
                                    <x-panel.search-select model="benefitForm.benefit_id" :options="$benefitOptions" :selected="$benefitForm['benefit_id'] ?? ''" placeholder="Pilih tunjangan" empty-label="Pilih tunjangan" allow-empty />
                                    @error('benefitForm.benefit_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="panel-label" for="pb-amount">Nominal (Rp)</label>
                                    <input id="pb-amount" type="number" min="0" step="0.01" wire:model="benefitForm.amount" class="panel-input">
                                    @error('benefitForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="panel-label" for="pb-desc">Keterangan</label>
                                    <input id="pb-desc" type="text" wire:model="benefitForm.desc" class="panel-input" placeholder="Opsional">
                                </div>
                                <div class="flex items-center justify-between gap-2 sm:col-span-2">
                                    <label class="panel-check-tile bg-white">
                                        <input type="checkbox" wire:model="benefitForm.is_active" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        Aktif
                                    </label>
                                    <div class="flex gap-2">
                                        @if ($editingBenefitId)
                                            <button type="button" wire:click="cancelPositionBenefitEdit" class="panel-btn-secondary panel-btn-sm">Batal Edit</button>
                                        @endif
                                        <button type="submit" class="panel-btn-primary panel-btn-sm">{{ $editingBenefitId ? 'Perbarui' : '+ Tambah Tunjangan' }}</button>
                                    </div>
                                </div>
                            </form>
                        @endif

                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">Nama Tunjangan</th>
                                        <th class="px-3 py-2 font-semibold">Nominal</th>
                                        <th class="px-3 py-2 font-semibold">Status</th>
                                        @if ($canUpdate)<th class="px-3 py-2 text-right font-semibold">Aksi</th>@endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($positionBenefits as $pb)
                                        <tr>
                                            <td class="px-3 py-2">
                                                <p class="font-semibold text-slate-800">{{ $pb->benefit?->name ?? '—' }}</p>
                                                @if ($pb->desc)<p class="text-[11px] text-slate-400">{{ $pb->desc }}</p>@endif
                                            </td>
                                            <td class="px-3 py-2 font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $pb->amount, 0, ',', '.') }}</td>
                                            <td class="px-3 py-2">
                                                <span @class(['panel-badge ring-1', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $pb->is_active, 'bg-slate-100 text-slate-600 ring-slate-200' => ! $pb->is_active])>{{ $pb->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                            </td>
                                            @if ($canUpdate)
                                                <td class="px-3 py-2 text-right">
                                                    <div class="inline-flex gap-1">
                                                        <button type="button" wire:click="editPositionBenefit({{ $pb->id }})" class="panel-action panel-action-primary">Edit</button>
                                                        <button type="button" wire:click="deletePositionBenefit({{ $pb->id }})" wire:confirm="Hapus tunjangan jabatan ini?" class="panel-action panel-action-danger">Hapus</button>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $canUpdate ? 4 : 3 }}" class="px-3 py-6 text-center text-slate-400">Belum ada tunjangan untuk jabatan ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="mt-4 space-y-4">
                        @if ($canUpdate)
                            <form wire:submit="savePositionCut" class="grid gap-3 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-2">
                                <div>
                                    <label class="panel-label">Jenis Potongan</label>
                                    <x-panel.search-select model="cutForm.salary_cuts_id" :options="$cutOptions" :selected="$cutForm['salary_cuts_id'] ?? ''" placeholder="Pilih potongan" empty-label="Pilih potongan" allow-empty />
                                    @error('cutForm.salary_cuts_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="panel-label" for="pc-amount">Nominal (Rp)</label>
                                    <input id="pc-amount" type="number" min="0" step="0.01" wire:model="cutForm.amount" class="panel-input">
                                    @error('cutForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="panel-label" for="pc-desc">Keterangan</label>
                                    <input id="pc-desc" type="text" wire:model="cutForm.desc" class="panel-input" placeholder="Opsional">
                                </div>
                                <div class="flex items-center justify-between gap-2 sm:col-span-2">
                                    <label class="panel-check-tile bg-white">
                                        <input type="checkbox" wire:model="cutForm.is_active" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        Aktif
                                    </label>
                                    <div class="flex gap-2">
                                        @if ($editingCutId)
                                            <button type="button" wire:click="cancelPositionCutEdit" class="panel-btn-secondary panel-btn-sm">Batal Edit</button>
                                        @endif
                                        <button type="submit" class="panel-btn-primary panel-btn-sm">{{ $editingCutId ? 'Perbarui' : '+ Tambah Potongan' }}</button>
                                    </div>
                                </div>
                            </form>
                        @endif

                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">Nama Potongan</th>
                                        <th class="px-3 py-2 font-semibold">Nominal</th>
                                        <th class="px-3 py-2 font-semibold">Status</th>
                                        @if ($canUpdate)<th class="px-3 py-2 text-right font-semibold">Aksi</th>@endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($positionCuts as $pc)
                                        <tr>
                                            <td class="px-3 py-2">
                                                <p class="font-semibold text-slate-800">{{ $pc->salaryCut?->name ?? '—' }}</p>
                                                @if ($pc->desc)<p class="text-[11px] text-slate-400">{{ $pc->desc }}</p>@endif
                                            </td>
                                            <td class="px-3 py-2 font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $pc->amount, 0, ',', '.') }}</td>
                                            <td class="px-3 py-2">
                                                <span @class(['panel-badge ring-1', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $pc->is_active, 'bg-slate-100 text-slate-600 ring-slate-200' => ! $pc->is_active])>{{ $pc->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                            </td>
                                            @if ($canUpdate)
                                                <td class="px-3 py-2 text-right">
                                                    <div class="inline-flex gap-1">
                                                        <button type="button" wire:click="editPositionCut({{ $pc->id }})" class="panel-action panel-action-primary">Edit</button>
                                                        <button type="button" wire:click="deletePositionCut({{ $pc->id }})" wire:confirm="Hapus potongan jabatan ini?" class="panel-action panel-action-danger">Hapus</button>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $canUpdate ? 4 : 3 }}" class="px-3 py-6 text-center text-slate-400">Belum ada potongan untuk jabatan ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closePositionComp" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus {{ $meta['label'] }}?</h3>
                <p class="mt-1.5 text-sm text-slate-500">
                    Data <span class="font-semibold text-slate-700">{{ data_get($deleting, 'name', data_get($deleting, 'service_grade', $meta['label'])) }}</span>
                    akan dihapus. Tindakan ini tidak bisa dibatalkan.
                </p>

                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">
                        Ya, hapus
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
