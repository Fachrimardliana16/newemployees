<?php

namespace App\Livewire\Panel\Employees;

use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeGradeBenefit;
use App\Models\MasterEmployeeNonPermanentSalary;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeePositionBenefit;
use App\Models\MasterEmployeePositionSalaryCut;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterSubDepartment;
use App\Support\AppCache;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
#[Title('Formulir Pegawai')]
class Form extends Component
{
    use WithFileUploads;

    public ?Employee $employee = null;

    public bool $isEdit = false;

    public string $tab = 'personal';

    public string $work_unit_type = '';

    public $photo;

    public ?string $existingPhoto = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, array<int, string>> */
    private const TAB_FIELDS = [
        'personal' => ['name', 'nippam', 'pin', 'gender', 'date_birth', 'place_birth', 'marital_status', 'religion', 'blood_type', 'photo'],
        'contact' => ['address', 'phone_number', 'id_number', 'email', 'office_email', 'familycard_number'],
        'finance' => [
            'bank_account_number', 'bpjs_tk_number', 'bpjs_tk_status',
            'bpjs_kes_number', 'bpjs_kes_status', 'bpjs_kes_class',
            'rek_dplk_pribadi', 'rek_dplk_bersama',
            'dapenma_number', 'dapenma_phdp', 'dapenma_status', 'npwp_number',
        ],
        'employment' => [
            'work_unit_type', 'bagian_id', 'cabang_id', 'unit_id', 'departments_id',
            'sub_department_id', 'employee_position_id', 'basic_salary_id',
            'employee_service_grade_id', 'non_permanent_salary_id',
            'employee_education_id', 'employment_status_id', 'master_employee_agreement_id',
        ],
        'dates' => [
            'entry_date', 'probation_appointment_date', 'permanent_appointment_date',
            'agreement_date_start', 'agreement_date_end',
            'grade_date_start', 'grade_date_end',
            'periodic_salary_date_start', 'periodic_salary_date_end',
            'leave_balance',
        ],
    ];

    public function mount(?Employee $employee = null): void
    {
        $user = Auth::user();

        if ($employee && $employee->exists) {
            abort_unless(PanelContext::allows($user, 'update_employee'), 403);
            $this->employee = $employee;
            $this->isEdit = true;
            $this->existingPhoto = $employee->image ?: null;
            $this->hydrateFromEmployee($employee);
        } else {
            abort_unless(PanelContext::allows($user, 'create_employee'), 403);
            $this->employee = null;
            $this->isEdit = false;
            $this->form = $this->defaultFormState();
        }
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, self::TAB_FIELDS)) {
            $this->tab = $tab;
        }
    }

    public function updatedWorkUnitType(string $value): void
    {
        $this->form['bagian_id'] = '';
        $this->form['cabang_id'] = '';
        $this->form['unit_id'] = '';
        $this->form['departments_id'] = '';
        $this->form['sub_department_id'] = '';
    }

    public function updatedFormBagianId(mixed $value): void
    {
        if ($this->work_unit_type === 'bagian') {
            $this->form['departments_id'] = (string) $value;
            $this->form['sub_department_id'] = '';
        }
    }

    public function updatedFormCabangId(mixed $value): void
    {
        if ($this->work_unit_type === 'cabang') {
            $this->form['departments_id'] = (string) $value;
            $this->form['sub_department_id'] = '';
        }
    }

    public function updatedFormUnitId(mixed $value): void
    {
        if ($this->work_unit_type === 'unit') {
            $this->form['departments_id'] = (string) $value;
            $this->form['sub_department_id'] = '';
        }
    }

    public function updatedFormBasicSalaryId(): void
    {
        $this->form['employee_service_grade_id'] = '';
    }

    public function save()
    {
        $user = Auth::user();
        abort_unless(
            PanelContext::allows($user, $this->isEdit ? 'update_employee' : 'create_employee'),
            403
        );

        try {
            $this->validate($this->rules(), $this->messages());
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->jumpToFirstErrorTab(array_keys($exception->errors()));
            throw $exception;
        }

        // Duplicate check for encrypted id_number in PHP
        $nik = trim((string) ($this->form['id_number'] ?? ''));
        if ($nik !== '') {
            $currentId = $this->employee?->id;
            $duplicate = Employee::withTrashed()
                ->get(['id', 'id_number'])
                ->first(fn (Employee $row): bool => $row->id !== $currentId && (string) $row->id_number === $nik);

            if ($duplicate) {
                $this->tab = 'contact';
                $this->addError('form.id_number', 'NIK (KTP) sudah terdaftar pada pegawai lain.');

                return null;
            }
        }

        $unitType = $this->work_unit_type;
        $departmentId = match ($unitType) {
            'bagian' => $this->nullableInt($this->form['bagian_id'] ?? null),
            'cabang' => $this->nullableInt($this->form['cabang_id'] ?? null),
            'unit' => $this->nullableInt($this->form['unit_id'] ?? null),
            default => $this->nullableInt($this->form['departments_id'] ?? null),
        };

        $data = [
            'name' => trim((string) $this->form['name']),
            'nippam' => $this->nullableString($this->form['nippam'] ?? null),
            'pin' => $this->nullableString($this->form['pin'] ?? null),
            'gender' => $this->nullableString($this->form['gender'] ?? null),
            'date_birth' => $this->nullableString($this->form['date_birth'] ?? null),
            'place_birth' => $this->nullableString($this->form['place_birth'] ?? null),
            'marital_status' => $this->nullableString($this->form['marital_status'] ?? null),
            'religion' => $this->nullableString($this->form['religion'] ?? null),
            'blood_type' => $this->nullableString($this->form['blood_type'] ?? null),
            'address' => $this->nullableString($this->form['address'] ?? null),
            'phone_number' => $this->nullableString($this->form['phone_number'] ?? null),
            'id_number' => $nik !== '' ? $nik : null,
            'email' => $this->nullableString($this->form['email'] ?? null),
            'office_email' => $this->nullableString($this->form['office_email'] ?? null),
            'familycard_number' => $this->nullableString($this->form['familycard_number'] ?? null),
            'bank_account_number' => $this->nullableString($this->form['bank_account_number'] ?? null),
            'bpjs_tk_number' => $this->nullableString($this->form['bpjs_tk_number'] ?? null),
            'bpjs_tk_status' => $this->nullableString($this->form['bpjs_tk_status'] ?? null),
            'bpjs_kes_number' => $this->nullableString($this->form['bpjs_kes_number'] ?? null),
            'bpjs_kes_status' => $this->nullableString($this->form['bpjs_kes_status'] ?? null),
            'bpjs_kes_class' => $this->nullableString($this->form['bpjs_kes_class'] ?? null),
            'rek_dplk_pribadi' => $this->nullableString($this->form['rek_dplk_pribadi'] ?? null),
            'rek_dplk_bersama' => $this->nullableString($this->form['rek_dplk_bersama'] ?? null),
            'dapenma_number' => $this->nullableString($this->form['dapenma_number'] ?? null),
            'dapenma_phdp' => $this->nullableFloat($this->form['dapenma_phdp'] ?? null),
            'dapenma_status' => $this->nullableString($this->form['dapenma_status'] ?? null),
            'npwp_number' => $this->nullableString($this->form['npwp_number'] ?? null),
            'bagian_id' => $unitType === 'bagian' ? $departmentId : null,
            'cabang_id' => $unitType === 'cabang' ? $departmentId : null,
            'unit_id' => $unitType === 'unit' ? $departmentId : null,
            'departments_id' => $departmentId,
            'sub_department_id' => $departmentId ? $this->nullableInt($this->form['sub_department_id'] ?? null) : null,
            'employee_position_id' => $this->nullableInt($this->form['employee_position_id'] ?? null),
            'basic_salary_id' => $this->nullableInt($this->form['basic_salary_id'] ?? null),
            'employee_service_grade_id' => $this->nullableInt($this->form['employee_service_grade_id'] ?? null),
            'non_permanent_salary_id' => $this->nullableInt($this->form['non_permanent_salary_id'] ?? null),
            'employee_education_id' => $this->nullableInt($this->form['employee_education_id'] ?? null),
            'employment_status_id' => $this->nullableInt($this->form['employment_status_id'] ?? null),
            'master_employee_agreement_id' => $this->nullableInt($this->form['master_employee_agreement_id'] ?? null),
            'entry_date' => $this->nullableString($this->form['entry_date'] ?? null),
            'probation_appointment_date' => $this->nullableString($this->form['probation_appointment_date'] ?? null),
            'permanent_appointment_date' => $this->nullableString($this->form['permanent_appointment_date'] ?? null),
            'agreement_date_start' => $this->nullableString($this->form['agreement_date_start'] ?? null),
            'agreement_date_end' => $this->nullableString($this->form['agreement_date_end'] ?? null),
            'grade_date_start' => $this->nullableString($this->form['grade_date_start'] ?? null),
            'grade_date_end' => $this->nullableString($this->form['grade_date_end'] ?? null),
            'periodic_salary_date_start' => $this->nullableString($this->form['periodic_salary_date_start'] ?? null),
            'periodic_salary_date_end' => $this->nullableString($this->form['periodic_salary_date_end'] ?? null),
            'leave_balance' => is_numeric($this->form['leave_balance'] ?? null) ? (int) $this->form['leave_balance'] : 12,
        ];

        $oldPhoto = $this->employee?->image;
        $newPhotoPath = null;

        if ($this->photo) {
            $newPhotoPath = PanelFiles::storeOptimized($this->photo, 'employees/photos', 'public', 960, 82);
            $data['image'] = $newPhotoPath;
        }

        try {
            if ($this->isEdit && $this->employee) {
                $this->employee->update($data);
                $saved = $this->employee;

                if ($newPhotoPath && $oldPhoto && $newPhotoPath !== $oldPhoto) {
                    PanelFiles::delete($oldPhoto);
                }

                $message = 'Data pegawai berhasil diperbarui.';
            } else {
                if (empty($data['pin'])) {
                    $data['pin'] = Employee::generatePin();
                }
                if (empty($data['nippam'])) {
                    $data['nippam'] = Employee::generateNippam($data['date_birth']);
                }
                // employees.users_id is NOT NULL in MySQL strict mode; keep account_user_id NULL until linked.
                $data['users_id'] = Auth::id();

                $saved = Employee::create($data);
                $message = 'Pegawai baru berhasil ditambahkan.';
            }
        } catch (QueryException $e) {
            if ($newPhotoPath) {
                PanelFiles::delete($newPhotoPath);
            }

            Log::error('Employee save failed', [
                'employee_id' => $this->employee?->id,
                'user_id' => Auth::id(),
                'message' => $e->getMessage(),
            ]);

            $friendly = 'Terjadi kesalahan saat menyimpan data pegawai.';
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $friendly = 'Data duplikat terdeteksi (periksa NIPPAM, PIN, atau email).';
            } elseif (str_contains($e->getMessage(), 'Incorrect decimal value')) {
                $friendly = 'Kolom angka seperti PHDP Dapenma harus berisi angka atau dikosongkan.';
            }

            session()->flash('error', $friendly);

            return null;
        }

        AppCache::forgetEmployeeStats();
        Cache::forget('employee_tabs_data');
        session()->flash('success', $message);

        return $this->redirectRoute('panel.employee.employees.show', ['employee' => $saved->id], navigate: false);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $ignoreId = $this->employee?->id;

        return [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'form.name' => ['required', 'string', 'max:255'],
            'form.nippam' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'nippam')->ignore($ignoreId)],
            'form.pin' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'pin')->ignore($ignoreId)],
            'form.gender' => ['required', 'in:male,female'],
            'form.date_birth' => ['required', 'date', 'before:today'],
            'form.place_birth' => ['required', 'string', 'max:255'],
            'form.marital_status' => ['required', 'in:single,married,divorced,widowed'],
            'form.religion' => ['nullable', 'string', 'max:50'],
            'form.blood_type' => ['nullable', 'in:A,B,AB,O'],

            'form.address' => ['nullable', 'string', 'max:500'],
            'form.phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'form.id_number' => ['nullable', 'digits:16'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.office_email' => ['nullable', 'email', 'max:255'],
            'form.familycard_number' => ['nullable', 'digits:16'],

            'form.bank_account_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9\-]+$/'],
            'form.bpjs_tk_number' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]+$/'],
            'form.bpjs_tk_status' => ['nullable', 'in:Aktif,Non-Aktif'],
            'form.bpjs_kes_number' => ['nullable', 'string', 'max:13', 'regex:/^[0-9]+$/'],
            'form.bpjs_kes_status' => ['nullable', 'in:Aktif,Non-Aktif'],
            'form.bpjs_kes_class' => ['nullable', 'in:Kelas 1,Kelas 2,Kelas 3'],
            'form.rek_dplk_pribadi' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-]+$/'],
            'form.rek_dplk_bersama' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-]+$/'],
            'form.dapenma_number' => ['nullable', 'string', 'max:50'],
            'form.dapenma_phdp' => ['nullable', 'numeric', 'min:0'],
            'form.dapenma_status' => ['nullable', 'in:Aktif,Non-Aktif'],
            'form.npwp_number' => ['nullable', 'string', 'max:20'],

            'work_unit_type' => ['required', 'in:bagian,cabang,unit'],
            'form.bagian_id' => ['nullable', 'required_if:work_unit_type,bagian', 'exists:master_departments,id'],
            'form.cabang_id' => ['nullable', 'required_if:work_unit_type,cabang', 'exists:master_departments,id'],
            'form.unit_id' => ['nullable', 'required_if:work_unit_type,unit', 'exists:master_departments,id'],
            'form.sub_department_id' => ['nullable', 'exists:master_sub_departments,id'],
            'form.employee_position_id' => ['required', 'exists:master_employee_positions,id'],
            'form.basic_salary_id' => ['nullable', 'exists:master_employee_grades,id'],
            'form.employee_service_grade_id' => ['nullable', 'exists:master_employee_service_grades,id'],
            'form.non_permanent_salary_id' => ['nullable', 'exists:master_employee_non_permanent_salaries,id'],
            'form.employee_education_id' => ['nullable', 'exists:master_employee_education,id'],
            'form.employment_status_id' => ['required', 'exists:master_employee_status_employments,id'],
            'form.master_employee_agreement_id' => ['nullable', 'exists:master_employee_agreements,id'],

            'form.entry_date' => ['required', 'date'],
            'form.probation_appointment_date' => ['nullable', 'date', 'after_or_equal:form.entry_date'],
            'form.permanent_appointment_date' => ['nullable', 'date', 'after_or_equal:form.probation_appointment_date'],
            'form.agreement_date_start' => ['nullable', 'date'],
            'form.agreement_date_end' => ['nullable', 'date', 'after_or_equal:form.agreement_date_start'],
            'form.grade_date_start' => ['nullable', 'date'],
            'form.grade_date_end' => ['nullable', 'date', 'after_or_equal:form.grade_date_start'],
            'form.periodic_salary_date_start' => ['nullable', 'date'],
            'form.periodic_salary_date_end' => ['nullable', 'date', 'after_or_equal:form.periodic_salary_date_start'],
            'form.leave_balance' => ['nullable', 'integer', 'min:0', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'form.name.required' => 'Nama lengkap wajib diisi.',
            'form.nippam.unique' => 'NIPPAM sudah digunakan pegawai lain.',
            'form.pin.unique' => 'PIN absensi sudah digunakan pegawai lain.',
            'form.gender.required' => 'Jenis kelamin wajib dipilih.',
            'form.date_birth.required' => 'Tanggal lahir wajib diisi.',
            'form.date_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
            'form.place_birth.required' => 'Tempat lahir wajib diisi.',
            'form.marital_status.required' => 'Status perkawinan wajib dipilih.',
            'form.id_number.digits' => 'NIK (KTP) harus tepat 16 digit.',
            'form.familycard_number.digits' => 'Nomor KK harus tepat 16 digit.',
            'work_unit_type.required' => 'Tipe unit kerja wajib dipilih.',
            'form.bagian_id.required_if' => 'Bagian wajib dipilih.',
            'form.cabang_id.required_if' => 'Cabang wajib dipilih.',
            'form.unit_id.required_if' => 'Unit wajib dipilih.',
            'form.employee_position_id.required' => 'Jabatan wajib dipilih.',
            'form.employment_status_id.required' => 'Status kepegawaian wajib dipilih.',
            'form.entry_date.required' => 'Tanggal masuk wajib diisi.',
        ];
    }

    public function render(): View
    {
        $deptId = $this->nullableInt($this->form['departments_id'] ?? null);
        $positionId = $this->nullableInt($this->form['employee_position_id'] ?? null);
        $gradeId = $this->nullableInt($this->form['basic_salary_id'] ?? null);
        $mkgId = $this->nullableInt($this->form['employee_service_grade_id'] ?? null);
        $nonPermId = $this->nullableInt($this->form['non_permanent_salary_id'] ?? null);

        $estimation = $this->buildEstimation($positionId, $gradeId, $mkgId, $nonPermId);

        $errorKeys = array_keys($this->getErrorBag()->toArray());
        $tabErrors = [];
        foreach (self::TAB_FIELDS as $tabKey => $fields) {
            $tabErrors[$tabKey] = false;
            foreach ($errorKeys as $key) {
                $clean = str_starts_with($key, 'form.') ? substr($key, 5) : $key;
                if (in_array($clean, $fields, true)) {
                    $tabErrors[$tabKey] = true;
                    break;
                }
            }
        }

        return view('livewire.panel.employees.form', [
            'bagianOptions' => MasterDepartment::bagian()->orderBy('name')->pluck('name', 'id')->all(),
            'cabangOptions' => MasterDepartment::cabang()->orderBy('name')->pluck('name', 'id')->all(),
            'unitOptions' => MasterDepartment::unit()->orderBy('name')->pluck('name', 'id')->all(),
            'subDepartmentOptions' => $deptId
                ? MasterSubDepartment::query()->where('departments_id', $deptId)->orderBy('name')->pluck('name', 'id')->all()
                : [],
            'positionOptions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id')->all(),
            'gradeOptions' => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'id')->all(),
            'mkgOptions' => MasterEmployeeServiceGrade::query()->orderBy('service_grade')->get(['id', 'service_grade', 'desc'])
                ->mapWithKeys(fn ($row) => [$row->id => $row->desc ?: ($row->service_grade.' Tahun')])
                ->all(),
            'nonPermanentSalaryOptions' => MasterEmployeeNonPermanentSalary::query()->orderBy('name')->get(['id', 'name', 'amount'])
                ->mapWithKeys(fn ($row) => [$row->id => $row->name.' — Rp '.number_format((float) $row->amount, 0, ',', '.')])
                ->all(),
            'educationOptions' => MasterEmployeeEducation::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statusOptions' => MasterEmployeeStatusEmployment::query()->orderBy('name')->pluck('name', 'id')->all(),
            'agreementOptions' => MasterEmployeeAgreement::query()->orderBy('name')->pluck('name', 'id')->all(),
            'estimation' => $estimation,
            'tabErrors' => $tabErrors,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildEstimation(?int $positionId, ?int $gradeId, ?int $mkgId, ?int $nonPermId): ?array
    {
        if (! $positionId && ! $gradeId && ! $nonPermId) {
            return null;
        }

        $baseSalary = 0.0;
        $baseLabel = 'Pilih Golongan dan MKG';

        if ($gradeId && $mkgId) {
            $basic = MasterEmployeeBasicSalary::query()
                ->where('employee_grade_id', $gradeId)
                ->where('employee_service_grade_id', $mkgId)
                ->value('amount');

            if ($basic !== null) {
                $baseSalary = (float) $basic;
                $baseLabel = 'Rp '.number_format($baseSalary, 0, ',', '.');
            } else {
                $baseLabel = 'Data gaji pokok belum diinput';
            }
        } elseif ($nonPermId) {
            $amount = MasterEmployeeNonPermanentSalary::query()->whereKey($nonPermId)->value('amount');
            if ($amount !== null) {
                $baseSalary = (float) $amount;
                $baseLabel = 'Rp '.number_format($baseSalary, 0, ',', '.').' (UMK/Non-Tetap)';
            }
        }

        $positionBenefits = $positionId
            ? MasterEmployeePositionBenefit::query()->with('benefit:id,name')->where('employee_position_id', $positionId)->get()
            : collect();

        $gradeBenefits = $gradeId
            ? MasterEmployeeGradeBenefit::query()->with('benefit:id,name')->where('employee_grade_id', $gradeId)->get()
            : collect();

        $positionCuts = $positionId
            ? MasterEmployeePositionSalaryCut::query()->with('salaryCut:id,name')->where('employee_position_id', $positionId)->get()
            : collect();

        $posBenefitSum = (float) $positionBenefits->sum('amount');
        $gradeBenefitSum = (float) $gradeBenefits->sum('amount');
        $familyEstimate = $baseSalary * 0.1;
        $berasEstimate = 150000.0;
        $airEstimate = 101100.0;

        return [
            'base_label' => $baseLabel,
            'position_benefits' => $positionBenefits->map(fn ($b) => [
                'name' => $b->benefit?->name ?? 'Tunjangan',
                'amount' => (float) $b->amount,
            ])->all(),
            'grade_benefits' => $gradeBenefits->map(fn ($b) => [
                'name' => $b->benefit?->name ?? 'Tunjangan',
                'amount' => (float) $b->amount,
            ])->all(),
            'position_cuts' => $positionCuts->map(fn ($c) => [
                'name' => $c->salaryCut?->name ?? 'Potongan',
                'amount' => (float) $c->amount,
            ])->all(),
            'gross_estimate' => $baseSalary + $posBenefitSum + $gradeBenefitSum + $familyEstimate + $berasEstimate + $airEstimate,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultFormState(): array
    {
        return [
            'name' => '',
            'nippam' => '',
            'pin' => '',
            'gender' => '',
            'date_birth' => '',
            'place_birth' => '',
            'marital_status' => '',
            'religion' => '',
            'blood_type' => '',
            'address' => '',
            'phone_number' => '',
            'id_number' => '',
            'email' => '',
            'office_email' => '',
            'familycard_number' => '',
            'bank_account_number' => '',
            'bpjs_tk_number' => '',
            'bpjs_tk_status' => '',
            'bpjs_kes_number' => '',
            'bpjs_kes_status' => '',
            'bpjs_kes_class' => '',
            'rek_dplk_pribadi' => '',
            'rek_dplk_bersama' => '',
            'dapenma_number' => '',
            'dapenma_phdp' => '',
            'dapenma_status' => '',
            'npwp_number' => '',
            'bagian_id' => '',
            'cabang_id' => '',
            'unit_id' => '',
            'departments_id' => '',
            'sub_department_id' => '',
            'employee_position_id' => '',
            'basic_salary_id' => '',
            'employee_service_grade_id' => '',
            'non_permanent_salary_id' => '',
            'employee_education_id' => '',
            'employment_status_id' => '',
            'master_employee_agreement_id' => '',
            'entry_date' => now()->toDateString(),
            'probation_appointment_date' => '',
            'permanent_appointment_date' => '',
            'agreement_date_start' => '',
            'agreement_date_end' => '',
            'grade_date_start' => '',
            'grade_date_end' => '',
            'periodic_salary_date_start' => '',
            'periodic_salary_date_end' => '',
            'leave_balance' => 12,
        ];
    }

    private function hydrateFromEmployee(Employee $employee): void
    {
        $fmtDate = static fn ($value): string => $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? (string) $value : '');

        if ($employee->unit_id) {
            $this->work_unit_type = 'unit';
        } elseif ($employee->cabang_id) {
            $this->work_unit_type = 'cabang';
        } elseif ($employee->bagian_id) {
            $this->work_unit_type = 'bagian';
        } elseif ($employee->departments_id) {
            $deptType = strtolower(trim((string) $employee->department?->type));
            $this->work_unit_type = in_array($deptType, ['bagian', 'cabang', 'unit'], true) ? $deptType : 'bagian';
        }

        $this->form = [
            'name' => (string) $employee->name,
            'nippam' => (string) ($employee->nippam ?? ''),
            'pin' => (string) ($employee->pin ?? ''),
            'gender' => (string) ($employee->gender ?? ''),
            'date_birth' => $fmtDate($employee->date_birth),
            'place_birth' => (string) ($employee->place_birth ?? ''),
            'marital_status' => (string) ($employee->marital_status ?? ''),
            'religion' => (string) ($employee->religion ?? ''),
            'blood_type' => (string) ($employee->blood_type ?? ''),
            'address' => (string) ($employee->address ?? ''),
            'phone_number' => (string) ($employee->phone_number ?? ''),
            'id_number' => (string) ($employee->id_number ?? ''),
            'email' => (string) ($employee->email ?? ''),
            'office_email' => (string) ($employee->office_email ?? ''),
            'familycard_number' => (string) ($employee->familycard_number ?? ''),
            'bank_account_number' => (string) ($employee->bank_account_number ?? ''),
            'bpjs_tk_number' => (string) ($employee->bpjs_tk_number ?? ''),
            'bpjs_tk_status' => (string) ($employee->bpjs_tk_status ?? ''),
            'bpjs_kes_number' => (string) ($employee->bpjs_kes_number ?? ''),
            'bpjs_kes_status' => (string) ($employee->bpjs_kes_status ?? ''),
            'bpjs_kes_class' => (string) ($employee->bpjs_kes_class ?? ''),
            'rek_dplk_pribadi' => (string) ($employee->rek_dplk_pribadi ?? ''),
            'rek_dplk_bersama' => (string) ($employee->rek_dplk_bersama ?? ''),
            'dapenma_number' => (string) ($employee->dapenma_number ?? ''),
            'dapenma_phdp' => $employee->dapenma_phdp !== null ? (string) $employee->dapenma_phdp : '',
            'dapenma_status' => (string) ($employee->dapenma_status ?? ''),
            'npwp_number' => (string) ($employee->npwp_number ?? ''),
            'bagian_id' => (string) ($employee->bagian_id ?: ($this->work_unit_type === 'bagian' ? $employee->departments_id : '')),
            'cabang_id' => (string) ($employee->cabang_id ?: ($this->work_unit_type === 'cabang' ? $employee->departments_id : '')),
            'unit_id' => (string) ($employee->unit_id ?: ($this->work_unit_type === 'unit' ? $employee->departments_id : '')),
            'departments_id' => (string) ($employee->departments_id ?? ''),
            'sub_department_id' => (string) ($employee->sub_department_id ?? ''),
            'employee_position_id' => (string) ($employee->employee_position_id ?? ''),
            'basic_salary_id' => (string) ($employee->basic_salary_id ?? ''),
            'employee_service_grade_id' => (string) ($employee->employee_service_grade_id ?? ''),
            'non_permanent_salary_id' => (string) ($employee->non_permanent_salary_id ?? ''),
            'employee_education_id' => (string) ($employee->employee_education_id ?? ''),
            'employment_status_id' => (string) ($employee->employment_status_id ?? ''),
            'master_employee_agreement_id' => (string) ($employee->master_employee_agreement_id ?? ''),
            'entry_date' => $fmtDate($employee->entry_date),
            'probation_appointment_date' => $fmtDate($employee->probation_appointment_date),
            'permanent_appointment_date' => $fmtDate($employee->permanent_appointment_date),
            'agreement_date_start' => $fmtDate($employee->agreement_date_start),
            'agreement_date_end' => $fmtDate($employee->agreement_date_end),
            'grade_date_start' => $fmtDate($employee->grade_date_start),
            'grade_date_end' => $fmtDate($employee->grade_date_end),
            'periodic_salary_date_start' => $fmtDate($employee->periodic_salary_date_start),
            'periodic_salary_date_end' => $fmtDate($employee->periodic_salary_date_end),
            'leave_balance' => $employee->leave_balance ?? 12,
        ];
    }

    /**
     * @param  array<int, string>  $errorKeys
     */
    private function jumpToFirstErrorTab(array $errorKeys): void
    {
        foreach (self::TAB_FIELDS as $tabKey => $fields) {
            foreach ($errorKeys as $key) {
                $clean = str_starts_with($key, 'form.') ? substr($key, 5) : $key;
                if (in_array($clean, $fields, true)) {
                    $this->tab = $tabKey;

                    return;
                }
            }
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
