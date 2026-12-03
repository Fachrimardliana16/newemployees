<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeMutation;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePromotion;
use App\Models\EmployeeRetirement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    private function authorizeReportAccess(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->hasRole('superadmin') || $user->hasAnyPermission(['view_any_employee', 'view_employee'])), 404);
    }

    public function careerMovement(Request $request)
    {
        $this->authorizeReportAccess();

        $type = $request->query('type');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $employeeId = $request->query('employee_id');

        $query = $this->getQueryForType($type);
        if (! $query) {
            abort(404, 'Report type not found');
        }

        // Apply Common Filters
        $dateColumn = $this->getDateColumnForType($type);

        $query->when($startDate, fn ($q) => $q->whereDate($dateColumn, '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate($dateColumn, '<=', $endDate))
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->when($request->has('is_applied') && $request->is_applied !== null, fn ($q) => $q->where('is_applied', $request->is_applied));

        $relations = array_merge(['employee'], $this->getRelationsForType($type));
        $data = $query->with($relations)->orderBy($dateColumn, 'desc')->get();

        $title = $this->getTitleForType($type);
        $employeeName = $employeeId ? Employee::find($employeeId)?->name : 'Semua Pegawai';

        $pdf = Pdf::loadView('reports.career-movement', [
            'type' => $type,
            'title' => $title,
            'data' => $data,
            'startDate' => $startDate ? Carbon::parse($startDate)->format('d/m/Y') : '-',
            'endDate' => $endDate ? Carbon::parse($endDate)->format('d/m/Y') : '-',
            'employeeName' => $employeeName,
            'dateColumn' => $dateColumn,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($type.'_report_'.now()->format('Ymd').'.pdf');
    }

    protected function getQueryForType($type)
    {
        return match ($type) {
            'promotion' => EmployeePromotion::query(),
            'mutation' => EmployeeMutation::query(),
            'retirement' => EmployeeRetirement::query(),
            'appointment' => EmployeeAppointment::query(),
            'psi' => EmployeePeriodicSalaryIncrease::query(),
            'career_movement' => EmployeeCareerMovement::query(),
            default => null,
        };
    }

    protected function getDateColumnForType($type)
    {
        return match ($type) {
            'promotion' => 'promotion_date',
            'mutation' => 'mutation_date',
            'retirement' => 'retirement_date',
            'appointment' => 'appointment_date',
            'psi' => 'date_periodic_salary_increase',
            'career_movement' => 'movement_date',
            default => 'created_at',
        };
    }

    protected function getRelationsForType($type)
    {
        return match ($type) {
            'promotion' => ['oldSalaryGrade', 'newSalaryGrade'],
            'mutation' => [
                'oldDepartment', 'newDepartment',
                'oldSubDepartment', 'newSubDepartment',
                'oldPosition', 'newPosition',
            ],
            'appointment' => ['newEmploymentStatus', 'oldEmploymentStatus'],
            'psi' => ['oldSalaryGrade', 'newSalaryGrade', 'newServiceGrade'],
            'career_movement' => [
                'oldDepartment', 'newDepartment',
                'oldSubDepartment', 'newSubDepartment',
                'oldPosition', 'newPosition',
            ],
            default => [],
        };
    }

    protected function getTitleForType($type)
    {
        return match ($type) {
            'promotion' => 'Laporan Kenaikan Golongan',
            'mutation' => 'Laporan Mutasi Pegawai',
            'retirement' => 'Laporan Pensiun Pegawai',
            'appointment' => 'Laporan Pengangkatan Pegawai',
            'psi' => 'Laporan Kenaikan Gaji Berkala (KGB)',
            'career_movement' => 'Laporan Promosi & Demosi Pegawai',
            default => 'Laporan Operasional Pegawai',
        };
    }

    public function careerSchedule(Request $request)
    {
        $this->authorizeReportAccess();

        $year = $request->query('year', now()->addYear()->year);

        $employees = Employee::with(['grade', 'position', 'serviceGrade'])
            ->dueForCareerActionInYear($year)
            ->get();

        // 1. Group KGB by month
        $kgbData = $employees->filter(fn ($e) => optional($e->next_kgb_date)->year == $year)
            ->groupBy(fn ($e) => $e->next_kgb_date->format('m'))
            ->sortKeys();

        // 2. Group Promotion by month
        $promoData = $employees->filter(fn ($e) => optional($e->next_promotion_date)->year == $year)
            ->groupBy(fn ($e) => $e->next_promotion_date->format('m'))
            ->sortKeys();

        $pdf = Pdf::loadView('reports.career-schedule', [
            'year' => $year,
            'kgbData' => $kgbData,
            'promoData' => $promoData,
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Jadwal_KGB_Golongan_'.$year.'.pdf');
    }

    public function kgbSchedule(Request $request)
    {
        $this->authorizeReportAccess();

        $year = $request->query('year', now()->year);

        $employees = Employee::with(['grade', 'position', 'serviceGrade'])
            ->dueForKgbInYear($year)
            ->get();

        $kgbData = $employees->groupBy(fn ($e) => $e->next_kgb_date->format('m'))
            ->sortKeys();

        $pdf = Pdf::loadView('reports.kgb-schedule', [
            'year' => $year,
            'kgbData' => $kgbData,
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Jadwal_KGB_'.$year.'.pdf');
    }

    public function promotionSchedule(Request $request)
    {
        $this->authorizeReportAccess();

        $year = $request->query('year', now()->year);

        $employees = Employee::with(['grade', 'position', 'serviceGrade'])
            ->dueForPromotionInYear($year)
            ->get();

        $promoData = $employees->groupBy(fn ($e) => $e->next_promotion_date->format('m'))
            ->sortKeys();

        $pdf = Pdf::loadView('reports.promotion-schedule', [
            'year' => $year,
            'promoData' => $promoData,
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Jadwal_Kenaikan_Golongan_'.$year.'.pdf');
    }

    public function contractSchedule(Request $request)
    {
        $this->authorizeReportAccess();

        $year = $request->query('year', now()->year);

        $agreements = EmployeeAgreement::with(['employee', 'department', 'masterAgreement'])
            ->dueToExpireInYear($year)
            ->get();

        $contractData = $agreements->groupBy(fn ($e) => $e->agreement_date_end->format('m'))
            ->sortKeys();

        $pdf = Pdf::loadView('reports.contract-schedule', [
            'year' => $year,
            'contractData' => $contractData,
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Jadwal_Habis_Kontrak_'.$year.'.pdf');
    }

    public function employeeAgreementReport(Request $request)
    {
        $this->authorizeReportAccess();

        $agreements = EmployeeAgreement::with([
            'masterAgreement',
            'employeePosition',
            'employmentStatus',
            'education',
            'basicSalaryGrade',
            'department',
            'subDepartment',
        ])->get();

        $matches = fn ($agreement, array $needles): bool => $agreement->masterAgreement
            && collect($needles)->contains(fn (string $needle): bool => stripos((string) $agreement->masterAgreement->name, $needle) !== false);

        $contractStats = [
            'PKWT' => $agreements->filter(fn ($agreement): bool => $matches($agreement, ['PKWT', 'Kontrak', 'Waktu Tertentu']))->count(),
            'PKWTT' => $agreements->filter(fn ($agreement): bool => $matches($agreement, ['PKWTT', 'Tetap', 'Waktu Tidak Tertentu']))->count(),
        ];

        $positionStats = [
            'staff' => $agreements->filter(fn ($agreement): bool => in_array($agreement->employeePosition?->name, ['Staff', 'Staf'], true))->count(),
            'kepala_sub_bagian' => $agreements->filter(fn ($agreement): bool => stripos((string) $agreement->employeePosition?->name, 'Kepala Sub') !== false)->count(),
            'kepala_bagian' => $agreements->filter(fn ($agreement): bool => stripos((string) $agreement->employeePosition?->name, 'Kepala Bagian') !== false)->count(),
            'direksi' => $agreements->filter(fn ($agreement): bool => stripos((string) $agreement->employeePosition?->name, 'Direktur') !== false)->count(),
        ];

        $pdf = Pdf::loadView('reports.employee-agreement-report', [
            'data' => [
                'agreements' => $agreements,
                'contract_stats' => $contractStats,
                'position_stats' => $positionStats,
                'total_agreements' => $agreements->count(),
            ],
            'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Report_Kontrak_Pegawai_'.now()->format('Y-m-d_H-i-s').'.pdf');
    }
}
