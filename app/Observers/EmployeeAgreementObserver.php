<?php

namespace App\Observers;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use Carbon\Carbon;

class EmployeeAgreementObserver
{
    /**
     * Handle the EmployeeAgreement "creating" event.
     */
    public function creating(EmployeeAgreement $employeeAgreement): void
    {
        // Jika tanggal mulai ada tapi tanggal berakhir kosong, set otomatis 2 tahun
        if ($employeeAgreement->agreement_date_start && !$employeeAgreement->agreement_date_end) {
            $employeeAgreement->agreement_date_end = Carbon::parse($employeeAgreement->agreement_date_start)->addYears(2);
        }
    }

    /**
     * Handle the EmployeeAgreement "created" event.
     */
    public function created(EmployeeAgreement $employeeAgreement): void
    {
        // A contract that already points at an employee is a record of that
        // employee's contract. It must not overwrite the employee profile or
        // reassign the employee's login account.
        if ($employeeAgreement->employees_id) {
            return;
        }

        $this->createEmployeeFromAgreement($employeeAgreement);
    }

    /**
     * Handle the EmployeeAgreement "updating" event.
     */
    public function updating(EmployeeAgreement $employeeAgreement): void
    {
        // Jika tanggal mulai berubah dan tanggal berakhir tidak diubah secara eksplisit, update otomatis 2 tahun
        if ($employeeAgreement->isDirty('agreement_date_start') && $employeeAgreement->agreement_date_start && ! $employeeAgreement->isDirty('agreement_date_end')) {
            $employeeAgreement->agreement_date_end = Carbon::parse($employeeAgreement->agreement_date_start)->addYears(2);
        }
    }

    /**
     * Handle the EmployeeAgreement "updated" event.
     */
    public function updated(EmployeeAgreement $employeeAgreement): void
    {
        // Contract edits (renewal, active flag, documents) must never rewrite
        // the employee profile. Real employment changes go through the
        // mutation/appointment realisation service.
    }

    /**
     * Create an employee for a contract that is not linked to an employee yet.
     *
     * This supports the recruitment flow. Existing employees are matched by
     * email only, never by a display name, and the login account is linked
     * later by the recruitment workflow.
     */
    private function createEmployeeFromAgreement(EmployeeAgreement $employeeAgreement): void
    {
        $email = trim((string) $employeeAgreement->email);

        $employee = $email !== ''
            ? Employee::query()->where('email', $email)->first()
            : null;

        if ($employee) {
            $employeeAgreement->forceFill(['employees_id' => $employee->id])->saveQuietly();

            return;
        }

        $employeeData = [
            'name' => $employeeAgreement->name,
            'place_birth' => $employeeAgreement->place_birth,
            'date_birth' => $employeeAgreement->date_birth,
            'gender' => $employeeAgreement->gender,
            'marital_status' => $employeeAgreement->marital_status,
            'address' => $employeeAgreement->address,
            'phone_number' => $employeeAgreement->phone_number,
            'email' => $employeeAgreement->email,
            'employment_status_id' => $employeeAgreement->employment_status_id,
            'master_employee_agreement_id' => $employeeAgreement->agreement_id,
            'agreement_date_start' => $employeeAgreement->agreement_date_start,
            'agreement_date_end' => $employeeAgreement->agreement_date_end,
            'basic_salary_id' => $employeeAgreement->basic_salary_id,
            'non_permanent_salary_id' => $employeeAgreement->non_permanent_salary_id,
            'employee_position_id' => $employeeAgreement->employee_position_id,
            'employee_education_id' => $employeeAgreement->employee_education_id,
            'departments_id' => $employeeAgreement->departments_id,
            'grade_date_start' => $employeeAgreement->agreement_date_start,
            'grade_date_end' => $employeeAgreement->agreement_date_end,
            'entry_date' => $employeeAgreement->agreement_date_start,
            'leave_balance' => 12,
            'users_id' => $employeeAgreement->users_id ?: auth()->id(),
        ];

        if ($employeeAgreement->sub_department_id) {
            $employeeData['sub_department_id'] = $employeeAgreement->sub_department_id;
        }

        $employeeData['nippam'] = Employee::generateNippam($employeeAgreement->date_birth);
        $employeeData['pin'] = Employee::generatePin();

        $employee = Employee::create($employeeData);

        $employeeAgreement->forceFill(['employees_id' => $employee->id])->saveQuietly();
    }
}
