<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Pegawai</h1>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($totalEmployees, 0, ',', '.') }} pegawai terdaftar</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canReportEmployees || $canImportEmployees)
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" x-on:click="open = ! open" class="panel-btn-secondary px-3 py-2 text-xs">
                        <x-panel.icon name="cog" class="h-4 w-4" />
                        Aksi Data
                        <x-panel.icon name="chevron-down" class="h-4 w-4" x-bind:class="open ? 'rotate-180' : ''" />
                    </button>

                    <div x-show="open" x-cloak x-transition class="absolute right-0 z-40 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                        @if ($canReportEmployees)
                            <button type="button" wire:click="openReportModal" x-on:click="open = false" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <x-panel.icon name="document-text" class="h-4 w-4 text-slate-400" />
                                Cetak Report PDF
                            </button>
                            <a href="{{ route('report.career-schedule', ['year' => now()->year]) }}" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <x-panel.icon name="calendar" class="h-4 w-4 text-slate-400" />
                                Cetak Jadwal Kenaikan
                            </a>
                        @endif
                        @if ($canImportEmployees)
                            <div class="my-1 border-t border-slate-100"></div>
                            <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'xlsx']) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <x-panel.icon name="document" class="h-4 w-4 text-slate-400" />
                                Download Template Excel
                            </a>
                            <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'csv']) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <x-panel.icon name="document" class="h-4 w-4 text-slate-400" />
                                Download Template CSV
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            @if ($canImportEmployees)
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" x-on:click="open = ! open" class="panel-btn-primary text-xs">
                        <x-panel.icon name="upload" class="h-4 w-4" />
                        Import Data
                        <x-panel.icon name="chevron-down" class="h-4 w-4" x-bind:class="open ? 'rotate-180' : ''" />
                    </button>

                    <div x-show="open" x-cloak x-transition class="absolute right-0 z-40 mt-2 w-72 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                        <button type="button" wire:click="openImportModal" x-on:click="open = false" class="flex w-full items-start gap-3 rounded-lg px-3 py-2.5 text-left hover:bg-slate-50">
                            <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <x-panel.icon name="users" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-800">Import Data Pegawai</span>
                                <span class="block text-xs text-slate-500">CSV/XLS/XLSX, preview &amp; sync data.</span>
                            </span>
                        </button>

                        <button type="button" wire:click="openFamilyImport" x-on:click="open = false" class="flex w-full items-start gap-3 rounded-lg px-3 py-2.5 text-left hover:bg-slate-50">
                            <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                <x-panel.icon name="user-group" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-800">Import Data Keluarga</span>
                                <span class="block text-xs text-slate-500">Template anggota keluarga &amp; kontak darurat.</span>
                            </span>
                        </button>
                    </div>
                </div>
            @endif

            <button type="button" wire:click="toggleArchived" class="panel-btn-secondary px-3 py-2 text-xs">
                <x-panel.icon name="archive-box" class="h-4 w-4" />
                {{ $showArchived ? 'Kembali ke Data Aktif' : 'Arsip Pegawai' }}
            </button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-panel.stat-card label="Total Pegawai" :value="number_format($stats['totalEmployees'], 0, ',', '.')" :hint="number_format($stats['newEmployeesThisMonth'], 0, ',', '.').' baru bulan ini'" icon="users" />
        <x-panel.stat-card label="Pegawai Tetap" :value="number_format($stats['permanentEmployees'], 0, ',', '.')" :hint="number_format($stats['contractEmployees'], 0, ',', '.').' pegawai kontrak'" icon="user-check" />
        <x-panel.stat-card label="Kelengkapan Data" :value="$stats['completeDataPercentage'].'%'" :hint="number_format($stats['incompleteDataCount'], 0, ',', '.').' data tidak lengkap'" icon="chart-pie" />
        <x-panel.stat-card label="Departemen Terbesar" :value="$stats['topDepartment']?->department?->name ?? 'Belum ada data'" :hint="number_format($stats['topDepartment']?->employee_count ?? 0, 0, ',', '.').' pegawai'" icon="building-office-2" />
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
            Semua Pegawai
            <span @class([
                'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                'bg-white/20 text-white' => $status === '',
                'bg-slate-100 text-slate-500' => $status !== '',
            ])>{{ number_format($totalEmployees, 0, ',', '.') }}</span>
        </button>

        @foreach ($statuses as $statusOption)
            <button
                type="button"
                wire:click="setStatusTab('{{ $statusOption->id }}')"
                @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition',
                    'bg-brand-600 text-white shadow-sm' => (string) $status === (string) $statusOption->id,
                    'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => (string) $status !== (string) $statusOption->id,
                ])
            >
                {{ $statusOption->name }}
                <span @class([
                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                    'bg-white/20 text-white' => (string) $status === (string) $statusOption->id,
                    'bg-slate-100 text-slate-500' => (string) $status !== (string) $statusOption->id,
                ])>{{ number_format($statusCounts[$statusOption->id] ?? 0, 0, ',', '.') }}</span>
            </button>
        @endforeach
    </div>

    @if ($actionMessage !== '')
        <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-panel.icon name="check" class="mt-1 h-5 w-5 shrink-0" />
            <p>{{ $actionMessage }}</p>
        </div>
    @endif

    @php($activeFilters = (filled($search) ? 1 : 0) + (filled($department) ? 1 : 0) + (filled($position) ? 1 : 0) + (filled($status) ? 1 : 0) + (filled($completeness) ? 1 : 0))

    <x-panel.filter
        :active="$activeFilters"
        :summary="'Menampilkan '.$employees->count().' dari '.$employees->total().' hasil'"
    >
        <x-slot:actions>
            <button type="button" wire:click="selectAllVisible" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Pilih semua hasil</button>
            <x-panel.per-page />
        </x-slot:actions>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label class="panel-label" for="employee-search">Cari pegawai</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input
                        id="employee-search"
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        class="panel-input pl-10"
                        placeholder="Nama, NIPPAM, PIN, atau email"
                    >
                </div>
            </div>

            <div>
                <label class="panel-label">Departemen</label>
                <x-panel.search-select
                    model="department"
                    :options="$departments->pluck('name', 'id')->all()"
                    :selected="$department"
                    placeholder="Semua departemen"
                    empty-label="Semua departemen"
                    search-placeholder="Cari departemen…"
                    allow-empty
                    live
                />
            </div>

            <div>
                <label class="panel-label">Jabatan</label>
                <x-panel.search-select
                    model="position"
                    :options="$positions->pluck('name', 'id')->all()"
                    :selected="$position"
                    placeholder="Semua jabatan"
                    empty-label="Semua jabatan"
                    search-placeholder="Cari jabatan…"
                    allow-empty
                    live
                />
            </div>

            <div>
                <label class="panel-label">Status kerja</label>
                <x-panel.search-select
                    model="status"
                    :options="$statuses->pluck('name', 'id')->all()"
                    :selected="$status"
                    placeholder="Semua status"
                    empty-label="Semua status"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>

            <div>
                <label class="panel-label">Kelengkapan data</label>
                <x-panel.search-select
                    model="completeness"
                    :options="['complete' => 'Data lengkap', 'incomplete' => 'Data tidak lengkap']"
                    :selected="$completeness"
                    placeholder="Semua data"
                    empty-label="Semua data"
                    search-placeholder="Cari kelengkapan…"
                    allow-empty
                    live
                />
            </div>
        </div>

        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    @if ($importMessage !== '' && ! $showImportModal && ! $showImportPreview && ! $showImportProgress)
        <div @class([
            'rounded-2xl border px-4 py-3 text-sm',
            'border-emerald-200 bg-emerald-50 text-emerald-800' => $importStatus === 'completed',
            'border-rose-200 bg-rose-50 text-rose-800' => in_array($importStatus, ['failed'], true),
            'border-brand-200 bg-brand-50 text-brand-800' => ! in_array($importStatus, ['completed', 'failed'], true),
        ])>
            {{ $importMessage }}
        </div>
    @endif

    @if ($showImportProgress)
        <div class="panel-card border-brand-200 bg-brand-50/60 p-4 sm:p-5" @if (in_array($importStatus, ['queued', 'processing'], true)) wire:poll.1s="pollImportProgress" @endif>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-brand-800">
                        @if ($importStatus === 'queued')
                            Import menunggu antrian
                        @elseif ($importStatus === 'processing')
                            Import sedang diproses
                        @elseif ($importStatus === 'completed')
                            Import selesai
                        @elseif ($importStatus === 'failed')
                            Import gagal
                        @else
                            Status import
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-brand-700">
                        {{ number_format($importProcessed, 0, ',', '.') }} dari {{ number_format($importTotal, 0, ',', '.') }} baris
                        · {{ number_format($importCreated, 0, ',', '.') }} baru
                        · {{ number_format($importUpdated, 0, ',', '.') }} diperbarui
                    </p>
                    @if (in_array($importStatus, ['queued', 'processing'], true))
                        <p class="mt-1 text-xs text-brand-600">Proses berjalan bertahap di background. Tetap di halaman ini sampai selesai.</p>
                    @endif
                    @if ($importExecutionMessage !== '')
                        <p class="mt-1 text-xs font-semibold text-rose-700">{{ $importExecutionMessage }}</p>
                    @endif
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="refreshImportStatus" class="panel-btn-secondary text-xs">Cek status</button>
                    <button type="button" wire:click="dismissImportProgress" class="panel-btn-secondary text-xs">Tutup</button>
                </div>
            </div>

            <div class="mt-3 h-2 overflow-hidden rounded-full bg-white">
                <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $importTotal > 0 ? min(100, round($importProcessed / $importTotal * 100)) : 0 }}%"></div>
            </div>
        </div>
    @endif

    @if (count($selectedEmployeeIds) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ number_format(count($selectedEmployeeIds), 0, ',', '.') }} pegawai dipilih</span>
            @if ($selectionMessage !== '')
                <span class="text-xs font-semibold text-rose-700">{{ $selectionMessage }}</span>
            @endif
            <div class="ml-auto flex flex-wrap gap-2">
                @if ($canExportEmployees && ! $showArchived)
                    <button type="button" wire:click="exportSelected" class="panel-btn-primary px-3 py-2 text-xs">
                        <x-panel.icon name="upload" class="h-4 w-4" />
                        Export Terpilih
                    </button>
                @endif
                @if ($canDeleteEmployees && ! $showArchived)
                    <button type="button" wire:click="confirmDeleteSelected" class="panel-btn-secondary border-rose-200 px-3 py-2 text-xs text-rose-700 hover:bg-rose-50">
                        <x-panel.icon name="trash" class="h-4 w-4" />
                        Hapus Terpilih
                    </button>
                @endif
                <button type="button" wire:click="clearSelection" class="panel-btn-secondary px-3 py-2 text-xs">Batal pilih</button>
            </div>
        </div>
    @endif

    <div class="space-y-3 lg:hidden">
        @forelse ($employees as $employee)
            <div wire:key="employee-card-{{ $employee->id }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">
                        {{ \App\Support\PanelFormat::initial($employee->name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-900">{{ $employee->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $employee->email ?: '—' }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">{{ $employee->employmentStatus?->name ?? 'Status belum diisi' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        @if (! $showArchived)
                            <label class="flex items-center gap-1 text-[10px] font-semibold text-slate-500">
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedEmployeeIds"
                                    value="{{ $employee->id }}"
                                    class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                                >
                                Pilih
                            </label>
                        @endif
                        <span class="panel-badge bg-brand-50 text-brand-700 ring-1 ring-brand-200">{{ $employee->nippam ?: '—' }}</span>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 text-sm">
                    <div>
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Departemen</dt>
                        <dd class="mt-1 truncate font-medium text-slate-700">{{ $employee->department?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Jabatan</dt>
                        <dd class="mt-1 truncate font-medium text-slate-700">{{ $employee->position?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-400">PIN Absensi</dt>
                        <dd class="mt-1 truncate font-medium text-slate-700">{{ $employee->attendancePin() }}</dd>
                    </div>
                </dl>

                @if ($showArchived)
                    <div class="mt-4">
                        @if ($canRestoreEmployees)
                            <button type="button" wire:click="restoreEmployee({{ $employee->id }})" class="panel-btn-primary w-full">
                                <x-panel.icon name="arrow-path" class="h-4 w-4" />
                                Pulihkan Pegawai
                            </button>
                        @else
                            <p class="rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">Pegawai diarsipkan. Hubungi admin dengan permission restore untuk memulihkan.</p>
                        @endif
                    </div>
                @else
                    <div @class(['mt-4 grid gap-2', 'grid-cols-3' => $canDeleteEmployees, 'grid-cols-2' => ! $canDeleteEmployees])>
                        @if ($canViewEmployees)
                            <a href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" class="panel-btn-secondary w-full">
                                Detail
                                <x-panel.icon name="chevron-right" class="h-4 w-4" />
                            </a>
                        @endif
                        @if ($canViewEmployees)
                            <a href="{{ route('employees.print', $employee->id) }}" target="_blank" rel="noopener" class="panel-btn-secondary w-full">
                                Cetak
                            </a>
                        @endif
                        @if ($canDeleteEmployees)
                            <button type="button" wire:click="confirmDelete({{ $employee->id }})" class="panel-btn-secondary w-full border-rose-200 text-rose-700 hover:bg-rose-50">
                                Hapus
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="panel-card px-6 py-10 text-center text-sm text-slate-400">{{ $showArchived ? 'Tidak ada pegawai di arsip.' : 'Tidak ada pegawai yang cocok dengan filter.' }}</div>
        @endforelse

        @if ($employees->hasPages())
            <div>{{ $employees->links() }}</div>
        @endif
    </div>

    <div class="panel-card hidden overflow-hidden lg:block">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if (! $showArchived)
                            <th class="w-10 px-3 py-3"><span class="sr-only">Pilih</span></th>
                        @endif
                        <th class="px-5 py-3 font-semibold">Pegawai</th>
                        <th class="px-5 py-3 font-semibold">Unit Kerja</th>
                        <th class="px-5 py-3 font-semibold">Jabatan</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $employee)
                        <tr class="hover:bg-slate-50/70">
                            @if (! $showArchived)
                                <td class="px-3 py-3">
                                    <input
                                        type="checkbox"
                                        wire:model.live="selectedEmployeeIds"
                                        value="{{ $employee->id }}"
                                        class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                                        aria-label="Pilih {{ $employee->name }}"
                                    >
                                </td>
                            @endif
                            <td class="px-5 py-3" data-label="Pegawai">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">
                                        {{ \App\Support\PanelFormat::initial($employee->name) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $employee->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $employee->email ?: '—' }}</p>
                                        <p class="mt-1 truncate text-xs text-slate-400">NIPPAM {{ $employee->nippam ?: '—' }} · PIN {{ $employee->attendancePin() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Unit Kerja">
                                <p class="font-medium text-slate-800">{{ $employee->department?->name ?? '—' }}</p>
                                @if ($employee->subDepartment)
                                    <p class="text-xs text-slate-500">{{ $employee->subDepartment->name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jabatan">
                                <p class="font-medium text-slate-800">{{ $employee->position?->name ?? '—' }}</p>
                                @if ($employee->grade)
                                    <p class="text-xs text-slate-500">Gol. {{ $employee->grade->name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="Status">
                                <span class="panel-badge bg-slate-50 text-slate-700 ring-1 ring-slate-200">{{ $employee->employmentStatus?->name ?? '—' }}</span>
                                @if ($employee->entry_date)
                                    <p class="mt-1 text-xs text-slate-400">Masuk {{ $employee->entry_date->translatedFormat('d M Y') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($showArchived)
                                        @if ($canRestoreEmployees)
                                            <x-panel.action-button icon="arrow-path" label="Pulihkan pegawai" tone="emerald" wire:click="restoreEmployee({{ $employee->id }})" />
                                        @endif
                                    @else
                                        @if ($canViewEmployees)
                                            <x-panel.action-button icon="printer" label="Cetak profil" href="{{ route('employees.print', $employee->id) }}" target="_blank" rel="noopener" />
                                        @endif
                                        @if ($canViewEmployees)
                                            <x-panel.action-button icon="eye" label="Detail pegawai" tone="brand" href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" />
                                        @endif
                                        @if ($canUpdateEmployees)
                                            <x-panel.action-button icon="pencil" label="Ubah pegawai" href="{{ \App\Support\PanelContext::route('employees.edit', $employee->id) }}" />
                                        @endif
                                        @if ($canDeleteEmployees)
                                            <x-panel.action-button icon="trash" label="Hapus pegawai" tone="rose" wire:click="confirmDelete({{ $employee->id }})" />
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showArchived ? 5 : 6 }}" class="px-5 py-12 text-center text-sm text-slate-400">{{ $showArchived ? 'Tidak ada pegawai di arsip.' : 'Tidak ada pegawai yang cocok dengan filter.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus pegawai?</h3>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($deleteSelection)
                        <span class="font-semibold text-slate-700">{{ number_format(count($selectedEmployeeIds), 0, ',', '.') }} pegawai terpilih</span> akan dihapus dari daftar aktif.
                    @else
                        <span class="font-semibold text-slate-700">{{ $deletingEmployeeName }}</span> akan dihapus dari daftar aktif.
                    @endif
                    Data tidak dihapus permanen dan masih dapat dipulihkan administrator.
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="deleteEmployee" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled" wire:target="deleteEmployee">
                        Ya, hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showImportModal)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 py-8 backdrop-blur-sm">
            <div class="w-full max-w-3xl rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Import / Sync Data Pegawai</h3>
                        <p class="mt-1 text-sm text-slate-500">Unggah CSV/XLS/XLSX, periksa preview, lalu submit ke background queue.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                    <p class="font-bold">Panduan singkat</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        <li>Untuk <strong>EDIT</strong> isi kolom <code>id</code>; untuk pegawai <strong>BARU</strong> kosongkan <code>id</code>.</li>
                        <li>Gunakan sheet <strong>Data Import</strong> dari template. Tanggal format <code>dd-mm-yyyy</code>.</li>
                        <li>Master (bagian, jabatan, status, pendidikan, golongan) bisa diisi nama atau ID.</li>
                        <li>PIN kosong akan dibuat otomatis (1–999). Seluruh file ditolak jika ada baris error.</li>
                        <li>Preview ditampilkan sebelum data disimpan. Submit diproses lewat queue background.</li>
                    </ul>
                </div>

                <div class="mt-4">
                    <label class="panel-label" for="import-file">File Pegawai (CSV / XLS / XLSX)</label>
                    <input
                        id="import-file"
                        type="file"
                        wire:model="importFile"
                        accept=".csv,.txt,.xls,.xlsx"
                        class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white"
                    >
                    <div wire:loading wire:target="importFile" class="mt-1 text-xs text-brand-700">Mengunggah file…</div>
                    @error('importFile') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror

                    <div class="mt-2 flex flex-wrap gap-3 text-xs">
                        <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'xlsx']) }}" class="font-semibold text-brand-700 hover:text-brand-800">Download template Excel</a>
                        <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'csv']) }}" class="font-semibold text-brand-700 hover:text-brand-800">Download template CSV</a>
                    </div>
                </div>

                @if ($importMessage !== '')
                    <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700">{{ $importMessage }}</p>
                @endif

                @if ($importErrors !== [])
                    <div class="mt-3 max-h-40 overflow-y-auto rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                        <p class="font-bold">Kesalahan data:</p>
                        <ul class="mt-1 list-disc space-y-1 pl-4">
                            @foreach (array_slice($importErrors, 0, 15) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        @if (count($importErrors) > 15)
                            <p class="mt-1 font-semibold">…dan {{ count($importErrors) - 15 }} kesalahan lainnya.</p>
                        @endif
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="closeImportModal" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="generateImportPreview" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="generateImportPreview">
                        <span wire:loading.remove wire:target="generateImportPreview">Generate Preview</span>
                        <span wire:loading wire:target="generateImportPreview">Memproses…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showImportPreview && $importPreview)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 py-8 backdrop-blur-sm">
            <div class="w-full max-w-6xl rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Preview Import Pegawai</h3>
                        <p class="mt-1 text-sm text-slate-500">Periksa data sebelum disimpan. Submit akan memproses {{ number_format($importPreview['summary']['total_rows'] ?? 0, 0, ',', '.') }} baris di background.</p>
                    </div>
                    <button type="button" wire:click="closeImportPreview" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Total baris</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($importPreview['summary']['total_rows'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">Pegawai baru</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($importPreview['summary']['created'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-amber-600">Diperbarui</p>
                        <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($importPreview['summary']['updated'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>

                @if (! empty($importPreview['warnings']))
                    <div class="mt-3 max-h-28 overflow-y-auto rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                        <p class="font-bold">Catatan:</p>
                        <ul class="mt-1 list-disc space-y-1 pl-4">
                            @foreach (array_slice($importPreview['warnings'], 0, 10) as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 max-h-[45vh] overflow-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[900px] text-left text-xs">
                        <thead class="sticky top-0 bg-slate-50 text-[10px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Baris</th>
                                <th class="px-3 py-2 font-semibold">Mode</th>
                                <th class="px-3 py-2 font-semibold">Nama</th>
                                <th class="px-3 py-2 font-semibold">NIPPAM</th>
                                <th class="px-3 py-2 font-semibold">PIN</th>
                                <th class="px-3 py-2 font-semibold">Jabatan</th>
                                <th class="px-3 py-2 font-semibold">Status</th>
                                <th class="px-3 py-2 font-semibold">Unit Kerja</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (array_slice($importPreview['processedData'], 0, 50) as $item)
                                @php($row = $item['row'] ?? [])
                                <tr>
                                    <td class="px-3 py-2 text-slate-500">{{ $item['line_number'] ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) ($item['is_new'] ?? false),
                                            'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => ! (bool) ($item['is_new'] ?? false),
                                        ])>{{ ($item['is_new'] ?? false) ? 'Baru' : 'Update' }}</span>
                                    </td>
                                    <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $row['nippam'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $item['effective_pin'] ?? ($row['pin'] ?? '—') }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $row['position_name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $row['employment_status_name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $row['work_unit_name'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (count($importPreview['processedData']) > 50)
                    <p class="mt-2 text-xs text-slate-500">Menampilkan 50 baris pertama dari {{ number_format(count($importPreview['processedData']), 0, ',', '.') }} baris.</p>
                @endif

                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="closeImportPreview" class="panel-btn-secondary">Tutup</button>
                    <button type="button" wire:click="submitImport" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="submitImport">
                        <span wire:loading.remove wire:target="submitImport">Submit Import (Background)</span>
                        <span wire:loading wire:target="submitImport">Memproses…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif


    @if ($showReportModal)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Cetak Report PDF</h3>
                        <p class="mt-1 text-sm text-slate-500">Pilih filter data pegawai yang akan dicetak.</p>
                    </div>
                    <button type="button" wire:click="closeReportModal" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <form action="{{ \App\Support\PanelContext::route('employees.report-pdf') }}" method="GET" target="_blank" rel="noopener" class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Departemen / Unit Kerja</label>
                        <select name="department" class="panel-input">
                            <option value="">Semua</option>
                            @foreach ($departments as $item)
                                <option value="{{ $item->id }}" @selected((string) $department === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Jabatan</label>
                        <select name="position" class="panel-input">
                            <option value="">Semua</option>
                            @foreach ($positions as $item)
                                <option value="{{ $item->id }}" @selected((string) $position === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Status Kepegawaian</label>
                        <select name="status" class="panel-input">
                            <option value="">Semua</option>
                            @foreach ($statuses as $item)
                                <option value="{{ $item->id }}" @selected((string) $status === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Pendidikan</label>
                        <select name="education" class="panel-input">
                            <option value="">Semua</option>
                            @foreach (($educations ?? []) as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Golongan</label>
                        <select name="grade" class="panel-input">
                            <option value="">Semua</option>
                            @foreach (($grades ?? []) as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Jenis Kelamin</label>
                        <select name="gender" class="panel-input">
                            <option value="">Semua</option>
                            <option value="male">Laki-laki</option>
                            <option value="female">Perempuan</option>
                        </select>
                    </div>

                    <div class="mt-2 flex justify-end gap-2 sm:col-span-2">
                        <button type="button" wire:click="closeReportModal" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">
                            <x-panel.icon name="printer" class="h-4 w-4" />
                            Cetak PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($canImportEmployees)
        <livewire:panel.employees.family-import />
    @endif
</div>
