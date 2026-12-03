<div class="space-y-5 sm:space-y-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-800 via-brand-700 to-sky-600 px-5 py-6 text-white shadow-lg shadow-brand-900/20 sm:px-7 sm:py-7">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-sky-300/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-200">Dashboard kepegawaian · {{ now()->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $greeting }}, {{ $user->name }}</h1>
                <p class="mt-1 text-sm text-blue-100">
                    @if ($employee)
                        {{ $employee->position?->name ?? 'Pegawai' }} · {{ $employee->department?->name ?? 'Perumdam Purbalingga' }}
                    @else
                        Ringkasan operasional kepegawaian
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ \App\Support\PanelContext::route('profile') }}" class="rounded-xl bg-white/12 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                    Profil Saya
                </a>
                <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-brand-700 shadow-sm transition hover:bg-blue-50">
                    Absensi Saya
                </a>
            </div>
        </div>
    </div>

    @if ($primaryStats !== [])
        <section>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Ringkasan hari ini</h2>
                    <p class="text-xs text-slate-500">Angka utama yang perlu dilihat lebih dulu.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                @foreach ($primaryStats as $stat)
                    <article class="panel-card relative overflow-hidden p-4 transition hover:shadow-md sm:p-5">
                        <div @class([
                            'absolute inset-x-0 top-0 h-1',
                            'bg-brand-500' => ($stat['tone'] ?? 'brand') === 'brand',
                            'bg-emerald-500' => ($stat['tone'] ?? 'brand') === 'emerald',
                            'bg-amber-500' => ($stat['tone'] ?? 'brand') === 'amber',
                            'bg-sky-500' => ($stat['tone'] ?? 'brand') === 'sky',
                        ])></div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ $stat['label'] }}</p>
                                <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
                                <p class="mt-1 text-[11px] leading-4 text-slate-400 sm:text-xs">{{ $stat['hint'] }}</p>
                            </div>
                            <div @class([
                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl sm:h-11 sm:w-11',
                                'bg-brand-50 text-brand-700' => ($stat['tone'] ?? 'brand') === 'brand',
                                'bg-emerald-50 text-emerald-700' => ($stat['tone'] ?? 'brand') === 'emerald',
                                'bg-amber-50 text-amber-700' => ($stat['tone'] ?? 'brand') === 'amber',
                                'bg-sky-50 text-sky-700' => ($stat['tone'] ?? 'brand') === 'sky',
                            ])>
                                <x-panel.icon :name="$stat['icon']" class="h-4 w-4 sm:h-5 sm:w-5" />
                            </div>
                        </div>

                        @if (array_key_exists('progress', $stat))
                            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div @class([
                                    'h-full rounded-full',
                                    'bg-brand-500' => ($stat['tone'] ?? 'brand') === 'brand',
                                    'bg-emerald-500' => ($stat['tone'] ?? 'brand') === 'emerald',
                                    'bg-amber-500' => ($stat['tone'] ?? 'brand') === 'amber',
                                    'bg-sky-500' => ($stat['tone'] ?? 'brand') === 'sky',
                                ]) style="width: {{ min(100, max(0, (float) $stat['progress'])) }}%"></div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($statusChart || $attendanceChart)
        <div @class(['grid gap-5 sm:gap-6 xl:grid-cols-2' => $statusChart && $attendanceChart])>
            @if ($statusChart)
                <section class="panel-card flex flex-col p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                <x-panel.icon name="chart-pie" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Komposisi Pegawai</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Status kepegawaian dan golongan tertinggi.</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold tabular-nums text-slate-600">{{ number_format($totalEmployees, 0, ',', '.') }} pegawai</span>
                    </div>

                    <div class="mt-5 rounded-2xl bg-slate-50/80 p-4 sm:p-5">
                        <x-panel.donut-figure :chart="$statusChart" />
                    </div>

                    @isset($dashboardLists['grades'])
                        <div class="mt-5 flex-1 border-t border-slate-100 pt-4">
                            <x-panel.dashboard-items
                                :title="$dashboardLists['grades']['title']"
                                :items="$dashboardLists['grades']['items']"
                                :empty="$dashboardLists['grades']['empty']"
                                :numbered="true"
                            />
                        </div>
                    @endisset
                </section>
            @endif

            @if ($attendanceChart)
                <section class="panel-card flex flex-col p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                <x-panel.icon name="clock" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Kehadiran Hari Ini</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($presentToday, 0, ',', '.') }} dari {{ number_format($totalEmployees, 0, ',', '.') }} pegawai sudah check-in.</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold tabular-nums text-emerald-700">{{ $totalEmployees > 0 ? round(($presentToday / $totalEmployees) * 100, 1) : 0 }}%</span>
                    </div>

                    <div class="mt-5 rounded-2xl bg-slate-50/80 p-4 sm:p-5">
                        <x-panel.donut-figure :chart="$attendanceChart" />
                    </div>

                    <div class="mt-5 flex-1 border-t border-slate-100 pt-4" x-data="{ rankTab: 'late' }">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Peringkat tahun ini</h3>
                            <div class="inline-flex rounded-full bg-slate-100 p-0.5">
                                <button type="button" x-on:click="rankTab = 'late'" x-bind:class="rankTab === 'late' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'" class="rounded-full px-3 py-1 text-[10px] font-semibold transition">
                                    Terlambat
                                </button>
                                <button type="button" x-on:click="rankTab = 'absent'" x-bind:class="rankTab === 'absent' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'" class="rounded-full px-3 py-1 text-[10px] font-semibold transition">
                                    Tidak berangkat
                                </button>
                            </div>
                        </div>

                        <div class="mt-1" x-show="rankTab === 'late'" x-cloak>
                            @isset($dashboardLists['late'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['late']['title']"
                                    :items="$dashboardLists['late']['items']"
                                    :empty="$dashboardLists['late']['empty']"
                                    :numbered="true"
                                />
                            @endisset
                        </div>

                        <div class="mt-1" x-show="rankTab === 'absent'" x-cloak>
                            @isset($dashboardLists['absent'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['absent']['title']"
                                    :items="$dashboardLists['absent']['items']"
                                    :empty="$dashboardLists['absent']['empty']"
                                    :numbered="true"
                                />
                            @endisset
                        </div>
                    </div>
                </section>
            @endif
        </div>
    @endif

    @if ($attendanceTrend)
        <section class="panel-card p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-panel.icon name="arrow-trending-up" class="h-4 w-4" />
                        </span>
                        <h2 class="text-sm font-bold text-slate-900">Tren Kehadiran Harian</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Jumlah pegawai unik yang check-in per hari.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($attendanceTrend['has_data'])
                        <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[11px] font-semibold tabular-nums text-slate-600">Rata-rata {{ number_format($attendanceTrend['average'], 1, ',', '.') }}/hari</span>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-[11px] font-semibold tabular-nums text-emerald-700">Puncak {{ number_format($attendanceTrend['peak'], 0, ',', '.') }}</span>
                    @endif
                    <div class="relative">
                        <select wire:model.live="attendanceTrendFilter" class="cursor-pointer appearance-none rounded-lg border border-slate-300 bg-white py-1.5 pl-3 text-xs font-semibold text-slate-700 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100" style="padding-right: 2.5rem;">
                            <option value="this_week">Minggu ini</option>
                            <option value="this_month">Bulan ini</option>
                            <option value="last_month">Bulan lalu</option>
                            <option value="this_year">Tahun ini</option>
                        </select>
                        <x-panel.icon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    </div>
                </div>
            </div>

            @if ($attendanceTrend['has_data'] && $attendanceTrend['days_with_data'] >= 2)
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
                        @if ($attendanceTrend['middle_label'] !== $attendanceTrend['first_label'] && $attendanceTrend['middle_label'] !== $attendanceTrend['last_label'])
                            <span class="hidden sm:inline">{{ $attendanceTrend['middle_label'] }}</span>
                        @endif
                        <span>{{ $attendanceTrend['last_label'] }}</span>
                    </div>
                </div>
            @elseif ($attendanceTrend['has_data'])
                <div class="mt-5 overflow-hidden rounded-2xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-white">
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
                            <x-panel.icon name="arrow-trending-up" class="h-6 w-6" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-900">Grafik tren mulai terkumpul</p>
                            <p class="mt-1 text-xs leading-5 text-slate-500">
                                Baru {{ $attendanceTrend['days_with_data'] }} hari memiliki catatan check-in pada periode ini, dengan puncak {{ number_format($attendanceTrend['peak'], 0, ',', '.') }} pegawai.
                                Grafik garis akan tampil otomatis setelah data beberapa hari terkumpul.
                            </p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-3xl font-bold tracking-tight text-brand-700">{{ number_format($attendanceTrend['peak'], 0, ',', '.') }}</p>
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Puncak / hari</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-5 flex h-44 items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">
                    Belum ada data kehadiran pada periode ini.
                </div>
            @endif
        </section>
    @endif

    @if ($dashboardLists !== [])
        <section>
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-900">Pemantauan &amp; agenda</h2>
                <p class="text-xs text-slate-500">Karier, kontrak, izin, dan momen penting pegawai.</p>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                @if (isset($dashboardLists['increases']) || isset($dashboardLists['promotions']))
                    <section class="panel-card flex h-full flex-col p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                                <x-panel.icon name="arrow-trending-up" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Kenaikan &amp; Karier</h2>
                                <p class="mt-0.5 text-xs text-slate-500">KGB dan kenaikan golongan tahun ini.</p>
                            </div>
                        </div>

                        <div class="mt-4 grid flex-1 gap-5 sm:grid-cols-2">
                            @isset($dashboardLists['increases'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['increases']['title']"
                                    :items="$dashboardLists['increases']['items']"
                                    :empty="$dashboardLists['increases']['empty']"
                                />
                            @endisset

                            @isset($dashboardLists['promotions'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['promotions']['title']"
                                    :items="$dashboardLists['promotions']['items']"
                                    :empty="$dashboardLists['promotions']['empty']"
                                />
                            @endisset
                        </div>
                    </section>
                @endif

                @isset($dashboardLists['contracts'])
                    <section class="panel-card flex h-full flex-col p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                                <x-panel.icon name="document-text" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Kontrak Kerja</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($expiringContracts, 0, ',', '.') }} berakhir ≤ 30 hari · {{ number_format($contractRenewalCount, 0, ',', '.') }} jadwal tahun ini.</p>
                            </div>
                        </div>

                        <div class="mt-4 flex-1">
                            <x-panel.dashboard-items
                                :title="$dashboardLists['contracts']['title']"
                                :items="$dashboardLists['contracts']['items']"
                                :empty="$dashboardLists['contracts']['empty']"
                            />
                        </div>
                    </section>
                @endisset

                @isset($dashboardLists['leave'])
                    <section class="panel-card flex h-full flex-col p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                <x-panel.icon name="calendar" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Izin &amp; Cuti</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($pendingPermissionCount, 0, ',', '.') }} menunggu · {{ number_format($currentLeaveCount, 0, ',', '.') }} sedang izin/cuti.</p>
                            </div>
                        </div>

                        <div class="mt-4 flex-1 space-y-5">
                            <x-panel.dashboard-items
                                :title="$dashboardLists['leave']['title']"
                                :items="$dashboardLists['leave']['items']"
                                :empty="$dashboardLists['leave']['empty']"
                            />

                            <x-panel.dashboard-items
                                title="Menunggu Persetujuan"
                                :items="$pendingPermissionItems"
                                empty="Tidak ada pengajuan izin yang menunggu."
                            />
                        </div>
                    </section>
                @endisset

                @if (isset($dashboardLists['birthdays']) || isset($dashboardLists['retirements']))
                    <section class="panel-card flex h-full flex-col p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                                <x-panel.icon name="gift" class="h-4 w-4" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Agenda Pegawai</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Ulang tahun bulan ini dan rencana pensiun tahun ini.</p>
                            </div>
                        </div>

                        <div class="mt-4 grid flex-1 gap-5 sm:grid-cols-2">
                            @isset($dashboardLists['birthdays'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['birthdays']['title']"
                                    :items="$dashboardLists['birthdays']['items']"
                                    :empty="$dashboardLists['birthdays']['empty']"
                                />
                            @endisset

                            @isset($dashboardLists['retirements'])
                                <x-panel.dashboard-items
                                    :title="$dashboardLists['retirements']['title']"
                                    :items="$dashboardLists['retirements']['items']"
                                    :empty="$dashboardLists['retirements']['empty']"
                                />
                            @endisset
                        </div>
                    </section>
                @endif
            </div>
        </section>
    @endif
</div>
