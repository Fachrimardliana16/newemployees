<?php

namespace App\Livewire\Panel\Attendance;

use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\MasterOfficeLocation;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Absensi')]
class Index extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use HasTableSort;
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

    public string $withinRadius = '';

    public string $officeLocationId = '';

    public string $trashed = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    public string $selectionMessage = '';

    public ?int $viewingId = null;

    public ?int $deletingId = null;

    public bool $showManualModal = false;

    /** @var array<string, mixed> */
    public array $manualForm = [];

    public $manualPhoto;

    public bool $showReportModal = false;

    public string $reportType = 'detail';

    public string $reportFrom = '';

    public string $reportTo = '';

    public string $reportEmployeeId = '';

    public string $reportOfficeLocationId = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $this->startDate = $this->startDate ?: now()->startOfMonth()->toDateString();
        $this->endDate = $this->endDate ?: now()->toDateString();
        $this->reportFrom = $this->startDate;
        $this->reportTo = $this->endDate;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['startDate', 'endDate', 'search', 'state', 'status', 'withinRadius', 'officeLocationId', 'trashed', 'perPage'], true)) {
            if ($property === 'trashed') {
                $this->clearSelection();
            }
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'state', 'status', 'withinRadius', 'officeLocationId', 'trashed']);
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->clearSelection();
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $this->selectedIds = $this->buildQuery()
            ->paginate($this->perPageCount())
            ->getCollection()
            ->map(fn (EmployeeAttendanceRecord $row): string => (string) $row->id)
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
        abort_unless($this->canDelete(), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $deleted = EmployeeAttendanceRecord::query()->whereIn('id', $ids)->delete();
        $this->selectedIds = [];
        $this->selectionMessage = "{$deleted} catatan kehadiran dipindahkan ke arsip.";
        $this->resetPage();
    }

    public function openManualModal(): void
    {
        abort_unless($this->canCreate(), 403);

        $this->manualForm = [
            'employee_id' => '',
            'state' => 'in',
            'attendance_time' => now()->format('Y-m-d\TH:i'),
            'attendance_status' => 'late',
            'office_location_id' => '',
            'verification' => '',
        ];
        $this->manualPhoto = null;
        $this->resetValidation();
        $this->showManualModal = true;
    }

    public function closeManualModal(): void
    {
        $this->reset(['showManualModal', 'manualForm', 'manualPhoto']);
        $this->resetValidation();
    }

    public function saveManualAttendance(): void
    {
        abort_unless($this->canCreate(), 403);

        $this->validate([
            'manualForm.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'manualForm.state' => ['required', 'in:in,out,dl_in,dl_out,ot_in,ot_out,check_in,check_out'],
            'manualForm.attendance_time' => ['required', 'date'],
            'manualForm.attendance_status' => ['required', 'in:on_time,late,early'],
            'manualForm.office_location_id' => ['nullable', 'integer', 'exists:master_office_locations,id'],
            'manualForm.verification' => ['required', 'string', 'max:1000'],
            'manualPhoto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'manualForm.employee_id.required' => 'Pegawai wajib dipilih.',
            'manualForm.verification.required' => 'Alasan bypass wajib diisi.',
            'manualPhoto.required' => 'Foto bukti kehadiran wajib diunggah.',
        ]);

        $employee = Employee::query()->findOrFail((int) $this->manualForm['employee_id']);
        $path = PanelFiles::storeOptimized($this->manualPhoto, 'attendance/manual_bypass', 'local', 1280, 80);
        $state = (string) $this->manualForm['state'];

        EmployeeAttendanceRecord::create([
            'pin' => $employee->pin ?: (string) $employee->id,
            'employee_name' => $employee->name,
            'attendance_time' => $this->manualForm['attendance_time'],
            'state' => $state,
            'attendance_status' => $this->manualForm['attendance_status'],
            'verification' => trim((string) $this->manualForm['verification']),
            'device' => 'Bypass Admin',
            'source' => 'manual',
            'office_location_id' => ! empty($this->manualForm['office_location_id']) ? (int) $this->manualForm['office_location_id'] : null,
            'is_within_radius' => true,
            'picture' => $path,
            'photo_checkin' => in_array($state, ['in', 'check_in', 'ot_in', 'dl_in'], true) ? $path : null,
            'photo_checkout' => in_array($state, ['out', 'check_out', 'ot_out', 'dl_out'], true) ? $path : null,
            'users_id' => Auth::id(),
        ]);

        $this->closeManualModal();
        $this->resetPage();
        session()->flash('success', 'Kehadiran manual berhasil disimpan.');
    }

    public function syncUnknownNames(): void
    {
        abort_unless($this->canCreate(), 403);

        $employees = Employee::query()->whereNotNull('pin')->pluck('name', 'pin');
        $totalUpdated = 0;

        foreach ($employees as $pin => $name) {
            $count = EmployeeAttendanceRecord::query()
                ->where('pin', $pin)
                ->where(function (Builder $query): void {
                    $query->where('employee_name', 'like', 'Unknown%')
                        ->orWhereNull('employee_name');
                })
                ->update(['employee_name' => $name]);
            $totalUpdated += $count;
        }

        session()->flash(
            'success',
            $totalUpdated > 0
                ? "Sinkronisasi berhasil: {$totalUpdated} data diperbarui dengan nama pegawai."
                : 'Semua data sudah sesuai atau tidak ada PIN yang cocok ditemukan.'
        );
    }

    public function openReportModal(string $type = 'detail'): void
    {
        $this->reportType = in_array($type, ['detail', 'summary'], true) ? $type : 'detail';
        $this->reportFrom = $this->startDate ?: now()->startOfMonth()->toDateString();
        $this->reportTo = $this->endDate ?: now()->toDateString();
        $this->reportEmployeeId = '';
        $this->reportOfficeLocationId = $this->officeLocationId;
        $this->showReportModal = true;
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
    }

    public function openView(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);
        EmployeeAttendanceRecord::withTrashed()->findOrFail($id);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        EmployeeAttendanceRecord::query()->findOrFail($id);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_unless($this->canDelete() && $this->deletingId !== null, 403);
        $record = EmployeeAttendanceRecord::query()->findOrFail($this->deletingId);
        $record->delete();
        $this->deletingId = null;
        $this->resetPage();
        session()->flash('success', 'Catatan kehadiran dipindahkan ke arsip.');
    }

    public function restore(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        $record = EmployeeAttendanceRecord::withTrashed()->findOrFail($id);
        $record->restore();
        session()->flash('success', 'Catatan kehadiran berhasil dipulihkan.');
    }

    public function forceDelete(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        $record = EmployeeAttendanceRecord::withTrashed()->findOrFail($id);
        $files = array_unique(array_filter([$record->picture, $record->photo_checkin, $record->photo_checkout]));
        $record->forceDelete();

        foreach ($files as $path) {
            PanelFiles::delete($path);
        }

        session()->flash('success', 'Catatan kehadiran dihapus permanen.');
    }

    private function canCreate(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'create_employee_attendance_record',
            'update_employee_attendance_record',
        );
    }

    private function canDelete(): bool
    {
        return PanelContext::allows(Auth::user(), 'delete_employee_attendance_record');
    }

    private function buildQuery(): Builder
    {
        $start = ($this->startDate ?: now()->startOfMonth()->toDateString()).' 00:00:00';
        $end = ($this->endDate ?: now()->toDateString()).' 23:59:59';

        return EmployeeAttendanceRecord::query()
            ->with('officeLocation:id,name')
            ->select([
                'id',
                'pin',
                'employee_name',
                'attendance_time',
                'state',
                'attendance_status',
                'location_address',
                'source',
                'office_location_id',
                'distance_from_office',
                'is_within_radius',
                'check_latitude',
                'check_longitude',
                'device',
                'verification',
                'picture',
                'photo_checkin',
                'photo_checkout',
                'deleted_at',
            ])
            ->when($this->trashed === 'with', fn (Builder $q) => $q->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->where('attendance_time', '>=', $start)
            ->where('attendance_time', '<=', $end)
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(fn (Builder $query) => $query->where('employee_name', 'like', $term)->orWhere('pin', 'like', $term));
            })
            ->when($this->state !== '', fn (Builder $query) => $query->where('state', $this->state))
            ->when($this->status !== '', fn (Builder $query) => $query->where('attendance_status', $this->status))
            ->when($this->officeLocationId !== '', fn (Builder $query) => $query->where('office_location_id', (int) $this->officeLocationId))
            ->when($this->withinRadius !== '', fn (Builder $query) => $query->where('is_within_radius', $this->withinRadius === '1'))
            ->when(
                $this->resolveSortField(),
                fn (Builder $query, string $field) => $query->orderBy($field, $this->normalizedSortDirection($this->defaultSortDirection($field))),
                fn (Builder $query) => $query->latest('attendance_time')
            );
    }

    protected function sortableColumns(): array
    {
        return ['employee_name', 'attendance_time', 'state', 'attendance_status'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return $field === 'attendance_time' ? 'desc' : 'asc';
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $query = $this->buildQuery();
        $viewing = $this->viewingId !== null
            ? EmployeeAttendanceRecord::withTrashed()->with('officeLocation:id,name')->find($this->viewingId)
            : null;
        $deleting = $this->deletingId !== null
            ? EmployeeAttendanceRecord::query()->find($this->deletingId)
            : null;

        return view('livewire.panel.attendance.index', [
            'records' => $query->paginate($this->perPageCount()),
            'totalInRange' => (clone $query)->count(),
            'uniqueEmployees' => (clone $query)->distinct('pin')->count('pin'),
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id')->all(),
            'officeLocations' => MasterOfficeLocation::query()->orderBy('name')->pluck('name', 'id')->all(),
            'canCreate' => $this->canCreate(),
            'canDelete' => $this->canDelete(),
            'viewing' => $viewing,
            'deleting' => $deleting,
        ]);
    }
}
