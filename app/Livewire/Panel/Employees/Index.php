<?php

namespace App\Livewire\Panel\Employees;

use App\Livewire\Concerns\HasTableSort;
use App\Models\AttendanceMachine;
use App\Services\AttendanceLogExportService;
use App\Services\EmployeeImportService;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
use App\Support\AppCache;
use App\Support\PanelContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Data Pegawai')]
class Index extends Component
{
    use HasTableSort;
    use WithFileUploads;
    use WithPagination;

    public const MAX_ALL_PER_PAGE = 500;

    public const ACCOUNT_PROVISION_CHUNK_SIZE = 15;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: '')]
    public string $position = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $completeness = '';

    #[Url(except: '15')]
    public string $perPage = '15';

    #[Url(as: 'arsip', except: '')]
    public bool $showArchived = false;

    public array $selectedEmployeeIds = [];

    public string $selectionMessage = '';

    public string $actionMessage = '';

    public string $actionError = '';

    public bool $showReportModal = false;

    public string $reportDepartment = '';

    public string $reportPosition = '';

    public string $reportStatus = '';

    public string $reportEducation = '';

    public string $reportGrade = '';

    public string $reportGender = '';

    public bool $showScheduleModal = false;

    public int $scheduleYear = 0;

    public bool $showAttendanceExportModal = false;

    public string $attendanceExportFrom = '';

    public string $attendanceExportTo = '';

    public string $attendanceExportMachineId = '';

    public int $pendingAccountProvisionCount = 0;

    public ?string $accountProvisionStatus = null;

    public int $accountProvisionTotal = 0;

    public int $accountProvisionProcessed = 0;

    public int $accountProvisionCreated = 0;

    public int $accountProvisionSkipped = 0;

    public int $accountProvisionFailed = 0;

    public string $accountProvisionMessage = '';

    public ?int $deletingEmployeeId = null;

    public string $deletingEmployeeName = '';

    public bool $showDeleteModal = false;

    public bool $deleteSelection = false;

    public $importFile;

    public bool $showImportModal = false;

    public bool $showImportPreview = false;

    public bool $showImportProgress = false;

    public string $importMessage = '';

    /** @var array<int, string> */
    public array $importErrors = [];

    /** @var array<int, string> */
    public array $importWarnings = [];

    /** @var array<string, int> */
    public array $importSummary = [];

    public ?string $importStatus = null;

    public int $importTotal = 0;

    public int $importProcessed = 0;

    public int $importCreated = 0;

    public int $importUpdated = 0;

    public string $importExecutionMessage = '';

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless(PanelContext::allows($user, 'view_any_employee'), 403);

        $this->scheduleYear = (int) now()->year;
        $this->attendanceExportFrom = now()->startOfMonth()->toDateString();
        $this->attendanceExportTo = now()->toDateString();

        $execution = EmployeeImportService::getEmployeeImportExecutionPayload((int) $user->id);
        $this->pendingAccountProvisionCount = (int) ($execution['pending_account_provision_count'] ?? 0);
        $this->accountProvisionStatus = $execution['account_provision_status'] ?? null;
        $this->syncAccountProvisionMetrics($execution);

        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)
            || in_array($this->accountProvisionStatus, ['queued', 'processing'], true)) {
            $this->showImportProgress = true;
            $this->refreshImportStatus();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartment(): void
    {
        $this->resetPage();
    }

    public function updatedPosition(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCompleteness(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, ['15', '25', '50', '100', 'all'], true)) {
            $this->perPage = '15';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'department', 'position', 'status', 'completeness']);
        $this->resetPage();
    }

    public function setStatusTab(string $statusId): void
    {
        $this->status = $statusId;
        $this->resetPage();
    }

    protected function sortableColumns(): array
    {
        return ['name', 'nippam', 'department', 'position', 'status'];
    }

    public function selectAllVisible(): void
    {
        $perPage = $this->perPage === 'all'
            ? self::MAX_ALL_PER_PAGE
            : max(1, min(self::MAX_ALL_PER_PAGE, (int) $this->perPage));

        $visibleIds = $this->filteredQuery()
            ->forPage($this->getPage(), $perPage)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->selectedEmployeeIds = array_values(array_unique(array_merge($this->selectedEmployeeIds, $visibleIds)));
        $this->selectionMessage = '';
    }

    public function openAttendanceExportModal(): void
    {
        abort_unless($this->canExportAttendanceLogs(), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pegawai untuk export data absensi.';

            return;
        }

        $this->selectionMessage = '';
        $this->attendanceExportFrom = $this->attendanceExportFrom ?: now()->startOfMonth()->toDateString();
        $this->attendanceExportTo = $this->attendanceExportTo ?: now()->toDateString();
        $this->showAttendanceExportModal = true;
    }

    public function closeAttendanceExportModal(): void
    {
        $this->showAttendanceExportModal = false;
    }

    public function exportSelectedAttendanceExcel()
    {
        abort_unless($this->canExportAttendanceLogs(), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pegawai untuk export data absensi.';
            $this->showAttendanceExportModal = false;

            return null;
        }

        $this->selectionMessage = '';

        return AttendanceLogExportService::exportExcel([
            'from_date' => $this->attendanceExportFrom,
            'to_date' => $this->attendanceExportTo,
            'employee_ids' => $ids,
            'attendance_machine_id' => $this->attendanceExportMachineId !== '' ? (int) $this->attendanceExportMachineId : null,
        ], 'Log_Absensi_Pegawai_Terpilih');
    }

    public function restoreSelected(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'restore_employee'), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pegawai arsip untuk dipulihkan.';

            return;
        }

        $employees = Employee::onlyTrashed()->whereIn('id', $ids)->get();
        foreach ($employees as $employee) {
            abort_unless(Auth::user()->can('restore', $employee), 403);
            $employee->restore();
        }

        AppCache::forgetEmployeeStats();
        $this->selectedEmployeeIds = [];
        $this->selectionMessage = '';
        $this->actionError = '';
        $this->actionMessage = number_format($employees->count(), 0, ',', '.').' pegawai berhasil dipulihkan.';
    }

    private function canExportAttendanceLogs(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'view_any_attendance_machine_log',
            'view_any_employee_attendance_record',
            'export_employee_data',
        );
    }

    public function clearSelection(): void
    {
        $this->selectedEmployeeIds = [];
        $this->selectionMessage = '';
    }

    public function exportSelected()
    {
        abort_unless(PanelContext::allows(Auth::user(), 'export_employee_data'), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));

        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pegawai untuk diekspor.';

            return null;
        }

        $this->selectionMessage = '';

        return EmployeeImportService::employeeExportCsvResponse($ids);
    }

    public function confirmDelete(int $employeeId): void
    {
        $employee = Employee::query()->findOrFail($employeeId);
        abort_unless(Auth::user()->can('delete', $employee), 403);

        $this->deletingEmployeeId = $employee->id;
        $this->deletingEmployeeName = $employee->name;
        $this->deleteSelection = false;
        $this->showDeleteModal = true;
    }

    public function confirmDeleteSelected(): void
    {
        $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));

        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pegawai terlebih dahulu.';

            return;
        }

        foreach (Employee::query()->whereIn('id', $ids)->get() as $employee) {
            abort_unless(Auth::user()->can('delete', $employee), 403);
        }

        $this->deleteSelection = true;
        $this->showDeleteModal = true;
    }

    public function openReportModal(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'report_employee_data'), 403);

        $this->reportDepartment = $this->department;
        $this->reportPosition = $this->position;
        $this->reportStatus = $this->status;
        $this->reportEducation = '';
        $this->reportGrade = '';
        $this->reportGender = '';
        $this->showReportModal = true;
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
    }

    public function openScheduleModal(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'report_employee_data'), 403);

        $this->scheduleYear = (int) now()->year;
        $this->attendanceExportFrom = now()->startOfMonth()->toDateString();
        $this->attendanceExportTo = now()->toDateString();
        $this->showScheduleModal = true;
    }

    public function closeScheduleModal(): void
    {
        $this->showScheduleModal = false;
    }

    public function deleteEmployee(): void
    {
        $this->actionError = '';
        $this->actionMessage = '';

        if ($this->deleteSelection) {
            $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
            $deleted = 0;
            $skipped = 0;

            foreach (Employee::query()->whereIn('id', $ids)->get() as $employee) {
                abort_unless(Auth::user()->can('delete', $employee), 403);

                if ($this->hasActiveContract($employee)) {
                    $skipped++;
                    continue;
                }

                $this->deleteEmployeeRecord($employee);
                $deleted++;
            }

            $this->selectedEmployeeIds = [];
            $this->actionMessage = $deleted > 0 ? "{$deleted} pegawai berhasil dihapus." : '';
            if ($skipped > 0) {
                $this->actionError = "{$skipped} pegawai dilewati karena masih memiliki kontrak aktif.";
            }
        } else {
            $employee = Employee::query()->findOrFail($this->deletingEmployeeId);
            abort_unless(Auth::user()->can('delete', $employee), 403);

            if ($this->hasActiveContract($employee)) {
                $this->actionError = "{$employee->name} tidak dapat dihapus karena masih memiliki kontrak aktif.";
                $this->cancelDelete();

                return;
            }

            $this->deleteEmployeeRecord($employee);
            $this->actionMessage = "{$employee->name} berhasil dihapus.";
        }

        $this->cancelDelete();
        AppCache::forgetEmployeeStats();
        Cache::forget('employee_tabs_data');
        $this->resetPage();
    }

    private function hasActiveContract(Employee $employee): bool
    {
        $today = now()->toDateString();

        return EmployeeAgreement::query()
            ->where('employees_id', $employee->id)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('agreement_date_end')
                    ->orWhereDate('agreement_date_end', '>=', $today);
            })
            ->exists();
    }

    private function deleteEmployeeRecord(Employee $employee): void
    {
        DB::transaction(function () use ($employee): void {
            $user = $employee->user;
            $employee->delete();

            // Keep administrative accounts usable; only deactivate ordinary
            // employee accounts that were tied to the deleted employee row.
            if ($user && ! $user->hasAnyRole(['superadmin', 'admin'])) {
                $user->forceFill(['is_active' => false])->save();
            }
        });
    }

    public function toggleArchived(): void
    {
        $this->showArchived = ! $this->showArchived;
        $this->selectedEmployeeIds = [];
        $this->resetPage();
    }

    public function restoreEmployee(int $employeeId): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'restore_employee'), 403);

        $employee = Employee::onlyTrashed()->findOrFail($employeeId);

        DB::transaction(function () use ($employee): void {
            $employee->restore();

            if ($employee->user && ! $employee->user->hasAnyRole(['superadmin', 'admin'])) {
                $employee->user->forceFill(['is_active' => true])->save();
            }
        });

        AppCache::forgetEmployeeStats();
        Cache::forget('employee_tabs_data');
        $this->actionMessage = "{$employee->name} berhasil dipulihkan.";
        $this->resetPage();
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteSelection = false;
        $this->deletingEmployeeId = null;
        $this->deletingEmployeeName = '';
    }

    public function openImportModal(): void
    {
        $this->authorizeImport();

        $this->resetImportState();
        $this->showImportModal = true;
    }

    public function openFamilyImport(): void
    {
        $this->authorizeImport();

        $this->dispatch('open-family-import');
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->resetImportState();
    }

    public function generateImportPreview(): void
    {
        $this->authorizeImport();

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:10240'],
        ], [
            'importFile.required' => 'Pilih file CSV, XLS, atau XLSX terlebih dahulu.',
            'importFile.mimes' => 'Format file harus CSV, XLS, atau XLSX.',
            'importFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $extension = strtolower($this->importFile->getClientOriginalExtension() ?: 'csv');
        if ($extension === 'txt') {
            $extension = 'csv';
        }

        $storedPath = $this->importFile->storeAs('employee-imports', Str::uuid().'.'.$extension, 'local');

        if (! $storedPath) {
            $this->importMessage = 'File gagal disimpan. Silakan coba lagi.';

            return;
        }

        try {
            $result = EmployeeImportService::prepareEmployeeImportPreview(
                Storage::disk('local')->path($storedPath),
                (int) Auth::id()
            );
        } finally {
            Storage::disk('local')->delete($storedPath);
        }

        $this->importMessage = $result['message'];
        $this->importErrors = $result['errors'];
        $this->importWarnings = $result['warnings'];
        $this->importSummary = [
            'total' => $result['total'],
            'new' => $result['new'],
            'update' => $result['update'],
        ];

        if ($result['ok']) {
            $this->showImportModal = false;
            $this->showImportPreview = true;
            $this->importStatus = null;
            $this->reset('importFile');
        }
    }

    public function submitImport(): void
    {
        $this->authorizeImport();

        $userId = (int) Auth::id();
        $previewPayload = EmployeeImportService::getEmployeeImportPreviewPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];

        if ($processedData === []) {
            $this->importMessage = 'Preview import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.';

            return;
        }

        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);
        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->importMessage = 'Import sebelumnya masih diproses. Mohon tunggu hingga selesai.';

            return;
        }

        $totalRows = count($processedData);

        EmployeeImportService::setEmployeeImportExecutionPayload([
            'status' => 'processing',
            'driver' => 'livewire',
            'queued_at' => now()->toIso8601String(),
            'started_at' => now()->toIso8601String(),
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'created' => 0,
            'updated' => 0,
            'offset' => 0,
            'warning_count' => count($previewPayload['warnings'] ?? []),
        ], $userId);

        $this->showImportPreview = false;
        $this->showImportProgress = true;
        $this->importStatus = 'processing';
        $this->importMessage = '';

        $this->processImportChunk();
    }

    public function pollImportProgress(): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);

        if (($execution['driver'] ?? null) === 'livewire' && in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->processImportChunk();

            return;
        }

        if (in_array($execution['account_provision_status'] ?? null, ['queued', 'processing'], true)) {
            $this->processAccountProvisionChunk();

            return;
        }

        $this->refreshImportStatus();
    }

    public function processImportChunk(): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);

        if (($execution['driver'] ?? null) !== 'livewire' || ($execution['status'] ?? null) !== 'processing') {
            $this->refreshImportStatus();

            return;
        }

        $previewPayload = EmployeeImportService::getEmployeeImportPreviewPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];

        if ($processedData === []) {
            $this->failImport('Data preview import tidak ditemukan atau sudah kedaluwarsa.');

            return;
        }

        $totalRows = count($processedData);
        $offset = max(0, (int) ($execution['offset'] ?? 0));
        $chunk = array_slice($processedData, $offset, 25);

        if ($chunk === []) {
            $totalCreated = (int) ($execution['created'] ?? 0);
            $totalUpdated = (int) ($execution['updated'] ?? 0);
            $existingCreatedIds = array_values(array_unique(array_filter(
                array_map('intval', (array) ($execution['created_employee_ids'] ?? [])),
                fn (int $id): bool => $id > 0
            )));
            $pendingCount = count($existingCreatedIds);

            EmployeeImportService::setEmployeeImportExecutionPayload([
                'status' => 'completed',
                'driver' => 'livewire',
                'queued_at' => $execution['queued_at'] ?? null,
                'started_at' => $execution['started_at'] ?? null,
                'finished_at' => now()->toIso8601String(),
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'created' => $totalCreated,
                'updated' => $totalUpdated,
                'offset' => $totalRows,
                'warning_count' => count($previewPayload['warnings'] ?? []),
                'created_employee_ids' => $existingCreatedIds,
                'pending_account_provision_count' => $pendingCount,
                'account_provision_status' => $execution['account_provision_status'] ?? null,
            ], $userId);

            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($userId));
            $this->notifyImportCompleted($userId, $totalCreated, $totalUpdated, $pendingCount);
            $this->refreshImportStatus();

            return;
        }

        @set_time_limit(120);

        $meta = [];
        $ok = EmployeeImportService::runEmployeeImportCommit(
            $chunk,
            [],
            ['suppress_notifications' => true, 'user_id' => $userId],
            $meta
        );

        if (! $ok) {
            $this->failImport((string) ($meta['error'] ?? 'Terjadi kesalahan saat memproses import.'));

            return;
        }

        $processedRows = min($totalRows, $offset + count($chunk));
        $isDone = $processedRows >= $totalRows;
        $existingCreatedIds = array_map('intval', (array) ($execution['created_employee_ids'] ?? []));
        $newCreatedIds = array_map('intval', (array) ($meta['stats']['created_employee_ids'] ?? []));
        $allCreatedIds = array_values(array_unique(array_filter(array_merge($existingCreatedIds, $newCreatedIds), fn (int $id): bool => $id > 0)));

        $totalCreated = (int) ($execution['created'] ?? 0) + (int) ($meta['stats']['created'] ?? 0);
        $totalUpdated = (int) ($execution['updated'] ?? 0) + (int) ($meta['stats']['updated'] ?? 0);
        $pendingCount = count($allCreatedIds);

        EmployeeImportService::setEmployeeImportExecutionPayload([
            'status' => $isDone ? 'completed' : 'processing',
            'driver' => 'livewire',
            'queued_at' => $execution['queued_at'] ?? null,
            'started_at' => $execution['started_at'] ?? now()->toIso8601String(),
            'finished_at' => $isDone ? now()->toIso8601String() : null,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'created' => $totalCreated,
            'updated' => $totalUpdated,
            'offset' => $processedRows,
            'warning_count' => count($previewPayload['warnings'] ?? []),
            'created_employee_ids' => $allCreatedIds,
            'pending_account_provision_count' => $pendingCount,
            'account_provision_status' => $execution['account_provision_status'] ?? null,
        ], $userId);

        if ($isDone) {
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($userId));
            $this->notifyImportCompleted($userId, $totalCreated, $totalUpdated, $pendingCount);
        }

        $this->refreshImportStatus();
    }

    public function provisionImportedAccounts(): void
    {
        $this->authorizeImport();

        $userId = (int) Auth::id();
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);
        $employeeIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($execution['created_employee_ids'] ?? [])),
            fn (int $id): bool => $id > 0
        )));

        if ($employeeIds === []) {
            $this->accountProvisionMessage = 'Tidak ada pegawai baru yang menunggu pembuatan akun.';

            return;
        }

        if (($execution['account_provision_status'] ?? null) === 'processing') {
            $this->accountProvisionMessage = 'Pembuatan akun sedang diproses.';

            return;
        }

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($execution, [
            'account_provision_status' => 'processing',
            'account_provision_driver' => 'livewire',
            'account_provision_queued_at' => now()->toIso8601String(),
            'account_provision_started_at' => now()->toIso8601String(),
            'account_provision_finished_at' => null,
            'account_provision_total' => count($employeeIds),
            'account_provision_processed' => 0,
            'account_provision_offset' => 0,
            'account_provision_chunk_size' => self::ACCOUNT_PROVISION_CHUNK_SIZE,
            'account_provision_created' => 0,
            'account_provision_skipped' => 0,
            'account_provision_failed' => 0,
            'account_provision_error_message' => null,
            'pending_account_provision_count' => count($employeeIds),
        ]), $userId);

        $this->showImportProgress = true;
        $this->processAccountProvisionChunk();
    }

    public function processAccountProvisionChunk(): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);
        $status = $execution['account_provision_status'] ?? null;

        if (! in_array($status, ['queued', 'processing'], true)) {
            $this->refreshImportStatus();

            return;
        }

        $employeeIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($execution['created_employee_ids'] ?? [])),
            fn (int $id): bool => $id > 0
        )));

        if ($employeeIds === []) {
            EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($execution, [
                'account_provision_status' => 'failed',
                'account_provision_driver' => 'livewire',
                'account_provision_finished_at' => now()->toIso8601String(),
                'account_provision_error_message' => 'Daftar pegawai untuk pembuatan akun tidak ditemukan.',
            ]), $userId);

            EmployeeImportService::notifyImportLifecycle(
                $userId,
                'Pembuatan Akun Pegawai Gagal',
                'Daftar pegawai untuk pembuatan akun tidak ditemukan.',
                'danger'
            );

            $this->dispatch(
                'panel-toast',
                type: 'error',
                title: 'Pembuatan Akun Gagal',
                message: 'Daftar pegawai untuk pembuatan akun tidak ditemukan.'
            );

            $this->refreshImportStatus();

            return;
        }

        @set_time_limit(120);

        $offset = max(0, (int) ($execution['account_provision_offset'] ?? $execution['account_provision_processed'] ?? 0));
        $chunkSize = max(1, min(50, (int) ($execution['account_provision_chunk_size'] ?? self::ACCOUNT_PROVISION_CHUNK_SIZE)));

        $result = EmployeeImportService::provisionEmployeeAccountsChunk($employeeIds, $offset, $chunkSize);

        $totalCreated = (int) ($execution['account_provision_created'] ?? 0) + $result['created'];
        $totalSkipped = (int) ($execution['account_provision_skipped'] ?? 0) + $result['skipped'];
        $totalFailed = (int) ($execution['account_provision_failed'] ?? 0) + $result['failed'];
        $totalProcessed = $result['processed'];
        $totalRows = $result['total'];
        $isDone = $result['is_done'];

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($execution, [
            'account_provision_status' => $isDone ? 'completed' : 'processing',
            'account_provision_driver' => 'livewire',
            'account_provision_started_at' => $execution['account_provision_started_at'] ?? now()->toIso8601String(),
            'account_provision_finished_at' => $isDone ? now()->toIso8601String() : null,
            'account_provision_total' => $totalRows,
            'account_provision_processed' => $totalProcessed,
            'account_provision_offset' => $totalProcessed,
            'account_provision_chunk_size' => $chunkSize,
            'account_provision_created' => $totalCreated,
            'account_provision_skipped' => $totalSkipped,
            'account_provision_failed' => $totalFailed,
            'pending_account_provision_count' => $isDone ? 0 : max(0, $totalRows - $totalProcessed),
            'account_provision_error_message' => null,
        ]), $userId);

        if ($isDone) {
            $summary = "Pembuatan akun selesai: {$totalCreated} dibuat, {$totalSkipped} dilewati, {$totalFailed} gagal.";
            $toastType = ($totalFailed > 0 && $totalCreated === 0) ? 'error' : 'success';

            EmployeeImportService::notifyImportLifecycle(
                $userId,
                'Pembuatan Akun Pegawai Selesai',
                $summary,
                $toastType === 'error' ? 'danger' : 'success'
            );

            $this->dispatch(
                'panel-toast',
                type: $toastType,
                title: 'Pembuatan Akun Selesai',
                message: $summary
            );

            AppCache::forgetEmployeeStats();
        }

        $this->refreshImportStatus();
    }

    private function notifyImportCompleted(int $userId, int $created, int $updated, int $pendingAccountCount): void
    {
        $summary = "Import selesai: {$created} pegawai baru, {$updated} diperbarui.";
        if ($pendingAccountCount > 0) {
            $summary .= " {$pendingAccountCount} pegawai siap dibuatkan akun user.";
        }

        EmployeeImportService::notifyImportLifecycle(
            $userId,
            'Import Data Pegawai Selesai',
            $summary,
            'success'
        );

        $this->dispatch(
            'panel-toast',
            type: 'success',
            title: 'Import Pegawai Selesai',
            message: $summary
        );
    }

    /**
     * @param  array<string, mixed>  $execution
     */
    private function syncAccountProvisionMetrics(array $execution): void
    {
        $this->accountProvisionTotal = (int) ($execution['account_provision_total'] ?? 0);
        $this->accountProvisionProcessed = (int) ($execution['account_provision_processed'] ?? 0);
        $this->accountProvisionCreated = (int) ($execution['account_provision_created'] ?? 0);
        $this->accountProvisionSkipped = (int) ($execution['account_provision_skipped'] ?? 0);
        $this->accountProvisionFailed = (int) ($execution['account_provision_failed'] ?? 0);
    }

    private function failImport(string $message): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload($userId);

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($execution, [
            'status' => 'failed',
            'driver' => 'livewire',
            'finished_at' => now()->toIso8601String(),
            'error' => $message,
        ]), $userId);

        $this->refreshImportStatus();
    }

    public function refreshImportStatus(): void
    {
        $execution = EmployeeImportService::getEmployeeImportExecutionPayload((int) Auth::id());

        $this->importStatus = $execution['status'] ?? null;
        $this->importTotal = (int) ($execution['total_rows'] ?? 0);
        $this->importProcessed = (int) ($execution['processed_rows'] ?? 0);
        $this->importCreated = (int) ($execution['created'] ?? 0);
        $this->importUpdated = (int) ($execution['updated'] ?? 0);
        $this->importExecutionMessage = (string) ($execution['error'] ?? '');
        $this->pendingAccountProvisionCount = (int) ($execution['pending_account_provision_count'] ?? 0);
        $this->accountProvisionStatus = $execution['account_provision_status'] ?? null;
        $this->syncAccountProvisionMetrics($execution);

        if ($this->accountProvisionStatus === 'processing') {
            $this->accountProvisionMessage = "Membuat akun user: {$this->accountProvisionProcessed} dari {$this->accountProvisionTotal} pegawai...";
        } elseif ($this->accountProvisionStatus === 'queued') {
            $this->accountProvisionMessage = 'Menyiapkan proses pembuatan akun pegawai...';
        } elseif ($this->accountProvisionStatus === 'completed') {
            $this->accountProvisionMessage = "Pembuatan akun selesai: {$this->accountProvisionCreated} dibuat, {$this->accountProvisionSkipped} dilewati, {$this->accountProvisionFailed} gagal.";
        } elseif ($this->accountProvisionStatus === 'failed') {
            $this->accountProvisionMessage = (string) ($execution['account_provision_error_message'] ?? 'Pembuatan akun gagal diproses.');
        }

        if (in_array($this->importStatus, ['queued', 'processing'], true)
            || in_array($this->accountProvisionStatus, ['queued', 'processing'], true)) {
            $this->showImportProgress = true;
        }

        if ($this->importStatus === 'completed') {
            $this->importMessage = 'Import pegawai selesai diproses.';
            AppCache::forgetEmployeeStats();
            Cache::forget('employee_tabs_data');
            $this->resetPage();
        } elseif ($this->importStatus === 'failed') {
            $this->importMessage = $this->importExecutionMessage !== ''
                ? $this->importExecutionMessage
                : 'Import gagal diproses. Periksa log aplikasi.';
        }
    }

    public function dismissImportProgress(): void
    {
        $this->showImportProgress = false;
        $this->importExecutionMessage = '';
    }

    public function closeImportPreview(): void
    {
        $this->showImportPreview = false;
        $this->reset(['importErrors', 'importWarnings', 'importSummary', 'importMessage']);
    }

    private function authorizeImport(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'import_employee_data'), 403);
    }

    private function resetImportState(): void
    {
        $this->reset([
            'importFile',
            'importMessage',
            'importErrors',
            'importWarnings',
            'importSummary',
            'importStatus',
            'importTotal',
            'importProcessed',
            'importCreated',
            'importUpdated',
            'importExecutionMessage',
            'accountProvisionStatus',
            'accountProvisionTotal',
            'accountProvisionProcessed',
            'accountProvisionCreated',
            'accountProvisionSkipped',
            'accountProvisionFailed',
            'accountProvisionMessage',
        ]);
    }

    private function filteredQuery(): Builder
    {
        return Employee::query()
            ->when($this->showArchived, fn (Builder $query) => $query->onlyTrashed())
            ->select([
                'id', 'name', 'nippam', 'pin', 'email',
                'departments_id', 'employee_position_id', 'employment_status_id', 'image',
            ])
            ->selectRaw(Employee::incompleteDataSqlExpression().' AS has_incomplete_data')
            ->with([
                'department:id,name',
                'position:id,name',
                'employmentStatus:id,name',
            ])
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('nippam', 'like', $term)
                        ->orWhere('pin', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->department !== '', fn (Builder $query) => $query->where('departments_id', $this->department))
            ->when($this->position !== '', fn (Builder $query) => $query->where('employee_position_id', $this->position))
            ->when($this->status !== '', fn (Builder $query) => $query->where('employment_status_id', $this->status))
            ->when($this->completeness === 'incomplete', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->whereNull('id_number')
                    ->orWhereNull('familycard_number')
                    ->orWhereNull('bank_account_number')
                    ->orWhereNull('bpjs_kes_number')
                    ->orWhereNull('bpjs_tk_number')
                    ->orWhereNull('rek_dplk_pribadi')
                    ->orWhereNull('rek_dplk_bersama')
                    ->orWhereNull('employee_education_id')
                    ->orWhereNull('probation_appointment_date')
                    ->orWhereNull('pin');
            }))
            ->when($this->completeness === 'complete', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->whereNotNull('id_number')
                    ->whereNotNull('familycard_number')
                    ->whereNotNull('bank_account_number')
                    ->whereNotNull('bpjs_kes_number')
                    ->whereNotNull('bpjs_tk_number')
                    ->whereNotNull('rek_dplk_pribadi')
                    ->whereNotNull('rek_dplk_bersama')
                    ->whereNotNull('employee_education_id')
                    ->whereNotNull('probation_appointment_date')
                    ->whereNotNull('pin');
            }))
            ->when($this->resolveSortField(), function (Builder $query, string $field): void {
                $direction = $this->normalizedSortDirection();

                match ($field) {
                    'nippam' => $query->orderBy('nippam', $direction)->orderBy('name'),
                    'department' => $query->orderBy(
                        MasterDepartment::query()
                            ->select('name')
                            ->whereColumn('master_departments.id', 'employees.departments_id')
                            ->limit(1),
                        $direction
                    )->orderBy('name'),
                    'position' => $query->orderBy(
                        MasterEmployeePosition::query()
                            ->select('name')
                            ->whereColumn('master_employee_positions.id', 'employees.employee_position_id')
                            ->limit(1),
                        $direction
                    )->orderBy('name'),
                    'status' => $query->orderBy(
                        MasterEmployeeStatusEmployment::query()
                            ->select('name')
                            ->whereColumn('master_employee_status_employments.id', 'employees.employment_status_id')
                            ->limit(1),
                        $direction
                    )->orderBy('name'),
                    default => $query->orderBy('name', $direction),
                };
            }, fn (Builder $query) => $query->orderBy('name'));
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee'), 403);

        $query = $this->filteredQuery();

        $perPage = $this->perPage === 'all'
            ? self::MAX_ALL_PER_PAGE
            : max(1, min(self::MAX_ALL_PER_PAGE, (int) $this->perPage));

        $importPreview = $this->showImportPreview
            ? EmployeeImportService::getEmployeeImportPreviewViewData((int) Auth::id())
            : null;

        $stats = Cache::remember(AppCache::EMPLOYEE_STATS_OVERVIEW, now()->addMinutes(30), function (): array {
            $totalEmployees = Employee::count();
            $newEmployeesThisMonth = Employee::query()
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();

            $permanentEmployees = Employee::query()
                ->join('master_employee_status_employments as es', 'employees.employment_status_id', '=', 'es.id')
                ->where('es.name', 'like', '%tetap%')
                ->count();

            $contractEmployees = Employee::query()
                ->join('master_employee_status_employments as es', 'employees.employment_status_id', '=', 'es.id')
                ->where('es.name', 'like', '%kontrak%')
                ->count();

            $incompleteDataCount = Employee::query()
                ->where(function ($query): void {
                    $query->whereNull('id_number')
                        ->orWhereNull('familycard_number')
                        ->orWhereNull('bank_account_number')
                        ->orWhereNull('bpjs_kes_number')
                        ->orWhereNull('bpjs_tk_number')
                        ->orWhereNull('employee_education_id')
                        ->orWhereNull('probation_appointment_date');
                })
                ->count();

            $topDepartment = Employee::query()
                ->select('departments_id')
                ->with('department')
                ->whereNotNull('departments_id')
                ->groupBy('departments_id')
                ->selectRaw('count(*) as employee_count')
                ->orderByDesc('employee_count')
                ->first();

            return [
                'totalEmployees' => $totalEmployees,
                'newEmployeesThisMonth' => $newEmployeesThisMonth,
                'permanentEmployees' => $permanentEmployees,
                'contractEmployees' => $contractEmployees,
                'incompleteDataCount' => $incompleteDataCount,
                'completeDataPercentage' => $totalEmployees > 0
                    ? round((($totalEmployees - $incompleteDataCount) / $totalEmployees) * 100, 1)
                    : 0,
                'topDepartment' => $topDepartment,
            ];
        });

        $statusCounts = Cache::remember(AppCache::EMPLOYEE_STATUS_TAB_COUNTS, now()->addMinutes(10), function (): array {
            return Employee::query()
                ->selectRaw('employment_status_id, count(*) as total')
                ->groupBy('employment_status_id')
                ->pluck('total', 'employment_status_id')
                ->all();
        });

        $filterOptions = Cache::remember(AppCache::EMPLOYEE_FILTER_OPTIONS, now()->addMinutes(10), static function (): array {
            return [
                'departments' => MasterDepartment::query()->orderBy('name')->get(['id', 'name']),
                'positions' => MasterEmployeePosition::query()->orderBy('name')->get(['id', 'name']),
                'statuses' => MasterEmployeeStatusEmployment::query()->orderBy('name')->get(['id', 'name']),
                'educations' => MasterEmployeeEducation::query()->orderBy('name')->get(['id', 'name']),
                'grades' => MasterEmployeeGrade::query()->orderBy('name')->get(['id', 'name']),
            ];
        });

        $selectedIdsInt = array_values(array_unique(array_filter(array_map('intval', $this->selectedEmployeeIds))));
        $attendanceMachines = $this->showAttendanceExportModal
            ? AttendanceMachine::query()->orderBy('name')->pluck('name', 'id')->all()
            : [];
        $selectedAttendanceEmployees = ($this->showAttendanceExportModal && $selectedIdsInt !== [])
            ? Employee::query()->whereIn('id', $selectedIdsInt)->orderBy('name')->get(['id', 'name', 'pin'])
            : collect();

        return view('livewire.panel.employees.index', [
            'employees' => $query->paginate($perPage),
            'departments' => $filterOptions['departments'],
            'positions' => $filterOptions['positions'],
            'statuses' => $filterOptions['statuses'],
            'educations' => $filterOptions['educations'],
            'grades' => $filterOptions['grades'],
            'statusCounts' => $statusCounts,
            'totalEmployees' => $stats['totalEmployees'],
            'stats' => $stats,
            'perPageCap' => self::MAX_ALL_PER_PAGE,
            'importPreview' => $importPreview,
            'attendanceMachines' => $attendanceMachines,
            'selectedAttendanceEmployees' => $selectedAttendanceEmployees,
            'selectedEmployeeIdsInt' => $selectedIdsInt,
            'canCreateEmployees' => PanelContext::allows(Auth::user(), 'create_employee'),
            'canUpdateEmployees' => PanelContext::allows(Auth::user(), 'update_employee'),
            'canDeleteEmployees' => PanelContext::allows(Auth::user(), 'delete_employee'),
            'canViewEmployees' => PanelContext::allows(Auth::user(), 'view_employee'),
            'canImportEmployees' => PanelContext::allows(Auth::user(), 'import_employee_data'),
            'canExportEmployees' => PanelContext::allows(Auth::user(), 'export_employee_data'),
            'canExportAttendanceLogs' => $this->canExportAttendanceLogs(),
            'canReportEmployees' => PanelContext::allows(Auth::user(), 'report_employee_data'),
            'canRestoreEmployees' => PanelContext::allows(Auth::user(), 'restore_employee'),
        ]);
    }
}
