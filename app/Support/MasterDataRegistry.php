<?php

namespace App\Support;

use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeArchiveType;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\MasterEmployeeBenefit;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeFamily;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeGradeBenefit;
use App\Models\MasterEmployeeGradeSalaryCut;
use App\Models\MasterEmployeeNonPermanentSalary;
use App\Models\MasterEmployeePermission;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeRetirementType;
use App\Models\MasterEmployeeSalaryCut;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterPromotionType;
use App\Models\MasterStandarHargaSatuan;
use App\Models\MasterSubDepartment;

/**
 * Daftar modul master data yang sudah dipindahkan dari Filament ke panel
 * Livewire. Setiap entri mendeskripsikan model, batasan query, kolom tabel,
 * dan field form; komponen App\Livewire\Panel\MasterData\Index membaca
 * konfigurasi ini sehingga modul baru cukup ditambah di sini.
 */
class MasterDataRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'bagian' => self::department('Bagian', 'Nama Bagian', 'Master data bagian untuk struktur organisasi.'),
            'cabang' => self::department('Cabang', 'Nama Cabang', 'Master data cabang perusahaan.'),
            'unit' => self::department('Unit', 'Nama Unit', 'Master data unit kerja.'),

            'sub-bagian' => [
                'label' => 'Sub Bagian',
                'title' => 'Sub Bagian',
                'description' => 'Master data sub bagian beserta bagian induknya.',
                'model' => MasterSubDepartment::class,
                'order' => 'name',
                'search' => ['name', 'desc'],
                'columns' => [
                    ['field' => 'department.name', 'label' => 'Bagian'],
                    ['field' => 'name', 'label' => 'Nama Sub Bagian', 'primary' => true],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'departments_id', 'label' => 'Bagian', 'options' => fn (): array => MasterDepartment::query()->orderBy('name')->pluck('name', 'id')->all()],
                ],
                'fields' => [
                    self::select('departments_id', 'Bagian', MasterDepartment::class, ['is_active' => true]),
                    self::text('name', 'Nama Sub Bagian', true),
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'jabatan' => self::simple('Jabatan', MasterEmployeePosition::class, 'Master data jabatan pegawai.', 'Nama Jabatan'),
            'jenis-kontrak' => self::simple('Jenis Kontrak', MasterEmployeeAgreement::class, 'Jenis-jenis kontrak kerja pegawai.'),
            'jenis-arsip' => self::simple('Jenis Arsip', MasterEmployeeArchiveType::class, 'Jenis arsip dokumen pegawai.'),
            'jenis-tunjangan' => self::simple('Jenis Tunjangan', MasterEmployeeBenefit::class, 'Jenis tunjangan pegawai.'),
            'pendidikan' => self::simple('Pendidikan', MasterEmployeeEducation::class, 'Jenjang pendidikan pegawai.'),
            'hubungan-keluarga' => self::simple('Hubungan Keluarga', MasterEmployeeFamily::class, 'Status hubungan dalam keluarga pegawai.'),
            'jenis-izin' => self::simple('Jenis Izin', MasterEmployeePermission::class, 'Jenis izin dan cuti yang bisa diajukan pegawai.'),
            'jenis-pengunduran-diri' => self::simple('Jenis Pengunduran Diri', MasterEmployeeRetirementType::class, 'Jenis pengunduran diri dan pensiun.'),
            'potongan-gaji' => self::simple('Potongan Gaji', MasterEmployeeSalaryCut::class, 'Jenis potongan gaji pegawai.'),
            'status-kepegawaian' => self::simple('Status Kepegawaian', MasterEmployeeStatusEmployment::class, 'Status kepegawaian pegawai.'),

            'golongan' => [
                'label' => 'Golongan',
                'title' => 'Golongan',
                'description' => 'Master data golongan dan nama pangkat pegawai.',
                'model' => MasterEmployeeGrade::class,
                'order' => 'name',
                'search' => ['name', 'pangkat_name'],
                'columns' => [
                    ['field' => 'name', 'label' => 'Kode Golongan', 'primary' => true],
                    ['field' => 'pangkat_name', 'label' => 'Nama Pangkat'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('name', 'Kode Golongan', true),
                    self::text('pangkat_name', 'Nama Pangkat'),
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'mkg' => [
                'label' => 'Masa Kerja Golongan (MKG)',
                'title' => 'MKG',
                'description' => 'Master data masa kerja golongan pegawai.',
                'model' => MasterEmployeeServiceGrade::class,
                'order' => 'service_grade',
                'search' => ['service_grade', 'desc'],
                'columns' => [
                    ['field' => 'service_grade', 'label' => 'MKG (Tahun)', 'primary' => true],
                    ['field' => 'desc', 'label' => 'Keterangan', 'muted' => true],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    [
                        'name' => 'service_grade',
                        'type' => 'number',
                        'label' => 'Masa Kerja Golongan (Tahun)',
                        'min' => 0,
                        'max' => 33,
                        'step' => 1,
                        'rules' => 'required|integer|min:0|max:33',
                    ],
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'jenis-kenaikan-pangkat' => [
                'label' => 'Jenis Kenaikan Pangkat',
                'title' => 'Jenis Kenaikan Pangkat',
                'description' => 'Master data jenis kenaikan pangkat beserta persyaratannya.',
                'model' => MasterPromotionType::class,
                'order' => 'name',
                'search' => ['code', 'name', 'description'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'code', 'label' => 'Kode'],
                    ['field' => 'name', 'label' => 'Nama Jenis Kenaikan', 'primary' => true],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    array_merge(self::text('code', 'Kode', true, 50), ['unique' => true]),
                    self::text('name', 'Nama Jenis Kenaikan', true),
                    self::textarea('description', 'Deskripsi'),
                    self::textarea('requirements', 'Persyaratan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'gaji-pokok' => [
                'label' => 'Gaji Pokok',
                'title' => 'Gaji Pokok',
                'description' => 'Standar gaji pokok per golongan dan masa kerja golongan.',
                'model' => MasterEmployeeBasicSalary::class,
                'order' => 'employee_grade_id',
                'search' => ['employeeGrade.name', 'serviceGrade.service_grade', 'desc'],
                'columns' => [
                    ['field' => 'employeeGrade.name', 'label' => 'Golongan', 'primary' => true],
                    ['field' => 'serviceGrade.service_grade', 'label' => 'MKG', 'suffix' => ' tahun'],
                    ['field' => 'amount', 'label' => 'Gaji Pokok', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'employee_grade_id', 'label' => 'Golongan', 'options' => fn (): array => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'id')->all()],
                ],
                'fields' => [
                    self::select('employee_grade_id', 'Golongan', MasterEmployeeGrade::class, ['is_active' => true]),
                    self::select(
                        'employee_service_grade_id',
                        'Masa Kerja Golongan (MKG)',
                        MasterEmployeeServiceGrade::class,
                        ['is_active' => true],
                        true,
                        'service_grade',
                        ' Tahun',
                    ),
                    self::number('amount', 'Gaji Pokok'),
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'tunjangan-golongan' => [
                'label' => 'Tunjangan per Golongan',
                'title' => 'Tunjangan per Golongan',
                'description' => 'Nilai tunjangan untuk setiap golongan pegawai.',
                'model' => MasterEmployeeGradeBenefit::class,
                'order' => 'employee_grade_id',
                'search' => ['employeeGrade.name', 'benefit.name', 'desc'],
                'columns' => [
                    ['field' => 'employeeGrade.name', 'label' => 'Golongan', 'primary' => true],
                    ['field' => 'benefit.name', 'label' => 'Jenis Tunjangan'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'employee_grade_id', 'label' => 'Golongan', 'options' => fn (): array => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'id')->all()],
                ],
                'fields' => [
                    self::select('employee_grade_id', 'Golongan', MasterEmployeeGrade::class, ['is_active' => true]),
                    self::select('benefit_id', 'Jenis Tunjangan', MasterEmployeeBenefit::class, ['is_active' => true]),
                    self::number('amount', 'Jumlah Tunjangan'),
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'potongan-golongan' => [
                'label' => 'Potongan per Golongan',
                'title' => 'Potongan per Golongan',
                'description' => 'Nilai potongan gaji untuk setiap golongan pegawai.',
                'model' => MasterEmployeeGradeSalaryCut::class,
                'order' => 'employee_grade_id',
                'search' => ['employeeGrade.name', 'salaryCut.name', 'desc'],
                'columns' => [
                    ['field' => 'employeeGrade.name', 'label' => 'Golongan', 'primary' => true],
                    ['field' => 'salaryCut.name', 'label' => 'Jenis Potongan'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'employee_grade_id', 'label' => 'Golongan', 'options' => fn (): array => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'id')->all()],
                ],
                'fields' => [
                    self::select('employee_grade_id', 'Golongan', MasterEmployeeGrade::class, ['is_active' => true]),
                    self::select('salary_cuts_id', 'Jenis Potongan', MasterEmployeeSalaryCut::class, ['is_active' => true]),
                    self::number('amount', 'Jumlah Potongan'),
                    self::textarea('desc', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'shs' => [
                'label' => 'Standar Harga Satuan (SHS)',
                'title' => 'Standar Harga Satuan (SHS)',
                'description' => 'Standar harga satuan untuk perjalanan dinas dan pengadaan.',
                'model' => MasterStandarHargaSatuan::class,
                'order' => 'name',
                'search' => ['code', 'name', 'category', 'location', 'spesifikasi'],
                'columns' => [
                    ['field' => 'code', 'label' => 'Kode'],
                    ['field' => 'name', 'label' => 'Nama', 'primary' => true],
                    ['field' => 'category', 'label' => 'Kategori'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'type' => 'money'],
                    ['field' => 'unit', 'label' => 'Satuan'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('code', 'Kode'),
                    self::text('name', 'Nama', true),
                    self::text('category', 'Kategori', true),
                    self::text('location', 'Lokasi'),
                    self::text('spesifikasi', 'Spesifikasi / Jabatan'),
                    self::number('amount', 'Jumlah'),
                    self::text('unit', 'Satuan', true, 255, 'per_day'),
                    self::textarea('description', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'standar-umk' => [
                'label' => 'Standar UMK & Gaji',
                'title' => 'Standar UMK & Gaji',
                'description' => 'Nilai standar UMK atau gaji pokok untuk status kepegawaian non-ASN.',
                'model' => MasterEmployeeNonPermanentSalary::class,
                'order' => 'name',
                'search' => ['name', 'employmentStatus.name'],
                'columns' => [
                    ['field' => 'name', 'label' => 'Label Standar', 'primary' => true],
                    ['field' => 'employmentStatus.name', 'label' => 'Status Kepegawaian'],
                    ['field' => 'amount', 'label' => 'Nominal', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['field' => 'employment_status_id', 'label' => 'Status Kepegawaian', 'options' => fn (): array => MasterEmployeeStatusEmployment::query()->orderBy('name')->pluck('name', 'id')->all()],
                ],
                'fields' => [
                    self::text('name', 'Label Standar UMK / Gaji', true),
                    self::select('employment_status_id', 'Status Kepegawaian', MasterEmployeeStatusEmployment::class),
                    self::number('amount', 'Nominal UMK / Gaji Pokok'),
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
     * Permission resource name for a master-data module.
     */
    public static function permissionFor(string $module): ?string
    {
        return match ($module) {
            'bagian' => 'master_bagian',
            'cabang' => 'master_cabang',
            'unit' => 'master_unit',
            'sub-bagian' => 'master_sub_department',
            'jabatan' => 'master_employee_position',
            'golongan' => 'master_employee_grade',
            'mkg' => 'master_employee_service_grade',
            'jenis-kenaikan-pangkat' => 'master_promotion_type',
            'gaji-pokok' => 'master_employee_basic_salary',
            'tunjangan-golongan' => 'master_employee_grade_benefit',
            'potongan-golongan' => 'master_employee_grade_salary_cut',
            'shs' => 'master_standar_harga_satuan',
            'standar-umk' => 'master_employee_non_permanent_salary',
            'jenis-kontrak' => 'master_employee_agreement',
            'jenis-arsip' => 'master_employee_archive_type',
            'jenis-tunjangan' => 'master_employee_benefit',
            'pendidikan' => 'master_employee_education',
            'hubungan-keluarga' => 'master_employee_family',
            'jenis-izin' => 'master_employee_permission',
            'jenis-pengunduran-diri' => 'master_employee_retirement_type',
            'potongan-gaji' => 'master_employee_salary_cut',
            'status-kepegawaian' => 'master_employee_status_employment',
            default => null,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * Bagian, Cabang, dan Unit berbagi tabel yang sama dengan kolom `type`.
     *
     * @return array<string, mixed>
     */
    private static function department(string $type, string $nameLabel, string $description): array
    {
        return [
            'label' => $type,
            'title' => $type,
            'description' => $description,
            'model' => MasterDepartment::class,
            'constraints' => ['type' => $type],
            'order' => 'name',
            'search' => ['name', 'desc'],
            'columns' => [
                ['field' => 'name', 'label' => $nameLabel, 'primary' => true],
                ['field' => 'desc', 'label' => 'Keterangan', 'muted' => true],
                ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
            ],
            'fields' => [
                self::text('name', $nameLabel, true),
                self::textarea('desc', 'Keterangan'),
                self::toggle('is_active', 'Aktif'),
            ],
        ];
    }

    /**
     * @param  class-string  $model
     * @return array<string, mixed>
     */
    private static function simple(string $label, string $model, string $description, string $nameLabel = 'Nama'): array
    {
        return [
            'label' => $label,
            'title' => $label,
            'description' => $description,
            'model' => $model,
            'order' => 'name',
            'search' => ['name', 'desc'],
            'columns' => [
                ['field' => 'name', 'label' => $nameLabel, 'primary' => true],
                ['field' => 'desc', 'label' => 'Keterangan', 'muted' => true],
                ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
            ],
            'fields' => [
                self::text('name', $nameLabel, true),
                self::textarea('desc', 'Keterangan'),
                self::toggle('is_active', 'Aktif'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function text(string $name, string $label, bool $required = false, int $max = 255, ?string $default = null): array
    {
        return [
            'name' => $name,
            'type' => 'text',
            'label' => $label,
            'default' => $default,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:'.$max,
        ];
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

    /**
     * @return array<string, mixed>
     */
    private static function number(string $name, string $label, bool $required = true, int $min = 0, int|float|string $step = 'any'): array
    {
        return [
            'name' => $name,
            'type' => 'number',
            'label' => $label,
            'min' => $min,
            'step' => $step,
            'rules' => ($required ? 'required' : 'nullable').'|numeric|min:'.$min,
        ];
    }

    /**
     * @param  class-string  $model
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    private static function select(
        string $name,
        string $label,
        string $model,
        array $scope = [],
        bool $required = true,
        string $labelColumn = 'name',
        string $labelSuffix = '',
    ): array {
        $table = (new $model)->getTable();

        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => fn (): array => $model::query()
                ->when($scope, fn ($query, array $conditions) => $query->where($conditions))
                ->pluck($labelColumn, 'id')
                ->map(fn ($value): string => trim((string) $value.$labelSuffix))
                ->sort(fn (string $a, string $b): int => strnatcmp($a, $b))
                ->all(),
            'rules' => ($required ? 'required' : 'nullable').'|integer|exists:'.$table.',id',
        ];
    }
}
