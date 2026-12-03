<?php

namespace App\Livewire\Panel\Employees;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeDocument;
use App\Models\EmployeeMutation;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePermission;
use App\Models\EmployeePromotion;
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

        $canUpdateEmployees = PanelContext::allows(Auth::user(), 'update_employee');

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
            'attendanceThisMonth',
            'pendingPermissions',
            'canViewFinance',
            'canViewDocuments',
            'canViewAttendance',
            'canViewLetters',
            'canViewPermissions',
            'canViewCareer',
            'canViewFamily',
            'canUpdateEmployees',
        ));
    }
}
