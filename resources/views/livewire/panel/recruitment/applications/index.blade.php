<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $archived !== '' ? 'Arsip Lamaran' : 'Lamaran Kerja' }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $archived !== '' ? 'Lamaran yang sudah memiliki keputusan akhir.' : 'Kelola lamaran, jadwal interview, dan keputusan penerimaan.' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($archived === '')
                <a href="{{ \App\Support\PanelContext::route('recruitment.archives.index') }}" class="panel-btn-secondary text-xs">Lihat Arsip</a>
            @endif
            @if ($canCreate && $archived === '')
                <a href="{{ \App\Support\PanelContext::route('recruitment.applications.create') }}" class="panel-btn-primary text-xs">+ Tambah Lamaran</a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="panel-card p-4">
            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Total Lamaran</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
        </div>
        <div class="panel-card p-4">
            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Baru / Review</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-amber-700 tabular-nums">{{ number_format($stats['new_review'], 0, ',', '.') }}</p>
        </div>
        <div class="panel-card p-4">
            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Proses Interview</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-brand-700 tabular-nums">{{ number_format($stats['interview'], 0, ',', '.') }}</p>
        </div>
        <div class="panel-card p-4">
            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Diterima</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">{{ number_format($stats['accepted'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="flex gap-2 overflow-x-auto pb-1">
        <button
            type="button"
            wire:click="setStatusTab('')"
            @class([
                'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition',
                'bg-brand-600 text-white shadow-sm' => $status === '',
                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $status !== '',
            ])
        >
            Semua
            <span @class([
                'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                'bg-white/20 text-white' => $status === '',
                'bg-slate-100 text-slate-500' => $status !== '',
            ])>{{ number_format($stats['total'], 0, ',', '.') }}</span>
        </button>

        @foreach (['submitted' => 'Baru', 'reviewed' => 'Review', 'interview_scheduled' => 'Dijadwalkan', 'interviewed' => 'Sudah Interview', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $tabKey => $tabLabel)
            <button
                type="button"
                wire:click="setStatusTab('{{ $tabKey }}')"
                @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition',
                    'bg-brand-600 text-white shadow-sm' => $status === $tabKey,
                    'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $status !== $tabKey,
                ])
            >
                {{ $tabLabel }}
                <span @class([
                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                    'bg-white/20 text-white' => $status === $tabKey,
                    'bg-slate-100 text-slate-500' => $status !== $tabKey,
                ])>{{ number_format($statusCounts[$tabKey] ?? 0, 0, ',', '.') }}</span>
            </button>
        @endforeach
    </div>

    @php
        $activeAppFilters = (filled($search) ? 1 : 0)
            + (filled($status) ? 1 : 0)
            + (filled($department) ? 1 : 0)
            + (filled($position) ? 1 : 0)
            + (filled($fromDate) ? 1 : 0)
            + (filled($toDate) ? 1 : 0)
            + (filled($trashed) ? 1 : 0);
    @endphp

    <x-panel.filter :active="$activeAppFilters" :summary="'Menampilkan '.$applications->count().' dari '.$applications->total().' lamaran'">
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label class="panel-label" for="recruitment-search">Cari pelamar</label>
                <input id="recruitment-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama, email, telepon, atau nomor lamaran…">
            </div>
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select model="status" :options="$statuses" :selected="$status" placeholder="Semua status" empty-label="Semua status" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Bagian</label>
                <x-panel.search-select model="department" :options="$departments" :selected="$department" placeholder="Semua bagian" empty-label="Semua bagian" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Posisi</label>
                <x-panel.search-select model="position" :options="$positions" :selected="$position" placeholder="Semua posisi" empty-label="Semua posisi" allow-empty live />
            </div>
            <div>
                <label class="panel-label" for="ja-from">Dari Tanggal</label>
                <input id="ja-from" type="date" wire:model.live="fromDate" class="panel-input">
            </div>
            <div>
                <label class="panel-label" for="ja-to">Sampai Tanggal</label>
                <input id="ja-to" type="date" wire:model.live="toDate" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Data Sampah</label>
                <x-panel.search-select model="trashed" :options="['with' => 'Aktif + Sampah', 'only' => 'Hanya Sampah']" :selected="$trashed" placeholder="Aktif saja" empty-label="Aktif saja" :searchable="false" allow-empty live />
            </div>
        </div>
        <button type="button" wire:click="resetFilters" class="mt-3 panel-action panel-action-primary px-2 py-1">Reset filter</button>
    </x-panel.filter>

    <x-panel.table-skeleton
        rows="7"
        cols="6"
        targets="perPage,search,status,department,position,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,status,department,position,trashed,resetFilters,sortBy,gotoPage,nextPage,previousPage"
        class="panel-card overflow-hidden"
    >
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="name" label="Pelamar" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Posisi &amp; Bagian</th>
                        <th class="px-5 py-3 font-semibold">Interview</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="status" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="submitted_at" label="Tanggal" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        @php
                            $isTrashed = method_exists($application, 'trashed') && $application->trashed();
                            $lastResult = is_array($application->interview_results) ? ($application->interview_results['last_result'] ?? null) : null;
                            $lastScore = is_array($application->interview_results) ? ($application->interview_results['last_score'] ?? ($application->interview_results['overall_score'] ?? null)) : null;
                            $badgeClass = match ($application->status) {
                                'accepted' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                'interview_scheduled' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
                                'interviewed' => 'bg-violet-50 text-violet-700 ring-1 ring-violet-200',
                                'reviewed' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200',
                            };
                        @endphp
                        <tr wire:key="application-{{ $application->id }}" @class(['hover:bg-slate-50/70', 'opacity-70' => $isTrashed])>
                            <td class="px-5 py-3" data-label="Pelamar">
                                <div class="flex items-center gap-3">
                                    <x-panel.lazy-image
                                        :src="$application->photo ? \App\Support\PanelFiles::url($application->photo) : null"
                                        :alt="$application->name"
                                        wrapper-class="h-10 w-10 rounded-full"
                                        fallback-class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700"
                                    />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">
                                            {{ $application->name }}
                                            @if ($isTrashed)
                                                <span class="ml-1 panel-badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">Terhapus</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-slate-500">{{ $application->application_number ?: '—' }} · {{ $application->email ?: '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3" data-label="Posisi & Bagian">
                                <p class="font-medium text-slate-800">{{ $application->appliedPosition?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ $application->appliedDepartment?->name ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600" data-label="Interview">
                                @if ($lastResult)
                                    <span @class([
                                        'panel-badge',
                                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $lastResult === 'passed',
                                        'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => $lastResult === 'failed',
                                        'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $lastResult === 'pending',
                                    ])>{{ match ($lastResult) { 'passed' => 'Lulus', 'failed' => 'Gagal', 'pending' => 'Menunggu', default => $lastResult } }}</span>
                                @endif
                                @if ($lastScore !== null && $lastScore !== '')
                                    <span class="ml-1 tabular-nums text-slate-500">Skor: {{ $lastScore }}</span>
                                @elseif (! $lastResult)
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3" data-label="Status">
                                <span class="panel-badge {{ $badgeClass }}">{{ $statuses[$application->status] ?? $application->status }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tanggal">{{ $application->submitted_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    @if ($isTrashed)
                                        @if ($canDelete)
                                            <button type="button" wire:click="restoreApplication({{ $application->id }})" class="panel-action panel-action-success">Pulihkan</button>
                                            <button type="button" wire:click="forceDeleteApplication({{ $application->id }})" wire:confirm="Hapus permanen lamaran ini beserta berkasnya?" class="panel-action panel-action-danger">Hapus Permanen</button>
                                        @endif
                                    @else
                                        @if ($canUpdate && in_array($application->status, ['submitted', 'reviewed'], true))
                                            <button type="button" wire:click="openScheduleModal({{ $application->id }})" class="panel-action panel-action-primary">Jadwalkan</button>
                                        @endif
                                        @if ($canUpdate && $application->status === 'interview_scheduled')
                                            <button type="button" wire:click="openInterviewedModal({{ $application->id }})" class="panel-action panel-action-success">Sudah Interview</button>
                                        @endif
                                        <a href="{{ route('job-applications.print', $application->id) }}" target="_blank" rel="noopener" class="panel-action panel-action-neutral">Cetak</a>
                                        <a href="{{ \App\Support\PanelContext::route('recruitment.applications.show', $application->id) }}" class="panel-action panel-action-primary">Detail</a>
                                        @if ($canUpdate && ! in_array($application->status, ['accepted', 'rejected', 'archived'], true))
                                            <a href="{{ \App\Support\PanelContext::route('recruitment.applications.edit', $application->id) }}" class="panel-action panel-action-neutral">Edit</a>
                                            <button type="button" wire:click="openArchiveModal({{ $application->id }})" class="panel-action panel-action-neutral">Arsipkan</button>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" wire:click="deleteApplication({{ $application->id }})" wire:confirm="Hapus lamaran ini?" class="panel-action panel-action-danger">Hapus</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada lamaran yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $applications->links() }}</div>
        @endif
    </div>

    @if ($schedulingId)
        <div class="panel-modal-backdrop" wire:click.self="closeScheduleModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Jadwalkan Interview</h3>
                    <button type="button" wire:click="closeScheduleModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveScheduleInterview" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="sc-dt">Tanggal &amp; Waktu</label>
                        <input id="sc-dt" type="datetime-local" wire:model="scheduleForm.interview_datetime" class="panel-input">
                        @error('scheduleForm.interview_datetime') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="sc-loc">Lokasi Interview</label>
                        <select id="sc-loc" wire:model="scheduleForm.interview_location" class="panel-input">
                            <option value="Kantor Pusat">Kantor Pusat</option>
                            <option value="Kantor Cabang">Kantor Cabang</option>
                            <option value="Online (Zoom/Meet)">Online (Zoom/Meet)</option>
                        </select>
                        @error('scheduleForm.interview_location') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="sc-name">Nama Pewawancara</label>
                        <input id="sc-name" type="text" wire:model="scheduleForm.interviewer_name" class="panel-input">
                        @error('scheduleForm.interviewer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="sc-notes">Catatan / Instruksi</label>
                        <textarea id="sc-notes" rows="3" wire:model="scheduleForm.interview_notes" class="panel-input"></textarea>
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeScheduleModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($interviewingId)
        <div class="panel-modal-backdrop" wire:click.self="closeInterviewedModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Tandai Sudah Interview</h3>
                    <button type="button" wire:click="closeInterviewedModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveMarkInterviewed" class="mt-4 space-y-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="panel-label" for="iv-tech">Teknis</label>
                            <input id="iv-tech" type="number" min="0" max="100" step="any" wire:model="interviewedForm.technical_score" class="panel-input" placeholder="0–100">
                        </div>
                        <div>
                            <label class="panel-label" for="iv-soft">Soft Skill</label>
                            <input id="iv-soft" type="number" min="0" max="100" step="any" wire:model="interviewedForm.soft_skills_score" class="panel-input" placeholder="0–100">
                        </div>
                        <div>
                            <label class="panel-label" for="iv-all">Total</label>
                            <input id="iv-all" type="number" min="0" max="100" step="any" wire:model="interviewedForm.overall_score" class="panel-input" placeholder="0–100">
                        </div>
                    </div>
                    <div>
                        <label class="panel-label" for="iv-rec">Rekomendasi</label>
                        <select id="iv-rec" wire:model="interviewedForm.recommendation" class="panel-input">
                            <option value="highly_recommended">Sangat Direkomendasikan</option>
                            <option value="recommended">Direkomendasikan</option>
                            <option value="consider">Perlu Pertimbangan</option>
                            <option value="not_recommended">Tidak Direkomendasikan</option>
                        </select>
                        @error('interviewedForm.recommendation') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="iv-notes">Catatan Interviewer</label>
                        <textarea id="iv-notes" rows="3" wire:model="interviewedForm.interviewer_notes" class="panel-input"></textarea>
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeInterviewedModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Simpan Hasil</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($archivingId)
        <div class="panel-modal-backdrop" wire:click.self="closeArchiveModal">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <h3 class="text-lg font-bold text-slate-900">Arsipkan Lamaran</h3>
                    <button type="button" wire:click="closeArchiveModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="archiveApplication" class="mt-4 space-y-4">
                    <p class="text-sm text-slate-500">Data lamaran akan disalin sebagai snapshot ke Arsip Lamaran dan dikeluarkan dari daftar aktif.</p>
                    <div>
                        <label class="panel-label" for="ar-reason">Alasan Pengarsipan</label>
                        <textarea id="ar-reason" rows="3" wire:model="archiveReason" class="panel-input" placeholder="Tuliskan alasan pengarsipan…"></textarea>
                        @error('archiveReason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeArchiveModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-danger">Arsipkan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
