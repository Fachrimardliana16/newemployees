<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $system ? 'Error Log' : 'Log Aktivitas' }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $system ? 'Pesan error dan peringatan dari file log aplikasi.' : 'Riwayat aktivitas pengguna dan perubahan data.' }}
            </p>
        </div>

        @if ($system && $canManageSystem)
            <div class="flex gap-2">
                <button type="button" wire:click="download" class="panel-btn-secondary">Unduh log</button>
                <button type="button" wire:click="$set('confirmClear', true)" class="panel-btn-secondary text-rose-700 hover:bg-rose-50">Bersihkan</button>
            </div>
        @endif
    </div>

    @php($activeLogFilters = (filled($search) ? 1 : 0) + (filled($event) ? 1 : 0) + (filled($level) ? 1 : 0) + (filled($causer) ? 1 : 0) + (filled($dateFrom) ? 1 : 0) + (filled($dateTo) ? 1 : 0))

    <x-panel.filter
        :active="$activeLogFilters"
        :summary="'Menampilkan '.$logs->count().' dari '.$logs->total().' baris'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label class="panel-label" for="log-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="log-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="{{ $system ? 'Level atau pesan…' : 'Deskripsi, log, atau subjek…' }}">
                </div>
            </div>

            @if ($system)
                <div>
                    <label class="panel-label">Level</label>
                    <x-panel.search-select
                        model="level"
                        :options="['error' => 'Error', 'critical' => 'Critical', 'alert' => 'Alert', 'warning' => 'Warning', 'notice' => 'Notice', 'info' => 'Info']"
                        :selected="$level"
                        placeholder="Semua level"
                        empty-label="Semua level"
                        search-placeholder="Cari level…"
                        allow-empty
                        live
                    />
                </div>

                <div>
                    <label class="panel-label" for="log-date-from">Dari tanggal</label>
                    <input id="log-date-from" type="date" wire:model.live="dateFrom" class="panel-input">
                </div>

                <div>
                    <label class="panel-label" for="log-date-to">Sampai tanggal</label>
                    <input id="log-date-to" type="date" wire:model.live="dateTo" class="panel-input">
                </div>
            @else
                <div>
                    <label class="panel-label">Event</label>
                    <x-panel.search-select
                        model="event"
                        :options="['created' => 'Dibuat', 'updated' => 'Diperbarui', 'deleted' => 'Dihapus', 'restored' => 'Dipulihkan']"
                        :selected="$event"
                        placeholder="Semua event"
                        empty-label="Semua event"
                        search-placeholder="Cari event…"
                        allow-empty
                        live
                    />
                </div>

                <div>
                    <label class="panel-label" for="log-causer">Pelaku</label>
                    <input id="log-causer" type="search" wire:model.live.debounce.400ms="causer" class="panel-input" placeholder="Nama pelaku…">
                </div>

                <div>
                    <label class="panel-label" for="log-date-from">Dari tanggal</label>
                    <input id="log-date-from" type="date" wire:model.live="dateFrom" class="panel-input">
                </div>

                <div>
                    <label class="panel-label" for="log-date-to">Sampai tanggal</label>
                    <input id="log-date-to" type="date" wire:model.live="dateTo" class="panel-input">
                </div>
            @endif
        </div>

        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    <x-panel.table-skeleton
        rows="7"
        cols="5"
        targets="perPage,search,event,dateFrom,dateTo,causerId,level,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,event,dateFrom,dateTo,causerId,level,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            @if ($system)
                <table class="panel-table w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 font-semibold">Level</th>
                            <th class="px-5 py-3 font-semibold">Pesan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            @php($level = mb_strtolower($log['level']))
                            <tr wire:key="system-{{ $loop->index }}" class="align-top hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-500">{{ $log['date'] }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'panel-badge',
                                        'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => in_array($level, ['error', 'critical', 'alert', 'emergency'], true),
                                        'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $level === 'warning',
                                        'bg-blue-50 text-blue-700 ring-1 ring-blue-200' => in_array($level, ['notice', 'info'], true),
                                        'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! in_array($level, ['error', 'critical', 'alert', 'emergency', 'warning', 'notice', 'info'], true),
                                    ])>{{ $log['level'] }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <pre class="max-h-40 overflow-y-auto whitespace-pre-wrap break-words font-mono text-xs text-slate-600">{{ $log['message'] }}</pre>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada log yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="panel-table w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="created_at" label="Waktu" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="log_name" label="Log" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="description" label="Deskripsi" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3 font-semibold">Pelaku</th>
                            <th class="px-5 py-3 font-semibold">Subjek</th>
                            <th class="px-5 py-3">
                                <x-panel.sort-header field="event" label="Event" :sort-field="$sortField" :sort-direction="$sortDirection" />
                            </th>
                            <th class="px-5 py-3 font-semibold">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr wire:key="activity-{{ $log->id }}" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->log_name ?: '—' }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-900">{{ $log->description }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->causer?->name ?? ($log->causer_type ? class_basename($log->causer_type).'#'.$log->causer_id : '—') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->subject_type ? class_basename($log->subject_type).'#'.$log->subject_id : '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->event ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    @if (! empty($log->properties?->toArray()))
                                        <details class="max-w-xs">
                                            <summary class="cursor-pointer text-xs font-semibold text-brand-700">Lihat perubahan</summary>
                                            <pre class="mt-2 max-h-40 overflow-auto rounded-lg bg-slate-900 p-2 font-mono text-[11px] leading-relaxed text-slate-100">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada aktivitas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </div>

    @if ($confirmClear)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <h3 class="text-lg font-bold text-slate-900">Bersihkan file log?</h3>
                <p class="mt-1 text-sm text-slate-500">Seluruh isi <code>laravel.log</code> akan dihapus. Tindakan ini tidak bisa dibatalkan.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="$set('confirmClear', false)" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="clear" class="panel-btn-danger">Ya, bersihkan</button>
                </div>
            </div>
        </div>
    @endif
</div>
