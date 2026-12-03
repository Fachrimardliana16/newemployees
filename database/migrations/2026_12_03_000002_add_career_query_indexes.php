<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_agreement', function (Blueprint $table): void {
            $table->index('agreement_date_start', 'emp_agr_start_idx');
            $table->index('agreement_date_end', 'emp_agr_end_idx');
            $table->index('is_active', 'emp_agr_active_idx');
        });

        Schema::table('employee_appointments', function (Blueprint $table): void {
            $table->index('appointment_date', 'emp_app_date_idx');
            $table->index('is_applied', 'emp_app_applied_idx');
        });

        Schema::table('employee_mutations', function (Blueprint $table): void {
            $table->index('mutation_date', 'emp_mut_date_idx');
            $table->index('is_applied', 'emp_mut_applied_idx');
        });

        Schema::table('employee_periodic_salary_increase', function (Blueprint $table): void {
            $table->index('date_periodic_salary_increase', 'emp_kgb_date_idx');
            $table->index('is_applied', 'emp_kgb_applied_idx');
        });

        Schema::table('employee_promotions', function (Blueprint $table): void {
            $table->index('promotion_date', 'emp_prom_date_idx');
            $table->index('status', 'emp_prom_status_idx');
            $table->index('is_applied', 'emp_prom_applied_idx');
        });

        Schema::table('employee_career_movements', function (Blueprint $table): void {
            $table->index('movement_date', 'emp_move_date_idx');
            $table->index('type', 'emp_move_type_idx');
            $table->index('is_applied', 'emp_move_applied_idx');
        });

        Schema::table('employee_retirements', function (Blueprint $table): void {
            $table->index('retirement_date', 'emp_ret_date_idx');
            $table->index('approval_status', 'emp_ret_status_idx');
            $table->index('is_applied', 'emp_ret_applied_idx');
            $table->index('created_at', 'emp_ret_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('employee_agreement', function (Blueprint $table): void {
            $table->dropIndex('emp_agr_start_idx');
            $table->dropIndex('emp_agr_end_idx');
            $table->dropIndex('emp_agr_active_idx');
        });

        Schema::table('employee_appointments', function (Blueprint $table): void {
            $table->dropIndex('emp_app_date_idx');
            $table->dropIndex('emp_app_applied_idx');
        });

        Schema::table('employee_mutations', function (Blueprint $table): void {
            $table->dropIndex('emp_mut_date_idx');
            $table->dropIndex('emp_mut_applied_idx');
        });

        Schema::table('employee_periodic_salary_increase', function (Blueprint $table): void {
            $table->dropIndex('emp_kgb_date_idx');
            $table->dropIndex('emp_kgb_applied_idx');
        });

        Schema::table('employee_promotions', function (Blueprint $table): void {
            $table->dropIndex('emp_prom_date_idx');
            $table->dropIndex('emp_prom_status_idx');
            $table->dropIndex('emp_prom_applied_idx');
        });

        Schema::table('employee_career_movements', function (Blueprint $table): void {
            $table->dropIndex('emp_move_date_idx');
            $table->dropIndex('emp_move_type_idx');
            $table->dropIndex('emp_move_applied_idx');
        });

        Schema::table('employee_retirements', function (Blueprint $table): void {
            $table->dropIndex('emp_ret_date_idx');
            $table->dropIndex('emp_ret_status_idx');
            $table->dropIndex('emp_ret_applied_idx');
            $table->dropIndex('emp_ret_created_idx');
        });
    }
};
