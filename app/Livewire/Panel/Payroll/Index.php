<?php

namespace App\Livewire\Panel\Payroll;

use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Services\PayrollService;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Payroll')]
class Index extends Component
{
    use HasPerPage;
    use HasTableSort;
    use WithPagination;

    public string $period = '';

    public string $status = '';

    public string $search = '';

    public bool $showMassPayrollModal = false;

    public string $massPayrollPeriod = '';

    public ?int $viewingId = null;

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);

        $this->period = now()->format('Y-m');
        $this->massPayrollPeriod = now()->format('Y-m');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['period', 'status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function openMassPayrollModal(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'create_employee_payroll'), 403);
        $this->massPayrollPeriod = $this->period ?: now()->format('Y-m');
        $this->resetValidation();
        $this->showMassPayrollModal = true;
    }

    public function closeMassPayrollModal(): void
    {
        $this->showMassPayrollModal = false;
        $this->resetValidation();
    }

    public function generateMassPayroll(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'create_employee_payroll'), 403);

        $this->validate([
            'massPayrollPeriod' => ['required', 'date_format:Y-m'],
        ], [
            'massPayrollPeriod.required' => 'Periode payroll wajib dipilih.',
            'massPayrollPeriod.date_format' => 'Format periode harus YYYY-MM.',
        ]);

        $periodDate = Carbon::parse($this->massPayrollPeriod.'-01')->startOfMonth();
        $employees = Employee::query()
            ->where(function (Builder $q): void {
                $q->whereNull('employment_status_id')
                    ->orWhere('employment_status_id', '!=', 6);
            })
            ->get();

        $service = app(PayrollService::class);
        $userId = (int) (Auth::id() ?? 1);
        $success = 0;
        $failed = 0;

        foreach ($employees as $employee) {
            try {
                $service->calculatePayroll($employee, $periodDate, $userId);
                $success++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        $this->period = $this->massPayrollPeriod;
        $this->closeMassPayrollModal();
        $this->resetPage();
        session()->flash('success', "Proses payroll selesai. Berhasil: {$success}, Gagal: {$failed}.");
    }

    public function openView(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_payroll'), 403);
        EmployeePayroll::query()->findOrFail($id);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function approvePayroll(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_employee_payroll'), 403);

        $record = EmployeePayroll::query()->findOrFail($id);
        $record->update([
            'payment_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        session()->flash('success', 'Payroll berhasil disetujui.');
    }

    public function markPayrollPaid(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'update_employee_payroll'), 403);

        $record = EmployeePayroll::query()->findOrFail($id);
        $record->update([
            'payment_status' => 'paid',
            'payment_date' => now()->toDateString(),
            'approved_by' => $record->approved_by ?: Auth::id(),
            'approved_at' => $record->approved_at ?: now(),
        ]);

        session()->flash('success', 'Payroll ditandai sudah dibayar.');
    }

    protected function sortableColumns(): array
    {
        return ['employee', 'payroll_period', 'base_salary', 'net_salary', 'payment_status'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return $field === 'payroll_period' ? 'desc' : 'asc';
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
            ->when($this->resolveSortField(), function (Builder $query, string $field): void {
                $direction = $this->normalizedSortDirection($this->defaultSortDirection($field));

                if ($field === 'employee') {
                    $query->orderBy(
                        Employee::query()
                            ->select('name')
                            ->whereColumn('employees.id', 'employee_payrolls.employee_id')
                            ->limit(1),
                        $direction
                    );
                } else {
                    $query->orderBy($field, $direction);
                }
            }, fn (Builder $query) => $query->latest('payroll_period'));

        $viewing = $this->viewingId !== null
            ? EmployeePayroll::query()->with(['employee:id,name,nippam', 'details', 'approver:id,name'])->find($this->viewingId)
            : null;

        return view('livewire.panel.payroll.index', [
            'payrolls' => $query->paginate($this->perPageCount()),
            'totalNet' => (clone $query)->sum('net_salary'),
            'statuses' => EmployeePayroll::getStatusOptions(),
            'viewing' => $viewing,
            'canCreate' => PanelContext::allows(Auth::user(), 'create_employee_payroll'),
            'canUpdate' => PanelContext::allows(Auth::user(), 'update_employee_payroll'),
        ]);
    }
}
