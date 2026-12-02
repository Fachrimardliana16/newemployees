<div class="space-y-6">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('recruitment.applications.index') }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $application->name }}</h1>
                <p class="text-sm text-slate-500">{{ $application->application_number ?: 'Tanpa nomor lamaran' }} · {{ $application->email ?: '—' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="panel-badge bg-slate-100 text-slate-700 ring-1 ring-slate-200">{{ ucfirst(str_replace('_', ' ', $application->status)) }}</span>
            @if ($canEdit && ! in_array($application->status, ['accepted', 'rejected'], true))
                <a href="{{ $editUrl }}" class="panel-btn-secondary">Edit Lamaran</a>
            @endif
            <a href="{{ $printProfileUrl }}" target="_blank" class="panel-btn-secondary">Cetak Profil</a>
            <a href="{{ $printInterviewUrl }}" target="_blank" class="panel-btn-secondary">Cetak Hasil Interview</a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="panel-card p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    @if ($application->photo)
                        <img src="{{ \App\Support\PanelFiles::url($application->photo) }}" alt="Foto {{ $application->name }}" class="h-28 w-24 rounded-xl object-cover ring-1 ring-slate-200">
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-900">Data Pelamar</h2>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ([
                                'Email' => $application->email,
                                'Telepon' => $application->phone_number,
                                'NIK' => $application->id_number,
                                'Tempat lahir' => $application->place_birth,
                                'Tanggal lahir' => $application->date_birth?->translatedFormat('d M Y'),
                                'Jenis kelamin' => $application->gender === 'male' ? 'Laki-laki' : ($application->gender === 'female' ? 'Perempuan' : $application->gender),
                                'Status perkawinan' => $application->marital_status,
                                'Alamat' => $application->address,
                                'Posisi dilamar' => $application->appliedPosition?->name,
                                'Bagian dilamar' => $application->appliedDepartment?->name,
                                'Sub bagian' => $application->appliedSubDepartment?->name,
                                'Pendidikan' => $application->educationLevel?->name,
                                'Institusi' => $application->education_institution,
                                'Jurusan' => $application->education_major,
                                'Tahun lulus' => $application->education_graduation_year,
                                'IPK' => $application->education_gpa,
                                'Perusahaan terakhir' => $application->last_company_name,
                                'Jabatan terakhir' => $application->last_position,
                                'Gaji terakhir' => $application->last_salary !== null ? 'Rp '.number_format((float) $application->last_salary, 0, ',', '.') : null,
                                'Ekspektasi gaji' => $application->expected_salary !== null ? 'Rp '.number_format((float) $application->expected_salary, 0, ',', '.') : null,
                                'Bisa mulai' => $application->available_start_date?->translatedFormat('d M Y'),
                                'Referensi' => trim(implode(' · ', array_filter([$application->reference_name, $application->reference_phone, $application->reference_relation]))),
                                'Catatan HR' => $application->notes,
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

            @if (! empty($documents))
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Dokumen Lamaran</h2>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($documents as $document)
                            @if (is_string($document) && $document !== '')
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="truncate text-sm text-slate-700">{{ basename($document) }}</span>
                                    <a href="{{ \App\Support\PanelFiles::url($document) }}" target="_blank" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Unduh</a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Interview</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="panel-table w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Tahap</th>
                                <th class="px-4 py-3 font-semibold">Jenis</th>
                                <th class="px-4 py-3 font-semibold">Jadwal</th>
                                <th class="px-4 py-3 font-semibold">Pewawancara</th>
                                <th class="px-4 py-3 font-semibold">Hasil</th>
                                <th class="px-4 py-3 font-semibold">Nilai</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($application->interviewProcesses as $interview)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900" data-label="Tahap">{{ $interview->interview_stage }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Jenis">{{ $interview->interview_type ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Jadwal">
                                        {{ $interview->interview_date?->translatedFormat('d M Y') ?? '—' }}
                                        @if ($interview->interview_time) · {{ $interview->interview_time }} @endif
                                        @if ($interview->interview_location) <span class="block text-xs text-slate-400">{{ $interview->interview_location }}</span> @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Pewawancara">{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? '—') }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Hasil">{{ $interview->result ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Nilai">{{ $interview->score ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Status">{{ $interview->status ?: '—' }}</td>
                                </tr>
                                @if ($interview->feedback)
                                    <tr>
                                        <td colspan="7" class="bg-slate-50/60 px-4 py-2 text-xs text-slate-500">Feedback: {{ $interview->feedback }}</td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada interview.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            @if ($archive)
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Keputusan Akhir</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Keputusan</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $archive->decision_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal</dt>
                            <dd class="mt-1 text-slate-700">{{ $archive->decision_date?->translatedFormat('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Alasan</dt>
                            <dd class="mt-1 text-slate-700">{{ $archive->decision_reason ?: '—' }}</dd>
                        </div>
                    </dl>

                    @if ($archive->decision === 'accepted')
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-400">Data Kontrak</h3>
                            <dl class="mt-3 space-y-2 text-sm">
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
                </div>

                @if (! empty($archive->snapshot_documents))
                    <div class="panel-card p-5">
                        <h2 class="text-sm font-bold text-slate-900">Dokumen Arsip</h2>
                        <ul class="mt-3 divide-y divide-slate-100">
                            @foreach ($archive->snapshot_documents as $document)
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="truncate text-sm text-slate-700">{{ basename($document) }}</span>
                                    <a href="{{ \App\Support\PanelFiles::url($document) }}" target="_blank" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Unduh</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif

            @if ($canDecide)
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Keputusan Lamaran</h2>
                    <form wire:submit="decide" class="mt-4 space-y-4">
                        <div>
                            <label class="panel-label" for="decision">Keputusan</label>
                            <select id="decision" wire:model.live="decision" class="panel-input">
                                <option value="">Pilih keputusan</option>
                                <option value="accepted">Diterima</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                            @error('decision') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($decision === 'accepted')
                            <div>
                                <label class="panel-label" for="agreement-type">Jenis Kontrak</label>
                                <select id="agreement-type" wire:model.live="proposed_agreement_type_id" class="panel-input">
                                    <option value="">Pilih jenis kontrak</option>
                                    @foreach ($agreementTypes as $agreementType)
                                        <option value="{{ $agreementType->id }}">{{ $agreementType->name }}</option>
                                    @endforeach
                                </select>
                                @error('proposed_agreement_type_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="panel-label" for="employment-status">Status Kepegawaian</label>
                                <select id="employment-status" wire:model.live="proposed_employment_status_id" class="panel-input">
                                    <option value="">Pilih status</option>
                                    @foreach ($employmentStatuses as $employmentStatus)
                                        <option value="{{ $employmentStatus->id }}">{{ $employmentStatus->name }}</option>
                                    @endforeach
                                </select>
                                @error('proposed_employment_status_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            @if ($nonPermanentSalaries->isNotEmpty())
                                <div>
                                    <label class="panel-label" for="non-permanent-salary">Standar UMK</label>
                                    <select id="non-permanent-salary" wire:model.live="proposed_non_permanent_salary_id" class="panel-input">
                                        <option value="">Pilih standar</option>
                                        @foreach ($nonPermanentSalaries as $salary)
                                            <option value="{{ $salary->id }}">{{ $salary->name }} — Rp {{ number_format((float) $salary->amount, 0, ',', '.') }}</option>
                                        @endforeach
                                    </select>
                                    @error('proposed_non_permanent_salary_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            @if ($grades->isNotEmpty())
                                <div>
                                    <label class="panel-label" for="grade">Golongan</label>
                                    <select id="grade" wire:model.live="proposed_grade_id" class="panel-input">
                                        <option value="">Pilih golongan</option>
                                        @foreach ($grades as $grade)
                                            <option value="{{ $grade->id }}">{{ $grade->name }} — Rp {{ number_format((float) $grade->basic_salary, 0, ',', '.') }}</option>
                                        @endforeach
                                    </select>
                                    @error('proposed_grade_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div>
                                <label class="panel-label" for="proposed-salary">Gaji Pokok</label>
                                <input id="proposed-salary" type="number" step="0.01" min="0" wire:model="proposed_salary" class="panel-input">
                                @error('proposed_salary') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="panel-label" for="proposed-start-date">Tanggal Mulai</label>
                                <input id="proposed-start-date" type="date" wire:model="proposed_start_date" class="panel-input">
                                @error('proposed_start_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div>
                            <label class="panel-label" for="decision-reason">Alasan / Catatan</label>
                            <textarea id="decision-reason" rows="3" wire:model="decision_reason" class="panel-input"></textarea>
                            @error('decision_reason') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="panel-btn-primary w-full">Simpan Keputusan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
