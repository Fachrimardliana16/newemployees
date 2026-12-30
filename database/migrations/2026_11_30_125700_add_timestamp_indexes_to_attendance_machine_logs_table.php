<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->indexExists('attendance_machine_logs', 'aml_timestamp_idx')) {
            Schema::table('attendance_machine_logs', function (Blueprint $table) {
                $table->index('timestamp', 'aml_timestamp_idx');
            });
        }

        if (! $this->indexExists('attendance_machine_logs', 'aml_machine_timestamp_idx')) {
            Schema::table('attendance_machine_logs', function (Blueprint $table) {
                $table->index(['attendance_machine_id', 'timestamp'], 'aml_machine_timestamp_idx');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('attendance_machine_logs', 'aml_timestamp_idx')) {
            Schema::table('attendance_machine_logs', function (Blueprint $table) {
                $table->dropIndex('aml_timestamp_idx');
            });
        }

        if ($this->indexExists('attendance_machine_logs', 'aml_machine_timestamp_idx')) {
            Schema::table('attendance_machine_logs', function (Blueprint $table) {
                $table->dropIndex('aml_machine_timestamp_idx');
            });
        }
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('{$tableName}')");

            foreach ($indexes as $index) {
                if (($index->name ?? '') === $indexName) {
                    return true;
                }
            }

            return false;
        }

        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $tableName)
            ->where('index_name', $indexName)
            ->exists();
    }
};
