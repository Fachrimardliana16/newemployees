<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_families') || ! Schema::hasColumn('employee_families', 'family_id_number')) {
            return;
        }

        Schema::table('employee_families', function (Blueprint $table): void {
            $table->text('family_id_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('employee_families') || ! Schema::hasColumn('employee_families', 'family_id_number')) {
            return;
        }

        Schema::table('employee_families', function (Blueprint $table): void {
            $table->string('family_id_number', 20)->nullable()->change();
        });
    }
};
