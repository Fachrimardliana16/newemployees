<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_attendance_records', function (Blueprint $table): void {
            $table->index(['office_location_id', 'attendance_time'], 'ear_office_time_idx');
            $table->index(['attendance_status', 'attendance_time'], 'ear_status_time_idx');
            $table->index('deleted_at', 'ear_deleted_idx');
        });

        Schema::table('employee_permissions', function (Blueprint $table): void {
            $table->index(['employee_id', 'start_permission_date', 'end_permission_date'], 'ep_employee_dates_idx');
            $table->index(['approval_status', 'start_permission_date'], 'ep_status_start_idx');
            $table->index('deleted_at', 'ep_deleted_idx');
        });

        Schema::table('attendance_machine_logs', function (Blueprint $table): void {
            $table->index('timestamp', 'aml_timestamp_idx');
            $table->index(['attendance_machine_id', 'timestamp'], 'aml_machine_timestamp_idx');
            $table->index('deleted_at', 'aml_deleted_idx');
        });

        Schema::table('attendance_machines', function (Blueprint $table): void {
            $table->index('last_heard_at', 'am_last_heard_idx');
        });

        Schema::table('employee_daily_reports', function (Blueprint $table): void {
            $table->index('daily_report_date', 'edr_date_idx');
            $table->index(['employee_id', 'daily_report_date'], 'edr_employee_date_idx');
            $table->index('deleted_at', 'edr_deleted_idx');
        });

        Schema::table('attendance_special_schedules', function (Blueprint $table): void {
            $table->index('date', 'ass_date_idx');
            $table->index(['date', 'is_working'], 'ass_date_working_idx');
        });

        Schema::table('employee_assignment_letters', function (Blueprint $table): void {
            $table->index(['start_date', 'end_date'], 'eal_dates_idx');
            $table->index(['assigning_employee_id', 'start_date'], 'eal_employee_start_idx');
            $table->index('status', 'eal_status_idx');
            $table->index('deleted_at', 'eal_deleted_idx');
        });

        Schema::table('employee_business_travel_letters', function (Blueprint $table): void {
            $table->index(['start_date', 'end_date'], 'ebtl_dates_idx');
            $table->index(['employee_id', 'start_date'], 'ebtl_employee_start_idx');
            $table->index('status', 'ebtl_status_idx');
            $table->index('deleted_at', 'ebtl_deleted_idx');
        });
    }

    public function down(): void
    {
        Schema::table('employee_attendance_records', function (Blueprint $table): void {
            $table->dropIndex('ear_office_time_idx');
            $table->dropIndex('ear_status_time_idx');
            $table->dropIndex('ear_deleted_idx');
        });

        Schema::table('employee_permissions', function (Blueprint $table): void {
            $table->dropIndex('ep_employee_dates_idx');
            $table->dropIndex('ep_status_start_idx');
            $table->dropIndex('ep_deleted_idx');
        });

        Schema::table('attendance_machine_logs', function (Blueprint $table): void {
            $table->dropIndex('aml_timestamp_idx');
            $table->dropIndex('aml_machine_timestamp_idx');
            $table->dropIndex('aml_deleted_idx');
        });

        Schema::table('attendance_machines', function (Blueprint $table): void {
            $table->dropIndex('am_last_heard_idx');
        });

        Schema::table('employee_daily_reports', function (Blueprint $table): void {
            $table->dropIndex('edr_date_idx');
            $table->dropIndex('edr_employee_date_idx');
            $table->dropIndex('edr_deleted_idx');
        });

        Schema::table('attendance_special_schedules', function (Blueprint $table): void {
            $table->dropIndex('ass_date_idx');
            $table->dropIndex('ass_date_working_idx');
        });

        Schema::table('employee_assignment_letters', function (Blueprint $table): void {
            $table->dropIndex('eal_dates_idx');
            $table->dropIndex('eal_employee_start_idx');
            $table->dropIndex('eal_status_idx');
            $table->dropIndex('eal_deleted_idx');
        });

        Schema::table('employee_business_travel_letters', function (Blueprint $table): void {
            $table->dropIndex('ebtl_dates_idx');
            $table->dropIndex('ebtl_employee_start_idx');
            $table->dropIndex('ebtl_status_idx');
            $table->dropIndex('ebtl_deleted_idx');
        });
    }
};
