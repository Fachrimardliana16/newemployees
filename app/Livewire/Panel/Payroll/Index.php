<?php

namespace App\Livewire\Panel\Payroll;

use App\Livewire\Concerns\HasPerPage;

use App\Models\EmployeePayroll;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Payroll')]
class Index extends Component
{
    use HasPerPage;
    use WithPagination;

    public string $period = '';

    public string $status = '';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        $this->period = now()->format('Y-m');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['period', 'status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        $query = EmployeePayroll::query()
            ->with('employee:id,name')
            ->when($this->period !== '', function (Builder $query): void {
                $start = $this->period.'-01';
                $end = date('Y-m-01', strtotime($start.' +1 month'));
                $query->where('payroll_period', '>=', $start)->where('payroll_period', '<', $end);
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('payment_status', $this->status))
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->whereHas('employee', fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('nippam', 'like', $term));
            })
            ->latest('payroll_period');

        return view('livewire.panel.payroll.index', [
            'payrolls' => $query->paginate($this->perPageCount()),
            'totalNet' => (clone $query)->sum('net_salary'),
            'statuses' => EmployeePayroll::getStatusOptions(),
        ]);
    }
}
