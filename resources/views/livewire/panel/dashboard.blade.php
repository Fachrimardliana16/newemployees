<div class="space-y-5 sm:space-y-6">
    <div class="flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-brand-700 to-brand-600 px-5 py-5 text-white shadow-lg shadow-brand-700/20 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-6">
        <div>
            <p class="text-sm font-medium text-blue-100">{{ $greeting }},</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight sm:text-2xl">{{ $user->name }}</h1>
            <p class="mt-1 text-sm text-blue-100">
                @if ($employee)
                    {{ $employee->position?->name ?? 'Pegawai' }} · {{ $employee->department?->name ?? 'Perumdam Purbalingga' }}
                @else
                    Ringkasan panel kepegawaian Anda
                @endif
            </p>
        </div>
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            <a href="{{ \App\Support\PanelContext::route('profile') }}" class="rounded-xl bg-white/15 px-4 py-2.5 text-center text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/25">
                Profil Saya
            </a>
            @if ($isAdminPanel)
                <a href="{{ \App\Support\PanelContext::route('users.index') }}" class="rounded-xl bg-white px-4 py-2.5 text-center text-sm font-semibold text-brand-700 shadow-sm transition hover:bg-blue-50">
                    Kelola Pengguna
                </a>
            @else
                <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="rounded-xl bg-white px-4 py-2.5 text-center text-sm font-semibold text-brand-700 shadow-sm transition hover:bg-blue-50">
                    Absensi Saya
                </a>
            @endif
        </div>
    </div>

    @if ($cards !== [])
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            @foreach ($cards as $card)
                <div class="panel-card p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ $card['label'] }}</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-3xl">{{ $card['value'] }}</p>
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
