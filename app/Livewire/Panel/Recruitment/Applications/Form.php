<?php

namespace App\Livewire\Panel\Recruitment\Applications;

use App\Models\JobApplication;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeePosition;
use App\Models\MasterSubDepartment;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
#[Title('Formulir Lamaran Kerja')]
class Form extends Component
{
    use WithFileUploads;

    public ?JobApplication $application = null;

    public bool $isEdit = false;

    public $photoUpload;

    /** @var array<int, mixed> */
    public array $documentUploads = [];

    public ?string $existingPhoto = null;

    /** @var array<int, string> */
    public array $existingDocuments = [];

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(?JobApplication $application = null): void
    {
        $user = Auth::user();

        if ($application && $application->exists) {
            abort_unless(PanelContext::allows($user, 'update_job_application'), 403);
            abort_if(in_array($application->status, ['accepted', 'rejected', 'archived'], true), 403, 'Lamaran yang sudah diproses tidak dapat diubah.');

            $this->application = $application;
            $this->isEdit = true;
            $this->existingPhoto = $application->photo ?: null;
            $this->existingDocuments = is_array($application->documents)
                ? array_values(array_filter($application->documents, fn ($p) => is_string($p) && $p !== ''))
                : [];
            $this->hydrateFromApplication($application);
        } else {
            abort_unless(PanelContext::allows($user, 'create_job_application'), 403);
            $this->application = null;
            $this->isEdit = false;
            $this->form = $this->defaultFormState();
        }
    }

    public function updatedFormAppliedDepartmentId(): void
    {
        $this->form['applied_sub_department_id'] = '';
    }

    public function removeExistingDocument(int $index): void
    {
        if (isset($this->existingDocuments[$index])) {
            unset($this->existingDocuments[$index]);
            $this->existingDocuments = array_values($this->existingDocuments);
        }
    }

    public function save()
    {
        $user = Auth::user();
        abort_unless(
            PanelContext::allows($user, $this->isEdit ? 'update_job_application' : 'create_job_application'),
            403
        );

        if ($this->isEdit && $this->application && in_array($this->application->status, ['accepted', 'rejected', 'archived'], true)) {
            abort(403, 'Lamaran yang sudah diproses tidak dapat diubah.');
        }

        $this->validate($this->rules(), $this->messages());

        $photoPath = $this->existingPhoto;
        $oldPhoto = $this->application?->photo;
        $newPhotoUploaded = false;

        if ($this->photoUpload) {
            $photoPath = PanelFiles::storeOptimized($this->photoUpload, 'job-applications/photos', 'public', 960, 82);
            $newPhotoUploaded = true;
        }

        $documents = $this->existingDocuments;
        $originalDocuments = is_array($this->application?->documents) ? $this->application->documents : [];

        foreach ($this->documentUploads as $upload) {
            if ($upload) {
                $documents[] = PanelFiles::storeOptimized($upload, 'job-applications/documents', 'public', 1600, 80);
            }
        }

        $data = [
            'name' => trim((string) $this->form['name']),
            'id_number' => trim((string) $this->form['id_number']),
            'place_birth' => trim((string) $this->form['place_birth']),
            'date_birth' => $this->form['date_birth'],
            'gender' => $this->form['gender'],
            'marital_status' => $this->form['marital_status'],
            'address' => trim((string) $this->form['address']),
            'phone_number' => trim((string) $this->form['phone_number']),
            'email' => trim((string) $this->form['email']),
            'photo' => $photoPath,
            'documents' => array_values($documents),
            'applied_department_id' => $this->nullableInt($this->form['applied_department_id'] ?? null),
            'applied_sub_department_id' => $this->nullableInt($this->form['applied_sub_department_id'] ?? null),
            'applied_position_id' => $this->nullableInt($this->form['applied_position_id'] ?? null),
            'education_level_id' => $this->nullableInt($this->form['education_level_id'] ?? null),
            'education_institution' => trim((string) $this->form['education_institution']),
            'education_major' => $this->nullableString($this->form['education_major'] ?? null),
            'education_graduation_year' => $this->nullableInt($this->form['education_graduation_year'] ?? null),
            'education_gpa' => $this->nullableFloat($this->form['education_gpa'] ?? null),
            'last_company_name' => $this->nullableString($this->form['last_company_name'] ?? null),
            'last_position' => $this->nullableString($this->form['last_position'] ?? null),
            'last_work_start_date' => $this->nullableString($this->form['last_work_start_date'] ?? null),
            'last_work_end_date' => $this->nullableString($this->form['last_work_end_date'] ?? null),
            'last_work_description' => $this->nullableString($this->form['last_work_description'] ?? null),
            'last_salary' => $this->nullableFloat($this->form['last_salary'] ?? null),
            'expected_salary' => $this->nullableFloat($this->form['expected_salary'] ?? null),
            'available_start_date' => $this->nullableString($this->form['available_start_date'] ?? null),
            'reference_name' => $this->nullableString($this->form['reference_name'] ?? null),
            'reference_phone' => $this->nullableString($this->form['reference_phone'] ?? null),
            'reference_relation' => $this->nullableString($this->form['reference_relation'] ?? null),
            'status' => $this->form['status'] ?: 'submitted',
            'notes' => $this->nullableString($this->form['notes'] ?? null),
        ];

        if ($this->isEdit && $this->application) {
            $this->application->update($data);
            $saved = $this->application;

            if ($newPhotoUploaded && $oldPhoto && $oldPhoto !== $photoPath) {
                PanelFiles::delete($oldPhoto);
            }

            foreach (array_diff($originalDocuments, $this->existingDocuments) as $removedPath) {
                if (is_string($removedPath) && $removedPath !== '') {
                    PanelFiles::delete($removedPath);
                }
            }

            $message = 'Lamaran kerja berhasil diperbarui.';
        } else {
            $saved = JobApplication::create($data);
            $message = 'Lamaran kerja baru berhasil ditambahkan.';
        }

        session()->flash('success', $message);

        return $this->redirectRoute('panel.employee.recruitment.applications.show', ['application' => $saved->id], navigate: false);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $ignoreId = $this->application?->id;

        return [
            'form.name' => ['required', 'string', 'max:255'],
            'form.id_number' => ['required', 'digits:16', Rule::unique('job_applications', 'id_number')->ignore($ignoreId)],
            'form.place_birth' => ['required', 'string', 'max:255'],
            'form.date_birth' => ['required', 'date', 'before:today'],
            'form.gender' => ['required', 'in:male,female'],
            'form.marital_status' => ['required', 'in:single,married,divorced,widowed'],
            'form.address' => ['required', 'string', 'max:1000'],
            'form.phone_number' => ['required', 'string', 'max:20', Rule::unique('job_applications', 'phone_number')->ignore($ignoreId)],
            'form.email' => ['required', 'email', 'max:255', Rule::unique('job_applications', 'email')->ignore($ignoreId)],
            'photoUpload' => [$this->isEdit && $this->existingPhoto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'documentUploads.*' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'form.applied_department_id' => ['required', 'exists:master_departments,id'],
            'form.applied_sub_department_id' => ['nullable', 'exists:master_sub_departments,id'],
            'form.applied_position_id' => ['required', 'exists:master_employee_positions,id'],
            'form.education_level_id' => ['required', 'exists:master_employee_education,id'],
            'form.education_institution' => ['required', 'string', 'max:255'],
            'form.education_major' => ['nullable', 'string', 'max:255'],
            'form.education_graduation_year' => ['required', 'integer', 'min:1980', 'max:'.now()->year],
            'form.education_gpa' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'form.last_company_name' => ['nullable', 'string', 'max:255'],
            'form.last_position' => ['nullable', 'string', 'max:255'],
            'form.last_work_start_date' => ['nullable', 'date'],
            'form.last_work_end_date' => ['nullable', 'date', 'after_or_equal:form.last_work_start_date'],
            'form.last_work_description' => ['nullable', 'string', 'max:2000'],
            'form.last_salary' => ['nullable', 'numeric', 'min:0'],
            'form.expected_salary' => ['nullable', 'numeric', 'min:0'],
            'form.available_start_date' => ['nullable', 'date'],
            'form.reference_name' => ['nullable', 'string', 'max:255'],
            'form.reference_phone' => ['nullable', 'string', 'max:20'],
            'form.reference_relation' => ['nullable', 'string', 'max:255'],
            'form.status' => ['required', 'in:submitted,reviewed,interview_scheduled,interviewed,withdrawn'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'form.name.required' => 'Nama lengkap wajib diisi.',
            'form.id_number.required' => 'NIK wajib diisi.',
            'form.id_number.digits' => 'NIK harus tepat 16 digit.',
            'form.id_number.unique' => 'NIK sudah terdaftar pada lamaran lain.',
            'form.phone_number.unique' => 'No. telepon sudah terdaftar pada lamaran lain.',
            'form.email.unique' => 'Email sudah terdaftar pada lamaran lain.',
            'photoUpload.required' => 'Foto pas wajib diunggah.',
            'form.applied_department_id.required' => 'Bagian wajib dipilih.',
            'form.applied_position_id.required' => 'Posisi wajib dipilih.',
            'form.education_level_id.required' => 'Tingkat pendidikan wajib dipilih.',
            'form.education_institution.required' => 'Nama institusi pendidikan wajib diisi.',
            'form.education_graduation_year.required' => 'Tahun lulus wajib diisi.',
        ];
    }

    public function render(): View
    {
        $deptId = $this->nullableInt($this->form['applied_department_id'] ?? null);

        return view('livewire.panel.recruitment.applications.form', [
            'departments' => MasterDepartment::query()->orderBy('name')->pluck('name', 'id')->all(),
            'subDepartments' => $deptId
                ? MasterSubDepartment::query()->where('departments_id', $deptId)->orderBy('name')->pluck('name', 'id')->all()
                : [],
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id')->all(),
            'educations' => MasterEmployeeEducation::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statuses' => [
                'submitted' => 'Baru Dikirim',
                'reviewed' => 'Sedang Direview',
                'interview_scheduled' => 'Dijadwalkan Interview',
                'interviewed' => 'Sudah Interview',
                'withdrawn' => 'Dibatalkan',
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultFormState(): array
    {
        return [
            'name' => '',
            'id_number' => '',
            'place_birth' => '',
            'date_birth' => '',
            'gender' => '',
            'marital_status' => '',
            'address' => '',
            'phone_number' => '',
            'email' => '',
            'applied_department_id' => '',
            'applied_sub_department_id' => '',
            'applied_position_id' => '',
            'education_level_id' => '',
            'education_institution' => '',
            'education_major' => '',
            'education_graduation_year' => '',
            'education_gpa' => '',
            'last_company_name' => '',
            'last_position' => '',
            'last_work_start_date' => '',
            'last_work_end_date' => '',
            'last_work_description' => '',
            'last_salary' => '',
            'expected_salary' => '',
            'available_start_date' => '',
            'reference_name' => '',
            'reference_phone' => '',
            'reference_relation' => '',
            'status' => 'submitted',
            'notes' => '',
        ];
    }

    private function hydrateFromApplication(JobApplication $app): void
    {
        $fmtDate = static fn ($value): string => $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? (string) $value : '');

        $this->form = [
            'name' => (string) $app->name,
            'id_number' => (string) ($app->id_number ?? ''),
            'place_birth' => (string) ($app->place_birth ?? ''),
            'date_birth' => $fmtDate($app->date_birth),
            'gender' => (string) ($app->gender ?? ''),
            'marital_status' => (string) ($app->marital_status ?? ''),
            'address' => (string) ($app->address ?? ''),
            'phone_number' => (string) ($app->phone_number ?? ''),
            'email' => (string) ($app->email ?? ''),
            'applied_department_id' => (string) ($app->applied_department_id ?? ''),
            'applied_sub_department_id' => (string) ($app->applied_sub_department_id ?? ''),
            'applied_position_id' => (string) ($app->applied_position_id ?? ''),
            'education_level_id' => (string) ($app->education_level_id ?? ''),
            'education_institution' => (string) ($app->education_institution ?? ''),
            'education_major' => (string) ($app->education_major ?? ''),
            'education_graduation_year' => (string) ($app->education_graduation_year ?? ''),
            'education_gpa' => $app->education_gpa !== null ? (string) $app->education_gpa : '',
            'last_company_name' => (string) ($app->last_company_name ?? ''),
            'last_position' => (string) ($app->last_position ?? ''),
            'last_work_start_date' => $fmtDate($app->last_work_start_date),
            'last_work_end_date' => $fmtDate($app->last_work_end_date),
            'last_work_description' => (string) ($app->last_work_description ?? ''),
            'last_salary' => $app->last_salary !== null ? (string) $app->last_salary : '',
            'expected_salary' => $app->expected_salary !== null ? (string) $app->expected_salary : '',
            'available_start_date' => $fmtDate($app->available_start_date),
            'reference_name' => (string) ($app->reference_name ?? ''),
            'reference_phone' => (string) ($app->reference_phone ?? ''),
            'reference_relation' => (string) ($app->reference_relation ?? ''),
            'status' => (string) ($app->status ?: 'submitted'),
            'notes' => (string) ($app->notes ?? ''),
        ];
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
