<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // employee_attendance_records
        $this->addIndexIfMissing('employee_attendance_records', ['pin', 'attendance_time'], 'idx_att_pin_time');
        $this->addIndexIfMissing('employee_attendance_records', ['attendance_time', 'state'], 'idx_att_time_state');
        $this->addIndexIfMissing('employee_attendance_records', ['pin', 'state', 'attendance_time'], 'idx_att_pin_state_time');

        // employee_permissions
        $this->addIndexIfMissing('employee_permissions', ['employee_id', 'approval_status', 'start_permission_date'], 'idx_perm_emp_status_start');
        $this->addIndexIfMissing('employee_permissions', ['approval_status', 'start_permission_date', 'end_permission_date'], 'idx_perm_status_dates');

        // employee_payrolls
        $this->addIndexIfMissing('employee_payrolls', ['employee_id', 'payroll_period'], 'idx_payroll_emp_period');
        $this->addIndexIfMissing('employee_payrolls', ['payroll_period', 'payment_status'], 'idx_payroll_period_status');

        // employee_daily_reports
        $this->addIndexIfMissing('employee_daily_reports', ['employee_id', 'daily_report_date'], 'idx_daily_emp_date');

        // employee_agreement
        $this->addIndexIfMissing('employee_agreement', ['employees_id', 'is_active'], 'idx_agree_emp_active');
        $this->addIndexIfMissing('employee_agreement', ['is_active', 'agreement_date_end'], 'idx_agree_active_end');

        // attendance_special_schedules
        $this->addIndexIfMissing('attendance_special_schedules', ['employee_id', 'date'], 'idx_spec_sched_emp_date');

        // employees
        $this->addIndexIfMissing('employees', ['employment_status_id', 'deleted_at'], 'idx_emp_status_deleted');
        $this->addIndexIfMissing('employees', ['departments_id', 'deleted_at'], 'idx_emp_dept_deleted');
        $this->addIndexIfMissing('employees', ['next_kgb_date'], 'idx_emp_next_kgb');
        $this->addIndexIfMissing('employees', ['next_promotion_date'], 'idx_emp_next_promo');
        $this->addIndexIfMissing('employees', ['agreement_date_end'], 'idx_emp_agree_end');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('employee_attendance_records', 'idx_att_pin_time');
        $this->dropIndexIfExists('employee_attendance_records', 'idx_att_time_state');
        $this->dropIndexIfExists('employee_attendance_records', 'idx_att_pin_state_time');

        $this->dropIndexIfExists('employee_permissions', 'idx_perm_emp_status_start');
        $this->dropIndexIfExists('employee_permissions', 'idx_perm_status_dates');

        $this->dropIndexIfExists('employee_payrolls', 'idx_payroll_emp_period');
        $this->dropIndexIfExists('employee_payrolls', 'idx_payroll_period_status');

        $this->dropIndexIfExists('employee_daily_reports', 'idx_daily_emp_date');

        $this->dropIndexIfExists('employee_agreement', 'idx_agree_emp_active');
        $this->dropIndexIfExists('employee_agreement', 'idx_agree_active_end');

        $this->dropIndexIfExists('attendance_special_schedules', 'idx_spec_sched_emp_date');

        $this->dropIndexIfExists('employees', 'idx_emp_status_deleted');
        $this->dropIndexIfExists('employees', 'idx_emp_dept_deleted');
        $this->dropIndexIfExists('employees', 'idx_emp_next_kgb');
        $this->dropIndexIfExists('employees', 'idx_emp_next_promo');
        $this->dropIndexIfExists('employees', 'idx_emp_agree_end');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumns($table, $columns)) {
            return;
        }

        $indexes = Schema::getIndexes($table);
        $targetColumns = array_map('strtolower', $columns);

        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return;
            }

            $existingColumns = array_map('strtolower', $index['columns'] ?? []);
            if ($existingColumns === $targetColumns) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
                    $blueprint->dropIndex($indexName);
                });

                return;
            }
        }
    }
};
