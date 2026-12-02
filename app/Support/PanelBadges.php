<?php

namespace App\Support;

use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\EmployeeDocument;
use App\Models\EmployeePermission;
use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Angka badge sidebar, mengikuti logika badge navigasi Filament.
 */
class PanelBadges
{
    /**
     * @return array<string, int|null>
     */
    public static function for(string $panel, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        return match ($panel) {
            'employee' => self::employee($user),
            'user' => self::user($user),
            default => [],
        };
    }

    /**
     * @return array<string, int|null>
     */
    private static function employee(User $user): array
    {
        return Cache::remember('panel_badges_employee_'.$user->id, now()->addMinutes(5), fn (): array => [
            'permissions' => self::count(EmployeePermission::query()->where('approval_status', 'pending')),
            'assignment' => self::count(EmployeeAssignmentLetter::query()->where('status', 'on progress')),
            'travel' => self::count(EmployeeBusinessTravelLetter::query()->where('status', 'on progress')),
            'interview' => self::count(InterviewProcess::query()->where('result', 'pending')),
            'applications' => self::count(JobApplication::query()->where('status', 'submitted')),
        ]);
    }

    /**
     * @return array<string, int|null>
     */
    private static function user(User $user): array
    {
        $employee = EmployeeResolver::for($user);

        if (! $employee) {
            return [];
        }

        return Cache::remember(
            'panel_badges_user_'.$user->id.'_'.$employee->id,
            now()->addMinutes(5),
            function () use ($employee): array {
                $assignmentScope = fn ($query) => $query->where('status', 'on progress')
                    ->whereNotNull('signed_file_path')
                    ->where(function ($query) use ($employee): void {
                        $query->where('assigning_employee_id', $employee->id)
                            ->orWhereJsonContains('additional_employee_ids', $employee->id)
                            ->orWhereJsonContains('additional_employee_ids', (string) $employee->id);
                    });

                $travelScope = fn ($query) => $query->where('status', 'on progress')
                    ->whereNotNull('signed_file_path')
                    ->where(function ($query) use ($employee): void {
                        $query->where('employee_id', $employee->id)
                            ->orWhereJsonContains('additional_employee_ids', $employee->id)
                            ->orWhereJsonContains('additional_employee_ids', (string) $employee->id);
                    });

                return [
                    'permissions' => self::count(EmployeePermission::query()
                        ->where('employee_id', $employee->id)
                        ->where('approval_status', 'pending')),
                    'assignment' => self::count(EmployeeAssignmentLetter::query()->tap($assignmentScope)),
                    'travel' => self::count(EmployeeBusinessTravelLetter::query()->tap($travelScope)),
                    'documents' => self::count(EmployeeDocument::query()
                        ->where('employee_id', $employee->id)
                        ->whereNotNull('expiry_date')
                        ->whereBetween('expiry_date', [now(), now()->addDays(30)])),
                ];
            },
        );
    }

    private static function count($query): ?int
    {
        $count = (int) $query->count();

        return $count > 0 ? $count : null;
    }
}
