<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\User;

class EmployeeResolver
{
    /**
     * Resolve the employee profile for a user using the same fallback order
     * as the mobile portal (users_id, email, office_email).
     */
    public static function for(User $user): ?Employee
    {
        $linked = Employee::query()
            ->where('users_id', $user->id)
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
