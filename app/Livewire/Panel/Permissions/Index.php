<?php

namespace App\Livewire\Panel\Permissions;

use App\Livewire\Concerns\HasPerPage;

use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeePermission;
use App\Services\LeaveFormPdfService;
use App\Services\NotificationService;
use App\Support\EmployeeResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Izin & Cuti')]
class Index extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $permissionId = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    #[Url(except: '')]
    public string $trashed = '';

    /** @var array<int, int> */
    public array $selected = [];

    public ?int $selectedId = null;
    public string $action = '';
    public string $notes = '';
    public $approvalFile;

    public ?int $detailId = null;
    public bool $showDetail = false;

    public ?int $editingId = null;
    public bool $showEdit = false;
    /** @var array<string, mixed> */
    public array $editForm = [];

    public bool $showReport = false;
    /** @var array<string, mixed> */
    public array $reportForm = [];

    public function mount(): void
    {
        $this->trashed = in_array($this->trashed, ['with', 'only'], true) ? $this->trashed : '';
    }

    public function updated(string $property, mixed $value = null): void
    {
        if (in_array($property, ['status', 'permissionId', 'search', 'dateFrom', 'dateTo', 'trashed'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['status', 'permissionId', 'search', 'dateFrom', 'dateTo', 'trashed']);
        $this->perPage = '10';
        $this->resetPage();
    }

    public function openAction(int $id, string $action): void
    {
        $this->authorizeAction();

        if (! in_array($action, ['approved', 'rejected'], true)) {
            return;
        }

        abort_unless($this->findRecord($id, true), 404);

        $this->selectedId = $id;
        $this->action = $action;
        $this->notes = '';
        $this->approvalFile = null;
        $this->resetValidation();
    }

    public function closeAction(): void
    {
        $this->reset(['selectedId', 'action', 'notes', 'approvalFile']);
        $this->resetValidation();
    }

    public function confirmAction(): void
    {
        $this->authorizeAction();

        $this->validate([
            'notes' => $this->action === 'rejected' ? ['required', 'string', 'max:500'] : ['nullable', 'string', 'max:500'],
            'approvalFile' => $this->action === 'approved'
                ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']
                : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'notes.required' => 'Alasan penolakan wajib diisi.',
            'approvalFile.required' => 'Unggah form cuti yang sudah ditandatangani untuk menyetujui.',
        ]);

        $permission = $this->selectedId ? $this->findRecord($this->selectedId) : null;
        abort_unless($permission, 404);

        $ownEmployee = EmployeeResolver::for(Auth::user());

        if ($ownEmployee && (int) $ownEmployee->id === (int) $permission->employee_id) {
            session()->flash('error', 'Anda tidak dapat menyetujui atau menolak pengajuan sendiri.');

            return;
        }

        $signedPath = $this->approvalFile?->store('permissions/signed', 'local');
        $processed = null;

        DB::transaction(function () use ($permission, $signedPath, &$processed): void {
            $locked = EmployeePermission::query()
                ->whereKey($permission->id)
                ->where('approval_status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return;
            }

            $locked->update([
                'approval_status' => $this->action,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'approval_notes' => $this->notes ?: null,
                'signed_form_path' => $signedPath ?: $locked->signed_form_path,
            ]);

            $processed = $locked;
        });

        if (! $processed) {
            $this->closeAction();
            session()->flash('error', 'Pengajuan ini sudah diproses.');

            return;
        }

        $permission = $processed;

        app(NotificationService::class)->sendToEmployee(
            $permission->employee,
            'izin',
            $this->action === 'approved' ? 'Pengajuan izin disetujui' : 'Pengajuan izin ditolak',
            'Pengajuan '.($permission->permission?->name ?? 'izin').' periode '.
                ($permission->start_permission_date?->format('d M Y') ?? '-').' – '.
                ($permission->end_permission_date?->format('d M Y') ?? '-').' telah '.
                ($this->action === 'approved' ? 'disetujui.' : 'ditolak.').
                ($this->notes ? ' Catatan: '.$this->notes : ''),
            route('panel.user.permissions.index'),
            'calendar',
        );

        Cache::forget('permissions_panel_stats_'.now()->year);
        $this->closeAction();
        session()->flash('success', $this->action === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
        $this->resetPage();
    }

    public function cancelRequest(int $id): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        $permission = EmployeePermission::query()->find($id);

        abort_unless($employee && $permission && (int) $permission->employee_id === (int) $employee->id, 403);
        abort_unless($permission->approval_status === 'pending', 422);

        $permission->update([
            'approval_status' => 'cancelled',
            'approval_notes' => 'Dibatalkan oleh pemohon.',
        ]);

        Cache::forget('permissions_panel_stats_'.now()->year);
        session()->flash('success', 'Pengajuan berhasil dibatalkan.');
        $this->resetPage();
    }

    public function openReport(): void
    {
        $this->reportForm = [
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'permission_id' => $this->permissionId,
            'approval_status' => $this->status,
            'employee_id' => '',
        ];
        $this->showReport = true;
    }

    public function closeReport(): void
    {
        $this->reset('showReport');
    }

    public function openDetail(int $id): void
    {
        $permission = $this->findRecord($id, true);
        $employee = EmployeeResolver::for(Auth::user());

        abort_unless(
            $this->canManage() || ($employee && (int) $permission->employee_id === (int) $employee->id),
            403,
        );

        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->reset(['showDetail', 'detailId']);
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canUpdate(), 403);

        $permission = $this->findRecord($id, true);

        $this->editingId = $id;
        $this->editForm = [
            'employee_id' => $permission->employee_id,
            'permission_id' => $permission->permission_id,
            'start_permission_date' => $permission->start_permission_date?->format('Y-m-d'),
            'end_permission_date' => $permission->end_permission_date?->format('Y-m-d'),
            'permission_desc' => $permission->permission_desc,
            'approval_status' => $permission->approval_status,
            'approval_notes' => $permission->approval_notes,
        ];
        $this->resetValidation();
        $this->showEdit = true;
    }

    public function closeEdit(): void
    {
        $this->reset(['showEdit', 'editingId', 'editForm']);
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        abort_unless($this->canUpdate(), 403);

        $this->validate([
            'editForm.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'editForm.permission_id' => ['required', 'integer', 'exists:master_employee_permissions,id'],
            'editForm.start_permission_date' => ['required', 'date'],
            'editForm.end_permission_date' => ['required', 'date', 'after_or_equal:editForm.start_permission_date'],
            'editForm.permission_desc' => ['required', 'string', 'max:1000'],
            'editForm.approval_status' => ['required', 'in:pending,approved,rejected,cancelled'],
            'editForm.approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $permission = $this->findRecord((int) $this->editingId, true);

        $overlap = EmployeePermission::query()
            ->where('employee_id', $this->editForm['employee_id'])
            ->whereKeyNot($permission->id)
            ->where('approval_status', '!=', 'rejected')
            ->where(function ($query): void {
                $query->whereBetween('start_permission_date', [$this->editForm['start_permission_date'], $this->editForm['end_permission_date']])
                    ->orWhereBetween('end_permission_date', [$this->editForm['start_permission_date'], $this->editForm['end_permission_date']])
                    ->orWhere(fn ($query) => $query->where('start_permission_date', '<=', $this->editForm['start_permission_date'])->where('end_permission_date', '>=', $this->editForm['end_permission_date']));
            })
            ->exists();

        if ($overlap) {
            $this->addError('editForm.end_permission_date', 'Pegawai sudah memiliki pengajuan izin/cuti pada rentang tanggal tersebut.');

            return;
        }

        $status = $this->editForm['approval_status'];

        $permission->update([
            'employee_id' => $this->editForm['employee_id'],
            'permission_id' => $this->editForm['permission_id'],
            'start_permission_date' => $this->editForm['start_permission_date'],
            'end_permission_date' => $this->editForm['end_permission_date'],
            'permission_desc' => $this->editForm['permission_desc'],
            'approval_status' => $status,
            'approval_notes' => $this->editForm['approval_notes'] ?: null,
            'approved_by' => in_array($status, ['approved', 'rejected'], true) ? ($permission->approved_by ?: Auth::id()) : null,
            'approved_at' => in_array($status, ['approved', 'rejected'], true) ? ($permission->approved_at ?: now()) : null,
        ]);

        Cache::forget('permissions_panel_stats_'.now()->year);
        $this->closeEdit();
        $this->resetPage();
        session()->flash('success', 'Pengajuan izin/cuti berhasil diperbarui.');
    }

    public function deleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id, true)->delete();
        Cache::forget('permissions_panel_stats_'.now()->year);
        session()->flash('success', 'Pengajuan izin/cuti dihapus.');
    }

    public function restoreRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id, true)->restore();
        session()->flash('success', 'Pengajuan izin/cuti dipulihkan.');
    }

    public function forceDeleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $this->findRecord($id, true)->forceDelete();
        Cache::forget('permissions_panel_stats_'.now()->year);
        session()->flash('success', 'Pengajuan izin/cuti dihapus permanen.');
    }

    public function bulkDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            EmployeePermission::query()->whereIn('id', $this->selected)->delete();
            $this->selected = [];
            Cache::forget('permissions_panel_stats_'.now()->year);
            session()->flash('success', 'Pengajuan terpilih dihapus.');
        }
    }

    public function bulkRestore(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            EmployeePermission::withTrashed()->whereIn('id', $this->selected)->restore();
            $this->selected = [];
            session()->flash('success', 'Pengajuan terpilih dipulihkan.');
        }
    }

    public function bulkForceDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            EmployeePermission::withTrashed()->whereIn('id', $this->selected)->forceDelete();
            $this->selected = [];
            Cache::forget('permissions_panel_stats_'.now()->year);
            session()->flash('success', 'Pengajuan terpilih dihapus permanen.');
        }
    }

    public function downloadForm(int $id)
    {
        $permission = EmployeePermission::query()->with(['employee', 'permission', 'approver'])->find($id);
        abort_unless($permission, 404);

        $employee = EmployeeResolver::for(Auth::user());
        $allowed = $this->canManage() || ($employee && (int) $permission->employee_id === (int) $employee->id);
        abort_unless($allowed, 404);

        $pdf = app(LeaveFormPdfService::class)->generateLeaveForm($permission);
        $filename = 'Form_Cuti_'.($permission->employee?->name ?? 'Pegawai').'.pdf';

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function render(): View
    {
        $employee = EmployeeResolver::for(Auth::user());
        $canManage = $this->canManage();

        $query = EmployeePermission::query()
            ->with(['employee:id,name,nippam', 'permission:id,name', 'approver:id,name'])
            ->when($this->trashed === 'with', fn (Builder $query) => $query->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $query) => $query->onlyTrashed())
            ->when(! $canManage, function (Builder $query) use ($employee): void {
                $employee ? $query->where('employee_id', $employee->id) : $query->whereRaw('1 = 0');
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('approval_status', $this->status))
            ->when($this->permissionId !== '', fn (Builder $query) => $query->where('permission_id', $this->permissionId))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('start_permission_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('end_permission_date', '<=', $this->dateTo))
            ->when($canManage && $this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->whereHas('employee', fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('nippam', 'like', $term));
            })
            ->latest();

        return view('livewire.panel.permissions.index', [
            'permissions' => $query->paginate($this->perPageCount()),
            'employee' => $employee,
            'canManage' => $canManage,
            'canApprove' => $this->canApprove(),
            'canUpdate' => $this->canUpdate(),
            'canDelete' => $this->canDelete(),
            'stats' => $this->stats(),
            'detail' => $this->detailId !== null ? $this->findRecord($this->detailId, true) : null,
            'permissionTypes' => MasterEmployeePermission::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'reportPermissionTypes' => MasterEmployeePermission::query()->orderBy('name')->pluck('name', 'id'),
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * @return array<int, array{label: string, value: string, hint: string, icon: string}>
     */
    private function stats(): array
    {
        return Cache::remember('permissions_panel_stats_'.now()->year, now()->addMinutes(5), function (): array {
            $year = now()->year;
            $month = now()->month;

            return [
                ['label' => 'Pengajuan Bulan Ini', 'value' => EmployeePermission::query()->whereMonth('start_permission_date', $month)->whereYear('start_permission_date', $year)->count().' Data', 'hint' => 'Total semua pengajuan bulan ini', 'icon' => 'calendar'],
                ['label' => 'Menunggu', 'value' => EmployeePermission::query()->where('approval_status', 'pending')->count().' Data', 'hint' => 'Perlu diproses', 'icon' => 'clock'],
                ['label' => 'Disetujui', 'value' => EmployeePermission::query()->where('approval_status', 'approved')->whereYear('start_permission_date', $year)->count().' Data', 'hint' => 'Tahun ini', 'icon' => 'check'],
                ['label' => 'Ditolak', 'value' => EmployeePermission::query()->where('approval_status', 'rejected')->whereYear('start_permission_date', $year)->count().' Data', 'hint' => 'Tahun ini', 'icon' => 'x'],
            ];
        });
    }

    private function authorizeAction(): void
    {
        abort_unless($this->canApprove(), 403);
    }

    private function canManage(): bool
    {
        $user = Auth::user();

        return $user->hasRole('superadmin')
            || $user->hasAnyPermission(['view_any_employee_permission', 'view_employee_permission']);
    }

    private function canApprove(): bool
    {
        $user = Auth::user();

        return $user->hasRole('superadmin') || $user->hasPermissionTo('update_employee_permission');
    }

    private function canUpdate(): bool
    {
        $user = Auth::user();

        return $user->hasRole('superadmin') || $user->hasPermissionTo('update_employee_permission');
    }

    private function canDelete(): bool
    {
        $user = Auth::user();

        return $user->hasRole('superadmin') || $user->hasPermissionTo('delete_employee_permission');
    }

    private function findRecord(int $id, bool $withTrashed = false): EmployeePermission
    {
        $query = EmployeePermission::query()->with(['employee:id,name,nippam', 'permission:id,name', 'approver:id,name']);

        if ($withTrashed) {
            $query->withTrashed();
        }

        $record = $query->find($id);
        abort_unless($record, 404);

        return $record;
    }
}
