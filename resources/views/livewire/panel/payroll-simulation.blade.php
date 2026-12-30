<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Simulasi & Pratinjau Payroll</h1>
        <p class="mt-1 text-sm text-slate-500">Hitung estimasi slip gaji pegawai berdasarkan periode yang dipilih.</p>
    </div>

    <div class="panel-card p-4 sm:p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="panel-label">Pilih Pegawai</label>
                <x-panel.search-select
                    model="employee_id"
                    :options="$employees"
                    :selected="$employee_id"
                    placeholder="Pilih pegawai…"
                    empty-label="Pilih pegawai…"
                    search-placeholder="Cari nama pegawai…"
                    allow-empty
                    live
                />
            </div>

            <div>
                <label class="panel-label" for="sim-period">Periode Gaji</label>
                <input id="sim-period" type="date" wire:model.live="payroll_period" class="panel-input">
            </div>
        </div>
    </div>

    @if ($result && $employee)
        <div class="panel-card p-5 sm:p-6">
            <div class="flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Simulasi Slip Gaji — {{ $employee->name }}</h2>
                    <p class="text-sm text-slate-500">Periode: {{ \Illuminate\Support\Carbon::parse($payroll_period)->translatedFormat('F Y') }}</p>
                </div>
                <span class="panel-badge bg-brand-50 text-brand-700 ring-1 ring-brand-200">{{ $employee->grade?->name ?? 'Tanpa golongan' }}</span>
            </div>

            <div class="mt-5 grid gap-6 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wide text-emerald-700">Penerimaan</h3>
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-600">Gaji Pokok</span>
                            <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $result['base_salary'], 0, ',', '.') }}</span>
                        </div>
                        @foreach ($result['allowances'] as $item)
                            <div class="flex justify-between gap-3">
                                <div>
                                    <p class="text-slate-600">{{ $item['name'] }}</p>
                                    @if (! empty($item['note']))
                                        <p class="text-xs text-slate-400">{{ $item['note'] }}</p>
                                    @endif
                                </div>
                                <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $item['amount'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex justify-between border-t border-dashed border-slate-200 pt-3 font-bold text-slate-900">
                        <span>Total Bruto</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $result['gross_salary'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wide text-rose-700">Potongan</h3>
                    <div class="mt-3 space-y-2 text-sm">
                        @forelse ($result['deductions'] as $item)
                            <div class="flex justify-between gap-3">
                                <div>
                                    <p class="text-slate-600">{{ $item['name'] }}</p>
                                    @if (! empty($item['note']))
                                        <p class="text-xs text-slate-400">{{ $item['note'] }}</p>
                                    @endif
                                </div>
                                <span class="font-semibold text-rose-700 tabular-nums">- Rp {{ number_format((float) $item['amount'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Tidak ada potongan.</p>
                        @endforelse
                    </div>
                    <div class="mt-4 flex justify-between border-t border-dashed border-slate-200 pt-3 font-bold text-slate-900">
                        <span>Total Potongan</span>
                        <span class="text-rose-700 tabular-nums">Rp {{ number_format((float) $result['total_deduction'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-brand-900 to-brand-800 p-5 text-white shadow-lg shadow-brand-900/20 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-200">Estimasi Gaji Bersih (Take Home Pay)</p>
                    <p class="mt-1 text-3xl font-extrabold tabular-nums text-white">Rp {{ number_format((float) $result['net_salary'], 0, ',', '.') }}</p>
                </div>
                <div class="grid grid-cols-3 gap-3 text-center text-xs sm:text-sm">
                    <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                        <p class="font-bold tabular-nums text-white">{{ $result['attendance_data']['present_days'] }}/{{ $result['attendance_data']['work_days'] }}</p>
                        <p class="text-[11px] text-blue-200">Hadir</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                        <p class="font-bold tabular-nums text-amber-200">{{ $result['attendance_data']['late_count'] }}</p>
                        <p class="text-[11px] text-blue-200">Terlambat</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                        <p class="font-bold tabular-nums text-rose-200">{{ $result['attendance_data']['absent_count'] ?? 0 }}</p>
                        <p class="text-[11px] text-blue-200">Alpa</p>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-400">
            Pilih pegawai dan periode untuk melihat rincian simulasi payroll.
        </div>
    @endif
</div>
