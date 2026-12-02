<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $archived !== '' ? 'Arsip Lamaran' : 'Lamaran Kerja' }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $archived !== '' ? 'Lamaran yang sudah memiliki keputusan akhir.' : 'Kelola lamaran, proses interview, dan keputusan penerimaan.' }}
            </p>
        </div>
    </div>

    <x-panel.filter :active="filled($search) + filled($status)" :summary="'Menampilkan '.$applications->count().' dari '.$applications->total().' lamaran'">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="panel-label" for="recruitment-search">Cari pelamar</label>
                <input id="recruitment-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama, email, telepon, atau nomor lamaran…">
            </div>
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select
                    model="status"
                    :options="$statuses"
                    :selected="$status"
                    placeholder="Semua status"
                    empty-label="Semua status"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>
        </div>
        <button type="button" wire:click="resetFilters" class="mt-3 text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pelamar</th>
                        <th class="px-5 py-3 font-semibold">Posisi</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        <tr wire:key="application-{{ $application->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3" data-label="Pelamar">
                                <p class="font-semibold text-slate-900">{{ $application->name }}</p>
                                <p class="text-xs text-slate-500">{{ $application->application_number ?: '—' }} · {{ $application->email ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Posisi">{{ $application->appliedPosition?->name ?? '—' }}</td>
                            <td class="px-5 py-3" data-label="Status">
                                <span class="panel-badge bg-slate-100 text-slate-700 ring-1 ring-slate-200">{{ $statuses[$application->status] ?? $application->status }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tanggal">{{ $application->submitted_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <a href="{{ \App\Support\PanelContext::route('recruitment.applications.show', $application->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">
                                    Detail
                                    <x-panel.icon name="chevron-right" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada lamaran yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $applications->links() }}</div>
        @endif
    </div>
</div>
