@php($fmt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—')
@php($tabs = [
    'personal' => 'Data Personal',
    'employment' => 'Kepegawaian',
    ...($canViewFinance ? ['finance' => 'Finansial & Asuransi'] : []),
    ...($canViewCareer ? ['career' => 'Riwayat Karir'] : []),
    ...($canViewLetters ? ['letters' => 'Surat Tugas & SPPD'] : []),
    ...($canViewAttendance ? ['attendance' => 'Riwayat Presensi'] : []),
    ...($canViewDocuments ? ['documents' => 'Dokumen'] : []),
    ...($canViewPermissions ? ['permissions' => 'Izin & Cuti'] : []),
])

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('employees.index') }}" class="panel-btn-icon" title="Kembali" aria-label="Kembali ke daftar pegawai">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Detail Pegawai</h1>
                <p class="text-sm text-slate-500">{{ $employee->name }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canUpdateEmployee)
                <a href="{{ \App\Support\PanelContext::route('employees.edit', $employee->id) }}" class="panel-btn-primary text-xs">
                    Edit Pegawai
                </a>
            @endif
            <a href="{{ route('employees.print', $employee->id) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">
                <x-panel.icon name="printer" class="h-4 w-4" />
                Cetak Profil
            </a>
        </div>
    </div>

    <div class="panel-card overflow-hidden">
        <div class="bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 px-5 py-5 text-white sm:px-6 sm:py-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/15 text-2xl font-bold ring-1 ring-white/20">
                    @if ($employee->image)
                        <img src="{{ \App\Support\PanelContext::route('employees.photo', $employee->id) }}" alt="{{ $employee->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                    @else
                        {{ \App\Support\PanelFormat::initial($employee->name) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-xl font-bold">{{ $employee->name }}</h2>
                    <p class="mt-1 text-sm text-blue-100">
                        {{ $employee->position?->name ?? '—' }} · {{ $employee->department?->name ?? '—' }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-white/15 px-3 py-1 font-semibold tabular-nums">NIPPAM {{ $employee->nippam ?: '—' }}</span>
                        <span class="rounded-full bg-white/15 px-3 py-1 font-semibold">{{ $employee->employmentStatus?->name ?? 'Status belum diisi' }}</span>
                        @if ($employee->grade)
                            <span class="rounded-full bg-white/15 px-3 py-1 font-semibold">Golongan {{ $employee->grade->name }}</span>
                        @endif
                        <span class="rounded-full bg-emerald-500/25 px-3 py-1 font-semibold tabular-nums text-emerald-100 ring-1 ring-emerald-300/40">Kelengkapan {{ $employee->getDataCompletenessPercentage() }}%</span>
                    </div>
                    <p class="mt-3 text-xs text-blue-100">
                        Masuk {{ $fmt($employee->entry_date) }}
                        @if ($employee->formatted_length_service)
                            · Masa kerja {{ $employee->formatted_length_service }}
                        @endif
                        @if ($employee->retirement)
                            · Pensiun {{ $fmt($employee->retirement) }}
                        @endif
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/10">
                        <p class="text-xl font-bold tabular-nums">{{ $attendanceThisMonth }}</p>
                        <p class="text-[11px] text-blue-200">Absensi bulan ini</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/10">
                        <p class="text-xl font-bold tabular-nums">{{ $pendingPermissions }}</p>
                        <p class="text-[11px] text-blue-200">Izin menunggu</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel-tabs no-scrollbar" role="tablist" aria-label="Tab detail pegawai">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $key }}')"
                    @class([
                        'panel-tab',
                        'border-b-2 border-brand-600 bg-brand-50/50 text-brand-700' => $tab === $key,
                        'text-slate-500 hover:text-slate-800' => $tab !== $key,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex justify-end px-5 pt-3 sm:px-6">
            <button type="button" wire:click="toggleShowAll" class="panel-action panel-action-primary">
                {{ $showAll ? 'Tampilkan ringkas' : 'Lihat semua riwayat' }}
            </button>
        </div>

        <div class="p-5 sm:p-6">
            @if ($tab === 'personal')
                @php($personalFields = [
                    'NIK (KTP)' => $employee->id_number,
                    'Jenis kelamin' => $employee->gender ? ucfirst($employee->gender) : null,
                    'Tempat lahir' => $employee->place_birth,
                    'Tanggal lahir' => $fmt($employee->date_birth),
                    'Usia' => filled($employee->age) ? $employee->age.' tahun' : null,
                    'Status perkawinan' => $employee->marital_status,
                    'Agama' => $employee->religion,
                    'Golongan darah' => $employee->blood_type,
                    'Email pribadi' => $employee->email,
                    'No. telepon' => $employee->phone_number,
                    'Alamat sesuai KTP' => $employee->address,
                ])

                <div class="grid gap-x-8 gap-y-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($personalFields as $label => $value)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                            <p class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) && $value !== '—' ? $value : '—' }}</p>
                        </div>
                    @endforeach
                </div>

                @if ($canViewFamily)
                <div class="mt-8 border-t border-slate-100 pt-6">
                    <h3 class="text-sm font-bold text-slate-900">Data Anggota Keluarga</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="panel-table w-full min-w-[640px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Nama</th>
                                    <th class="px-4 py-3 font-semibold">Hubungan</th>
                                    <th class="px-4 py-3 font-semibold">L/P</th>
                                    <th class="px-4 py-3 font-semibold">Tanggal lahir</th>
                                    <th class="px-4 py-3 font-semibold">Telepon</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($families as $family)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">
                                            {{ $family->family_name }}
                                            @if ($family->is_emergency_contact)
                                                <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Darurat</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $family->masterFamily?->name ?? '—' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $family->family_gender }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $fmt($family->family_date_birth) }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $family->family_phone ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada data keluarga.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            @endif

            @if ($tab === 'employment')
                @php($employmentFields = [
                    'Unit kerja' => $employee->department?->name,
                    'Sub unit kerja' => $employee->subDepartment?->name,
                    'Jabatan' => $employee->position?->name,
                    'Status kepegawaian' => $employee->employmentStatus?->name,
                    'Pendidikan terakhir' => $employee->education?->name,
                    'Golongan' => $employee->grade?->name,
                    'Masa kerja golongan' => $employee->serviceGrade ? $employee->serviceGrade->service_grade.' tahun' : null,
                    'TMT pengangkatan' => $fmt($employee->permanent_appointment_date),
                    'Masa kerja' => $employee->formatted_length_service ?: null,
                    'Email kantor' => $employee->office_email,
                    'Tanggal masuk' => $fmt($employee->entry_date),
                    'Akhir perjanjian' => $fmt($employee->agreement_date_end),
                    'Tanggal pensiun' => $fmt($employee->retirement),
                    'Sisa cuti' => $employee->remaining_leave_balance !== null ? $employee->remaining_leave_balance.' hari' : null,
                ])

                <div class="grid gap-x-8 gap-y-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($employmentFields as $label => $value)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                            <p class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) && $value !== '—' ? $value : '—' }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-8 border-t border-slate-100 pt-6">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Kontrak & Perjanjian</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="panel-table w-full min-w-[680px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Nomor Kontrak</th>
                                    <th class="px-4 py-3 font-semibold">Jenis</th>
                                    <th class="px-4 py-3 font-semibold">Mulai</th>
                                    <th class="px-4 py-3 font-semibold">Selesai</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($agreements as $agreement)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $agreement->agreement_number ?: '—' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $agreement->masterAgreement?->name ?? '—' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $fmt($agreement->agreement_date_start) }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $fmt($agreement->agreement_date_end) }}</td>
                                        <td class="px-4 py-3">
                                            <span @class([
                                                'panel-badge',
                                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $agreement->is_active,
                                                'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $agreement->is_active,
                                            ])>{{ $agreement->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada riwayat kontrak.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($tab === 'finance')
                @php($financeFields = [
                    'Gaji pokok' => $employee->basic_salary_amount ? 'Rp '.number_format((float) $employee->basic_salary_amount, 0, ',', '.') : null,
                    'No. rekening bank' => $employee->bank_account_number,
                    'NPWP' => $employee->npwp_number,
                    'BPJS Ketenagakerjaan' => $employee->bpjs_tk_number,
                    'Status BPJS TK' => $employee->bpjs_tk_status,
                    'BPJS Kesehatan' => $employee->bpjs_kes_number,
                    'Status BPJS Kesehatan' => $employee->bpjs_kes_status,
                    'Kelas BPJS Kesehatan' => $employee->bpjs_kes_class,
                    'DPLK pribadi' => $employee->rek_dplk_pribadi,
                    'DPLK bersama' => $employee->rek_dplk_bersama,
                    'Dapenma' => $employee->dapenma_number,
                    'PHDP Dapenma' => $employee->dapenma_phdp ? 'Rp '.number_format((float) $employee->dapenma_phdp, 0, ',', '.') : null,
                    'Status Dapenma' => $employee->dapenma_status,
                ])

                <div class="grid gap-x-8 gap-y-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($financeFields as $label => $value)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                            <p class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) && $value !== '—' ? $value : '—' }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-8 border-t border-slate-100 pt-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Tunjangan Pribadi</h3>
                        @if ($canCreateBenefit)
                            <button type="button" wire:click="openBenefitCreate" class="panel-btn-primary panel-btn-sm">+ Tambah Tunjangan</button>
                        @endif
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="panel-table w-full min-w-[600px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Nama Tunjangan</th>
                                    <th class="px-4 py-3 font-semibold">Nominal</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($benefits as $benefit)
                                    <tr wire:key="emp-benefit-{{ $benefit->id }}">
                                        <td class="px-4 py-3" data-label="Nama Tunjangan">
                                            <p class="font-medium text-slate-900">{{ $benefit->benefit_name }}</p>
                                            @if ($benefit->description)
                                                <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($benefit->description, 60) }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-slate-900 tabular-nums" data-label="Nominal">Rp {{ number_format((float) $benefit->amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3" data-label="Status">
                                            <span @class([
                                                'panel-badge',
                                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $benefit->is_active,
                                                'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $benefit->is_active,
                                            ])>{{ $benefit->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right" data-label="Aksi">
                                            <div class="inline-flex gap-1">
                                                @if ($canUpdateBenefit)
                                                    <button type="button" wire:click="openBenefitEdit({{ $benefit->id }})" class="panel-action panel-action-primary">Edit</button>
                                                @endif
                                                @if ($canDeleteBenefit)
                                                    <button type="button" wire:click="deleteBenefit({{ $benefit->id }})" wire:confirm="Hapus tunjangan pribadi ini?" class="panel-action panel-action-danger">Hapus</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada tunjangan pribadi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-8 border-t border-slate-100 pt-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Potongan Pribadi (Hutang / Koperasi)</h3>
                        @if ($canCreateCut)
                            <button type="button" wire:click="openCutCreate" class="panel-btn-primary panel-btn-sm">+ Tambah Potongan</button>
                        @endif
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="panel-table w-full min-w-[680px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Nama Potongan</th>
                                    <th class="px-4 py-3 font-semibold">Tipe</th>
                                    <th class="px-4 py-3 font-semibold">Nominal / %</th>
                                    <th class="px-4 py-3 font-semibold">Progress</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($salaryCuts as $cut)
                                    <tr wire:key="emp-cut-{{ $cut->id }}">
                                        <td class="px-4 py-3" data-label="Nama Potongan">
                                            <p class="font-medium text-slate-900">{{ $cut->cut_name }}</p>
                                            @if ($cut->description)
                                                <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($cut->description, 60) }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3" data-label="Tipe">
                                            <span @class([
                                                'panel-badge',
                                                'bg-blue-50 text-blue-700 ring-1 ring-blue-200' => $cut->cut_type === 'permanent',
                                                'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $cut->cut_type === 'temporary',
                                            ])>{{ $cut->cut_type === 'temporary' ? 'Sementara' : 'Tetap' }}</span>
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-slate-900 tabular-nums" data-label="Nominal / %">
                                            @if ($cut->calculation_type === 'percentage')
                                                {{ rtrim(rtrim(number_format((float) $cut->amount, 2, ',', '.'), '0'), ',') }}%
                                            @else
                                                Rp {{ number_format((float) $cut->amount, 0, ',', '.') }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 tabular-nums" data-label="Progress">
                                            {{ $cut->cut_type === 'temporary' ? (($cut->paid_months ?? 0).' / '.($cut->installment_months ?? 0)) : '—' }}
                                        </td>
                                        <td class="px-4 py-3" data-label="Status">
                                            <span @class([
                                                'panel-badge',
                                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $cut->is_active,
                                                'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! (bool) $cut->is_active,
                                            ])>{{ $cut->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right" data-label="Aksi">
                                            <div class="inline-flex gap-1">
                                                @if ($canUpdateCut)
                                                    <button type="button" wire:click="openCutEdit({{ $cut->id }})" class="panel-action panel-action-primary">Edit</button>
                                                @endif
                                                @if ($canDeleteCut)
                                                    <button type="button" wire:click="deleteCut({{ $cut->id }})" wire:confirm="Hapus potongan pribadi ini?" class="panel-action panel-action-danger">Hapus</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada potongan pribadi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($tab === 'career')
                <div class="space-y-8">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Mutasi</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor SK</th>
                                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th class="px-4 py-3 font-semibold">Dari</th>
                                        <th class="px-4 py-3 font-semibold">Ke</th>
                                        <th class="px-4 py-3 font-semibold">Diterapkan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($mutations as $mutation)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $mutation->decision_letter_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($mutation->mutation_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $mutation->oldDepartment?->name ?? '—' }} / {{ $mutation->oldPosition?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $mutation->newDepartment?->name ?? '—' }} / {{ $mutation->newPosition?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $mutation->is_applied ? 'Ya' : 'Belum' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada mutasi.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Promosi & Demosi</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[680px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor SK</th>
                                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th class="px-4 py-3 font-semibold">Jenis</th>
                                        <th class="px-4 py-3 font-semibold">Jabatan Baru</th>
                                        <th class="px-4 py-3 font-semibold">Diterapkan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($movements as $movement)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $movement->decision_letter_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($movement->movement_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $movement->type === 'demotion' ? 'Demosi' : 'Promosi' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $movement->newPosition?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $movement->is_applied ? 'Ya' : 'Belum' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat promosi/demosi.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Kenaikan Golongan</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[620px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor SK</th>
                                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th class="px-4 py-3 font-semibold">Golongan Lama</th>
                                        <th class="px-4 py-3 font-semibold">Golongan Baru</th>
                                        <th class="px-4 py-3 font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($promotions as $promotion)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $promotion->decision_letter_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($promotion->promotion_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $promotion->oldSalaryGrade?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $promotion->newSalaryGrade?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ ucfirst($promotion->status ?? 'draft') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada kenaikan golongan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Kenaikan Gaji Berkala (KGB)</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[620px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor SK</th>
                                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th class="px-4 py-3 font-semibold">Golongan Baru</th>
                                        <th class="px-4 py-3 font-semibold">MKG Baru</th>
                                        <th class="px-4 py-3 font-semibold">Gaji Baru</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($increases as $increase)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $increase->number_psi ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($increase->date_periodic_salary_increase) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $increase->newSalaryGrade?->name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $increase->newServiceGrade?->service_grade ?? '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $increase->total_basic_salary ? 'Rp '.number_format((float) $increase->total_basic_salary, 0, ',', '.') : '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada KGB.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Pengangkatan</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[520px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor SK</th>
                                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th class="px-4 py-3 font-semibold">Diterapkan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($appointments as $appointment)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $appointment->decision_letter_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($appointment->appointment_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $appointment->is_applied ? 'Ya' : 'Belum' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">Belum ada pengangkatan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($tab === 'letters')
                <div class="space-y-8">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori Surat Tugas</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor Surat</th>
                                        <th class="px-4 py-3 font-semibold">Tugas</th>
                                        <th class="px-4 py-3 font-semibold">Mulai</th>
                                        <th class="px-4 py-3 font-semibold">Selesai</th>
                                        <th class="px-4 py-3 font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($assignmentLetters as $letter)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $letter->registration_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($letter->task, 60) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($letter->start_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($letter->end_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $letter->status ?: '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada surat tugas.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Histori SPPD / Perjalanan Dinas</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="panel-table w-full min-w-[680px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nomor Surat</th>
                                        <th class="px-4 py-3 font-semibold">Tujuan</th>
                                        <th class="px-4 py-3 font-semibold">Berangkat</th>
                                        <th class="px-4 py-3 font-semibold">Kembali</th>
                                        <th class="px-4 py-3 font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($travelLetters as $letter)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $letter->registration_number ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $letter->destination ?: '—' }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($letter->start_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $fmt($letter->end_date) }}</td>
                                            <td class="px-4 py-3 text-slate-600">{{ $letter->status ?: '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada perjalanan dinas.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($tab === 'attendance')
                <div class="overflow-x-auto">
                    <table class="panel-table w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Waktu</th>
                                <th class="px-4 py-3 font-semibold">State</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Lokasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($attendance as $record)
                                <tr>
                                    <td class="px-4 py-3 text-slate-900">{{ $record->attendance_time?->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ \App\Support\PanelFormat::attendanceState($record->state) }}</td>
                                    <td class="px-4 py-3"><x-panel.status-badge type="attendance" :status="$record->attendance_status" /></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $record->location_address ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-10 text-center text-slate-400">Belum ada data absensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($tab === 'documents')
                <div class="space-y-3">
                    @forelse ($documents as $document)
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <x-panel.icon name="document" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $document->document_name ?: 'Dokumen' }}</p>
                                <p class="text-xs text-slate-500">{{ $document->document_type ?: '—' }} · {{ $fmt($document->issue_date) }}</p>
                            </div>
                            <a href="{{ \App\Support\PanelContext::route('documents.download', $document->id) }}" class="panel-btn-secondary px-3 py-2 text-xs">Unduh</a>
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-400">Belum ada dokumen.</p>
                    @endforelse
                </div>
            @endif

            @if ($tab === 'permissions')
                <div class="space-y-3">
                    @forelse ($permissions as $permission)
                        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 px-4 py-3 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $permission->permission?->name ?? 'Izin' }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $fmt($permission->start_permission_date) }} – {{ $fmt($permission->end_permission_date) }}
                                </p>
                                <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $permission->permission_desc }}</p>
                            </div>
                            <x-panel.status-badge :status="$permission->approval_status" />
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-400">Belum ada pengajuan izin.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>

    @if ($showBenefitModal)
        <div class="panel-modal-backdrop" wire:click.self="closeBenefitModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">{{ $editingBenefitId ? 'Edit' : 'Tambah' }} Tunjangan Pribadi</h3>
                    <button type="button" wire:click="closeBenefitModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveBenefit" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="bf-name">Nama Tunjangan</label>
                        <input id="bf-name" type="text" wire:model="benefitForm.benefit_name" class="panel-input" placeholder="Contoh: Tunjangan Khusus Proyek">
                        @error('benefitForm.benefit_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="bf-amount">Nominal (Rp)</label>
                        <input id="bf-amount" type="number" step="any" min="0" wire:model="benefitForm.amount" class="panel-input">
                        @error('benefitForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="bf-desc">Keterangan</label>
                        <textarea id="bf-desc" rows="2" wire:model="benefitForm.description" class="panel-input"></textarea>
                    </div>
                    <label class="panel-check-tile">
                        <input type="checkbox" wire:model="benefitForm.is_active" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Aktif</span>
                    </label>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeBenefitModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showCutModal)
        <div class="panel-modal-backdrop" wire:click.self="closeCutModal">
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">{{ $editingCutId ? 'Edit' : 'Tambah' }} Potongan Pribadi</h3>
                    <button type="button" wire:click="closeCutModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveCut" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label" for="ct-name">Nama Potongan</label>
                        <input id="ct-name" type="text" wire:model="cutForm.cut_name" class="panel-input" placeholder="Contoh: Pinjaman Koperasi">
                        @error('cutForm.cut_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ct-type">Tipe Potongan</label>
                        <select id="ct-type" wire:model.live="cutForm.cut_type" class="panel-input">
                            <option value="permanent">Tetap (Rutin)</option>
                            <option value="temporary">Sementara (Cicilan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="panel-label" for="ct-calc">Jenis Perhitungan</label>
                        <select id="ct-calc" wire:model.live="cutForm.calculation_type" class="panel-input">
                            <option value="fixed">Nominal Tetap (Rp)</option>
                            <option value="percentage">Persentase (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="panel-label" for="ct-amount">Nilai ({{ ($cutForm['calculation_type'] ?? 'fixed') === 'percentage' ? '%' : 'Rp' }})</label>
                        <input id="ct-amount" type="number" step="any" min="0" wire:model="cutForm.amount" class="panel-input">
                        @error('cutForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ct-start">Tanggal Mulai</label>
                        <input id="ct-start" type="date" wire:model="cutForm.start_date" class="panel-input">
                        @error('cutForm.start_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    @if (($cutForm['cut_type'] ?? 'permanent') === 'temporary')
                        <div>
                            <label class="panel-label" for="ct-months">Tenor (Bulan)</label>
                            <input id="ct-months" type="number" min="1" wire:model="cutForm.installment_months" class="panel-input">
                        </div>
                        <div>
                            <label class="panel-label" for="ct-paid">Sudah Dibayar (Bulan)</label>
                            <input id="ct-paid" type="number" min="0" wire:model="cutForm.paid_months" class="panel-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="panel-label" for="ct-end">Tanggal Berakhir</label>
                            <input id="ct-end" type="date" wire:model="cutForm.end_date" class="panel-input">
                            @error('cutForm.end_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <label class="panel-label" for="ct-desc">Keterangan</label>
                        <textarea id="ct-desc" rows="2" wire:model="cutForm.description" class="panel-input"></textarea>
                    </div>
                    <label class="panel-check-tile sm:col-span-2">
                        <input type="checkbox" wire:model="cutForm.is_active" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Aktif</span>
                    </label>
                    <div class="panel-modal-footer sm:col-span-2">
                        <button type="button" wire:click="closeCutModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
