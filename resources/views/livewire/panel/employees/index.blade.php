<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Pegawai</h1>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($totalEmployees, 0, ',', '.') }} pegawai terdaftar</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canCreateEmployees)
                <a href="{{ \App\Support\PanelContext::route('employees.create') }}" class="panel-btn-primary text-xs">
                    + Tambah Pegawai
                </a>
            @endif

            @if ($canReportEmployees || $canImportEmployees)
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" x-on:click="open = ! open" class="panel-btn-secondary px-3 py-2 text-xs">
                        <x-panel.icon name="cog" class="h-4 w-4" />
                        Aksi Data
                        <x-panel.icon name="chevron-down" class="h-4 w-4" x-bind:class="open ? 'rotate-180' : ''" />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        class="panel-dropdown absolute right-0 z-40 mt-2 w-64 origin-top-right p-1.5"
                    >
                        @if ($canReportEmployees)
                            <button type="button" wire:click="openReportModal" x-on:click="open = false" class="panel-dropdown-item">
                                <x-panel.icon name="document-text" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                Cetak Report PDF (Filter)
                            </button>
                            <button type="button" wire:click="openScheduleModal" x-on:click="open = false" class="panel-dropdown-item">
                                <x-panel.icon name="calendar" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                Cetak Jadwal Kenaikan
                            </button>
                        @endif
                        @if ($canImportEmployees)
                            <div class="my-1.5 border-t border-[var(--color-border-subtle)]"></div>
                            <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'xlsx']) }}" class="panel-dropdown-item">
                                <x-panel.icon name="document" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                Download Template Excel
                            </a>
                            <a href="{{ \App\Support\PanelContext::route('employees.import-template', ['format' => 'csv']) }}" class="panel-dropdown-item">
                                <x-panel.icon name="document" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                Download Template CSV
                            </a>
                            @if ($pendingAccountProvisionCount > 0 && ! in_array($accountProvisionStatus, ['queued', 'processing'], true))
                                <div class="my-1.5 border-t border-[var(--color-border-subtle)]"></div>
                                <button type="button" wire:click="provisionImportedAccounts" x-on:click="open = false" class="panel-dropdown-item text-emerald-700">
                                    <x-panel.icon name="user-plus" class="h-4 w-4" />
                                    Buat Akun Pegawai ({{ $pendingAccountProvisionCount }})
                                </button>
                            @endif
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

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        class="panel-dropdown absolute right-0 z-40 mt-2 w-72 origin-top-right p-1.5"
                    >
                        <button type="button" wire:click="openImportModal" x-on:click="open = false" class="panel-dropdown-item items-start py-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                                <x-panel.icon name="users" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-[var(--color-text-primary)]">Import Data Pegawai</span>
                                <span class="block text-xs font-normal text-[var(--color-text-muted)]">CSV/XLS/XLSX, preview &amp; sync data.</span>
                            </span>
                        </button>

                        <button type="button" wire:click="openFamilyImport" x-on:click="open = false" class="panel-dropdown-item items-start py-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <x-panel.icon name="user-group" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-[var(--color-text-primary)]">Import Data Keluarga</span>
                                <span class="block text-xs font-normal text-[var(--color-text-muted)]">Template anggota keluarga &amp; kontak darurat.</span>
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

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="panel-card p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Total Pegawai</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ number_format($stats['totalEmployees'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['newEmployeesThisMonth'], 0, ',', '.') }} baru bulan ini</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <x-panel.icon name="users" class="h-5 w-5" />
                </span>
            </div>
        </div>

        <div class="panel-card p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Pegawai Tetap</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ number_format($stats['permanentEmployees'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['contractEmployees'], 0, ',', '.') }} pegawai kontrak</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <x-panel.icon name="user-check" class="h-5 w-5" />
                </span>
            </div>
        </div>

        <div class="panel-card p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Kelengkapan Data</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $stats['completeDataPercentage'] }}%</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['incompleteDataCount'], 0, ',', '.') }} data tidak lengkap</p>
                </div>
                <span @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                    'bg-emerald-50 text-emerald-700' => $stats['completeDataPercentage'] >= 80,
                    'bg-amber-50 text-amber-700' => $stats['completeDataPercentage'] < 80 && $stats['completeDataPercentage'] >= 60,
                    'bg-rose-50 text-rose-700' => $stats['completeDataPercentage'] < 60,
                ])>
                    <x-panel.icon name="chart-pie" class="h-5 w-5" />
                </span>
            </div>
        </div>

        <div class="panel-card p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Departemen Terbesar</p>
                    <p class="mt-1 truncate text-lg font-bold tracking-tight text-slate-900">{{ $stats['topDepartment']?->department?->name ?? 'Belum ada data' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['topDepartment']?->employee_count ?? 0, 0, ',', '.') }} pegawai</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <x-panel.icon name="building-office-2" class="h-5 w-5" />
                </span>
            </div>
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
        <div role="status" class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-panel.icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>{{ $actionMessage }}</p>
        </div>
    @endif

    @if ($actionError !== '')
        <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <x-panel.icon name="x" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>{{ $actionError }}</p>
        </div>
    @endif

    @php $activeFilters = (filled($search) ? 1 : 0) + (filled($department) ? 1 : 0) + (filled($position) ? 1 : 0) + (filled($status) ? 1 : 0) + (filled($completeness) ? 1 : 0); @endphp

    <x-panel.filter
        :active="$activeFilters"
        :summary="'Menampilkan '.$employees->count().' dari '.$employees->total().' hasil'"
    >
        <x-slot:actions>
            <span class="flex items-center gap-2 text-slate-500">
                Baris
                <x-panel.search-select
                    model="perPage"
                    :options="['15' => '15', '25' => '25', '50' => '50', '100' => '100', 'all' => 'Semua (maks. 500)']"
                    :selected="$perPage"
                    :searchable="false"
                    class="w-48"
                    live
                />
                <span
                    wire:loading.inline-flex
                    wire:target="perPage"
                    class="hidden items-center text-brand-600 dark:text-brand-400"
                    aria-hidden="true"
                >
                    <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                </span>
            </span>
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
        @php
            $importActive = in_array($importStatus, ['queued', 'processing'], true);
            $provisionActive = in_array($accountProvisionStatus, ['queued', 'processing'], true);
            $importPercent = $importTotal > 0 ? min(100, (int) round($importProcessed / $importTotal * 100)) : ($importStatus === 'completed' ? 100 : 0);
            $provisionTargetTotal = $accountProvisionTotal > 0 ? $accountProvisionTotal : $pendingAccountProvisionCount;
            $provisionPercent = $provisionTargetTotal > 0 ? min(100, (int) round($accountProvisionProcessed / $provisionTargetTotal * 100)) : ($accountProvisionStatus === 'completed' ? 100 : 0);
            $showProvisionSection = $pendingAccountProvisionCount > 0 || $accountProvisionStatus !== null || $accountProvisionTotal > 0;
        @endphp
        <div
            class="panel-card border-brand-200 bg-brand-50/70 p-4 sm:p-5 dark:border-brand-800/70 dark:bg-brand-950/30"
            @if ($importActive || $provisionActive) wire:poll.1500ms="pollImportProgress" @endif
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($importActive || $provisionActive)
                            <span class="relative flex h-2.5 w-2.5 shrink-0" aria-hidden="true">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-500 opacity-75"></span>
                                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                            </span>
                        @endif
                        <p class="text-sm font-bold text-brand-900 dark:text-brand-100">
                            @if ($importStatus === 'queued')
                                Tahap 1/2: Import menunggu antrian
                            @elseif ($importStatus === 'processing')
                                Tahap 1/2: Import data pegawai sedang diproses ({{ $importPercent }}%)
                            @elseif ($provisionActive)
                                Tahap 2/2: Pembuatan akun pegawai sedang diproses ({{ $provisionPercent }}%)
                            @elseif ($importStatus === 'completed' && $accountProvisionStatus === 'completed')
                                Import &amp; pembuatan akun pegawai selesai
                            @elseif ($importStatus === 'completed')
                                Import data pegawai selesai
                            @elseif ($importStatus === 'failed')
                                Import gagal diproses
                            @else
                                Status import pegawai
                            @endif
                        </p>
                        @if ($importStatus === 'completed')
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-200">
                                Selesai
                            </span>
                        @elseif ($importStatus === 'failed')
                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700 dark:bg-rose-900/50 dark:text-rose-200">
                                Gagal
                            </span>
                        @elseif ($importActive)
                            <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-900/60 dark:text-brand-200">
                                Berjalan
                            </span>
                        @endif
                    </div>

                    <p class="mt-1.5 text-xs text-brand-700 dark:text-brand-300">
                        {{ number_format($importProcessed, 0, ',', '.') }} / {{ number_format($importTotal, 0, ',', '.') }} baris
                        · <span class="font-semibold text-emerald-700 dark:text-emerald-300">+{{ number_format($importCreated, 0, ',', '.') }} baru</span>
                        · <span class="font-semibold">{{ number_format($importUpdated, 0, ',', '.') }} diperbarui</span>
                    </p>

                    @if ($importActive || $provisionActive)
                        <p class="mt-1 text-xs text-brand-600 dark:text-brand-300/90">
                            Proses berjalan bertahap otomatis (aman untuk shared hosting). Tetap di halaman ini sampai progress mencapai 100%.
                        </p>
                    @endif
                    @if ($importExecutionMessage !== '')
                        <p class="mt-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $importExecutionMessage }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="refreshImportStatus" class="panel-btn-secondary text-xs">Cek status</button>
                    <button type="button" wire:click="dismissImportProgress" class="panel-btn-secondary text-xs">Tutup</button>
                </div>
            </div>

            {{-- Step 1 Progress Bar: Import Data Pegawai --}}
            <div class="mt-3">
                <div class="mb-1 flex items-center justify-between text-[11px] font-semibold text-brand-800 dark:text-brand-200">
                    <span>1. Import Data Pegawai</span>
                    <span>{{ $importPercent }}%</span>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-white/90 shadow-inner dark:bg-slate-800">
                    <div
                        @class([
                            'h-full rounded-full transition-all duration-300',
                            'bg-brand-600' => $importStatus !== 'completed' && $importStatus !== 'failed',
                            'bg-emerald-500' => $importStatus === 'completed',
                            'bg-rose-500' => $importStatus === 'failed',
                            'animate-pulse' => $importActive,
                        ])
                        style="width: {{ $importPercent }}%"
                    ></div>
                </div>
            </div>

            {{-- Step 2 Progress Bar: Pembuatan Akun User Pegawai --}}
            @if ($showProvisionSection)
                <div class="mt-4 rounded-xl border border-brand-200/70 bg-white/85 p-3.5 dark:border-slate-700 dark:bg-slate-900/60">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-900 dark:text-slate-100">2. Pembuatan Akun User Pegawai</span>
                                @if ($accountProvisionStatus === 'completed')
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-200">Selesai</span>
                                @elseif ($provisionActive)
                                    <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-900/60 dark:text-brand-200">Membuat akun...</span>
                                @elseif ($accountProvisionStatus === 'failed')
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-900/50 dark:text-rose-200">Gagal</span>
                                @elseif ($pendingAccountProvisionCount > 0)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-900/50 dark:text-amber-200">Menunggu</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                {{ number_format($accountProvisionProcessed, 0, ',', '.') }} / {{ number_format($provisionTargetTotal, 0, ',', '.') }} akun
                                @if ($accountProvisionStatus !== null)
                                    · <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ number_format($accountProvisionCreated, 0, ',', '.') }} dibuat</span>
                                    · <span>{{ number_format($accountProvisionSkipped, 0, ',', '.') }} dilewati</span>
                                    @if ($accountProvisionFailed > 0)
                                        · <span class="font-semibold text-rose-700 dark:text-rose-300">{{ number_format($accountProvisionFailed, 0, ',', '.') }} gagal</span>
                                    @endif
                                @else
                                    · {{ number_format($pendingAccountProvisionCount, 0, ',', '.') }} pegawai baru siap dibuatkan akun login.
                                @endif
                            </p>
                        </div>

                        @if ($importStatus === 'completed' && $pendingAccountProvisionCount > 0 && ! $provisionActive && $canImportEmployees)
                            <button
                                type="button"
                                wire:click="provisionImportedAccounts"
                                wire:loading.attr="disabled"
                                wire:target="provisionImportedAccounts"
                                class="panel-btn-primary panel-btn-sm"
                            >
                                <span wire:loading.remove wire:target="provisionImportedAccounts">
                                    Buat Akun Pegawai ({{ number_format($pendingAccountProvisionCount, 0, ',', '.') }})
                                </span>
                                <span wire:loading.inline-flex wire:target="provisionImportedAccounts" class="hidden items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                    </svg>
                                    Memproses...
                                </span>
                            </button>
                        @endif
                    </div>

                    @if ($accountProvisionMessage !== '')
                        <p @class([
                            'mt-2 rounded-lg px-2.5 py-1.5 text-xs font-medium',
                            'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' => $accountProvisionStatus === 'completed',
                            'bg-rose-50 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200' => $accountProvisionStatus === 'failed',
                            'bg-brand-50 text-brand-800 dark:bg-brand-950/50 dark:text-brand-200' => ! in_array($accountProvisionStatus, ['completed', 'failed'], true),
                        ])>{{ $accountProvisionMessage }}</p>
                    @endif

                    <div class="mt-2.5">
                        <div class="mb-1 flex items-center justify-between text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                            <span>Progres Pembuatan Akun</span>
                            <span>{{ $provisionPercent }}%</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-800">
                            <div
                                @class([
                                    'h-full rounded-full transition-all duration-300',
                                    'bg-emerald-500' => $accountProvisionStatus !== 'failed',
                                    'bg-rose-500' => $accountProvisionStatus === 'failed',
                                    'animate-pulse' => $provisionActive,
                                ])
                                style="width: {{ $provisionPercent }}%"
                            ></div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Always-visible Bulk Action Bar --}}
    <div class="flex flex-col gap-2.5 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-center gap-2 text-slate-600 dark:text-slate-300">
            <span class="font-semibold text-slate-900 tabular-nums dark:text-slate-100">{{ number_format(count($selectedEmployeeIds), 0, ',', '.') }}</span>
            <span>dipilih</span>
            <button type="button" wire:click="selectAllVisible" class="panel-action panel-action-primary">Pilih semua di halaman ini</button>
            @if (count($selectedEmployeeIds) > 0)
                <button type="button" wire:click="clearSelection" class="panel-action panel-action-neutral">Bersihkan</button>
            @endif
            @if ($selectionMessage !== '')
                <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $selectionMessage }}</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($showArchived)
                @if ($canRestoreEmployees)
                    <button
                        type="button"
                        wire:click="restoreSelected"
                        wire:confirm="Pulihkan semua pegawai terpilih dari arsip?"
                        wire:loading.attr="disabled"
                        class="panel-btn-primary panel-btn-sm"
                        @disabled(count($selectedEmployeeIds) === 0)
                    >
                        <x-panel.icon name="arrow-path" class="h-4 w-4" />
                        Pulihkan Terpilih
                    </button>
                @endif
            @else
                @if ($canExportAttendanceLogs)
                    <button
                        type="button"
                        wire:click="openAttendanceExportModal"
                        wire:loading.attr="disabled"
                        class="panel-btn-soft panel-btn-sm"
                        @disabled(count($selectedEmployeeIds) === 0)
                    >
                        <x-panel.icon name="clock" class="h-4 w-4" />
                        Export Absensi
                    </button>
                @endif
                @if ($canExportEmployees)
                    <button
                        type="button"
                        wire:click="exportSelected"
                        wire:loading.attr="disabled"
                        class="panel-btn-secondary panel-btn-sm"
                        @disabled(count($selectedEmployeeIds) === 0)
                    >
                        <x-panel.icon name="upload" class="h-4 w-4" />
                        Export Pegawai
                    </button>
                @endif
                @if ($canDeleteEmployees)
                    <button
                        type="button"
                        wire:click="confirmDeleteSelected"
                        wire:loading.attr="disabled"
                        class="panel-btn-danger-soft panel-btn-sm"
                        @disabled(count($selectedEmployeeIds) === 0)
                    >
                        <x-panel.icon name="trash" class="h-4 w-4" />
                        Hapus Terpilih
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if ($perPage === 'all' && $employees->total() > $perPageCap)
        <div role="status" class="flex items-center gap-2.5 rounded-2xl border border-brand-200 bg-brand-50/70 px-4 py-2.5 text-xs text-brand-800 dark:border-brand-800/60 dark:bg-brand-950/30 dark:text-brand-200">
            <x-panel.icon name="information-circle" class="h-4 w-4 shrink-0" />
            <span>Menampilkan maksimal <strong>{{ number_format($perPageCap, 0, ',', '.') }}</strong> baris per halaman dari total <strong>{{ number_format($employees->total(), 0, ',', '.') }}</strong> data agar server tetap ringan. Gunakan navigasi halaman di bawah untuk melihat sisa data.</span>
        </div>
    @endif

    <x-panel.table-skeleton
        rows="8"
        cols="6"
        targets="perPage,search,department,position,status,completeness,showArchived,resetFilters,setStatusTab,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,department,position,status,completeness,showArchived,resetFilters,setStatusTab,sortBy,gotoPage,nextPage,previousPage"
    >
    <div class="space-y-3 lg:hidden">
        @forelse ($employees as $employee)
            <div wire:key="employee-card-{{ $employee->id }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <x-panel.lazy-image
                        :src="$employee->image ? \App\Support\PanelContext::route('employees.photo', $employee->id) : null"
                        :alt="$employee->name"
                        wrapper-class="h-11 w-11 rounded-full"
                        fallback-class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-900">{{ $employee->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $employee->email ?: '—' }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">{{ $employee->employmentStatus?->name ?? 'Status belum diisi' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        @if (! $showArchived || $canRestoreEmployees)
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
                        <dd class="mt-0.5 truncate font-medium text-slate-700">{{ $employee->department?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Jabatan</dt>
                        <dd class="mt-0.5 truncate font-medium text-slate-700">{{ $employee->position?->name ?? '—' }}</dd>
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
                        @if (! $showArchived || $canRestoreEmployees)
                            <th class="w-10 px-3 py-3">
                                <input
                                    type="checkbox"
                                    wire:click="selectAllVisible"
                                    class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                                    aria-label="Pilih semua pegawai di halaman ini"
                                >
                            </th>
                        @endif
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="name" label="Pegawai" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="nippam" label="NIPPAM" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="department" label="Departemen" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="position" label="Jabatan" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="status" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $employee)
                        <tr wire:key="employee-row-{{ $employee->id }}" class="hover:bg-slate-50/70">
                            @if (! $showArchived || $canRestoreEmployees)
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
                                    <x-panel.lazy-image
                                        :src="$employee->image ? \App\Support\PanelContext::route('employees.photo', $employee->id) : null"
                                        :alt="$employee->name"
                                        wrapper-class="h-9 w-9 rounded-full"
                                        fallback-class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700"
                                    />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $employee->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $employee->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600" data-label="NIPPAM">{{ $employee->nippam ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Departemen">{{ $employee->department?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jabatan">{{ $employee->position?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $employee->employmentStatus?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-right" data-label="Aksi">
                                <div class="inline-flex items-center gap-1">
                                    @if ($showArchived)
                                        @if ($canRestoreEmployees)
                                            <button type="button" wire:click="restoreEmployee({{ $employee->id }})" class="panel-action panel-action-success">
                                                <x-panel.icon name="arrow-path" class="h-4 w-4" />
                                                Pulihkan
                                            </button>
                                        @endif
                                    @else
                                        @if ($canViewEmployees)
                                            <a href="{{ route('employees.print', $employee->id) }}" target="_blank" rel="noopener" class="panel-action panel-action-neutral">
                                                Cetak
                                            </a>
                                        @endif
                                        @if ($canUpdateEmployees && $employee->hasIncompleteData())
                                            <a href="{{ \App\Support\PanelContext::route('employees.edit', $employee->id) }}" class="panel-action panel-action-neutral text-amber-700" title="Data belum lengkap">
                                                Lengkapi
                                            </a>
                                        @elseif ($canUpdateEmployees)
                                            <a href="{{ \App\Support\PanelContext::route('employees.edit', $employee->id) }}" class="panel-action panel-action-primary">
                                                Edit
                                            </a>
                                        @endif
                                        @if ($canViewEmployees)
                                            <a href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" class="panel-action panel-action-primary">
                                                Detail
                                                <x-panel.icon name="chevron-right" class="h-4 w-4" />
                                            </a>
                                        @endif
                                        @if ($canDeleteEmployees)
                                            <button type="button" wire:click="confirmDelete({{ $employee->id }})" class="panel-action panel-action-danger">
                                                Hapus
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">{{ $showArchived ? 'Tidak ada pegawai di arsip.' : 'Tidak ada pegawai yang cocok dengan filter.' }}</td>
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
    </div>

    @if ($showDeleteModal)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus pegawai?</h3>
                <p class="mt-1.5 text-sm text-slate-500">
                    @if ($deleteSelection)
                        <span class="font-semibold text-slate-700">{{ number_format(count($selectedEmployeeIds), 0, ',', '.') }} pegawai terpilih</span> akan dihapus dari daftar aktif.
                    @else
                        <span class="font-semibold text-slate-700">{{ $deletingEmployeeName }}</span> akan dihapus dari daftar aktif.
                    @endif
                    Data tidak dihapus permanen dan masih dapat dipulihkan administrator.
                </p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="deleteEmployee" class="panel-btn-danger" wire:loading.attr="disabled" wire:target="deleteEmployee">
                        Ya, hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showImportModal)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-3xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Import / Sync Data Pegawai</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Unggah CSV/XLS/XLSX, periksa preview, lalu submit ke background queue.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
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

                <div class="panel-modal-footer flex-wrap">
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
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-6xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Preview Import Pegawai</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Periksa data sebelum disimpan. Submit akan memproses {{ number_format($importPreview['summary']['total_rows'] ?? 0, 0, ',', '.') }} baris di background.</p>
                    </div>
                    <button type="button" wire:click="closeImportPreview" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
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
                                @php $row = $item['row'] ?? []; @endphp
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
        <div class="panel-modal-backdrop" wire:click.self="closeReportModal">
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Cetak Report Pegawai (PDF)</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Pilih filter laporan sebelum mencetak.</p>
                    </div>
                    <button type="button" wire:click="closeReportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Departemen / Bagian</label>
                        <x-panel.search-select model="reportDepartment" :options="$departments->pluck('name', 'id')->all()" :selected="$reportDepartment" placeholder="Semua departemen" empty-label="Semua departemen" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Jabatan</label>
                        <x-panel.search-select model="reportPosition" :options="$positions->pluck('name', 'id')->all()" :selected="$reportPosition" placeholder="Semua jabatan" empty-label="Semua jabatan" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Status Kepegawaian</label>
                        <x-panel.search-select model="reportStatus" :options="$statuses->pluck('name', 'id')->all()" :selected="$reportStatus" placeholder="Semua status" empty-label="Semua status" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Tingkat Pendidikan</label>
                        <x-panel.search-select model="reportEducation" :options="$educations->pluck('name', 'id')->all()" :selected="$reportEducation" placeholder="Semua pendidikan" empty-label="Semua pendidikan" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Golongan / Grade</label>
                        <x-panel.search-select model="reportGrade" :options="$grades->pluck('name', 'id')->all()" :selected="$reportGrade" placeholder="Semua golongan" empty-label="Semua golongan" allow-empty live />
                    </div>
                    <div>
                        <label class="panel-label">Jenis Kelamin</label>
                        <x-panel.search-select model="reportGender" :options="['male' => 'Laki-laki', 'female' => 'Perempuan']" :selected="$reportGender" :searchable="false" placeholder="Semua jenis kelamin" empty-label="Semua jenis kelamin" allow-empty live />
                    </div>
                </div>

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeReportModal" class="panel-btn-secondary">Batal</button>
                    <a
                        href="{{ \App\Support\PanelContext::route('employees.report-pdf', array_filter(['department' => $reportDepartment ?: null, 'position' => $reportPosition ?: null, 'status' => $reportStatus ?: null, 'education' => $reportEducation ?: null, 'grade' => $reportGrade ?: null, 'gender' => $reportGender ?: null])) }}"
                        target="_blank"
                        rel="noopener"
                        wire:click="closeReportModal"
                        class="panel-btn-primary"
                    >
                        Cetak PDF
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if ($showScheduleModal)
        <div class="panel-modal-backdrop" wire:click.self="closeScheduleModal">
            <div class="panel-modal-sheet max-w-sm">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Cetak Jadwal Kenaikan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Jadwal KGB dan kenaikan golongan per tahun.</p>
                    </div>
                    <button type="button" wire:click="closeScheduleModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4">
                    <label class="panel-label" for="schedule-year">Tahun Jadwal</label>
                    <select id="schedule-year" wire:model.live="scheduleYear" class="panel-input">
                        @for ($y = now()->year; $y <= now()->year + 5; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeScheduleModal" class="panel-btn-secondary">Batal</button>
                    <a
                        href="{{ route('report.career-schedule', ['year' => $scheduleYear ?: now()->year]) }}"
                        target="_blank"
                        rel="noopener"
                        wire:click="closeScheduleModal"
                        class="panel-btn-primary"
                    >
                        Buka Laporan
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if ($showAttendanceExportModal)
        @php
            $attReportParams = array_filter([
                'from_date' => $attendanceExportFrom ?: null,
                'to_date' => $attendanceExportTo ?: null,
                'employee_id' => $selectedEmployeeIdsInt,
                'attendance_machine_id' => $attendanceExportMachineId ?: null,
            ]);
            $selectedWithPin = $selectedAttendanceEmployees->filter(fn ($e) => filled($e->pin))->count();
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeAttendanceExportModal">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Cetak &amp; Export Data Absensi</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Export log mesin &amp; analisa kehadiran untuk pegawai yang dipilih.</p>
                    </div>
                    <button type="button" wire:click="closeAttendanceExportModal" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 rounded-xl border border-brand-200/80 bg-brand-50/60 p-3 text-xs text-brand-900 dark:border-brand-800/60 dark:bg-brand-950/40 dark:text-brand-100">
                    <p class="font-semibold">
                        {{ number_format($selectedAttendanceEmployees->count(), 0, ',', '.') }} pegawai dipilih
                        · {{ number_format($selectedWithPin, 0, ',', '.') }} memiliki PIN absensi
                    </p>
                    @if ($selectedAttendanceEmployees->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($selectedAttendanceEmployees->take(8) as $emp)
                                <span class="rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-brand-200/80 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700">
                                    {{ $emp->name }}@if ($emp->pin) ({{ $emp->pin }})@endif
                                </span>
                            @endforeach
                            @if ($selectedAttendanceEmployees->count() > 8)
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] font-semibold text-brand-800 dark:bg-brand-900/60 dark:text-brand-200">
                                    +{{ $selectedAttendanceEmployees->count() - 8 }} lainnya
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-4 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="panel-label" for="emp-att-from">Dari Tanggal</label>
                            <input id="emp-att-from" type="date" wire:model.live="attendanceExportFrom" class="panel-input">
                        </div>
                        <div>
                            <label class="panel-label" for="emp-att-to">Sampai Tanggal</label>
                            <input id="emp-att-to" type="date" wire:model.live="attendanceExportTo" class="panel-input">
                        </div>
                    </div>

                    <div>
                        <label class="panel-label">Mesin Absensi (Opsional)</label>
                        <x-panel.search-select
                            model="attendanceExportMachineId"
                            :options="$attendanceMachines"
                            :selected="$attendanceExportMachineId"
                            placeholder="Semua mesin"
                            empty-label="Semua mesin"
                            allow-empty
                            live
                        />
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" wire:click="closeAttendanceExportModal" class="panel-btn-secondary text-xs">Batal</button>
                    <a href="{{ route('attendance.summary.report', $attReportParams) }}" target="_blank" rel="noopener" class="panel-btn-secondary text-xs">Analisa (PDF)</a>
                    <a href="{{ route('attendance.logs.report.pdf', $attReportParams) }}" target="_blank" rel="noopener" class="panel-btn-soft text-xs">Rekap Log (PDF)</a>
                    <button type="button" wire:click="exportSelectedAttendanceExcel" class="panel-btn-primary text-xs">Export Excel</button>
                </div>
            </div>
        </div>
    @endif

    @if ($canImportEmployees)
        <livewire:panel.employees.family-import />
    @endif

    {{-- Interactive Toast Notification for Import & Account Provisioning --}}
    <div
        x-data="{
            toasts: [],
            push(detail) {
                const id = Date.now() + Math.random();
                const toast = {
                    id,
                    type: detail.type || 'success',
                    title: detail.title || 'Notifikasi',
                    message: detail.message || '',
                };
                this.toasts.push(toast);
                setTimeout(() => this.remove(id), 7000);
            },
            remove(id) {
                this.toasts = this.toasts.filter((t) => t.id !== id);
            },
        }"
        x-on:panel-toast.window="push($event.detail)"
        class="pointer-events-none fixed bottom-4 right-4 z-[90] flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0"
        aria-live="polite"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border p-4 shadow-xl"
                :class="toast.type === 'error'
                    ? 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/95 dark:text-rose-100'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/95 dark:text-emerald-100'"
            >
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold" x-text="toast.title"></p>
                    <p class="mt-0.5 text-xs opacity-90" x-text="toast.message"></p>
                </div>
                <button
                    type="button"
                    x-on:click="remove(toast.id)"
                    class="rounded-lg p-1 text-current opacity-60 transition hover:opacity-100"
                    aria-label="Tutup notifikasi"
                >
                    <x-panel.icon name="x" class="h-4 w-4" />
                </button>
            </div>
        </template>
    </div>
</div>
