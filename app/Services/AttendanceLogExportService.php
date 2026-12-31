<?php

namespace App\Services;

use App\Livewire\Panel\MachineLogs;
use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceLogExportService
{
    /**
     * Export attendance machine logs to Excel (.xlsx) using the same layout as Log Mesin Presensi.
     *
     * @param  array{
     *     from_date?: string|null,
     *     to_date?: string|null,
     *     employee_ids?: array<int>|int|string|null,
     *     attendance_machine_id?: int|string|null,
     * }  $filters
     */
    public static function exportExcel(array $filters = [], ?string $filenamePrefix = null): StreamedResponse
    {
        $fromDate = trim((string) ($filters['from_date'] ?? ''));
        $toDate = trim((string) ($filters['to_date'] ?? ''));
        $machineId = trim((string) ($filters['attendance_machine_id'] ?? ''));

        $rawEmployeeIds = $filters['employee_ids'] ?? null;
        $hasEmployeeFilter = false;
        $employeeIds = [];

        if (is_array($rawEmployeeIds)) {
            $employeeIds = array_values(array_unique(array_filter(
                array_map(static fn ($id): int => (int) $id, $rawEmployeeIds),
                static fn (int $id): bool => $id > 0
            )));
            $hasEmployeeFilter = $employeeIds !== [];
        } elseif ($rawEmployeeIds !== null && trim((string) $rawEmployeeIds) !== '') {
            $id = (int) $rawEmployeeIds;
            if ($id > 0) {
                $employeeIds = [$id];
                $hasEmployeeFilter = true;
            }
        }

        $records = AttendanceMachineLog::query()
            ->select(['id', 'attendance_machine_id', 'pin', 'timestamp', 'type'])
            ->with([
                'machine:id,name,master_office_location_id',
                'machine.officeLocation:id,name',
                'employee:id,pin,name',
            ])
            ->when($fromDate !== '', fn (Builder $q) => $q->where('timestamp', '>=', Carbon::parse($fromDate)->startOfDay()))
            ->when($toDate !== '', fn (Builder $q) => $q->where('timestamp', '<=', Carbon::parse($toDate)->endOfDay()))
            ->when($hasEmployeeFilter, function (Builder $q) use ($employeeIds): void {
                $pins = Employee::query()
                    ->whereIn('id', $employeeIds)
                    ->pluck('pin')
                    ->filter(static fn ($pin): bool => $pin !== null && trim((string) $pin) !== '')
                    ->map(static fn ($pin): string => trim((string) $pin))
                    ->unique()
                    ->values()
                    ->all();

                if ($pins !== []) {
                    $q->whereIn('pin', $pins);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($machineId !== '' && (int) $machineId > 0, fn (Builder $q) => $q->where('attendance_machine_id', (int) $machineId))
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
            $sheet->setCellValue('G'.$row, MachineLogs::typeLabel((string) $record->type));
            $sheet->setCellValue('H'.$row, ($record->is_record_duplicate ?? false) ? 'DUPLIKAT' : '-');
            $row++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $prefix = $filenamePrefix ? preg_replace('/[^A-Za-z0-9_-]/', '_', $filenamePrefix) : 'Log_Absensi';
        $filename = $prefix.'_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
