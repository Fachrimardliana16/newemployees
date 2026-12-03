<?php

namespace App\Livewire\Panel\Employees;

use App\Support\EmployeeImportExport;
use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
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
    use WithFileUploads;
    use WithPagination;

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

    #[Url(except: '10')]
    public string $perPage = '10';

    #[Url(as: 'arsip', except: '')]
    public bool $showArchived = false;

    public array $selectedEmployeeIds = [];

    public string $selectionMessage = '';

    public string $actionMessage = '';

    public ?int $deletingEmployeeId = null;

    public string $deletingEmployeeName = '';

    public bool $showDeleteModal = false;

    public bool $deleteSelection = false;

    public $importFile;

    public bool $showImportModal = false;

    public bool $showImportPreview = false;

    public bool $showImportProgress = false;

    public bool $showReportModal = false;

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

        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload((int) $user->id);

        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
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
        if (! in_array($this->perPage, ['5', '10', '20', '50', '100', 'all'], true)) {
            $this->perPage = '10';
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

    public function selectAllVisible(): void
    {
        $this->selectedEmployeeIds = $this->filteredQuery()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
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

        return EmployeeImportExport::employeeExportCsvResponse($ids);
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

    public function deleteEmployee(): void
    {
        if ($this->deleteSelection) {
            $ids = array_values(array_filter(array_map('intval', $this->selectedEmployeeIds)));
            $deleted = 0;

            foreach (Employee::query()->whereIn('id', $ids)->get() as $employee) {
                abort_unless(Auth::user()->can('delete', $employee), 403);
                $this->deleteEmployeeRecord($employee);
                $deleted++;
            }

            $this->selectedEmployeeIds = [];
            $this->actionMessage = "{$deleted} pegawai berhasil dihapus.";
        } else {
            $employee = Employee::query()->findOrFail($this->deletingEmployeeId);
            abort_unless(Auth::user()->can('delete', $employee), 403);

            $this->deleteEmployeeRecord($employee);
            $this->actionMessage = "{$employee->name} berhasil dihapus.";
        }

        $this->cancelDelete();
        Cache::forget('employee_stats_overview');
        Cache::forget('employee_tabs_data');
        Cache::forget('employee_status_tab_counts');
        $this->resetPage();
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

        Cache::forget('employee_stats_overview');
        Cache::forget('employee_tabs_data');
        Cache::forget('employee_status_tab_counts');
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

    public function openReportModal(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'report_employee_data'), 403);

        $this->showReportModal = true;
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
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
            $result = EmployeeImportExport::prepareEmployeeImportPreview(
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
        $previewPayload = EmployeeImportExport::getEmployeeImportPreviewPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];

        if ($processedData === []) {
            $this->importMessage = 'Preview import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.';

            return;
        }

        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload($userId);
        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->importMessage = 'Import sebelumnya masih diproses. Mohon tunggu hingga selesai.';

            return;
        }

        $totalRows = count($processedData);

        EmployeeImportExport::setEmployeeImportExecutionPayload([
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
        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload((int) Auth::id());

        if (($execution['driver'] ?? null) === 'livewire' && in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->processImportChunk();

            return;
        }

        $this->refreshImportStatus();
    }

    public function processImportChunk(): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload($userId);

        if (($execution['driver'] ?? null) !== 'livewire' || ($execution['status'] ?? null) !== 'processing') {
            $this->refreshImportStatus();

            return;
        }

        $previewPayload = EmployeeImportExport::getEmployeeImportPreviewPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];

        if ($processedData === []) {
            $this->failImport('Data preview import tidak ditemukan atau sudah kedaluwarsa.');

            return;
        }

        $totalRows = count($processedData);
        $offset = max(0, (int) ($execution['offset'] ?? 0));
        $chunk = array_slice($processedData, $offset, 25);

        if ($chunk === []) {
            EmployeeImportExport::setEmployeeImportExecutionPayload([
                'status' => 'completed',
                'driver' => 'livewire',
                'queued_at' => $execution['queued_at'] ?? null,
                'started_at' => $execution['started_at'] ?? null,
                'finished_at' => now()->toIso8601String(),
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'created' => (int) ($execution['created'] ?? 0),
                'updated' => (int) ($execution['updated'] ?? 0),
                'offset' => $totalRows,
                'warning_count' => count($previewPayload['warnings'] ?? []),
            ], $userId);

            Cache::forget(EmployeeImportExport::getEmployeeImportPreviewCacheKey($userId));
            $this->refreshImportStatus();

            return;
        }

        @set_time_limit(120);

        $meta = [];
        $ok = EmployeeImportExport::runEmployeeImportCommit(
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

        EmployeeImportExport::setEmployeeImportExecutionPayload([
            'status' => $isDone ? 'completed' : 'processing',
            'driver' => 'livewire',
            'queued_at' => $execution['queued_at'] ?? null,
            'started_at' => $execution['started_at'] ?? now()->toIso8601String(),
            'finished_at' => $isDone ? now()->toIso8601String() : null,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'created' => (int) ($execution['created'] ?? 0) + (int) ($meta['stats']['created'] ?? 0),
            'updated' => (int) ($execution['updated'] ?? 0) + (int) ($meta['stats']['updated'] ?? 0),
            'offset' => $processedRows,
            'warning_count' => count($previewPayload['warnings'] ?? []),
        ], $userId);

        if ($isDone) {
            Cache::forget(EmployeeImportExport::getEmployeeImportPreviewCacheKey($userId));
        }

        $this->refreshImportStatus();
    }

    private function failImport(string $message): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload($userId);

        EmployeeImportExport::setEmployeeImportExecutionPayload(array_merge($execution, [
            'status' => 'failed',
            'driver' => 'livewire',
            'finished_at' => now()->toIso8601String(),
            'error' => $message,
        ]), $userId);

        $this->refreshImportStatus();
    }

    public function refreshImportStatus(): void
    {
        $execution = EmployeeImportExport::getEmployeeImportExecutionPayload((int) Auth::id());

        $this->importStatus = $execution['status'] ?? null;
        $this->importTotal = (int) ($execution['total_rows'] ?? 0);
        $this->importProcessed = (int) ($execution['processed_rows'] ?? 0);
        $this->importCreated = (int) ($execution['created'] ?? 0);
        $this->importUpdated = (int) ($execution['updated'] ?? 0);
        $this->importExecutionMessage = (string) ($execution['error'] ?? '');

        if (in_array($this->importStatus, ['queued', 'processing'], true)) {
            $this->showImportProgress = true;
        }

        if ($this->importStatus === 'completed') {
            $this->importMessage = 'Import pegawai selesai diproses.';
            Cache::forget('employee_stats_overview');
            Cache::forget('employee_tabs_data');
            Cache::forget('employee_status_tab_counts');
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
        ]);
    }

    private function filteredQuery(): Builder
    {
        return Employee::query()
            ->when($this->showArchived, fn (Builder $query) => $query->onlyTrashed())
            ->select(['id', 'name', 'nippam', 'pin', 'email', 'departments_id', 'employee_position_id', 'employment_status_id', 'image'])
            ->with([
                'department:id,name',
                'subDepartment:id,name',
                'position:id,name',
                'grade:id,name',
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
            ->orderBy('name');
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_employee'), 403);

        $query = $this->filteredQuery();

        $perPage = $this->perPage === 'all'
            ? max(1, (clone $query)->count())
            : max(1, (int) $this->perPage);

        $importPreview = $this->showImportPreview
            ? EmployeeImportExport::getEmployeeImportPreviewViewData((int) Auth::id())
            : null;

        $stats = Cache::remember('employee_stats_overview', now()->addMinutes(30), function (): array {
            $totalEmployees = Employee::count();
            $newEmployeesThisMonth = Employee::query()
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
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

        $statusCounts = Cache::remember('employee_status_tab_counts', now()->addMinutes(10), function (): array {
            return Employee::query()
                ->selectRaw('employment_status_id, count(*) as total')
                ->whereNotNull('employment_status_id')
                ->groupBy('employment_status_id')
                ->pluck('total', 'employment_status_id')
                ->all();
        });

        $masterData = Cache::remember('employee_filter_master_data_v3', now()->addHour(), fn (): array => [
            'departments' => MasterDepartment::query()->orderBy('name')->get(['id', 'name']),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => MasterEmployeeStatusEmployment::query()->orderBy('name')->get(['id', 'name']),
            'educations' => MasterEmployeeEducation::query()->orderBy('name')->get(['id', 'name']),
            'grades' => MasterEmployeeGrade::query()->orderBy('name')->get(['id', 'name']),
        ]);

        return view('livewire.panel.employees.index', [
            'employees' => $query->paginate($perPage),
            'departments' => $masterData['departments'],
            'positions' => $masterData['positions'],
            'statuses' => $masterData['statuses'],
            'educations' => $masterData['educations'],
            'grades' => $masterData['grades'],
            'statusCounts' => $statusCounts,
            'totalEmployees' => $stats['totalEmployees'],
            'stats' => $stats,
            'importPreview' => $importPreview,
            'canDeleteEmployees' => Auth::user()->hasRole('superadmin')
                || Auth::user()->hasPermissionTo('delete_employee'),
            'canViewEmployees' => PanelContext::allows(Auth::user(), 'view_employee'),
            'canImportEmployees' => PanelContext::allows(Auth::user(), 'import_employee_data'),
            'canExportEmployees' => PanelContext::allows(Auth::user(), 'export_employee_data'),
            'canReportEmployees' => PanelContext::allows(Auth::user(), 'report_employee_data'),
            'canUpdateEmployees' => PanelContext::allows(Auth::user(), 'update_employee'),
            'canRestoreEmployees' => PanelContext::allows(Auth::user(), 'restore_employee'),
        ]);
    }
}
