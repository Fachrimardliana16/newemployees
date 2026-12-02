<div class="space-y-6">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('recruitment.applications.index', ['archived' => 1]) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $archive->snapshot_name }}</h1>
                <p class="text-sm text-slate-500">{{ $archive->snapshot_app_number }} · {{ $archive->snapshot_email }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span @class([
                'panel-badge ring-1',
                'bg-emerald-50 text-emerald-700 ring-emerald-200' => $archive->decision === 'accepted',
                'bg-rose-50 text-rose-700 ring-rose-200' => $archive->decision === 'rejected',
                'bg-slate-100 text-slate-600 ring-slate-200' => ! in_array($archive->decision, ['accepted', 'rejected'], true),
            ])>{{ $archive->decision_label }}</span>
            @if ($isTrashed)
                <button type="button" wire:click="restore" class="panel-btn-secondary">Pulihkan</button>
                <button type="button" wire:click="forceDelete" wire:confirm="Hapus permanen arsip ini?" class="panel-btn-secondary text-rose-700">Hapus Permanen</button>
            @elseif ($canDelete)
                <button type="button" wire:click="delete" wire:confirm="Hapus arsip ini?" class="panel-btn-secondary text-rose-700">Hapus Arsip</button>
            @endif
        </div>
    </div>

    @if ($isTrashed)
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">Arsip ini sudah dihapus. Pulihkan untuk menampilkannya kembali di daftar arsip.</div>
    @endif

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="panel-card p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    @if ($archive->snapshot_photo)
                        <img src="{{ \App\Support\PanelFiles::url($archive->snapshot_photo) }}" alt="Foto {{ $archive->snapshot_name }}" class="h-28 w-24 rounded-xl object-cover ring-1 ring-slate-200">
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-900">Snapshot Pelamar</h2>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ([
                                'Email' => $archive->snapshot_email,
                                'Posisi dilamar' => $archive->snapshot_position,
                                'Bagian' => $archive->snapshot_department,
                                'Ekspektasi gaji' => $archive->snapshot_expected_salary !== null ? 'Rp '.number_format((float) $archive->snapshot_expected_salary, 0, ',', '.') : null,
                                'Nomor lamaran' => $archive->snapshot_app_number,
                                'Tanggal keputusan' => $archive->decision_date?->translatedFormat('d M Y'),
                            ] as $label => $value)
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) ? $value : '—' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            </div>

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Alasan / Catatan Keputusan</h2>
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $archive->decision_reason ?: 'Tidak ada catatan.' }}</p>
                <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-500">
                    <span>Diputuskan oleh: <strong class="text-slate-700">{{ $archive->decidedByUser?->name ?? '—' }}</strong></span>
                    <span>Tanggal: <strong class="text-slate-700">{{ $archive->decision_date?->translatedFormat('d M Y') ?? '—' }}</strong></span>
                </div>
            </div>

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Dokumen Snapshot</h2>
                @if (! empty($archive->snapshot_documents))
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($archive->snapshot_documents as $document)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="truncate text-sm text-slate-700">{{ basename($document) }}</span>
                                <a href="{{ \App\Support\PanelFiles::url($document) }}" target="_blank" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Unduh</a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-slate-400">Tidak ada dokumen yang dilampirkan.</p>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            @if ($archive->decision === 'accepted')
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Data Kontrak</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Jenis</dt><dd class="font-medium text-slate-900">{{ $archive->proposedAgreementType?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd class="font-medium text-slate-900">{{ $archive->proposedEmploymentStatus?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Golongan</dt><dd class="font-medium text-slate-900">{{ $archive->proposedGrade?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Gaji</dt><dd class="font-medium text-slate-900">{{ $archive->proposed_salary !== null ? 'Rp '.number_format((float) $archive->proposed_salary, 0, ',', '.') : '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Mulai</dt><dd class="font-medium text-slate-900">{{ $archive->proposed_start_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
                        @if ($agreement)
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">No. Kontrak</dt><dd class="font-medium text-slate-900">{{ $agreement->agreement_number }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($contractUrl)
                            <a href="{{ $contractUrl }}" class="panel-btn-secondary">Lihat Kontrak</a>
                        @endif
                        @if ($employeeUrl)
                            <a href="{{ $employeeUrl }}" class="panel-btn-secondary">Lihat Pegawai</a>
                        @endif
                    </div>
                    @if ($employee)
                        <p class="mt-2 text-xs text-slate-500">NIP: {{ $employee->nippam ?: '—' }}</p>
                    @endif
                </div>
            @endif

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Interview</h2>
                @if (! empty($archive->interview_data))
                    <dl class="mt-3 space-y-2 text-sm">
                        @foreach ((array) $archive->interview_data as $key => $value)
                            @if (is_scalar($value))
                                <div class="flex justify-between gap-3"><dt class="capitalize text-slate-500">{{ str_replace('_', ' ', (string) $key) }}</dt><dd class="font-medium text-slate-900">{{ $value }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                @else
                    <p class="mt-3 text-sm text-slate-400">Tidak ada data interview pada arsip ini.</p>
                @endif
            </div>
        </div>
    </div>
</div>
