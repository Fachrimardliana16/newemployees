<?php

namespace App\Livewire\Panel\Employees;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeBenefit;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeDocument;
use App\Models\EmployeeMutation;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePermission;
use App\Models\EmployeePromotion;
use App\Models\EmployeeSalaryCut;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Detail Pegawai')]
class Show extends Component
{
    public Employee $employee;

    #[Url(as: 'tab', except: 'personal')]
    public string $tab = 'personal';

    public bool $showAll = false;

    public bool $showBenefitModal = false;

    public ?int $editingBenefitId = null;

    /** @var array<string, mixed> */
    public array $benefitForm = [
        'benefit_name' => '',
        'amount' => '',
        'description' => '',
        'is_active' => true,
    ];

    public bool $showCutModal = false;

    public ?int $editingCutId = null;

    /** @var array<string, mixed> */
    public array $cutForm = [
        'cut_name' => '',
        'cut_type' => 'permanent',
        'calculation_type' => 'fixed',
        'amount' => '',
        'start_date' => '',
        'end_date' => '',
        'installment_months' => 12,
        'paid_months' => 0,
        'description' => '',
        'is_active' => true,
    ];

    public function mount(Employee $employee): void
    {
        $user = Auth::user();
        abort_unless(PanelContext::allows($user, 'view_employee'), 403);

        $this->tab = $this->normalizeTab($this->tab);

        if (! $this->canViewTab($this->tab)) {
            $this->tab = 'personal';
        }

        $this->employee = $employee->load([
            'department:id,name',
            'subDepartment:id,name',
            'position:id,name',
            'employmentStatus:id,name',
            'grade:id,name',
            'serviceGrade:id,service_grade',
            'education:id,name',
            'agreement:id,name',
            'user:id,name,email',
        ]);
    }

    public function setTab(string $tab): void
    {
        $tab = $this->normalizeTab($tab);

        abort_unless($this->canViewTab($tab), 403);

        if (in_array($tab, ['personal', 'employment', 'finance', 'career', 'letters', 'attendance', 'documents', 'permissions'], true)) {
            $this->tab = $tab;
            $this->showAll = false;
        }
    }

    private function normalizeTab(string $tab): string
    {
        return match ($tab) {
            'profil', 'keluarga' => 'personal',
            'absensi' => 'attendance',
            'izin' => 'permissions',
            'dokumen' => 'documents',
            default => $tab,
        };
    }

    private function canViewTab(string $tab): bool
    {
        return match ($tab) {
            'personal', 'employment' => true,
            'finance' => $this->canViewFinance(),
            'documents' => $this->canViewDocuments(),
            'attendance' => $this->canViewAttendance(),
            'letters' => $this->canViewLetters(),
            'permissions' => $this->canViewPermissions(),
            'career' => $this->canViewCareer(),
            default => false,
        };
    }

    public function toggleShowAll(): void
    {
        $this->showAll = ! $this->showAll;
    }

    public function openBenefitCreate(): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'create_employee_benefit'), 403);
        $this->editingBenefitId = null;
        $this->benefitForm = [
            'benefit_name' => '',
            'amount' => '',
            'description' => '',
            'is_active' => true,
        ];
        $this->resetValidation();
        $this->showBenefitModal = true;
    }

    public function openBenefitEdit(int $benefitId): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'update_employee_benefit'), 403);
        $benefit = EmployeeBenefit::query()->where('employee_id', $this->employee->id)->findOrFail($benefitId);
        $this->editingBenefitId = $benefit->id;
        $this->benefitForm = [
            'benefit_name' => (string) $benefit->benefit_name,
            'amount' => (string) $benefit->amount,
            'description' => (string) ($benefit->description ?? ''),
            'is_active' => (bool) $benefit->is_active,
        ];
        $this->resetValidation();
        $this->showBenefitModal = true;
    }

    public function closeBenefitModal(): void
    {
        $this->showBenefitModal = false;
        $this->editingBenefitId = null;
        $this->resetValidation();
    }

    public function saveBenefit(): void
    {
        $permission = $this->editingBenefitId ? 'update_employee_benefit' : 'create_employee_benefit';
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), $permission), 403);

        $this->validate([
            'benefitForm.benefit_name' => ['required', 'string', 'max:255'],
            'benefitForm.amount' => ['required', 'numeric', 'min:0'],
            'benefitForm.description' => ['nullable', 'string', 'max:1000'],
            'benefitForm.is_active' => ['boolean'],
        ], [
            'benefitForm.benefit_name.required' => 'Nama tunjangan wajib diisi.',
            'benefitForm.amount.required' => 'Nominal tunjangan wajib diisi.',
        ]);

        $payload = [
            'benefit_name' => trim((string) $this->benefitForm['benefit_name']),
            'amount' => (float) $this->benefitForm['amount'],
            'description' => trim((string) ($this->benefitForm['description'] ?? '')) ?: null,
            'is_active' => (bool) ($this->benefitForm['is_active'] ?? true),
        ];

        if ($this->editingBenefitId) {
            $benefit = EmployeeBenefit::query()->where('employee_id', $this->employee->id)->findOrFail($this->editingBenefitId);
            $benefit->update($payload);
            session()->flash('success', 'Tunjangan pribadi berhasil diperbarui.');
        } else {
            EmployeeBenefit::create(array_merge($payload, [
                'employee_id' => $this->employee->id,
                'users_id' => Auth::id(),
            ]));
            session()->flash('success', 'Tunjangan pribadi berhasil ditambahkan.');
        }

        $this->closeBenefitModal();
    }

    public function deleteBenefit(int $benefitId): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'delete_employee_benefit'), 403);
        $benefit = EmployeeBenefit::query()->where('employee_id', $this->employee->id)->findOrFail($benefitId);
        $benefit->delete();
        session()->flash('success', 'Tunjangan pribadi berhasil dihapus.');
    }

    public function openCutCreate(): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'create_employee_salary_cut'), 403);
        $this->editingCutId = null;
        $this->cutForm = [
            'cut_name' => '',
            'cut_type' => 'permanent',
            'calculation_type' => 'fixed',
            'amount' => '',
            'start_date' => now()->toDateString(),
            'end_date' => '',
            'installment_months' => 12,
            'paid_months' => 0,
            'description' => '',
            'is_active' => true,
        ];
        $this->resetValidation();
        $this->showCutModal = true;
    }

    public function openCutEdit(int $cutId): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'update_employee_salary_cut'), 403);
        $cut = EmployeeSalaryCut::query()->where('employee_id', $this->employee->id)->findOrFail($cutId);
        $this->editingCutId = $cut->id;
        $this->cutForm = [
            'cut_name' => (string) $cut->cut_name,
            'cut_type' => (string) ($cut->cut_type ?: 'permanent'),
            'calculation_type' => (string) ($cut->calculation_type ?: 'fixed'),
            'amount' => (string) $cut->amount,
            'start_date' => $cut->start_date ? $cut->start_date->format('Y-m-d') : '',
            'end_date' => $cut->end_date ? $cut->end_date->format('Y-m-d') : '',
            'installment_months' => $cut->installment_months ?? 12,
            'paid_months' => $cut->paid_months ?? 0,
            'description' => (string) ($cut->description ?? ''),
            'is_active' => (bool) $cut->is_active,
        ];
        $this->resetValidation();
        $this->showCutModal = true;
    }

    public function closeCutModal(): void
    {
        $this->showCutModal = false;
        $this->editingCutId = null;
        $this->resetValidation();
    }

    public function saveCut(): void
    {
        $permission = $this->editingCutId ? 'update_employee_salary_cut' : 'create_employee_salary_cut';
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), $permission), 403);

        $isPercentage = ($this->cutForm['calculation_type'] ?? 'fixed') === 'percentage';
        $isTemporary = ($this->cutForm['cut_type'] ?? 'permanent') === 'temporary';

        $this->validate([
            'cutForm.cut_name' => ['required', 'string', 'max:255'],
            'cutForm.cut_type' => ['required', 'in:permanent,temporary'],
            'cutForm.calculation_type' => ['required', 'in:fixed,percentage'],
            'cutForm.amount' => $isPercentage ? ['required', 'numeric', 'min:0', 'max:100'] : ['required', 'numeric', 'min:0'],
            'cutForm.start_date' => ['required', 'date'],
            'cutForm.end_date' => ['nullable', 'date', 'after_or_equal:cutForm.start_date'],
            'cutForm.installment_months' => $isTemporary ? ['nullable', 'integer', 'min:1'] : ['nullable'],
            'cutForm.paid_months' => $isTemporary ? ['nullable', 'integer', 'min:0'] : ['nullable'],
            'cutForm.description' => ['nullable', 'string', 'max:1000'],
            'cutForm.is_active' => ['boolean'],
        ], [
            'cutForm.cut_name.required' => 'Nama potongan wajib diisi.',
            'cutForm.amount.required' => 'Nilai/nominal wajib diisi.',
            'cutForm.amount.max' => 'Persentase potongan maksimal 100%.',
            'cutForm.start_date.required' => 'Tanggal mulai wajib diisi.',
            'cutForm.end_date.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        $payload = [
            'cut_name' => trim((string) $this->cutForm['cut_name']),
            'cut_type' => $this->cutForm['cut_type'],
            'calculation_type' => $this->cutForm['calculation_type'],
            'amount' => (float) $this->cutForm['amount'],
            'start_date' => $this->cutForm['start_date'],
            'end_date' => ($this->cutForm['end_date'] ?? '') !== '' ? $this->cutForm['end_date'] : null,
            'installment_months' => $isTemporary && is_numeric($this->cutForm['installment_months'] ?? null) ? (int) $this->cutForm['installment_months'] : null,
            'paid_months' => $isTemporary && is_numeric($this->cutForm['paid_months'] ?? null) ? (int) $this->cutForm['paid_months'] : 0,
            'description' => trim((string) ($this->cutForm['description'] ?? '')) ?: null,
            'is_active' => (bool) ($this->cutForm['is_active'] ?? true),
        ];

        if ($this->editingCutId) {
            $cut = EmployeeSalaryCut::query()->where('employee_id', $this->employee->id)->findOrFail($this->editingCutId);
            $cut->update($payload);
            session()->flash('success', 'Potongan pribadi berhasil diperbarui.');
        } else {
            EmployeeSalaryCut::create(array_merge($payload, [
                'employee_id' => $this->employee->id,
                'users_id' => Auth::id(),
            ]));
            session()->flash('success', 'Potongan pribadi berhasil ditambahkan.');
        }

        $this->closeCutModal();
    }

    public function deleteCut(int $cutId): void
    {
        abort_unless($this->canViewFinance() && PanelContext::allows(Auth::user(), 'delete_employee_salary_cut'), 403);
        $cut = EmployeeSalaryCut::query()->where('employee_id', $this->employee->id)->findOrFail($cutId);
        $cut->delete();
        session()->flash('success', 'Potongan pribadi berhasil dihapus.');
    }

    private function canViewFinance(): bool
    {
        return PanelContext::canViewEmployeeFinance(Auth::user());
    }

    private function canViewDocuments(): bool
    {
        return PanelContext::canViewEmployeeDocuments(Auth::user());
    }

    private function canViewAttendance(): bool
    {
        return PanelContext::canViewEmployeeAttendance(Auth::user());
    }

    private function canViewLetters(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'view_any_employee_assignment_letter',
            'view_employee_assignment_letter',
            'view_any_employee_business_travel_letter',
            'view_employee_business_travel_letter',
        );
    }

    private function canViewPermissions(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'view_any_employee_permission',
            'view_employee_permission',
        );
    }

    private function canViewCareer(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'view_any_employee_appointment',
            'view_any_employee_mutation',
            'view_any_employee_periodic_salary_increase',
            'view_any_employee_promotion',
            'view_any_employee_career_movement',
            'view_any_employee_retirement',
        );
    }

    private function canViewFamily(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'view_any_employee_family',
            'view_employee_family',
        );
    }

    public function render()
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_employee'), 403);

        $families = collect();
        $documents = collect();
        $attendance = collect();
        $permissions = collect();
        $agreements = collect();
        $mutations = collect();
        $movements = collect();
        $promotions = collect();
        $increases = collect();
        $appointments = collect();
        $assignmentLetters = collect();
        $travelLetters = collect();
        $benefits = collect();
        $salaryCuts = collect();

        if ($this->tab === 'finance' && $this->canViewFinance()) {
            $benefits = EmployeeBenefit::query()
                ->where('employee_id', $this->employee->id)
                ->orderBy('benefit_name')
                ->get();

            $salaryCuts = EmployeeSalaryCut::query()
                ->where('employee_id', $this->employee->id)
                ->orderByDesc('is_active')
                ->orderBy('cut_name')
                ->get();
        }

        if ($this->tab === 'personal' && $this->canViewFamily()) {
            $families = $this->employee->families()
                ->with('masterFamily:id,name')
                ->orderBy('family_name')
                ->get();
        }

        if ($this->tab === 'documents' && $this->canViewDocuments()) {
            $documents = EmployeeDocument::query()
                ->where('employee_id', $this->employee->id)
                ->latest()
                ->when(! $this->showAll, fn ($query) => $query->limit(30))
                ->get();
        }

        if ($this->tab === 'attendance' && $this->canViewAttendance()) {
            $attendance = EmployeeAttendanceRecord::query()
                ->where('pin', $this->employee->attendancePin())
                ->latest('attendance_time')
                ->when(! $this->showAll, fn ($query) => $query->limit(30))
                ->get();
        }

        if ($this->tab === 'permissions' && $this->canViewPermissions()) {
            $permissions = EmployeePermission::query()
                ->with('permission:id,name')
                ->where('employee_id', $this->employee->id)
                ->latest()
                ->when(! $this->showAll, fn ($query) => $query->limit(30))
                ->get();
        }

        if ($this->tab === 'employment') {
            $agreements = EmployeeAgreement::query()
                ->with('masterAgreement:id,name')
                ->where('employees_id', $this->employee->id)
                ->latest('agreement_date_start')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();
        }

        if ($this->tab === 'career' && $this->canViewCareer()) {
            $mutations = EmployeeMutation::query()
                ->with(['oldDepartment:id,name', 'newDepartment:id,name', 'oldPosition:id,name', 'newPosition:id,name'])
                ->where('employee_id', $this->employee->id)
                ->latest('mutation_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();

            $movements = EmployeeCareerMovement::query()
                ->with(['oldPosition:id,name', 'newPosition:id,name', 'oldDepartment:id,name', 'newDepartment:id,name'])
                ->where('employee_id', $this->employee->id)
                ->latest('movement_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();

            $promotions = EmployeePromotion::query()
                ->with(['oldSalaryGrade:id,name', 'newSalaryGrade:id,name'])
                ->where('employee_id', $this->employee->id)
                ->latest('promotion_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();

            $increases = EmployeePeriodicSalaryIncrease::query()
                ->with(['oldSalaryGrade:id,name', 'newSalaryGrade:id,name', 'newServiceGrade:id,service_grade'])
                ->where('employee_id', $this->employee->id)
                ->latest('date_periodic_salary_increase')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();

            $appointments = EmployeeAppointment::query()
                ->where('employee_id', $this->employee->id)
                ->latest('appointment_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(10))
                ->get();
        }

        if ($this->tab === 'letters' && $this->canViewLetters()) {
            $assignmentLetters = EmployeeAssignmentLetter::query()
                ->where('assigning_employee_id', $this->employee->id)
                ->orWhereJsonContains('additional_employee_ids', $this->employee->id)
                ->orWhereJsonContains('additional_employee_ids', (string) $this->employee->id)
                ->latest('start_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(20))
                ->get();

            $travelLetters = EmployeeBusinessTravelLetter::query()
                ->where('employee_id', $this->employee->id)
                ->orWhereJsonContains('additional_employee_ids', $this->employee->id)
                ->orWhereJsonContains('additional_employee_ids', (string) $this->employee->id)
                ->latest('start_date')
                ->when(! $this->showAll, fn ($query) => $query->limit(20))
                ->get();
        }

        $attendanceThisMonth = $this->canViewAttendance()
            ? EmployeeAttendanceRecord::query()
                ->where('pin', $this->employee->attendancePin())
                ->where('attendance_time', '>=', now()->startOfMonth())
                ->where('attendance_time', '<', now()->startOfMonth()->addMonth())
                ->count()
            : 0;

        $pendingPermissions = $this->canViewPermissions()
            ? EmployeePermission::query()
                ->where('employee_id', $this->employee->id)
                ->where('approval_status', 'pending')
                ->count()
            : 0;

        $canViewFinance = $this->canViewFinance();
        $canViewDocuments = $this->canViewDocuments();
        $canViewAttendance = $this->canViewAttendance();
        $canViewLetters = $this->canViewLetters();
        $canViewPermissions = $this->canViewPermissions();
        $canViewCareer = $this->canViewCareer();
        $canViewFamily = $this->canViewFamily();
        $canUpdateEmployee = PanelContext::allows(Auth::user(), 'update_employee');
        $canCreateBenefit = PanelContext::allows(Auth::user(), 'create_employee_benefit');
        $canUpdateBenefit = PanelContext::allows(Auth::user(), 'update_employee_benefit');
        $canDeleteBenefit = PanelContext::allows(Auth::user(), 'delete_employee_benefit');
        $canCreateCut = PanelContext::allows(Auth::user(), 'create_employee_salary_cut');
        $canUpdateCut = PanelContext::allows(Auth::user(), 'update_employee_salary_cut');
        $canDeleteCut = PanelContext::allows(Auth::user(), 'delete_employee_salary_cut');

        if (! $canViewFinance) {
            $this->employee->makeHidden([
                'npwp_number',
                'bank_account_number',
                'bpjs_tk_number',
                'bpjs_kes_number',
                'rek_dplk_pribadi',
                'rek_dplk_bersama',
                'dapenma_number',
                'dapenma_phdp',
            ]);
        }

        return view('livewire.panel.employees.show', compact(
            'families',
            'documents',
            'attendance',
            'permissions',
            'agreements',
            'mutations',
            'movements',
            'promotions',
            'increases',
            'appointments',
            'assignmentLetters',
            'travelLetters',
            'benefits',
            'salaryCuts',
            'attendanceThisMonth',
            'pendingPermissions',
            'canViewFinance',
            'canViewDocuments',
            'canViewAttendance',
            'canViewLetters',
            'canViewPermissions',
            'canViewCareer',
            'canViewFamily',
            'canUpdateEmployee',
            'canCreateBenefit',
            'canUpdateBenefit',
            'canDeleteBenefit',
            'canCreateCut',
            'canUpdateCut',
            'canDeleteCut',
        ));
    }
}
