<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeMutation;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePromotion;
use App\Models\EmployeeRetirement;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applies approved career/employment records to the employee profile.
 *
 * The generic staff CRUD only stores the proposal. This service is the single
 * place that performs the realisation so the panel and Filament cannot drift.
 */
class EmployeeCareerService
{
    public function apply(string $module, Model $record): void
    {
        DB::transaction(function () use ($module, $record): void {
            match ($module) {
                'pengangkatan' => $this->applyAppointment($record),
                'mutasi' => $this->applyMutation($record),
                'kgb' => $this->applyPeriodicSalaryIncrease($record),
                'kenaikan-golongan' => $this->applyPromotion($record),
                'promosi-demosi' => $this->applyCareerMovement($record),
                'pensiun' => $this->applyRetirement($record),
                default => throw new RuntimeException('Modul tidak mendukung realisasi.'),
            };
        });
    }

    private function applyAppointment(EmployeeAppointment $record): void
    {
        $employee = $this->employee($record->employee_id);

        $data = [
            'employment_status_id' => $record->new_employment_status_id,
            'basic_salary_id' => $record->employee_grade_id ?: $employee->basic_salary_id,
            'employee_service_grade_id' => $record->employee_service_grade_id ?: $employee->employee_service_grade_id,
            'grade_date_start' => $record->appointment_date,
        ];

        $status = MasterEmployeeStatusEmployment::query()->find($record->new_employment_status_id);

        if ($status && $status->name === 'Pegawai Tetap') {
            $data['permanent_appointment_date'] = $record->appointment_date;
        }

        $employee->update($data);

        $activeAgreements = EmployeeAgreement::query()
            ->where('is_active', true)
            ->where(function ($query) use ($employee): void {
                $query->where('employees_id', $employee->id);

                if (filled($employee->email)) {
                    $query->orWhere(function ($emailQuery) use ($employee): void {
                        $emailQuery->whereNull('employees_id')
                            ->where('email', $employee->email);
                    });
                }
            });

        $activeAgreements->update(['is_active' => false]);

        $this->markApplied($record);
    }

    private function applyMutation(EmployeeMutation $record): void
    {
        $this->employee($record->employee_id)->update(array_merge(
            $this->departmentColumns($record->new_department_id ? (int) $record->new_department_id : null),
            [
                'sub_department_id' => $record->new_sub_department_id,
                'employee_position_id' => $record->new_position_id,
            ]
        ));

        $this->markApplied($record);
    }

    private function applyPeriodicSalaryIncrease(EmployeePeriodicSalaryIncrease $record): void
    {
        $employee = $this->employee($record->employee_id);

        $employee->update([
            'basic_salary_id' => $record->new_basic_salary_id ?: $employee->basic_salary_id,
            'employee_service_grade_id' => $record->new_employee_service_grade_id ?: $employee->employee_service_grade_id,
            'periodic_salary_date_start' => $record->date_periodic_salary_increase ?: now()->toDateString(),
        ]);

        $this->markApplied($record);
    }

    private function applyPromotion(EmployeePromotion $record): void
    {
        $employee = $this->employee($record->employee_id);
        $mkgZero = MasterEmployeeServiceGrade::query()->where('service_grade', 0)->first();

        $employee->update([
            'basic_salary_id' => $record->new_basic_salary_id ?: $employee->basic_salary_id,
            'employee_service_grade_id' => $mkgZero?->id ?: $employee->employee_service_grade_id,
            'grade_date_start' => $record->promotion_date,
            'grade_date_end' => null,
        ]);

        $this->markApplied($record, [
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
    }

    private function applyCareerMovement(EmployeeCareerMovement $record): void
    {
        $this->employee($record->employee_id)->update(array_merge(
            $this->departmentColumns($record->new_department_id ? (int) $record->new_department_id : null),
            [
                'sub_department_id' => $record->new_sub_department_id,
                'employee_position_id' => $record->new_position_id,
            ]
        ));

        $this->markApplied($record);
    }

    private function applyRetirement(EmployeeRetirement $record): void
    {
        $employee = $this->employee($record->employee_id);
        $pensionStatus = MasterEmployeeStatusEmployment::query()->where('name', 'Pensiun')->first();

        $employee->update([
            'employment_status_id' => $pensionStatus?->id ?: $employee->employment_status_id,
            'bpjs_kes_status' => 'Non-Aktif',
            'bpjs_tk_status' => 'Non-Aktif',
            'dapenma_status' => 'Non-Aktif',
            'agreement_date_end' => $record->retirement_date,
        ]);

        $targetUser = null;

        if ($employee->account_user_id) {
            $targetUser = $employee->accountUser;
        } elseif ($employee->users_id && $employee->user && ! $employee->user->hasAnyRole(['superadmin', 'admin'])) {
            $targetUser = $employee->user;
        }

        if ($targetUser && ! $targetUser->hasAnyRole(['superadmin', 'admin'])) {
            User::query()->whereKey($targetUser->id)->update(['is_active' => false]);
        }

        $this->markApplied($record, [
            'approval_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
    }

    /**
     * @return array{departments_id: int|null, bagian_id: int|null, cabang_id: int|null, unit_id: int|null}
     */
    private function departmentColumns(?int $departmentId): array
    {
        $columns = [
            'departments_id' => $departmentId,
            'bagian_id' => null,
            'cabang_id' => null,
            'unit_id' => null,
        ];

        if (! $departmentId) {
            return $columns;
        }

        $department = MasterDepartment::query()->find($departmentId);
        $type = strtolower(trim((string) $department?->type));

        if ($type === 'bagian') {
            $columns['bagian_id'] = $departmentId;
        } elseif ($type === 'cabang') {
            $columns['cabang_id'] = $departmentId;
        } elseif ($type === 'unit') {
            $columns['unit_id'] = $departmentId;
        }

        return $columns;
    }

    private function employee(mixed $employeeId): Employee
    {
        $employee = Employee::query()->find($employeeId);

        if (! $employee) {
            throw new RuntimeException('Pegawai tidak ditemukan.');
        }

        return $employee;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function markApplied(Model $record, array $extra = []): void
    {
        $record->update(array_merge($extra, [
            'is_applied' => true,
            'applied_at' => now(),
            'applied_by' => Auth::id(),
        ]));
    }
}
