<?php

namespace App\Livewire\Panel\Employees;

use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterSubDepartment;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
#[Title('Ubah Pegawai')]
class Edit extends Component
{
    use WithFileUploads;

    public Employee $employee;

    /** @var array<string, mixed> */
    public array $form = [];

    public $photo;

    public function mount(Employee $employee): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_employee'), 403);

        $this->employee = $employee;
        $this->form = $this->formFromEmployee($employee);
    }

    public function updated(string $property): void
    {
        if ($property === 'form.work_unit_type') {
            $this->form['bagian_id'] = '';
            $this->form['cabang_id'] = '';
            $this->form['unit_id'] = '';
            $this->form['departments_id'] = '';
            $this->form['sub_department_id'] = '';

            return;
        }

        if (in_array($property, ['form.bagian_id', 'form.cabang_id', 'form.unit_id'], true)) {
            $this->form['departments_id'] = $this->form[$property] ?? '';
            $this->form['sub_department_id'] = '';
        }
    }

    public function save()
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_employee'), 403);

        $this->validate($this->rules(), [
            'form.bagian_id.required_if' => 'Bagian wajib dipilih untuk tipe unit kerja Bagian.',
            'form.cabang_id.required_if' => 'Cabang wajib dipilih untuk tipe unit kerja Cabang.',
            'form.unit_id.required_if' => 'Unit wajib dipilih untuk tipe unit kerja Unit.',
        ], $this->attributes());

        $data = $this->form;
        $type = $data['work_unit_type'] ?? 'bagian';
        $unitId = match ($type) {
            'cabang' => $data['cabang_id'] ?? null,
            'unit' => $data['unit_id'] ?? null,
            default => $data['bagian_id'] ?? null,
        };

        $data['departments_id'] = $unitId ?: null;
        $data['bagian_id'] = $type === 'bagian' ? ($unitId ?: null) : null;
        $data['cabang_id'] = $type === 'cabang' ? ($unitId ?: null) : null;
        $data['unit_id'] = $type === 'unit' ? ($unitId ?: null) : null;
        unset($data['work_unit_type']);

        foreach ($data as $key => $value) {
            if ($value === '') {
                $data[$key] = null;
            }
        }

        if ($this->photo) {
            $path = $this->photo->store('employees/photos', 'public');

            if ($this->employee->image && $this->employee->image !== $path) {
                Storage::disk('public')->delete($this->employee->image);
            }

            $data['image'] = $path;
        }

        $this->employee->update($data);

        session()->flash('success', 'Data pegawai berhasil diperbarui.');

        return $this->redirect(PanelContext::route('employees.show', $this->employee->id), navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    private function formFromEmployee(Employee $employee): array
    {
        $fields = [
            'name', 'nippam', 'pin', 'gender', 'place_birth', 'marital_status', 'religion',
            'address', 'phone_number', 'id_number', 'email', 'familycard_number', 'office_email', 'username',
            'bank_account_number', 'bpjs_tk_number', 'bpjs_tk_status', 'bpjs_kes_number', 'bpjs_kes_status',
            'bpjs_kes_class', 'rek_dplk_pribadi', 'rek_dplk_bersama', 'dapenma_number', 'dapenma_phdp',
            'dapenma_status', 'npwp_number', 'sub_department_id', 'employee_position_id', 'basic_salary_id',
            'employee_service_grade_id', 'employee_education_id', 'employment_status_id',
            'master_employee_agreement_id', 'leave_balance',
        ];

        $form = [];

        foreach ($fields as $field) {
            $value = $employee->getAttribute($field);
            $form[$field] = $value === null ? '' : (string) $value;
        }

        foreach (['date_birth', 'entry_date', 'probation_appointment_date', 'permanent_appointment_date'] as $field) {
            $form[$field] = $employee->getAttribute($field)?->format('Y-m-d') ?? '';
        }

        $departmentType = strtolower((string) $employee->department?->type);
        $type = $employee->unit_id
            ? 'unit'
            : ($employee->cabang_id
                ? 'cabang'
                : ($departmentType === 'cabang' ? 'cabang' : ($departmentType === 'unit' ? 'unit' : 'bagian')));
        $fallbackId = $employee->departments_id;

        $form['work_unit_type'] = $type;
        $form['bagian_id'] = (string) ($employee->bagian_id ?: ($type === 'bagian' ? $fallbackId : '') ?: '');
        $form['cabang_id'] = (string) ($employee->cabang_id ?: ($type === 'cabang' ? $fallbackId : '') ?: '');
        $form['unit_id'] = (string) ($employee->unit_id ?: ($type === 'unit' ? $fallbackId : '') ?: '');
        $form['departments_id'] = (string) ($fallbackId ?: '');

        return $form;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'form.name' => 'required|string|max:255',
            'form.nippam' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'nippam')->ignore($this->employee->id)],
            'form.pin' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'pin')->ignore($this->employee->id)],
            'form.gender' => 'required|in:male,female',
            'form.date_birth' => 'required|date|before:today',
            'form.place_birth' => 'required|string|max:255',
            'form.marital_status' => 'required|in:single,married,divorced,widowed',
            'form.religion' => 'nullable|string|max:255',
            'form.address' => 'nullable|string|max:500',
            'form.phone_number' => 'nullable|string|max:20',
            'form.id_number' => 'nullable|string|max:32',
            'form.email' => 'nullable|email|max:255',
            'form.familycard_number' => 'nullable|string|max:32',
            'form.office_email' => 'nullable|email|max:255',
            'form.username' => ['nullable', 'string', 'max:255', Rule::unique('employees', 'username')->ignore($this->employee->id)],
            'form.bank_account_number' => 'nullable|string|max:25',
            'form.bpjs_tk_number' => 'nullable|string|max:15',
            'form.bpjs_tk_status' => 'nullable|in:Aktif,Non-Aktif',
            'form.bpjs_kes_number' => 'nullable|string|max:13',
            'form.bpjs_kes_status' => 'nullable|in:Aktif,Non-Aktif',
            'form.bpjs_kes_class' => 'nullable|in:Kelas 1,Kelas 2,Kelas 3',
            'form.rek_dplk_pribadi' => 'nullable|string|max:20',
            'form.rek_dplk_bersama' => 'nullable|string|max:20',
            'form.dapenma_number' => 'nullable|string|max:50',
            'form.dapenma_phdp' => 'nullable|numeric|min:0',
            'form.dapenma_status' => 'nullable|in:Aktif,Non-Aktif',
            'form.npwp_number' => 'nullable|string|max:20',
            'form.work_unit_type' => 'required|in:bagian,cabang,unit',
            'form.bagian_id' => 'nullable|required_if:form.work_unit_type,bagian|exists:master_departments,id',
            'form.cabang_id' => 'nullable|required_if:form.work_unit_type,cabang|exists:master_departments,id',
            'form.unit_id' => 'nullable|required_if:form.work_unit_type,unit|exists:master_departments,id',
            'form.sub_department_id' => 'nullable|exists:master_sub_departments,id',
            'form.employee_position_id' => 'required|exists:master_employee_positions,id',
            'form.basic_salary_id' => 'required|exists:master_employee_grades,id',
            'form.employee_service_grade_id' => 'required|exists:master_employee_service_grade,id',
            'form.employee_education_id' => 'nullable|exists:master_employee_education,id',
            'form.employment_status_id' => 'required|exists:master_employee_status_employments,id',
            'form.master_employee_agreement_id' => 'nullable|exists:master_employee_agreements,id',
            'form.entry_date' => 'required|date',
            'form.probation_appointment_date' => 'nullable|date',
            'form.permanent_appointment_date' => 'nullable|date',
            'form.leave_balance' => 'nullable|numeric|min:0',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:15360',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'form.name' => 'nama lengkap',
            'form.nippam' => 'NIPPAM',
            'form.pin' => 'PIN absensi',
            'form.gender' => 'jenis kelamin',
            'form.date_birth' => 'tanggal lahir',
            'form.place_birth' => 'tempat lahir',
            'form.marital_status' => 'status perkawinan',
            'form.employee_position_id' => 'jabatan',
            'form.basic_salary_id' => 'golongan',
            'form.employee_service_grade_id' => 'masa kerja golongan',
            'form.employment_status_id' => 'status kepegawaian',
            'form.entry_date' => 'tanggal masuk',
        ];
    }

    public function render()
    {
        return view('livewire.panel.employees.edit', [
            'departments' => MasterDepartment::query()->whereIn('type', ['Bagian', 'Cabang', 'Unit'])->orderBy('name')->get(['id', 'name', 'type']),
            'subDepartments' => MasterSubDepartment::query()->orderBy('name')->get(['id', 'name', 'departments_id']),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id'),
            'grades' => MasterEmployeeGrade::query()->orderBy('name')->pluck('name', 'id'),
            'serviceGrades' => MasterEmployeeServiceGrade::query()->orderBy('service_grade')->pluck('desc', 'id'),
            'educations' => MasterEmployeeEducation::query()->orderBy('name')->pluck('name', 'id'),
            'statuses' => MasterEmployeeStatusEmployment::query()->orderBy('name')->pluck('name', 'id'),
            'agreements' => MasterEmployeeAgreement::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
