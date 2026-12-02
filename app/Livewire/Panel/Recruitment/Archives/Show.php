<?php

namespace App\Livewire\Panel\Recruitment\Archives;

use App\Models\Employee;
use App\Models\JobApplicationArchive;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Detail Arsip Lamaran')]
class Show extends Component
{
    public JobApplicationArchive $archive;

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application_archive'), 403);
    }

    public function delete(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        $this->archive->delete();

        session()->flash('success', 'Arsip berhasil dihapus.');
        $this->redirect(PanelContext::route('recruitment.applications.index', ['archived' => 1]));
    }

    public function restore(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        $this->archive->restore();
        session()->flash('success', 'Arsip berhasil dipulihkan.');
    }

    public function forceDelete(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        $this->archive->forceDelete();

        session()->flash('success', 'Arsip berhasil dihapus permanen.');
        $this->redirect(PanelContext::route('recruitment.applications.index', ['archived' => 1]));
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application_archive'), 403);

        $this->archive->load([
            'decidedByUser:id,name',
            'proposedAgreementType:id,name',
            'proposedEmploymentStatus:id,name',
            'proposedGrade:id,name,basic_salary',
            'proposedNonPermanentSalary:id,name,amount',
            'employeeAgreement',
        ]);

        $agreement = $this->archive->employeeAgreement;
        $employee = $agreement?->employee
            ?? Employee::query()->where('email', $this->archive->snapshot_email)->first();

        return view('livewire.panel.recruitment.archives.show', [
            'agreement' => $agreement,
            'employee' => $employee,
            'contractUrl' => $agreement ? PanelContext::route('staff.index', ['module' => 'kontrak', 'edit' => $agreement->id]) : null,
            'employeeUrl' => $employee ? PanelContext::route('employees.show', $employee->id) : null,
            'canDelete' => PanelContext::allows(Auth::user(), 'delete_job_application_archive'),
            'isTrashed' => $this->archive->trashed(),
        ]);
    }
}
