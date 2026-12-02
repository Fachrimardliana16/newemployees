<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private array $columns = [
        'rek_dplk_pribadi',
        'rek_dplk_bersama',
        'dapenma_number',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        foreach ($this->columns as $column) {
            if (! Schema::hasColumn('employees', $column)) {
                continue;
            }

            Schema::table('employees', function (Blueprint $table) use ($column): void {
                $table->text($column)->nullable()->change();
            });

            DB::table('employees')
                ->select(['id', $column])
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderBy('id')
                ->chunkById(100, function ($rows) use ($column): void {
                    foreach ($rows as $row) {
                        $value = (string) $row->{$column};

                        try {
                            Crypt::decryptString($value);

                            continue;
                        } catch (\Throwable) {
                            // Plaintext from before the encrypted cast.
                        }

                        DB::table('employees')
                            ->where('id', $row->id)
                            ->update([$column => Crypt::encryptString($value)]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        foreach ($this->columns as $column) {
            if (! Schema::hasColumn('employees', $column)) {
                continue;
            }

            DB::table('employees')
                ->select(['id', $column])
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderBy('id')
                ->chunkById(100, function ($rows) use ($column): void {
                    foreach ($rows as $row) {
                        try {
                            $plain = Crypt::decryptString((string) $row->{$column});
                        } catch (\Throwable) {
                            continue;
                        }

                        DB::table('employees')
                            ->where('id', $row->id)
                            ->update([$column => $plain]);
                    }
                });

            Schema::table('employees', function (Blueprint $table) use ($column): void {
                $table->string($column)->nullable()->change();
            });
        }
    }
};
