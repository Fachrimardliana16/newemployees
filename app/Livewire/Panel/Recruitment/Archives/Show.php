<?php

namespace App\Livewire\Panel\Recruitment\Archives;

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

    public function mount(int|JobApplicationArchive $archive): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application_archive'), 403);

        $archiveId = $archive instanceof JobApplicationArchive ? $archive->id : $archive;

        $this->archive = JobApplicationArchive::withTrashed()
            ->with([
                'decidedByUser:id,name',
                'employeeAgreement',
                'proposedAgreementType:id,name',
                'proposedEmploymentStatus:id,name',
                'proposedGrade:id,name',
                'proposedNonPermanentSalary:id,name,amount',
            ])
            ->findOrFail($archiveId);
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_job_application_archive'), 403);

        return view('livewire.panel.recruitment.archives.show', [
            'snapshot' => is_array($this->archive->application_data) ? $this->archive->application_data : [],
            'interviewData' => is_array($this->archive->interview_data) ? $this->archive->interview_data : [],
            'documents' => $this->archive->snapshot_documents,
        ]);
    }
}
