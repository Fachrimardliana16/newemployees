<?php

namespace App\Livewire\Panel;

use App\Livewire\Concerns\HasPerPage;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Support\PanelContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

#[Layout('layouts.panel')]
#[Title('Log Mesin Presensi')]
class MachineLogs extends Component
{
    use HasPerPage;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $machineId = '';

    #[Url(except: '')]
    public string $employeeId = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    #[Url(except: '')]
    public string $trashed = '';

    /** @var array<int, int> */
    public array $selected = [];

    public bool $showDetail = false;
    public ?int $detailId = null;

    public bool $showCleanup = false;
    /** @var array<string, mixed> */
    public array $cleanupForm = [];

    public bool $showReport = false;
    /** @var array<string, mixed> */
    public array $reportForm = [];

    public bool $showLogPrint = false;
    /** @var array<string, mixed> */
    public array $logPrintForm = [];

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        $this->trashed = in_array($this->trashed, ['with', 'only'], true) ? $this->trashed : '';
        $this->cleanupForm = ['months' => '6'];
        $this->resetReportForm();
    }

    public function updated(string $property, mixed $value = null): void
    {
        if (in_array($property, ['search', 'machineId', 'employeeId', 'dateFrom', 'dateTo', 'trashed'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'machineId', 'employeeId', 'dateFrom', 'dateTo', 'trashed']);
        $this->perPage = '10';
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

    public function openCleanup(): void
    {
        $this->cleanupForm = ['months' => '6'];
        $this->resetValidation();
        $this->showCleanup = true;
    }

    public function closeCleanup(): void
    {
        $this->reset('showCleanup', 'cleanupForm');
        $this->resetValidation();
    }

    public function cleanupOld(): void
    {
        $this->validate([
            'cleanupForm.months' => ['required', 'in:3,6,12,24'],
        ]);

        $cutoff = now()->subMonths((int) $this->cleanupForm['months']);
        $count = AttendanceMachineLog::query()->where('timestamp', '<', $cutoff)->count();

        AttendanceMachineLog::query()->where('timestamp', '<', $cutoff)->forceDelete();

        $this->closeCleanup();
        $this->resetPage();
        session()->flash('success', $count.' log lama telah dihapus permanen.');
    }

    public function detectDuplicates(): void
    {
        $logs = AttendanceMachineLog::query()
            ->whereDate('timestamp', '>=', today()->subDays(7))
            ->get();

        $marked = AttendanceService::markDuplicates($logs);
        $duplicates = $marked->where('is_record_duplicate', true)->count();

        session()->flash('success', 'Analisis duplikat 7 hari terakhir selesai: '.$duplicates.' log terindikasi duplikat.');
    }

    public function markSelectedDuplicates(): void
    {
        if ($this->selected === []) {
            return;
        }

        $logs = AttendanceMachineLog::query()->whereIn('id', $this->selected)->get();
        $marked = AttendanceService::markDuplicates($logs);
        $duplicates = $marked->where('is_record_duplicate', true)->count();

        $this->selected = [];
        session()->flash('success', $duplicates.' log terpilih terindikasi duplikat.');
    }

    public function openReport(): void
    {
        $this->resetReportForm();
        $this->showReport = true;
    }

    public function closeReport(): void
    {
        $this->reset('showReport');
    }

    public function openLogPrint(): void
    {
        $this->logPrintForm = [
            'from_date' => $this->dateFrom ?: now()->startOfMonth()->toDateString(),
            'to_date' => $this->dateTo ?: now()->toDateString(),
            'employee_ids' => $this->employeeId !== '' ? [(int) $this->employeeId] : [],
            'attendance_machine_id' => $this->machineId,
        ];
        $this->showLogPrint = true;
    }

    public function closeLogPrint(): void
    {
        $this->reset('showLogPrint', 'logPrintForm');
    }

    public function runReport()
    {
        $this->validate([
            'reportForm.from_date' => ['required', 'date'],
            'reportForm.to_date' => ['required', 'date', 'after_or_equal:reportForm.from_date'],
            'reportForm.employee_ids' => ['nullable', 'array'],
            'reportForm.employee_ids.*' => ['integer', 'exists:employees,id'],
            'reportForm.attendance_machine_id' => ['nullable', 'integer', 'exists:attendance_machines,id'],
            'reportForm.report_type' => ['required', 'in:summary_pdf,log_pdf,log_excel'],
        ]);

        $params = array_filter([
            'from_date' => $this->reportForm['from_date'],
            'to_date' => $this->reportForm['to_date'],
            'employee_id' => $this->reportForm['employee_ids'] ?: null,
            'attendance_machine_id' => $this->reportForm['attendance_machine_id'] ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        if ($this->reportForm['report_type'] === 'summary_pdf') {
            $this->dispatch('open-url', url: route('attendance.summary.report', $params));
            $this->closeReport();

            return null;
        }

        if ($this->reportForm['report_type'] === 'log_pdf') {
            $this->dispatch('open-url', url: route('attendance.logs.report.pdf', $params));
            $this->closeReport();

            return null;
        }

        $query = AttendanceMachineLog::query()->with(['machine.officeLocation', 'employee']);

        if (! empty($this->reportForm['employee_ids'])) {
            $pins = Employee::query()->whereIn('id', $this->reportForm['employee_ids'])->pluck('pin')->filter()->all();
            $query->whereIn('pin', $pins);
        }

        if (! empty($this->reportForm['attendance_machine_id'])) {
            $query->where('attendance_machine_id', $this->reportForm['attendance_machine_id']);
        }

        $query
            ->whereDate('timestamp', '>=', $this->reportForm['from_date'])
            ->whereDate('timestamp', '<=', $this->reportForm['to_date']);

        $this->closeReport();

        return $this->exportQuery($query, 'Log_Absensi_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportSelected()
    {
        if ($this->selected === []) {
            return null;
        }

        $query = AttendanceMachineLog::query()
            ->with(['machine.officeLocation', 'employee'])
            ->whereIn('id', $this->selected);

        return $this->exportQuery($query, 'Log_Selected_'.now()->format('Ymd_His').'.xlsx');
    }

    public function deleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        AttendanceMachineLog::withTrashed()->findOrFail($id)->delete();
        session()->flash('success', 'Log mesin dihapus.');
    }

    public function restoreRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        AttendanceMachineLog::withTrashed()->findOrFail($id)->restore();
        session()->flash('success', 'Log mesin dipulihkan.');
    }

    public function forceDeleteRecord(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        AttendanceMachineLog::withTrashed()->findOrFail($id)->forceDelete();
        session()->flash('success', 'Log mesin dihapus permanen.');
    }

    public function bulkDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            AttendanceMachineLog::query()->whereIn('id', $this->selected)->delete();
            $this->selected = [];
            session()->flash('success', 'Log terpilih dihapus.');
        }
    }

    public function bulkRestore(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            AttendanceMachineLog::withTrashed()->whereIn('id', $this->selected)->restore();
            $this->selected = [];
            session()->flash('success', 'Log terpilih dipulihkan.');
        }
    }

    public function bulkForceDelete(): void
    {
        abort_unless($this->canDelete(), 403);

        if ($this->selected !== []) {
            AttendanceMachineLog::withTrashed()->whereIn('id', $this->selected)->forceDelete();
            $this->selected = [];
            session()->flash('success', 'Log terpilih dihapus permanen.');
        }
    }

    public function render()
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        $query = $this->filteredQuery();

        return view('livewire.panel.machine-logs', [
            'logs' => $query->latest('timestamp')->paginate($this->perPageCount()),
            'machines' => AttendanceMachine::query()->orderBy('name')->pluck('name', 'id'),
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
            'detail' => $this->detailId !== null
                ? AttendanceMachineLog::withTrashed()->with(['machine.officeLocation', 'employee'])->find($this->detailId)
                : null,
            'canDelete' => $this->canDelete(),
        ]);
    }

    private function filteredQuery()
    {
        return AttendanceMachineLog::query()
            ->with([
                'machine:id,name,serial_number,master_office_location_id',
                'machine.officeLocation:id,name',
                'employee:id,name,pin',
            ])
            ->when($this->trashed === 'with', fn ($query) => $query->withTrashed())
            ->when($this->trashed === 'only', fn ($query) => $query->onlyTrashed())
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('serial_number', 'like', $term)
                        ->orWhere('pin', 'like', $term)
                        ->orWhereHas('employee', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('machine', fn ($query) => $query->where('name', 'like', $term));
                });
            })
            ->when($this->machineId !== '', fn ($query) => $query->where('attendance_machine_id', $this->machineId))
            ->when($this->employeeId !== '', function ($query): void {
                $pin = Employee::query()->whereKey($this->employeeId)->value('pin');
                $query->where('pin', $pin ?: '__none__');
            })
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('timestamp', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('timestamp', '<=', $this->dateTo));
    }

    private function exportQuery($query, string $filename)
    {
        $records = $query->orderByDesc('timestamp')->get();

        if ($records->isEmpty()) {
            session()->flash('error', 'Tidak ada data untuk filter tersebut.');

            return null;
        }

        $records = AttendanceService::markDuplicates($records);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['Hari', 'Waktu', 'Mesin', 'Lokasi', 'PIN', 'Nama Pegawai', 'Tipe', 'Keterangan'];

        foreach ($headers as $index => $title) {
            $sheet->setCellValue(chr(65 + $index).'1', $title);
        }

        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $dayMap = [
            'monday' => 'SENIN', 'tuesday' => 'SELASA', 'wednesday' => 'RABU',
            'thursday' => 'KAMIS', 'friday' => 'JUMAT', 'saturday' => 'SABTU', 'sunday' => 'MINGGU',
        ];

        $row = 2;

        foreach ($records as $record) {
            $type = match ((string) $record->type) {
                '0' => 'MASUK',
                '1' => 'KELUAR',
                '2' => 'ISTIRAHAT KELUAR',
                '3' => 'ISTIRAHAT MASUK',
                '4' => 'LEMBUR MASUK',
                '5' => 'LEMBUR KELUAR',
                default => 'TYPE '.$record->type,
            };

            $sheet->setCellValue('A'.$row, $dayMap[strtolower($record->timestamp->format('l'))] ?? $record->timestamp->format('l'));
            $sheet->setCellValue('B'.$row, $record->timestamp->format('d/m/Y H:i:s'));
            $sheet->setCellValue('C'.$row, $record->machine?->name);
            $sheet->setCellValue('D'.$row, $record->machine?->officeLocation?->name);
            $sheet->setCellValue('E'.$row, $record->pin);
            $sheet->setCellValue('F'.$row, $record->employee?->name ?? 'Tidak Terdaftar');
            $sheet->setCellValue('G'.$row, $type);
            $sheet->setCellValue('H'.$row, $record->is_record_duplicate ? 'DUPLIKAT' : '-');
            $row++;
        }

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'log_export_');
        $writer->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function resetReportForm(): void
    {
        $this->reportForm = [
            'from_date' => now()->startOfMonth()->toDateString(),
            'to_date' => now()->toDateString(),
            'employee_ids' => [],
            'attendance_machine_id' => '',
            'report_type' => 'summary_pdf',
        ];
    }

    private function canDelete(): bool
    {
        return PanelContext::allows(Auth::user(), 'delete_attendance_machine_log');
    }
}
