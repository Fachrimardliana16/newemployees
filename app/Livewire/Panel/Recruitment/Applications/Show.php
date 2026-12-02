<?php

namespace App\Livewire\Panel\Recruitment\Applications;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\JobApplication;
use App\Models\JobApplicationArchive;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeNonPermanentSalary;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Detail Lamaran')]
class Show extends Component
{
    public JobApplication $application;

    public string $decision = '';

    public string $decision_reason = '';

    public string $proposed_agreement_type_id = '';

    public string $proposed_employment_status_id = '';

    public string $proposed_non_permanent_salary_id = '';

    public string $proposed_grade_id = '';

    public string $proposed_salary = '';

    public string $proposed_start_date = '';

    public function mount(JobApplication $application): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application'), 403);

        $this->application = $application;
    }

    public function updatedProposedAgreementTypeId(): void
    {
        $this->reset(['proposed_employment_status_id', 'proposed_non_permanent_salary_id', 'proposed_grade_id', 'proposed_salary']);
    }

    public function updatedProposedEmploymentStatusId(): void
    {
        $this->reset(['proposed_non_permanent_salary_id', 'proposed_grade_id', 'proposed_salary']);
    }

    public function updatedProposedNonPermanentSalaryId(string $value): void
    {
        $salary = $value !== '' ? MasterEmployeeNonPermanentSalary::find($value) : null;
        $this->proposed_salary = $salary ? (string) $salary->amount : '';
    }

    public function updatedProposedGradeId(string $value): void
    {
        $grade = $value !== '' ? MasterEmployeeGrade::find($value) : null;
        $this->proposed_salary = $grade ? (string) $grade->basic_salary : '';
    }

    public function canDecide(): bool
    {
        return $this->application->status === 'interviewed'
            && ! $this->application->archive()->exists()
            && PanelContext::allows(Auth::user(), 'update_job_application');
    }

    public function decide()
    {
        $user = Auth::user();
        abort_unless(PanelContext::allows($user, 'update_job_application'), 403);

        if ($this->decision === 'accepted') {
            abort_unless(PanelContext::allows($user, 'create_job_application_archive'), 403);
        }

        $this->validate();

        if (! $this->canDecide()) {
            $this->addError('decision', 'Lamaran ini sudah diproses atau belum selesai interview.');

            return null;
        }

        $data = [
            'decision' => $this->decision,
            'decision_reason' => $this->decision_reason,
            'decision_date' => now()->toDateString(),
            'proposed_agreement_type_id' => $this->decision === 'accepted' ? $this->proposed_agreement_type_id : null,
            'proposed_employment_status_id' => $this->decision === 'accepted' ? $this->proposed_employment_status_id : null,
            'proposed_non_permanent_salary_id' => $this->decision === 'accepted' ? ($this->proposed_non_permanent_salary_id ?: null) : null,
            'proposed_grade_id' => $this->decision === 'accepted' ? ($this->proposed_grade_id ?: null) : null,
            'proposed_salary' => $this->decision === 'accepted' ? $this->proposed_salary : null,
            'proposed_start_date' => $this->decision === 'accepted' ? $this->proposed_start_date : null,
        ];

        DB::transaction(function () use ($data): void {
            $this->application->update([
                'status' => $data['decision'],
                'decision_at' => now(),
            ]);

            $archive = JobApplicationArchive::createFromJobApplication($this->application, $data);

            if ($data['decision'] === 'accepted') {
                $this->createEmployeeFromArchive($archive);
            }
        });

        session()->flash('success', $this->decision === 'accepted'
            ? 'Pelamar diterima. Arsip, kontrak, akun user, dan data pegawai berhasil dibuat.'
            : 'Lamaran ditolak dan diarsipkan.');

        return $this->redirectRoute(PanelContext::routeName('recruitment.applications.index'), navigate: false);
    }

    protected function rules(): array
    {
        $rules = [
            'decision' => ['required', 'in:accepted,rejected'],
            'decision_reason' => ['required', 'string', 'max:1000'],
        ];

        if ($this->decision === 'accepted') {
            $rules += [
                'proposed_agreement_type_id' => ['required', 'exists:master_employee_agreements,id'],
                'proposed_employment_status_id' => ['required', 'exists:master_employee_status_employments,id'],
                'proposed_salary' => ['required', 'numeric', 'min:0'],
                'proposed_start_date' => ['required', 'date'],
            ];

            if (in_array((int) $this->proposed_employment_status_id, [1, 2, 3], true)) {
                $rules['proposed_non_permanent_salary_id'] = ['required', 'exists:master_employee_non_permanent_salaries,id'];
            }

            if (in_array((int) $this->proposed_employment_status_id, [4, 5], true)) {
                $rules['proposed_grade_id'] = ['required', 'exists:master_employee_grades,id'];
            }
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',
            'decision_reason.required' => 'Alasan keputusan wajib diisi.',
            'proposed_agreement_type_id.required' => 'Jenis kontrak wajib dipilih.',
            'proposed_employment_status_id.required' => 'Status kepegawaian wajib dipilih.',
            'proposed_salary.required' => 'Gaji pokok wajib diisi.',
            'proposed_start_date.required' => 'Tanggal mulai kerja wajib diisi.',
        ];
    }

    private function createEmployeeFromArchive(JobApplicationArchive $archive): void
    {
        $record = $this->application;
        $data = [
            'proposed_agreement_type_id' => $this->proposed_agreement_type_id,
            'proposed_employment_status_id' => $this->proposed_employment_status_id,
            'proposed_grade_id' => $this->proposed_grade_id ?: null,
            'proposed_non_permanent_salary_id' => $this->proposed_non_permanent_salary_id ?: null,
            'proposed_salary' => $this->proposed_salary,
            'proposed_start_date' => $this->proposed_start_date,
        ];

        EmployeeAgreement::createFromJobApplication($archive);

        $firstName = Str::slug(Str::before($record->name, ' '), '');
        $username = $firstName;
        $officeEmail = $firstName.'@pdampurbalingga.co.id';
        $counter = 1;

        while (User::where('username', $username)->orWhere('email', $officeEmail)->exists()
            || Employee::where('username', $username)->orWhere('office_email', $officeEmail)->exists()) {
            $username = $firstName.$counter;
            $officeEmail = $firstName.$counter.'@pdampurbalingga.co.id';
            $counter++;
        }

        $user = User::create([
            'name' => $record->name,
            'email' => $officeEmail,
            'username' => $username,
            'password' => Hash::make('pdam891706'),
            'is_verified' => true,
            'is_active' => true,
        ]);
        $user->assignRole('user');

        Employee::updateOrCreate(
            ['email' => $record->email],
            [
                'name' => $record->name,
                'phone_number' => $record->phone_number,
                'id_number' => $record->id_number,
                'image' => $record->photo,
                'office_email' => $officeEmail,
                'users_id' => $user->id,
                'place_birth' => $record->place_birth,
                'date_birth' => $record->date_birth,
                'marital_status' => $record->marital_status,
                'gender' => $record->gender,
                'address' => $record->address,
                'employee_education_id' => $record->education_level_id,
                'employee_position_id' => $record->applied_position_id,
                'departments_id' => $record->applied_department_id,
                'sub_department_id' => $record->applied_sub_department_id,
                'entry_date' => $data['proposed_start_date'],
                'employment_status_id' => $data['proposed_employment_status_id'],
                'master_employee_agreement_id' => $data['proposed_agreement_type_id'],
                'basic_salary_id' => $data['proposed_grade_id'],
                'non_permanent_salary_id' => $data['proposed_non_permanent_salary_id'],
            ]
        );
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application'), 403);

        $this->application->load([
            'appliedPosition:id,name',
            'appliedDepartment:id,name',
            'appliedSubDepartment:id,name',
            'educationLevel:id,name',
            'interviewProcesses' => fn ($query) => $query->with('interviewer:id,name')->latest('interview_date'),
            'archive.employeeAgreement',
            'archive.proposedAgreementType:id,name',
            'archive.proposedEmploymentStatus:id,name',
            'archive.proposedGrade:id,name,basic_salary',
            'archive.proposedNonPermanentSalary:id,name,amount',
        ]);

        $archive = $this->application->archive;
        $agreement = $archive?->employeeAgreement;
        $employee = $agreement?->employee
            ?? Employee::query()->where('email', $this->application->email)->first();

        $agreementId = (int) $this->proposed_agreement_type_id;

        $employmentStatuses = MasterEmployeeStatusEmployment::query()
            ->when($agreementId === 1, fn ($query) => $query->whereIn('id', [1, 2, 3]))
            ->when($agreementId === 2, fn ($query) => $query->whereIn('id', [4, 5]))
            ->when($agreementId !== 1 && $agreementId !== 2, fn ($query) => $query->where('id', '!=', 6))
            ->orderBy('name')
            ->get(['id', 'name']);

        $statusId = (int) $this->proposed_employment_status_id;

        return view('livewire.panel.recruitment.applications.show', [
            'agreementTypes' => MasterEmployeeAgreement::orderBy('name')->get(['id', 'name']),
            'employmentStatuses' => $employmentStatuses,
            'nonPermanentSalaries' => in_array($statusId, [1, 2, 3], true)
                ? MasterEmployeeNonPermanentSalary::where('employment_status_id', $statusId)->orderBy('name')->get(['id', 'name', 'amount'])
                : collect(),
            'grades' => in_array($statusId, [4, 5], true)
                ? MasterEmployeeGrade::orderBy('name')->get(['id', 'name', 'basic_salary'])
                : collect(),
            'canDecide' => $this->canDecide(),
            'archive' => $archive,
            'agreement' => $agreement,
            'employee' => $employee,
            'canEdit' => PanelContext::allows(Auth::user(), 'update_job_application'),
            'printProfileUrl' => route('job-applications.print', $this->application->id),
            'printInterviewUrl' => route('job-applications.print-interview-result', $this->application->id),
            'editUrl' => PanelContext::route('staff.index', ['module' => 'lamaran-kerja', 'edit' => $this->application->id]),
            'contractUrl' => $agreement ? PanelContext::route('staff.index', ['module' => 'kontrak', 'edit' => $agreement->id]) : null,
            'employeeUrl' => $employee ? PanelContext::route('employees.show', $employee->id) : null,
            'documents' => is_array($this->application->documents)
                ? $this->application->documents
                : array_filter([$this->application->documents]),
        ]);
    }
}
