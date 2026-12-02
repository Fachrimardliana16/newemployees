<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterSubDepartment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeImportExport
{
    private static function getEmployeeImportHeaders(): array
    {
        return [
            'id',
            'nippam',
            'pin',
            'name',
            'gender',
            'place_birth',
            'date_birth',
            'religion',
            'marital_status',
            'blood_type',
            'email',
            'office_email',
            'phone_number',
            'id_number',
            'familycard_number',
            'npwp_number',
            'bank_account_number',
            'bpjs_tk_number',
            'bpjs_tk_status',
            'bpjs_kes_number',
            'bpjs_kes_status',
            'bpjs_kes_class',
            'rek_dplk_pribadi',
            'rek_dplk_bersama',
            'dapenma_number',
            'dapenma_phdp',
            'dapenma_status',
            'address',
            'work_unit_type',
            'work_unit_name',
            'sub_department_name',
            'position_name',
            'employment_status_name',
            'education_name',
            'grade_name',
            'mkg_years',
            'agreement_type_name',
            'entry_date',
            'probation_appointment_date',
            'leave_balance',
            'agreement_date_start',
            'agreement_date_end',
            'grade_date_start',
            'grade_date_end',
            'periodic_salary_date_start',
            'periodic_salary_date_end',
        ];
    }

    public static function getEmployeeImportColumnLabels(): array
    {
        return [
            'id' => 'ID Pegawai',
            'nippam' => 'NIPPAM',
            'pin' => 'PIN Absensi',
            'name' => 'Nama Pegawai',
            'gender' => 'Jenis Kelamin',
            'place_birth' => 'Tempat Lahir',
            'date_birth' => 'Tanggal Lahir',
            'religion' => 'Agama',
            'marital_status' => 'Status Perkawinan',
            'blood_type' => 'Golongan Darah',
            'email' => 'Email Pribadi',
            'office_email' => 'Email Kantor',
            'phone_number' => 'No. HP',
            'id_number' => 'NIK (KTP)',
            'familycard_number' => 'No. Kartu Keluarga',
            'npwp_number' => 'NPWP',
            'bank_account_number' => 'No. Rekening',
            'bpjs_tk_number' => 'No. BPJS TK',
            'bpjs_tk_status' => 'Status BPJS TK',
            'bpjs_kes_number' => 'No. BPJS Kesehatan',
            'bpjs_kes_status' => 'Status BPJS Kesehatan',
            'bpjs_kes_class' => 'Kelas BPJS Kesehatan',
            'rek_dplk_pribadi' => 'Rek DPLK Pribadi',
            'rek_dplk_bersama' => 'Rek DPLK Bersama',
            'dapenma_number' => 'No. Dapenma',
            'dapenma_phdp' => 'PHDP Dapenma',
            'dapenma_status' => 'Status Dapenma',
            'address' => 'Alamat',
            'work_unit_type' => 'Tipe Unit Kerja',
            'work_unit_name' => 'Nama Unit Kerja',
            'sub_department_name' => 'Sub Departemen',
            'position_name' => 'Jabatan',
            'employment_status_name' => 'Status Kepegawaian',
            'education_name' => 'Pendidikan',
            'grade_name' => 'Golongan',
            'mkg_years' => 'MKG (Tahun)',
            'agreement_type_name' => 'Jenis Perjanjian',
            'entry_date' => 'Tanggal Masuk',
            'probation_appointment_date' => 'TMT Calon Pegawai',
            'leave_balance' => 'Saldo Cuti',
            'agreement_date_start' => 'Mulai Perjanjian',
            'agreement_date_end' => 'Akhir Perjanjian',
            'grade_date_start' => 'Mulai Golongan',
            'grade_date_end' => 'Akhir Golongan',
            'periodic_salary_date_start' => 'Mulai Gaji Berkala',
            'periodic_salary_date_end' => 'Akhir Gaji Berkala',
        ];
    }

    public static function getEmployeeImportDateColumns(): array
    {
        return [
            'date_birth',
            'entry_date',
            'probation_appointment_date',
            'agreement_date_start',
            'agreement_date_end',
            'grade_date_start',
            'grade_date_end',
            'periodic_salary_date_start',
            'periodic_salary_date_end',
        ];
    }

    public static function formatEmployeeImportPreviewValue(string $column, mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $valueString = trim((string) $value);
        if ($valueString === '') {
            return '';
        }

        if (in_array($column, static::getEmployeeImportDateColumns(), true)) {
            $normalizedDate = static::normalizeEmployeeImportDate($value);
            if ($normalizedDate !== null) {
                return \Carbon\Carbon::parse($normalizedDate)->format('d-m-Y');
            }
        }

        return $valueString;
    }

    private static function getEmployeeImportInstructionRow(): array
    {
        return [
            'KOSONGKAN untuk pegawai baru / ISI ID untuk update',
            'Opsional (otomatis jika kosong)',
            'Opsional, angka 1-999 (auto-generate jika kosong)',
            'Wajib',
            'male / female',
            'Disarankan diisi',
            'dd-mm-yyyy',
            'Opsional',
            'single / married / divorced / widowed',
            'Opsional (A/B/O/AB)',
            'Email valid',
            'Email kantor valid',
            'No HP / Telp',
            '16 digit',
            '16 digit',
            'Format: 12.345.678.9-012.345',
            'Angka / teks rekening',
            'Angka',
            'Aktif / Non-Aktif',
            'Angka',
            'Aktif / Non-Aktif',
            'Kelas 1 / Kelas 2 / Kelas 3',
            'Angka',
            'Angka',
            'Opsional',
            'Angka',
            'Aktif / Non-Aktif',
            'Alamat lengkap',
            'bagian / cabang / unit',
            'Nama unit atau ID master unit',
            'Nama atau ID',
            'Nama atau ID',
            'Nama atau ID',
            'Nama atau ID',
            'Nama atau ID',
            'MKG (tahun) atau ID',
            'Nama atau ID',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
            'Angka, default 12',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
            'dd-mm-yyyy',
        ];
    }

    private static function buildEmployeeImportInstructionMap(array $headers): array
    {
        $instructionRow = static::getEmployeeImportInstructionRow();
        $instructionByHeader = [];

        foreach ($headers as $index => $header) {
            $headerKey = strtolower(trim((string) $header));
            if ($headerKey === '') {
                continue;
            }

            $instructionByHeader[$headerKey] = static::normalizeEmployeeImportCellValue($instructionRow[$index] ?? '');
        }

        return $instructionByHeader;
    }

    private static function isEmployeeImportInstructionRow(array $rowData, array $instructionByHeader): bool
    {
        if (empty($instructionByHeader)) {
            return false;
        }

        $idCell = static::normalizeEmployeeImportCellValue($rowData['id'] ?? '');
        $nameCell = static::normalizeEmployeeImportCellValue($rowData['name'] ?? '');

        if (
            $idCell !== '' &&
            str_contains($idCell, 'kosongkan') &&
            (str_contains($idCell, 'pegawai baru') || str_contains($idCell, 'untuk update')) &&
            $nameCell === 'wajib'
        ) {
            return true;
        }

        $comparableFieldCount = 0;
        $matchedFieldCount = 0;

        foreach ($instructionByHeader as $header => $instructionValue) {
            if ($instructionValue === '') {
                continue;
            }

            $comparableFieldCount++;
            $rowValue = static::normalizeEmployeeImportCellValue($rowData[$header] ?? '');

            if ($rowValue === $instructionValue) {
                $matchedFieldCount++;
            }
        }

        if ($comparableFieldCount === 0) {
            return false;
        }

        $matchRatio = $matchedFieldCount / $comparableFieldCount;

        return $matchRatio >= 0.8;
    }

    private static function normalizeEmployeeImportCellValue($value): string
    {
        $normalized = (string) $value;
        $normalized = str_replace("\xEF\xBB\xBF", '', $normalized);
        $normalized = str_replace("\xC2\xA0", ' ', $normalized);
        $normalized = trim($normalized);
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return strtolower($normalized);
    }

    private static function buildEmployeeImportDuplicateMessage(string $errorMessage): string
    {
        if (!preg_match("/Duplicate entry '(.+?)' for key '([^']+)'/i", $errorMessage, $matches)) {
            return "Data ini sudah terdaftar (duplikasi nilai unik).";
        }

        $duplicateValue = $matches[1];
        $constraintKey = $matches[2];
        $lowerConstraintKey = strtolower($constraintKey);

        $columnLabels = [
            'pin' => 'PIN Absensi',
            'nippam' => 'NIPPAM',
            'office_email' => 'Email Kantor',
            'email' => 'Email',
            'username' => 'Username',
            'id_number' => 'NIK (KTP)',
        ];

        foreach ($columnLabels as $columnKey => $columnLabel) {
            if (str_contains($lowerConstraintKey, $columnKey)) {
                return "Duplikasi {$columnLabel}: '{$duplicateValue}' sudah digunakan pegawai lain.";
            }
        }

        return "Data duplikat terdeteksi pada constraint '{$constraintKey}' dengan nilai '{$duplicateValue}'.";
    }

    public static function getEmployeeImportPreviewCacheKey(?int $userId = null): string
    {
        $resolvedUserId = $userId ?? (auth()->id() ?? 0);
        return "employee_import_preview_payload_user_{$resolvedUserId}";
    }

    public static function getEmployeeImportPreviewPayload(?int $userId = null): array
    {
        return Cache::get(static::getEmployeeImportPreviewCacheKey($userId), []);
    }

    public static function getEmployeeImportExecutionCacheKey(?int $userId = null): string
    {
        $resolvedUserId = $userId ?? (auth()->id() ?? 0);
        return "employee_import_execution_payload_user_{$resolvedUserId}";
    }

    public static function getEmployeeImportExecutionPayload(?int $userId = null): array
    {
        return Cache::get(static::getEmployeeImportExecutionCacheKey($userId), []);
    }

    public static function setEmployeeImportExecutionPayload(array $payload, ?int $userId = null): void
    {
        Cache::put(
            static::getEmployeeImportExecutionCacheKey($userId),
            $payload,
            now()->addHours(6)
        );
    }

    public static function getEmployeeImportPreviewViewData(?int $userId = null): array
    {
        $previewPayload = static::getEmployeeImportPreviewPayload($userId);
        $executionPayload = static::getEmployeeImportExecutionPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];
        $warnings = $previewPayload['warnings'] ?? [];

        $headers = [];
        if (!empty($processedData)) {
            $headers = array_keys($processedData[0]['row'] ?? []);
        }

        $generatedAt = $previewPayload['generated_at'] ?? null;
        $generatedAtLabel = null;
        if (is_string($generatedAt) && trim($generatedAt) !== '') {
            try {
                $generatedAtLabel = \Carbon\Carbon::parse($generatedAt)
                    ->setTimezone('Asia/Jakarta')
                    ->format('d-m-Y H:i:s');
            } catch (\Throwable $e) {
                $generatedAtLabel = $generatedAt;
            }
        }

        return [
            'processedData' => $processedData,
            'warnings' => $warnings,
            'headers' => $headers,
            'columnLabels' => static::getEmployeeImportColumnLabels(),
            'execution' => $executionPayload,
            'summary' => [
                'total_rows' => count($processedData),
                'created' => count(array_filter($processedData, fn($item) => (bool) ($item['is_new'] ?? false))),
                'updated' => count(array_filter($processedData, fn($item) => !(bool) ($item['is_new'] ?? false))),
                'auto_pin' => count(array_filter($processedData, fn($item) => ($item['pin_source'] ?? 'input') === 'generated')),
            ],
            'generatedAt' => $generatedAt,
            'generatedAtLabel' => $generatedAtLabel,
        ];
    }

    private static function normalizeEmployeeImportDate(mixed $dateValue): ?string
    {
        if ($dateValue === null || $dateValue === '') {
            return null;
        }

        if (is_numeric($dateValue)) {
            try {
                return SpreadsheetDate::excelToDateTimeObject((float) $dateValue)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $dateString = trim((string) $dateValue);
        if ($dateString === '') {
            return null;
        }

        $formats = ['d-m-Y', 'd/m/Y', 'd.m.Y', 'Y-m-d'];
        foreach ($formats as $format) {
            try {
                $parsedDate = \Carbon\Carbon::createFromFormat($format, $dateString);
                if ($parsedDate !== false) {
                    return $parsedDate->format('Y-m-d');
                }
            } catch (\Exception $e) {
            }
        }

        return null;
    }

    public static function employeeImportTemplateCsv()
    {
        return static::downloadEmployeeImportTemplateCsv();
    }

    public static function employeeImportTemplateExcel()
    {
        return static::downloadEmployeeImportTemplateExcel();
    }

    /**
     * Baca file, validasi seluruh baris, dan simpan payload preview ke cache.
     *
     * @return array{ok: bool, message: string, errors: array<int, string>, warnings: array<int, string>, total: int, new: int, update: int}
     */
    public static function prepareEmployeeImportPreview(string $path, ?int $userId = null): array
    {
        $userId = $userId ?? (int) (auth()->id() ?? 0);

        try {
            $tempRows = static::readEmployeeImportRows($path);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'errors' => [], 'warnings' => [], 'total' => 0, 'new' => 0, 'update' => 0];
        }

        if (empty($tempRows)) {
            return ['ok' => false, 'message' => 'File tidak memiliki data untuk diproses.', 'errors' => [], 'warnings' => [], 'total' => 0, 'new' => 0, 'update' => 0];
        }

        $headerIndex = -1;
        $headers = [];

        foreach ($tempRows as $idx => $row) {
            $rowNormalized = array_map(function ($value) {
                return strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $value)));
            }, $row);

            if (in_array('id', $rowNormalized, true) || in_array('nippam', $rowNormalized, true) || in_array('name', $rowNormalized, true)) {
                $headerIndex = $idx;
                $headers = $rowNormalized;
                break;
            }
        }

        if ($headerIndex === -1) {
            return ['ok' => false, 'message' => 'Baris header (id, nippam, name) tidak ditemukan.', 'errors' => [], 'warnings' => [], 'total' => 0, 'new' => 0, 'update' => 0];
        }

        $dataRows = array_slice($tempRows, $headerIndex + 1);
        $instructionTemplateByHeader = static::buildEmployeeImportInstructionMap($headers);
        $headerCount = count($headers);

        $masterLookups = Cache::remember('employee_import_master_lookups', now()->addMinutes(15), function () {
            return [
                'units' => \App\Models\MasterDepartment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'sub_depts' => \App\Models\MasterSubDepartment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'positions' => \App\Models\MasterEmployeePosition::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'status' => \App\Models\MasterEmployeeStatusEmployment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'education' => \App\Models\MasterEmployeeEducation::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'grades' => \App\Models\MasterEmployeeGrade::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'mkg' => \App\Models\MasterEmployeeServiceGrade::query()
                    ->pluck('id', 'service_grade')
                    ->mapWithKeys(fn ($id, $serviceGrade) => [(string) $serviceGrade => (int) $id])
                    ->toArray(),
                'agreements' => \App\Models\MasterEmployeeAgreement::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
            ];
        });

        $mkgById = Cache::remember('employee_import_mkg_by_id', now()->addMinutes(15), function () {
            return \App\Models\MasterEmployeeServiceGrade::query()->pluck('id')->flip()->toArray();
        });

        $normalizeUniqueValue = function ($value, string $column): ?string {
            $normalizedValue = trim((string) $value);
            if ($normalizedValue === '') {
                return null;
            }

            if (in_array($column, ['email', 'office_email', 'username'], true)) {
                return strtolower($normalizedValue);
            }

            return $normalizedValue;
        };

        $uniqueLabels = [
            'pin' => 'PIN Absensi',
            'nippam' => 'NIPPAM',
            'email' => 'Email',
            'office_email' => 'Email Kantor',
            'username' => 'Username',
            'id_number' => 'NIK (KTP)',
        ];

        $uniques = ['pin' => [], 'nippam' => [], 'email' => [], 'office_email' => [], 'username' => []];
        $activeEmployeeIdByNippam = [];
        $employeePinsById = [];

        $employeeReferenceRows = \App\Models\Employee::withTrashed()
            ->get(['id', 'name', 'pin', 'nippam', 'email', 'office_email', 'username', 'deleted_at']);

        foreach ($employeeReferenceRows as $employee) {
            $isDeleted = $employee->deleted_at !== null;
            $employeeId = (int) $employee->id;

            $pinValue = $normalizeUniqueValue($employee->pin, 'pin');
            $employeePinsById[$employeeId] = $pinValue;
            if ($pinValue !== null) {
                $uniques['pin'][$pinValue] = ['id' => $employeeId, 'name' => $employee->name, 'is_deleted' => $isDeleted];
            }

            $nippamValue = $normalizeUniqueValue($employee->nippam, 'nippam');
            if ($nippamValue !== null) {
                $uniques['nippam'][$nippamValue] = ['id' => $employeeId, 'name' => $employee->name, 'is_deleted' => $isDeleted];

                if (! $isDeleted) {
                    $activeEmployeeIdByNippam[$nippamValue] = $employeeId;
                }
            }

            $emailValue = $normalizeUniqueValue($employee->email, 'email');
            if ($emailValue !== null) {
                $uniques['email'][$emailValue] = ['id' => $employeeId, 'name' => $employee->name, 'is_deleted' => $isDeleted];
            }

            $officeEmailValue = $normalizeUniqueValue($employee->office_email, 'office_email');
            if ($officeEmailValue !== null) {
                $uniques['office_email'][$officeEmailValue] = ['id' => $employeeId, 'name' => $employee->name, 'is_deleted' => $isDeleted];
            }

            $usernameValue = $normalizeUniqueValue($employee->username, 'username');
            if ($usernameValue !== null) {
                $uniques['username'][$usernameValue] = ['id' => $employeeId, 'name' => $employee->name, 'is_deleted' => $isDeleted];
            }
        }

        $fileProvidedPins = [];
        $normalizedImportRows = [];

        foreach ($dataRows as $idx => $row) {
            $actualRowInFile = $headerIndex + $idx + 2;

            if (empty($row)) {
                continue;
            }

            $rowWithKnownHeaders = array_slice($row, 0, $headerCount);
            $rowData = array_combine($headers, array_pad($rowWithKnownHeaders, $headerCount, ''));
            foreach ($rowData as $key => $value) {
                $rowData[$key] = trim((string) $value);
            }

            if (! array_filter($rowData, fn ($value) => $value !== '')) {
                continue;
            }

            if (static::isEmployeeImportInstructionRow($rowData, $instructionTemplateByHeader)) {
                continue;
            }

            $normalizedImportRows[] = ['line_number' => $actualRowInFile, 'row' => $rowData];

            $providedPin = $normalizeUniqueValue($rowData['pin'] ?? '', 'pin');
            if ($providedPin !== null) {
                $fileProvidedPins[$providedPin] = true;
            }
        }

        $reservedNumericPins = [];

        foreach (array_keys($uniques['pin']) as $existingPin) {
            if (! ctype_digit((string) $existingPin)) {
                continue;
            }

            $numericPin = (int) $existingPin;
            if ($numericPin >= 1 && $numericPin <= 999) {
                $reservedNumericPins[$numericPin] = true;
            }
        }

        foreach (array_keys($fileProvidedPins) as $providedPin) {
            if (! ctype_digit((string) $providedPin)) {
                continue;
            }

            $numericPin = (int) $providedPin;
            if ($numericPin >= 1 && $numericPin <= 999) {
                $reservedNumericPins[$numericPin] = true;
            }
        }

        $nextAutoGeneratedPin = 1;
        $generateAutoPin = function () use (&$reservedNumericPins, &$nextAutoGeneratedPin): ?string {
            while ($nextAutoGeneratedPin <= 999 && isset($reservedNumericPins[$nextAutoGeneratedPin])) {
                $nextAutoGeneratedPin++;
            }

            if ($nextAutoGeneratedPin > 999) {
                return null;
            }

            $generatedPin = (string) $nextAutoGeneratedPin;
            $reservedNumericPins[$nextAutoGeneratedPin] = true;
            $nextAutoGeneratedPin++;

            return $generatedPin;
        };

        $errors = [];
        $warnings = [];
        $processedData = [];
        $batchUniques = ['pin' => [], 'nippam' => [], 'email' => [], 'office_email' => [], 'username' => [], 'id_number' => []];

        foreach ($normalizedImportRows as $importRow) {
            $actualRowInFile = $importRow['line_number'];
            $rowData = $importRow['row'];

            $rowErrors = [];
            if (empty($rowData['name'])) {
                $rowErrors[] = 'Nama wajib diisi';
            }

            $resolvedEmployeeId = null;
            $rowIdValue = trim((string) ($rowData['id'] ?? ''));
            if ($rowIdValue !== '') {
                if (! ctype_digit($rowIdValue)) {
                    $rowErrors[] = "ID '{$rowIdValue}' tidak valid (harus angka).";
                } else {
                    $resolvedEmployeeId = (int) $rowIdValue;
                }
            } else {
                $nippamForFallbackUpdate = $normalizeUniqueValue($rowData['nippam'] ?? '', 'nippam');
                if ($nippamForFallbackUpdate !== null && isset($activeEmployeeIdByNippam[$nippamForFallbackUpdate])) {
                    $resolvedEmployeeId = (int) $activeEmployeeIdByNippam[$nippamForFallbackUpdate];
                    $rowData['id'] = (string) $resolvedEmployeeId;
                }

                if ($resolvedEmployeeId === null) {
                    foreach (['email', 'office_email', 'username'] as $identityColumn) {
                        $identityValue = $normalizeUniqueValue($rowData[$identityColumn] ?? '', $identityColumn);
                        $identityMatch = $identityValue !== null ? ($uniques[$identityColumn][$identityValue] ?? null) : null;

                        if ($identityMatch && empty($identityMatch['is_deleted'])) {
                            $resolvedEmployeeId = (int) $identityMatch['id'];
                            $rowData['id'] = (string) $resolvedEmployeeId;
                            break;
                        }
                    }
                }
            }

            $isNewRow = empty($rowData['id']);
            $existingEmployeePin = $resolvedEmployeeId !== null ? ($employeePinsById[$resolvedEmployeeId] ?? null) : null;

            $smartLookup = function ($key, $name) use ($masterLookups) {
                if (empty($name)) {
                    return null;
                }

                $search = strtolower(trim($name));
                if (isset($masterLookups[$key][$search])) {
                    return $masterLookups[$key][$search];
                }

                return is_numeric($name) ? (int) $name : null;
            };

            $unitName = $rowData['work_unit_name'] ?? '';
            $unitType = strtolower($rowData['work_unit_type'] ?? '');
            $deptId = $bagianId = $cabangId = $unitId = null;

            if (! empty($unitName)) {
                $unitKey = strtolower(trim($unitName));
                if (isset($masterLookups['units'][$unitKey])) {
                    $deptId = $masterLookups['units'][$unitKey];
                } elseif (is_numeric($unitName)) {
                    $deptId = (int) $unitName;
                }

                if (! $deptId) {
                    $rowErrors[] = "Unit Kerja '{$unitName}' ({$unitType}) tidak ditemukan";
                } elseif ($unitType === 'bagian') {
                    $bagianId = $deptId;
                } elseif ($unitType === 'cabang') {
                    $cabangId = $deptId;
                } elseif ($unitType === 'unit') {
                    $unitId = $deptId;
                }
            }

            $subDeptId = $smartLookup('sub_depts', $rowData['sub_department_name'] ?? '');
            $posId = $smartLookup('positions', $rowData['position_name'] ?? '');
            $statusId = $smartLookup('status', $rowData['employment_status_name'] ?? '');
            $eduId = $smartLookup('education', $rowData['education_name'] ?? '');
            $gradeId = $smartLookup('grades', $rowData['grade_name'] ?? '');
            $agreementId = $smartLookup('agreements', $rowData['agreement_type_name'] ?? '');

            $checkUnique = function (string $column, $value, string $source = 'input') use (
                &$rowErrors,
                &$batchUniques,
                $uniques,
                $uniqueLabels,
                $normalizeUniqueValue,
                $resolvedEmployeeId,
                $actualRowInFile
            ) {
                $normalizedValue = $normalizeUniqueValue($value, $column);
                if ($normalizedValue === null) {
                    return;
                }

                $label = $uniqueLabels[$column] ?? strtoupper($column);

                if (isset($uniques[$column][$normalizedValue])) {
                    $existingRecord = $uniques[$column][$normalizedValue];
                    if ((int) $existingRecord['id'] !== (int) ($resolvedEmployeeId ?? 0)) {
                        $archivedSuffix = $existingRecord['is_deleted'] ? ' (arsip)' : '';
                        $rowErrors[] = "{$label} '{$normalizedValue}' sudah digunakan oleh '{$existingRecord['name']}' (ID {$existingRecord['id']}){$archivedSuffix}";

                        return;
                    }
                }

                if (isset($batchUniques[$column][$normalizedValue])) {
                    $previousEntry = $batchUniques[$column][$normalizedValue];
                    if ((int) ($previousEntry['target_employee_id'] ?? 0) !== (int) ($resolvedEmployeeId ?? 0)) {
                        $sourceSuffix = ($column === 'pin' && (($previousEntry['source'] ?? 'input') === 'generated' || $source === 'generated'))
                            ? ' (termasuk PIN otomatis)'
                            : '';
                        $rowErrors[] = "{$label} '{$normalizedValue}' duplikat di file import (baris {$previousEntry['line']} dan {$actualRowInFile}){$sourceSuffix}";

                        return;
                    }
                }

                $batchUniques[$column][$normalizedValue] = [
                    'line' => $actualRowInFile,
                    'target_employee_id' => $resolvedEmployeeId,
                    'source' => $source,
                ];
            };

            $providedPin = $normalizeUniqueValue($rowData['pin'] ?? '', 'pin');
            $effectivePin = $providedPin;
            $pinSource = 'input';

            if ($effectivePin === null) {
                if ($existingEmployeePin !== null) {
                    $effectivePin = $existingEmployeePin;
                    $pinSource = 'existing';
                } else {
                    $effectivePin = $generateAutoPin();
                    if ($effectivePin === null) {
                        $rowErrors[] = 'PIN otomatis tidak tersedia. Rentang PIN 1-999 sudah penuh.';
                    } else {
                        $pinSource = 'generated';
                    }
                }
            }

            if ($effectivePin !== null) {
                $checkUnique('pin', $effectivePin, $pinSource);
            }

            $checkUnique('nippam', $rowData['nippam'] ?? '');
            $checkUnique('email', $rowData['email'] ?? '');
            $checkUnique('office_email', $rowData['office_email'] ?? '');
            $checkUnique('username', $rowData['username'] ?? '');
            $checkUnique('id_number', $rowData['id_number'] ?? '');

            $mkgValue = trim($rowData['mkg_years'] ?? '');
            $mkgId = null;
            if ($mkgValue !== '') {
                if (isset($masterLookups['mkg'][(string) $mkgValue])) {
                    $mkgId = $masterLookups['mkg'][$mkgValue];
                } elseif (is_numeric($mkgValue) && isset($mkgById[(int) $mkgValue])) {
                    $mkgId = (int) $mkgValue;
                } else {
                    $displayName = ($rowData['name'] ?? null) ?: ($rowData['nippam'] ?? 'N/A');
                    $warnings[] = "Baris {$actualRowInFile} ({$displayName}): MKG '{$mkgValue}' tidak ditemukan, diset kosong.";
                }
            }

            if (! empty($rowErrors)) {
                $displayName = ($rowData['name'] ?? null) ?: ($rowData['nippam'] ?? 'N/A');
                $errors[] = "Baris {$actualRowInFile} ({$displayName}): ".implode(', ', $rowErrors);
            }

            $processedData[] = [
                'row' => $rowData,
                'line_number' => $actualRowInFile,
                'is_new' => $isNewRow,
                'effective_pin' => $effectivePin,
                'pin_source' => $pinSource,
                'ids' => [
                    'dept_id' => $deptId,
                    'bagian_id' => $bagianId,
                    'cabang_id' => $cabangId,
                    'unit_id' => $unitId,
                    'sub_dept_id' => $subDeptId,
                    'pos_id' => $posId,
                    'status_id' => $statusId,
                    'edu_id' => $eduId,
                    'grade_id' => $gradeId,
                    'mkg_id' => $mkgId,
                    'agreement_id' => $agreementId,
                ],
            ];
        }

        if (! empty($errors)) {
            return [
                'ok' => false,
                'message' => 'Import dibatalkan: ditemukan '.count($errors).' kesalahan data.',
                'errors' => array_map(fn ($error) => strip_tags((string) $error), $errors),
                'warnings' => $warnings,
                'total' => count($processedData),
                'new' => 0,
                'update' => 0,
            ];
        }

        $previewPayload = [
            'processed_data' => $processedData,
            'warnings' => $warnings,
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $userId,
        ];

        Cache::put(static::getEmployeeImportPreviewCacheKey($userId), $previewPayload, now()->addMinutes(60));
        Cache::forget(static::getEmployeeImportExecutionCacheKey($userId));

        $newCount = count(array_filter($processedData, fn ($item) => (bool) ($item['is_new'] ?? false)));

        return [
            'ok' => true,
            'message' => 'Preview import siap diperiksa.',
            'errors' => [],
            'warnings' => $warnings,
            'total' => count($processedData),
            'new' => $newCount,
            'update' => count($processedData) - $newCount,
        ];
    }

    /**
     * @return array{ok: bool, message: string, total: int, status: string}
     */
    public static function queueEmployeeImport(?int $userId = null): array
    {
        $userId = $userId ?? (int) (auth()->id() ?? 0);
        $previewPayload = static::getEmployeeImportPreviewPayload($userId);
        $processedData = $previewPayload['processed_data'] ?? [];

        if (empty($processedData)) {
            return ['ok' => false, 'message' => 'Preview import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.', 'total' => 0, 'status' => 'missing'];
        }

        $executionPayload = static::getEmployeeImportExecutionPayload($userId);
        $executionStatus = $executionPayload['status'] ?? null;

        if (in_array($executionStatus, ['queued', 'processing'], true)) {
            return ['ok' => false, 'message' => 'Import sebelumnya masih diproses. Mohon tunggu hingga selesai.', 'total' => count($processedData), 'status' => (string) $executionStatus];
        }

        $totalRows = count($processedData);

        static::setEmployeeImportExecutionPayload([
            'status' => 'queued',
            'queued_at' => now()->toIso8601String(),
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'created' => 0,
            'updated' => 0,
            'warning_count' => count($previewPayload['warnings'] ?? []),
        ], $userId);

        \App\Jobs\ProcessEmployeeImportJob::dispatch($userId, 0, 25);

        return ['ok' => true, 'message' => "{$totalRows} baris data dimasukkan ke antrian import.", 'total' => $totalRows, 'status' => 'queued'];
    }

    public static function employeeExportCsvResponse(array $ids)
    {
        $records = Employee::query()
            ->whereIn('id', array_map('intval', $ids))
            ->with(['position', 'employmentStatus', 'education', 'grade', 'serviceGrade', 'agreement', 'department', 'subDepartment', 'bagian', 'cabang', 'unit'])
            ->orderBy('name')
            ->get();

        $headers = array_keys(static::getEmployeeImportColumnLabels());
        $user = Auth::user();
        $canFinance = PanelContext::canViewEmployeeFinance($user);
        $canAttendance = PanelContext::canViewEmployeeAttendance($user);

        $maskedColumns = array_fill_keys([
            'pin',
            'id_number',
            'familycard_number',
            'npwp_number',
            'bank_account_number',
            'bpjs_tk_number',
            'bpjs_tk_status',
            'bpjs_kes_number',
            'bpjs_kes_status',
            'bpjs_kes_class',
            'rek_dplk_pribadi',
            'rek_dplk_bersama',
            'dapenma_number',
            'dapenma_phdp',
            'dapenma_status',
        ], true);

        if ($canFinance) {
            unset(
                $maskedColumns['id_number'],
                $maskedColumns['familycard_number'],
                $maskedColumns['npwp_number'],
                $maskedColumns['bank_account_number'],
                $maskedColumns['bpjs_tk_number'],
                $maskedColumns['bpjs_tk_status'],
                $maskedColumns['bpjs_kes_number'],
                $maskedColumns['bpjs_kes_status'],
                $maskedColumns['bpjs_kes_class'],
                $maskedColumns['rek_dplk_pribadi'],
                $maskedColumns['rek_dplk_bersama'],
                $maskedColumns['dapenma_number'],
                $maskedColumns['dapenma_phdp'],
                $maskedColumns['dapenma_status'],
            );
        }

        if ($canAttendance) {
            unset($maskedColumns['pin']);
        }

        return response()->streamDownload(function () use ($records, $headers, $maskedColumns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);

            foreach ($records as $record) {
                $unitType = '';
                $unitName = '';

                if ($record->bagian_id) {
                    $unitType = 'bagian';
                    $unitName = $record->bagian->name ?? '';
                } elseif ($record->cabang_id) {
                    $unitType = 'cabang';
                    $unitName = $record->cabang->name ?? '';
                } elseif ($record->unit_id) {
                    $unitType = 'unit';
                    $unitName = $record->unit->name ?? '';
                } elseif ($record->departments_id) {
                    $unitType = 'bagian';
                    $unitName = $record->department->name ?? '';
                }

                $values = [
                    'id' => $record->id,
                    'nippam' => $record->nippam,
                    'pin' => $record->pin,
                    'name' => $record->name,
                    'gender' => $record->gender,
                    'place_birth' => $record->place_birth,
                    'date_birth' => $record->date_birth?->format('d-m-Y'),
                    'religion' => $record->religion,
                    'marital_status' => $record->marital_status,
                    'blood_type' => $record->blood_type,
                    'email' => $record->email,
                    'office_email' => $record->office_email,
                    'phone_number' => $record->phone_number,
                    'id_number' => $record->id_number,
                    'familycard_number' => $record->familycard_number,
                    'npwp_number' => $record->npwp_number,
                    'bank_account_number' => $record->bank_account_number,
                    'bpjs_tk_number' => $record->bpjs_tk_number,
                    'bpjs_tk_status' => $record->bpjs_tk_status,
                    'bpjs_kes_number' => $record->bpjs_kes_number,
                    'bpjs_kes_status' => $record->bpjs_kes_status,
                    'bpjs_kes_class' => $record->bpjs_kes_class,
                    'rek_dplk_pribadi' => $record->rek_dplk_pribadi,
                    'rek_dplk_bersama' => $record->rek_dplk_bersama,
                    'dapenma_number' => $record->dapenma_number,
                    'dapenma_phdp' => $record->dapenma_phdp,
                    'dapenma_status' => $record->dapenma_status,
                    'address' => $record->address,
                    'work_unit_type' => $unitType,
                    'work_unit_name' => $unitName,
                    'sub_department_name' => $record->subDepartment->name ?? $record->sub_department_id,
                    'position_name' => $record->position->name ?? $record->employee_position_id,
                    'employment_status_name' => $record->employmentStatus->name ?? $record->employment_status_id,
                    'education_name' => $record->education->name ?? $record->employee_education_id,
                    'grade_name' => $record->grade->name ?? $record->basic_salary_id,
                    'mkg_years' => $record->serviceGrade->service_grade ?? $record->employee_service_grade_id,
                    'agreement_type_name' => $record->agreement->name ?? $record->master_employee_agreement_id,
                    'entry_date' => $record->entry_date?->format('d-m-Y'),
                    'probation_appointment_date' => $record->probation_appointment_date?->format('d-m-Y'),
                    'leave_balance' => $record->leave_balance,
                    'agreement_date_start' => $record->agreement_date_start?->format('d-m-Y'),
                    'agreement_date_end' => $record->agreement_date_end?->format('d-m-Y'),
                    'grade_date_start' => $record->grade_date_start?->format('d-m-Y'),
                    'grade_date_end' => $record->grade_date_end?->format('d-m-Y'),
                    'periodic_salary_date_start' => $record->periodic_salary_date_start?->format('d-m-Y'),
                    'periodic_salary_date_end' => $record->periodic_salary_date_end?->format('d-m-Y'),
                ];

                $row = [];

                foreach ($headers as $header) {
                    $value = $maskedColumns[$header] ?? false
                        ? '***'
                        : ($values[$header] ?? '');

                    $row[] = static::sanitizeCsvCell($value);
                }

                fputcsv($file, $row);
            }

            fclose($file);
        }, 'export_pegawai_'.now()->format('YmdHis').'.csv');
    }

    private static function sanitizeCsvCell(mixed $value): string
    {
        $value = $value === null ? '' : (string) $value;

        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    public static function runEmployeeImportCommit(array $processedData, array $warnings, array $options = [], ?array &$meta = null): bool
    {
        if (empty($processedData)) {
            $meta = [
                'success' => false,
                'error' => 'Tidak ada data preview yang bisa disimpan.',
                'stats' => ['created' => 0, 'updated' => 0],
            ];
            return false;
        }

        $stats = ['created' => 0, 'updated' => 0];
        $currentRowName = 'N/A';
        $currentRowIndex = 0;
        $authId = (int) ($options['user_id'] ?? (auth()->id() ?? 1));
        if ($authId <= 0) {
            $authId = (int) (auth()->id() ?? 1);
        }
        $now = now();
        $defaultUserPassword = \Illuminate\Support\Facades\Hash::make('pdam891706');

        $targetUpdateIds = [];
        foreach ($processedData as $data) {
            $isNewRow = (bool) ($data['is_new'] ?? empty(($data['row']['id'] ?? null)));
            if ($isNewRow) {
                continue;
            }

            $targetEmployeeId = trim((string) ($data['row']['id'] ?? ''));
            if ($targetEmployeeId === '' || !ctype_digit($targetEmployeeId)) {
                continue;
            }

            $targetUpdateIds[] = (int) $targetEmployeeId;
        }

        $targetUpdateIds = array_values(array_unique($targetUpdateIds));
        $existingEmployeeById = [];
        if (!empty($targetUpdateIds)) {
            $existingEmployeeById = \App\Models\Employee::query()
                ->whereIn('id', $targetUpdateIds)
                ->get()
                ->keyBy('id')
                ->all();
        }

        try {
            \Spatie\Activitylog\Facades\Activity::withoutLogs(function () use (
                $processedData,
                &$stats,
                &$currentRowName,
                &$currentRowIndex,
                $authId,
                $now,
                $existingEmployeeById,
                $defaultUserPassword
            ) {
                \Illuminate\Support\Facades\DB::transaction(function () use (
                    $processedData,
                    &$stats,
                    &$currentRowName,
                    &$currentRowIndex,
                    $authId,
                    $now,
                    $existingEmployeeById,
                    $defaultUserPassword
                ) {
                    $canWriteFinance = PanelContext::canViewEmployeeFinance(
                        \App\Models\User::query()->find($authId)
                    );

                    foreach ($processedData as $data) {
                        $rowData = $data['row'];
                        $ids = $data['ids'];
                        $actualRowInFile = $data['line_number'];
                        $effectivePin = $data['effective_pin'] ?? null;

                        $currentRowName = $rowData['name'] ?? ($rowData['nippam'] ?? 'N/A');
                        $currentRowIndex = $actualRowInFile;

                        $isNew = (bool) ($data['is_new'] ?? empty($rowData['id']));
                        if ($isNew) {
                            $stats['created']++;
                        } else {
                            $stats['updated']++;
                        }

                        $clean = fn($val) => ($val === '' || $val === null) ? null : trim((string) $val);

                        $resolvedImportUser = null;

                        if ($isNew) {
                            $candidateEmail = $clean($rowData['email'] ?? null) ?: $clean($rowData['office_email'] ?? null);
                            $resolvedImportUser = $candidateEmail
                                ? \App\Models\User::query()->where('email', $candidateEmail)->first()
                                : null;

                            if (! $resolvedImportUser && ! empty($rowData['username'])) {
                                $resolvedImportUser = \App\Models\User::query()->where('username', trim((string) $rowData['username']))->first();
                            }

                            if (! $resolvedImportUser) {
                                $resolvedImportUser = \App\Models\User::create([
                                    'name' => $rowData['name'],
                                    'email' => $candidateEmail ?: 'pegawai_import_'.bin2hex(random_bytes(6)).'@pdam.com',
                                    'password' => $defaultUserPassword,
                                    'is_verified' => true,
                                ]);
                            }
                        }

                        $gender = strtolower(trim($rowData['gender'] ?? ''));
                        $gender = in_array($gender, ['male', 'female']) ? $gender : 'male';

                        $marital = strtolower(trim($rowData['marital_status'] ?? ''));
                        $marital = in_array($marital, ['single', 'married', 'divorced', 'widowed']) ? $marital : 'single';

                        $employeeData = [
                            'name' => $rowData['name'],
                            'pin' => $clean($effectivePin),
                            'gender' => $gender,
                            'religion' => $clean($rowData['religion'] ?? null),
                            'place_birth' => $clean($rowData['place_birth'] ?? null),
                            'date_birth' => static::normalizeEmployeeImportDate($rowData['date_birth'] ?? ''),
                            'marital_status' => $marital,
                            'blood_type' => $clean($rowData['blood_type'] ?? null),
                            'email' => $clean($rowData['email'] ?? null),
                            'office_email' => $clean($rowData['office_email'] ?? null),
                            'phone_number' => $clean($rowData['phone_number'] ?? null),
                            'id_number' => $clean($rowData['id_number'] ?? null),
                            'familycard_number' => $clean($rowData['familycard_number'] ?? null),
                            'npwp_number' => $clean($rowData['npwp_number'] ?? null),
                            'bank_account_number' => $clean($rowData['bank_account_number'] ?? null),
                            'bpjs_tk_number' => $clean($rowData['bpjs_tk_number'] ?? null),
                            'bpjs_tk_status' => $clean($rowData['bpjs_tk_status'] ?? 'Aktif'),
                            'bpjs_kes_number' => $clean($rowData['bpjs_kes_number'] ?? null),
                            'bpjs_kes_status' => $clean($rowData['bpjs_kes_status'] ?? 'Aktif'),
                            'bpjs_kes_class' => $clean($rowData['bpjs_kes_class'] ?? null),
                            'rek_dplk_pribadi' => $clean($rowData['rek_dplk_pribadi'] ?? null),
                            'rek_dplk_bersama' => $clean($rowData['rek_dplk_bersama'] ?? null),
                            'dapenma_number' => $clean($rowData['dapenma_number'] ?? null),
                            'dapenma_phdp' => (isset($rowData['dapenma_phdp']) && $rowData['dapenma_phdp'] !== '') ? $rowData['dapenma_phdp'] : null,
                            'dapenma_status' => $clean($rowData['dapenma_status'] ?? 'Aktif'),
                            'address' => $clean($rowData['address'] ?? null),
                            'departments_id' => $ids['dept_id'],
                            'bagian_id' => $ids['bagian_id'],
                            'cabang_id' => $ids['cabang_id'],
                            'unit_id' => $ids['unit_id'],
                            'sub_department_id' => $ids['sub_dept_id'],
                            'employee_position_id' => $ids['pos_id'],
                            'employment_status_id' => $ids['status_id'],
                            'employee_education_id' => $ids['edu_id'],
                            'basic_salary_id' => $ids['grade_id'],
                            'employee_service_grade_id' => $ids['mkg_id'],
                            'master_employee_agreement_id' => $ids['agreement_id'],
                            'entry_date' => static::normalizeEmployeeImportDate($rowData['entry_date'] ?? ''),
                            'probation_appointment_date' => static::normalizeEmployeeImportDate($rowData['probation_appointment_date'] ?? ''),
                            'leave_balance' => $rowData['leave_balance'] ?? 12,
                            'agreement_date_start' => static::normalizeEmployeeImportDate($rowData['agreement_date_start'] ?? ''),
                            'agreement_date_end' => static::normalizeEmployeeImportDate($rowData['agreement_date_end'] ?? ''),
                            'grade_date_start' => static::normalizeEmployeeImportDate($rowData['grade_date_start'] ?? ''),
                            'grade_date_end' => static::normalizeEmployeeImportDate($rowData['grade_date_end'] ?? ''),
                            'periodic_salary_date_start' => static::normalizeEmployeeImportDate($rowData['periodic_salary_date_start'] ?? ''),
                            'periodic_salary_date_end' => static::normalizeEmployeeImportDate($rowData['periodic_salary_date_end'] ?? ''),
                        ];

                        if (! $canWriteFinance) {
                            foreach ([
                                'id_number',
                                'familycard_number',
                                'npwp_number',
                                'bank_account_number',
                                'bpjs_tk_number',
                                'bpjs_tk_status',
                                'bpjs_kes_number',
                                'bpjs_kes_status',
                                'bpjs_kes_class',
                                'rek_dplk_pribadi',
                                'rek_dplk_bersama',
                                'dapenma_number',
                                'dapenma_phdp',
                                'dapenma_status',
                            ] as $financeField) {
                                unset($employeeData[$financeField]);
                            }
                        }

                        if (!empty($rowData['nippam'])) {
                            $employeeData['nippam'] = $rowData['nippam'];
                        }

                        if ($resolvedImportUser !== null) {
                            $employeeData['users_id'] = $resolvedImportUser->id;
                        }

                        $employee = null;
                        $targetEmployeeId = trim((string) ($rowData['id'] ?? ''));
                        if (
                            !$isNew &&
                            $targetEmployeeId !== '' &&
                            ctype_digit($targetEmployeeId) &&
                            isset($existingEmployeeById[(int) $targetEmployeeId])
                        ) {
                            $employee = $existingEmployeeById[(int) $targetEmployeeId];
                            $employee->fill($employeeData);
                            $employee->save();
                        } else {
                            $employee = \App\Models\Employee::create($employeeData);
                        }

                        // Keep the existing account when a row is updated. For a
                        // new row, reuse a matching account before creating one,
                        // so importing never reassigns employees to the admin
                        // account and never duplicates known users.
                        if (empty($employee->users_id)) {
                            $candidateEmail = $employee->email ?: $employee->office_email;
                            $user = $candidateEmail
                                ? \App\Models\User::query()->where('email', $candidateEmail)->first()
                                : null;

                            if (! $user && $employee->username) {
                                $user = \App\Models\User::query()->where('username', $employee->username)->first();
                            }

                            if (! $user) {
                                $user = \App\Models\User::create([
                                    'name' => $employee->name,
                                    'email' => $candidateEmail ?: "pegawai_{$employee->id}@pdam.com",
                                    'password' => $defaultUserPassword,
                                    'is_verified' => true,
                                ]);
                            }

                            $employee->forceFill(['users_id' => $user->id])->saveQuietly();
                        }

                        if ($isNew) {
                            \App\Models\EmployeeAppointment::create([
                                'employee_id' => $employee->id,
                                'decision_letter_number' => 'SK-IMPORT-' . now()->format('YmdHis'),
                                'appointment_date' => $employee->entry_date ?: $now,
                                'new_employment_status_id' => $employee->employment_status_id ?: 1,
                                'employee_grade_id' => $employee->basic_salary_id,
                                'is_applied' => true,
                                'applied_at' => $now,
                                'users_id' => $authId,
                            ]);
                        }
                    }
                });
            });

            $meta = [
                'success' => true,
                'stats' => $stats,
                'error' => null,
                'row_index' => null,
                'row_name' => null,
            ];
            return true;
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $friendlyMessage = "Terjadi kesalahan sistem saat menyimpan data.";

            if (str_contains($errorMessage, 'Duplicate entry')) {
                $friendlyMessage = static::buildEmployeeImportDuplicateMessage($errorMessage);
            } elseif (str_contains($errorMessage, 'Data truncated')) {
                $friendlyMessage = "Format data tidak sesuai dengan batasan sistem (Data terlalu panjang atau pilihan tidak valid).";
            }

            \Illuminate\Support\Facades\Log::error("Import Error: {$errorMessage} | Row: {$currentRowIndex} | Name: {$currentRowName}");

            $meta = [
                'success' => false,
                'stats' => $stats,
                'error' => $friendlyMessage,
                'row_index' => $currentRowIndex,
                'row_name' => $currentRowName,
            ];
            return false;
        }
    }

    private static function getEmployeeImportSampleRow(): array
    {
        $edu = \App\Models\MasterEmployeeEducation::query()->orderBy('name')->first()?->name ?? 'S1';
        $pos = \App\Models\MasterEmployeePosition::query()->orderBy('name')->first()?->name ?? 'Staff';
        $grade = \App\Models\MasterEmployeeGrade::query()->orderBy('name')->first()?->name ?? 'A1';
        $status = \App\Models\MasterEmployeeStatusEmployment::query()->orderBy('name')->first()?->name ?? 'Pegawai Tetap';
        $dept = \App\Models\MasterDepartment::query()->orderBy('name')->first();
        $agreement = \App\Models\MasterEmployeeAgreement::query()->orderBy('name')->first()?->name ?? 'PKWTT';
        $mkg = (string) (\App\Models\MasterEmployeeServiceGrade::query()->orderBy('service_grade')->value('service_grade') ?? '0');

        return [
            '',
            '123456789',
            '101',
            'Budi Santoso',
            'male',
            'Jakarta',
            '30-01-1990',
            'Islam',
            'single',
            'O',
            'budi@example.com',
            'budi.pdam@example.com',
            '08123456789',
            '1234567890123456',
            '1234567890123456',
            '12.345.678.9-012.000',
            '1234567890',
            '00012345678',
            'Aktif',
            '0001234567890',
            'Aktif',
            'Kelas 1',
            '1234567890',
            '1234567890',
            '12345',
            '5000000',
            'Aktif',
            'Jl. Contoh No. 123',
            $dept?->type ?? 'bagian',
            $dept?->name ?? 'Bagian Umum',
            'Sub Bagian Umum',
            $pos,
            $status,
            $edu,
            $grade,
            $mkg,
            $agreement,
            '01-01-2024',
            '01-07-2024',
            '12',
            '01-01-2024',
            '31-12-2024',
            '01-01-2024',
            '01-01-2026',
            '01-01-2024',
            '01-01-2026',
        ];
    }

    private static function getEmployeeImportReferenceRows(): array
    {
        return [
            ['id', 'Opsional', 'Isi jika update pegawai lama, kosongkan untuk pegawai baru', 'Jika ID kosong tetapi NIPPAM cocok, data akan di-update otomatis berdasarkan NIPPAM'],
            ['name', 'Wajib', 'Nama lengkap pegawai', 'Jika kosong import ditolak'],
            ['pin', 'Opsional', 'Harus unik, angka 1-999', 'Jika kosong akan auto-generate dalam rentang 1-999'],
            ['nippam', 'Opsional', 'Harus unik jika diisi', 'Boleh kosong untuk auto-generate sistem; dipakai sebagai fallback update saat ID kosong'],
            ['gender', 'Disarankan', 'male / female', 'Jika tidak valid, default: male'],
            ['marital_status', 'Disarankan', 'single / married / divorced / widowed', 'Jika tidak valid, default: single'],
            ['date_birth dan kolom tanggal lain', 'Opsional', 'Format tanggal: dd-mm-yyyy', 'Juga menerima d/m/Y, d.m.Y, Y-m-d'],
            ['id_number', 'Opsional', '16 digit', 'Nomor KTP'],
            ['familycard_number', 'Opsional', '16 digit', 'Nomor Kartu Keluarga'],
            ['npwp_number', 'Opsional', 'Format: XX.XXX.XXX.X-XXX.XXX', 'Contoh: 12.345.678.9-012.345'],
            ['bpjs_tk_status / bpjs_kes_status / dapenma_status', 'Opsional', 'Aktif / Non-Aktif', 'Perhatikan ejaan'],
            ['bpjs_kes_class', 'Opsional', 'Kelas 1 / Kelas 2 / Kelas 3', 'Perhatikan spasi'],
            ['work_unit_type', 'Opsional', 'bagian / cabang / unit', 'Wajib konsisten jika work_unit_name diisi'],
            ['work_unit_name', 'Opsional', 'Nama unit kerja atau ID MasterDepartment', 'Jika tidak ditemukan import ditolak'],
            ['sub_department_name', 'Opsional', 'Nama sub-departemen atau ID', 'Mengacu ke master sub-departemen'],
            ['position_name', 'Opsional', 'Nama jabatan atau ID', 'Mengacu ke master jabatan'],
            ['employment_status_name', 'Opsional', 'Nama status pegawai atau ID', 'Mengacu ke master status'],
            ['education_name', 'Opsional', 'Nama pendidikan atau ID', 'Mengacu ke master pendidikan'],
            ['grade_name', 'Opsional', 'Nama golongan atau ID', 'Mengacu ke master golongan'],
            ['mkg_years', 'Opsional', 'MKG (service_grade) atau ID', 'Jika tidak ditemukan, diabaikan + warning'],
            ['agreement_type_name', 'Opsional', 'Nama jenis SK/perjanjian atau ID', 'Mengacu ke master agreement'],
            ['leave_balance', 'Opsional', 'Angka', 'Default: 12 jika kosong'],
        ];
    }

    private static function readEmployeeImportRows(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'csv') {
            $fileHandle = fopen($path, 'r');
            if ($fileHandle === false) {
                throw new \RuntimeException('Gagal membaca file CSV yang diunggah.');
            }

            $firstLine = fgets($fileHandle);
            rewind($fileHandle);
            $delimiter = (strpos((string) $firstLine, ';') !== false && strpos((string) $firstLine, ',') === false) ? ';' : ',';

            $rows = [];
            while (($row = fgetcsv($fileHandle, 0, $delimiter)) !== false) {
                $rows[] = $row;
            }
            fclose($fileHandle);

            return $rows;
        }

        if (!in_array($extension, ['xls', 'xlsx'], true)) {
            throw new \RuntimeException('Format file tidak didukung. Gunakan CSV, XLS, atau XLSX.');
        }

        $readerType = $extension === 'xls' ? 'Xls' : 'Xlsx';
        $reader = IOFactory::createReader($readerType);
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

    private static function downloadEmployeeImportTemplateCsv()
    {
        $headers = static::getEmployeeImportHeaders();
        $instructions = static::getEmployeeImportInstructionRow();
        $sample = static::getEmployeeImportSampleRow();

        $callback = function () use ($headers, $instructions, $sample) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $instructions);
            fputcsv($file, $sample);
            fclose($file);
        };

        return response()->streamDownload($callback, 'template_manajemen_pegawai.csv');
    }

    private static function downloadEmployeeImportTemplateExcel()
    {
        $headers = static::getEmployeeImportHeaders();
        $instructions = static::getEmployeeImportInstructionRow();
        $sample = static::getEmployeeImportSampleRow();
        $referenceRows = static::getEmployeeImportReferenceRows();

        $spreadsheet = new Spreadsheet();
        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle('Data Import');
        $dataSheet->fromArray($headers, null, 'A1');
        $dataSheet->fromArray($instructions, null, 'A2');
        $dataSheet->fromArray($sample, null, 'A3');

        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $dataSheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $dataSheet->getStyle("A1:{$lastColumn}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getFont()->getColor()->setARGB('FF92400E');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF3C7');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setWrapText(true);
        $dataSheet->freezePane('A2');
        $dataSheet->setAutoFilter("A1:{$lastColumn}1");

        for ($i = 1; $i <= count($headers); $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $dataSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');
        $referenceSheet->fromArray(['Kolom', 'Status', 'Aturan', 'Catatan'], null, 'A1');
        $referenceSheet->fromArray($referenceRows, null, 'A2');
        $referenceSheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $referenceSheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F766E');
        $referenceSheet->getStyle('A1:D200')->getAlignment()->setWrapText(true);

        $rowPointer = count($referenceRows) + 4;
        $referenceSheet->setCellValue("A{$rowPointer}", 'Referensi Data Master (bisa isi Nama atau ID)');
        $referenceSheet->getStyle("A{$rowPointer}")->getFont()->setBold(true);
        $rowPointer += 1;

        $appendMasterTable = function (string $title, array $headerRow, array $rows) use ($referenceSheet, &$rowPointer) {
            $referenceSheet->setCellValue("A{$rowPointer}", $title);
            $referenceSheet->getStyle("A{$rowPointer}")->getFont()->setBold(true);
            $rowPointer++;

            $referenceSheet->fromArray($headerRow, null, "A{$rowPointer}");
            $referenceSheet->getStyle("A{$rowPointer}:C{$rowPointer}")->getFont()->setBold(true);
            $rowPointer++;

            if (empty($rows)) {
                $referenceSheet->setCellValue("A{$rowPointer}", '-');
                $rowPointer += 2;
                return;
            }

            foreach ($rows as $row) {
                $referenceSheet->fromArray($row, null, "A{$rowPointer}");
                $rowPointer++;
            }

            $rowPointer++;
        };

        $appendMasterTable(
            'Master Unit Kerja',
            ['ID', 'Nama Unit', 'Tipe'],
            \App\Models\MasterDepartment::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, $m->type])->toArray()
        );
        $appendMasterTable(
            'Master Sub Departemen',
            ['ID', 'Nama Sub Departemen', ''],
            \App\Models\MasterSubDepartment::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Jabatan',
            ['ID', 'Nama Jabatan', ''],
            \App\Models\MasterEmployeePosition::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Status Pegawai',
            ['ID', 'Status', ''],
            \App\Models\MasterEmployeeStatusEmployment::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Pendidikan',
            ['ID', 'Pendidikan', ''],
            \App\Models\MasterEmployeeEducation::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Golongan',
            ['ID', 'Golongan', ''],
            \App\Models\MasterEmployeeGrade::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master MKG',
            ['ID', 'Service Grade', 'Deskripsi'],
            \App\Models\MasterEmployeeServiceGrade::query()->orderBy('service_grade')->get()->map(fn($m) => [$m->id, $m->service_grade, $m->desc])->toArray()
        );
        $appendMasterTable(
            'Master Jenis SK/Perjanjian',
            ['ID', 'Jenis SK', ''],
            \App\Models\MasterEmployeeAgreement::query()->orderBy('name')->get()->map(fn($m) => [$m->id, $m->name, ''])->toArray()
        );

        foreach (range('A', 'D') as $column) {
            $referenceSheet->getColumnDimension($column)->setAutoSize(true);
        }

        $exampleSheet = $spreadsheet->createSheet();
        $exampleSheet->setTitle('Contoh Pengisian');
        $exampleSheet->fromArray($headers, null, 'A1');
        $exampleSheet->fromArray($sample, null, 'A2');

        $updateSample = $sample;
        $updateSample[0] = '1';
        $updateSample[3] = 'Budi Santoso Update';
        $updateSample[10] = 'budi.update@example.com';
        $exampleSheet->fromArray($updateSample, null, 'A3');
        $exampleSheet->setCellValue('A5', 'Catatan: Baris 2 contoh data pegawai BARU (id kosong). Baris 3 contoh UPDATE (id diisi).');

        $exampleSheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $exampleSheet->getStyle("A1:{$lastColumn}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF7C3AED');
        $exampleSheet->freezePane('A2');
        for ($i = 1; $i <= count($headers); $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $exampleSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template_manajemen_pegawai.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

}
