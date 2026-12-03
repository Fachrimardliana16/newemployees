<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Payroll</h1>
        <p class="mt-1 text-sm text-slate-500">Rekap penggajian pegawai per periode.</p>
    </div>

    @php($activePayrollFilters = (filled($search) ? 1 : 0) + (filled($status) ? 1 : 0))

    <x-panel.filter
        :active="$activePayrollFilters"
        :summary="'Menampilkan '.$payrolls->count().' dari '.$payrolls->total().' data gaji'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label class="panel-label" for="pay-period">Periode</label>
                <input id="pay-period" type="month" wire:model.live="period" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Status bayar</label>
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
            <div>
                <label class="panel-label" for="pay-search">Cari pegawai</label>
                <input id="pay-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama atau NIPPAM">
            </div>
        </div>
        <p class="mt-3 text-sm text-slate-500">
            Total bersih periode ini: <strong class="text-slate-900">Rp {{ number_format((float) $totalNet, 0, ',', '.') }}</strong>
        </p>
    </x-panel.filter>

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">Periode</th>
                        <th class="px-5 py-3 font-semibold">Gaji pokok</th>
                        <th class="px-5 py-3 font-semibold">Tunjangan</th>
                        <th class="px-5 py-3 font-semibold">Potongan</th>
                        <th class="px-5 py-3 font-semibold">Bersih</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payrolls as $payroll)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-semibold text-slate-900" data-label="Pegawai">{{ $payroll->employee?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $payroll->payroll_period?->translatedFormat('M Y') }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Gaji pokok">Rp {{ number_format((float) $payroll->base_salary, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tunjangan">Rp {{ number_format((float) $payroll->total_allowance, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Potongan">Rp {{ number_format((float) $payroll->total_deduction, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 font-bold text-slate-900" data-label="Bersih">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                            <td class="px-5 py-3" data-label="Status">
                                <span class="panel-badge bg-slate-100 text-slate-700 ring-1 ring-slate-200">
                                    {{ $statuses[$payroll->payment_status] ?? $payroll->payment_status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data payroll pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payrolls->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $payrolls->links() }}</div>
        @endif
    </div>
</div>
