<?php

namespace App\Livewire\Panel\Recruitment\Archives;

use App\Models\JobApplicationArchive;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Arsip Lamaran')]
class Index extends Component
{
    use HasPerPage;
    use HasTableSort;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $decision = '';

    #[Url(except: '')]
    public string $decisionFrom = '';

    #[Url(except: '')]
    public string $decisionUntil = '';

    #[Url(except: '')]
    public string $trashed = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    public string $selectionMessage = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application_archive'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDecision(): void
    {
        $this->resetPage();
    }

    public function updatedDecisionFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDecisionUntil(): void
    {
        $this->resetPage();
    }

    public function updatedTrashed(): void
    {
        $this->selectedIds = [];
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'decision', 'decisionFrom', 'decisionUntil', 'trashed']);
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $this->selectedIds = $this->listQuery()
            ->latest('decision_date')
            ->paginate($this->perPageCount())
            ->getCollection()
            ->map(fn (JobApplicationArchive $row): string => (string) $row->id)
            ->values()
            ->all();
        $this->selectionMessage = '';
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
        $this->selectionMessage = '';
    }

    public function deleteSelected(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $deleted = JobApplicationArchive::query()->whereIn('id', $ids)->get()->each->delete()->count();
        $this->selectedIds = [];
        $this->selectionMessage = "{$deleted} arsip lamaran berhasil dipindahkan ke sampah.";
        $this->resetPage();
    }

    public function deleteArchive(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);
        JobApplicationArchive::query()->findOrFail($id)->delete();
        session()->flash('success', 'Arsip lamaran dipindahkan ke sampah.');
    }

    public function restoreArchive(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);
        JobApplicationArchive::onlyTrashed()->findOrFail($id)->restore();
        session()->flash('success', 'Arsip lamaran berhasil dipulihkan.');
    }

    public function forceDeleteArchive(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_job_application_archive'), 403);
        JobApplicationArchive::withTrashed()->findOrFail($id)->forceDelete();
        session()->flash('success', 'Arsip lamaran berhasil dihapus permanen.');
    }

    private function listQuery(): Builder
    {
        return JobApplicationArchive::query()
            ->when($this->trashed === 'with', fn (Builder $q) => $q->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->with([
                'decidedByUser:id,name',
                'employeeAgreement:id,job_application_archives_id,agreement_number',
            ])
            ->withExists('employeeAgreement')
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('application_data', 'like', $term)
                        ->orWhere('decision_reason', 'like', $term);
                });
            })
            ->when($this->decision !== '', fn (Builder $q) => $q->where('decision', $this->decision))
            ->when($this->decisionFrom !== '', fn (Builder $q) => $q->whereDate('decision_date', '>=', Carbon::parse($this->decisionFrom)->toDateString()))
            ->when($this->decisionUntil !== '', fn (Builder $q) => $q->whereDate('decision_date', '<=', Carbon::parse($this->decisionUntil)->toDateString()));
    }

    protected function sortableColumns(): array
    {
        return ['decision', 'decision_date', 'created_at'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return in_array($field, ['decision_date', 'created_at'], true) ? 'desc' : 'asc';
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application_archive'), 403);

        $user = Auth::user();
        $query = $this->listQuery();
        if ($field = $this->resolveSortField()) {
            $query->orderBy($field, $this->normalizedSortDirection($this->defaultSortDirection($field)));
        } else {
            $query->latest('decision_date');
        }

        return view('livewire.panel.recruitment.archives.index', [
            'archives' => $query->paginate($this->perPageCount()),
            'decisions' => [
                'accepted' => 'Diterima',
                'rejected' => 'Ditolak',
                'archived' => 'Diarsipkan',
            ],
            'canView' => PanelContext::allows($user, 'view_job_application_archive'),
            'canDelete' => PanelContext::allows($user, 'delete_job_application_archive'),
        ]);
    }
}
