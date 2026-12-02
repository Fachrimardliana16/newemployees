<?php

namespace App\Support;

use App\Models\EmployeeDailyReport;
use App\Models\EmployeeFamily;
use App\Models\EmployeeRetirement;
use App\Models\EmployeeTraining;
use App\Models\MasterEmployeeFamily;
use App\Models\MasterEmployeeRetirementType;

/**
 * Konfigurasi modul data pribadi pegawai: laporan harian, keluarga,
 * pelatihan, dan pengunduran diri. Dipakai oleh
 * App\Livewire\Panel\PersonalData\Index.
 */
class PersonalDataRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'laporan-harian' => [
                'label' => 'Laporan Harian',
                'title' => 'Laporan Harian',
                'description' => 'Catat dan kelola laporan pekerjaan harian Anda.',
                'model' => EmployeeDailyReport::class,
                'owner_column' => 'employee_id',
                'order' => 'daily_report_date',
                'order_direction' => 'desc',
                'search' => ['work_description', 'desc'],
                'columns' => [
                    ['field' => 'daily_report_date', 'label' => 'Tanggal', 'type' => 'date', 'primary' => true],
                    ['field' => 'work_status', 'label' => 'Status', 'type' => 'map', 'map' => self::workStatuses()],
                    ['field' => 'work_description', 'label' => 'Laporan', 'muted' => true],
                ],
                'fields' => [
                    self::date('daily_report_date', 'Tanggal', true, true),
                    self::selectStatic('work_status', 'Status Kerja', self::workStatuses(), true, 'completed'),
                    self::textarea('work_description', 'Isi Laporan', true),
                    self::textarea('desc', 'Catatan'),
                ],
            ],

            'keluarga' => [
                'label' => 'Data Keluarga',
                'title' => 'Data Keluarga',
                'description' => 'Data anggota keluarga yang terdaftar untuk Anda.',
                'model' => EmployeeFamily::class,
                'owner_column' => 'employees_id',
                'order' => 'family_name',
                'search' => ['family_name', 'family_phone'],
                'columns' => [
                    ['field' => 'family_name', 'label' => 'Nama', 'primary' => true],
                    ['field' => 'masterFamily.name', 'label' => 'Hubungan'],
                    ['field' => 'family_phone', 'label' => 'Telepon'],
                    ['field' => 'is_emergency_contact', 'label' => 'Darurat', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::selectModel('master_employee_families_id', 'Hubungan Keluarga', MasterEmployeeFamily::class, ['is_active' => true]),
                    self::text('family_name', 'Nama Lengkap', true),
                    self::selectStatic('family_gender', 'Jenis Kelamin', ['male' => 'Laki-laki', 'female' => 'Perempuan'], true),
                    self::text('family_id_number', 'Nomor KTP (NIP)'),
                    self::textarea('family_address', 'Alamat'),
                    self::text('family_place_birth', 'Tempat Lahir'),
                    self::date('family_date_birth', 'Tanggal Lahir'),
                    self::text('family_phone', 'Nomor Telepon'),
                    self::toggle('is_emergency_contact', 'Kontak Darurat', false),
                ],
            ],

            'pelatihan' => [
                'label' => 'Pelatihan',
                'title' => 'Pelatihan',
                'description' => 'Riwayat pelatihan yang Anda ikuti.',
                'model' => EmployeeTraining::class,
                'owner_column' => 'employee_id',
                'order' => 'training_date',
                'order_direction' => 'desc',
                'search' => ['training_title', 'organizer'],
                'columns' => [
                    ['field' => 'training_date', 'label' => 'Tanggal', 'type' => 'date', 'primary' => true],
                    ['field' => 'training_title', 'label' => 'Judul'],
                    ['field' => 'organizer', 'label' => 'Penyelenggara'],
                    ['field' => 'docs_training', 'label' => 'Dokumen', 'type' => 'file'],
                ],
                'fields' => [
                    self::date('training_date', 'Tanggal Pelatihan', true),
                    self::text('training_title', 'Judul Pelatihan', true),
                    self::text('training_location', 'Lokasi Pelatihan', true),
                    self::text('organizer', 'Penyelenggara', true),
                    self::file('photo_training', 'Foto Pelatihan', false, 'jpg,jpeg,png,webp', 'training-photos'),
                    self::file('docs_training', 'Dokumen Pelatihan', false, 'pdf,jpg,jpeg,png', 'training-docs'),
                ],
            ],

            'pensiun' => [
                'label' => 'Pensiun / Resign',
                'title' => 'Pensiun / Resign',
                'description' => 'Ajukan pengunduran diri dan pantau status persetujuannya.',
                'model' => EmployeeRetirement::class,
                'owner_column' => 'employee_id',
                'order' => 'retirement_date',
                'order_direction' => 'desc',
                'search' => ['reason'],
                'columns' => [
                    ['field' => 'retirement_date', 'label' => 'Tanggal Efektif', 'type' => 'date', 'primary' => true],
                    ['field' => 'retirementType.name', 'label' => 'Jenis'],
                    ['field' => 'approval_status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]],
                ],
                'fields' => [
                    self::selectModel('master_employee_retirement_type_id', 'Jenis Pengunduran Diri', MasterEmployeeRetirementType::class, ['is_active' => true]),
                    self::date('retirement_date', 'Tanggal Efektif', true),
                    self::date('last_working_day', 'Hari Kerja Terakhir', true),
                    self::textarea('reason', 'Alasan Pengunduran Diri', true),
                    self::file('docs', 'Surat Pengunduran Diri', true, 'pdf,jpg,jpeg,png', 'retirement-docs'),
                    self::textarea('handover_notes', 'Catatan Serah Terima Pekerjaan'),
                    self::textarea('company_assets', 'Aset Perusahaan yang Dikembalikan'),
                    self::file('handover_document', 'Dokumen Serah Terima', false, 'pdf,jpg,jpeg,png', 'retirement-docs'),
                    self::text('forwarding_address', 'Alamat Setelah Resign'),
                    self::text('forwarding_phone', 'Telepon yang Bisa Dihubungi'),
                    self::text('forwarding_email', 'Email yang Bisa Dihubungi'),
                    self::toggle('need_reference_letter', 'Butuh Surat Referensi', false),
                    self::toggle('agree_exit_interview', 'Bersedia Exit Interview', false),
                    self::textarea('feedback', 'Masukan untuk Perusahaan'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public static function workStatuses(): array
    {
        return [
            'completed' => 'Selesai',
            'in_progress' => 'Sedang Berjalan',
            'pending' => 'Tertunda',
            'cancelled' => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function text(string $name, string $label, bool $required = false, int $max = 255): array
    {
        return [
            'name' => $name,
            'type' => 'text',
            'label' => $label,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:'.$max,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function textarea(string $name, string $label, bool $required = false): array
    {
        return [
            'name' => $name,
            'type' => 'textarea',
            'label' => $label,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:5000',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function date(string $name, string $label, bool $required = false, bool $defaultToday = false): array
    {
        return [
            'name' => $name,
            'type' => 'date',
            'label' => $label,
            'default' => $defaultToday ? now()->format('Y-m-d') : null,
            'rules' => ($required ? 'required' : 'nullable').'|date',
        ];
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, mixed>
     */
    private static function selectStatic(string $name, string $label, array $options, bool $required = true, ?string $default = null): array
    {
        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => $options,
            'default' => $default,
            'rules' => ($required ? 'required' : 'nullable').'|in:'.implode(',', array_keys($options)),
        ];
    }

    /**
     * @param  class-string  $model
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    private static function selectModel(string $name, string $label, string $model, array $scope = [], bool $required = true, string $labelColumn = 'name'): array
    {
        $table = (new $model)->getTable();

        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => fn (): array => $model::query()
                ->when($scope, fn ($query, array $conditions) => $query->where($conditions))
                ->pluck($labelColumn, 'id')
                ->sort(fn (string $a, string $b): int => strnatcmp((string) $a, (string) $b))
                ->all(),
            'rules' => ($required ? 'required' : 'nullable').'|integer|exists:'.$table.',id',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toggle(string $name, string $label, bool $default = false): array
    {
        return [
            'name' => $name,
            'type' => 'toggle',
            'label' => $label,
            'default' => $default,
            'rules' => 'boolean',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function file(string $name, string $label, bool $required, string $mimes, string $directory): array
    {
        return [
            'name' => $name,
            'type' => 'file',
            'label' => $label,
            'required' => $required,
            'mimes' => $mimes,
            'directory' => $directory,
        ];
    }
}
