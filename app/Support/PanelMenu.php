<?php

namespace App\Support;

use App\Models\User;

class PanelMenu
{
    /**
     * Setiap panel memakai halaman Livewire. Angka badge mengikuti logika
     * badge navigasi panel.
     *
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    public static function groups(string $panel, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        $badges = PanelBadges::for($panel, $user);

        $groups = match ($panel) {
            'admin' => self::admin($panel, $badges),
            'employee' => self::employee($panel, $badges),
            'user' => self::user($panel, $user, $badges),
            default => [],
        };

        return self::filterByPermission($groups, $user);
    }

    /**
     * @param  array<string, int|null>  $badges
     */
    private static function admin(string $panel, array $badges): array
    {
        return self::clean([
            self::group('', [
                self::internal($panel, 'Dashboard', 'dashboard', 'dashboard'),
            ]),
            self::group('Dokumentasi Teknis', [
                self::internal($panel, 'Technical Documentation', 'documentation', 'document-text'),
            ]),
            self::group('Pengaturan Sistem', [
                self::internalParams($panel, 'Jadwal Kehadiran', 'crud.index', 'calendar', ['module' => 'jadwal-kehadiran'], 'crud.*', null, 'view_any_attendance_schedule'),
                self::internalParams($panel, 'Lokasi Kantor', 'crud.index', 'building-office', ['module' => 'lokasi-kantor'], 'crud.*', null, 'view_any_master_office_location'),
            ]),
            self::group('Pengaturan Payroll', [
                self::internalParams($panel, 'Formula Payroll', 'crud.index', 'calculator', ['module' => 'formula-payroll'], 'crud.*', null, 'view_any_payroll_formula'),
                self::internalParams($panel, 'Komponen Payroll', 'crud.index', 'cube', ['module' => 'komponen-payroll'], 'crud.*', null, 'view_any_payroll_component'),
            ]),
            self::group('Manajemen Pengguna', [
                self::internal($panel, 'Pengguna', 'users.index', 'users', null, null, 'view_any_user'),
                self::internal($panel, 'Peran', 'roles.index', 'shield-check', null, null, 'view_any_role'),
            ]),
            self::group('Sistem', [
                self::internalParams($panel, 'Log Aktivitas', 'logs.index', 'clipboard', ['type' => 'activity'], 'logs.*', null, 'view_any_activity_log'),
                self::internalParams($panel, 'Error Log', 'logs.index', 'server-stack', ['type' => 'system'], 'logs.*', null, 'view_any_system_log'),
                self::internal($panel, 'Kelola Cache', 'cache', 'circle-stack', null, null, 'superadmin'),
                self::internal($panel, 'Kelola Backup', 'backup', 'archive', null, null, 'superadmin'),
            ]),
        ]);
    }

    /**
     * @param  array<string, int|null>  $badges
     */
    private static function employee(string $panel, array $badges): array
    {
        return self::clean([
            self::group('Utama', [
                self::internal($panel, 'Dashboard', 'dashboard', 'dashboard'),
            ]),
            self::group('Rekrutmen & Seleksi', [
                self::internalParams($panel, 'Lamaran Kerja', 'recruitment.applications.index', 'users', [], 'recruitment.applications.*', $badges['applications'] ?? null, null, [], ['archived' => '']),
                self::internalParams($panel, 'Proses Interview', 'staff.index', 'chat-bubble-left-right', ['module' => 'interview'], 'staff.*', $badges['interview'] ?? null),
                self::internalParams($panel, 'Arsip Lamaran', 'recruitment.applications.index', 'folder-open', ['archived' => 1], 'recruitment.*', null, null, [], ['archived' => '1']),
            ]),
            self::group('Manajemen Pegawai', [
                self::internal($panel, 'Pegawai', 'employees.index', 'user-group', 'employees.*'),
                self::internalParams($panel, 'Data Keluarga', 'staff.index', 'users', ['module' => 'data-keluarga'], 'staff.*'),
                self::internalParams($panel, 'Dokumen Pegawai', 'staff.index', 'folder-open', ['module' => 'dokumen-pegawai'], 'staff.*'),
            ]),
            self::group('Operasional Pegawai', [
                self::internalParams($panel, 'Kontrak Kerja', 'staff.index', 'document-text', ['module' => 'kontrak'], 'staff.*'),
                self::internalParams($panel, 'Pengangkatan Pegawai', 'staff.index', 'user-plus', ['module' => 'pengangkatan'], 'staff.*'),
                self::internalParams($panel, 'Mutasi Pegawai', 'staff.index', 'arrows-right-left', ['module' => 'mutasi'], 'staff.*'),
                self::internalParams($panel, 'Kenaikan Gaji Berkala', 'staff.index', 'arrow-trending-up', ['module' => 'kgb'], 'staff.*'),
                self::internalParams($panel, 'Kenaikan Golongan', 'staff.index', 'academic-cap', ['module' => 'kenaikan-golongan'], 'staff.*'),
                self::internalParams($panel, 'Promosi & Demosi', 'staff.index', 'presentation-chart', ['module' => 'promosi-demosi'], 'staff.*'),
                self::internalParams($panel, 'Pensiun Pegawai', 'staff.index', 'user-minus', ['module' => 'pensiun'], 'staff.*'),
            ]),
            self::group('Kompensasi & Tunjangan', [
                self::internal($panel, 'Ringkasan Payroll', 'payroll.index', 'banknotes', 'payroll.*'),
                self::internalParams($panel, 'Gaji & Payroll', 'staff.index', 'wallet', ['module' => 'gaji'], 'staff.*'),
                self::internalParams($panel, 'Proses Payroll', 'staff.index', 'receipt', ['module' => 'payroll'], 'staff.*'),
                self::internalParams($panel, 'Tunjangan', 'staff.index', 'gift', ['module' => 'tunjangan'], 'staff.*'),
                self::internalParams($panel, 'Pinjaman & Potongan', 'staff.index', 'receipt-percent', ['module' => 'pinjaman'], 'staff.*'),
                self::internal($panel, 'Simulasi Payroll', 'payroll-simulation', 'calculator'),
            ]),
            self::group('Absensi & Kehadiran', [
                self::internal($panel, 'Kehadiran', 'attendance.index', 'clock', 'attendance.*'),
                self::internal($panel, 'Izin & Cuti', 'permissions.index', 'calendar', 'permissions.*', $badges['permissions'] ?? null),
                self::internalParams($panel, 'Mesin Absensi', 'staff.index', 'server', ['module' => 'mesin-absensi'], 'staff.*'),
                self::internal($panel, 'Log Mesin Presensi', 'machine-logs.index', 'server-stack'),
                self::internalParams($panel, 'Jadwal Khusus', 'staff.index', 'calendar', ['module' => 'jadwal-khusus'], 'staff.*'),
                self::internalParams($panel, 'Laporan Harian', 'staff.index', 'clipboard', ['module' => 'laporan-harian'], 'staff.*'),
            ]),
            self::group('Kinerja & Pengembangan', [
                self::internalParams($panel, 'Pelatihan', 'staff.index', 'book', ['module' => 'pelatihan'], 'staff.*'),
                self::internalParams($panel, 'Penilaian Kinerja', 'staff.index', 'chart-pie', ['module' => 'penilaian-kinerja'], 'staff.*'),
            ]),
            self::group('Surat & Tugas Dinas', [
                self::internalParams($panel, 'Surat Tugas', 'staff-letters.index', 'document-text', ['type' => 'tugas'], 'staff-letters.*', $badges['assignment'] ?? null),
                self::internalParams($panel, 'Perjalanan Dinas', 'staff-letters.index', 'briefcase', ['type' => 'dinas'], 'staff-letters.*', $badges['travel'] ?? null),
            ]),
            self::group('Master Data', [
                self::internalParams($panel, 'Bagian', 'master.index', 'building', ['module' => 'bagian']),
                self::internalParams($panel, 'Cabang', 'master.index', 'building-office-2', ['module' => 'cabang']),
                self::internalParams($panel, 'Unit', 'master.index', 'cube', ['module' => 'unit']),
                self::internalParams($panel, 'Sub Bagian', 'master.index', 'building-office', ['module' => 'sub-bagian']),
                self::internalParams($panel, 'Jabatan', 'master.index', 'identification', ['module' => 'jabatan']),
                self::internalParams($panel, 'Golongan', 'master.index', 'academic-cap', ['module' => 'golongan']),
                self::internalParams($panel, 'Gaji Pokok', 'master.index', 'banknotes', ['module' => 'gaji-pokok']),
                self::internalParams($panel, 'Tunjangan per Golongan', 'master.index', 'gift', ['module' => 'tunjangan-golongan']),
                self::internalParams($panel, 'Potongan per Golongan', 'master.index', 'receipt-percent', ['module' => 'potongan-golongan']),
                self::internalParams($panel, 'Jenis Kontrak', 'master.index', 'document-text', ['module' => 'jenis-kontrak']),
                self::internalParams($panel, 'Jenis Arsip', 'master.index', 'folder-open', ['module' => 'jenis-arsip']),
                self::internalParams($panel, 'Jenis Tunjangan', 'master.index', 'gift', ['module' => 'jenis-tunjangan']),
                self::internalParams($panel, 'Pendidikan', 'master.index', 'book', ['module' => 'pendidikan']),
                self::internalParams($panel, 'Hubungan Keluarga', 'master.index', 'users', ['module' => 'hubungan-keluarga']),
                self::internalParams($panel, 'Jenis Izin', 'master.index', 'calendar', ['module' => 'jenis-izin']),
                self::internalParams($panel, 'Jenis Pengunduran Diri', 'master.index', 'user-minus', ['module' => 'jenis-pengunduran-diri']),
                self::internalParams($panel, 'Potongan Gaji', 'master.index', 'receipt-percent', ['module' => 'potongan-gaji']),
                self::internalParams($panel, 'Masa Kerja Golongan (MKG)', 'master.index', 'arrow-trending-up', ['module' => 'mkg']),
                self::internalParams($panel, 'Status Kepegawaian', 'master.index', 'user-check', ['module' => 'status-kepegawaian']),
                self::internalParams($panel, 'Jenis Kenaikan Pangkat', 'master.index', 'academic-cap', ['module' => 'jenis-kenaikan-pangkat']),
                self::internalParams($panel, 'Standar Harga Satuan (SHS)', 'master.index', 'receipt', ['module' => 'shs']),
            ]),
            self::group('Pengaturan Penggajian', [
                self::internalParams($panel, 'Standar UMK & Gaji', 'master.index', 'currency-dollar', ['module' => 'standar-umk']),
            ]),
            self::group('Bantuan', [
                self::internal($panel, 'Manual Book', 'manual-book', 'book'),
                self::internal($panel, 'Log Aktivitas Saya', 'my-activity.index', 'clipboard'),
            ]),
        ]);
    }

    /**
     * @param  array<string, int|null>  $badges
     */
    private static function user(string $panel, User $user, array $badges): array
    {
        $hasEmployee = EmployeeResolver::for($user) !== null;

        return self::clean([
            self::group('Utama', [
                self::internal($panel, 'Dashboard', 'dashboard', 'home'),
                self::internal($panel, 'Data Kepegawaian', 'profile', 'user-circle'),
                ...($hasEmployee ? [self::internal($panel, 'Rekam Kehadiran', 'attendance.record', 'camera')] : []),
            ]),
            self::group('Presensi & Laporan', $hasEmployee ? [
                self::internal($panel, 'Absensi Saya', 'my-attendance', 'clock'),
                self::internal($panel, 'Izin & Cuti', 'permissions.index', 'calendar', 'permissions.*', $badges['permissions'] ?? null),
                self::internalParams($panel, 'Laporan Harian', 'personal.index', 'clipboard', ['module' => 'laporan-harian'], 'personal.*'),
            ] : []),
            self::group('Data Mandiri', $hasEmployee ? [
                self::internal($panel, 'Dokumen Saya', 'documents.index', 'folder-open', 'documents.*', $badges['documents'] ?? null),
                self::internalParams($panel, 'Data Keluarga', 'personal.index', 'users', ['module' => 'keluarga'], 'personal.*'),
                self::internalParams($panel, 'Pelatihan', 'personal.index', 'book', ['module' => 'pelatihan'], 'personal.*'),
                self::internalParams($panel, 'Pensiun / Resign', 'personal.index', 'user-minus', ['module' => 'pensiun'], 'personal.*'),
            ] : []),
            self::group('Surat Resmi', $hasEmployee ? [
                self::internalParams($panel, 'Surat Tugas', 'letters.index', 'document-text', ['type' => 'tugas'], 'letters.*', $badges['assignment'] ?? null),
                self::internalParams($panel, 'Perjalanan Dinas', 'letters.index', 'briefcase', ['type' => 'dinas'], 'letters.*', $badges['travel'] ?? null),
            ] : []),
            self::group('Bantuan', [
                self::internal($panel, 'Manual Book', 'manual-book', 'book'),
            ]),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>|null>  $groups
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    private static function clean(array $groups): array
    {
        return array_values(array_filter(
            $groups,
            fn (?array $group): bool => $group !== null && $group['items'] !== []
        ));
    }

    /**
     * @return array{label: string, items: array<int, array<string, mixed>>}|null
     */
    private static function group(string $label, array $items): ?array
    {
        return $items === [] ? null : ['label' => $label, 'items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private static function internal(
        string $panel,
        string $label,
        string $suffix,
        string $icon,
        ?string $active = null,
        ?int $badge = null,
        ?string $permission = null,
    ): array {
        $route = "panel.$panel.$suffix";

        return [
            'label' => $label,
            'route' => $route,
            'icon' => $icon,
            'active' => $active ? "panel.$panel.$active" : $route,
            'badge' => $badge,
            'permission' => $permission,
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private static function internalParams(
        string $panel,
        string $label,
        string $suffix,
        string $icon,
        array $params,
        string $active = 'master.*',
        ?int $badge = null,
        ?string $permission = null,
        ?array $matchParams = null,
        array $activeQuery = [],
    ): array {
        return [
            'label' => $label,
            'route' => "panel.$panel.$suffix",
            'params' => $params,
            'match_params' => $matchParams ?? array_keys($params),
            'active_query' => $activeQuery,
            'icon' => $icon,
            'active' => "panel.$panel.$active",
            'badge' => $badge,
            'permission' => $permission,
        ];
    }

    private static function resolvePermission(array $item): ?string
    {
        $route = (string) ($item['route'] ?? '');
        $params = (array) ($item['params'] ?? []);

        return match ($route) {
            'panel.employee.employees.index' => 'view_any_employee',
            'panel.employee.recruitment.applications.index' => 'view_any_job_application',
            'panel.employee.payroll.index',
            'panel.employee.payroll-simulation' => 'view_any_employee_payroll',
            'panel.employee.attendance.index' => 'view_any_employee_attendance_record',
            'panel.employee.permissions.index' => 'view_any_employee_permission',
            'panel.employee.machine-logs.index' => 'view_any_attendance_machine_log',
            'panel.employee.staff-letters.index' => ($params['type'] ?? null) === 'tugas'
                ? 'view_any_employee_assignment_letter'
                : 'view_any_employee_business_travel_letter',
            'panel.employee.staff.index' => self::staffModulePermission((string) ($params['module'] ?? '')),
            'panel.employee.master.index' => ($resource = MasterDataRegistry::permissionFor((string) ($params['module'] ?? '')))
                ? 'view_any_'.$resource
                : null,
            default => null,
        };
    }

    private static function staffModulePermission(string $module): ?string
    {
        $resource = match ($module) {
            'gaji' => 'employee_salary',
            'payroll' => 'employee_payroll',
            'tunjangan' => 'employee_benefit',
            'pinjaman' => 'employee_salary_cut',
            'kontrak' => 'employee_agreement',
            'pengangkatan' => 'employee_appointment',
            'mutasi' => 'employee_mutation',
            'kgb' => 'employee_periodic_salary_increase',
            'kenaikan-golongan' => 'employee_promotion',
            'promosi-demosi' => 'employee_career_movement',
            'data-keluarga' => 'employee_family',
            'pelatihan' => 'employee_training',
            'laporan-harian' => 'employee_daily_report',
            'pensiun' => 'employee_retirement',
            'mesin-absensi' => 'attendance_machine',
            'jadwal-khusus' => 'attendance_special_schedule',
            'penilaian-kinerja' => 'performance_appraisal',
            'dokumen-pegawai' => 'employee_document',
            'interview' => 'interview_process',
            default => null,
        };

        return $resource ? 'view_any_'.$resource : null;
    }

    private static function filterByPermission(array $groups, User $user): array
    {
        if ($user->hasRole('superadmin')) {
            return $groups;
        }

        $filtered = [];

        foreach ($groups as $group) {
            $items = array_values(array_filter($group['items'], function (array $item) use ($user): bool {
                $permission = $item['permission'] ?? self::resolvePermission($item);

                if ($permission === null) {
                    return true;
                }

                if ($permission === 'superadmin') {
                    return false;
                }

                return PanelContext::allows($user, $permission);
            }));

            if ($items !== []) {
                $filtered[] = ['label' => $group['label'], 'items' => $items];
            }
        }

        return $filtered;
    }
}
