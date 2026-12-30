<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\EmployeeFamily;
use App\Models\MasterEmployeeFamily;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeFamilyImport
{
    public const HEADERS = [
        'id',
        'employee_id',
        'employee_nippam',
        'employee_name',
        'relationship',
        'family_name',
        'family_gender',
        'family_id_number',
        'family_place_birth',
        'family_date_birth',
        'family_address',
        'family_phone',
        'is_emergency_contact',
    ];

    private const INSTRUCTIONS = [
        'id' => 'KOSONGKAN untuk anggota baru, ISI untuk update',
        'employee_id' => 'Opsional; ID pegawai',
        'employee_nippam' => 'Wajib untuk anggota baru',
        'employee_name' => 'Opsional; hanya referensi',
        'relationship' => 'Nama atau ID hubungan (Istri/Suami/Anak/Ayah/Ibu)',
        'family_name' => 'Wajib',
        'family_gender' => 'male / female',
        'family_id_number' => 'NIK anggota keluarga (opsional)',
        'family_place_birth' => 'Tempat lahir',
        'family_date_birth' => 'dd-mm-yyyy',
        'family_address' => 'Alamat lengkap',
        'family_phone' => 'Nomor telepon',
        'is_emergency_contact' => '1/0 atau ya/tidak',
    ];

    public static function templateCsv()
    {
        $headers = self::HEADERS;
        $instructions = self::instructionRow();
        $sample = self::sampleRow();

        $callback = function () use ($headers, $instructions, $sample): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $instructions);
            fputcsv($file, SpreadsheetSanitizer::sanitizeRow($sample));
            fclose($file);
        };

        return response()->streamDownload($callback, 'template_import_keluarga.csv');
    }

    public static function templateExcel()
    {
        $headers = self::HEADERS;
        $instructions = self::instructionRow();
        $sample = self::sampleRow();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Import');
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($instructions, null, 'A2');
        $sheet->fromArray(SpreadsheetSanitizer::sanitizeRow($sample), null, 'A3');

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A1:{$lastColumn}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $sheet->getStyle("A2:{$lastColumn}2")->getFont()->getColor()->setARGB('FF92400E');
        $sheet->getStyle("A2:{$lastColumn}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF3C7');
        $sheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}1");

        for ($i = 1; $i <= count($headers); $i++) {
            $column = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $reference = $spreadsheet->createSheet();
        $reference->setTitle('Referensi');
        $reference->fromArray(['ID', 'Nama Hubungan'], null, 'A1');

        $rowPointer = 2;
        foreach (MasterEmployeeFamily::query()->orderBy('name')->get(['id', 'name']) as $relationship) {
            $reference->fromArray(SpreadsheetSanitizer::sanitizeRow([$relationship->id, $relationship->name]), null, "A{$rowPointer}");
            $rowPointer++;
        }

        $rowPointer += 2;
        $reference->setCellValue("A{$rowPointer}", 'Referensi Pegawai (isi employee_nippam atau employee_id)');
        $reference->getStyle("A{$rowPointer}")->getFont()->setBold(true);
        $rowPointer++;
        $reference->fromArray(['ID Pegawai', 'NIPPAM', 'Nama Pegawai'], null, "A{$rowPointer}");
        $rowPointer++;

        foreach (Employee::query()->orderBy('name')->get(['id', 'nippam', 'name']) as $employee) {
            $reference->fromArray(SpreadsheetSanitizer::sanitizeRow([$employee->id, $employee->nippam, $employee->name]), null, "A{$rowPointer}");
            $rowPointer++;
        }

        $reference->getStyle('A1:B1')->getFont()->setBold(true);
        $reference->getStyle('A1:B1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F766E');
        foreach (['A', 'B', 'C'] as $column) {
            $reference->getColumnDimension($column)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template_import_keluarga.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{ok: bool, message: string, errors: array<int, string>, warnings: array<int, string>, total: int, new: int, update: int}
     */
    public static function preparePreview(string $path, int $userId): array
    {
        try {
            $rows = self::readRows($path);
        } catch (\Throwable $e) {
            return self::failure('File tidak valid: '.$e->getMessage());
        }

        if ($rows === []) {
            return self::failure('File tidak memiliki data untuk diproses.');
        }

        $headerIndex = -1;
        $headers = [];

        foreach ($rows as $index => $row) {
            $normalized = array_map(
                fn ($value) => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $value))),
                $row
            );

            if (in_array('family_name', $normalized, true) || in_array('employee_nippam', $normalized, true)) {
                $headerIndex = $index;
                $headers = $normalized;
                break;
            }
        }

        if ($headerIndex === -1) {
            return self::failure('Baris header (employee_nippam, family_name) tidak ditemukan.');
        }

        $instructionRow = self::instructionRow();
        $instructionByHeader = [];
        foreach ($headers as $index => $header) {
            $instructionByHeader[$header] = trim((string) ($instructionRow[$index] ?? ''));
        }

        $employees = Employee::query()
            ->select(['id', 'nippam', 'name'])
            ->get();

        $employeesByNippam = [];
        $employeesById = [];
        foreach ($employees as $employee) {
            $employeesById[(int) $employee->id] = $employee;
            $nippam = trim((string) $employee->nippam);
            if ($nippam !== '') {
                $employeesByNippam[$nippam] = $employee;
            }
        }

        $relationships = MasterEmployeeFamily::query()->get(['id', 'name']);
        $relationshipsByName = [];
        $relationshipsById = [];
        foreach ($relationships as $relationship) {
            $relationshipsById[(int) $relationship->id] = $relationship;
            $relationshipsByName[strtolower(trim((string) $relationship->name))] = $relationship;
        }

        $usedIdNumbers = [];
        foreach (EmployeeFamily::query()->whereNotNull('family_id_number')->get(['id', 'family_id_number']) as $family) {
            $idNumber = trim((string) $family->family_id_number);
            if ($idNumber !== '') {
                $usedIdNumbers[$idNumber] = (int) $family->id;
            }
        }

        $errors = [];
        $warnings = [];
        $processed = [];
        $batchIdNumbers = [];
        $headerCount = count($headers);

        foreach (array_slice($rows, $headerIndex + 1) as $index => $row) {
            $lineNumber = $headerIndex + $index + 2;

            if (empty($row)) {
                continue;
            }

            $rowData = array_combine(
                $headers,
                array_pad(array_slice($row, 0, $headerCount), $headerCount, '')
            );

            foreach ($rowData as $key => $value) {
                $rowData[$key] = trim((string) $value);
            }

            if (! array_filter($rowData, fn ($value) => $value !== '')) {
                continue;
            }

            $isInstruction = true;
            foreach ($rowData as $key => $value) {
                if ($value !== trim((string) ($instructionByHeader[$key] ?? ''))) {
                    $isInstruction = false;
                    break;
                }
            }
            if ($isInstruction) {
                continue;
            }

            $rowErrors = [];
            $familyId = null;
            $existingFamily = null;
            $familyIdValue = trim((string) ($rowData['id'] ?? ''));

            if ($familyIdValue !== '') {
                if (! ctype_digit($familyIdValue)) {
                    $rowErrors[] = "ID keluarga '{$familyIdValue}' tidak valid (harus angka).";
                } else {
                    $familyId = (int) $familyIdValue;
                    $existingFamily = EmployeeFamily::query()->find($familyId);

                    if (! $existingFamily) {
                        $rowErrors[] = "Data keluarga dengan ID {$familyId} tidak ditemukan.";
                    }
                }
            }

            $isNew = $familyId === null;
            $employee = null;
            $employeeIdValue = trim((string) ($rowData['employee_id'] ?? ''));
            $nippamValue = trim((string) ($rowData['employee_nippam'] ?? ''));

            if ($employeeIdValue !== '') {
                if (! ctype_digit($employeeIdValue)) {
                    $rowErrors[] = "employee_id '{$employeeIdValue}' tidak valid.";
                } else {
                    $employee = $employeesById[(int) $employeeIdValue] ?? null;
                    if (! $employee) {
                        $rowErrors[] = "Pegawai dengan ID {$employeeIdValue} tidak ditemukan.";
                    }
                }
            } elseif ($nippamValue !== '') {
                $employee = $employeesByNippam[$nippamValue] ?? null;
                if (! $employee) {
                    $rowErrors[] = "Pegawai dengan NIPPAM '{$nippamValue}' tidak ditemukan.";
                }
            } elseif ($existingFamily) {
                $employee = $employeesById[(int) $existingFamily->employees_id] ?? null;

                if (! $employee) {
                    $rowErrors[] = 'Pegawai pemilik data keluarga tidak ditemukan.';
                }
            } elseif ($isNew) {
                $rowErrors[] = 'employee_nippam wajib diisi untuk anggota keluarga baru.';
            }

            $relationship = null;
            $relationshipValue = trim((string) ($rowData['relationship'] ?? ''));
            if ($relationshipValue !== '') {
                $relationship = $relationshipsByName[strtolower($relationshipValue)] ?? null;
                if (! $relationship && ctype_digit($relationshipValue)) {
                    $relationship = $relationshipsById[(int) $relationshipValue] ?? null;
                }
                if (! $relationship) {
                    $rowErrors[] = "Hubungan '{$relationshipValue}' tidak ditemukan.";
                }
            } elseif ($existingFamily) {
                $relationship = $relationshipsById[(int) $existingFamily->master_employee_families_id] ?? null;

                if (! $relationship) {
                    $rowErrors[] = 'Hubungan keluarga pada data lama tidak ditemukan.';
                }
            } else {
                $rowErrors[] = 'Hubungan keluarga wajib diisi.';
            }

            $familyName = trim((string) ($rowData['family_name'] ?? ''));
            if ($familyName === '') {
                $rowErrors[] = 'Nama anggota keluarga wajib diisi.';
            }

            $genderValue = strtolower(trim((string) ($rowData['family_gender'] ?? '')));
            $gender = match ($genderValue) {
                'male', 'l', 'laki-laki', 'pria' => 'male',
                'female', 'p', 'perempuan', 'wanita' => 'female',
                default => null,
            };

            if ($gender === null) {
                if ($existingFamily && $genderValue === '') {
                    $gender = $existingFamily->family_gender;
                } else {
                    $rowErrors[] = "Jenis kelamin '{$genderValue}' harus male atau female.";
                }
            }

            $dateBirth = null;
            $dateValue = trim((string) ($rowData['family_date_birth'] ?? ''));
            if ($dateValue !== '') {
                $dateBirth = self::parseDate($dateValue);
                if ($dateBirth === null) {
                    $rowErrors[] = "Tanggal lahir '{$dateValue}' tidak valid (gunakan dd-mm-yyyy).";
                }
            }

            $emergency = false;
            $emergencyValue = strtolower(trim((string) ($rowData['is_emergency_contact'] ?? '')));
            if ($emergencyValue !== '') {
                if (in_array($emergencyValue, ['1', 'true', 'ya', 'y', 'yes', 'aktif'], true)) {
                    $emergency = true;
                } elseif (in_array($emergencyValue, ['0', 'false', 'tidak', 't', 'no', 'nonaktif'], true)) {
                    $emergency = false;
                } else {
                    $rowErrors[] = "is_emergency_contact '{$emergencyValue}' harus 1/0 atau ya/tidak.";
                }
            }

            $idNumber = trim((string) ($rowData['family_id_number'] ?? ''));
            if ($idNumber !== '') {
                $existingOwner = $usedIdNumbers[$idNumber] ?? null;
                if ($existingOwner !== null && $existingOwner !== $familyId) {
                    $rowErrors[] = "NIK anggota '{$idNumber}' sudah digunakan data keluarga lain (ID {$existingOwner}).";
                }

                if (isset($batchIdNumbers[$idNumber])) {
                    $rowErrors[] = "NIK anggota '{$idNumber}' duplikat di file import (baris {$batchIdNumbers[$idNumber]}).";
                }
                $batchIdNumbers[$idNumber] = $lineNumber;
            }

            if ($rowErrors !== []) {
                $displayName = $familyName !== '' ? $familyName : ($nippamValue !== '' ? $nippamValue : 'N/A');
                $errors[] = "Baris {$lineNumber} ({$displayName}): ".implode(', ', $rowErrors);

                continue;
            }

            $processed[] = [
                'row' => $rowData,
                'line_number' => $lineNumber,
                'is_new' => $isNew,
                'family_id' => $familyId,
                'employee_id' => (int) $employee->id,
                'employee_name' => $employee->name,
                'relationship_id' => (int) $relationship->id,
                'relationship_name' => $relationship->name,
                'family_name' => $familyName,
                'family_gender' => $gender,
                'family_id_number' => $idNumber !== '' ? $idNumber : null,
                'family_place_birth' => self::nullable($rowData['family_place_birth'] ?? null),
                'family_date_birth' => $dateBirth,
                'family_address' => self::nullable($rowData['family_address'] ?? null),
                'family_phone' => self::nullable($rowData['family_phone'] ?? null),
                'is_emergency_contact' => $emergency,
            ];
        }

        if ($errors !== []) {
            return [
                'ok' => false,
                'message' => 'Import dibatalkan: ditemukan '.count($errors).' kesalahan data.',
                'errors' => $errors,
                'warnings' => $warnings,
                'total' => count($processed),
                'new' => 0,
                'update' => 0,
            ];
        }

        if ($processed === []) {
            return self::failure('Tidak ada baris data keluarga yang bisa diimpor.');
        }

        Cache::put(self::previewKey($userId), [
            'processed_data' => $processed,
            'warnings' => $warnings,
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $userId,
        ], now()->addMinutes(60));

        Cache::forget(self::executionKey($userId));

        $newCount = count(array_filter($processed, fn ($item) => (bool) $item['is_new']));

        return [
            'ok' => true,
            'message' => 'Preview import data keluarga siap diperiksa.',
            'errors' => [],
            'warnings' => $warnings,
            'total' => count($processed),
            'new' => $newCount,
            'update' => count($processed) - $newCount,
        ];
    }

    /**
     * @return array{created: int, updated: int}
     */
    public static function commit(array $rows, int $userId): array
    {
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, $userId, &$created, &$updated): void {
            foreach ($rows as $item) {
                $data = [
                    'employees_id' => $item['employee_id'],
                    'master_employee_families_id' => $item['relationship_id'],
                    'family_name' => $item['family_name'],
                    'family_gender' => $item['family_gender'],
                    'family_id_number' => $item['family_id_number'],
                    'family_place_birth' => $item['family_place_birth'],
                    'family_date_birth' => $item['family_date_birth'],
                    'family_address' => $item['family_address'],
                    'family_phone' => $item['family_phone'],
                    'is_emergency_contact' => $item['is_emergency_contact'],
                    'users_id' => $userId,
                ];

                if ($item['is_new']) {
                    EmployeeFamily::query()->create($data);
                    $created++;

                    continue;
                }

                $family = EmployeeFamily::query()->find($item['family_id']);

                if (! $family) {
                    throw new \RuntimeException("Data keluarga ID {$item['family_id']} tidak ditemukan.");
                }

                $family->fill($data)->save();
                $updated++;
            }
        });

        return ['created' => $created, 'updated' => $updated];
    }

    public static function previewKey(int $userId): string
    {
        return "employee_family_import_preview_user_{$userId}";
    }

    public static function executionKey(int $userId): string
    {
        return "employee_family_import_execution_user_{$userId}";
    }

    public static function getPreview(int $userId): array
    {
        return Cache::get(self::previewKey($userId), []);
    }

    public static function forgetPreview(int $userId): void
    {
        Cache::forget(self::previewKey($userId));
    }

    public static function getExecution(int $userId): array
    {
        return Cache::get(self::executionKey($userId), []);
    }

    public static function setExecution(array $payload, int $userId): void
    {
        Cache::put(self::executionKey($userId), $payload, now()->addHours(6));
    }

    private static function failure(string $message): array
    {
        return [
            'ok' => false,
            'message' => $message,
            'errors' => [],
            'warnings' => [],
            'total' => 0,
            'new' => 0,
            'update' => 0,
        ];
    }

    private static function instructionRow(): array
    {
        return array_map(fn (string $header) => self::INSTRUCTIONS[$header] ?? '', self::HEADERS);
    }

    private static function sampleRow(): array
    {
        $employee = Employee::query()->whereNotNull('nippam')->orderBy('name')->first(['id', 'nippam', 'name']);
        $relationship = MasterEmployeeFamily::query()->orderBy('name')->first(['id', 'name']);

        return [
            '',
            $employee?->id ?? '',
            $employee?->nippam ?? 'NIPPAM',
            $employee?->name ?? 'Nama pegawai',
            $relationship?->name ?? 'Istri',
            'Nama anggota keluarga',
            'female',
            '',
            'Purbalingga',
            '01-01-1990',
            'Alamat lengkap',
            '081234567890',
            '0',
        ];
    }

    private static function readRows(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'csv' || $extension === 'txt') {
            $handle = fopen($path, 'r');

            if ($handle === false) {
                throw new \RuntimeException('Gagal membaca file CSV.');
            }

            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = str_contains((string) $firstLine, ';') && ! str_contains((string) $firstLine, ',') ? ';' : ',';

            $rows = [];
            while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                $rows[] = $row;
            }
            fclose($handle);

            return $rows;
        }

        if (! in_array($extension, ['xls', 'xlsx'], true)) {
            throw new \RuntimeException('Format file tidak didukung. Gunakan CSV, XLS, atau XLSX.');
        }

        $reader = IOFactory::createReader($extension === 'xls' ? 'Xls' : 'Xlsx');
        $reader->setReadDataOnly(true);

        if (method_exists($reader, 'setReadEmptyCells')) {
            $reader->setReadEmptyCells(false);
        }

        if ($extension === 'xlsx' && method_exists($reader, 'setIgnoreRowsWithNoCells')) {
            $reader->setIgnoreRowsWithNoCells(true);
        }

        $reader->setLoadSheetsOnly('Data Import');
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getSheetByName('Data Import');

        if ($sheet === null) {
            $spreadsheet->disconnectWorksheets();
            $reader->setLoadAllSheets();
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);
        }

        $rows = $sheet->toArray('', true, false, false);
        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    private static function parseDate(string $value): ?string
    {
        if (is_numeric($value)) {
            try {
                return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        foreach (['d-m-Y', 'd/m/Y', 'd.m.Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
