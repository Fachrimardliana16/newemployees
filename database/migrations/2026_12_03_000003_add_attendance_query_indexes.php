<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndex('employee_attendance_records', ['office_location_id', 'attendance_time'], 'ear_office_time_idx');
        $this->addIndex('employee_attendance_records', ['attendance_status', 'attendance_time'], 'ear_status_time_idx');
        $this->addIndex('employee_attendance_records', 'deleted_at', 'ear_deleted_idx');

        $this->addIndex('employee_permissions', ['employee_id', 'start_permission_date', 'end_permission_date'], 'ep_employee_dates_idx');
        $this->addIndex('employee_permissions', ['approval_status', 'start_permission_date'], 'ep_status_start_idx');
        $this->addIndex('employee_permissions', 'deleted_at', 'ep_deleted_idx');

        $this->addIndex('attendance_machine_logs', 'timestamp', 'aml_timestamp_idx');
        $this->addIndex('attendance_machine_logs', ['attendance_machine_id', 'timestamp'], 'aml_machine_timestamp_idx');
        $this->addIndex('attendance_machine_logs', 'deleted_at', 'aml_deleted_idx');

        $this->addIndex('attendance_machines', 'last_heard_at', 'am_last_heard_idx');

        $this->addIndex('employee_daily_reports', 'daily_report_date', 'edr_date_idx');
        $this->addIndex('employee_daily_reports', ['employee_id', 'daily_report_date'], 'edr_employee_date_idx');
        $this->addIndex('employee_daily_reports', 'deleted_at', 'edr_deleted_idx');

        $this->addIndex('attendance_special_schedules', 'date', 'ass_date_idx');
        $this->addIndex('attendance_special_schedules', ['date', 'is_working'], 'ass_date_working_idx');

        $this->addIndex('employee_assignment_letters', ['start_date', 'end_date'], 'eal_dates_idx');
        $this->addIndex('employee_assignment_letters', ['assigning_employee_id', 'start_date'], 'eal_employee_start_idx');
        $this->addIndex('employee_assignment_letters', 'status', 'eal_status_idx');
        $this->addIndex('employee_assignment_letters', 'deleted_at', 'eal_deleted_idx');

        $this->addIndex('employee_business_travel_letters', ['start_date', 'end_date'], 'ebtl_dates_idx');
        $this->addIndex('employee_business_travel_letters', ['employee_id', 'start_date'], 'ebtl_employee_start_idx');
        $this->addIndex('employee_business_travel_letters', 'status', 'ebtl_status_idx');
        $this->addIndex('employee_business_travel_letters', 'deleted_at', 'ebtl_deleted_idx');
    }

    public function down(): void
    {
        $this->dropIndex('employee_attendance_records', 'ear_office_time_idx');
        $this->dropIndex('employee_attendance_records', 'ear_status_time_idx');
        $this->dropIndex('employee_attendance_records', 'ear_deleted_idx');

        $this->dropIndex('employee_permissions', 'ep_employee_dates_idx');
        $this->dropIndex('employee_permissions', 'ep_status_start_idx');
        $this->dropIndex('employee_permissions', 'ep_deleted_idx');

        $this->dropIndex('attendance_machine_logs', 'aml_timestamp_idx');
        $this->dropIndex('attendance_machine_logs', 'aml_machine_timestamp_idx');
        $this->dropIndex('attendance_machine_logs', 'aml_deleted_idx');

        $this->dropIndex('attendance_machines', 'am_last_heard_idx');

        $this->dropIndex('employee_daily_reports', 'edr_date_idx');
        $this->dropIndex('employee_daily_reports', 'edr_employee_date_idx');
        $this->dropIndex('employee_daily_reports', 'edr_deleted_idx');

        $this->dropIndex('attendance_special_schedules', 'ass_date_idx');
        $this->dropIndex('attendance_special_schedules', 'ass_date_working_idx');

        $this->dropIndex('employee_assignment_letters', 'eal_dates_idx');
        $this->dropIndex('employee_assignment_letters', 'eal_employee_start_idx');
        $this->dropIndex('employee_assignment_letters', 'eal_status_idx');
        $this->dropIndex('employee_assignment_letters', 'eal_deleted_idx');

        $this->dropIndex('employee_business_travel_letters', 'ebtl_dates_idx');
        $this->dropIndex('employee_business_travel_letters', 'ebtl_employee_start_idx');
        $this->dropIndex('employee_business_travel_letters', 'ebtl_status_idx');
        $this->dropIndex('employee_business_travel_letters', 'ebtl_deleted_idx');
    }

    /**
     * @param  string|array<int, string>  $columns
     */
    private function addIndex(string $table, string|array $columns, string $name): void
    {
        if (Schema::hasIndex($table, $name) || Schema::hasIndex($table, $columns)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndex(string $table, string $name): void
    {
        if (! Schema::hasIndex($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name): void {
            $blueprint->dropIndex($name);
        });
    }
};
