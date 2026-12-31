@php
    $decisionLabel = match ((string) $archive->decision) {
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
        'archived' => 'Diarsipkan',
        default => ucfirst((string) $archive->decision),
    };
    $decisionBadge = match ((string) $archive->decision) {
        'accepted' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
        default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200',
    };
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('recruitment.archives.index') }}" class="panel-btn-icon" title="Kembali" aria-label="Kembali ke arsip lamaran">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $archive->snapshot_name }}</h1>
                <p class="text-sm text-slate-500">{{ $archive->snapshot_app_number }} · Snapshot Arsip</p>
            </div>
        </div>
        <span class="panel-badge {{ $decisionBadge }}">{{ $decisionLabel }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <div class="panel-card p-5 text-center">
                <div class="mx-auto flex h-32 w-28 items-center justify-center overflow-hidden rounded-2xl border border-brand-200 bg-slate-50">
                    @if ($archive->snapshot_photo)
                        <img src="{{ \App\Support\PanelFiles::url($archive->snapshot_photo) }}" alt="{{ $archive->snapshot_name }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                    @else
                        <x-panel.icon name="user" class="h-10 w-10 text-slate-400" />
                    @endif
                </div>
                <p class="mt-3 text-base font-bold text-slate-900">{{ $archive->snapshot_name }}</p>
                <p class="text-xs text-slate-500">{{ $archive->snapshot_app_number }}</p>
                <div class="mt-3">
                    <span class="panel-badge {{ $decisionBadge }}">{{ strtoupper($decisionLabel) }}</span>
                </div>
            </div>

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Status Keputusan</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal Keputusan</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $archive->decision_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Diputuskan Oleh</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $archive->decidedByUser?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Alasan / Catatan</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $archive->decision_reason ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Snapshot Data Pelamar</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        'Email' => $archive->snapshot_email,
                        'Telepon' => $snapshot['phone_number'] ?? null,
                        'NIK' => $snapshot['id_number'] ?? null,
                        'Posisi Dilamar' => $archive->snapshot_position,
                        'Unit / Bagian' => $archive->snapshot_department,
                        'Alamat' => $snapshot['address'] ?? null,
                        'Institusi Pendidikan' => $snapshot['education_institution'] ?? null,
                        'Jurusan' => $snapshot['education_major'] ?? null,
                        'Ekspektasi Gaji' => $archive->snapshot_expected_salary ? 'Rp '.number_format((float) $archive->snapshot_expected_salary, 0, ',', '.') : null,
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) && $value !== 'N/A' ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($documents !== [])
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Snapshot Dokumen</h3>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($documents as $docPath)
                                <a href="{{ \App\Support\PanelFiles::url($docPath) }}" target="_blank" rel="noopener" class="panel-btn-soft panel-btn-sm">
                                    <x-panel.icon name="document" class="h-4 w-4" />
                                    {{ basename($docPath) }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($archive->decision === 'accepted' || $archive->proposed_salary || $archive->employeeAgreement)
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Data Kontrak &amp; Penempatan</h2>
                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Jenis Kontrak</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $archive->proposedAgreementType?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status Kepegawaian</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $archive->proposedEmploymentStatus?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Golongan / Standar UMK</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">
                                {{ $archive->proposedGrade?->name ?? ($archive->proposedNonPermanentSalary?->name ?? '—') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Gaji Disepakati</dt>
                            <dd class="mt-1 text-sm font-bold text-brand-700 tabular-nums">
                                {{ $archive->proposed_salary !== null ? 'Rp '.number_format((float) $archive->proposed_salary, 0, ',', '.') : '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal Mulai Kerja</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $archive->proposed_start_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Nomor Kontrak</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $archive->employeeAgreement?->agreement_number ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            @endif

            @if ($interviewData !== [])
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Snapshot Hasil Interview</h2>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($interviewData as $key => $val)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ str_replace('_', ' ', (string) $key) }}</dt>
                                <dd class="mt-0.5 text-sm text-slate-800">{{ is_scalar($val) ? $val : json_encode($val) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>
</div>
