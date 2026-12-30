<?php

namespace App\Livewire\Panel;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Services\AttendanceService;
use App\Support\PanelContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.panel')]
#[Title('Log Mesin Presensi')]
class MachineLogs extends Component
{
    use HasPerPage;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public string $machineId = '';

    public string $employeeId = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $trashed = '';

    public ?int $viewingId = null;

    /** @var array<int, int> */
    public array $duplicateIds = [];

    public bool $showCleanupModal = false;

    public int $cleanupMonths = 6;

    public bool $showReportModal = false;

    public string $reportFrom = '';

    public string $reportTo = '';

    public string $reportEmployeeId = '';

    public string $reportMachineId = '';

    public function mount(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);
        $this->reportFrom = now()->startOfMonth()->toDateString();
        $this->reportTo = now()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'machineId', 'employeeId', 'fromDate', 'toDate', 'trashed'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'machineId', 'employeeId', 'fromDate', 'toDate', 'trashed']);
        $this->resetPage();
    }

    public function openView(int $id): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);
        AttendanceMachineLog::withTrashed()->findOrFail($id);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function processLogToAttendance(int $id): void
    {
        abort_unless($this->canProcess(), 403);

        $log = AttendanceMachineLog::query()->with('machine')->findOrFail($id);
        $this->syncLogRecord($log);

        session()->flash('success', 'Log mesin berhasil diproses ke tabel kehadiran.');
    }

    public function autoProcessToday(): void
    {
        abort_unless($this->canProcess(), 403);

        $logs = AttendanceMachineLog::query()
            ->with('machine')
            ->whereDate('timestamp', today())
            ->get();

        foreach ($logs as $log) {
            $this->syncLogRecord($log);
        }

        session()->flash('success', "Proses otomatis selesai: {$logs->count()} log hari ini telah diproses ke kehadiran.");
    }

    public function detectDuplicates(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        $logs = AttendanceMachineLog::query()
            ->whereDate('timestamp', '>=', today()->subDays(7))
            ->get();

        $processed = AttendanceService::markDuplicates($logs);
        $this->duplicateIds = $processed
            ->filter(fn ($row): bool => (bool) ($row->is_record_duplicate ?? false))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        session()->flash('success', 'Deteksi duplikat 7 hari terakhir selesai: '.count($this->duplicateIds).' log terdeteksi duplikat.');
    }

    public function openCleanupModal(): void
    {
        abort_unless($this->canDelete(), 403);
        $this->cleanupMonths = 6;
        $this->showCleanupModal = true;
    }

    public function closeCleanupModal(): void
    {
        $this->showCleanupModal = false;
    }

    public function cleanupOldLogs(): void
    {
        abort_unless($this->canDelete(), 403);

        $this->validate([
            'cleanupMonths' => ['required', 'integer', 'in:3,6,12,24'],
        ]);

        $cutoff = now()->subMonths($this->cleanupMonths);
        $query = AttendanceMachineLog::withTrashed()->where('timestamp', '<', $cutoff);
        $count = (clone $query)->count();
        $query->forceDelete();

        $this->closeCleanupModal();
        $this->resetPage();
        session()->flash('success', "Cleanup selesai: {$count} log lama (>{$this->cleanupMonths} bulan) dihapus permanen.");
    }

    public function openReportModal(): void
    {
        $this->reportFrom = $this->fromDate ?: now()->startOfMonth()->toDateString();
        $this->reportTo = $this->toDate ?: now()->toDateString();
        $this->reportEmployeeId = $this->employeeId;
        $this->reportMachineId = $this->machineId;
        $this->showReportModal = true;
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
    }

    public function exportLogsExcel(): StreamedResponse
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        $records = AttendanceMachineLog::query()
            ->select(['id', 'attendance_machine_id', 'pin', 'timestamp', 'type'])
            ->with([
                'machine:id,name,master_office_location_id',
                'machine.officeLocation:id,name',
                'employee:id,pin,name',
            ])
            ->when($this->reportFrom !== '', fn (Builder $q) => $q->where('timestamp', '>=', Carbon::parse($this->reportFrom)->startOfDay()))
            ->when($this->reportTo !== '', fn (Builder $q) => $q->where('timestamp', '<=', Carbon::parse($this->reportTo)->endOfDay()))
            ->when($this->reportEmployeeId !== '', function (Builder $q): void {
                $pin = Employee::query()->whereKey((int) $this->reportEmployeeId)->value('pin');
                if ($pin) {
                    $q->where('pin', $pin);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($this->reportMachineId !== '', fn (Builder $q) => $q->where('attendance_machine_id', (int) $this->reportMachineId))
            ->orderBy('timestamp', 'desc')
            ->get();

        $processed = AttendanceService::markDuplicates($records)->sortByDesc('timestamp');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['Hari', 'Waktu', 'Mesin', 'Lokasi', 'PIN', 'Nama Pegawai', 'Tipe', 'Keterangan'];
        foreach ($headers as $idx => $title) {
            $sheet->setCellValue(chr(65 + $idx).'1', $title);
        }
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        $dayMap = [
            'monday' => 'SENIN', 'tuesday' => 'SELASA', 'wednesday' => 'RABU',
            'thursday' => 'KAMIS', 'friday' => 'JUMAT', 'saturday' => 'SABTU', 'sunday' => 'MINGGU',
        ];

        $row = 2;
        foreach ($processed as $record) {
            $dayEng = strtolower($record->timestamp->format('l'));
            $sheet->setCellValue('A'.$row, $dayMap[$dayEng] ?? strtoupper($dayEng));
            $sheet->setCellValue('B'.$row, $record->timestamp->format('d/m/Y H:i:s'));
            $sheet->setCellValue('C'.$row, $record->machine?->name);
            $sheet->setCellValue('D'.$row, $record->machine?->officeLocation?->name);
            $sheet->setCellValue('E'.$row, $record->pin);
            $sheet->setCellValue('F'.$row, $record->employee?->name ?? 'Tidak Terdaftar');
            $sheet->setCellValue('G'.$row, self::typeLabel((string) $record->type));
            $sheet->setCellValue('H'.$row, ($record->is_record_duplicate ?? false) ? 'DUPLIKAT' : '-');
            $row++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'Log_Absensi_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function deleteLog(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        AttendanceMachineLog::query()->findOrFail($id)->delete();
        session()->flash('success', 'Log mesin dipindahkan ke arsip.');
    }

    public function restoreLog(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        AttendanceMachineLog::withTrashed()->findOrFail($id)->restore();
        session()->flash('success', 'Log mesin berhasil dipulihkan.');
    }

    public function forceDeleteLog(int $id): void
    {
        abort_unless($this->canDelete(), 403);
        AttendanceMachineLog::withTrashed()->findOrFail($id)->forceDelete();
        session()->flash('success', 'Log mesin dihapus permanen.');
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            '0' => 'Masuk',
            '1' => 'Keluar',
            '2' => 'Break Out',
            '3' => 'Break In',
            '4' => 'Lembur Masuk',
            '5' => 'Lembur Keluar',
            default => "Tipe {$type}",
        };
    }

    private function syncLogRecord(AttendanceMachineLog $log): void
    {
        $employee = Employee::query()->where('pin', $log->pin)->first();
        $state = match ((string) $log->type) {
            '0' => 'check_in',
            '1' => 'check_out',
            '2' => 'break_out',
            '3' => 'break_in',
            '4' => 'ot_in',
            '5' => 'ot_out',
            default => 'check_in',
        };

        EmployeeAttendanceRecord::updateOrCreate(
            [
                'pin' => $log->pin,
                'attendance_time' => $log->timestamp->toDateTimeString(),
                'state' => $state,
            ],
            [
                'employee_name' => $employee ? $employee->name : "Unknown (PIN: {$log->pin})",
                'attendance_status' => 'on_time',
                'device' => $log->machine?->name,
                'office_location_id' => $log->machine?->master_office_location_id,
            ]
        );
    }

    private function canProcess(): bool
    {
        return PanelContext::allows(
            Auth::user(),
            'update_attendance_machine_log',
            'create_employee_attendance_record',
        );
    }

    private function canDelete(): bool
    {
        return PanelContext::allows(Auth::user(), 'delete_attendance_machine_log');
    }

    public function render(): View
    {
        abort_unless(PanelContext::allows(Auth::user(), 'view_any_attendance_machine_log'), 403);

        $logs = AttendanceMachineLog::query()
            ->with([
                'machine:id,name,serial_number,master_office_location_id',
                'machine.officeLocation:id,name',
                'employee:id,name,pin',
            ])
            ->when($this->trashed === 'with', fn (Builder $q) => $q->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->when($this->machineId !== '', fn (Builder $q) => $q->where('attendance_machine_id', (int) $this->machineId))
            ->when($this->employeeId !== '', function (Builder $q): void {
                $pin = Employee::query()->whereKey((int) $this->employeeId)->value('pin');
                if ($pin) {
                    $q->where('pin', $pin);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($this->fromDate !== '', fn (Builder $q) => $q->whereDate('timestamp', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn (Builder $q) => $q->whereDate('timestamp', '<=', $this->toDate))
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('serial_number', 'like', $term)
                        ->orWhere('pin', 'like', $term)
                        ->orWhereHas('employee', fn (Builder $q) => $q->where('name', 'like', $term))
                        ->orWhereHas('machine', fn (Builder $q) => $q->where('name', 'like', $term));
                });
            })
            ->latest('timestamp')
            ->paginate($this->perPageCount());

        $viewing = $this->viewingId !== null
            ? AttendanceMachineLog::withTrashed()->with(['machine.officeLocation', 'employee'])->find($this->viewingId)
            : null;

        return view('livewire.panel.machine-logs', [
            'logs' => $logs,
            'machines' => AttendanceMachine::query()->orderBy('name')->pluck('name', 'id')->all(),
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id')->all(),
            'viewing' => $viewing,
            'canProcess' => $this->canProcess(),
            'canDelete' => $this->canDelete(),
        ]);
    }
}
