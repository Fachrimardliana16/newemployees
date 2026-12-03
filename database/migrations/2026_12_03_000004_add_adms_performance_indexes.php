<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndex('attendance_machine_logs', ['serial_number', 'pin', 'timestamp'], 'aml_serial_pin_time_idx');
        $this->addIndex('employee_attendance_records', ['pin', 'attendance_time', 'state'], 'ear_pin_time_state_idx');
        $this->addIndex('attendance_machine_commands', ['attendance_machine_id', 'status', 'created_at'], 'amc_machine_status_idx');
        $this->addIndex('attendance_machine_communications', ['attendance_machine_id', 'created_at'], 'amcomm_machine_created_idx');
    }

    public function down(): void
    {
        $this->dropIndex('attendance_machine_logs', 'aml_serial_pin_time_idx');
        $this->dropIndex('employee_attendance_records', 'ear_pin_time_state_idx');
        $this->dropIndex('attendance_machine_commands', 'amc_machine_status_idx');
        $this->dropIndex('attendance_machine_communications', 'amcomm_machine_created_idx');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndex(string $table, array $columns, string $name): void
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
