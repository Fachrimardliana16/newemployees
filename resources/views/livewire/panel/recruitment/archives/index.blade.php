<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Arsip Lamaran</h1>
            <p class="mt-1 text-sm text-slate-500">Snapshot riwayat lamaran yang telah diterima, ditolak, atau diarsipkan.</p>
        </div>
        <a href="{{ \App\Support\PanelContext::route('recruitment.applications.index') }}" class="panel-btn-secondary text-xs">
            Kembali ke Lamaran Kerja
        </a>
    </div>

    @php
        $activeFilters = (filled($search) ? 1 : 0)
            + (filled($decision) ? 1 : 0)
            + (filled($decisionFrom) ? 1 : 0)
            + (filled($decisionUntil) ? 1 : 0)
            + (filled($trashed) ? 1 : 0);
    @endphp

    <x-panel.filter :active="$activeFilters" :summary="'Menampilkan '.$archives->count().' dari '.$archives->total().' arsip'">
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <label class="panel-label" for="archive-search">Cari</label>
                <input id="archive-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama, email, nomor lamaran, atau alasan…">
            </div>
            <div>
                <label class="panel-label">Keputusan</label>
                <x-panel.search-select model="decision" :options="$decisions" :selected="$decision" placeholder="Semua keputusan" empty-label="Semua keputusan" :searchable="false" allow-empty live />
            </div>
            <div>
                <label class="panel-label" for="ar-from">Dari Tanggal</label>
                <input id="ar-from" type="date" wire:model.live="decisionFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="ar-until">Sampai Tanggal</label>
                <input id="ar-until" type="date" wire:model.live="decisionUntil" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Data Sampah</label>
                <x-panel.search-select model="trashed" :options="['with' => 'Aktif + Sampah', 'only' => 'Hanya Sampah']" :selected="$trashed" placeholder="Aktif saja" empty-label="Aktif saja" :searchable="false" allow-empty live />
            </div>
        </div>
        <button type="button" wire:click="resetFilters" class="mt-3 panel-action panel-action-primary px-2 py-1">Reset filter</button>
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
            <button type="button" wire:click="deleteSelected" wire:confirm="Pindahkan arsip terpilih ke sampah?" class="panel-btn-danger-soft panel-btn-sm" @disabled(count($selectedIds) === 0)>Hapus terpilih</button>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <x-panel.table-skeleton
        rows="6"
        cols="5"
        targets="perPage,search,decision,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,decision,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[780px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete)
                            <th class="w-10 px-3 py-3"><span class="sr-only">Pilih</span></th>
                        @endif
                        <th class="px-5 py-3 font-semibold">Pelamar</th>
                        <th class="px-5 py-3 font-semibold">Posisi</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="decision" label="Keputusan" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Diputuskan Oleh</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="decision_date" label="Kontrak" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($archives as $archive)
                        @php
                            $isTrashed = method_exists($archive, 'trashed') && $archive->trashed();
                            $badgeClass = match ((string) $archive->decision) {
                                'accepted' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200',
                            };
                        @endphp
                        <tr wire:key="archive-{{ $archive->id }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            @if ($canDelete)
                                <td class="px-3 py-3" data-label="">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $archive->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @disabled($isTrashed)>
                                </td>
                            @endif
                            <td class="px-5 py-3" data-label="Pelamar">
                                <p class="font-semibold text-slate-900">
                                    {{ $archive->snapshot_name }}
                                    @if ($isTrashed)
                                        <span class="ml-1 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Sampah</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $archive->snapshot_app_number }} · {{ $archive->snapshot_email }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Posisi">{{ $archive->snapshot_position }}</td>
                            <td class="px-5 py-3" data-label="Keputusan">
                                <span class="panel-badge {{ $badgeClass }}">{{ $decisions[$archive->decision] ?? ucfirst((string) $archive->decision) }}</span>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $archive->decision_date?->translatedFormat('d M Y') ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Diputuskan Oleh">{{ $archive->decidedByUser?->name ?? '—' }}</td>
                            <td class="px-5 py-3" data-label="Kontrak">
                                @if ($archive->employee_agreement_exists)
                                    <span class="panel-badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Ada</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restoreArchive({{ $archive->id }})" class="panel-action panel-action-success">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteArchive({{ $archive->id }})" wire:confirm="Hapus permanen arsip ini?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                        @endif
                                    @else
                                        @if ($canView)
                                            <a href="{{ \App\Support\PanelContext::route('recruitment.archives.show', $archive->id) }}" class="panel-action panel-action-primary">Detail</a>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" wire:click="deleteArchive({{ $archive->id }})" wire:confirm="Pindahkan arsip ini ke sampah?" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canDelete ? 7 : 6 }}" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada arsip lamaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($archives->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $archives->links() }}</div>
        @endif
    </div>
</div>
