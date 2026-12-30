<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use App\Notifications\PanelNotification;
use App\Support\AppCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function categories(): array
    {
        return [
            'izin' => [
                'label' => 'Izin & Cuti',
                'description' => 'Pengajuan izin baru dan hasil persetujuannya.',
            ],
            'surat' => [
                'label' => 'Surat Tugas & Perjalanan Dinas',
                'description' => 'Surat yang perlu diselesaikan atau sudah ditandatangani.',
            ],
            'kepegawaian' => [
                'label' => 'Administrasi Kepegawaian',
                'description' => 'Pensiun, kontrak, mutasi, dan pengajuan kepegawaian lain.',
            ],
            'payroll' => [
                'label' => 'Payroll',
                'description' => 'Perubahan data gaji dan proses payroll.',
            ],
            'sistem' => [
                'label' => 'Sistem',
                'description' => 'Pemberitahuan umum dan informasi sistem.',
            ],
        ];
    }

    public function sendToStaff(
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        ?int $excludeUserId = null,
        string $icon = 'bell',
    ): void {
        $recipients = $this->staffRecipients()
            ->reject(fn (User $user): bool => $user->id === $excludeUserId)
            ->filter(fn (User $user): bool => $user->wantsNotification($category));

        $this->send($recipients, $category, $title, $body, $url, $icon);
    }

    public function sendToUser(
        ?User $user,
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        string $icon = 'bell',
    ): void {
        if (! $user || ! $user->wantsNotification($category)) {
            return;
        }

        $this->send(collect([$user]), $category, $title, $body, $url, $icon);
    }

    public function sendToEmployee(
        ?Employee $employee,
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        string $icon = 'bell',
    ): void {
        $this->sendToUser($this->userForEmployee($employee), $category, $title, $body, $url, $icon);
    }

    public function userForEmployee(?Employee $employee): ?User
    {
        if (! $employee) {
            return null;
        }

        if (! empty($employee->users_id)) {
            $user = User::query()->find($employee->users_id);

            if ($user) {
                return $user;
            }
        }

        return User::query()
            ->where(function ($query) use ($employee): void {
                $query->where('email', $employee->email)
                    ->orWhere('email', $employee->office_email);
            })
            ->first();
    }

    /**
     * @return Collection<int, User>
     */
    private function staffRecipients(): Collection
    {
        return Cache::remember(AppCache::NOTIFICATION_STAFF_RECIPIENTS, now()->addMinutes(5), function (): Collection {
            return User::query()
                ->where('is_active', true)
                ->where('is_verified', true)
                ->where(function ($query): void {
                    $query->whereHas('roles', fn ($query) => $query->whereIn('name', ['superadmin', 'admin'])->orWhereHas('permissions', fn ($query) => $query->where('name', 'access_employee_panel')))
                        ->orWhereHas('permissions', fn ($query) => $query->where('name', 'access_employee_panel'));
                })
                ->get();
        });
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private function send(
        Collection $recipients,
        string $category,
        string $title,
        string $body,
        ?string $url,
        string $icon,
    ): void {
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new PanelNotification($title, $body, $url, $category, $icon),
        );
    }
}
