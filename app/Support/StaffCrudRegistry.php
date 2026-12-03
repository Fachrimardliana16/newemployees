<?php

namespace App\Support;

use App\Models\AttendanceMachine;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeBenefit;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeeDocument;
use App\Models\EmployeeFamily;
use App\Models\EmployeeMutation;
use App\Models\EmployeePayroll;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePromotion;
use App\Models\EmployeeRetirement;
use App\Models\EmployeeSalary;
use App\Models\EmployeeSalaryCut;
use App\Models\EmployeeTraining;
use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\JobApplicationArchive;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeArchiveType;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeFamily;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeNonPermanentSalary;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeRetirementType;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterOfficeLocation;
use App\Models\MasterPromotionType;
use App\Models\MasterSubDepartment;
use App\Models\PerformanceAppraisal;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Konfigurasi CRUD staf untuk payroll dan operasional kepegawaian.
 * Dipakai oleh App\Livewire\Panel\StaffCrud\Index.
 */
class StaffCrudRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $modules = [
            'gaji' => [
                'label' => 'Gaji & Payroll',
                'title' => 'Gaji & Payroll',
                'description' => 'Komponen gaji pokok dan tunjangan per pegawai.',
                'model' => EmployeeSalary::class,
                'employee_column' => 'employee_id',
                'order' => 'id',
                'order_direction' => 'desc',
                'search' => ['employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'basic_salary', 'label' => 'Gaji Pokok', 'type' => 'money'],
                    ['field' => 'amount', 'label' => 'Total', 'type' => 'money'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::number('basic_salary', 'Gaji Pokok', true),
                    self::number('benefits_1', 'Tunjangan 1', true, 0),
                    self::number('benefits_2', 'Tunjangan 2', true, 0),
                    self::number('benefits_3', 'Tunjangan 3', true, 0),
                    self::number('benefits_4', 'Tunjangan 4', true, 0),
                    self::number('benefits_5', 'Tunjangan 5', true, 0),
                    self::number('benefits_6', 'Tunjangan 6', true, 0),
                    self::number('benefits_7', 'Tunjangan 7', true, 0),
                    self::number('benefits_8', 'Tunjangan 8', true, 0),
                    self::number('amount', 'Total Gaji', true),
                ],
            ],

            'payroll' => [
                'label' => 'Proses Payroll',
                'title' => 'Proses Payroll',
                'description' => 'Rekap payroll periodik per pegawai.',
                'model' => EmployeePayroll::class,
                'employee_column' => 'employee_id',
                'order' => 'payroll_period',
                'order_direction' => 'desc',
                'search' => ['employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'payroll_period', 'label' => 'Periode', 'type' => 'date'],
                    ['field' => 'net_salary', 'label' => 'Gaji Bersih', 'type' => 'money'],
                    ['field' => 'payment_status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'draft' => 'Draft',
                        'pending' => 'Menunggu',
                        'paid' => 'Dibayar',
                    ]],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::date('payroll_period', 'Periode Payroll', true),
                    self::number('base_salary', 'Gaji Dasar', true, 0),
                    self::number('total_allowance', 'Total Tunjangan', true, 0),
                    self::number('total_deduction', 'Total Potongan', true, 0),
                    self::number('total_bonus', 'Total Bonus', true, 0),
                    self::number('gross_salary', 'Gaji Kotor', true, 0),
                    self::number('net_salary', 'Gaji Bersih', true, 0),
                    self::integer('work_days', 'Hari Kerja', true, 0),
                    self::integer('present_days', 'Hari Hadir', true, 0),
                    self::integer('late_count', 'Jumlah Terlambat', true, 0),
                    self::integer('absent_count', 'Jumlah Absen', true, 0),
                    self::number('overtime_hours', 'Jam Lembur', true, 0),
                    self::text('payment_status', 'Status Pembayaran', true),
                    self::date('payment_date', 'Tanggal Pembayaran'),
                    self::textarea('notes', 'Catatan'),
                ],
            ],

            'tunjangan' => [
                'label' => 'Tunjangan',
                'title' => 'Tunjangan',
                'description' => 'Tunjangan yang melekat pada pegawai.',
                'model' => EmployeeBenefit::class,
                'employee_column' => 'employee_id',
                'order' => 'benefit_name',
                'search' => ['employee.name', 'benefit_name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'benefit_name', 'label' => 'Tunjangan'],
                    ['field' => 'amount', 'label' => 'Nominal', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::text('benefit_name', 'Nama Tunjangan', true),
                    self::number('amount', 'Nominal', true),
                    self::textarea('description', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'pinjaman' => [
                'label' => 'Pinjaman & Potongan',
                'title' => 'Pinjaman & Potongan',
                'description' => 'Potongan tetap dan pinjaman/cicilan pegawai.',
                'model' => EmployeeSalaryCut::class,
                'employee_column' => 'employee_id',
                'order' => 'cut_name',
                'search' => ['employee.name', 'cut_name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'cut_name', 'label' => 'Nama Potongan'],
                    ['field' => 'cut_type', 'label' => 'Tipe', 'type' => 'map', 'map' => [
                        'permanent' => 'Tetap',
                        'temporary' => 'Sementara',
                    ]],
                    ['field' => 'amount', 'label' => 'Nominal', 'type' => 'money'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::text('cut_name', 'Nama Potongan / Pinjaman', true),
                    self::selectStatic('cut_type', 'Tipe Potongan', [
                        'permanent' => 'Tetap (Rutin)',
                        'temporary' => 'Sementara (Cicilan/Pinjaman)',
                    ]),
                    self::selectStatic('calculation_type', 'Jenis Perhitungan', [
                        'fixed' => 'Nominal Tetap',
                        'percentage' => 'Persentase Gaji Pokok',
                    ], default: 'fixed'),
                    self::number('amount', 'Nilai / Nominal', true),
                    self::date('start_date', 'Tanggal Mulai', true, true),
                    self::date('end_date', 'Tanggal Berakhir'),
                    self::integer('installment_months', 'Tenor (Bulan)', false, 12),
                    self::integer('paid_months', 'Sudah Dibayar (Bulan)', false, 0),
                    self::textarea('description', 'Keterangan'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'kontrak' => [
                'label' => 'Kontrak Kerja',
                'title' => 'Kontrak Kerja',
                'description' => 'Kontrak kerja pegawai beserta data pendukung.',
                'model' => EmployeeAgreement::class,
                'employee_column' => 'employees_id',
                'order' => 'agreement_number',
                'search' => ['name', 'agreement_number', 'employee.name'],
                'filters' => [
                    'is_active' => ['label' => 'Status Kontrak', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
                    'agreement_id' => ['label' => 'Jenis Kontrak', 'options' => fn () => \App\Models\MasterEmployeeAgreement::orderBy('name')->pluck('name', 'id')->all()],
                    'departments_id' => ['label' => 'Bagian', 'options' => fn () => \App\Models\MasterDepartment::orderBy('name')->pluck('name', 'id')->all()],
                    'employment_status_id' => ['label' => 'Status Kepegawaian', 'options' => fn () => \App\Models\MasterEmployeeStatusEmployment::orderBy('name')->pluck('name', 'id')->all()],
                ],
                'filter_date' => 'agreement_date_start',
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.employee-agreement'], ['label' => 'Cetak Jadwal Kontrak', 'route' => 'report.contract-schedule']],
                'track_user' => true,
                'columns' => [
                    ['field' => 'name', 'label' => 'Nama', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'masterAgreement.name', 'label' => 'Jenis Kontrak'],
                    ['field' => 'agreement_date_start', 'label' => 'Mulai', 'type' => 'date'],
                    ['field' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::employee('employees_id'),
                    self::text('agreement_number', 'Nomor Kontrak', true),
                    self::text('name', 'Nama Lengkap', true),
                    self::selectModel('agreement_id', 'Jenis Kontrak', MasterEmployeeAgreement::class),
                    self::text('place_birth', 'Tempat Lahir'),
                    self::date('date_birth', 'Tanggal Lahir'),
                    self::selectStatic('gender', 'Jenis Kelamin', [
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ], required: false),
                    self::selectStatic('marital_status', 'Status Perkawinan', [
                        'single' => 'Belum Menikah',
                        'married' => 'Menikah',
                        'divorced' => 'Cerai',
                        'widowed' => 'Janda/Duda',
                    ], required: false),
                    self::textarea('address', 'Alamat'),
                    self::text('phone_number', 'Nomor Telepon'),
                    self::text('email', 'Email'),
                    self::selectModel('employee_position_id', 'Jabatan', MasterEmployeePosition::class),
                    self::selectModel('employment_status_id', 'Status Kepegawaian', MasterEmployeeStatusEmployment::class),
                    self::selectModel('basic_salary_id', 'Golongan', MasterEmployeeGrade::class, required: false),
                    self::selectModel('employee_education_id', 'Pendidikan', MasterEmployeeEducation::class, required: false),
                    self::date('agreement_date_start', 'Tanggal Mulai', true),
                    self::date('agreement_date_end', 'Tanggal Selesai'),
                    self::selectModel('departments_id', 'Bagian', MasterDepartment::class),
                    self::selectModel('sub_department_id', 'Sub Bagian', MasterSubDepartment::class, required: false),
                    self::file('docs', 'Dokumen Kontrak', false, 'pdf,jpg,jpeg,png', 'employee-agreements'),
                    self::toggle('is_active', 'Aktif'),
                ],
            ],

            'pengangkatan' => [
                'label' => 'Pengangkatan Pegawai',
                'title' => 'Pengangkatan Pegawai',
                'description' => 'SK pengangkatan dan perubahan status kepegawaian.',
                'model' => EmployeeAppointment::class,
                'employee_column' => 'employee_id',
                'order' => 'appointment_date',
                'order_direction' => 'desc',
                'search' => ['decision_letter_number', 'employee.name'],
                'filter_date' => 'appointment_date',
                'filters' => ['new_employment_status_id' => ['label' => 'Status Baru', 'options' => fn () => \App\Models\MasterEmployeeStatusEmployment::orderBy('name')->pluck('name', 'id')->all()]],
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'appointment']]],
                'track_user' => true,
                'columns' => [
                    ['field' => 'decision_letter_number', 'label' => 'Nomor SK', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'oldEmploymentStatus.name', 'label' => 'Status Lama'],
                    ['field' => 'newEmploymentStatus.name', 'label' => 'Status Baru'],
                    ['field' => 'appointment_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'is_applied', 'label' => 'Diterapkan', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('decision_letter_number', 'Nomor SK Pengangkatan', true),
                    self::date('appointment_date', 'Tanggal Efektif', true, true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::employee('employee_id'),
                    self::selectModel('old_employment_status_id', 'Status Lama', MasterEmployeeStatusEmployment::class, required: false),
                    self::selectModel('new_employment_status_id', 'Status Baru', MasterEmployeeStatusEmployment::class),
                    self::selectModel('employee_grade_id', 'Golongan Baru', MasterEmployeeGrade::class),
                    self::selectModel('employee_service_grade_id', 'MKG Baru', MasterEmployeeServiceGrade::class, required: false),
                    self::textarea('desc', 'Keterangan'),
                    self::file('proposal_docs', 'Dokumen Usulan', false, 'pdf,jpg,jpeg,png', 'employee-appointments'),
                ],
            ],

            'mutasi' => [
                'label' => 'Mutasi Pegawai',
                'title' => 'Mutasi Pegawai',
                'description' => 'SK mutasi dan perpindahan bagian/jabatan pegawai.',
                'model' => EmployeeMutation::class,
                'employee_column' => 'employee_id',
                'order' => 'mutation_date',
                'order_direction' => 'desc',
                'search' => ['decision_letter_number', 'employee.name'],
                'filter_date' => 'mutation_date',
                'filters' => [
                    'old_department_id' => ['label' => 'Bagian Asal', 'options' => fn () => \App\Models\MasterDepartment::orderBy('name')->pluck('name', 'id')->all()],
                    'new_department_id' => ['label' => 'Bagian Tujuan', 'options' => fn () => \App\Models\MasterDepartment::orderBy('name')->pluck('name', 'id')->all()],
                ],
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'mutation']]],
                'track_user' => true,
                'columns' => [
                    ['field' => 'decision_letter_number', 'label' => 'Nomor SK', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'oldDepartment.name', 'label' => 'Bagian Lama'],
                    ['field' => 'newDepartment.name', 'label' => 'Bagian Baru'],
                    ['field' => 'oldPosition.name', 'label' => 'Jabatan Lama'],
                    ['field' => 'newPosition.name', 'label' => 'Jabatan Baru'],
                    ['field' => 'mutation_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'is_applied', 'label' => 'Diterapkan', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('decision_letter_number', 'Nomor Surat Keputusan', true),
                    self::date('mutation_date', 'Tanggal Mutasi', true, true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::employee('employee_id'),
                    self::selectModel('old_department_id', 'Bagian Lama', MasterDepartment::class),
                    self::selectModel('old_sub_department_id', 'Sub Bagian Lama', MasterSubDepartment::class, required: false),
                    self::selectModel('old_position_id', 'Jabatan Lama', MasterEmployeePosition::class),
                    self::selectModel('new_department_id', 'Bagian Baru', MasterDepartment::class),
                    self::selectModel('new_sub_department_id', 'Sub Bagian Baru', MasterSubDepartment::class, required: false),
                    self::selectModel('new_position_id', 'Jabatan Baru', MasterEmployeePosition::class),
                    self::file('docs', 'Dokumen SK', false, 'pdf,jpg,jpeg,png', 'employee-mutations'),
                    self::file('proposal_docs', 'Dokumen Usulan', false, 'pdf,jpg,jpeg,png', 'employee-mutations'),
                ],
            ],

            'kgb' => [
                'label' => 'Kenaikan Gaji Berkala',
                'title' => 'Kenaikan Gaji Berkala',
                'description' => 'SK kenaikan gaji berkala dan perubahan MKG.',
                'model' => EmployeePeriodicSalaryIncrease::class,
                'employee_column' => 'employee_id',
                'order' => 'date_periodic_salary_increase',
                'order_direction' => 'desc',
                'search' => ['number_psi', 'employee.name'],
                'filter_date' => 'date_periodic_salary_increase',
                'filters' => ['new_basic_salary_id' => ['label' => 'Golongan Baru', 'options' => fn () => \App\Models\MasterEmployeeGrade::orderBy('name')->pluck('name', 'id')->all()]],
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'psi']], ['label' => 'Cetak Jadwal KGB', 'route' => 'report.kgb-schedule']],
                'track_user' => true,
                'columns' => [
                    ['field' => 'number_psi', 'label' => 'Nomor SK', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'newSalaryGrade.name', 'label' => 'Golongan'],
                    ['field' => 'date_periodic_salary_increase', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'total_basic_salary', 'label' => 'Gaji Baru', 'type' => 'money'],
                    ['field' => 'is_applied', 'label' => 'Diterapkan', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('number_psi', 'Nomor SK KGB', true),
                    self::date('date_periodic_salary_increase', 'Tanggal Berlaku', true, true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::employee('employee_id'),
                    self::selectModel('old_basic_salary_id', 'Golongan Lama', MasterEmployeeGrade::class),
                    self::selectModel('new_basic_salary_id', 'Golongan Baru', MasterEmployeeGrade::class),
                    self::selectModel('new_employee_service_grade_id', 'MKG Baru', MasterEmployeeServiceGrade::class),
                    self::number('total_basic_salary', 'Gaji Pokok Baru', true),
                    self::file('docs_letter', 'Dokumen SK', false, 'pdf,jpg,jpeg,png', 'employee-psi'),
                    self::file('docs_archive', 'Arsip', false, 'pdf,jpg,jpeg,png', 'employee-psi'),
                    self::file('proposal_docs', 'Dokumen Usulan', false, 'pdf,jpg,jpeg,png', 'employee-psi'),
                    self::textarea('notes', 'Keterangan'),
                ],
            ],

            'kenaikan-golongan' => [
                'label' => 'Kenaikan Golongan',
                'title' => 'Kenaikan Golongan',
                'description' => 'Pengajuan dan SK kenaikan golongan pegawai.',
                'model' => EmployeePromotion::class,
                'employee_column' => 'employee_id',
                'order' => 'promotion_date',
                'order_direction' => 'desc',
                'search' => ['decision_letter_number', 'employee.name'],
                'filters' => [
                    'status' => ['label' => 'Status Approval', 'options' => ['draft' => 'Draft', 'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']],
                    'promotion_type_id' => ['label' => 'Jenis Kenaikan', 'options' => fn () => \App\Models\MasterPromotionType::orderBy('name')->pluck('name', 'id')->all()],
                ],
                'filter_date' => 'promotion_date',
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'promotion']], ['label' => 'Cetak Jadwal Golongan', 'route' => 'report.promotion-schedule']],
                'track_user' => true,
                'columns' => [
                    ['field' => 'decision_letter_number', 'label' => 'Nomor SK', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'newSalaryGrade.name', 'label' => 'Golongan Baru'],
                    ['field' => 'promotion_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'promotionType.name', 'label' => 'Jenis'],
                    ['field' => 'is_applied', 'label' => 'Realisasi', 'type' => 'boolean'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]],
                ],
                'fields' => [
                    self::text('decision_letter_number', 'Nomor Surat Keputusan', true),
                    self::date('promotion_date', 'Tanggal Berlaku', true, true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::employee('employee_id'),
                    self::selectModel('promotion_type_id', 'Jenis Kenaikan Pangkat', MasterPromotionType::class, required: false),
                    self::selectModel('old_basic_salary_id', 'Golongan Lama', MasterEmployeeGrade::class),
                    self::selectModel('new_basic_salary_id', 'Golongan Baru', MasterEmployeeGrade::class),
                    self::date('next_promotion_date', 'Jadwal Kenaikan Berikutnya'),
                    self::selectStatic('status', 'Status', [
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ], default: 'draft'),
                    self::textarea('rejection_note', 'Catatan Penolakan'),
                    self::file('doc_promotion', 'Dokumen SK', false, 'pdf,jpg,jpeg,png', 'employee-promotions'),
                    self::file('dpk_file', 'DPK', false, 'pdf,jpg,jpeg,png', 'employee-promotions/dpk'),
                    self::file('work_report_file', 'Laporan Kegiatan Kerja', false, 'pdf,jpg,jpeg,png', 'employee-promotions/work-reports'),
                    self::file('attendance_proof', 'Bukti Absensi', false, 'pdf,jpg,jpeg,png', 'employee-promotions/attendance'),
                    self::file('previous_sk_file', 'SK Pangkat Terakhir', false, 'pdf,jpg,jpeg,png', 'employee-promotions/previous-sk'),
                    self::file('diploma_file', 'Ijazah', false, 'pdf,jpg,jpeg,png', 'employee-promotions/diploma'),
                    self::file('proposal_docs', 'Dokumen Usulan', false, 'pdf,jpg,jpeg,png', 'employee-promotions'),
                    self::textarea('desc', 'Keterangan'),
                ],
            ],

            'promosi-demosi' => [
                'label' => 'Promosi & Demosi',
                'title' => 'Promosi & Demosi',
                'description' => 'Pergerakan karier pegawai (promosi/demosi).',
                'model' => EmployeeCareerMovement::class,
                'employee_column' => 'employee_id',
                'order' => 'movement_date',
                'order_direction' => 'desc',
                'search' => ['decision_letter_number', 'employee.name'],
                'filters' => ['type' => ['label' => 'Jenis', 'options' => ['promotion' => 'Promosi', 'demotion' => 'Demosi']]],
                'filter_date' => 'movement_date',
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'career_movement']]],
                'track_user' => true,
                'columns' => [
                    ['field' => 'decision_letter_number', 'label' => 'Nomor SK', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'oldPosition.name', 'label' => 'Jabatan Lama'],
                    ['field' => 'newPosition.name', 'label' => 'Jabatan Baru'],
                    ['field' => 'type', 'label' => 'Jenis', 'type' => 'map', 'map' => [
                        'promotion' => 'Promosi',
                        'demotion' => 'Demosi',
                    ]],
                    ['field' => 'movement_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'is_applied', 'label' => 'Diterapkan', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('decision_letter_number', 'Nomor SK', true),
                    self::date('movement_date', 'Tanggal Efektif', true, true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::selectStatic('type', 'Jenis Pergerakan', [
                        'promotion' => 'Promosi',
                        'demotion' => 'Demosi',
                    ]),
                    self::employee('employee_id'),
                    self::selectModel('old_department_id', 'Bagian Lama', MasterDepartment::class, required: false),
                    self::selectModel('old_sub_department_id', 'Sub Bagian Lama', MasterSubDepartment::class, required: false),
                    self::selectModel('old_position_id', 'Jabatan Lama', MasterEmployeePosition::class, required: false),
                    self::selectModel('new_department_id', 'Bagian Baru', MasterDepartment::class),
                    self::selectModel('new_sub_department_id', 'Sub Bagian Baru', MasterSubDepartment::class, required: false),
                    self::selectModel('new_position_id', 'Jabatan Baru', MasterEmployeePosition::class),
                    self::file('doc_path', 'Dokumen SK', false, 'pdf,jpg,jpeg,png', 'employee-career-movements'),
                    self::file('proposal_docs', 'Dokumen Usulan', false, 'pdf,jpg,jpeg,png', 'employee-career-movements'),
                    self::textarea('description', 'Keterangan'),
                ],
            ],

            'data-keluarga' => [
                'label' => 'Data Keluarga',
                'title' => 'Data Keluarga Pegawai',
                'description' => 'Data anggota keluarga seluruh pegawai.',
                'model' => EmployeeFamily::class,
                'employee_column' => 'employees_id',
                'order' => 'family_name',
                'search' => ['family_name', 'employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'family_name', 'label' => 'Nama Anggota'],
                    ['field' => 'masterFamily.name', 'label' => 'Hubungan'],
                    ['field' => 'family_phone', 'label' => 'Telepon'],
                    ['field' => 'is_emergency_contact', 'label' => 'Darurat', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::employee('employees_id'),
                    self::selectModel('master_employee_families_id', 'Hubungan Keluarga', MasterEmployeeFamily::class),
                    self::text('family_name', 'Nama Lengkap', true),
                    self::selectStatic('family_gender', 'Jenis Kelamin', [
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ], required: false),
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
                'title' => 'Pelatihan Pegawai',
                'description' => 'Riwayat pelatihan seluruh pegawai.',
                'model' => EmployeeTraining::class,
                'employee_column' => 'employee_id',
                'order' => 'training_date',
                'order_direction' => 'desc',
                'search' => ['training_title', 'organizer', 'employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'training_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'training_title', 'label' => 'Judul'],
                    ['field' => 'organizer', 'label' => 'Penyelenggara'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::date('training_date', 'Tanggal Pelatihan', true),
                    self::text('training_title', 'Judul Pelatihan', true),
                    self::text('training_location', 'Lokasi Pelatihan', true),
                    self::text('organizer', 'Penyelenggara', true),
                    self::file('photo_training', 'Foto Pelatihan', false, 'jpg,jpeg,png,webp', 'training-photos'),
                    self::file('docs_training', 'Dokumen Pelatihan', false, 'pdf,jpg,jpeg,png', 'training-docs'),
                ],
            ],

            'laporan-harian' => [
                'label' => 'Laporan Harian',
                'title' => 'Laporan Harian Pegawai',
                'description' => 'Laporan pekerjaan harian seluruh pegawai.',
                'model' => EmployeeDailyReport::class,
                'employee_column' => 'employee_id',
                'order' => 'daily_report_date',
                'order_direction' => 'desc',
                'search' => ['work_description', 'employee.name'],
                'track_user' => true,
                'filters' => [
                    'employee_id' => ['label' => 'Pegawai', 'options' => fn () => Employee::query()->orderBy('name')->pluck('name', 'id')->all()],
                    'work_status' => ['label' => 'Status Kerja', 'options' => PersonalDataRegistry::workStatuses()],
                ],
                'filter_date' => 'daily_report_date',
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'daily-reports.report']],
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'daily_report_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'work_status', 'label' => 'Status', 'type' => 'map', 'map' => PersonalDataRegistry::workStatuses()],
                    ['field' => 'work_description', 'label' => 'Laporan', 'muted' => true],
                    ['field' => 'image', 'label' => 'Gambar', 'type' => 'image'],
                    ['field' => 'user.name', 'label' => 'Dibuat Oleh'],
                    ['field' => 'created_at', 'label' => 'Dibuat', 'type' => 'datetime'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::date('daily_report_date', 'Tanggal', true, true),
                    self::selectStatic('work_status', 'Status Kerja', PersonalDataRegistry::workStatuses(), default: 'completed'),
                    self::textarea('work_description', 'Isi Laporan'),
                    self::textarea('desc', 'Catatan'),
                    self::file('image', 'Gambar Bukti', false, 'jpg,jpeg,png', 'daily-reports'),
                ],
            ],

            'pensiun' => [
                'label' => 'Pensiun Pegawai',
                'title' => 'Pensiun & Pengunduran Diri',
                'description' => 'Pengajuan pensiun/resign seluruh pegawai beserta status persetujuannya.',
                'model' => EmployeeRetirement::class,
                'employee_column' => 'employee_id',
                'order' => 'retirement_date',
                'order_direction' => 'desc',
                'search' => ['reason', 'employee.name'],
                'filters' => [
                    'approval_status' => ['label' => 'Status Persetujuan', 'options' => ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']],
                    'master_employee_retirement_type_id' => ['label' => 'Jenis Pensiun', 'options' => fn () => \App\Models\MasterEmployeeRetirementType::orderBy('name')->pluck('name', 'id')->all()],
                ],
                'filter_date' => 'retirement_date',
                'reports' => [['label' => 'Cetak Laporan', 'route' => 'report.career-movement', 'params' => ['type' => 'retirement']]],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'employee.nippam', 'label' => 'NIPPAM'],
                    ['field' => 'employee.department.name', 'label' => 'Departemen'],
                    ['field' => 'employee.position.name', 'label' => 'Posisi'],
                    ['field' => 'retirement_date', 'label' => 'Tanggal Efektif', 'type' => 'date'],
                    ['field' => 'retirementType.name', 'label' => 'Jenis'],
                    ['field' => 'approval_status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]],
                    ['field' => 'is_applied', 'label' => 'Diterapkan', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::selectModel('master_employee_retirement_type_id', 'Jenis Pengunduran Diri', MasterEmployeeRetirementType::class),
                    self::date('retirement_date', 'Tanggal Efektif', true),
                    self::toggle('is_applied', 'Terapkan Langsung (Realisasi)', false),
                    self::date('last_working_day', 'Hari Kerja Terakhir', true),
                    self::textarea('reason', 'Alasan'),
                    self::file('docs', 'Surat Pengunduran Diri', false, 'pdf,jpg,jpeg,png', 'retirement-docs'),
                    self::file('realization_docs', 'Dokumen SK Realisasi', false, 'pdf,jpg,jpeg,png', 'retirement-docs'),
                    self::textarea('handover_notes', 'Catatan Serah Terima'),
                    self::textarea('company_assets', 'Aset Perusahaan'),
                    self::file('handover_document', 'Dokumen Serah Terima', false, 'pdf,jpg,jpeg,png', 'retirement-docs'),
                    self::text('forwarding_address', 'Alamat Setelah Resign'),
                    self::text('forwarding_phone', 'Telepon'),
                    self::text('forwarding_email', 'Email'),
                    self::toggle('need_reference_letter', 'Butuh Surat Referensi', false),
                    self::toggle('agree_exit_interview', 'Bersedia Exit Interview', false),
                    self::textarea('feedback', 'Masukan'),
                ],
            ],

            'mesin-absensi' => [
                'label' => 'Mesin Absensi',
                'title' => 'Mesin Absensi',
                'description' => 'Daftar mesin fingerprint/ADMS beserta status koneksi dan perintahnya.',
                'model' => AttendanceMachine::class,
                'order' => 'name',
                'search' => ['serial_number', 'name', 'device_model'],
                'filters' => [
                    'master_office_location_id' => ['label' => 'Lokasi Kantor', 'options' => fn () => MasterOfficeLocation::query()->orderBy('name')->pluck('name', 'id')->all()],
                    'online' => [
                        'label' => 'Status Mesin',
                        'options' => ['1' => 'Online saja'],
                        'query' => fn ($query, $value) => $value === '1' ? $query->where('last_heard_at', '>=', now()->subMinutes(5)) : $query,
                    ],
                    'time_drift' => [
                        'label' => 'Sinkronisasi Waktu',
                        'options' => ['1' => 'Jam tidak sinkron (>20 detik)'],
                        'query' => fn ($query, $value) => $value === '1'
                            ? $query->whereNotNull('time_drift_seconds')->whereRaw('ABS(time_drift_seconds) > 20')
                            : $query,
                    ],
                ],
                'columns' => [
                    ['field' => 'name', 'label' => 'Nama Mesin', 'primary' => true],
                    ['field' => 'serial_number', 'label' => 'SN'],
                    ['field' => 'device_model', 'label' => 'Tipe'],
                    ['field' => 'officeLocation.name', 'label' => 'Lokasi'],
                    ['field' => 'is_online', 'label' => 'Online', 'type' => 'boolean'],
                    ['field' => 'time_drift_label', 'label' => 'Sinkron Waktu'],
                    ['field' => 'latestCommand.status', 'label' => 'Perintah Terakhir', 'type' => 'map', 'map' => [
                        'pending' => 'Menunggu',
                        'sent' => 'Terkirim',
                        'completed' => 'Berhasil',
                        'failed' => 'Gagal',
                    ]],
                    ['field' => 'last_heard_at', 'label' => 'Terakhir Aktif', 'type' => 'datetime'],
                    ['field' => 'auto_sync_time', 'label' => 'Auto Sync Jam', 'type' => 'boolean'],
                ],
                'fields' => [
                    self::text('serial_number', 'Serial Number (SN)', true),
                    self::text('name', 'Nama Mesin', true),
                    self::selectModel('master_office_location_id', 'Lokasi Kantor', MasterOfficeLocation::class),
                    self::toggle('auto_sync_time', 'Auto Sinkron Jam', false),
                    self::integer('timezone_offset', 'Offset Timezone (jam)', false, 7),
                ],
            ],

            'jadwal-khusus' => [
                'label' => 'Jadwal Khusus',
                'title' => 'Jadwal Khusus',
                'description' => 'Hari libur, cuti bersama, dan jadwal khusus per pegawai.',
                'model' => AttendanceSpecialSchedule::class,
                'employee_column' => 'employee_id',
                'order' => 'date',
                'order_direction' => 'desc',
                'search' => ['description', 'employee.name'],
                'track_user' => true,
                'filters' => [
                    'employee_id' => ['label' => 'Pegawai', 'options' => fn () => Employee::query()->orderBy('name')->pluck('name', 'id')->all()],
                    'type' => ['label' => 'Tipe', 'options' => [
                        'libur_nasional' => 'Libur Nasional',
                        'cuti_bersama' => 'Cuti Bersama',
                        'lainnya' => 'Lainnya',
                    ]],
                    'is_working' => ['label' => 'Wajib Masuk', 'options' => ['1' => 'Wajib masuk', '0' => 'Libur']],
                ],
                'filter_date' => 'date',
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'is_working', 'label' => 'Masuk Kerja', 'type' => 'boolean'],
                    ['field' => 'type', 'label' => 'Tipe', 'type' => 'map', 'map' => [
                        'libur_nasional' => 'Libur Nasional',
                        'cuti_bersama' => 'Cuti Bersama',
                        'lainnya' => 'Lainnya',
                    ]],
                    ['field' => 'description', 'label' => 'Keterangan', 'muted' => true],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::date('date', 'Tanggal', true),
                    self::toggle('is_working', 'Masuk Kerja'),
                    self::selectStatic('type', 'Tipe', [
                        'libur_nasional' => 'Libur Nasional',
                        'cuti_bersama' => 'Cuti Bersama',
                        'lainnya' => 'Lainnya',
                    ], default: 'lainnya'),
                    self::textarea('description', 'Keterangan'),
                ],
            ],

            'penilaian-kinerja' => [
                'label' => 'Penilaian Kinerja',
                'title' => 'Penilaian Kinerja',
                'description' => 'Penilaian kinerja pegawai per periode.',
                'model' => PerformanceAppraisal::class,
                'employee_column' => 'employee_id',
                'order' => 'appraisal_date',
                'order_direction' => 'desc',
                'search' => ['appraisal_period', 'employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'appraisal_period', 'label' => 'Periode'],
                    ['field' => 'appraisal_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'performance_grade', 'label' => 'Grade'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::text('appraisal_period', 'Periode Penilaian', true),
                    self::date('appraisal_date', 'Tanggal Penilaian', true, true),
                    self::selectModel('appraiser_id', 'Penilai', User::class, required: false),
                    self::number('total_score', 'Total Skor', false),
                    self::text('performance_grade', 'Grade Kinerja'),
                    self::textarea('strengths', 'Kelebihan'),
                    self::textarea('weaknesses', 'Kekurangan'),
                    self::textarea('recommendations', 'Rekomendasi'),
                    self::textarea('employee_comment', 'Komentar Pegawai'),
                    self::selectStatic('status', 'Status', [
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ], default: 'draft'),
                ],
            ],

            'dokumen-pegawai' => [
                'label' => 'Dokumen Pegawai',
                'title' => 'Dokumen Pegawai',
                'description' => 'Arsip dokumen seluruh pegawai.',
                'model' => EmployeeDocument::class,
                'employee_column' => 'employee_id',
                'order' => 'document_name',
                'search' => ['document_name', 'document_type', 'employee.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'employee.name', 'label' => 'Pegawai', 'primary' => true],
                    ['field' => 'document_name', 'label' => 'Nama Dokumen'],
                    ['field' => 'document_type', 'label' => 'Jenis'],
                    ['field' => 'issue_date', 'label' => 'Terbit', 'type' => 'date'],
                    ['field' => 'expiry_date', 'label' => 'Kedaluwarsa', 'type' => 'date'],
                ],
                'fields' => [
                    self::employee('employee_id'),
                    self::text('document_type', 'Jenis Dokumen', true),
                    self::text('document_number', 'Nomor Dokumen'),
                    self::text('document_name', 'Nama Dokumen', true),
                    self::selectModel('master_employee_archive_type_id', 'Jenis Arsip', MasterEmployeeArchiveType::class, required: false),
                    self::date('issue_date', 'Tanggal Terbit'),
                    self::date('expiry_date', 'Tanggal Kedaluwarsa'),
                    self::textarea('notes', 'Keterangan'),
                    self::file('file_path', 'File Dokumen', true, 'pdf,jpg,jpeg,png', 'employee-documents'),
                ],
            ],

            'interview' => [
                'label' => 'Proses Interview',
                'title' => 'Proses Interview',
                'description' => 'Jadwal, hasil, dan feedback interview pelamar.',
                'model' => InterviewProcess::class,
                'order' => 'interview_date',
                'order_direction' => 'desc',
                'search' => ['interviewer_name', 'jobApplication.name'],
                'track_user' => true,
                'columns' => [
                    ['field' => 'jobApplication.name', 'label' => 'Pelamar', 'primary' => true],
                    ['field' => 'interview_stage', 'label' => 'Tahap'],
                    ['field' => 'interview_type', 'label' => 'Jenis'],
                    ['field' => 'interview_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'interview_time', 'label' => 'Jam'],
                    ['field' => 'interview_location', 'label' => 'Lokasi'],
                    ['field' => 'interviewer_name', 'label' => 'Pewawancara'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => InterviewProcess::getStatusOptions()],
                    ['field' => 'result', 'label' => 'Hasil', 'type' => 'map', 'map' => InterviewProcess::getResultOptions()],
                    ['field' => 'score', 'label' => 'Nilai'],
                ],
                'fields' => [
                    self::selectModel('job_application_id', 'Pelamar', JobApplication::class),
                    self::integer('interview_stage', 'Tahap ke-', true, 1),
                    self::selectStatic('interview_type', 'Jenis Interview', InterviewProcess::getInterviewTypeOptions()),
                    self::selectStatic('status', 'Status', InterviewProcess::getStatusOptions(), default: 'scheduled'),
                    self::date('interview_date', 'Tanggal Interview', true),
                    self::text('interview_time', 'Jam Interview', true),
                    self::text('interview_location', 'Lokasi'),
                    self::text('interviewer_name', 'Nama Pewawancara'),
                    self::selectModel('interviewer_id', 'Pewawancara (User)', User::class, required: false),
                    self::selectStatic('result', 'Hasil', InterviewProcess::getResultOptions(), required: false, default: 'pending'),
                    self::number('score', 'Skor', false),
                    self::textarea('notes', 'Catatan'),
                    self::textarea('feedback', 'Feedback'),
                ],
            ],

            'arsip-lamaran' => [
                'label' => 'Arsip Lamaran',
                'title' => 'Arsip Lamaran',
                'description' => 'Keputusan akhir lamaran beserta data kontrak yang diusulkan.',
                'model' => JobApplicationArchive::class,
                'order' => 'decision_date',
                'order_direction' => 'desc',
                'search' => ['decision_reason', 'jobApplication.name'],
                'columns' => [
                    ['field' => 'jobApplication.name', 'label' => 'Pelamar', 'primary' => true],
                    ['field' => 'decision', 'label' => 'Keputusan', 'type' => 'map', 'map' => [
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                    ]],
                    ['field' => 'decision_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['field' => 'proposed_salary', 'label' => 'Gaji Diusulkan', 'type' => 'money'],
                ],
                'fields' => [
                    self::selectModel('job_application_id', 'Lamaran Kerja', JobApplication::class),
                    self::selectStatic('decision', 'Keputusan', [
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                    ]),
                    self::textarea('decision_reason', 'Alasan Keputusan'),
                    self::date('decision_date', 'Tanggal Keputusan', true, true),
                    self::selectModel('decided_by', 'Diputuskan Oleh', User::class, required: false),
                    self::selectModel('proposed_agreement_type_id', 'Jenis Kontrak', MasterEmployeeAgreement::class, required: false),
                    self::selectModel('proposed_employment_status_id', 'Status Kepegawaian', MasterEmployeeStatusEmployment::class, required: false),
                    self::selectModel('proposed_grade_id', 'Golongan', MasterEmployeeGrade::class, required: false),
                    self::selectModel('proposed_non_permanent_salary_id', 'Standar UMK', MasterEmployeeNonPermanentSalary::class, required: false),
                    self::number('proposed_salary', 'Gaji Diusulkan', false),
                    self::date('proposed_start_date', 'Tanggal Mulai'),
                ],
            ],

            'lamaran-kerja' => [
                'label' => 'Lamaran Kerja',
                'title' => 'Lamaran Kerja',
                'description' => 'Data pelamar dan status seleksinya.',
                'model' => JobApplication::class,
                'order' => 'id',
                'order_direction' => 'desc',
                'search' => ['name', 'email', 'phone_number', 'id_number'],
                'columns' => [
                    ['field' => 'name', 'label' => 'Pelamar', 'primary' => true],
                    ['field' => 'appliedPosition.name', 'label' => 'Posisi Dilamar'],
                    ['field' => 'email', 'label' => 'Email'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => [
                        'submitted' => 'Baru Dikirim',
                        'reviewed' => 'Sedang Direview',
                        'interview_scheduled' => 'Dijadwalkan Interview',
                        'interviewed' => 'Sudah Interview',
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                        'withdrawn' => 'Dibatalkan',
                    ]],
                ],
                'fields' => [
                    self::text('name', 'Nama Lengkap', true),
                    self::text('id_number', 'NIK (KTP)', true),
                    self::text('place_birth', 'Tempat Lahir', true),
                    self::date('date_birth', 'Tanggal Lahir', true),
                    self::selectStatic('gender', 'Jenis Kelamin', [
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ]),
                    self::selectStatic('marital_status', 'Status Pernikahan', [
                        'single' => 'Belum Menikah',
                        'married' => 'Menikah',
                        'divorced' => 'Cerai',
                        'widowed' => 'Janda/Duda',
                    ]),
                    self::textarea('address', 'Alamat'),
                    self::text('phone_number', 'No. Telepon', true),
                    self::text('email', 'Email', true),
                    self::file('photo', 'Foto Pas (4x6)', true, 'jpg,jpeg,png', 'job-application-photos'),
                    self::selectModel('applied_department_id', 'Bagian Dilamar', MasterDepartment::class),
                    self::selectModel('applied_sub_department_id', 'Sub Bagian', MasterSubDepartment::class, required: false),
                    self::selectModel('applied_position_id', 'Posisi Dilamar', MasterEmployeePosition::class),
                    self::selectModel('education_level_id', 'Pendidikan Terakhir', MasterEmployeeEducation::class, required: false),
                    self::text('education_institution', 'Institusi Pendidikan'),
                    self::text('education_major', 'Jurusan'),
                    self::integer('education_graduation_year', 'Tahun Lulus', false),
                    self::number('education_gpa', 'IPK', false),
                    self::text('last_company_name', 'Perusahaan Terakhir'),
                    self::text('last_position', 'Jabatan Terakhir'),
                    self::date('last_work_start_date', 'Mulai Bekerja'),
                    self::date('last_work_end_date', 'Selesai Bekerja'),
                    self::textarea('last_work_description', 'Deskripsi Pekerjaan Terakhir'),
                    self::number('last_salary', 'Gaji Terakhir', false),
                    self::number('expected_salary', 'Ekspektasi Gaji', false),
                    self::date('available_start_date', 'Siap Mulai Kerja'),
                    self::selectStatic('status', 'Status Seleksi', [
                        'submitted' => 'Baru Dikirim',
                        'reviewed' => 'Sedang Direview',
                        'interview_scheduled' => 'Dijadwalkan Interview',
                        'interviewed' => 'Sudah Interview',
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                        'withdrawn' => 'Dibatalkan',
                    ], default: 'submitted'),
                    self::text('reference_name', 'Nama Referensi'),
                    self::text('reference_phone', 'Telepon Referensi'),
                    self::text('reference_relation', 'Hubungan Referensi'),
                    self::textarea('notes', 'Catatan'),
                ],
            ],
        ];

        // Recruitment is handled by the dedicated recruitment components. The
        // generic CRUD path must not create archives/applications directly
        // because it bypasses snapshots and the decision workflow.
        unset($modules['arsip-lamaran']);

        return $modules;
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
    private static function employee(string $column = 'employee_id', string $label = 'Pegawai'): array
    {
        return [
            'name' => $column,
            'type' => 'employee',
            'label' => $label,
            'options' => fn (): array => Employee::query()->orderBy('name')->pluck('name', 'id')->all(),
            'rules' => 'required|integer|exists:employees,id',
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
    private static function number(string $name, string $label, bool $required = false, int|float|null $default = null): array
    {
        return [
            'name' => $name,
            'type' => 'number',
            'label' => $label,
            'step' => '0.01',
            'default' => $default,
            'rules' => ($required ? 'required' : 'nullable').'|numeric|min:0',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function integer(string $name, string $label, bool $required = false, int|float|null $default = null): array
    {
        return [
            'name' => $name,
            'type' => 'integer',
            'label' => $label,
            'step' => 1,
            'default' => $default,
            'rules' => ($required ? 'required' : 'nullable').'|integer|min:0',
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
                ->when(Schema::hasColumn($table, 'is_active'), fn ($query) => $query->where('is_active', true))
                ->orderBy($labelColumn)
                ->pluck($labelColumn, 'id')
                ->all(),
            'rules' => ($required ? 'required' : 'nullable').'|integer|exists:'.$table.',id',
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
