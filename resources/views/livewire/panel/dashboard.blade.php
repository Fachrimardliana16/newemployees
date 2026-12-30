<div class="space-y-5 sm:space-y-6">
    @php
        $checkInToday = $employee ? $ownAttendanceToday->first(fn ($row) => str_ends_with((string) $row->state, '_in')) : null;
        $checkOutToday = $employee ? $ownAttendanceToday->first(fn ($row) => str_ends_with((string) $row->state, '_out')) : null;
        $isUserPanel = \App\Support\PanelContext::key() === 'user';
    @endphp

    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 px-5 py-5 text-white shadow-lg shadow-brand-900/20 sm:px-7 sm:py-6"
        x-data="{
            clock: '',
            timer: null,
            tick() {
                try {
                    const fmt = new Intl.DateTimeFormat('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                        timeZone: 'Asia/Jakarta'
                    });
                    this.clock = fmt.format(new Date()).replace(/\./g, ':') + ' WIB';
                } catch (e) {
                    this.clock = new Date().toTimeString().slice(0, 8) + ' WIB';
                }
            },
            init() {
                this.tick();
                this.timer = setInterval(() => this.tick(), 1000);
            },
            destroy() {
                if (this.timer) { clearInterval(this.timer); this.timer = null; }
            }
        }"
    >
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-sky-300/15 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-200">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight sm:text-3xl">{{ $greeting }}, {{ $user->name }}</h1>
                <p class="mt-1 text-sm text-blue-100">
                    @if ($employee)
                        {{ $employee->position?->name ?? 'Pegawai' }} · {{ $employee->department?->name ?? 'Perumda Air Minum Tirta Perwira' }}
                    @else
                        Ringkasan panel kepegawaian Anda
                    @endif
                </p>

                @if ($isUserPanel && $employee)
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                        @if ($checkInToday && $checkOutToday)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1 font-semibold text-emerald-100 ring-1 ring-emerald-300/40">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                Presensi lengkap · {{ $checkInToday->attendance_time?->format('H:i') }} – {{ $checkOutToday->attendance_time?->format('H:i') }}
                            </span>
                        @elseif ($checkInToday)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-400/20 px-3 py-1 font-semibold text-sky-100 ring-1 ring-sky-300/40">
                                <span class="h-1.5 w-1.5 rounded-full bg-sky-300"></span>
                                Sudah absen masuk pukul {{ $checkInToday->attendance_time?->format('H:i') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1 font-semibold text-amber-100 ring-1 ring-amber-300/40">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                                Belum absen masuk hari ini
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center lg:flex-col lg:items-end">
                <p class="font-mono text-xl font-bold tracking-tight text-white tabular-nums sm:text-2xl" x-text="clock">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</p>
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    @if ($isAdminPanel)
                        <a href="{{ \App\Support\PanelContext::route('profile') }}" class="panel-btn-ghost-on-dark">
                            Profil Saya
                        </a>
                        <a href="{{ \App\Support\PanelContext::route('users.index') }}" class="panel-btn-on-dark">
                            Kelola Pengguna
                        </a>
                    @elseif ($employee)
                        <a href="{{ \App\Support\PanelContext::route('attendance.record') }}" class="panel-btn-on-dark">
                            <x-panel.icon name="camera" class="h-4 w-4" />
                            Rekam Kehadiran
                        </a>
                        <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="panel-btn-ghost-on-dark">
                            Absensi Saya
                        </a>
                    @else
                        <a href="{{ \App\Support\PanelContext::route('profile') }}" class="panel-btn-on-dark">
                            Profil Saya
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($isUserPanel && is_array($monthlyStats))
        <section>
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-900">Statistik Kehadiran Bulan Ini</h2>
                <p class="text-xs text-slate-500">{{ now()->translatedFormat('F Y') }} · {{ $monthlyStats['work_days'] ?? 0 }} hari kerja berjalan</p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <article class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Hadir</p>
                            <p class="mt-1.5 text-2xl font-extrabold text-slate-900 tabular-nums sm:text-3xl">{{ number_format((int) ($monthlyStats['presence'] ?? 0), 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-400">Hari bulan ini</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-panel.icon name="check" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Terlambat</p>
                            <p class="mt-1.5 text-2xl font-extrabold text-slate-900 tabular-nums sm:text-3xl">{{ number_format((int) ($monthlyStats['late'] ?? 0), 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-400">Kali tercatat</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <x-panel.icon name="clock" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Izin / Cuti</p>
                            <p class="mt-1.5 text-2xl font-extrabold text-slate-900 tabular-nums sm:text-3xl">{{ number_format((int) ($monthlyStats['permit'] ?? 0), 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-400">Hari disetujui</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                            <x-panel.icon name="calendar" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Alpa</p>
                            <p class="mt-1.5 text-2xl font-extrabold text-slate-900 tabular-nums sm:text-3xl">{{ number_format((int) ($monthlyStats['absence'] ?? 0), 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-400">Hari tanpa keterangan</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                            <x-panel.icon name="x" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </div>
        </section>
    @endif

    @if ($isUserPanel && $employee)
        <section>
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-900">Menu Cepat</h2>
                <p class="text-xs text-slate-500">Akses layanan mandiri kepegawaian dalam satu ketukan.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @php
                    $quickLinks = [
                        ['label' => 'Rekam Kehadiran', 'icon' => 'camera', 'url' => \App\Support\PanelContext::route('attendance.record'), 'tone' => 'bg-brand-50 text-brand-700'],
                        ['label' => 'Izin & Cuti', 'icon' => 'calendar', 'url' => \App\Support\PanelContext::route('permissions.index'), 'tone' => 'bg-sky-50 text-sky-700'],
                        ['label' => 'Laporan Harian', 'icon' => 'clipboard', 'url' => \App\Support\PanelContext::route('personal.index', ['module' => 'laporan-harian']), 'tone' => 'bg-emerald-50 text-emerald-700'],
                        ['label' => 'Dokumen', 'icon' => 'folder-open', 'url' => \App\Support\PanelContext::route('documents.index'), 'tone' => 'bg-brand-50 text-brand-700'],
                        ['label' => 'Data Keluarga', 'icon' => 'users', 'url' => \App\Support\PanelContext::route('personal.index', ['module' => 'keluarga']), 'tone' => 'bg-sky-50 text-sky-700'],
                        ['label' => 'Pelatihan', 'icon' => 'academic-cap', 'url' => \App\Support\PanelContext::route('personal.index', ['module' => 'pelatihan']), 'tone' => 'bg-emerald-50 text-emerald-700'],
                        ['label' => 'Surat Resmi', 'icon' => 'document-text', 'url' => \App\Support\PanelContext::route('letters.index', ['type' => 'tugas']), 'tone' => 'bg-amber-50 text-amber-700'],
                        ['label' => 'Pensiun / Resign', 'icon' => 'user-minus', 'url' => \App\Support\PanelContext::route('personal.index', ['module' => 'pensiun']), 'tone' => 'bg-rose-50 text-rose-700'],
                    ];
                @endphp
                @foreach ($quickLinks as $item)
                    <a href="{{ $item['url'] }}" class="panel-card flex items-center gap-3 p-3.5 transition hover:border-brand-200 hover:bg-brand-50/40 sm:p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $item['tone'] }}">
                            <x-panel.icon :name="$item['icon']" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0 text-xs font-semibold leading-snug text-slate-800 sm:text-[13px]">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($cards !== [])
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            @foreach ($cards as $card)
                <div class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ $card['label'] }}</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums sm:mt-2 sm:text-3xl">{{ $card['value'] }}</p>
                            <p class="mt-1 text-[11px] text-slate-400 sm:text-xs">{{ $card['hint'] }}</p>
                        </div>
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 sm:h-11 sm:w-11">
                            <x-panel.icon :name="$card['icon']" class="h-4 w-4 sm:h-5 sm:w-5" />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($isEmployeePanel && $employeeStats !== [])
        <section>
            <div class="mb-3 flex items-end justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Ringkasan operasional</h2>
                    <p class="text-xs text-slate-500">Indikator utama kepegawaian dan rekrutmen.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                @foreach ($employeeStats as $stat)
                    <div class="panel-card p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ $stat['label'] }}</p>
                                <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-3xl">{{ $stat['value'] }}</p>
                                <p class="mt-1 text-[11px] text-slate-400 sm:text-xs">{{ $stat['hint'] }}</p>
                            </div>
                            <div @class([
                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl sm:h-11 sm:w-11',
                                'bg-sky-50 text-sky-700' => ($stat['tone'] ?? 'brand') === 'sky',
                                'bg-amber-50 text-amber-700' => ($stat['tone'] ?? 'brand') === 'amber',
                                'bg-emerald-50 text-emerald-700' => ($stat['tone'] ?? 'brand') === 'emerald',
                                'bg-rose-50 text-rose-700' => ($stat['tone'] ?? 'brand') === 'rose',
                                'bg-brand-50 text-brand-700' => ($stat['tone'] ?? 'brand') === 'brand',
                            ])>
                                <x-panel.icon :name="$stat['icon']" class="h-4 w-4 sm:h-5 sm:w-5" />
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($isEmployeePanel && ($statusChart || $attendanceChart))
        <div class="grid gap-5 sm:gap-6 xl:grid-cols-2">
            @if ($statusChart)
                <x-panel.donut-chart :title="$statusChart['title']" :chart="$statusChart" empty="Belum ada data status pegawai." />
            @endif
            @if ($attendanceChart)
                <x-panel.donut-chart :title="$attendanceChart['title']" :chart="$attendanceChart" empty="Belum ada catatan kehadiran hari ini." />
            @endif
        </div>
    @endif

    @if ($isEmployeePanel && $attendanceTrend)
        <section class="panel-card p-5 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ $attendanceTrend['title'] }}</h2>
                    <p class="mt-1 text-xs text-slate-500">Jumlah pegawai yang check-in per hari.</p>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                    Periode
                    <select wire:model.live="attendanceTrendFilter" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                        <option value="this_week">Minggu ini</option>
                        <option value="this_month">Bulan ini</option>
                        <option value="last_month">Bulan lalu</option>
                        <option value="this_year">Tahun ini</option>
                    </select>
                </label>
            </div>

            @if ($attendanceTrend['has_data'])
                <div class="mt-5">
                    <div class="flex justify-between text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                        <span>Maks. {{ number_format($attendanceTrend['max'], 0, ',', '.') }} pegawai</span>
                        <span>0</span>
                    </div>
                    <svg viewBox="0 0 640 220" class="mt-1 h-56 w-full overflow-visible" role="img" aria-label="Tren kehadiran harian">
                        <defs>
                            <linearGradient id="attendanceTrendFill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#2563eb" stop-opacity="0.22" />
                                <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>

                        @foreach ([24, 81.33, 138.67, 196] as $y)
                            <line x1="28" x2="612" y1="{{ $y }}" y2="{{ $y }}" stroke="#e2e8f0" stroke-width="1" />
                        @endforeach

                        <path d="{{ $attendanceTrend['area_path'] }}" fill="url(#attendanceTrendFill)" />
                        <polyline points="{{ $attendanceTrend['point_string'] }}" fill="none" stroke="#2563eb" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />

                        @if ($attendanceTrend['count'] <= 60)
                            @foreach ($attendanceTrend['points'] as $point)
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3" fill="#2563eb" stroke="#ffffff" stroke-width="1.5">
                                    <title>{{ number_format($point['value'], 0, ',', '.') }} pegawai</title>
                                </circle>
                            @endforeach
                        @endif
                    </svg>

                    <div class="mt-2 flex justify-between text-[10px] font-medium text-slate-400">
                        <span>{{ $attendanceTrend['first_label'] }}</span>
                        <span class="hidden sm:inline">{{ $attendanceTrend['middle_label'] }}</span>
                        <span>{{ $attendanceTrend['last_label'] }}</span>
                    </div>
                </div>
            @else
                <div class="mt-5 flex h-44 items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">
                    Belum ada data kehadiran pada periode ini.
                </div>
            @endif
        </section>
    @endif

    @if ($isEmployeePanel && $dashboardLists !== [])
        <section>
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-900">Daftar pemantauan</h2>
                <p class="text-xs text-slate-500">Ringkasan pegawai, karier, kontrak, kehadiran, dan cuti.</p>
            </div>

            <div class="grid items-start gap-5 sm:gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($dashboardLists as $list)
                    <x-panel.dashboard-list
                        :title="$list['title']"
                        :subtitle="$list['subtitle']"
                        :icon="$list['icon']"
                        :items="$list['items']"
                        :empty="$list['empty']"
                    />
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid gap-5 sm:gap-6 xl:grid-cols-3">
        <section class="panel-card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ $isAdminPanel ? 'Aktivitas admin terbaru' : 'Pengajuan izin terbaru' }}</h2>
                    <p class="text-xs text-slate-500">{{ $isAdminPanel ? 'Perubahan data dan aksi pengguna' : 'Status pengajuan terakhir' }}</p>
                </div>
                <a href="{{ \App\Support\PanelContext::route($isAdminPanel ? 'logs.index' : 'permissions.index', $isAdminPanel ? ['type' => 'activity'] : []) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Lihat semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @if ($isAdminPanel)
                    @forelse ($recentActivities as $activity)
                        <div class="flex items-center gap-3 px-5 py-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">
                                {{ \App\Support\PanelFormat::initial($activity->causer?->name ?? 'S') }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $activity->description }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $activity->causer?->name ?? 'Sistem' }} · {{ $activity->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-10 text-center text-sm text-slate-400">Belum ada aktivitas.</p>
                    @endforelse
                @else
                @forelse ($recentPermissions as $permission)
                    <div class="flex items-center gap-3 px-5 py-4">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">
                            {{ \App\Support\PanelFormat::initial($permission->employee?->name) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $permission->employee?->name ?? '—' }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $permission->permission?->name ?? 'Izin' }} ·
                                {{ $permission->start_permission_date?->translatedFormat('d M') }} – {{ $permission->end_permission_date?->translatedFormat('d M Y') }}
                            </p>
                        </div>
                        <x-panel.status-badge :status="$permission->approval_status" />
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-400">Belum ada pengajuan izin.</p>
                @endforelse
                @endif
            </div>
        </section>

        @if (! $isAdminPanel)
        <section class="panel-card">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Kehadiran hari ini</h2>
                <p class="text-xs text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>

            @if ($employee)
                <div class="space-y-3 px-5 py-5">
                    @php
                        $checkIn = $ownAttendanceToday->first(fn ($row) => str_ends_with((string) $row->state, '_in'));
                        $checkOut = $ownAttendanceToday->first(fn ($row) => str_ends_with((string) $row->state, '_out'));
                    @endphp
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                        <span class="text-sm text-slate-600">Masuk</span>
                        <span class="text-sm font-bold text-slate-900">{{ $checkIn?->attendance_time?->format('H:i') ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                        <span class="text-sm text-slate-600">Keluar</span>
                        <span class="text-sm font-bold text-slate-900">{{ $checkOut?->attendance_time?->format('H:i') ?? '—' }}</span>
                    </div>
                    <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="panel-btn-secondary w-full">Riwayat lengkap</a>
                </div>
            @else
                <p class="px-5 py-10 text-center text-sm text-slate-400">Akun ini belum terhubung ke data pegawai.</p>
            @endif
        </section>
        @endif
    </div>

    @if ($todayAttendance->isNotEmpty())
        <section class="panel-card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas absensi terbaru</h2>
                <a href="{{ \App\Support\PanelContext::route('attendance.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Buka absensi</a>
            </div>
            <div class="divide-y divide-slate-100 lg:hidden">
                @foreach ($todayAttendance as $record)
                    <div class="flex items-center gap-3 px-4 py-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">
                            {{ \App\Support\PanelFormat::initial($record->employee_name) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $record->employee_name }}</p>
                            <p class="text-xs text-slate-500">{{ $record->attendance_time?->format('H:i') }} · {{ \App\Support\PanelFormat::attendanceState($record->state) }}</p>
                        </div>
                        <x-panel.status-badge type="attendance" :status="$record->attendance_status" />
                    </div>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="panel-table w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Pegawai</th>
                            <th class="px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($todayAttendance as $record)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $record->employee_name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $record->attendance_time?->format('H:i') }} · {{ \App\Support\PanelFormat::attendanceState($record->state) }}</td>
                                <td class="px-5 py-3"><x-panel.status-badge type="attendance" :status="$record->attendance_status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
