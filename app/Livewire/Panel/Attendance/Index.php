<?php

namespace App\Livewire\Panel\Attendance;

use App\Models\EmployeeAttendanceRecord;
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
#[Title('Absensi')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'from', except: '')]
    public string $startDate = '';

    #[Url(as: 'to', except: '')]
    public string $endDate = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $state = '';

    #[Url(except: '')]
    public string $status = '';

    public int $perPage = 20;

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $this->startDate = $this->startDate ?: now()->startOfMonth()->toDateString();
        $this->endDate = $this->endDate ?: now()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['startDate', 'endDate', 'search', 'state', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'state', 'status']);
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $start = $this->startDate.' 00:00:00';
        $end = $this->endDate.' 23:59:59';

        $query = EmployeeAttendanceRecord::query()
            ->select(['id', 'pin', 'employee_name', 'attendance_time', 'state', 'attendance_status', 'location_address', 'source'])
            ->where('attendance_time', '>=', $start)
            ->where('attendance_time', '<=', $end)
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(fn (Builder $query) => $query->where('employee_name', 'like', $term)->orWhere('pin', 'like', $term));
            })
            ->when($this->state !== '', fn (Builder $query) => $query->where('state', $this->state))
            ->when($this->status !== '', fn (Builder $query) => $query->where('attendance_status', $this->status))
            ->latest('attendance_time');

        return view('livewire.panel.attendance.index', [
            'records' => $query->paginate($this->perPage),
            'totalInRange' => (clone $query)->count(),
            'uniqueEmployees' => (clone $query)->distinct('pin')->count('pin'),
        ]);
    }
}
