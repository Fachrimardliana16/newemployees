<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use Barryvdh\DomPDF\Facade\Pdf;

class EmployeeReport
{
    public static function generatePDFReport()
    {
        // Generate PDF menggunakan DomPDF dengan orientasi landscape
        $pdf = Pdf::loadView('reports.employee-report', [
            'data' => static::getReportData(),
            'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s')
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'Report_Pegawai_' . now()->format('Y-m-d_H-i-s') . '.pdf');
    }

    public static function generateFilteredPDFReport($departmentId = null, $positionId = null, $statusId = null, $educationId = null)
    {
        // Generate PDF dengan filter menggunakan DomPDF dengan orientasi landscape
        $pdf = Pdf::loadView('reports.employee-report', [
            'data' => static::getFilteredReportData($departmentId, $positionId, $statusId, $educationId),
            'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            'filters' => [
                'department' => $departmentId ? \App\Models\MasterDepartment::find($departmentId)?->name : 'Semua',
                'position' => $positionId ? \App\Models\MasterEmployeePosition::find($positionId)?->name : 'Semua',
                'status' => $statusId ? \App\Models\MasterEmployeeStatusEmployment::find($statusId)?->name : 'Semua',
                'education' => $educationId ? \App\Models\MasterEmployeeEducation::find($educationId)?->name : 'Semua',
            ]
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'Report_Pegawai_Filtered_' . now()->format('Y-m-d_H-i-s') . '.pdf');
    }

    protected static function getFilteredReportData($departmentId = null, $positionId = null, $statusId = null, $educationId = null)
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
