<?php

namespace App\Livewire\Panel\Attendance;

use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeePermission;
use App\Models\MasterOfficeLocation;
use App\Support\PanelContext;
use App\Support\UploadLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Absensi')]
class Index extends Component
{
    use WithFileUploads;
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

    #[Url(except: '')]
    public string $radius = '';

    #[Url(except: '')]
    public string $trashed = '';

    #[Url(except: 10)]
    public int $perPage = 10;

    /** @var array<int, int> */
    public array $selected = [];

    public bool $showDetail = false;
    public ?int $detailId = null;

    public bool $showManual = false;
    /** @var array<string, mixed> */
    public array $manualForm = [];
    public $manualPhoto;

    public bool $showReport = false;
    /** @var array<string, mixed> */
    public array $reportForm = [];

    public bool $showSummary = false;
    /** @var array<string, mixed> */
    public array $summaryForm = [];

    public string $activeFrom = '';
    public string $activeTo = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $this->startDate = $this->startDate ?: now()->startOfMonth()->toDateString();
        $this->endDate = $this->endDate ?: now()->toDateString();
        $this->activeFrom = $this->activeFrom ?: now()->toDateString();
        $this->activeTo = $this->activeTo ?: now()->toDateString();
        $this->perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;
        $this->trashed = in_array($this->trashed, ['with', 'only'], true) ? $this->trashed : '';
        $this->resetReportForms();
    }

    public function updated(string $property, mixed $value = null): void
    {
        if (in_array($property, ['startDate', 'endDate', 'search', 'state', 'status', 'radius', 'trashed', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'state', 'status', 'radius', 'trashed']);
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->perPage = 10;
        $this->resetPage();
    }

    public function openDetail(int $id): void
    {
        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->reset(['showDetail', 'detailId']);
    }

    public function openManual(): void
    {
        abort_unless($this->canCreate(), 403);

        $this->manualForm = [
            'employee_id' => '',
            'state' => 'in',
            'attendance_time' => now()->format('Y-m-d\TH:i'),
            'attendance_status' => 'on_time',
            'office_location_id' => '',
            'verification' => '',
        ];
        $this->manualPhoto = null;
        $this->resetValidation();
        $this->showManual = true;
    }

    public function closeManual(): void
    {
        $this->reset('showManual', 'manualForm', 'manualPhoto');
        $this->resetValidation();
    }

    public function saveManual(): void
    {
        abort_unless($this->canCreate(), 403);

        $this->validate([
            'manualForm.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'manualForm.state' => ['required', 'in:in,out,dl_in,dl_out,ot_in,ot_out'],
            'manualForm.attendance_time' => ['required', 'date'],
            'manualForm.attendance_status' => ['required', 'in:on_time,late,early'],
            'manualForm.office_location_id' => ['nullable', 'integer', 'exists:master_office_locations,id'],
            'manualForm.verification' => ['required', 'string', 'max:1000'],
            'manualPhoto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
        ], [], [
            'manualForm.employee_id' => 'pegawai',
            'manualForm.state' => 'status kehadiran',
            'manualForm.attendance_time' => 'waktu kehadiran',
            'manualForm.attendance_status' => 'ketepatan waktu',
            'manualForm.office_location_id' => 'lokasi kantor',
            'manualForm.verification' => 'catatan/alasan',
            'manualPhoto' => 'foto bukti',
        ]);

        if ($this->manualPhoto && ! UploadLimiter::allow('attendance-manual')) {
            $this->addError('manualPhoto', 'Terlalu banyak upload. Coba lagi nanti.');

            return;
        }

        $employee = Employee::query()->find((int) $this->manualForm['employee_id']);
        abort_unless($employee, 404);

        $photoPath = $this->manualPhoto?->store('attendance/manual_bypass', 'public');
        $isIn = in_array($this->manualForm['state'], ['in', 'check_in', 'ot_in', 'dl_in'], true);

        EmployeeAttendanceRecord::create([
            'pin' => $employee->pin ?: $employee->id,
            'employee_name' => $employee->name,
            'attendance_time' => $this->manualForm['attendance_time'],
            'state' => $this->manualForm['state'],
            'attendance_status' => $this->manualForm['attendance_status'],
            'verification' => $this->manualForm['verification'],
            'device' => 'Bypass Admin',
            'office_location_id' => $this->manualForm['office_location_id'] ?: null,
            'is_within_radius' => true,
            'picture' => $photoPath,
            'photo_checkin' => $isIn ? $photoPath : null,
            'photo_checkout' => $isIn ? null : $photoPath,
            'source' => 'manual',
            'users_id' => Auth::id(),
        ]);

        Cache::forget('attendance_panel_stats_'.now()->toDateString());
        $this->closeManual();
        $this->resetPage();
        session()->flash('success', 'Kehadiran manual berhasil disimpan.');
    }

    public function syncNames(): void
    {
        abort_unless($this->canUpdate(), 403);

        $updated = 0;

        Employee::query()
            ->whereNotNull('pin')
            ->select(['id', 'name', 'pin'])
            ->chunkById(200, function ($employees) use (&$updated): void {
                foreach ($employees as $employee) {
                    $updated += EmployeeAttendanceRecord::query()
                        ->where('pin', $employee->pin)
                        ->where(function (Builder $query): void {
                            $query->where('employee_name', 'like', 'Unknown%')
                                ->orWhereNull('employee_name')
                                ->orWhere('employee_name', '');
                        })
                        ->update(['employee_name' => $employee->name]);
                }
            });

        session()->flash(
            'success',
            $updated > 0
                ? 'Berhasil memperbarui '.$updated.' catatan dengan nama pegawai terbaru.'
                : 'Tidak ada catatan "Unknown" yang perlu diperbarui.',
        );
    }

    public function deleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id)->delete();
        Cache::forget('attendance_panel_stats_'.now()->toDateString());
        session()->flash('success', 'Catatan kehadiran dihapus.');
    }

    public function restoreRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id)->restore();
        session()->flash('success', 'Catatan kehadiran dipulihkan.');
    }

    public function forceDeleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id)->forceDelete();
        Cache::forget('attendance_panel_stats_'.now()->toDateString());
        session()->flash('success', 'Catatan kehadiran dihapus permanen.');
    }

    public function bulkDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected === []) {
            return;
        }

        EmployeeAttendanceRecord::query()->whereIn('id', $this->selected)->delete();
        $this->selected = [];
        Cache::forget('attendance_panel_stats_'.now()->toDateString());
        session()->flash('success', 'Catatan terpilih dihapus.');
    }

    public function bulkRestore(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected === []) {
            return;
        }

        EmployeeAttendanceRecord::withTrashed()->whereIn('id', $this->selected)->restore();
        $this->selected = [];
        session()->flash('success', 'Catatan terpilih dipulihkan.');
    }

    public function bulkForceDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected === []) {
            return;
        }

        EmployeeAttendanceRecord::withTrashed()->whereIn('id', $this->selected)->forceDelete();
        $this->selected = [];
        Cache::forget('attendance_panel_stats_'.now()->toDateString());
        session()->flash('success', 'Catatan terpilih dihapus permanen.');
    }

    public function openReport(): void
    {
        $this->resetReportForms();
        $this->showReport = true;
    }

    public function closeReport(): void
    {
        $this->showReport = false;
    }

    public function openSummary(): void
    {
        $this->resetReportForms();
        $this->showSummary = true;
    }

    public function closeSummary(): void
    {
        $this->showSummary = false;
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee_attendance_record'), 403);

        $query = $this->filteredQuery();
        $totalInRange = (clone $query)->count();
        $uniqueEmployees = (clone $query)->distinct('pin')->count('pin');
        $records = $query->latest('attendance_time')->paginate($this->perPage);

        return view('livewire.panel.attendance.index', [
            'records' => $records,
            'totalInRange' => $totalInRange,
            'uniqueEmployees' => $uniqueEmployees,
            'stats' => $this->stats(),
            'activePermissions' => $this->activePermissions(),
            'activePermissionCount' => $this->activePermissionCount(),
            'detail' => $this->detailId !== null
                ? EmployeeAttendanceRecord::withTrashed()->with('officeLocation')->find($this->detailId)
                : null,
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
            'officeLocations' => MasterOfficeLocation::query()->orderBy('name')->pluck('name', 'id'),
            'canCreate' => $this->canCreate(),
            'canUpdate' => $this->canUpdate(),
            'canDelete' => $this->canDelete(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        $start = $this->startDate.' 00:00:00';
        $end = $this->endDate.' 23:59:59';

        return EmployeeAttendanceRecord::query()
            ->with('officeLocation:id,name')
            ->when($this->trashed === 'with', fn (Builder $query) => $query->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $query) => $query->onlyTrashed())
            ->where('attendance_time', '>=', $start)
            ->where('attendance_time', '<=', $end)
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(fn (Builder $query) => $query->where('employee_name', 'like', $term)->orWhere('pin', 'like', $term));
            })
            ->when($this->state !== '', fn (Builder $query) => $query->where('state', $this->state))
            ->when($this->status !== '', fn (Builder $query) => $query->where('attendance_status', $this->status))
            ->when($this->radius !== '', fn (Builder $query) => $query->where('is_within_radius', $this->radius === '1'));
    }

    /**
     * @return array<int, array{label: string, value: int, hint: string, icon: string}>
     */
    private function stats(): array
    {
        return Cache::remember('attendance_panel_stats_'.now()->toDateString(), now()->addMinutes(5), function (): array {
            $today = now()->toDateString();

            $present = EmployeeAttendanceRecord::query()
                ->whereDate('attendance_time', $today)
                ->whereIn('state', ['check_in', 'in'])
                ->distinct('pin')
                ->count('pin');

            $total = Employee::query()->count();

            $leave = EmployeePermission::query()
                ->where('approval_status', 'approved')
                ->whereDate('start_permission_date', '<=', $today)
                ->whereDate('end_permission_date', '>=', $today)
                ->distinct('employee_id')
                ->count('employee_id');

            $holiday = AttendanceSpecialSchedule::query()
                ->whereDate('date', $today)
                ->where('is_working', false)
                ->whereIn('type', ['libur_nasional', 'cuti_bersama'])
                ->distinct('employee_id')
                ->count('employee_id');

            $late = EmployeeAttendanceRecord::query()
                ->whereDate('attendance_time', $today)
                ->where('attendance_status', 'late')
                ->count();

            return [
                ['label' => 'Pegawai Hadir', 'value' => $present, 'hint' => 'Total masuk hari ini', 'icon' => 'users'],
                ['label' => 'Izin & Cuti', 'value' => $leave, 'hint' => 'Izin resmi hari ini', 'icon' => 'calendar'],
                ['label' => 'Libur / Cuti Bersama', 'value' => $holiday, 'hint' => 'Tidak wajib masuk', 'icon' => 'calendar'],
                ['label' => 'Belum Absen', 'value' => max(0, $total - $present - $leave - $holiday), 'hint' => 'Tanpa keterangan', 'icon' => 'user-minus'],
                ['label' => 'Terlambat', 'value' => $late, 'hint' => 'Melewati jam masuk', 'icon' => 'clock'],
            ];
        });
    }

    private function activePermissions()
    {
        return EmployeePermission::query()
            ->with(['employee:id,name', 'permission:id,name'])
            ->where('approval_status', 'approved')
            ->whereDate('start_permission_date', '<=', $this->activeTo ?: now()->toDateString())
            ->whereDate('end_permission_date', '>=', $this->activeFrom ?: now()->toDateString())
            ->orderBy('start_permission_date')
            ->limit(20)
            ->get(['id', 'employee_id', 'permission_id', 'start_permission_date', 'end_permission_date', 'permission_desc']);
    }

    private function activePermissionCount(): int
    {
        return EmployeePermission::query()
            ->where('approval_status', 'approved')
            ->whereDate('start_permission_date', '<=', $this->activeTo ?: now()->toDateString())
            ->whereDate('end_permission_date', '>=', $this->activeFrom ?: now()->toDateString())
            ->count();
    }

    private function resetReportForms(): void
    {
        $this->reportForm = [
            'from_date' => $this->startDate ?: now()->startOfMonth()->toDateString(),
            'to_date' => $this->endDate ?: now()->toDateString(),
            'employee_id' => '',
            'office_location_id' => '',
        ];

        $this->summaryForm = [
            'from_date' => $this->startDate ?: now()->startOfMonth()->toDateString(),
            'to_date' => $this->endDate ?: now()->toDateString(),
            'employee_id' => '',
        ];
    }

    private function findRecord(int $id): EmployeeAttendanceRecord
    {
        $record = EmployeeAttendanceRecord::withTrashed()->find($id);
        abort_unless($record, 404);

        return $record;
    }

    private function canCreate(): bool
    {
        return PanelContext::allows(Auth::user(), 'create_employee_attendance_record');
    }

    private function canUpdate(): bool
    {
        return PanelContext::allows(Auth::user(), 'update_employee_attendance_record');
    }

    private function canDelete(): bool
    {
        return PanelContext::allows(Auth::user(), 'delete_employee_attendance_record');
    }
}
