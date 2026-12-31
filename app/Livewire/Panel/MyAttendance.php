<?php

namespace App\Livewire\Panel;

use App\Models\EmployeeAttendanceRecord;
use App\Support\EmployeeResolver;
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
#[Title('Absensi Saya')]
class MyAttendance extends Component
{
    use HasPerPage;
    use HasTableSort;
    use WithPagination;

    #[Url(as: 'from', except: '')]
    public string $startDate = '';

    #[Url(as: 'to', except: '')]
    public string $endDate = '';

    #[Url(except: '')]
    public string $state = '';

    #[Url(except: '')]
    public string $status = '';

    public ?int $selectedId = null;

    public function mount(): void
    {
        $this->startDate = $this->startDate ?: now()->startOfMonth()->toDateString();
        $this->endDate = $this->endDate ?: now()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['startDate', 'endDate', 'state', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['state', 'status']);
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->resetPage();
    }

    public function openDetail(int $id): void
    {
        $this->findRecord($id);
        $this->selectedId = $id;
    }

    public function closeDetail(): void
    {
        $this->selectedId = null;
    }

    protected function sortableColumns(): array
    {
        return ['attendance_time', 'state', 'attendance_status'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return $field === 'attendance_time' ? 'desc' : 'asc';
    }

    public function render()
    {
        $user = Auth::user();
        $employee = EmployeeResolver::for($user);

        $startBound = Carbon::parse($this->startDate)->startOfDay();
        $endBound = Carbon::parse($this->endDate)->endOfDay();

        $query = $employee
            ? EmployeeAttendanceRecord::query()
                ->where('pin', $employee->attendancePin())
                ->whereBetween('attendance_time', [$startBound, $endBound])
                ->when($this->state !== '', fn ($query) => $query->where('state', $this->state))
                ->when($this->status !== '', fn ($query) => $query->where('attendance_status', $this->status))
            : null;

        $records = $query
            ? (clone $query)
                ->when(
                    $this->resolveSortField(),
                    fn ($q, string $field) => $q->orderBy($field, $this->normalizedSortDirection($this->defaultSortDirection($field))),
                    fn ($q) => $q->latest('attendance_time')
                )
                ->paginate($this->perPageCount())
            : null;

        $summary = $employee
            ? EmployeeAttendanceRecord::query()
                ->selectRaw("SUM(CASE WHEN state IN ('check_in', 'ot_in', 'dl_in') THEN 1 ELSE 0 END) as total_in")
                ->selectRaw("SUM(CASE WHEN state IN ('check_out', 'ot_out', 'dl_out') THEN 1 ELSE 0 END) as total_out")
                ->selectRaw("SUM(CASE WHEN attendance_status = 'late' THEN 1 ELSE 0 END) as total_late")
                ->where('pin', $employee->attendancePin())
                ->whereBetween('attendance_time', [$startBound, $endBound])
                ->first()
            : null;

        $todayRecords = $employee
            ? EmployeeAttendanceRecord::query()
                ->where('pin', $employee->attendancePin())
                ->whereBetween('attendance_time', [now()->startOfDay(), now()->addDay()->startOfDay()])
                ->orderBy('attendance_time')
                ->get()
            : collect();

        return view('livewire.panel.my-attendance', [
            'employee' => $employee,
            'records' => $records,
            'summary' => $summary,
            'todayRecords' => $todayRecords,
            'selected' => $this->selectedId !== null ? $this->findRecord($this->selectedId) : null,
            'stateOptions' => [
                'check_in' => 'Masuk',
                'check_out' => 'Keluar',
                'ot_in' => 'Lembur Masuk',
                'ot_out' => 'Lembur Keluar',
                'dl_in' => 'Dinas Luar (Berangkat)',
                'dl_out' => 'Dinas Luar (Kembali)',
            ],
            'statusOptions' => [
                'on_time' => 'Tepat waktu',
                'late' => 'Terlambat',
                'early_out' => 'Pulang cepat',
            ],
        ]);
    }

    private function findRecord(int $id): EmployeeAttendanceRecord
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        $record = EmployeeAttendanceRecord::query()
            ->where('pin', $employee->attendancePin())
            ->find($id);

        abort_unless($record, 404);

        return $record;
    }
}
