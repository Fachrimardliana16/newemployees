<?php

namespace App\Livewire\Panel\Permissions;

use App\Livewire\Concerns\HasPerPage;
use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeePermission;
use App\Services\LeaveFormPdfService;
use App\Services\NotificationService;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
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
    use HasPerPage;
    use WithFileUploads;
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $selectedId = null;

    public string $action = '';

    public string $notes = '';

    public $approvalFile;

    public ?int $viewingId = null;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $editForm = [];

    public $editScanDoc;

    public bool $showReport = false;

    /** @var array<string, string> */
    public array $reportForm = [
        'date_from' => '',
        'date_to' => '',
        'permission_id' => '',
        'approval_status' => '',
        'employee_id' => '',
    ];

    public function openReport(): void
    {
        abort_unless($this->canManage(), 403);
        $this->showReport = true;
    }

    public function closeReport(): void
    {
        $this->showReport = false;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openAction(int $id, string $action): void
    {
        $this->authorizeAction();

        if (! in_array($action, ['approved', 'rejected'], true)) {
            return;
        }

        abort_unless($this->findRecord($id), 404);

        $this->selectedId = $id;
        $this->action = $action;
        $this->notes = '';
        $this->approvalFile = null;
    }

    public function closeAction(): void
    {
        $this->reset(['selectedId', 'action', 'notes', 'approvalFile']);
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

        $signedPath = $this->approvalFile ? PanelFiles::storeOptimized($this->approvalFile, 'permissions/signed', 'local', 1600, 80) : null;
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

        $this->closeAction();
        session()->flash('success', $this->action === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
        $this->resetPage();
    }

    public function openView(int $id): void
    {
        $permission = EmployeePermission::query()
            ->with(['employee:id,name,nippam', 'permission:id,name', 'approver:id,name'])
            ->find($id);
        abort_unless($permission, 404);

        $employee = EmployeeResolver::for(Auth::user());
        $allowed = $this->canManage() || ($employee && (int) $permission->employee_id === (int) $employee->id);
        abort_unless($allowed, 404);

        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function openEdit(int $id): void
    {
        $permission = $this->findEditablePending($id);

        $this->editingId = $permission->id;
        $this->editForm = [
            'permission_id' => (string) $permission->permission_id,
            'start_permission_date' => $permission->start_permission_date?->format('Y-m-d') ?? '',
            'end_permission_date' => $permission->end_permission_date?->format('Y-m-d') ?? '',
            'permission_desc' => (string) ($permission->permission_desc ?? ''),
        ];
        $this->editScanDoc = null;
        $this->resetValidation();
    }

    public function closeEdit(): void
    {
        $this->reset(['editingId', 'editForm', 'editScanDoc']);
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        abort_unless($this->editingId !== null, 404);
        $permission = $this->findEditablePending($this->editingId);

        $this->validate([
            'editForm.permission_id' => ['required', 'integer', 'exists:master_employee_permissions,id'],
            'editForm.start_permission_date' => ['required', 'date'],
            'editForm.end_permission_date' => ['required', 'date', 'after_or_equal:editForm.start_permission_date'],
            'editForm.permission_desc' => ['required', 'string', 'max:1000'],
            'editScanDoc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'editForm.permission_id.required' => 'Jenis izin/cuti wajib dipilih.',
            'editForm.start_permission_date.required' => 'Tanggal mulai wajib diisi.',
            'editForm.end_permission_date.required' => 'Tanggal selesai wajib diisi.',
            'editForm.end_permission_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'editForm.permission_desc.required' => 'Alasan wajib diisi.',
        ]);

        $start = (string) $this->editForm['start_permission_date'];
        $end = (string) $this->editForm['end_permission_date'];

        $overlap = EmployeePermission::query()
            ->where('employee_id', $permission->employee_id)
            ->where('id', '!=', $permission->id)
            ->where('approval_status', '!=', 'rejected')
            ->where(function (Builder $query) use ($start, $end): void {
                $query->whereBetween('start_permission_date', [$start, $end])
                    ->orWhereBetween('end_permission_date', [$start, $end])
                    ->orWhere(fn (Builder $q) => $q->where('start_permission_date', '<=', $start)->where('end_permission_date', '>=', $end));
            })
            ->exists();

        if ($overlap) {
            $this->addError('editForm.end_permission_date', 'Pegawai sudah memiliki pengajuan izin/cuti pada rentang tanggal tersebut.');

            return;
        }

        $permissionType = MasterEmployeePermission::query()->find((int) $this->editForm['permission_id']);
        $days = Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
        $typeName = mb_strtolower((string) $permissionType?->name);

        if (str_contains($typeName, 'sakit') && $days > 2 && ! $this->editScanDoc && ! $permission->scan_doc) {
            $this->addError('editScanDoc', 'Izin sakit lebih dari 2 hari wajib dilampirkan surat dokter.');

            return;
        }

        $oldPath = $permission->scan_doc;
        $newPath = $this->editScanDoc ? PanelFiles::storeOptimized($this->editScanDoc, 'permissions', 'local', 1600, 80) : null;

        $permission->update([
            'permission_id' => (int) $this->editForm['permission_id'],
            'start_permission_date' => $start,
            'end_permission_date' => $end,
            'permission_desc' => trim((string) $this->editForm['permission_desc']),
            'scan_doc' => $newPath ?: $permission->scan_doc,
        ]);

        if ($newPath && $oldPath && $oldPath !== $newPath) {
            PanelFiles::delete($oldPath);
        }

        $this->closeEdit();
        session()->flash('success', 'Pengajuan izin/cuti berhasil diperbarui.');
    }

    public function cancelRequest(int $id): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        $permission = EmployeePermission::query()->find($id);

        abort_unless($employee && $permission && (int) $permission->employee_id === (int) $employee->id, 403);
        abort_unless($permission->approval_status === 'pending', 422);

        $permission->update([
            'approval_notes' => 'Dibatalkan oleh pemohon.',
        ]);
        $permission->delete();

        session()->flash('success', 'Pengajuan berhasil dibatalkan.');
        $this->resetPage();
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

    private function authorizeAction(): void
    {
        abort_unless($this->canApprove(), 403);
    }

    private function canManage(): bool
    {
        return PanelContext::allows(Auth::user(), 'view_any_employee_permission', 'view_employee_permission');
    }

    private function canApprove(): bool
    {
        return PanelContext::allows(Auth::user(), 'update_employee_permission');
    }

    private function findRecord(int $id): ?EmployeePermission
    {
        return EmployeePermission::query()->where('approval_status', 'pending')->find($id);
    }

    private function findEditablePending(int $id): EmployeePermission
    {
        $permission = EmployeePermission::query()->find($id);
        abort_unless($permission, 404);
        abort_unless($permission->approval_status === 'pending', 422);

        $employee = EmployeeResolver::for(Auth::user());
        $allowed = $this->canApprove() || ($employee && (int) $permission->employee_id === (int) $employee->id);
        abort_unless($allowed, 403);

        return $permission;
    }

    public function render(): View
    {
        $user = Auth::user();
        $employee = EmployeeResolver::for($user);
        $canManage = $this->canManage();
        $canApprove = $this->canApprove();

        $query = EmployeePermission::query()
            ->with(['employee:id,name', 'permission:id,name', 'approver:id,name'])
            ->when(! $canManage, function (Builder $query) use ($employee): void {
                $employee ? $query->where('employee_id', $employee->id) : $query->whereRaw('1 = 0');
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('approval_status', $this->status))
            ->when($canManage && $this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->whereHas('employee', fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('nippam', 'like', $term));
            })
            ->latest();

        $viewing = $this->viewingId !== null
            ? EmployeePermission::query()->with(['employee:id,name,nippam', 'permission:id,name', 'approver:id,name'])->find($this->viewingId)
            : null;

        return view('livewire.panel.permissions.index', [
            'permissions' => $query->paginate($this->perPageCount()),
            'employee' => $employee,
            'canManage' => $canManage,
            'canApprove' => $canApprove,
            'viewing' => $viewing,
            'permissionTypes' => MasterEmployeePermission::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'reportPermissionTypes' => MasterEmployeePermission::query()->orderBy('name')->pluck('name', 'id')->all(),
            'employees' => $canManage ? Employee::query()->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }
}
