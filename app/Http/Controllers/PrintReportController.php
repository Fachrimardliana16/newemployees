<?php

namespace App\Http\Controllers;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineLog;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeePermission;
use App\Models\JobApplication;
use App\Models\MasterEmployeePermission;
use App\Models\MasterOfficeLocation;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrintReportController extends Controller
{
    public function jobApplicationProfile(JobApplication $record): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows(
            $user,
            'view_any_job_application',
            'view_job_application',
            'view_any_interview_process',
            'view_interview_process',
        ), 404);

        return view('job-applications.print-profile', compact('record'));
    }

    public function jobApplicationInterviewResult(JobApplication $record): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows(
            $user,
            'view_any_job_application',
            'view_job_application',
            'view_any_interview_process',
            'view_interview_process',
        ), 404);

        $record->load(['interviewProcesses', 'archive']);

        return view('job-applications.print-interview-result', compact('record'));
    }

    public function employeeProfile(Employee $record): View
    {
        $user = auth()->user();
        $ownsRecord = EmployeeResolver::for($user)?->id === $record->id;
        $allowed = PanelContext::allows($user, 'view_employee')
            || $ownsRecord;

        abort_unless($allowed, 404);

        $canViewFinance = $ownsRecord || PanelContext::canViewEmployeeFinance($user);

        return view('reports.employee-profile', compact('record', 'canViewFinance'));
    }

    public function attendanceSlip(EmployeeAttendanceRecord $record): View
    {
        $user = auth()->user();
        $employee = EmployeeResolver::for($user);
        $allowed = PanelContext::allows(
            $user,
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ) || ($employee && (string) $employee->attendancePin() === (string) $record->pin);

        abort_unless($allowed, 404);

        return view('print.attendance-slip', ['record' => $record]);
    }

    public function attendanceReport(Request $request): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows(
            $user,
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ), 404);

        $query = EmployeeAttendanceRecord::query()->with('officeLocation');

        if ($request->filled('from_date')) {
            $query->where('attendance_time', '>=', Carbon::parse($request->from_date)->startOfDay());
        }
        if ($request->filled('to_date')) {
            $query->where('attendance_time', '<=', Carbon::parse($request->to_date)->endOfDay());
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
        $permissionDailyRows = collect();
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
                    $permissionDailyRows->push((object) [
                        'id' => 'perm_'.$permission->id.'_'.$date->format('Ymd'),
                        'attendance_date' => $date->copy()->startOfDay(),
                        'employee_name' => $permission->employee->name ?? 'Pegawai',
                        'pin' => $permission->employee->pin ?? '-',
                        'check_in_time' => null,
                        'check_out_time' => null,
                        'check_in_status' => null,
                        'check_out_status' => null,
                        'check_in_distance' => null,
                        'check_out_distance' => null,
                        'location_name' => '-',
                        'is_permission' => true,
                        'permission_name' => $permission->permission->name ?? 'Izin/Cuti',
                    ]);
                }
            }
        }

        // Aggregate attendance into 1 row per employee per date (Masuk + Pulang in same row)
        $dailyRecords = collect();
        foreach ($records as $record) {
            $attendanceDate = Carbon::parse($record->attendance_time)->startOfDay();
            $dateKey = $attendanceDate->toDateString();
            $pinKey = (string) ($record->pin ?? '-');
            $nameKey = (string) ($record->employee_name ?? '-');
            $groupKey = $pinKey.'|'.$nameKey.'|'.$dateKey;

            if (! $dailyRecords->has($groupKey)) {
                $dailyRecords->put($groupKey, (object) [
                    'id' => $groupKey,
                    'attendance_date' => $attendanceDate,
                    'employee_name' => $record->employee_name,
                    'pin' => $record->pin,
                    'check_in_time' => null,
                    'check_out_time' => null,
                    'check_in_status' => null,
                    'check_out_status' => null,
                    'check_in_distance' => null,
                    'check_out_distance' => null,
                    'location_name' => $record->officeLocation->name ?? '-',
                    'is_permission' => false,
                    'permission_name' => null,
                ]);
            }

            $dailyRow = $dailyRecords->get($groupKey);
            $attendanceTime = Carbon::parse($record->attendance_time)->format('H:i');

            if (in_array($record->state, ['in', 'check_in', 'dl_in', 'ot_in'], true)) {
                if ($dailyRow->check_in_time === null || $attendanceTime < $dailyRow->check_in_time) {
                    $dailyRow->check_in_time = $attendanceTime;
                    $dailyRow->check_in_status = $record->attendance_status;
                    $dailyRow->check_in_distance = $record->distance_from_office;
                }
            }

            if (in_array($record->state, ['out', 'check_out', 'dl_out', 'ot_out'], true)) {
                if ($dailyRow->check_out_time === null || $attendanceTime > $dailyRow->check_out_time) {
                    $dailyRow->check_out_time = $attendanceTime;
                    $dailyRow->check_out_status = $record->attendance_status;
                    $dailyRow->check_out_distance = $record->distance_from_office;
                }
            }

            if (($dailyRow->location_name === '-' || $dailyRow->location_name === null) && isset($record->officeLocation)) {
                $dailyRow->location_name = $record->officeLocation->name ?? '-';
            }
        }

        foreach ($permissionDailyRows as $permissionDailyRow) {
            $permissionDate = Carbon::parse($permissionDailyRow->attendance_date)->toDateString();
            $permissionPin = (string) ($permissionDailyRow->pin ?? '-');
            $permissionName = (string) ($permissionDailyRow->employee_name ?? '-');
            $permissionKey = $permissionPin.'|'.$permissionName.'|'.$permissionDate;

            if (! $dailyRecords->has($permissionKey)) {
                $dailyRecords->put($permissionKey, $permissionDailyRow);

                continue;
            }

            $existingRow = $dailyRecords->get($permissionKey);
            if ($existingRow->permission_name === null) {
                $existingRow->permission_name = $permissionDailyRow->permission_name;
                $existingRow->is_permission = true;
            }
        }

        $records = $dailyRecords
            ->sortBy([
                ['employee_name', 'asc'],
                ['attendance_date', 'asc'],
            ])
            ->values();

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
    }

    public function attendanceSummaryReport(Request $request): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows(
            $user,
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ), 404);

        $fromDate = $request->filled('from_date') ? Carbon::parse($request->from_date)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate = $request->filled('to_date') ? Carbon::parse($request->to_date)->endOfDay() : now()->endOfDay();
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
        $query = Employee::query()
            ->select(['id', 'name', 'pin', 'employee_position_id', 'employment_status_id', 'departments_id', 'sub_department_id'])
            ->with(['position:id,name', 'employmentStatus:id,name', 'department:id,name', 'subDepartment:id,name']);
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

        // 3. Pre-fetch all logs in ONE query (avoid N+1 per employee)
        $employeePins = $employees->pluck('pin')->filter()->unique()->values()->all();
        $logsByPinAndDate = [];

        if (! empty($employeePins)) {
            $logsQuery = AttendanceMachineLog::query()
                ->select(['id', 'pin', 'timestamp', 'type', 'attendance_machine_id'])
                ->whereBetween('timestamp', [$fromDate, $toDate])
                ->whereIn('pin', $employeePins);

            if (! empty($scopedMachineIds)) {
                $logsQuery->whereIn('attendance_machine_id', $scopedMachineIds);
            }

            foreach ($logsQuery->orderBy('timestamp', 'asc')->toBase()->get() as $log) {
                $ts = (string) $log->timestamp;
                $dateStr = substr($ts, 0, 10);
                $timeStr = substr($ts, 11, 8);
                $typeStr = (string) $log->type;

                if (! isset($logsByPinAndDate[$log->pin][$dateStr])) {
                    $logsByPinAndDate[$log->pin][$dateStr] = [
                        'first_in' => null,
                        'last_out' => null,
                    ];
                }

                if (in_array($typeStr, ['0', '3', '4'], true) && $logsByPinAndDate[$log->pin][$dateStr]['first_in'] === null) {
                    $logsByPinAndDate[$log->pin][$dateStr]['first_in'] = $timeStr;
                } elseif ($typeStr === '1') {
                    $logsByPinAndDate[$log->pin][$dateStr]['last_out'] = $timeStr;
                }
            }
        }

        // 4. Pre-fetch all approved permissions in ONE query
        $employeeIdsForPerm = $employees->pluck('id')->all();
        $fromDateStr = $fromDate->toDateString();
        $toDateStr = $toDate->toDateString();
        $leaveDatesByEmployee = [];

        if (! empty($employeeIdsForPerm)) {
            $permissions = EmployeePermission::query()
                ->select(['employee_id', 'start_permission_date', 'end_permission_date'])
                ->whereIn('employee_id', $employeeIdsForPerm)
                ->where('approval_status', 'approved')
                ->where('start_permission_date', '<=', $toDateStr)
                ->where('end_permission_date', '>=', $fromDateStr)
                ->toBase()
                ->get();

            foreach ($permissions as $perm) {
                $start = max($fromDateStr, substr((string) $perm->start_permission_date, 0, 10));
                $end = min($toDateStr, substr((string) $perm->end_permission_date, 0, 10));
                $cursor = Carbon::parse($start);
                $endCarbon = Carbon::parse($end);
                while ($cursor <= $endCarbon) {
                    $leaveDatesByEmployee[$perm->employee_id][$cursor->toDateString()] = true;
                    $cursor->addDay();
                }
            }
        }

        // 5. Fetch Special Schedules for the range
        $specialSchedules = AttendanceSpecialSchedule::query()
            ->select(['employee_id', 'date', 'is_working'])
            ->whereBetween('date', [$fromDateStr, $toDateStr])
            ->get()
            ->groupBy('employee_id');

        // 6. Pre-compute calendar days and schedule thresholds ONCE
        $activeDaySet = array_flip($activeDayNames);
        $calendarDays = [];
        $cursorDate = $fromDate->copy();
        while ($cursorDate <= $toDate) {
            $dayEng = strtolower($cursorDate->format('l'));
            $dayInd = $dayMap[$dayEng] ?? $dayEng;
            $calendarDays[] = [
                'date' => $cursorDate->toDateString(),
                'day_ind' => $dayInd,
                'is_default_work' => isset($activeDaySet[$dayInd]),
            ];
            $cursorDate->addDay();
        }

        $scheduleLimits = [];
        foreach ($allSchedules as $dayKey => $schedule) {
            $lateLimit = $schedule->late_threshold ?: $schedule->check_in_end;
            $scheduleLimits[$dayKey] = [
                'late_limit' => $lateLimit,
                'check_out_start' => $schedule->check_out_start,
            ];
        }

        $summaries = collect();

        foreach ($employees as $employee) {
            $empSpecialMap = [];
            foreach ($specialSchedules->get($employee->id, collect()) as $sp) {
                $empSpecialMap[$sp->date->toDateString()] = (bool) $sp->is_working;
            }

            $empLogs = $logsByPinAndDate[$employee->pin] ?? [];
            $empLeaves = $leaveDatesByEmployee[$employee->id] ?? [];

            $empTotalWorkingDays = 0;
            $presentCount = 0;
            $absentCount = 0;
            $lateCount = 0;
            $earlyCount = 0;
            $onTimeCount = 0;
            $leaveCount = 0;

            foreach ($calendarDays as $calDay) {
                $dateStr = $calDay['date'];
                $dayInd = $calDay['day_ind'];
                $isWork = array_key_exists($dateStr, $empSpecialMap)
                    ? $empSpecialMap[$dateStr]
                    : $calDay['is_default_work'];

                if (! $isWork) {
                    continue;
                }

                $empTotalWorkingDays++;

                if (isset($empLeaves[$dateStr])) {
                    $leaveCount++;

                    continue;
                }

                $dayLog = $empLogs[$dateStr] ?? null;
                if ($dayLog && $dayLog['first_in'] !== null && $dayLog['last_out'] !== null) {
                    $presentCount++;
                    $inTime = $dayLog['first_in'];
                    $outTime = $dayLog['last_out'];
                    $limits = $scheduleLimits[$dayInd] ?? null;

                    if ($limits) {
                        $lateLimit = $limits['late_limit'];
                        if ($lateLimit && $inTime > $lateLimit) {
                            $lateCount++;
                        } else {
                            $onTimeCount++;
                        }

                        $checkOutStart = $limits['check_out_start'];
                        if ($checkOutStart && $outTime < $checkOutStart) {
                            $earlyCount++;
                        }
                    } else {
                        $onTimeCount++;
                    }
                } else {
                    $absentCount++;
                }
            }

            $denom = max(1, $empTotalWorkingDays - $leaveCount);
            $performanceScore = $presentCount - $lateCount - $earlyCount;
            $presencePerformancePct = round((max(0, $performanceScore) / $denom) * 100, 1);

            $summaries->push((object) [
                'employee' => $employee,
                'total_working_days' => $empTotalWorkingDays,
                'effective_working_days' => max(0, $empTotalWorkingDays - $leaveCount),
                'present' => $presentCount,
                'presence_pct' => round(($presentCount / $denom) * 100, 1),
                'absent' => $absentCount,
                'absent_pct' => round(($absentCount / $denom) * 100, 1),
                'late' => $lateCount,
                'late_pct' => round(($lateCount / $denom) * 100, 1),
                'early' => $earlyCount,
                'early_pct' => round(($earlyCount / $denom) * 100, 1),
                'on_time' => $onTimeCount,
                'accuracy_pct' => $presencePerformancePct,
                'leave' => $leaveCount,
            ]);
        }

        return view('print.attendance-summary', [
            'summaries' => $summaries,
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'totalWorkingDays' => $summaries->max('total_working_days'),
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
    }

    public function permissionsReport(Request $request): View
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->hasRole('superadmin') || PanelContext::allows(
                $user,
                'view_any_employee_permission',
                'view_employee_permission',
                'view_any_employee',
            )),
            404,
        );

        $query = EmployeePermission::query()
            ->with(['employee', 'permission', 'approver'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('start_permission_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('end_permission_date', '<=', $request->date_to))
            ->when($request->filled('permission_id'), fn ($q) => $q->where('permission_id', $request->permission_id))
            ->when($request->filled('approval_status'), fn ($q) => $q->where('approval_status', $request->approval_status))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->orderBy('start_permission_date', 'desc');

        $records = $query->get();

        $permissionName = $request->filled('permission_id')
            ? MasterEmployeePermission::find($request->permission_id)?->name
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
    }

    public function dailyReportsReport(Request $request): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows($user, 'view_any_employee', 'view_employee'), 404);

        $query = EmployeeDailyReport::query()->with('employee');

        if ($request->filled('from_date')) {
            $query->where('daily_report_date', '>=', Carbon::parse($request->from_date)->toDateString());
        }
        if ($request->filled('to_date')) {
            $query->where('daily_report_date', '<=', Carbon::parse($request->to_date)->toDateString());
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
    }

    public function attendanceLogsReportPdf(Request $request): View
    {
        $user = auth()->user();
        abort_unless(PanelContext::allows(
            $user,
            'view_any_employee_attendance_record',
            'view_employee_attendance_record',
            'view_any_employee',
            'view_employee',
        ), 404);

        $query = AttendanceMachineLog::query()
            ->select(['id', 'attendance_machine_id', 'pin', 'timestamp', 'type'])
            ->with([
                'machine:id,name,master_office_location_id',
                'machine.officeLocation:id,name',
                'employee:id,pin,name',
            ])
            ->when($request->from_date, fn ($q, $date) => $q->where('timestamp', '>=', Carbon::parse($date)->startOfDay()))
            ->when($request->to_date, fn ($q, $date) => $q->where('timestamp', '<=', Carbon::parse($date)->endOfDay()))
            ->when($request->employee_id, function ($q, $id) {
                $ids = is_array($id) ? $id : [$id];
                $pins = Employee::whereIn('id', $ids)->pluck('pin')->filter()->toArray();
                if (! empty($pins)) {
                    $q->whereIn('pin', $pins);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($request->attendance_machine_id, function ($q, $ids) {
                $ids = is_array($ids) ? $ids : [$ids];
                $q->whereIn('attendance_machine_id', $ids);
            })
            ->orderBy('timestamp', 'asc');

        $logs = $query->get();

        $dayMap = [
            'monday' => 'SENIN', 'tuesday' => 'SELASA', 'wednesday' => 'RABU',
            'thursday' => 'KAMIS', 'friday' => 'JUMAT', 'saturday' => 'SABTU', 'sunday' => 'MINGGU',
        ];

        $inTypes = ['0', '3', '4'];
        $outTypes = ['1', '2', '5'];
        $records = collect();

        foreach ($logs as $log) {
            $dateStr = $log->timestamp->toDateString();
            $dayEng = strtolower($log->timestamp->format('l'));
            $dayInd = $dayMap[$dayEng] ?? strtoupper($dayEng);
            $pin = (string) $log->pin;
            $employeeName = $log->employee->name ?? 'TIDAK TERDAFTAR';
            $groupKey = $pin.'|'.$employeeName.'|'.$dateStr;
            $timeValue = $log->timestamp->format('H:i:s');
            $type = (string) $log->type;

            if (! $records->has($groupKey)) {
                $records->put($groupKey, (object) [
                    'date' => $dateStr,
                    'hari_indonesia' => $dayInd,
                    'pin' => $log->pin,
                    'employee_name' => $employeeName,
                    'check_in_time' => null,
                    'check_out_time' => null,
                    'check_in_source_type' => null,
                    'check_out_source_type' => null,
                    'machine_name' => $log->machine?->name ?? '-',
                    'office_location_name' => $log->machine?->officeLocation?->name ?? '-',
                ]);
            }

            $row = $records->get($groupKey);

            if (in_array($type, $inTypes, true)) {
                if ($row->check_in_time === null || $timeValue < $row->check_in_time) {
                    $row->check_in_time = $timeValue;
                    $row->check_in_source_type = $type;
                    if (($row->machine_name ?? '-') === '-') {
                        $row->machine_name = $log->machine?->name ?? '-';
                    }
                    if (($row->office_location_name ?? '-') === '-') {
                        $row->office_location_name = $log->machine?->officeLocation?->name ?? '-';
                    }
                }
            }

            if (in_array($type, $outTypes, true)) {
                if ($row->check_out_time === null || $timeValue > $row->check_out_time) {
                    $row->check_out_time = $timeValue;
                    $row->check_out_source_type = $type;
                    if (($row->machine_name ?? '-') === '-') {
                        $row->machine_name = $log->machine?->name ?? '-';
                    }
                    if (($row->office_location_name ?? '-') === '-') {
                        $row->office_location_name = $log->machine?->officeLocation?->name ?? '-';
                    }
                }
            }
        }

        $records = $records
            ->sortBy([
                ['employee_name', 'asc'],
                ['date', 'asc'],
            ])
            ->values();

        return view('print.attendance-logs', [
            'records' => $records,
            'startDate' => $request->from_date,
            'endDate' => $request->to_date,
            'singleEmployee' => $request->filled('employee_id') ? (
                is_array($request->employee_id)
                    ? (count($request->employee_id) === 1 ? Employee::find($request->employee_id[0])?->name : 'Beberapa Pegawai ('.count($request->employee_id).' Orang)')
                    : Employee::find($request->employee_id)?->name
            ) : false,
            'singleMachine' => $request->filled('attendance_machine_id') ? (
                is_array($request->attendance_machine_id)
                    ? (AttendanceMachine::whereIn('id', $request->attendance_machine_id)->pluck('name')->values()->join(', '))
                    : AttendanceMachine::find($request->attendance_machine_id)?->name
            ) : false,
        ]);
    }
}
