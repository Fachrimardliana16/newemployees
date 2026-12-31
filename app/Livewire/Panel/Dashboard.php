<?php

namespace App\Livewire\Panel;

use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeePayroll;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePermission;
use App\Models\EmployeePromotion;
use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\AttendanceService;
use App\Support\AppCache;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

#[Layout('layouts.panel')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $attendanceTrendFilter = 'this_month';

    public function setAttendanceTrendFilter(string $filter): void
    {
        if (in_array($filter, ['this_week', 'this_month', 'last_month', 'this_year'], true)) {
            $this->attendanceTrendFilter = $filter;
        }
    }

    public function render()
    {
        $user = Auth::user();
        $employee = EmployeeResolver::for($user);

        // Dashboard content follows the panel being viewed. Capability checks
        // (PanelContext::isStaff) are for authorisation, not for deciding
        // which panel-specific data to render.
        $isStaffPanel = in_array(PanelContext::key(), ['admin', 'employee'], true);
        $isEmployeePanel = PanelContext::key() === 'employee';
        $isStaff = $isStaffPanel;
        $isAdminPanel = PanelContext::key() === 'admin';
        $isSuperadmin = $user->hasRole('superadmin');

        $canSeeEmployees = $isStaffPanel && PanelContext::allows($user, 'view_any_employee');
        $canSeePermissions = $isStaffPanel && PanelContext::allows($user, 'view_any_employee_permission', 'view_employee_permission');
        $canSeeAttendance = $isStaffPanel && PanelContext::allows($user, 'view_any_employee_attendance_record', 'view_employee_attendance_record');
        $canSeeJobApplications = $isEmployeePanel && PanelContext::allows($user, 'view_any_job_application');
        $canSeeInterviews = $isEmployeePanel && PanelContext::allows($user, 'view_any_interview_process');
        $canSeeAgreements = $isEmployeePanel && PanelContext::allows($user, 'view_any_employee_agreement', 'view_employee_agreement');

        $startOfDay = Carbon::today();
        $endOfDay = Carbon::tomorrow();
        $dashVersion = AppCache::dashboardVersion();
        $todayKey = $startOfDay->toDateString();

        $primaryStats = [];
        $cards = [];
        $totalEmployees = 0;
        $activeEmployees = 0;
        $expiringContracts = 0;
        $presentToday = 0;
        $newApplications = 0;
        $scheduledInterviews = 0;
        $pendingPermissionCount = 0;
        $currentLeaveCount = 0;
        $contractRenewalCount = 0;
        $statusChart = null;
        $attendanceChart = null;
        $attendanceTrend = null;

        if ($isEmployeePanel) {
            $kpiSig = md5(json_encode([
                $canSeeEmployees,
                $canSeeAgreements,
                $canSeeAttendance,
                $canSeeJobApplications,
                $canSeeInterviews,
                $canSeePermissions,
                $canSeePermissions ? null : $employee?->id,
            ]));

            $kpiData = Cache::remember(
                "dash:emp:kpis:v{$dashVersion}:{$todayKey}:{$kpiSig}",
                now()->addSeconds(90),
                function () use (
                    $canSeeEmployees,
                    $canSeeAgreements,
                    $canSeeAttendance,
                    $canSeeJobApplications,
                    $canSeeInterviews,
                    $canSeePermissions,
                    $employee,
                    $startOfDay,
                    $endOfDay,
                ): array {
                    $totalEmployees = Employee::count();
                    $activeEmployees = $canSeeEmployees ? Employee::query()
                        ->whereNotNull('employment_status_id')
                        ->whereHas('employmentStatus', fn ($query) => $query->where('name', '!=', 'Pensiun'))
                        ->count() : 0;

                    $expiringContracts = $canSeeAgreements ? Employee::query()
                        ->whereNotNull('agreement_date_end')
                        ->whereBetween('agreement_date_end', [$startOfDay->copy(), $startOfDay->copy()->endOfDay()->addDays(30)])
                        ->count() : 0;

                    $presentToday = $canSeeAttendance ? EmployeeAttendanceRecord::query()
                        ->where('attendance_time', '>=', $startOfDay)
                        ->where('attendance_time', '<', $endOfDay)
                        ->where('state', 'check_in')
                        ->distinct('pin')
                        ->count('pin') : 0;

                    $newApplications = $canSeeJobApplications
                        ? JobApplication::where('created_at', '>=', now()->startOfMonth())->count()
                        : 0;

                    $monthStart = now()->startOfMonth()->toDateString();
                    $monthEnd = now()->endOfMonth()->toDateString();
                    $todayStr = today()->toDateString();
                    $yearStart = now()->startOfYear()->toDateString();
                    $yearEnd = now()->endOfYear()->toDateString();

                    $scheduledInterviews = $canSeeInterviews
                        ? InterviewProcess::whereBetween('interview_date', [$monthStart, $monthEnd])->count()
                        : 0;

                    $pendingPermissionCount = $canSeePermissions
                        ? EmployeePermission::where('approval_status', 'pending')->count()
                        : ($employee ? EmployeePermission::where('employee_id', $employee->id)->where('approval_status', 'pending')->count() : 0);

                    $currentLeaveCount = $canSeePermissions ? EmployeePermission::query()
                        ->where('approval_status', 'approved')
                        ->where('start_permission_date', '<=', $todayStr)
                        ->where('end_permission_date', '>=', $todayStr)
                        ->count() : 0;

                    $contractRenewalCount = $canSeeAgreements ? Employee::query()
                        ->whereNotNull('agreement_date_end')
                        ->whereBetween('agreement_date_end', [$yearStart, $yearEnd])
                        ->count() : 0;

                    $statusRows = $canSeeEmployees
                        ? Employee::query()
                            ->leftJoin('master_employee_status_employments as statuses', 'employees.employment_status_id', '=', 'statuses.id')
                            ->select('statuses.name', DB::raw('count(*) as total'))
                            ->groupBy('statuses.name')
                            ->orderByDesc('total')
                            ->pluck('total', 'name')
                            ->all()
                        : [];

                    return compact(
                        'totalEmployees',
                        'activeEmployees',
                        'expiringContracts',
                        'presentToday',
                        'newApplications',
                        'scheduledInterviews',
                        'pendingPermissionCount',
                        'currentLeaveCount',
                        'contractRenewalCount',
                        'statusRows',
                    );
                },
            );

            $totalEmployees = $kpiData['totalEmployees'];
            $activeEmployees = $kpiData['activeEmployees'];
            $expiringContracts = $kpiData['expiringContracts'];
            $presentToday = $kpiData['presentToday'];
            $newApplications = $kpiData['newApplications'];
            $scheduledInterviews = $kpiData['scheduledInterviews'];
            $pendingPermissionCount = $kpiData['pendingPermissionCount'];
            $currentLeaveCount = $kpiData['currentLeaveCount'];
            $contractRenewalCount = $kpiData['contractRenewalCount'];
            $statusRows = $kpiData['statusRows'];

            if ($canSeeEmployees) {
                $hints = [number_format($activeEmployees, 0, ',', '.').' pegawai aktif'];

                if ($canSeeAgreements) {
                    $hints[] = number_format($expiringContracts, 0, ',', '.').' kontrak ≤ 30 hari';
                }

                $primaryStats[] = [
                    'label' => 'Pegawai',
                    'value' => number_format($totalEmployees, 0, ',', '.'),
                    'hint' => implode(' · ', $hints),
                    'icon' => 'users',
                    'tone' => 'brand',
                    'progress' => $totalEmployees > 0 ? round(($activeEmployees / $totalEmployees) * 100, 1) : 0,
                ];
            }

            if ($canSeeAttendance) {
                $presentPercent = $totalEmployees > 0 ? round(($presentToday / $totalEmployees) * 100, 1) : 0;

                $primaryStats[] = [
                    'label' => 'Check-in hari ini',
                    'value' => number_format($presentToday, 0, ',', '.'),
                    'hint' => 'dari '.number_format($totalEmployees, 0, ',', '.').' pegawai · '.$presentPercent.'%',
                    'icon' => 'clock',
                    'tone' => 'emerald',
                    'progress' => $presentPercent,
                ];
            }

            if ($canSeePermissions || $employee) {
                $primaryStats[] = [
                    'label' => 'Izin menunggu',
                    'value' => number_format($pendingPermissionCount, 0, ',', '.'),
                    'hint' => $canSeePermissions
                        ? number_format($currentLeaveCount, 0, ',', '.').' sedang izin/cuti'
                        : 'Pengajuan Anda',
                    'icon' => 'calendar',
                    'tone' => 'amber',
                ];
            }

            if ($canSeeJobApplications || $canSeeInterviews) {
                $primaryStats[] = [
                    'label' => 'Rekrutmen',
                    'value' => number_format($canSeeJobApplications ? $newApplications : $scheduledInterviews, 0, ',', '.'),
                    'hint' => $canSeeJobApplications && $canSeeInterviews
                        ? number_format($scheduledInterviews, 0, ',', '.').' interview terjadwal'
                        : ($canSeeJobApplications ? 'Lamaran bulan ini' : 'Interview bulan ini'),
                    'icon' => 'chat-bubble-left-right',
                    'tone' => 'sky',
                ];
            }
        } else {
            if ($isAdminPanel && $isSuperadmin) {
                $cards = Cache::remember(
                    "dash:admin:cards:v{$dashVersion}:{$todayKey}",
                    now()->addSeconds(60),
                    fn (): array => [
                        ['label' => 'Total pengguna', 'value' => number_format(User::count(), 0, ',', '.'), 'hint' => User::where('is_verified', true)->count().' terverifikasi', 'icon' => 'users'],
                        ['label' => 'Total peran', 'value' => number_format(Role::count(), 0, ',', '.'), 'hint' => 'Role dan hak akses panel', 'icon' => 'shield-check'],
                        ['label' => 'Aktivitas hari ini', 'value' => number_format(Activity::where('created_at', '>=', $startOfDay)->where('created_at', '<', $endOfDay)->count(), 0, ',', '.'), 'hint' => 'Perubahan data tercatat', 'icon' => 'clipboard'],
                    ],
                );
            } elseif ($canSeeEmployees) {
                $cards[] = [
                    'label' => 'Total pegawai',
                    'value' => number_format(Employee::count(), 0, ',', '.'),
                    'hint' => Employee::where('created_at', '>=', now()->startOfMonth())->count().' bergabung bulan ini',
                    'icon' => 'users',
                ];
            }

            if (! $isAdminPanel && $canSeeAttendance) {
                $cards[] = [
                    'label' => 'Kehadiran hari ini',
                    'value' => number_format(EmployeeAttendanceRecord::where('attendance_time', '>=', $startOfDay)->where('attendance_time', '<', $endOfDay)->where('state', 'check_in')->distinct('pin')->count('pin'), 0, ',', '.'),
                    'hint' => 'Pegawai sudah check-in',
                    'icon' => 'clock',
                ];
            }

            if (! $isAdminPanel && $canSeePermissions) {
                $cards[] = [
                    'label' => 'Izin menunggu',
                    'value' => number_format(EmployeePermission::where('approval_status', 'pending')->count(), 0, ',', '.'),
                    'hint' => 'Perlu persetujuan',
                    'icon' => 'calendar',
                ];
            } elseif (! $isAdminPanel && $employee) {
                $cards[] = [
                    'label' => 'Izin menunggu',
                    'value' => number_format(EmployeePermission::where('employee_id', $employee->id)->where('approval_status', 'pending')->count(), 0, ',', '.'),
                    'hint' => 'Pengajuan Anda',
                    'icon' => 'calendar',
                ];
            }
        }

        if ($isEmployeePanel) {
            if ($canSeeEmployees) {
                $colors = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16', '#f97316'];
                $segments = [];
                $index = 0;

                foreach ($statusRows as $label => $value) {
                    $segments[] = [
                        'label' => $label ?: 'Belum diisi',
                        'value' => (int) $value,
                        'color' => $colors[$index % count($colors)],
                    ];
                    $index++;
                }

                $statusChart = $this->buildDonut('Status Kepegawaian', $segments);
            }

            if ($canSeeAttendance) {
                $attendanceChart = $this->buildDonut('Kehadiran Pegawai Hari Ini', [
                    ['label' => 'Sudah check-in', 'value' => $presentToday, 'color' => '#10b981'],
                    ['label' => 'Belum check-in', 'value' => max(0, $totalEmployees - $presentToday), 'color' => '#f43f5e'],
                ]);

                $attendanceTrend = Cache::remember(
                    "dash:emp:trend:v{$dashVersion}:{$todayKey}:{$this->attendanceTrendFilter}",
                    now()->addSeconds(90),
                    fn (): array => $this->buildAttendanceTrend($this->attendanceTrendFilter),
                );
            }
        }

        $dashboardLists = [];
        if ($isEmployeePanel) {
            $listPermSig = md5(json_encode([
                PanelContext::allows($user, 'view_any_employee'),
                PanelContext::allows($user, 'view_any_employee_periodic_salary_increase'),
                PanelContext::allows($user, 'view_any_employee_promotion'),
                PanelContext::allows($user, 'view_any_employee_attendance_record'),
                PanelContext::allows($user, 'view_any_employee_payroll'),
                PanelContext::allows($user, 'view_any_employee_agreement'),
                PanelContext::allows($user, 'view_any_employee_permission'),
            ]));
            $year = (int) now()->year;
            $dashboardLists = Cache::remember(
                "dash:emp:lists:v{$dashVersion}:{$todayKey}:{$year}:{$listPermSig}",
                now()->addSeconds(120),
                fn (): array => $this->buildDashboardLists($user, $year),
            );
        }

        $ownAttendanceToday = $employee
            ? EmployeeAttendanceRecord::where('pin', $employee->attendancePin())
                ->where('attendance_time', '>=', $startOfDay)
                ->where('attendance_time', '<', $endOfDay)
                ->orderBy('attendance_time')
                ->get()
            : collect();

        $recentActivities = $isAdminPanel && $isSuperadmin
            ? Activity::query()->with('causer')->latest()->limit(5)->get()
            : collect();

        $recentPermissions = EmployeePermission::query()
            ->with(['employee:id,name', 'permission:id,name'])
            ->when(! $canSeePermissions && $employee, fn ($query) => $query->where('employee_id', $employee->id))
            ->when(! $canSeePermissions && ! $employee, fn ($query) => $query->whereRaw('1 = 0'))
            ->latest()
            ->limit(5)
            ->get();

        $pendingPermissionItems = $canSeePermissions
            ? Cache::remember(
                "dash:pending_perms:v{$dashVersion}:{$todayKey}",
                now()->addSeconds(60),
                fn (): array => EmployeePermission::query()
                    ->with(['employee:id,name', 'permission:id,name'])
                    ->where('approval_status', 'pending')
                    ->latest()
                    ->limit(4)
                    ->get()
                    ->map(fn (EmployeePermission $permission): array => [
                        'title' => $permission->employee?->name ?? '—',
                        'meta' => $permission->permission?->name ?? 'Izin',
                        'value' => $permission->created_at?->translatedFormat('d M') ?? '—',
                    ])
                    ->all(),
            )
            : [];

        $todayAttendance = ! $isAdminPanel && $canSeeAttendance
            ? Cache::remember(
                "dash:today_att:v{$dashVersion}:{$todayKey}",
                now()->addSeconds(60),
                fn () => EmployeeAttendanceRecord::query()
                    ->where('attendance_time', '>=', $startOfDay)
                    ->where('attendance_time', '<', $endOfDay)
                    ->latest('attendance_time')
                    ->limit(5)
                    ->get(),
            )
            : collect();

        $monthlyStats = null;
        if (! $isStaffPanel && $employee) {
            try {
                $monthlyStats = AttendanceService::getMonthlyStatsForEmployee($employee, (int) now()->month, (int) now()->year);
            } catch (\Throwable) {
                $monthlyStats = null;
            }
        }

        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

        $view = $isEmployeePanel
            ? 'livewire.panel.dashboard-employee'
            : 'livewire.panel.dashboard';

        return view($view, compact(
            'user',
            'employee',
            'cards',
            'primaryStats',
            'ownAttendanceToday',
            'monthlyStats',
            'recentPermissions',
            'pendingPermissionItems',
            'todayAttendance',
            'greeting',
            'canSeeEmployees',
            'canSeePermissions',
            'canSeeAttendance',
            'isStaff',
            'isStaffPanel',
            'isEmployeePanel',
            'isAdminPanel',
            'isSuperadmin',
            'recentActivities',
            'statusChart',
            'attendanceChart',
            'attendanceTrend',
            'dashboardLists',
            'totalEmployees',
            'activeEmployees',
            'expiringContracts',
            'presentToday',
            'newApplications',
            'scheduledInterviews',
            'pendingPermissionCount',
            'currentLeaveCount',
            'contractRenewalCount',
        ));
    }

    /**
     * @return array<int, array{title: string, subtitle: string, icon: string, items: array<int, array{title: string, meta: string, value: string}>, empty: string}>
     */
    private function buildDashboardLists(User $user, int $year): array
    {
        $lists = [];
        $month = now()->month;
        $yearStart = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);
        $yearStartDt = Carbon::create($year, 1, 1)->startOfDay();
        $yearEndDt = Carbon::create($year, 12, 31)->endOfDay();
        $todayStr = today()->toDateString();

        if (PanelContext::allows($user, 'view_any_employee')) {
            $birthdays = Employee::query()
                ->with(['position:id,name'])
                ->whereMonth('date_birth', $month)
                ->get()
                ->sortBy(fn (Employee $employee): int => $employee->date_birth?->day ?? 99)
                ->take(5);

            $lists['birthdays'] = [
                'title' => 'Ulang Tahun Bulan Ini',
                'subtitle' => now()->translatedFormat('F Y'),
                'icon' => 'gift',
                'items' => $birthdays->map(fn (Employee $employee): array => [
                    'title' => $employee->name,
                    'meta' => $employee->position?->name ?? '—',
                    'value' => ($employee->date_birth?->translatedFormat('d M') ?? '—').' · '.($employee->date_birth?->age ?? '—').' th',
                ])->values()->all(),
                'empty' => 'Tidak ada pegawai yang berulang tahun bulan ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_periodic_salary_increase')) {
            $increases = EmployeePeriodicSalaryIncrease::query()
                ->with(['employee:id,name', 'newSalaryGrade:id,name'])
                ->whereBetween('date_periodic_salary_increase', [$yearStart, $yearEnd])
                ->latest('date_periodic_salary_increase')
                ->limit(5)
                ->get();

            $lists['increases'] = [
                'title' => 'Kenaikan Berkala Tahun Ini',
                'subtitle' => 'Tahun '.$year,
                'icon' => 'arrow-trending-up',
                'items' => $increases->map(fn (EmployeePeriodicSalaryIncrease $increase): array => [
                    'title' => $increase->employee?->name ?? '—',
                    'meta' => $increase->newSalaryGrade?->name ? 'Golongan '.$increase->newSalaryGrade->name : 'Kenaikan gaji berkala',
                    'value' => $increase->date_periodic_salary_increase?->translatedFormat('d M Y') ?? '—',
                ])->all(),
                'empty' => 'Belum ada data kenaikan berkala tahun ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_promotion')) {
            $promotions = EmployeePromotion::query()
                ->with(['employee:id,name', 'newSalaryGrade:id,name'])
                ->whereBetween('promotion_date', [$yearStart, $yearEnd])
                ->latest('promotion_date')
                ->limit(5)
                ->get();

            $statusLabels = [
                'draft' => 'Draft',
                'submitted' => 'Diajukan',
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
            ];

            $lists['promotions'] = [
                'title' => 'Kenaikan Golongan Tahun Ini',
                'subtitle' => 'Tahun '.$year,
                'icon' => 'academic-cap',
                'items' => $promotions->map(fn (EmployeePromotion $promotion): array => [
                    'title' => $promotion->employee?->name ?? '—',
                    'meta' => collect([
                        $promotion->newSalaryGrade?->name ? 'Gol. '.$promotion->newSalaryGrade->name : null,
                        $statusLabels[$promotion->status] ?? $promotion->status,
                    ])->filter()->implode(' · '),
                    'value' => $promotion->promotion_date?->translatedFormat('d M Y') ?? '—',
                ])->all(),
                'empty' => 'Belum ada data kenaikan golongan tahun ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_attendance_record')) {
            $lateEmployees = EmployeeAttendanceRecord::query()
                ->select('pin', 'employee_name', DB::raw('count(*) as total'))
                ->where('attendance_status', 'late')
                ->whereBetween('attendance_time', [$yearStartDt, $yearEndDt])
                ->whereNotNull('pin')
                ->groupBy('pin', 'employee_name')
                ->orderByDesc('total')
                ->limit(5)
                ->get();

            $lists['late'] = [
                'title' => 'Terlambat Tertinggi',
                'subtitle' => 'Tahun '.$year.' · catatan absensi',
                'icon' => 'clock',
                'items' => $lateEmployees->map(fn ($row): array => [
                    'title' => $row->employee_name ?: 'PIN '.$row->pin,
                    'meta' => 'PIN '.($row->pin ?: '—'),
                    'value' => number_format((int) $row->total, 0, ',', '.').' kali',
                ])->all(),
                'empty' => 'Belum ada catatan keterlambatan tahun ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_payroll')) {
            $absentEmployees = EmployeePayroll::query()
                ->join('employees', 'employees.id', '=', 'employee_payrolls.employee_id')
                ->whereNull('employees.deleted_at')
                ->whereBetween('employee_payrolls.payroll_period', [$yearStart, $yearEnd])
                ->select('employees.id', 'employees.name', DB::raw('sum(employee_payrolls.absent_count) as total'))
                ->groupBy('employees.id', 'employees.name')
                ->havingRaw('sum(employee_payrolls.absent_count) > 0')
                ->orderByDesc('total')
                ->limit(5)
                ->get();

            $lists['absent'] = [
                'title' => 'Tidak Berangkat Tertinggi',
                'subtitle' => 'Tahun '.$year.' · data payroll',
                'icon' => 'user-minus',
                'items' => $absentEmployees->map(fn ($row): array => [
                    'title' => $row->name,
                    'meta' => 'Data payroll '.$year,
                    'value' => number_format((int) $row->total, 0, ',', '.').' hari',
                ])->all(),
                'empty' => 'Belum ada data ketidakhadiran pada payroll tahun ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee')) {
            $highestGrades = Employee::query()
                ->join('master_employee_grades as grades', 'employees.basic_salary_id', '=', 'grades.id')
                ->leftJoin('master_employee_basic_salary as salaries', function ($join): void {
                    $join->on('salaries.employee_grade_id', '=', 'grades.id')
                        ->where('salaries.is_active', true);
                })
                ->whereNotNull('employees.basic_salary_id')
                ->select('employees.id', 'employees.name', 'grades.name as grade_name', DB::raw('max(salaries.amount) as grade_amount'))
                ->groupBy('employees.id', 'employees.name', 'grades.name')
                ->orderByDesc('grade_amount')
                ->limit(5)
                ->get();

            $lists['grades'] = [
                'title' => 'Golongan Tertinggi',
                'subtitle' => 'Berdasarkan gaji pokok golongan',
                'icon' => 'academic-cap',
                'items' => $highestGrades->map(fn ($row): array => [
                    'title' => $row->name,
                    'meta' => 'Golongan '.$row->grade_name,
                    'value' => $row->grade_amount
                        ? 'Rp '.number_format((float) $row->grade_amount, 0, ',', '.')
                        : $row->grade_name,
                ])->all(),
                'empty' => 'Belum ada data golongan pegawai.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_agreement')) {
            $contracts = Employee::query()
                ->with(['agreement:id,name'])
                ->whereNotNull('agreement_date_end')
                ->whereBetween('agreement_date_end', [$yearStart, $yearEnd])
                // Surface contracts expiring within 30 days first, then the
                // rest of the year chronologically.
                ->orderByRaw(
                    'case when agreement_date_end between ? and ? then 0 else 1 end',
                    [$todayStr, today()->addDays(30)->toDateString()]
                )
                ->orderBy('agreement_date_end')
                ->limit(5)
                ->get();

            $lists['contracts'] = [
                'title' => 'Jadwal Pembaruan Kontrak',
                'subtitle' => 'Tahun '.$year,
                'icon' => 'document-text',
                'items' => $contracts->map(fn (Employee $employee): array => [
                    'title' => $employee->name,
                    'meta' => $employee->agreement?->name ?? 'Kontrak kerja',
                    'value' => $employee->agreement_date_end?->translatedFormat('d M Y') ?? '—',
                ])->all(),
                'empty' => 'Belum ada jadwal pembaruan kontrak tahun ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee_permission')) {
            $currentPermissions = EmployeePermission::query()
                ->with(['employee:id,name', 'permission:id,name'])
                ->where('approval_status', 'approved')
                ->where('start_permission_date', '<=', $todayStr)
                ->where('end_permission_date', '>=', $todayStr)
                ->orderBy('end_permission_date')
                ->limit(5)
                ->get();

            $lists['leave'] = [
                'title' => 'Sedang Izin / Tidak Masuk / Cuti',
                'subtitle' => 'Per '.now()->translatedFormat('d M Y'),
                'icon' => 'calendar',
                'items' => $currentPermissions->map(fn (EmployeePermission $permission): array => [
                    'title' => $permission->employee?->name ?? '—',
                    'meta' => $permission->permission?->name ?? 'Izin',
                    'value' => ($permission->start_permission_date?->translatedFormat('d M') ?? '—').' – '.($permission->end_permission_date?->translatedFormat('d M') ?? '—'),
                ])->all(),
                'empty' => 'Tidak ada pegawai yang sedang izin atau cuti hari ini.',
            ];
        }

        if (PanelContext::allows($user, 'view_any_employee')) {
            $retirements = Employee::query()
                ->with(['position:id,name'])
                ->whereBetween('retirement', [$yearStart, $yearEnd])
                ->orderBy('retirement')
                ->limit(5)
                ->get();

            $lists['retirements'] = [
                'title' => 'Akan Pensiun Tahun Ini',
                'subtitle' => 'Tahun '.$year,
                'icon' => 'user-minus',
                'items' => $retirements->map(fn (Employee $employee): array => [
                    'title' => $employee->name,
                    'meta' => $employee->position?->name ?? '—',
                    'value' => $employee->retirement?->translatedFormat('d M Y') ?? '—',
                ])->all(),
                'empty' => 'Tidak ada pegawai yang akan pensiun tahun ini.',
            ];
        }

        return $lists;
    }

    /**
     * @param  array<int, array{label: string, value: int, color: string}>  $segments
     * @return array<string, mixed>
     */
    private function buildDonut(string $title, array $segments): array
    {
        $total = array_sum(array_column($segments, 'value'));

        if ($total <= 0) {
            return [
                'title' => $title,
                'total' => 0,
                'gradient' => 'conic-gradient(#e2e8f0 0% 100%)',
                'segments' => [],
            ];
        }

        $offset = 0.0;
        $parts = [];
        $normalized = [];

        foreach ($segments as $segment) {
            $value = (int) $segment['value'];

            if ($value <= 0) {
                continue;
            }

            $percent = ($value / $total) * 100;
            $parts[] = sprintf('%s %.2f%% %.2f%%', $segment['color'], $offset, $offset + $percent);
            $offset += $percent;
            $normalized[] = [
                'label' => $segment['label'],
                'value' => $value,
                'color' => $segment['color'],
                'percent' => round($percent, 1),
            ];
        }

        if ($offset < 100) {
            $parts[] = sprintf('#e2e8f0 %.2f%% 100%%', $offset);
        }

        return [
            'title' => $title,
            'total' => $total,
            'gradient' => 'conic-gradient('.implode(', ', $parts).')',
            'segments' => $normalized,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttendanceTrend(string $filter): array
    {
        $now = now();
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        if ($filter === 'this_week') {
            $start = now()->startOfWeek();
            $end = now()->endOfWeek();
        } elseif ($filter === 'last_month') {
            $start = now()->subMonthNoOverflow()->startOfMonth();
            $end = $start->copy()->endOfMonth();
        } elseif ($filter === 'this_year') {
            $start = now()->startOfYear();
            $end = now()->endOfYear();
        }

        $last = $end->greaterThan($now) ? $now->copy() : $end->copy();
        $dateExpression = config('database.default') === 'sqlite'
            ? 'strftime("%Y-%m-%d", attendance_time)'
            : 'DATE(attendance_time)';

        $rows = EmployeeAttendanceRecord::query()
            ->whereBetween('attendance_time', [$start, $end])
            ->where('state', 'check_in')
            ->selectRaw($dateExpression.' as attendance_date, count(distinct pin) as total')
            ->groupByRaw($dateExpression)
            ->orderBy('attendance_date')
            ->pluck('total', 'attendance_date')
            ->all();

        $labels = [];
        $values = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->translatedFormat('d M');
            $values[] = (int) ($rows[$key] ?? 0);
            $cursor->addDay();
        }

        $count = count($values);
        $max = max(1, ...$values);
        $width = 640;
        $height = 220;
        $paddingX = 28;
        $paddingY = 24;
        $bottom = $height - $paddingY;
        $usableWidth = $width - ($paddingX * 2);
        $usableHeight = $height - ($paddingY * 2);
        $points = [];

        foreach ($values as $index => $value) {
            $x = $count > 1
                ? $paddingX + (($index / ($count - 1)) * $usableWidth)
                : $width / 2;
            $y = $bottom - (($value / $max) * $usableHeight);
            $points[] = ['x' => round($x, 2), 'y' => round($y, 2), 'value' => $value];
        }

        $pointString = implode(' ', array_map(
            fn (array $point): string => $point['x'].','.$point['y'],
            $points
        ));

        $firstX = $points[0]['x'] ?? $paddingX;
        $lastX = $points[$count - 1]['x'] ?? ($width - $paddingX);
        $areaPath = $count > 0
            ? 'M '.$pointString.' L '.$lastX.','.$bottom.' L '.$firstX.','.$bottom.' Z'
            : '';

        return [
            'title' => 'Tren Kehadiran Harian',
            'filter' => $filter,
            'labels' => $labels,
            'values' => $values,
            'points' => $points,
            'point_string' => $pointString,
            'area_path' => $areaPath,
            'max' => $max,
            'count' => $count,
            'average' => $count > 0 ? round(array_sum($values) / $count, 1) : 0,
            'peak' => $values === [] ? 0 : max($values),
            'has_data' => array_sum($values) > 0,
            'days_with_data' => count(array_filter($values, fn (int $value): bool => $value > 0)),
            'step' => max(1, (int) ceil($count / 7)),
            'first_label' => $labels[0] ?? '',
            'middle_label' => $labels[(int) floor($count / 2)] ?? '',
            'last_label' => $labels[$count - 1] ?? '',
        ];
    }

}
