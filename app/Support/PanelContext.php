<?php

namespace App\Support;

use App\Models\User;

class PanelContext
{
    /**
     * @var array<string, array{key: string, label: string, short: string, description: string, permission: string, path: string}>
     */
    public const PANELS = [
        'admin' => [
            'key' => 'admin',
            'label' => 'Admin Panel',
            'short' => 'Admin',
            'description' => 'Administrasi sistem & konfigurasi',
            'permission' => 'access_admin_panel',
            'path' => '/panel/admin',
        ],
        'employee' => [
            'key' => 'employee',
            'label' => 'Manajemen Pegawai',
            'short' => 'Kepegawaian',
            'description' => 'Operasional kepegawaian & absensi',
            'permission' => 'access_employee_panel',
            'path' => '/panel/employee',
        ],
        'user' => [
            'key' => 'user',
            'label' => 'Panel Pegawai',
            'short' => 'Pegawai',
            'description' => 'Layanan mandiri pegawai',
            'permission' => 'access_user_panel',
            'path' => '/panel/user',
        ],
    ];

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::PANELS);
    }

    /**
     * @return array{key: string, label: string, short: string, description: string, permission: string, path: string}
     */
    public static function config(string $key): array
    {
        return self::PANELS[$key] ?? self::PANELS['user'];
    }

    /**
     * @return array{key: string, label: string, short: string, description: string, permission: string, path: string}
     */
    public static function current(): array
    {
        return self::config(self::key());
    }

    public static function key(): string
    {
        $routeName = (string) request()->route()?->getName();

        if (preg_match('/^panel\.(admin|employee|user)\./', $routeName, $matches)) {
            return $matches[1];
        }

        // Livewire actions run on /livewire/update, so the browser referer is
        // the reliable way to keep tabs on different panels apart.
        $referer = (string) request()->headers->get('referer');

        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === request()->getHost()) {
            $path = (string) parse_url($referer, PHP_URL_PATH);

            if (preg_match('#^/panel/(admin|employee|user)(?:/|$)#', $path, $matches)) {
                return $matches[1];
            }
        }

        $stored = session('panel.current');

        if (is_string($stored) && isset(self::PANELS[$stored])) {
            return $stored;
        }

        return self::homeKey(auth()->user()) ?? 'user';
    }

    public static function homeKey(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        foreach (self::PANELS as $key => $panel) {
            if ($user->hasRole('superadmin') || $user->checkPermissionTo($panel['permission'])) {
                return $key;
            }
        }

        return null;
    }

    public static function homeRoute(?User $user = null): ?string
    {
        $key = self::homeKey($user ?? auth()->user());

        return $key ? "panel.$key.dashboard" : null;
    }

    public static function canAccess(string $panel, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $config = self::config($panel);

        return $user->hasRole('superadmin') || $user->checkPermissionTo($config['permission']);
    }

    /**
     * Whether the user may use employee-management features at all. This is a
     * capability check, not a check of the panel currently being rendered:
     * context must never be used as an authorisation boundary.
     */
    public static function isStaff(?User $user = null): bool
    {
        $user ??= auth()->user();

        return self::canAccess('employee', $user) || self::canAccess('admin', $user);
    }

    /**
     * Check one or more granular permissions. Panel access is deliberately
     * not part of this check: it must never be used as a module permission.
     */
    public static function allows(?User $user, string ...$permissions): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole('superadmin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($permission !== '' && $user->checkPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

    public static function canViewEmployeeFinance(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), 'view_any_employee_payroll', 'view_any_employee_salary');
    }

    public static function canViewEmployeeDocuments(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), 'view_any_employee_document', 'view_employee_document');
    }

    public static function canViewEmployeeAttendance(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), 'view_any_employee_attendance_record', 'view_employee_attendance_record');
    }

    public static function routeName(string $suffix): string
    {
        $name = 'panel.'.self::key().'.'.$suffix;

        if (! app('router')->has($name)) {
            $employeeName = 'panel.employee.'.$suffix;

            if (app('router')->has($employeeName)) {
                return $employeeName;
            }
        }

        return $name;
    }

    public static function route(string $suffix, mixed $parameters = []): string
    {
        return route(self::routeName($suffix), $parameters);
    }
}
