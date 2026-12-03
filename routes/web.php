<?php

use App\Support\EmployeeImportExport;
use App\Support\EmployeeReport;
use App\Http\Controllers\AdmsController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Mobile\MobileAttendanceController;
use App\Http\Controllers\Mobile\MobileAuthController;
use App\Http\Controllers\Mobile\MobileDailyReportController;
use App\Http\Controllers\Mobile\MobileDashboardController;
use App\Http\Controllers\Mobile\MobileDocumentController;
use App\Http\Controllers\Mobile\MobileFamilyController;
use App\Http\Controllers\Mobile\MobilePermissionController;
use App\Http\Controllers\Mobile\MobileProfileController;
use App\Http\Controllers\Mobile\MobileRetirementController;
use App\Http\Controllers\Mobile\MobileTrainingController;
use App\Http\Controllers\Panel\DocumentDownloadController;
use App\Http\Controllers\Panel\EmployeePhotoController;
use App\Http\Controllers\Panel\LogoutController;
use App\Http\Controllers\Panel\PanelHomeController;
use App\Http\Controllers\Panel\PublicStorageController;
use App\Http\Controllers\Panel\SecureFileController;
use App\Http\Controllers\ReportController;
use App\Livewire\Panel\AdminCrud\Index as PanelAdminCrud;
use App\Livewire\Panel\Attendance\Index as PanelAttendanceIndex;
use App\Livewire\Panel\Auth\Login as PanelLogin;
use App\Livewire\Panel\BackupManager as PanelBackupManager;
use App\Livewire\Panel\CacheManager as PanelCacheManager;
use App\Livewire\Panel\Dashboard as PanelDashboard;
use App\Livewire\Panel\Documents as PanelDocuments;
use App\Livewire\Panel\Employees\Edit as PanelEmployeeEdit;
use App\Livewire\Panel\Employees\Index as PanelEmployeeIndex;
use App\Livewire\Panel\Employees\Show as PanelEmployeeShow;
use App\Livewire\Panel\Letters\Index as PanelLettersIndex;
use App\Livewire\Panel\Logs\Index as PanelLogsIndex;
use App\Livewire\Panel\MachineLogs as PanelMachineLogs;
use App\Livewire\Panel\ManualBook as PanelManualBook;
use App\Livewire\Panel\MasterData\Index as PanelMasterDataIndex;
use App\Livewire\Panel\MyActivityLog as PanelMyActivityLog;
use App\Livewire\Panel\MyAttendance as PanelMyAttendance;
use App\Livewire\Panel\NotificationSettings as PanelNotificationSettings;
use App\Livewire\Panel\Payroll\Index as PanelPayrollIndex;
use App\Livewire\Panel\PayrollSimulation as PanelPayrollSimulation;
use App\Livewire\Panel\Permissions\Create as PanelPermissionCreate;
use App\Livewire\Panel\Permissions\Index as PanelPermissionIndex;
use App\Livewire\Panel\PersonalData\Index as PanelPersonalDataIndex;
use App\Livewire\Panel\Profile as PanelProfile;
use App\Livewire\Panel\Recruitment\Applications\Index as PanelRecruitmentApplications;
use App\Livewire\Panel\Recruitment\Applications\Show as PanelRecruitmentApplicationShow;
use App\Livewire\Panel\Recruitment\Archives\Show as PanelRecruitmentArchiveShow;
use App\Livewire\Panel\RecordAttendance as PanelRecordAttendance;
use App\Livewire\Panel\Roles\Index as PanelRolesIndex;
use App\Livewire\Panel\StaffCrud\Index as PanelStaffCrud;
use App\Livewire\Panel\StaffLetters\Index as PanelStaffLetters;
use App\Livewire\Panel\TechnicalDocumentation as PanelTechnicalDocumentation;
use App\Livewire\Panel\Users\Index as PanelUsersIndex;
use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineLog;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeePermission;
use App\Models\JobApplication;
use App\Models\MasterOfficeLocation;
use App\Support\EmployeeFamilyImport;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authenticated bridge for legacy files written to the public disk.
Route::get('/storage/{path}', PublicStorageController::class)
    ->where('path', '.*')
    ->middleware('auth')
    ->name('storage.file');

// Signed, authenticated file bridge for restrictive hostings without symlink.
Route::get('/image-view/{path}', SecureFileController::class)
    ->where('path', '.*')
    ->middleware(['auth', 'signed'])
    ->name('image-view');

// Redirect root to the main panel
Route::redirect('/', '/panel');

Route::get('/login', PanelLogin::class)->name('login');
Route::redirect('/admin/login', '/login');
Route::redirect('/employee/login', '/login');
Route::redirect('/user/login', '/login');

// ─── Mobile PWA Portal ─────────────────────────────────────────
Route::prefix('mobile')->name('mobile.')->group(function () {

    // Auth (guest only)
    Route::middleware('guest')->group(function () {
        Route::get('/login', [MobileAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MobileAuthController::class, 'login'])->name('login.post');
    });

    // Logout
    Route::post('/logout', [MobileAuthController::class, 'logout'])->name('logout')->middleware('auth');

    // Protected routes
    Route::middleware(['auth'])->group(function () {
        Route::get('/', [MobileDashboardController::class, 'index'])->name('dashboard');
        Route::get('/attendance', [MobileAttendanceController::class, 'index'])->name('attendance');
        Route::post('/attendance', [MobileAttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/permissions', [MobilePermissionController::class, 'index'])->name('permissions');
        Route::get('/permissions/create', [MobilePermissionController::class, 'create'])->name('permissions.create');
        Route::post('/permissions', [MobilePermissionController::class, 'store'])->name('permissions.store');
        Route::get('/permissions/{id}', [MobilePermissionController::class, 'show'])->name('permissions.show');
        Route::get('/daily-reports', [MobileDailyReportController::class, 'index'])->name('daily-reports');
        Route::post('/daily-reports', [MobileDailyReportController::class, 'store'])->name('daily-reports.store');
        Route::get('/profile', [MobileProfileController::class, 'index'])->name('profile');
        Route::get('/documents', [MobileDocumentController::class, 'index'])->name('documents');
        Route::post('/documents', [MobileDocumentController::class, 'store'])->name('documents.store');
        Route::get('/training', [MobileTrainingController::class, 'index'])->name('training');
        Route::post('/training', [MobileTrainingController::class, 'store'])->name('training.store');
        Route::get('/family', [MobileFamilyController::class, 'index'])->name('family');
        Route::post('/family', [MobileFamilyController::class, 'store'])->name('family.store');
        Route::get('/retirement', [MobileRetirementController::class, 'index'])->name('retirement');
        Route::post('/retirement', [MobileRetirementController::class, 'store'])->name('retirement.store');
    });
});

// API routes for attendance
Route::prefix('api/attendance')->group(function () {
    Route::post('/upload-photo', [AttendanceController::class, 'uploadPhoto'])->name('api.attendance.upload-photo');
    Route::post('/validate-location', [AttendanceController::class, 'validateLocation'])->name('api.attendance.validate-location');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/job-applications/{record}/print', function (JobApplication $record) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_job_application',
            'view_job_application',
            'view_any_interview_process',
            'view_interview_process',
        ]), 404);

        return view('job-applications.print-profile', compact('record'));
    })->name('job-applications.print');

    Route::get('/job-applications/{record}/print-interview-result', function (JobApplication $record) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_job_application',
            'view_job_application',
            'view_any_interview_process',
            'view_interview_process',
        ]), 404);

        $record->load(['interviewProcesses', 'archive']);

        return view('job-applications.print-interview-result', compact('record'));
    })->name('job-applications.print-interview-result');

    Route::get('/employees/{record}/print', function (Employee $record) {
        $user = auth()->user();
        $ownsRecord = EmployeeResolver::for($user)?->id === $record->id;
        $allowed = $user->hasRole('superadmin')
            || $user->hasPermissionTo('view_employee')
            || $ownsRecord;

        abort_unless($allowed, 404);

        $canViewFinance = $ownsRecord || PanelContext::canViewEmployeeFinance($user);

        return view('reports.employee-profile', compact('record', 'canViewFinance'));
    })->name('employees.print');

    Route::get('/attendance-records/{record}/print', function (EmployeeAttendanceRecord $record) {
        $user = auth()->user();
        $employee = EmployeeResolver::for($user);
        $allowed = $user->hasRole('superadmin')
            || $user->hasAnyPermission(['view_any_employee_attendance_record', 'view_employee_attendance_record', 'view_any_employee', 'view_employee'])
            || ($employee && (string) $employee->attendancePin() === (string) $record->pin);

        abort_unless($allowed, 404);

        return view('print.attendance-slip', ['record' => $record]);
    })->name('attendance.print');

    Route::get('/attendance-report', function (Request $request) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ]), 404);

        $query = EmployeeAttendanceRecord::query()->with('officeLocation');

        if ($request->filled('from_date')) {
            $query->whereDate('attendance_time', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('attendance_time', '<=', $request->to_date);
        }
        if ($request->filled('employee_id')) {
            $ids = is_array($request->employee_id) ? $request->employee_id : [$request->employee_id];
            $employees = Employee::whereIn('id', $ids)->get();
            $pins = $employees->pluck('pin')->filter()->toArray();
            if (! empty($pins)) {
                $query->whereIn('pin', $pins);
            }
        }
        if ($request->filled('office_location_id')) {
            $query->where('office_location_id', $request->office_location_id);
        }

        $records = $query->orderBy('attendance_time', 'asc')->get();

        // Integrate Approved Permissions (Leaves)
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $permissionQuery = EmployeePermission::where('approval_status', 'approved')
                ->with(['employee', 'permission'])
                ->where(function ($q) use ($request) {
                    $q->whereBetween('start_permission_date', [$request->from_date, $request->to_date])
                        ->orWhereBetween('end_permission_date', [$request->from_date, $request->to_date])
                        ->orWhere(function ($subQ) use ($request) {
                            $subQ->where('start_permission_date', '<=', $request->from_date)
                                ->where('end_permission_date', '>=', $request->to_date);
                        });
                });

            if ($request->filled('employee_id')) {
                $ids = is_array($request->employee_id) ? $request->employee_id : [$request->employee_id];
                $permissionQuery->whereIn('employee_id', $ids);
            }

            $permissions = $permissionQuery->get();

            foreach ($permissions as $permission) {
                $reqFrom = Carbon::parse($request->from_date)->startOfDay();
                $reqTo = Carbon::parse($request->to_date)->endOfDay();
                $startDate = Carbon::parse($permission->start_permission_date)->max($reqFrom);
                $endDate = Carbon::parse($permission->end_permission_date)->min($reqTo);

                $period = CarbonPeriod::create($startDate, $endDate);

                foreach ($period as $date) {
                    $records->push((object) [
                        'id' => 'perm_'.$permission->id.'_'.$date->format('Ymd'),
                        'attendance_time' => $date->startOfDay(),
                        'employee_name' => $permission->employee->name ?? 'Pegawai',
                        'pin' => $permission->employee->pin ?? '-',
                        'state' => 'permission',
                        'attendance_status' => 'on_time',
                        'permission_name' => $permission->permission->name ?? 'Izin/Cuti',
                        'officeLocation' => (object) ['name' => '-'],
                        'distance_from_office' => null,
                        'is_within_radius' => true,
                    ]);
                }
            }

            // Re-sort records by attendance_time
            $records = $records->sortBy(function ($record) {
                return Carbon::parse($record->attendance_time)->timestamp;
            });
        }

        if ($request->filled('employee_id')) {
            $ids = is_array($request->employee_id) ? $request->employee_id : [$request->employee_id];
            $selectedEmployees = Employee::whereIn('id', $ids)->get();
            if ($selectedEmployees->count() === 1) {
                $employeeName = $selectedEmployees->first()->name;
            } elseif ($selectedEmployees->count() > 1) {
                $employeeName = 'Beberapa Pegawai ('.$selectedEmployees->count().' Orang)';
            } else {
                $employeeName = 'Beberapa Pegawai';
            }
        } else {
            $employeeName = null;
        }

        $locationName = $request->filled('office_location_id') ? MasterOfficeLocation::find($request->office_location_id)?->name : null;

        return view('print.attendance-report', [
            'records' => $records,
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'employeeName' => $employeeName,
            'locationName' => $locationName,
        ]);
    })->name('attendance.report');

    Route::get('/attendance-summary-report', function (Request $request) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ]), 404);

        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->endOfDay();
        $employeeIds = $request->filled('employee_id')
            ? (is_array($request->employee_id) ? $request->employee_id : [$request->employee_id])
            : [];
        $selectedMachineIds = $request->filled('attendance_machine_id')
            ? (is_array($request->attendance_machine_id) ? $request->attendance_machine_id : [$request->attendance_machine_id])
            : [];
        $scopedMachineIds = $selectedMachineIds;

        $selectedMachines = ! empty($selectedMachineIds)
            ? AttendanceMachine::with('officeLocation')->whereIn('id', $selectedMachineIds)->get()
            : collect();

        $scopedLocationIds = $selectedMachines
            ->pluck('master_office_location_id')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (! empty($scopedLocationIds)) {
            $scopedMachineIds = AttendanceMachine::whereIn('master_office_location_id', $scopedLocationIds)
                ->pluck('id')
                ->filter()
                ->toArray();
        }

        $locationNames = ! empty($scopedLocationIds)
            ? MasterOfficeLocation::whereIn('id', $scopedLocationIds)->pluck('name')->filter()->values()->all()
            : [];
        $machineNames = $selectedMachines->pluck('name')->filter()->values()->all();

        // 1. Fetch Active Schedules for all days
        $allSchedules = AttendanceSchedule::where('is_active', true)->get()->keyBy(function ($item) {
            return strtolower($item->day);
        });

        $activeDayNames = $allSchedules->keys()->toArray();

        // Day translation for Indonesian DB compatibility
        $dayMap = [
            'monday' => 'senin',
            'tuesday' => 'selasa',
            'wednesday' => 'rabu',
            'thursday' => 'kamis',
            'friday' => 'jumat',
            'saturday' => 'sabtu',
            'sunday' => 'minggu',
        ];

        // 2. Fetch Employees
        $query = Employee::with(['position', 'employmentStatus', 'department', 'subDepartment']);
        if (! empty($employeeIds)) {
            $query->whereIn('id', $employeeIds);
        } elseif (! empty($scopedMachineIds)) {
            $machinePins = AttendanceMachineLog::query()
                ->whereBetween('timestamp', [$fromDate, $toDate])
                ->whereIn('attendance_machine_id', $scopedMachineIds)
                ->distinct()
                ->pluck('pin')
                ->filter()
                ->toArray();

            if (! empty($machinePins)) {
                $query->whereIn('pin', $machinePins);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        $employees = $query->get();

        $logsQuery = AttendanceMachineLog::query()
            ->with(['machine.officeLocation', 'employee'])
            ->whereBetween('timestamp', [$fromDate, $toDate]);

        if (! empty($scopedMachineIds)) {
            $logsQuery->whereIn('attendance_machine_id', $scopedMachineIds);
        }

        if (! empty($employeeIds)) {
            $pins = Employee::whereIn('id', $employeeIds)->pluck('pin')->filter()->toArray();
            if (! empty($pins)) {
                $logsQuery->whereIn('pin', $pins);
            } else {
                $logsQuery->whereRaw('1 = 0');
            }
        }

        // 3. Fetch Special Schedules for the range
        $specialSchedules = AttendanceSpecialSchedule::whereBetween('date', [$fromDate, $toDate])
            ->get()
            ->groupBy('employee_id');

        $summaries = collect();

        foreach ($employees as $employee) {
            $empSpecialSchedules = $specialSchedules->get($employee->id, collect())->keyBy(function ($item) {
                return $item->date->toDateString();
            });

            // Calculate Working Days count for summary context
            $empTotalWorkingDays = 0;
            $checkDate = $fromDate->copy();
            while ($checkDate <= $toDate) {
                $dayInd = $dayMap[strtolower($checkDate->format('l'))] ?? strtolower($checkDate->format('l'));
                if ($empSpecialSchedules->has($checkDate->toDateString())) {
                    if ($empSpecialSchedules->get($checkDate->toDateString())->is_working) {
                        $empTotalWorkingDays++;
                    }
                } elseif (in_array($dayInd, $activeDayNames)) {
                    $empTotalWorkingDays++;
                }
                $checkDate->addDay();
            }

            // --- LOGIKA BARU: DETAIL BUKTI ---

            $presentDetails = collect();
            $absentDetails = collect();
            $lateDetails = collect();
            $earlyDetails = collect();
            $onTimeDetails = collect();
            $leaveDetails = collect();

            // 1. Gather all actual logs for present dates
            $allLogs = (clone $logsQuery)
                ->where('pin', $employee->pin)
                ->get()
                ->groupBy(fn ($item) => $item->timestamp->toDateString());

            // 2. Iterate Calendar to find Absences & Details
            $currentDate = $fromDate->copy();
            while ($currentDate <= $toDate) {
                $dateStr = $currentDate->toDateString();
                $dayEng = strtolower($currentDate->format('l'));
                $dayInd = $dayMap[$dayEng] ?? $dayEng;

                // Identify if it's a working day
                $isWork = false;
                if ($empSpecialSchedules->has($dateStr)) {
                    $isWork = $empSpecialSchedules->get($dateStr)->is_working;
                } else {
                    $isWork = in_array($dayInd, $activeDayNames);
                }

                if ($isWork) {
                    // Check if employee has approved leave on this day
                    $hasLeave = EmployeePermission::where('employee_id', $employee->id)
                        ->where('approval_status', 'approved')
                        ->where('start_permission_date', '<=', $dateStr)
                        ->where('end_permission_date', '>=', $dateStr)
                        ->exists();

                    if ($hasLeave) {
                        $leaveDetails->push(['date' => $dateStr, 'day' => $dayInd]);
                    } else {
                        // Check presence logs
                        if ($allLogs->has($dateStr)) {
                            $dayLogs = $allLogs->get($dateStr);
                            $inLog = $dayLogs->whereIn('type', ['0', '3', '4'])->sortBy('timestamp')->first(); // First In
                            $outLog = $dayLogs->where('type', '1')->sortByDesc('timestamp')->first(); // Last Out

                            if ($inLog && $outLog) {
                                $presentDetails->push([
                                    'date' => $dateStr,
                                    'day' => $dayInd,
                                    'time' => $inLog->timestamp->format('H:i:s'),
                                    'machine' => $inLog->machine?->name ?? 'Mesin',
                                ]);

                                // Check Lateness
                                $schedule = $allSchedules->get($dayInd);
                                if ($schedule) {
                                    $limit = $schedule->late_threshold ?: $schedule->check_in_end;

                                    if ($limit && $inLog->timestamp->format('H:i:s') > $limit) {
                                        $startTime = Carbon::parse($limit);
                                        $endTime = Carbon::parse($inLog->timestamp->format('H:i:s'));
                                        $diffInMinutes = $endTime->diffInMinutes($startTime);

                                        $lateDetails->push([
                                            'date' => $dateStr,
                                            'day' => $dayInd,
                                            'time' => $inLog->timestamp->format('H:i:s'),
                                            'limit' => $limit,
                                            'duration' => $diffInMinutes,
                                        ]);
                                    } else {
                                        $onTimeDetails->push([
                                            'date' => $dateStr,
                                            'day' => $dayInd,
                                            'time' => $inLog->timestamp->format('H:i:s'),
                                        ]);
                                    }

                                    // Check Early Leave
                                    if ($schedule->check_out_start) {
                                        if ($outLog->timestamp->format('H:i:s') < $schedule->check_out_start) {
                                            $earlyDetails->push([
                                                'date' => $dateStr,
                                                'day' => $dayInd,
                                                'time' => $outLog->timestamp->format('H:i:s'),
                                                'limit' => $schedule->check_out_start,
                                            ]);
                                        }
                                    }
                                } else {
                                    $onTimeDetails->push(['date' => $dateStr, 'day' => $dayInd, 'time' => $inLog->timestamp->format('H:i:s')]);
                                }
                            } else {
                                // Missing In or Out = Absent
                                $absentDetails->push(['date' => $dateStr, 'day' => $dayInd]);
                            }
                        } else {
                            $absentDetails->push(['date' => $dateStr, 'day' => $dayInd]);
                        }
                    }
                }
                $currentDate->addDay();
            }

            $denom = max(1, $empTotalWorkingDays - $leaveDetails->count());
            $performanceScore = $presentDetails->count() - $lateDetails->count() - $earlyDetails->count();
            $presencePerformancePct = round((max(0, $performanceScore) / $denom) * 100, 1);

            $summaries->push((object) [
                'employee' => $employee,
                'total_working_days' => $empTotalWorkingDays,
                'effective_working_days' => max(0, $empTotalWorkingDays - $leaveDetails->count()),
                'present' => $presentDetails->count(),
                'presence_pct' => round(($presentDetails->count() / $denom) * 100, 1),
                'absent' => $absentDetails->count(),
                'absent_pct' => round(($absentDetails->count() / $denom) * 100, 1),
                'late' => $lateDetails->count(),
                'late_pct' => round(($lateDetails->count() / $denom) * 100, 1),
                'early' => $earlyDetails->count(),
                'early_pct' => round(($earlyDetails->count() / $denom) * 100, 1),
                'on_time' => $onTimeDetails->count(),
                'accuracy_pct' => $presencePerformancePct, // This is the new Performance Pct
                'leave' => $leaveDetails->count(),
                // Detail Lists for Proof Tables
                'present_list' => $presentDetails,
                'absent_list' => $absentDetails,
                'late_list' => $lateDetails,
                'early_list' => $earlyDetails,
                'on_time_list' => $onTimeDetails,
                'leave_list' => $leaveDetails,
            ]);
        }

        return view('print.attendance-summary', [
            'summaries' => $summaries,
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'totalWorkingDays' => $summaries->max('total_working_days'), // Use max for display header context
            'singleEmployee' => $request->filled('employee_id') ? (
                is_array($request->employee_id)
                    ? (count($request->employee_id) === 1 ? Employee::find($request->employee_id[0])?->name : 'Beberapa Pegawai ('.count($request->employee_id).' Orang)')
                    : Employee::find($request->employee_id)?->name
            ) : false,
            'singleMachine' => ! empty($machineNames)
                ? (count($machineNames) === 1 ? $machineNames[0] : 'Beberapa Mesin ('.count($machineNames).' Mesin)')
                : false,
            'singleLocation' => ! empty($locationNames)
                ? (count($locationNames) === 1 ? $locationNames[0] : 'Beberapa Lokasi ('.count($locationNames).' Lokasi)')
                : false,
        ]);
    })->name('attendance.summary.report');

    Route::get('/permissions-report', function (Request $request) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_employee_permission',
            'view_employee_permission',
            'view_any_employee',
            'view_employee',
        ]), 404);

        $query = EmployeePermission::query()
            ->with(['employee:id,name,nippam', 'permission:id,name', 'approver:id,name'])
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('start_permission_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('start_permission_date', '<=', $request->date_to))
            ->when($request->filled('permission_id'), fn ($query) => $query->where('permission_id', $request->permission_id))
            ->when($request->filled('approval_status'), fn ($query) => $query->where('approval_status', $request->approval_status))
            ->when($request->filled('employee_id'), fn ($query) => $query->where('employee_id', $request->employee_id))
            ->orderBy('start_permission_date', 'desc');

        $records = $query->get();

        $permissionName = $request->filled('permission_id')
            ? \App\Models\MasterEmployeePermission::find($request->permission_id)?->name
            : null;
        $employeeName = $request->filled('employee_id') ? Employee::find($request->employee_id)?->name : null;
        $statusLabels = [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ];

        return view('print.permissions-report', [
            'records' => $records,
            'startDate' => $request->date_from,
            'endDate' => $request->date_to,
            'permissionName' => $permissionName,
            'employeeName' => $employeeName,
            'statusLabel' => $statusLabels[$request->approval_status] ?? null,
        ]);
    })->name('permissions.report');

    Route::get('/daily-reports-report', function (Request $request) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_employee_daily_report',
            'view_employee_daily_report',
            'view_any_employee',
            'view_employee',
        ]), 404);

        $query = EmployeeDailyReport::query()->with('employee');

        if ($request->filled('from_date')) {
            $query->whereDate('daily_report_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('daily_report_date', '<=', $request->to_date);
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $records = $query->orderBy('daily_report_date', 'asc')->get();
        $employeeName = $request->filled('employee_id') ? Employee::find($request->employee_id)?->name : null;

        return view('print.daily-report', [
            'records' => $records,
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'employeeName' => $employeeName,
        ]);
    })->name('daily-reports.report');

    Route::get('/career-movement-report', [ReportController::class, 'careerMovement'])->name('report.career-movement');
    Route::get('/career-schedule-report', [ReportController::class, 'careerSchedule'])->name('report.career-schedule');
    Route::get('/kgb-schedule-report', [ReportController::class, 'kgbSchedule'])->name('report.kgb-schedule');
    Route::get('/promotion-schedule-report', [ReportController::class, 'promotionSchedule'])->name('report.promotion-schedule');
    Route::get('/contract-schedule-report', [ReportController::class, 'contractSchedule'])->name('report.contract-schedule');
    Route::get('/employee-agreement-report', [ReportController::class, 'employeeAgreementReport'])->name('report.employee-agreement');
    Route::get('/assignment-letters-report', [ReportController::class, 'assignmentLetters'])->name('report.assignment-letters');
    Route::get('/business-travel-letters-report', [ReportController::class, 'businessTravelLetters'])->name('report.business-travel-letters');

    Route::get('/attendance-logs-report-pdf', function (Request $request) {
        $user = auth()->user();
        abort_unless($user->hasRole('superadmin') || $user->hasAnyPermission([
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ]), 404);

        if (! $request->filled('from_date') && ! $request->filled('to_date')) {
            $request->merge([
                'from_date' => now()->startOfMonth()->toDateString(),
                'to_date' => now()->toDateString(),
            ]);
        }

        $query = AttendanceMachineLog::with(['machine.officeLocation', 'employee'])
            ->when($request->from_date, fn ($q, $date) => $q->whereDate('timestamp', '>=', $date))
            ->when($request->to_date, fn ($q, $date) => $q->whereDate('timestamp', '<=', $date))
            ->when($request->employee_id, function ($q, $id) {
                $ids = is_array($id) ? $id : [$id];
                $pins = Employee::whereIn('id', $ids)->pluck('pin')->filter()->toArray();
                if (! empty($pins)) {
                    $q->whereIn('pin', $pins);
                }
            })
            ->when($request->attendance_machine_id, fn ($q, $id) => $q->where('attendance_machine_id', $id))
            ->orderBy('timestamp', 'asc'); // Use ASC to process properly for duplicate detection

        $records = $query->limit(5000)->get();
        $truncated = $records->count() >= 5000;

        $totalIn = $records->filter(fn ($record) => (string) $record->type === '0')->count();
        $totalOut = $records->filter(fn ($record) => (string) $record->type === '1')->count();
        $totalDays = $records->pluck('timestamp')
            ->filter()
            ->map(fn ($timestamp) => $timestamp->format('Y-m-d'))
            ->unique()
            ->count();

        $dayMap = [
            'monday' => 'SENIN', 'tuesday' => 'SELASA', 'wednesday' => 'RABU',
            'thursday' => 'KAMIS', 'friday' => 'JUMAT', 'saturday' => 'SABTU', 'sunday' => 'MINGGU',
        ];

        // 1. Identify Duplicates
        $grouped = $records->groupBy(function ($item) {
            return $item->timestamp->toDateString().'_'.$item->pin.'_'.$item->type;
        });

        foreach ($grouped as $group) {
            if ($group->count() > 1) {
                // Determine primary based on type
                $type = $group->first()->type;
                if (in_array((string) $type, ['0', '3', '4'])) {
                    $primaryId = $group->sortBy('timestamp')->first()->id;
                } elseif ((string) $type === '1') {
                    $primaryId = $group->sortByDesc('timestamp')->first()->id;
                } else {
                    $primaryId = $group->sortBy('timestamp')->first()->id;
                }

                foreach ($group as $log) {
                    $log->is_record_duplicate = ($log->id !== $primaryId);
                }
            } else {
                $group->first()->is_record_duplicate = false;
            }
        }

        // Add Indonesian Day
        $records->each(function ($log) use ($dayMap) {
            $dayEng = strtolower($log->timestamp->format('l'));
            $log->hari_indonesia = $dayMap[$dayEng] ?? $dayEng;
        });

        return view('print.attendance-logs', [
            'records' => $records->sortByDesc('timestamp'), // Re-sort for display
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'singleEmployee' => $request->filled('employee_id') ? (
                is_array($request->employee_id)
                    ? (count($request->employee_id) === 1 ? Employee::find($request->employee_id[0])?->name : 'Beberapa Pegawai ('.count($request->employee_id).' Orang)')
                    : Employee::find($request->employee_id)?->name
            ) : false,
            'singleMachine' => $request->filled('attendance_machine_id') ? AttendanceMachine::find($request->attendance_machine_id)?->name : false,
            'truncated' => $truncated,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'totalDays' => $totalDays,
        ]);
    })->name('attendance.logs.report.pdf');
});

// ADMS (Attendance Machine) Routes - Root Level
Route::any('/iclock/cdata', [AdmsController::class, 'cdata']);
Route::get('/iclock/getrequest', [AdmsController::class, 'getrequest']);
Route::any('/iclock/devicecmd', [AdmsController::class, 'devicecmd']);

/*
|--------------------------------------------------------------------------
| Livewire + Blade Panel (/panel)
|--------------------------------------------------------------------------
| Panel utama aplikasi (Livewire + Blade). Semua akses
| memakai user, role, permission, dan aturan bisnis yang sama.
*/
Route::prefix('panel')->name('panel.')->group(function () {
    Route::get('/login', PanelLogin::class)->name('login');
    Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

    Route::get('/', PanelHomeController::class)->middleware(['auth', 'panel.access'])->name('home');

    foreach (PanelContext::keys() as $panel) {
        Route::prefix($panel)
            ->name($panel.'.')
            ->middleware(['auth', 'panel.access', 'panel.role:'.$panel])
            ->group(function () use ($panel) {
                Route::get('/', PanelDashboard::class)->name('dashboard');

                // Halaman mandiri yang tersedia di semua panel.
                Route::get('/profil', PanelProfile::class)->name('profile');
                Route::get('/absensi-saya', PanelMyAttendance::class)->name('my-attendance');
                Route::get('/kehadiran', PanelRecordAttendance::class)->name('attendance.record');
                Route::get('/pribadi/{module}', PanelPersonalDataIndex::class)->name('personal.index');
                Route::get('/surat/{type}', PanelLettersIndex::class)->name('letters.index');
                Route::get('/panduan', PanelManualBook::class)->name('manual-book');
                Route::get('/notifikasi', PanelNotificationSettings::class)->name('notification-settings');
                Route::get('/izin', PanelPermissionIndex::class)->name('permissions.index');
                Route::get('/izin/ajukan', PanelPermissionCreate::class)->name('permissions.create');
                Route::get('/dokumen', PanelDocuments::class)->name('documents.index');
                Route::get('/dokumen/{document}/unduh', DocumentDownloadController::class)->name('documents.download');
                Route::get('/pegawai/{employee}/foto', EmployeePhotoController::class)->name('employees.photo');

                if ($panel === 'admin') {
                    Route::get('/data/{module}', PanelAdminCrud::class)->name('crud.index');
                    Route::get('/pengguna', PanelUsersIndex::class)->name('users.index');
                    Route::get('/peran', PanelRolesIndex::class)->name('roles.index');
                    Route::get('/log/{type}', PanelLogsIndex::class)->name('logs.index');
                    Route::get('/cache', PanelCacheManager::class)->name('cache');
                    Route::get('/backup', PanelBackupManager::class)->name('backup');
                    Route::get('/dokumentasi', PanelTechnicalDocumentation::class)->name('documentation');
                }

                if ($panel === 'employee') {
                    Route::get('/staf/{module}', PanelStaffCrud::class)->name('staff.index');
                    Route::get('/log-mesin', PanelMachineLogs::class)->name('machine-logs.index');
                    Route::get('/log-saya', PanelMyActivityLog::class)->name('my-activity.index');
                    Route::get('/simulasi-payroll', PanelPayrollSimulation::class)->name('payroll-simulation');
                    Route::get('/surat-staf/{type}/buat', PanelStaffLetters::class)->name('staff-letters.create');
                    Route::get('/surat-staf/{type}/{letter}/ubah', PanelStaffLetters::class)->name('staff-letters.edit');
                    Route::get('/surat-staf/{type}', PanelStaffLetters::class)->name('staff-letters.index');
                    Route::get('/rekrutmen/lamaran', PanelRecruitmentApplications::class)->name('recruitment.applications.index');
                    Route::get('/rekrutmen/lamaran/{application}', PanelRecruitmentApplicationShow::class)->name('recruitment.applications.show');
                    Route::get('/rekrutmen/arsip/{archive}', PanelRecruitmentArchiveShow::class)->name('recruitment.archives.show')->withTrashed();

                    Route::get('/pegawai', PanelEmployeeIndex::class)->name('employees.index');
                    Route::get('/pegawai/template/{format}', function (string $format) {
                        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
                        abort_unless(PanelContext::allows(auth()->user(), 'import_employee_data'), 403);

                        return $format === 'csv'
                            ? EmployeeImportExport::employeeImportTemplateCsv()
                            : EmployeeImportExport::employeeImportTemplateExcel();
                    })->name('employees.import-template');
                    Route::get('/pegawai/keluarga/template/{format}', function (string $format) {
                        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
                        abort_unless(PanelContext::allows(auth()->user(), 'import_employee_data'), 403);

                        return $format === 'csv'
                            ? EmployeeFamilyImport::templateCsv()
                            : EmployeeFamilyImport::templateExcel();
                    })->name('employees.family-template');
                    Route::get('/pegawai/report-pdf', function (Request $request) {
                        abort_unless(PanelContext::allows(auth()->user(), 'report_employee_data'), 403);

                        return EmployeeReport::generateFilteredPDFReport(
                            $request->filled('department') ? (int) $request->query('department') : null,
                            $request->filled('position') ? (int) $request->query('position') : null,
                            $request->filled('status') ? (int) $request->query('status') : null,
                            $request->filled('education') ? (int) $request->query('education') : null,
                            $request->filled('grade') ? (int) $request->query('grade') : null,
                            in_array($request->query('gender'), ['male', 'female'], true) ? $request->query('gender') : null,
                        );
                    })->name('employees.report-pdf');
                    Route::get('/pegawai/{employee}/ubah', PanelEmployeeEdit::class)->name('employees.edit');
                    Route::get('/pegawai/{employee}', PanelEmployeeShow::class)->name('employees.show');
                    Route::get('/absensi', PanelAttendanceIndex::class)->name('attendance.index');
                    Route::get('/payroll', PanelPayrollIndex::class)->name('payroll.index');
                    Route::get('/master/{module}', PanelMasterDataIndex::class)->name('master.index');
                }
            });
    }
});
