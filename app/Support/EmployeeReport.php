<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class EmployeeReport
{
    public static function generatePDFReport()
    {
        static::preparePdfGeneration();

        try {
            $pdf = Pdf::loadView('reports.employee-report', [
                'data' => static::getReportData(),
                'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ])->setPaper('a4', 'landscape');

            $output = $pdf->output();
        } catch (\Throwable $e) {
            static::logPdfFailure($e);

            abort(500, 'Gagal membuat laporan PDF pegawai.');
        }

        return response()->streamDownload(function () use ($output) {
            echo $output;
        }, 'Report_Pegawai_' . now()->format('Y-m-d_H-i-s') . '.pdf');
    }

    public static function generateFilteredPDFReport($departmentId = null, $positionId = null, $statusId = null, $educationId = null, $gradeId = null, $gender = null)
    {
        static::preparePdfGeneration();

        try {
            $pdf = Pdf::loadView('reports.employee-report', [
                'data' => static::getFilteredReportData($departmentId, $positionId, $statusId, $educationId, $gradeId, $gender),
                'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
                'filters' => [
                    'department' => $departmentId ? MasterDepartment::find($departmentId)?->name : 'Semua',
                    'position' => $positionId ? MasterEmployeePosition::find($positionId)?->name : 'Semua',
                    'status' => $statusId ? MasterEmployeeStatusEmployment::find($statusId)?->name : 'Semua',
                    'education' => $educationId ? MasterEmployeeEducation::find($educationId)?->name : 'Semua',
                    'grade' => $gradeId ? MasterEmployeeGrade::find($gradeId)?->name : 'Semua',
                    'gender' => match ($gender) {
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                        default => 'Semua',
                    },
                ],
            ])->setPaper('a4', 'landscape');

            $output = $pdf->output();
        } catch (\Throwable $e) {
            static::logPdfFailure($e);

            abort(500, 'Gagal membuat laporan PDF pegawai.');
        }

        return response()->streamDownload(function () use ($output) {
            echo $output;
        }, 'Report_Pegawai_Filtered_' . now()->format('Y-m-d_H-i-s') . '.pdf');
    }

    /**
     * DomPDF renders the whole report in memory. Large employee lists can
     * exhaust the default PHP limit before the download even starts.
     */
    private static function preparePdfGeneration(): void
    {
        $limit = static::memoryLimitInBytes((string) ini_get('memory_limit'));

        if ($limit !== -1 && $limit < 536870912) {
            @ini_set('memory_limit', '512M');
        }

        @set_time_limit(300);
    }

    private static function memoryLimitInBytes(string $limit): int
    {
        $limit = trim($limit);

        if ($limit === '' || $limit === '-1') {
            return -1;
        }

        $value = (int) $limit;

        return match (strtolower(substr($limit, -1))) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    private static function logPdfFailure(\Throwable $e): void
    {
        Log::error('Gagal membuat laporan PDF pegawai.', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }

    protected static function getFilteredReportData($departmentId = null, $positionId = null, $statusId = null, $educationId = null, $gradeId = null, $gender = null)
    {
        $query = Employee::with([
            'department',
            'subDepartment',
            'position',
            'employmentStatus',
            'education',
            'grade'
        ]);        // Apply filters
        if ($departmentId) {
            $query->where('departments_id', $departmentId);
        }
        if ($positionId) {
            $query->where('employee_position_id', $positionId);
        }
        if ($statusId) {
            $query->where('employment_status_id', $statusId);
        }
        if ($educationId) {
            $query->where('employee_education_id', $educationId);
        }
        if ($gradeId) {
            $query->where('basic_salary_id', $gradeId);
        }
        if (in_array($gender, ['male', 'female'], true)) {
            $query->where('gender', $gender);
        }

        $employees = $query->get();

        // Hitung statistik berdasarkan status kepegawaian
        $statusStats = [
            'permanent' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'tetap') !== false;
            })->count(),
            'contract' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'kontrak') !== false;
            })->count(),
            'probation' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'percobaan') !== false;
            })->count(),
        ];

        // Hitung statistik berdasarkan departemen
        $departmentStats = $employees->groupBy('department.name')
            ->map(function ($group) {
                return $group->count();
            })
            ->sortDesc()
            ->take(5); // Ambil 5 departemen terbesar

        return [
            'employees' => $employees,
            'status_stats' => $statusStats,
            'department_stats' => $departmentStats,
            'total_employees' => $employees->count(),
        ];
    }

    protected static function getReportData()
    {
        $employees = Employee::with([
            'department',
            'subDepartment',
            'position',
            'employmentStatus',
            'education'
        ])->get();        // Hitung statistik berdasarkan status kepegawaian
        $statusStats = [
            'permanent' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'tetap') !== false;
            })->count(),
            'contract' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'kontrak') !== false;
            })->count(),
            'probation' => $employees->filter(function ($employee) {
                return $employee->employmentStatus &&
                    stripos($employee->employmentStatus->name, 'percobaan') !== false;
            })->count(),
        ];

        // Hitung statistik berdasarkan departemen
        $departmentStats = $employees->groupBy('department.name')
            ->map(function ($group) {
                return $group->count();
            })
            ->sortDesc()
            ->take(5); // Ambil 5 departemen terbesar

        return [
            'employees' => $employees,
            'status_stats' => $statusStats,
            'department_stats' => $departmentStats,
            'total_employees' => $employees->count(),
        ];
    }

}
