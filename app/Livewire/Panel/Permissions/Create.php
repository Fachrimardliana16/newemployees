<?php

namespace App\Livewire\Panel\Permissions;

use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeePermission;
use App\Services\NotificationService;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use App\Support\UploadLimiter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
#[Title('Ajukan Izin')]
class Create extends Component
{
    use WithFileUploads;

    public string $employee_id = '';

    public string $permission_id = '';

    public string $start_permission_date = '';

    public string $end_permission_date = '';

    public string $permission_desc = '';

    public $scan_doc;

    public function mount(): void
    {
        $user = Auth::user();
        $employee = EmployeeResolver::for($user);

        abort_unless($employee || $this->canManage(), 403);

        if (! $this->canManage() && $employee) {
            $this->employee_id = (string) $employee->id;
        }
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'permission_id' => ['required', 'exists:master_employee_permissions,id'],
            'start_permission_date' => ['required', 'date'],
            'end_permission_date' => ['required', 'date', 'after_or_equal:start_permission_date'],
            'permission_desc' => ['required', 'string', 'max:1000'],
            'scan_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Pegawai wajib dipilih.',
            'permission_id.required' => 'Jenis izin wajib dipilih.',
            'start_permission_date.required' => 'Tanggal mulai wajib diisi.',
            'end_permission_date.required' => 'Tanggal selesai wajib diisi.',
            'end_permission_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'permission_desc.required' => 'Alasan/keterangan wajib diisi.',
            'scan_doc.mimes' => 'Dokumen harus PDF, JPG, atau PNG.',
            'scan_doc.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }

    private function hasOverlap(): bool
    {
        $start = $this->start_permission_date;
        $end = $this->end_permission_date;

        return EmployeePermission::query()
            ->where('employee_id', $this->employee_id)
            ->whereNotIn('approval_status', ['rejected', 'cancelled'])
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('start_permission_date', [$start, $end])
                    ->orWhereBetween('end_permission_date', [$start, $end])
                    ->orWhere(fn ($query) => $query->where('start_permission_date', '<=', $start)->where('end_permission_date', '>=', $end));
            })
            ->exists();
    }

    public function save()
    {
        $this->authorizeEmployeeSelection();

        if ($this->scan_doc && ! UploadLimiter::allow('permission-scan')) {
            $this->addError('scan_doc', 'Terlalu banyak upload dokumen. Coba lagi nanti.');

            return null;
        }

        $this->validate();

        if ($this->hasOverlap()) {
            $this->addError('end_permission_date', 'Pegawai sudah memiliki pengajuan izin/cuti pada rentang tanggal tersebut.');

            return null;
        }

        $employee = Employee::query()->find((int) $this->employee_id);
        $permissionType = MasterEmployeePermission::query()->find((int) $this->permission_id);
        $days = Carbon::parse($this->start_permission_date)->diffInDays(Carbon::parse($this->end_permission_date)) + 1;
        $typeName = mb_strtolower((string) $permissionType?->name);
        $isLeave = str_contains($typeName, 'cuti') || str_contains($typeName, 'leave');

        if ($isLeave && $employee && $days > $employee->remaining_leave_balance) {
            $this->addError('end_permission_date', 'Durasi pengajuan melebihi sisa cuti Anda ('.$employee->remaining_leave_balance.' hari).');

            return null;
        }

        if (str_contains($typeName, 'sakit') && $days > 2 && ! $this->scan_doc) {
            $this->addError('scan_doc', 'Izin sakit lebih dari 2 hari wajib dilampirkan surat dokter.');

            return null;
        }

        $path = $this->scan_doc ? PanelFiles::storeOptimized($this->scan_doc, 'permissions', 'local', 1600, 80) : null;

        $permission = EmployeePermission::create([
            'employee_id' => $this->employee_id,
            'permission_id' => $this->permission_id,
            'start_permission_date' => $this->start_permission_date,
            'end_permission_date' => $this->end_permission_date,
            'permission_desc' => $this->permission_desc,
            'scan_doc' => $path,
            'approval_status' => 'pending',
            'users_id' => Auth::id(),
        ]);

        app(NotificationService::class)->sendToStaff(
            'izin',
            'Pengajuan izin baru',
            ($permission->employee?->name ?? 'Pegawai').' mengajukan '.
                ($permission->permission?->name ?? 'izin').' untuk periode '.
                $this->start_permission_date.' – '.$this->end_permission_date.'.',
            route('panel.employee.permissions.index'),
            Auth::id(),
            'calendar',
        );

        session()->flash('success', 'Pengajuan izin/cuti berhasil dikirim dan menunggu persetujuan.');

        return $this->redirectRoute(PanelContext::routeName('permissions.index'), navigate: false);
    }

    private function canManage(): bool
    {
        return PanelContext::allows(Auth::user(), 'create_employee_permission');
    }

    private function authorizeEmployeeSelection(): void
    {
        if ($this->canManage()) {
            return;
        }

        $ownId = EmployeeResolver::for(Auth::user())?->id;
        abort_unless($ownId && (int) $this->employee_id === $ownId, 403);
    }

    public function render()
    {
        $canManage = $this->canManage();

        $employees = collect();

        if ($canManage) {
            $employees = Employee::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get();

            if ($this->employee_id !== '' && ! $employees->contains('id', (int) $this->employee_id)) {
                $selected = Employee::query()->select(['id', 'name'])->find($this->employee_id);

                if ($selected) {
                    $employees->prepend($selected);
                }
            }
        }

        $selectedEmployee = $this->employee_id !== ''
            ? Employee::query()->find((int) $this->employee_id)
            : ($canManage ? null : EmployeeResolver::for(Auth::user()));

        return view('livewire.panel.permissions.create', [
            'permissionTypes' => MasterEmployeePermission::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'employees' => $employees,
            'canManage' => $canManage,
            'remainingLeave' => $selectedEmployee?->remaining_leave_balance,
        ]);
    }
}
