<?php

namespace App\Support;

use App\Models\AttendanceSchedule;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterOfficeLocation;
use App\Models\PayrollComponent;
use App\Models\PayrollFormula;

/**
 * Konfigurasi CRUD modul konfigurasi panel admin.
 * Dipakai oleh App\Livewire\Panel\AdminCrud\Index.
 */
class AdminCrudRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'jadwal-kehadiran' => [
                'label' => 'Jadwal Kehadiran',
                'title' => 'Jadwal Kehadiran',
                'description' => 'Atur jam masuk, pulang, dan batas terlambat untuk setiap hari kerja.',
                'model' => AttendanceSchedule::class,
                'permission' => 'attendance_schedule',
                'allow_create' => false,
                'allow_delete' => false,
                'order' => 'id',
                'search' => ['day'],
                'columns' => [
                    ['field' => 'day', 'label' => 'Hari', 'primary' => true],
                    ['field' => 'late_threshold', 'label' => 'Batas Telat'],
                    ['field' => 'check_in_start', 'label' => 'Check-In'],
                    ['field' => 'check_in_end', 'label' => 'Batas Check-In'],
                    ['field' => 'check_out_start', 'label' => 'Check-Out'],
                    ['field' => 'check_out_end', 'label' => 'Batas Check-Out'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('day', 'Hari', true, 20, true, true),
                    self::time('late_threshold', 'Batas Telat', true),
                    self::time('check_in_start', 'Mulai Check-In', true),
                    self::time('check_in_end', 'Selesai Check-In', true),
                    self::time('check_out_start', 'Mulai Check-Out', true),
                    self::time('check_out_end', 'Selesai Check-Out', true),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'lokasi-kantor' => [
                'label' => 'Lokasi Kantor',
                'title' => 'Lokasi Kantor',
                'description' => 'Titik lokasi dan radius absensi untuk setiap kantor/cabang.',
                'model' => MasterOfficeLocation::class,
                'permission' => 'master_office_location',
                'order' => 'name',
                'search' => ['name', 'code', 'address'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'name', 'label' => 'Nama Lokasi', 'primary' => true],
                    ['field' => 'code', 'label' => 'Kode'],
                    ['field' => 'department.name', 'label' => 'Departemen'],
                    ['field' => 'radius', 'label' => 'Radius', 'suffix' => ' m'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'departments_id', 'label' => 'Departemen/Cabang', 'options' => fn (): array => MasterDepartment::query()->orderBy('name')->pluck('name', 'id')->all()],
                    ['field' => 'is_active', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
                ],
                'fields' => [
                    self::text('name', 'Nama Lokasi', true),
                    self::code('code', 'Kode Lokasi'),
                    self::textarea('address', 'Alamat Lengkap'),
                    self::text('description', 'Deskripsi'),
                    self::selectModel('departments_id', 'Departemen/Cabang', MasterDepartment::class, required: false),
                    self::number('latitude', 'Latitude', true, step: 'any'),
                    self::number('longitude', 'Longitude', true, step: 'any'),
                    self::number('radius', 'Radius (meter)', true, min: 10, max: 1000, default: 100),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'formula-payroll' => [
                'label' => 'Formula Payroll',
                'title' => 'Formula Payroll',
                'description' => 'Formula perhitungan payroll beserta komponen yang dipakai.',
                'model' => PayrollFormula::class,
                'permission' => 'payroll_formula',
                'order' => 'formula_name',
                'search' => ['formula_name', 'formula_code'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'formula_name', 'label' => 'Nama Formula', 'primary' => true],
                    ['field' => 'formula_code', 'label' => 'Kode'],
                    ['field' => 'applies_to', 'label' => 'Berlaku Untuk', 'type' => 'map', 'map' => [
                        'status' => 'Status Kepegawaian',
                        'grade' => 'Golongan',
                        'position' => 'Jabatan',
                        'all' => 'Semua Pegawai',
                    ]],
                    ['field' => 'percentage_multiplier', 'label' => 'Multiplier', 'suffix' => '%'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'applies_to', 'label' => 'Berlaku Untuk', 'options' => [
                        'status' => 'Status Kepegawaian',
                        'grade' => 'Golongan',
                        'position' => 'Jabatan',
                        'all' => 'Semua Pegawai',
                    ]],
                    ['field' => 'is_active', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
                ],
                'fields' => [
                    self::text('formula_name', 'Nama Formula', true),
                    self::text('formula_code', 'Kode Formula', true, 255, true),
                    self::selectStatic('applies_to', 'Berlaku Untuk', [
                        'status' => 'Status Kepegawaian',
                        'grade' => 'Golongan',
                        'position' => 'Jabatan',
                        'all' => 'Semua Pegawai',
                    ]),
                    self::selectDependent('applies_to_value', 'Nilai Spesifik', fn (array $form): array => match ($form['applies_to'] ?? null) {
                        'status' => MasterEmployeeStatusEmployment::query()->orderBy('name')->pluck('name', 'name')->all(),
                        'grade' => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'name')->all(),
                        'position' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'name')->all(),
                        default => [],
                    }, showWhen: ['field' => 'applies_to', 'not_in' => ['', 'all']]),
                    self::checkbox('formula_components', 'Komponen Payroll', fn (): array => PayrollComponent::query()
                        ->where('is_active', true)
                        ->orderBy('component_name')
                        ->pluck('component_name', 'component_code')
                        ->all()),
                    self::textarea('calculation_rules', 'Aturan Khusus'),
                    self::number('percentage_multiplier', 'Persentase Multiplier', false, min: 0, max: 100, step: 0.01),
                    self::textarea('description', 'Deskripsi'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'komponen-payroll' => [
                'label' => 'Komponen Payroll',
                'title' => 'Komponen Payroll',
                'description' => 'Komponen pendapatan, potongan, dan bonus beserta metode hitungnya.',
                'model' => PayrollComponent::class,
                'permission' => 'payroll_component',
                'order' => 'component_name',
                'search' => ['component_name', 'component_code'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'component_name', 'label' => 'Nama Komponen', 'primary' => true],
                    ['field' => 'component_code', 'label' => 'Kode'],
                    ['field' => 'component_type', 'label' => 'Tipe', 'type' => 'map', 'map' => [
                        'income' => 'Tunjangan',
                        'deduction' => 'Potongan',
                        'bonus' => 'Bonus',
                    ]],
                    ['field' => 'calculation_method', 'label' => 'Metode', 'type' => 'map', 'map' => [
                        'fixed' => 'Tetap',
                        'percentage' => 'Persentase (%)',
                        'formula' => 'Formula Dinamis',
                        'percentage_base' => '% Gaji Pokok',
                        'percentage_gross' => '% Gross',
                        'custom_formula' => 'Formula Kustom',
                    ]],
                    ['field' => 'default_amount', 'label' => 'Nilai Default', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'component_type', 'label' => 'Tipe', 'options' => [
                        'income' => 'Tunjangan',
                        'deduction' => 'Potongan',
                        'bonus' => 'Bonus',
                    ]],
                    ['field' => 'is_active', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
                    ['field' => 'is_taxable', 'label' => 'Kena Pajak', 'options' => ['1' => 'Ya', '0' => 'Tidak']],
                ],
                'fields' => [
                    self::text('component_name', 'Nama Komponen', true),
                    self::code('component_code', 'Kode Komponen'),
                    self::selectStatic('component_type', 'Tipe Komponen', [
                        'income' => 'Tunjangan (Pendapatan)',
                        'deduction' => 'Potongan',
                        'bonus' => 'Bonus',
                    ]),
                    array_merge(self::selectStatic('calculation_method', 'Metode Perhitungan', [
                        'fixed' => 'Nilai Tetap',
                        'percentage' => 'Persentase',
                        'formula' => 'Formula Dinamis',
                    ]), ['live' => true]),
                    self::textarea('description', 'Deskripsi'),
                    array_merge(self::number('default_amount', 'Jumlah Default', false, min: 0, step: 'any', default: 0), [
                        'show_when' => ['field' => 'calculation_method', 'not_in' => ['formula']],
                    ]),
                    array_merge(self::textarea('formula', 'Formula Kustom'), [
                        'show_when' => ['field' => 'calculation_method', 'in' => ['formula']],
                    ]),
                    self::toggle('is_taxable', 'Kena Pajak', false),
                    self::toggle('is_active', 'Aktif'),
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
     * @return array<string, mixed>
     */
    private static function text(string $name, string $label, bool $required = false, int $max = 255, bool $unique = false, bool $readonly = false): array
    {
        return [
            'name' => $name,
            'type' => 'text',
            'label' => $label,
            'unique' => $unique,
            'readonly' => $readonly,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:'.$max,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    private static function code(string $name, string $label): array
    {
        $field = self::text($name, $label, true, 255, true);
        $field['rules'] = 'required|string|max:255|alpha_dash';

        return $field;
    }

    /**
     * @return array<string, mixed>
     */
    private static function textarea(string $name, string $label): array
    {
        return [
            'name' => $name,
            'type' => 'textarea',
            'label' => $label,
            'rules' => 'nullable|string|max:5000',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function number(
        string $name,
        string $label,
        bool $required = false,
        int|float|null $min = null,
        int|float|null $max = null,
        int|float|string $step = 1,
        int|float|null $default = null,
    ): array {
        return [
            'name' => $name,
            'type' => 'number',
            'label' => $label,
            'min' => $min,
            'max' => $max,
            'step' => $step,
            'default' => $default,
            'rules' => array_values(array_filter([
                $required ? 'required' : 'nullable',
                'numeric',
                $min !== null ? 'min:'.$min : null,
                $max !== null ? 'max:'.$max : null,
            ])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function time(string $name, string $label, bool $required = false): array
    {
        return [
            'name' => $name,
            'type' => 'time',
            'label' => $label,
            'rules' => ($required ? 'required' : 'nullable').'|date_format:H:i',
        ];
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, mixed>
     */
    private static function selectStatic(string $name, string $label, array $options, bool $required = true): array
    {
        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => $options,
            'rules' => ($required ? 'required' : 'nullable').'|in:'.implode(',', array_keys($options)),
        ];
    }

    /**
     * @param  class-string  $model
     * @return array<string, mixed>
     */
    private static function selectModel(string $name, string $label, string $model, bool $required = true, string $labelColumn = 'name'): array
    {
        $table = (new $model)->getTable();

        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => fn (): array => $model::query()
                ->orderBy($labelColumn)
                ->pluck($labelColumn, 'id')
                ->all(),
            'rules' => ($required ? 'required' : 'nullable').'|integer|exists:'.$table.',id',
        ];
    }

    /**
     * @param  callable(array<string, mixed>): array<string, string>  $options
     * @param  array<string, mixed>  $showWhen
     * @return array<string, mixed>
     */
    private static function selectDependent(string $name, string $label, callable $options, bool $required = false, array $showWhen = []): array
    {
        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => $options,
            'show_when' => $showWhen,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:255',
        ];
    }

    /**
     * @param  callable(): array<string, string>  $options
     * @return array<string, mixed>
     */
    private static function checkbox(string $name, string $label, callable $options): array
    {
        return [
            'name' => $name,
            'type' => 'checkbox',
            'label' => $label,
            'options' => $options,
            'rules' => 'nullable|array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toggle(string $name, string $label, bool $default = true): array
    {
        return [
            'name' => $name,
            'type' => 'toggle',
            'label' => $label,
            'default' => $default,
            'rules' => 'boolean',
        ];
    }
}
