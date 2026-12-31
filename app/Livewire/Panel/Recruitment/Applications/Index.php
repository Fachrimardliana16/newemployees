<?php

namespace App\Livewire\Panel\Recruitment\Applications;

use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\JobApplicationArchive;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeePosition;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Lamaran Kerja')]
class Index extends Component
{
    use HasPerPage;
    use HasTableSort;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: '')]
    public string $position = '';

    #[Url(except: '')]
    public string $fromDate = '';

    #[Url(except: '')]
    public string $toDate = '';

    #[Url(except: '')]
    public string $trashed = '';

    #[Url(except: '')]
    public string $archived = '';

    // Schedule interview modal
    public ?int $schedulingId = null;

    /** @var array<string, string> */
    public array $scheduleForm = [
        'interview_datetime' => '',
        'interview_location' => 'Kantor Pusat',
        'interviewer_name' => '',
        'interview_notes' => '',
    ];

    // Mark interviewed modal
    public ?int $interviewingId = null;

    /** @var array<string, mixed> */
    public array $interviewedForm = [
        'technical_score' => '',
        'soft_skills_score' => '',
        'overall_score' => '',
        'recommendation' => 'recommended',
        'interviewer_notes' => '',
    ];

    // Archive modal
    public ?int $archivingId = null;

    public string $archiveReason = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedDepartment(): void
    {
        $this->resetPage();
    }

    public function updatedPosition(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedTrashed(): void
    {
        $this->resetPage();
    }

    public function setStatusTab(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'department', 'position', 'fromDate', 'toDate', 'trashed']);
        $this->resetPage();
    }

    public function openScheduleModal(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        $application = JobApplication::query()->findOrFail($id);
        abort_unless(in_array($application->status, ['submitted', 'reviewed'], true), 403);

        $this->schedulingId = $id;
        $this->scheduleForm = [
            'interview_datetime' => now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'),
            'interview_location' => 'Kantor Pusat',
            'interviewer_name' => (string) (Auth::user()?->name ?? ''),
            'interview_notes' => '',
        ];
        $this->resetValidation();
    }

    public function closeScheduleModal(): void
    {
        $this->schedulingId = null;
        $this->resetValidation();
    }

    public function saveScheduleInterview(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        abort_unless($this->schedulingId !== null, 404);

        $this->validate([
            'scheduleForm.interview_datetime' => ['required', 'date'],
            'scheduleForm.interview_location' => ['required', 'string', 'max:255'],
            'scheduleForm.interviewer_name' => ['required', 'string', 'max:255'],
            'scheduleForm.interview_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'scheduleForm.interview_datetime.required' => 'Tanggal dan waktu interview wajib diisi.',
            'scheduleForm.interview_location.required' => 'Lokasi interview wajib dipilih.',
            'scheduleForm.interviewer_name.required' => 'Nama pewawancara wajib diisi.',
        ]);

        $application = JobApplication::query()->findOrFail($this->schedulingId);
        $dt = Carbon::parse($this->scheduleForm['interview_datetime']);

        DB::transaction(function () use ($application, $dt): void {
            $application->update([
                'status' => 'interview_scheduled',
                'interview_schedule' => [
                    'datetime' => $dt->toIso8601String(),
                    'location' => $this->scheduleForm['interview_location'],
                    'notes' => $this->scheduleForm['interview_notes'],
                    'interviewer_name' => $this->scheduleForm['interviewer_name'],
                    'scheduled_by' => Auth::id() ?? 0,
                    'scheduled_at' => now()->toIso8601String(),
                ],
            ]);

            InterviewProcess::create([
                'job_application_id' => $application->id,
                'interview_stage' => 1,
                'interview_type' => 'HR Interview',
                'interview_date' => $dt->toDateString(),
                'interview_time' => $dt->format('H:i'),
                'interview_location' => $this->scheduleForm['interview_location'],
                'interviewer_name' => $this->scheduleForm['interviewer_name'],
                'interviewer_id' => Auth::id(),
                'notes' => $this->scheduleForm['interview_notes'] ?: null,
                'status' => 'scheduled',
                'result' => 'pending',
                'users_id' => Auth::id(),
            ]);
        });

        $this->closeScheduleModal();
        session()->flash('success', 'Interview berhasil dijadwalkan dan diteruskan ke Proses Interview.');
    }

    public function openInterviewedModal(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        $application = JobApplication::query()->findOrFail($id);
        abort_unless($application->status === 'interview_scheduled', 403);

        $this->interviewingId = $id;
        $this->interviewedForm = [
            'technical_score' => '',
            'soft_skills_score' => '',
            'overall_score' => '',
            'recommendation' => 'recommended',
            'interviewer_notes' => '',
        ];
        $this->resetValidation();
    }

    public function closeInterviewedModal(): void
    {
        $this->interviewingId = null;
        $this->resetValidation();
    }

    public function saveMarkInterviewed(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        abort_unless($this->interviewingId !== null, 404);

        $this->validate([
            'interviewedForm.technical_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interviewedForm.soft_skills_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interviewedForm.overall_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interviewedForm.recommendation' => ['required', 'in:highly_recommended,recommended,consider,not_recommended'],
            'interviewedForm.interviewer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application = JobApplication::query()->findOrFail($this->interviewingId);
        $application->update([
            'status' => 'interviewed',
            'interview_at' => now(),
            'interview_results' => [
                'technical_score' => $this->interviewedForm['technical_score'] !== '' ? (float) $this->interviewedForm['technical_score'] : null,
                'soft_skills_score' => $this->interviewedForm['soft_skills_score'] !== '' ? (float) $this->interviewedForm['soft_skills_score'] : null,
                'overall_score' => $this->interviewedForm['overall_score'] !== '' ? (float) $this->interviewedForm['overall_score'] : null,
                'recommendation' => $this->interviewedForm['recommendation'],
                'interviewer_notes' => $this->interviewedForm['interviewer_notes'],
            ],
        ]);

        $this->closeInterviewedModal();
        session()->flash('success', 'Status lamaran berhasil diubah menjadi Sudah Interview.');
    }

    public function openArchiveModal(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_job_application'), 403);
        $application = JobApplication::query()->findOrFail($id);
        abort_if(in_array($application->status, ['accepted', 'rejected', 'archived'], true), 403);

        $this->archivingId = $id;
        $this->archiveReason = '';
        $this->resetValidation();
    }

    public function closeArchiveModal(): void
    {
        $this->archivingId = null;
        $this->archiveReason = '';
        $this->resetValidation();
    }

    public function archiveApplication(): void
    {
        $user = Auth::user();
        abort_unless(PanelContext::allows($user, 'update_job_application'), 403);
        abort_unless($this->archivingId !== null, 404);

        $this->validate([
            'archiveReason' => ['required', 'string', 'max:1000'],
        ], [
            'archiveReason.required' => 'Alasan pengarsipan wajib diisi.',
        ]);

        $application = JobApplication::query()->findOrFail($this->archivingId);

        DB::transaction(function () use ($application): void {
            JobApplicationArchive::createFromJobApplication($application, [
                'decision' => 'archived',
                'decision_reason' => trim($this->archiveReason),
                'decision_date' => now()->toDateString(),
            ]);

            $application->update(['status' => 'archived']);
            $application->delete();
        });

        $this->closeArchiveModal();
        session()->flash('success', 'Lamaran berhasil dipindahkan ke Arsip Lamaran.');
    }

    public function deleteApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);
        $application = JobApplication::query()->findOrFail($id);
        $application->delete();
        session()->flash('success', 'Lamaran berhasil dipindahkan ke sampah.');
    }

    public function restoreApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);
        $application = JobApplication::onlyTrashed()->findOrFail($id);
        $application->restore();
        session()->flash('success', 'Lamaran berhasil dipulihkan.');
    }

    public function forceDeleteApplication(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application'), 403);
        $application = JobApplication::withTrashed()->findOrFail($id);

        $photo = $application->photo;
        $documents = is_array($application->documents) ? $application->documents : [];

        $application->forceDelete();

        if ($photo) {
            PanelFiles::delete($photo);
        }
        foreach ($documents as $doc) {
            if (is_string($doc) && $doc !== '') {
                PanelFiles::delete($doc);
            }
        }

        session()->flash('success', 'Lamaran beserta berkasnya berhasil dihapus permanen.');
    }

    protected function sortableColumns(): array
    {
        return ['name', 'status', 'submitted_at'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return $field === 'submitted_at' ? 'desc' : 'asc';
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application'), 403);

        $statuses = [
            'submitted' => 'Baru Dikirim',
            'reviewed' => 'Sedang Direview',
            'interview_scheduled' => 'Dijadwalkan Interview',
            'interviewed' => 'Sudah Interview',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'withdrawn' => 'Dibatalkan',
            'archived' => 'Diarsipkan',
        ];

        $query = JobApplication::query()
            ->when($this->trashed === 'with', fn (Builder $q) => $q->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->with(['appliedPosition:id,name', 'appliedDepartment:id,name'])
            ->select([
                'id',
                'application_number',
                'name',
                'email',
                'phone_number',
                'photo',
                'applied_department_id',
                'applied_position_id',
                'status',
                'interview_results',
                'submitted_at',
                'interview_at',
                'decision_at',
                'deleted_at',
            ])
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone_number', 'like', $term)
                    ->orWhere('application_number', 'like', $term));
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->department !== '', fn (Builder $query) => $query->where('applied_department_id', $this->department))
            ->when($this->position !== '', fn (Builder $query) => $query->where('applied_position_id', $this->position))
            ->when($this->fromDate !== '', fn (Builder $query) => $query->where('submitted_at', '>=', Carbon::parse($this->fromDate)->startOfDay()))
            ->when($this->toDate !== '', fn (Builder $query) => $query->where('submitted_at', '<=', Carbon::parse($this->toDate)->endOfDay()))
            ->when($this->archived !== '', fn (Builder $query) => $query->whereHas('archive'))
            ->when(
                $this->resolveSortField(),
                fn (Builder $query, string $field) => $query->orderBy($field, $this->normalizedSortDirection($this->defaultSortDirection($field))),
                fn (Builder $query) => $query->latest('submitted_at')
            );

        $statusCounts = JobApplication::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $totalCount = array_sum($statusCounts);
        $stats = [
            'total' => $totalCount,
            'new_review' => ($statusCounts['submitted'] ?? 0) + ($statusCounts['reviewed'] ?? 0),
            'interview' => ($statusCounts['interview_scheduled'] ?? 0) + ($statusCounts['interviewed'] ?? 0),
            'accepted' => $statusCounts['accepted'] ?? 0,
        ];

        $user = Auth::user();

        return view('livewire.panel.recruitment.applications.index', [
            'applications' => $query->paginate($this->perPageCount()),
            'statuses' => $statuses,
            'statusCounts' => $statusCounts,
            'stats' => $stats,
            'departments' => MasterDepartment::query()->orderBy('name')->pluck('name', 'id')->all(),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id')->all(),
            'canCreate' => PanelContext::allows($user, 'create_job_application'),
            'canUpdate' => PanelContext::allows($user, 'update_job_application'),
            'canDelete' => PanelContext::allows($user, 'delete_job_application'),
        ]);
    }
}
