<?php

namespace App\Livewire\Panel\Recruitment\Applications;

use App\Models\JobApplication;
use App\Support\PanelContext;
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
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $archived = '';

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

    public function resetFilters(): void
    {
        $this->reset(['search', 'status']);
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_job_application'), 403);

        $query = JobApplication::query()
            ->with('appliedPosition:id,name')
            ->select([
                'id',
                'application_number',
                'name',
                'email',
                'phone_number',
                'applied_position_id',
                'status',
                'submitted_at',
                'interview_at',
                'decision_at',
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
            ->when($this->archived !== '', fn (Builder $query) => $query->whereHas('archive'))
            ->latest('submitted_at');

        return view('livewire.panel.recruitment.applications.index', [
            'applications' => $query->paginate(15),
            'statuses' => [
                'submitted' => 'Baru Dikirim',
                'reviewed' => 'Sedang Direview',
                'interview_scheduled' => 'Dijadwalkan Interview',
                'interviewed' => 'Sudah Interview',
                'accepted' => 'Diterima',
                'rejected' => 'Ditolak',
                'withdrawn' => 'Dibatalkan',
            ],
        ]);
    }
}
