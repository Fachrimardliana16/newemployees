<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('recruitment.applications.index') }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $application->name }}</h1>
                <p class="text-sm text-slate-500">{{ $application->application_number ?: 'Tanpa nomor lamaran' }}</p>
            </div>
        </div>
        <span class="panel-badge bg-slate-100 text-slate-700 ring-1 ring-slate-200">
            {{ ucfirst(str_replace('_', ' ', $application->status)) }}
        </span>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="panel-card p-5">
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
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="panel-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Interview</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="panel-table w-full min-w-[620px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Tahap</th>
                                <th class="px-4 py-3 font-semibold">Tanggal</th>
                                <th class="px-4 py-3 font-semibold">Pewawancara</th>
                                <th class="px-4 py-3 font-semibold">Hasil</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($application->interviewProcesses as $interview)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900" data-label="Tahap">{{ $interview->interview_stage }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Tanggal">{{ $interview->interview_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Pewawancara">{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? '—') }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Hasil">{{ $interview->result }}</td>
                                    <td class="px-4 py-3 text-slate-600" data-label="Status">{{ $interview->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada interview.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            @if ($application->archive)
                <div class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Keputusan Akhir</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Keputusan</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $application->archive->decision === 'accepted' ? 'Diterima' : 'Ditolak' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal</dt>
                            <dd class="mt-1 text-slate-700">{{ $application->archive->decision_date?->translatedFormat('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Alasan</dt>
                            <dd class="mt-1 text-slate-700">{{ $application->archive->decision_reason ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>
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
                                    @foreach ($agreementTypes as $agreement)
                                        <option value="{{ $agreement->id }}">{{ $agreement->name }}</option>
                                    @endforeach
                                </select>
                                @error('proposed_agreement_type_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="panel-label" for="employment-status">Status Kepegawaian</label>
                                <select id="employment-status" wire:model.live="proposed_employment_status_id" class="panel-input">
                                    <option value="">Pilih status</option>
                                    @foreach ($employmentStatuses as $status)
                                        <option value="{{ $status->id }}">{{ $status->name }}</option>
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
