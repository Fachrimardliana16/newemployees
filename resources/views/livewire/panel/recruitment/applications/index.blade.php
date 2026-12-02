<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $archiveMode ? 'Arsip Lamaran' : 'Lamaran Kerja' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $archiveMode ? 'Keputusan akhir lamaran beserta data kontrak yang diusulkan.' : 'Kelola lamaran, proses interview, dan keputusan penerimaan.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($archiveMode)
                <a href="{{ \App\Support\PanelContext::route('recruitment.applications.index') }}" class="panel-btn-secondary">Kembali ke Lamaran</a>
            @else
                @if ($canCreate)
                    <a href="{{ \App\Support\PanelContext::route('staff.index', ['module' => 'lamaran-kerja', 'create' => 1]) }}" class="panel-btn-primary">+ Tambah Lamaran</a>
                @endif
                <a href="{{ \App\Support\PanelContext::route('staff.index', ['module' => 'lamaran-kerja']) }}" class="panel-btn-secondary">Kelola Data</a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="panel-card p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $stat['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-panel.icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-2">
        @php
            $tabs = $archiveMode
                ? ['all' => 'Semua', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'contract' => 'Kontrak Terbit']
                : ['all' => 'Semua', 'baru' => 'Baru', 'review' => 'Proses Review', 'interview' => 'Interview', 'accepted' => 'Diterima', 'rejected' => 'Ditolak/Batal'];
        @endphp
        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="switchTab('{{ $key }}')" @class([
                'rounded-xl px-3 py-1.5 text-xs font-semibold transition',
                'bg-brand-700 text-white' => $tab === $key,
                'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => $tab !== $key,
            ])>{{ $label }}</button>
        @endforeach
    </div>

    <x-panel.filter :active="filled($search) + filled($status) + filled($department) + filled($position) + filled($dateFrom) + filled($dateTo) + filled($contract) + filled($trashed)" :summary="'Menampilkan '.$applications->count().' dari '.$applications->total().' data'">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label class="panel-label" for="recruitment-search">Cari pelamar</label>
                <input id="recruitment-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama, email, telepon, atau nomor lamaran…">
            </div>

            @if ($archiveMode)
                <div>
                    <label class="panel-label" for="archive-contract">Kontrak</label>
                    <select id="archive-contract" wire:model.live="contract" class="panel-input">
                        <option value="">Semua</option>
                        <option value="yes">Sudah terbit</option>
                        <option value="no">Belum terbit</option>
                    </select>
                </div>
                <div>
                    <label class="panel-label" for="archive-trashed">Data terhapus</label>
                    <select id="archive-trashed" wire:model.live="trashed" class="panel-input">
                        <option value="">Tampilkan semua</option>
                        <option value="only">Hanya yang dihapus</option>
                    </select>
                </div>
            @else
                <div>
                    <label class="panel-label" for="recruitment-status">Status</label>
                    <select id="recruitment-status" wire:model.live="status" class="panel-input">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="panel-label" for="recruitment-department">Bagian</label>
                    <select id="recruitment-department" wire:model.live="department" class="panel-input">
                        <option value="">Semua bagian</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="panel-label" for="recruitment-position">Posisi</label>
                    <select id="recruitment-position" wire:model.live="position" class="panel-input">
                        <option value="">Semua posisi</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}">{{ $position->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="panel-label" for="recruitment-trashed">Data terhapus</label>
                    <select id="recruitment-trashed" wire:model.live="trashed" class="panel-input">
                        <option value="">Tidak termasuk</option>
                        <option value="with">Termasuk terhapus</option>
                        <option value="only">Hanya terhapus</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="panel-label" for="recruitment-from">Dari tanggal</label>
                <input id="recruitment-from" type="date" wire:model.live="dateFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="recruitment-to">Sampai tanggal</label>
                <input id="recruitment-to" type="date" wire:model.live="dateTo" class="panel-input">
            </div>
        </div>
        <button type="button" wire:click="resetFilters" class="mt-3 text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} {{ $archiveMode ? 'arsip' : 'lamaran' }} dipilih</span>
            @if ($archiveMode)
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkArchiveDelete" wire:confirm="Hapus arsip terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus arsip terpilih</button>
                @endif
                <button type="button" wire:click="bulkArchiveRestore" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan arsip terpilih</button>
            @else
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkDelete" wire:confirm="Hapus lamaran terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus terpilih</button>
                @endif
                @if ($trashed !== '')
                    <button type="button" wire:click="bulkRestore" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan terpilih</button>
                @endif
            @endif
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[1120px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        <th class="px-5 py-3 font-semibold">Pelamar</th>
                        <th class="px-5 py-3 font-semibold">{{ $archiveMode ? 'Posisi' : 'Posisi & Bagian' }}</th>
                        @if ($archiveMode)
                            <th class="px-5 py-3 font-semibold">Keputusan</th>
                            <th class="px-5 py-3 font-semibold">Tanggal Keputusan</th>
                            <th class="px-5 py-3 font-semibold">Diputuskan Oleh</th>
                            <th class="px-5 py-3 font-semibold">Kontrak</th>
                        @else
                            <th class="px-5 py-3 font-semibold">Pendidikan</th>
                            <th class="px-5 py-3 font-semibold">Ekspektasi Gaji</th>
                            <th class="px-5 py-3 font-semibold">Interview</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                        @endif
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        @php($archive = $archiveMode ? $application->archive : null)
                        <tr wire:key="application-{{ $application->id }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $archiveMode ? ($archive?->id ?? '') : $application->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            </td>
                            <td class="px-5 py-3" data-label="Pelamar">
                                <div class="flex items-center gap-3">
                                    @php($photo = $archiveMode ? ($archive->snapshot_photo ?? null) : $application->photo)
                                    @if ($photo)
                                        <img src="{{ \App\Support\PanelFiles::url($photo) }}" alt="Foto {{ $application->name }}" class="h-10 w-10 rounded-full object-cover ring-1 ring-slate-200">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $archiveMode ? ($archive->snapshot_name ?? $application->name) : $application->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $archiveMode ? ($archive->snapshot_app_number ?? $application->application_number) : ($application->application_number ?: '—') }} · {{ $application->email ?: '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Posisi">
                                @if ($archiveMode)
                                    <p class="font-medium text-slate-800">{{ $archive->snapshot_position ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $archive->snapshot_department ?? '—' }}</p>
                                @else
                                    <p class="font-medium text-slate-800">{{ $application->appliedPosition?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $application->appliedDepartment?->name ?? '—' }}</p>
                                @endif
                            </td>
                            @if ($archiveMode)
                                <td class="px-5 py-3" data-label="Keputusan">
                                    @php($decision = $archive->decision ?? '')
                                    <span @class([
                                        'panel-badge',
                                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $decision === 'accepted',
                                        'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => $decision === 'rejected',
                                        'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => ! in_array($decision, ['accepted', 'rejected'], true),
                                    ])>{{ $archive?->decision_label ?? ucfirst($decision ?: '—') }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tanggal Keputusan">{{ $archive?->decision_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Diputuskan Oleh">{{ $archive?->decidedByUser?->name ?? '—' }}</td>
                                <td class="px-5 py-3" data-label="Kontrak">
                                    @if ($archive?->employeeAgreement)
                                        <span class="panel-badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">{{ $archive->employeeAgreement->agreement_number }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">Belum terbit</span>
                                    @endif
                                </td>
                            @else
                                <td class="px-5 py-3 text-slate-600" data-label="Pendidikan">
                                    <p class="font-medium text-slate-800">{{ $application->educationLevel?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ trim(($application->education_institution ?? '').' '.($application->education_major ?? '')) ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Ekspektasi Gaji">{{ $application->expected_salary !== null ? 'Rp '.number_format((float) $application->expected_salary, 0, ',', '.') : '—' }}</td>
                                <td class="px-5 py-3" data-label="Interview">
                                    @php($result = $application->interview_results['last_result'] ?? null)
                                    @if ($result)
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $result === 'passed',
                                            'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => $result === 'failed',
                                            'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $result === 'pending',
                                        ])>{{ ['passed' => 'Lulus', 'failed' => 'Gagal', 'pending' => 'Menunggu'][$result] ?? $result }}</span>
                                        @if (isset($application->interview_results['last_score']))
                                            <p class="mt-1 text-xs text-slate-500">Skor: {{ $application->interview_results['last_score'] }}</p>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3" data-label="Status">
                                    <span class="panel-badge bg-slate-100 text-slate-700 ring-1 ring-slate-200">{{ $statuses[$application->status] ?? $application->status }}</span>
                                    @if ($application->trashed())
                                        <span class="panel-badge ml-1 bg-rose-50 text-rose-700 ring-1 ring-rose-200">Terhapus</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tanggal">{{ $application->submitted_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            @endif
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    @if ($archiveMode)
                                        @if ($archive)
                                            <a href="{{ \App\Support\PanelContext::route('recruitment.archives.show', ['archive' => $archive->id, 'archived' => 1]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Detail Arsip</a>
                                            @if ($archive->employeeAgreement)
                                                <a href="{{ \App\Support\PanelContext::route('staff.index', ['module' => 'kontrak', 'edit' => $archive->employeeAgreement->id]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Kontrak</a>
                                            @endif
                                        @endif
                                    @else
                                        <a href="{{ \App\Support\PanelContext::route('recruitment.applications.show', $application->id) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Detail</a>

                                        @if ($canUpdate && in_array($application->status, ['submitted', 'reviewed'], true))
                                            <button type="button" wire:click="openSchedule({{ $application->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-50">Jadwalkan</button>
                                        @endif

                                        @if ($canUpdate && $application->status === 'interview_scheduled')
                                            <button type="button" wire:click="openMark({{ $application->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Tandai Interview</button>
                                        @endif

                                        <a href="{{ route('job-applications.print', $application->id) }}" target="_blank" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Cetak Profil</a>

                                        @if ($canUpdate && ! in_array($application->status, ['accepted', 'rejected'], true) && ! $application->trashed())
                                            <a href="{{ \App\Support\PanelContext::route('staff.index', ['module' => 'lamaran-kerja', 'edit' => $application->id]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Edit</a>
                                        @endif

                                        @if ($canUpdate && $canArchive && ! in_array($application->status, ['accepted', 'rejected', 'archived'], true) && ! $application->trashed())
                                            <button type="button" wire:click="openArchive({{ $application->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">Arsipkan</button>
                                        @endif

                                        @if ($application->trashed())
                                            <button type="button" wire:click="restoreApplication({{ $application->id }})" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteApplication({{ $application->id }})" wire:confirm="Hapus permanen lamaran ini?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus Permanen</button>
                                        @elseif ($canDelete)
                                            <button type="button" wire:click="deleteApplication({{ $application->id }})" wire:confirm="Hapus lamaran ini?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $archiveMode ? 8 : 10 }}" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $applications->links() }}</div>
        @endif
    </div>

    @if ($showSchedule)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Jadwalkan Interview</h3>
                <form wire:submit="saveSchedule" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Tanggal & Waktu</label>
                        <input type="datetime-local" wire:model="schedule.datetime" class="panel-input">
                        @error('schedule.datetime') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Lokasi</label>
                        <select wire:model="schedule.location" class="panel-input">
                            <option>Kantor Pusat</option>
                            <option>Kantor Cabang</option>
                            <option>Online (Zoom/Meet)</option>
                        </select>
                        @error('schedule.location') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Nama Pewawancara</label>
                        <input type="text" wire:model="schedule.interviewer_name" class="panel-input">
                        @error('schedule.interviewer_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Catatan / Instruksi</label>
                        <textarea wire:model="schedule.notes" rows="3" class="panel-input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showSchedule', false)" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showMark)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Tandai Sudah Interview</h3>
                <form wire:submit="saveMark" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Nilai Teknis</label>
                        <input type="number" min="0" max="100" wire:model="mark.technical_score" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Nilai Soft Skills</label>
                        <input type="number" min="0" max="100" wire:model="mark.soft_skills_score" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Nilai Keseluruhan</label>
                        <input type="number" min="0" max="100" wire:model="mark.overall_score" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Rekomendasi</label>
                        <select wire:model="mark.recommendation" class="panel-input">
                            <option value="highly_recommended">Sangat Direkomendasikan</option>
                            <option value="recommended">Direkomendasikan</option>
                            <option value="consider">Perlu Pertimbangan</option>
                            <option value="not_recommended">Tidak Direkomendasikan</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Catatan Interviewer</label>
                        <textarea wire:model="mark.interviewer_notes" rows="3" class="panel-input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 sm:col-span-2">
                        <button type="button" wire:click="$set('showMark', false)" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Hasil</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showArchive)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Arsipkan Lamaran</h3>
                <p class="mt-1 text-sm text-slate-500">Lamaran akan dipindahkan ke Arsip Lamaran tanpa keputusan diterima/ditolak.</p>
                <form wire:submit="saveArchive" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Alasan Pengarsipan</label>
                        <textarea wire:model="archiveReason" rows="3" class="panel-input"></textarea>
                        @error('archiveReason') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showArchive', false)" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary bg-amber-600 hover:bg-amber-700">Arsipkan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
