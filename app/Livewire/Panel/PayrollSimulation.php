<?php

namespace App\Livewire\Panel;

use App\Models\Employee;
use App\Services\PayrollService;
use App\Support\PanelContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Simulasi Payroll')]
class PayrollSimulation extends Component
{
    public string $employee_id = '';

    public string $payroll_period = '';

    public ?array $result = null;

    public ?Employee $employee = null;

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        $this->payroll_period = now()->format('Y-m-d');
    }

    public function updatedEmployeeId(): void
    {
        $this->calculate();
    }

    public function updatedPayrollPeriod(): void
    {
        $this->calculate();
    }

    public function calculate(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        $this->result = null;
        $this->employee = null;

        if ($this->employee_id === '' || $this->payroll_period === '') {
            return;
        }

        $employee = Employee::query()->with(['position', 'grade'])->find($this->employee_id);

        if (! $employee) {
            return;
        }

        $this->employee = $employee;
        $this->result = app(PayrollService::class)->getPayrollData(
            $employee,
            Carbon::parse($this->payroll_period),
        );
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        return view('livewire.panel.payroll-simulation', [
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
