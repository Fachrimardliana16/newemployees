<?php

namespace App\Livewire\Panel;

use App\Models\AttendanceMachineLog;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Log Mesin Presensi')]
class MachineLogs extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        return view('livewire.panel.machine-logs', [
            'logs' => AttendanceMachineLog::query()
                ->with([
                    'machine:id,name,serial_number,master_office_location_id',
                    'machine.officeLocation:id,name',
                    'employee:id,name,pin',
                ])
                ->when($this->search !== '', function ($query): void {
                    $term = '%'.$this->search.'%';

                    $query->where(function ($query) use ($term): void {
                        $query->where('serial_number', 'like', $term)
                            ->orWhere('pin', 'like', $term)
                            ->orWhereHas('employee', fn ($query) => $query->where('name', 'like', $term))
                            ->orWhereHas('machine', fn ($query) => $query->where('name', 'like', $term));
                    });
                })
                ->latest('timestamp')
                ->paginate(25),
        ]);
    }
}
