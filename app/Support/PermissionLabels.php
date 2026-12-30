<?php

namespace App\Support;

class PermissionLabels
{
    /** @var array<string, string> */
    private const RESOURCES = [
        'activity_log' => 'Log Aktivitas',
        'attendance_machine' => 'Mesin Absensi',
        'attendance_machine_log' => 'Log Mesin Absensi',
        'attendance_schedule' => 'Jadwal Absensi',
        'attendance_special_schedule' => 'Jadwal Absensi Khusus',
        'employee' => 'Pegawai',
        'employee_agreement' => 'Perjanjian Kerja',
        'employee_appointment' => 'Pengangkatan Pegawai',
        'employee_assignment_letter' => 'Surat Tugas',
        'employee_attendance_record' => 'Rekap Absensi',
        'employee_benefit' => 'Tunjangan Pegawai',
        'employee_business_travel_letter' => 'Surat Perjalanan Dinas',
        'employee_career_movement' => 'Perpindahan Karier',
        'employee_daily_report' => 'Laporan Harian',
        'employee_document' => 'Dokumen Pegawai',
        'employee_family' => 'Keluarga Pegawai',
        'employee_mutation' => 'Mutasi Pegawai',
        'employee_payroll' => 'Slip Gaji',
        'employee_periodic_salary_increase' => 'Kenaikan Gaji Berkala',
        'employee_permission' => 'Izin & Cuti',
        'employee_promotion' => 'Promosi Pegawai',
        'employee_retirement' => 'Pensiun Pegawai',
        'employee_salary' => 'Gaji Pegawai',
        'employee_salary_cut' => 'Potongan Gaji',
        'employee_training' => 'Pelatihan Pegawai',
        'interview_process' => 'Proses Wawancara',
        'job_application' => 'Lamaran Kerja',
        'job_application_archive' => 'Arsip Lamaran Kerja',
        'my_attendance' => 'Absensi Saya',
        'my_daily_report' => 'Laporan Harian Saya',
        'my_permission' => 'Izin & Cuti Saya',
        'payroll_component' => 'Komponen Gaji',
        'payroll_formula' => 'Formula Gaji',
        'performance_appraisal' => 'Penilaian Kinerja',
        'role' => 'Peran',
        'system_log' => 'Log Sistem',
        'user' => 'Pengguna',
    ];

    /** @var array<string, string> */
    private const ACTIONS = [
        'view_any_' => 'Lihat semua',
        'view_' => 'Lihat',
        'create_' => 'Tambah',
        'update_' => 'Ubah',
        'delete_' => 'Hapus',
        'restore_' => 'Pulihkan',
        'force_delete_' => 'Hapus permanen',
    ];

    /** @var array<string, string> */
    private const PANELS = [
        'access_admin_panel' => 'Panel Admin',
        'access_employee_panel' => 'Panel Manajemen Pegawai',
        'access_user_panel' => 'Panel User',
    ];

    /** @var array<int, string> */
    private const MASTER_RESOURCES = [
        'master_bagian',
        'master_cabang',
        'master_unit',
        'master_sub_department',
        'master_office_location',
        'master_employee_agreement',
        'master_employee_archive_type',
        'master_employee_basic_salary',
        'master_employee_benefit',
        'master_employee_education',
        'master_employee_family',
        'master_employee_grade',
        'master_employee_grade_benefit',
        'master_employee_grade_salary_cut',
        'master_employee_non_permanent_salary',
        'master_employee_permission',
        'master_employee_position',
        'master_employee_retirement_type',
        'master_employee_salary_cut',
        'master_employee_service_grade',
        'master_employee_status_employment',
        'master_promotion_type',
        'master_standar_harga_satuan',
    ];

    /**
     * All resource slugs used for Spatie CRUD permission seeding without
     * scanning deleted Filament directories.
     *
     * @return array<int, string>
     */
    public static function resourceSlugs(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::RESOURCES),
            self::MASTER_RESOURCES,
        )));
    }

    public static function panel(string $permission): string
    {
        return self::PANELS[$permission] ?? self::humanize(str_replace('access_', '', $permission));
    }

    public static function group(string $permission): string
    {
        if (str_starts_with($permission, 'access_')) {
            return 'Akses Panel';
        }

        $resource = self::resourceName($permission);

        if (str_starts_with($resource, 'master_')) {
            return 'Master Data';
        }

        if ($resource === 'role' || $resource === 'user') {
            return 'Keamanan & Pengguna';
        }

        if (str_contains($resource, 'activity_log') || str_contains($resource, 'system_log')) {
            return 'Log & Audit';
        }

        if (str_starts_with($resource, 'attendance_')) {
            return 'Absensi';
        }

        if (str_starts_with($resource, 'payroll_') || str_contains($resource, 'salary') || str_contains($resource, 'payroll')) {
            return 'Payroll & Gaji';
        }

        if (str_starts_with($resource, 'job_application') || str_starts_with($resource, 'interview_')) {
            return 'Rekrutmen';
        }

        if ($resource === 'performance_appraisal') {
            return 'Penilaian Kinerja';
        }

        if (str_starts_with($resource, 'employee_') || str_starts_with($resource, 'my_') || $resource === 'employee') {
            return 'Pegawai';
        }

        return 'Lainnya';
    }

    public static function label(string $permission): string
    {
        $action = self::actionLabel($permission);
        $resource = self::resourceLabel($permission);

        return trim($action.' '.$resource);
    }

    private static function actionLabel(string $permission): string
    {
        foreach (self::ACTIONS as $prefix => $label) {
            if (str_starts_with($permission, $prefix)) {
                return $label;
            }
        }

        return self::humanize(strtok($permission, '_') ?: $permission);
    }

    private static function resourceLabel(string $permission): string
    {
        $resource = self::resourceName($permission);

        if (isset(self::RESOURCES[$resource])) {
            return self::RESOURCES[$resource];
        }

        if (str_starts_with($resource, 'master_')) {
            return 'Master '.self::humanize(substr($resource, 7));
        }

        return self::humanize($resource);
    }

    private static function resourceName(string $permission): string
    {
        foreach (array_keys(self::ACTIONS) as $prefix) {
            if (str_starts_with($permission, $prefix)) {
                return substr($permission, strlen($prefix));
            }
        }

        return $permission;
    }

    private static function humanize(string $value): string
    {
        return ucwords(str_replace('_', ' ', $value));
    }
}
