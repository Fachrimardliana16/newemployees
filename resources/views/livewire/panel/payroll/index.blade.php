<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Payroll</h1>
            <p class="mt-1 text-sm text-slate-500">Rekap penggajian pegawai per periode beserta rincian komponen.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('panel.employee.staff.index', ['module' => 'payroll']) }}" class="panel-btn-secondary text-xs">Kelola Data Payroll</a>
            @if ($canCreate)
                <button type="button" wire:click="openMassPayrollModal" class="panel-btn-primary">Generasi Payroll Massal</button>
            @endif
        </div>
    </div>

    @php
        $activePayrollFilters = (filled($search) ? 1 : 0) + (filled($status) ? 1 : 0);
    @endphp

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

    <x-panel.table-skeleton
        rows="7"
        cols="6"
        targets="perPage,search,period,department,status,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,period,department,status,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[920px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="employee" label="Pegawai" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="payroll_period" label="Periode" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="base_salary" label="Gaji pokok" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Tunjangan</th>
                        <th class="px-5 py-3 font-semibold">Potongan</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="net_salary" label="Bersih" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="payment_status" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payrolls as $payroll)
                        <tr wire:key="payroll-row-{{ $payroll->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-semibold text-slate-900" data-label="Pegawai">{{ $payroll->employee?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $payroll->payroll_period?->translatedFormat('M Y') }}</td>
                            <td class="px-5 py-3 text-slate-600 tabular-nums" data-label="Gaji pokok">Rp {{ number_format((float) $payroll->base_salary, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-slate-600 tabular-nums" data-label="Tunjangan">Rp {{ number_format((float) $payroll->total_allowance, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-slate-600 tabular-nums" data-label="Potongan">Rp {{ number_format((float) $payroll->total_deduction, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 font-bold text-slate-900 tabular-nums" data-label="Bersih">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                            <td class="px-5 py-3" data-label="Status">
                                <span @class([
                                    'panel-badge ring-1',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => $payroll->payment_status === 'paid',
                                    'bg-sky-50 text-sky-700 ring-sky-200' => $payroll->payment_status === 'approved',
                                    'bg-amber-50 text-amber-700 ring-amber-200' => $payroll->payment_status === 'calculated',
                                    'bg-slate-100 text-slate-700 ring-slate-200' => ! in_array($payroll->payment_status, ['paid', 'approved', 'calculated'], true),
                                ])>
                                    {{ $statuses[$payroll->payment_status] ?? $payroll->payment_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" wire:click="openView({{ $payroll->id }})" class="panel-action panel-action-neutral">Rincian</button>
                                    @if ($canUpdate && in_array($payroll->payment_status, ['draft', 'calculated'], true))
                                        <button type="button" wire:click="approvePayroll({{ $payroll->id }})" class="panel-action panel-action-primary">Setujui</button>
                                    @endif
                                    @if ($canUpdate && $payroll->payment_status !== 'paid')
                                        <button type="button" wire:click="markPayrollPaid({{ $payroll->id }})" class="panel-action panel-action-success">Dibayar</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data payroll pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payrolls->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $payrolls->links() }}</div>
        @endif
    </div>

    @if ($showMassPayrollModal)
        <div class="panel-modal-backdrop" wire:click.self="closeMassPayrollModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Generasi Payroll Massal</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Hitung otomatis gaji, tunjangan, dan potongan untuk seluruh pegawai aktif.</p>
                    </div>
                    <button type="button" wire:click="closeMassPayrollModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="generateMassPayroll" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="mass-pay-period">Periode Payroll</label>
                        <input id="mass-pay-period" type="month" wire:model="massPayrollPeriod" class="panel-input">
                        @error('massPayrollPeriod') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeMassPayrollModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Proses Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($viewing)
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-2xl">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Rincian Payroll</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $viewing->employee?->name ?? '—' }} · {{ $viewing->payroll_period?->translatedFormat('F Y') }}</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Gaji Kotor</p>
                        <p class="mt-1 text-sm font-bold text-slate-900 tabular-nums">Rp {{ number_format((float) $viewing->gross_salary, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Potongan</p>
                        <p class="mt-1 text-sm font-bold text-rose-700 tabular-nums">Rp {{ number_format((float) $viewing->total_deduction, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Gaji Bersih</p>
                        <p class="mt-1 text-sm font-bold text-brand-900 tabular-nums">Rp {{ number_format((float) $viewing->net_salary, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2 rounded-xl border border-slate-200 p-3 text-xs sm:grid-cols-5">
                    <div><span class="text-slate-400">Hari Kerja:</span> <strong class="text-slate-800">{{ $viewing->work_days }}</strong></div>
                    <div><span class="text-slate-400">Hadir:</span> <strong class="text-slate-800">{{ $viewing->present_days }}</strong></div>
                    <div><span class="text-slate-400">Terlambat:</span> <strong class="text-slate-800">{{ $viewing->late_count }}</strong></div>
                    <div><span class="text-slate-400">Alpa:</span> <strong class="text-slate-800">{{ $viewing->absent_count }}</strong></div>
                    <div><span class="text-slate-400">Lembur:</span> <strong class="text-slate-800">{{ number_format((float) $viewing->overtime_hours, 1) }} j</strong></div>
                </div>

                @if ($viewing->details->isNotEmpty())
                    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">Komponen</th>
                                    <th class="px-3 py-2 font-semibold">Tipe</th>
                                    <th class="px-3 py-2 text-right font-semibold">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($viewing->details as $detail)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <p class="font-semibold text-slate-800">{{ $detail->component_name }}</p>
                                            @if ($detail->calculation_note)
                                                <p class="text-[11px] text-slate-400">{{ $detail->calculation_note }}</p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($detail->component_type === 'deduction')
                                                <span class="panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Potongan</span>
                                            @elseif ($detail->component_type === 'bonus')
                                                <span class="panel-badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Bonus</span>
                                            @else
                                                <span class="panel-badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Pendapatan</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $detail->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-center text-xs text-slate-400">Tidak ada rincian komponen tersimpan.</p>
                @endif

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
