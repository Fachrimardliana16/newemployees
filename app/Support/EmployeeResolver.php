<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class EmployeeResolver
{
    private static ?bool $hasAccountUserIdColumn = null;

    /** @var array<int, Employee|false> */
    private static array $resolved = [];

    /**
     * Resolve the employee profile for a user prioritizing account_user_id,
     * then legacy users_id, and finally a unique email/office_email match.
     * Results and schema checks are memoized per PHP request.
     */
    public static function for(User $user): ?Employee
    {
        if (array_key_exists($user->id, self::$resolved)) {
            $cached = self::$resolved[$user->id];

            return $cached === false ? null : $cached;
        }

        if (self::$hasAccountUserIdColumn === null) {
            self::$hasAccountUserIdColumn = Schema::hasColumn('employees', 'account_user_id');
        }

        $employee = self::resolveFresh($user, self::$hasAccountUserIdColumn);
        self::$resolved[$user->id] = $employee ?? false;

        return $employee;
    }

    public static function forgetCache(?int $userId = null): void
    {
        if ($userId !== null) {
            unset(self::$resolved[$userId]);

            return;
        }

        self::$resolved = [];
    }

    private static function resolveFresh(User $user, bool $hasAccountUserId): ?Employee
    {
        if ($hasAccountUserId) {
            $byAccount = Employee::query()
                ->where('account_user_id', $user->id)
                ->limit(2)
                ->get();

            if ($byAccount->count() > 1) {
                return null;
            }

            if ($byAccount->count() === 1) {
                return $byAccount->first();
            }
        }

        $linked = Employee::query()
            ->where('users_id', $user->id)
            ->when(
                $hasAccountUserId,
                fn ($query) => $query->whereNull('account_user_id')
            )
            ->limit(2)
            ->get();

        if ($linked->count() > 1) {
            return null;
        }

        if ($linked->count() === 1) {
            return $linked->first();
        }

        $email = trim((string) $user->email);

        if ($email === '') {
            return null;
        }

        $matches = Employee::query()
            ->where(function ($query) use ($email): void {
                $query->where('email', $email)
                    ->orWhere('office_email', $email);
            })
            ->where(function ($query) use ($user): void {
                $query->whereNull('users_id')
                    ->orWhere('users_id', $user->id);
            })
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
