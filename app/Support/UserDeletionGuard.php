<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserDeletionGuard
{
    /** @var array<int, string>|null */
    private static ?array $tablesWithUsersColumn = null;

    /**
     * User accounts are referenced with cascade by many HR tables. Deleting
     * them through a plain delete would silently erase business data.
     *
     * @return array<int, string>
     */
    public static function relatedTables(User $user): array
    {
        $ignored = [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'notifications',
            'activity_log',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
        ];

        $related = [];

        foreach (self::tablesWithUsersColumn() as $table) {
            if (DB::table($table)->where('users_id', $user->id)->exists()) {
                $related[] = $table;
            }
        }

        return $related;
    }

    /**
     * @return array<int, string>
     */
    private static function tablesWithUsersColumn(): array
    {
        if (self::$tablesWithUsersColumn !== null) {
            return self::$tablesWithUsersColumn;
        }

        $ignored = [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'notifications',
            'activity_log',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
        ];

        $tables = [];

        foreach (Schema::getTableListing() as $table) {
            if (in_array($table, $ignored, true)) {
                continue;
            }

            if (collect(Schema::getColumns($table))->pluck('name')->contains('users_id')) {
                $tables[] = $table;
            }
        }

        return self::$tablesWithUsersColumn = $tables;
    }

    public static function isLastSuperadmin(User $user): bool
    {
        return $user->hasRole('superadmin')
            && User::query()->role('superadmin')->count() <= 1;
    }

    public static function deletionBlockedReason(User $user): ?string
    {
        if ($user->hasRole('superadmin')) {
            return 'Akun superadmin tidak boleh dihapus.';
        }

        if ($user->employee()->exists()) {
            return 'Akun terhubung ke data pegawai. Nonaktifkan akun atau lepaskan relasi pegawai terlebih dahulu.';
        }

        $related = self::relatedTables($user);

        if ($related !== []) {
            return 'Akun masih memiliki data terkait ('.implode(', ', array_slice($related, 0, 5)).'). Nonaktifkan akun sebagai gantinya.';
        }

        return null;
    }
}
