<?php

namespace App\Livewire\Panel\Recruitment\Applications;

use App\Livewire\Concerns\HasPerPage;

use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\JobApplicationArchive;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeePosition;
use App\Support\PanelContext;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Lamaran Kerja')]
class Index extends Component
{
    use HasPerPage;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $archived = '';

    #[Url(except: 'all')]
    public string $tab = 'all';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: '')]
    public string $position = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    #[Url(except: '')]
    public string $contract = '';

    #[Url(except: '')]
    public string $trashed = '';

    public bool $showSchedule = false;
    public ?int $scheduleId = null;
    /** @var array<string, string> */
    public array $schedule = [];

    public bool $showMark = false;
    public ?int $markId = null;
    /** @var array<string, mixed> */
    public array $mark = [];

    public bool $showArchive = false;
    public ?int $archiveId = null;
    public string $archiveReason = '';

    /** @var array<int, int|string> */
    public array $selected = [];

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application'), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'tab', 'department', 'position', 'dateFrom', 'dateTo', 'contract', 'trashed'], true)) {
            $this->resetPage();
        }
    }

    public function switchTab(string $tab): void
    {
        $this->tab = $tab;
        $this->selected = [];
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'tab', 'department', 'position', 'dateFrom', 'dateTo', 'contract', 'trashed']);
        $this->resetPage();
    }

    public function openSchedule(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application', 'create_interview_process'), 403);

        $application = JobApplication::findOrFail($id);
        $this->scheduleId = $application->id;
        $this->schedule = [
            'datetime' => now()->addDay()->setHour(9)->setMinute(0)->format('Y-m-d\TH:i'),
            'location' => 'Kantor Pusat',
            'interviewer_name' => (string) Auth::user()?->name,
            'notes' => '',
        ];
        $this->resetValidation();
        $this->showSchedule = true;
    }

    public function saveSchedule(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application', 'create_interview_process'), 403);
        abort_unless($this->scheduleId !== null, 404);

        $this->validate([
            'schedule.datetime' => ['required', 'date'],
            'schedule.location' => ['required', 'string', 'max:255'],
            'schedule.interviewer_name' => ['required', 'string', 'max:255'],
            'schedule.notes' => ['nullable', 'string'],
        ]);

        $application = JobApplication::findOrFail($this->scheduleId);
        $at = Carbon::parse($this->schedule['datetime']);

        $application->update([
            'status' => 'interview_scheduled',
            'interview_schedule' => [
                'datetime' => $at->toDateTimeString(),
                'location' => $this->schedule['location'],
                'notes' => $this->schedule['notes'],
                'interviewer_name' => $this->schedule['interviewer_name'],
                'scheduled_by' => Auth::id(),
                'scheduled_at' => now()->toIso8601String(),
            ],
        ]);

        InterviewProcess::create([
            'job_application_id' => $application->id,
            'interview_stage' => 1,
            'interview_type' => 'HR Interview',
            'interview_date' => $at->toDateString(),
            'interview_time' => $at->format('H:i'),
            'interview_location' => $this->schedule['location'],
            'interviewer_name' => $this->schedule['interviewer_name'],
            'interviewer_id' => Auth::id(),
            'notes' => $this->schedule['notes'],
            'status' => 'scheduled',
            'result' => 'pending',
            'users_id' => Auth::id(),
        ]);

        $this->showSchedule = false;
        session()->flash('success', 'Interview berhasil dijadwalkan.');
    }

    public function openMark(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);

        $application = JobApplication::findOrFail($id);
        $this->markId = $application->id;
        $this->mark = [
            'technical_score' => '',
            'soft_skills_score' => '',
            'overall_score' => '',
            'interviewer_notes' => '',
            'recommendation' => 'recommended',
        ];
        $this->resetValidation();
        $this->showMark = true;
    }

    public function saveMark(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        abort_unless($this->markId !== null, 404);

        $this->validate([
            'mark.technical_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mark.soft_skills_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mark.overall_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mark.interviewer_notes' => ['nullable', 'string'],
            'mark.recommendation' => ['required', 'in:highly_recommended,recommended,consider,not_recommended'],
        ]);

        $application = JobApplication::findOrFail($this->markId);
        $application->update([
            'status' => 'interviewed',
            'interview_at' => now(),
            'interview_results' => $this->mark,
        ]);

        $this->showMark = false;
        session()->flash('success', 'Status interviewed berhasil disimpan.');
    }

    public function openArchive(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);

        $this->archiveId = $id;
        $this->archiveReason = '';
        $this->resetValidation();
        $this->showArchive = true;
    }

    public function saveArchive(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application', 'create_job_application_archive'), 403);
        abort_unless($this->archiveId !== null, 404);

        $this->validate(['archiveReason' => ['required', 'string', 'max:1000']]);

        $application = JobApplication::findOrFail($this->archiveId);

        JobApplicationArchive::createFromJobApplication($application, [
            'decision' => 'archived',
            'decision_reason' => $this->archiveReason,
            'decision_date' => now()->toDateString(),
        ]);

        $application->update(['status' => 'archived']);
        $application->delete();

        $this->showArchive = false;
        session()->flash('success', 'Lamaran berhasil diarsipkan.');
    }

    public function deleteApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);

        JobApplication::withTrashed()->findOrFail($id)->delete();
        session()->flash('success', 'Lamaran berhasil dihapus.');
    }

    public function restoreApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);

        JobApplication::withTrashed()->findOrFail($id)->restore();
        session()->flash('success', 'Lamaran berhasil dipulihkan.');
    }

    public function forceDeleteApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);

        JobApplication::withTrashed()->findOrFail($id)->forceDelete();
        session()->flash('success', 'Lamaran berhasil dihapus permanen.');
    }

    public function bulkDelete(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);

        if ($this->selected === []) {
            return;
        }

        JobApplication::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        session()->flash('success', 'Lamaran terpilih berhasil dihapus.');
    }

    public function bulkArchiveDelete(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        if ($this->selected === []) {
            return;
        }

        JobApplicationArchive::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        session()->flash('success', 'Arsip terpilih berhasil dihapus.');
    }

    public function bulkArchiveRestore(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        if ($this->selected === []) {
            return;
        }

        JobApplicationArchive::withTrashed()->whereIn('id', $this->selected)->restore();
        $this->selected = [];
        session()->flash('success', 'Arsip terpilih berhasil dipulihkan.');
    }

    public function bulkRestore(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);

        if ($this->selected === []) {
            return;
        }

        JobApplication::withTrashed()->whereIn('id', $this->selected)->restore();
        $this->selected = [];
        session()->flash('success', 'Lamaran terpilih berhasil dipulihkan.');
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application'), 403);

        $archiveMode = $this->archived !== '';
        $query = JobApplication::query()
            ->with([
                'appliedPosition:id,name',
                'appliedDepartment:id,name',
                'educationLevel:id,name',
                'archive' => fn ($archive) => $archive->withTrashed()->with([
                    'decidedByUser:id,name',
                    'employeeAgreement:id,job_application_archives_id,agreement_number',
                ]),
            ]);

        if ($archiveMode) {
            $query->withTrashed()->whereHas('archive', fn (Builder $archive) => $archive->withTrashed());

            $query
                ->when($this->tab === 'accepted', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->where('decision', 'accepted')))
                ->when($this->tab === 'rejected', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->where('decision', 'rejected')))
                ->when($this->tab === 'contract', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->whereHas('employeeAgreement')))
                ->when($this->contract === 'yes', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->whereHas('employeeAgreement')))
                ->when($this->contract === 'no', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->whereDoesntHave('employeeAgreement')))
                ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->whereDate('decision_date', '>=', $this->dateFrom)))
                ->when($this->dateTo !== '', fn (Builder $query) => $query->whereHas('archive', fn (Builder $archive) => $archive->withTrashed()->whereDate('decision_date', '<=', $this->dateTo)))
                ->when($this->trashed === 'only', fn (Builder $query) => $query->onlyTrashed());
        } else {
            $query
                ->when($this->trashed === 'only', fn (Builder $query) => $query->onlyTrashed())
                ->when($this->trashed === 'with', fn (Builder $query) => $query->withTrashed())
                ->when($this->tab === 'baru', fn (Builder $query) => $query->where('status', 'submitted'))
                ->when($this->tab === 'review', fn (Builder $query) => $query->where('status', 'reviewed'))
                ->when($this->tab === 'interview', fn (Builder $query) => $query->whereIn('status', ['interview_scheduled', 'interviewed']))
                ->when($this->tab === 'accepted', fn (Builder $query) => $query->where('status', 'accepted'))
                ->when($this->tab === 'rejected', fn (Builder $query) => $query->whereIn('status', ['rejected', 'withdrawn']))
                ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
                ->when($this->department !== '', fn (Builder $query) => $query->where('applied_department_id', $this->department))
                ->when($this->position !== '', fn (Builder $query) => $query->where('applied_position_id', $this->position))
                ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('submitted_at', '>=', $this->dateFrom))
                ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('submitted_at', '<=', $this->dateTo));
        }

        $query->when($this->search !== '', function (Builder $query): void {
            $term = '%'.$this->search.'%';
            $query->where(fn (Builder $query) => $query
                ->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone_number', 'like', $term)
                ->orWhere('application_number', 'like', $term));
        });

        return view('livewire.panel.recruitment.applications.index', [
            'applications' => $query->orderByDesc($archiveMode ? 'decision_at' : 'submitted_at')->paginate($this->perPageCount()),
            'archiveMode' => $archiveMode,
            'statuses' => [
                'submitted' => 'Baru Dikirim',
                'reviewed' => 'Sedang Direview',
                'interview_scheduled' => 'Dijadwalkan Interview',
                'interviewed' => 'Sudah Interview',
                'accepted' => 'Diterima',
                'rejected' => 'Ditolak',
                'withdrawn' => 'Dibatalkan',
            ],
            'departments' => MasterDepartment::orderBy('name')->get(['id', 'name']),
            'positions' => MasterEmployeePosition::orderBy('name')->get(['id', 'name']),
            'stats' => $this->stats($archiveMode),
            'canCreate' => PanelContext::allows(Auth::user(), 'create_job_application'),
            'canUpdate' => PanelContext::allows(Auth::user(), 'update_job_application'),
            'canDelete' => PanelContext::allows(Auth::user(), 'delete_job_application'),
            'canArchive' => PanelContext::allows(Auth::user(), 'create_job_application_archive'),
        ]);
    }

    /**
     * @return array<int, array{label: string, value: int|string, hint: string, icon: string}>
     */
    private function stats(bool $archiveMode): array
    {
        if ($archiveMode) {
            return [
                ['label' => 'Total Arsip', 'value' => JobApplicationArchive::withTrashed()->count(), 'hint' => 'Lamaran diarsipkan', 'icon' => 'folder'],
                ['label' => 'Diterima', 'value' => JobApplicationArchive::withTrashed()->where('decision', 'accepted')->count(), 'hint' => 'Kandidat lolos', 'icon' => 'check'],
                ['label' => 'Ditolak', 'value' => JobApplicationArchive::withTrashed()->where('decision', 'rejected')->count(), 'hint' => 'Kandidat tidak lolos', 'icon' => 'x'],
                ['label' => 'Kontrak Terbit', 'value' => JobApplicationArchive::withTrashed()->whereHas('employeeAgreement')->count(), 'hint' => 'Kontrak dibuat', 'icon' => 'document'],
            ];
        }

        return [
            ['label' => 'Total Lamaran', 'value' => JobApplication::count(), 'hint' => 'Lamaran masuk', 'icon' => 'document'],
            ['label' => 'Lamaran Baru', 'value' => JobApplication::where('status', 'submitted')->count(), 'hint' => 'Menunggu review', 'icon' => 'clock'],
            ['label' => 'Interview Terjadwal', 'value' => JobApplication::where('status', 'interview_scheduled')->count(), 'hint' => 'Akan diinterview', 'icon' => 'calendar'],
            ['label' => 'Diterima Bulan Ini', 'value' => JobApplication::where('status', 'accepted')->whereMonth('decision_at', now()->month)->whereYear('decision_at', now()->year)->count(), 'hint' => 'Pelamar diterima', 'icon' => 'check'],
        ];
    }
}
