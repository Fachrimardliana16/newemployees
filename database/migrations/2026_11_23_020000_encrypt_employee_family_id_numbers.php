<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_families') || ! Schema::hasColumn('employee_families', 'family_id_number')) {
            return;
        }

        // Encrypted payloads are longer than the original varchar(20).
        Schema::table('employee_families', function ($table): void {
            $table->text('family_id_number')->nullable()->change();
        });

        DB::table('employee_families')
            ->whereNotNull('family_id_number')
            ->where('family_id_number', '!=', '')
            ->orderBy('id')
            ->each(function (object $row): void {
                try {
                    Crypt::decryptString((string) $row->family_id_number);

                    return;
                } catch (Throwable) {
                    // Plaintext from before the encrypted cast.
                }

                DB::table('employee_families')
                    ->where('id', $row->id)
                    ->update(['family_id_number' => Crypt::encryptString((string) $row->family_id_number)]);
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('employee_families') || ! Schema::hasColumn('employee_families', 'family_id_number')) {
            return;
        }

        // Encrypted payloads are longer than the original varchar(20).
        Schema::table('employee_families', function ($table): void {
            $table->text('family_id_number')->nullable()->change();
        });

        DB::table('employee_families')
            ->whereNotNull('family_id_number')
            ->orderBy('id')
            ->each(function (object $row): void {
                try {
                    $plain = Crypt::decryptString((string) $row->family_id_number);
                } catch (Throwable) {
                    return;
                }

                DB::table('employee_families')->where('id', $row->id)->update(['family_id_number' => $plain]);
            });
    }
};
