<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class EmployeeResolver
{
    /**
     * Resolve the employee profile for a user prioritizing account_user_id,
     * then legacy users_id, and finally a unique email/office_email match.
     */
    public static function for(User $user): ?Employee
    {
        if (Schema::hasColumn('employees', 'account_user_id')) {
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
                Schema::hasColumn('employees', 'account_user_id'),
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
