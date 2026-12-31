<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeAppointment;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterSubDepartment;
use App\Models\User;
use App\Support\AppCache;
use App\Support\PanelContext;
use App\Support\SpreadsheetSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Activitylog\Facades\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EmployeeImportService
{
    /**
     * Per-process cache for account_user_id schema check.
     */
    private static ?bool $hasAccountUserIdColumn = null;

    /**
     * @return array<int, string>
     */
    public static function getEmployeeImportHeaders(): array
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

    /**
     * @return array<string, string>
     */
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

    /**
     * @return array<int, string>
     */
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
                return Carbon::parse($normalizedDate)->format('d-m-Y');
            }
        }

        return $valueString;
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
        if (! empty($processedData)) {
            $headers = array_keys($processedData[0]['row'] ?? []);
        }

        $generatedAt = $previewPayload['generated_at'] ?? null;
        $generatedAtLabel = null;
        if (is_string($generatedAt) && trim($generatedAt) !== '') {
            try {
                $generatedAtLabel = Carbon::parse($generatedAt)
                    ->setTimezone('Asia/Jakarta')
                    ->format('d-m-Y H:i:s');
            } catch (Throwable) {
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
                'created' => count(array_filter($processedData, fn ($item) => (bool) ($item['is_new'] ?? false))),
                'updated' => count(array_filter($processedData, fn ($item) => ! (bool) ($item['is_new'] ?? false))),
                'auto_pin' => count(array_filter($processedData, fn ($item) => ($item['pin_source'] ?? 'input') === 'generated')),
            ],
            'generatedAt' => $generatedAt,
            'generatedAtLabel' => $generatedAtLabel,
        ];
    }

    /**
     * Validate uploaded CSV/XLS/XLSX file and store preview payload in cache.
     *
     * @return array{ok: bool, message: string, errors: array<int, string>, warnings: array<int, string>, total: int, new: int, update: int}
     */
    public static function prepareEmployeeImportPreview(string $filePath, int $userId): array
    {
        try {
            $tempRows = static::readEmployeeImportRows($filePath);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'errors' => [$e->getMessage()],
                'warnings' => [],
                'total' => 0,
                'new' => 0,
                'update' => 0,
            ];
        }

        if (empty($tempRows)) {
            $msg = 'File tidak memiliki data untuk diproses.';

            return [
                'ok' => false,
                'message' => $msg,
                'errors' => [$msg],
                'warnings' => [],
                'total' => 0,
                'new' => 0,
                'update' => 0,
            ];
        }

        $headerIndex = -1;
        $headers = [];

        foreach ($tempRows as $idx => $row) {
            $rowNormalized = array_map(function ($v) {
                $v = str_replace("\xEF\xBB\xBF", '', (string) $v);

                return strtolower(trim($v));
            }, $row);

            if (in_array('id', $rowNormalized, true) || in_array('nippam', $rowNormalized, true) || in_array('name', $rowNormalized, true)) {
                $headerIndex = $idx;
                $headers = $rowNormalized;
                break;
            }
        }

        if ($headerIndex === -1) {
            $msg = 'Baris header (id, nippam, name) tidak ditemukan.';

            return [
                'ok' => false,
                'message' => $msg,
                'errors' => [$msg],
                'warnings' => [],
                'total' => 0,
                'new' => 0,
                'update' => 0,
            ];
        }

        $dataRows = array_slice($tempRows, $headerIndex + 1);
        $instructionTemplateByHeader = static::buildEmployeeImportInstructionMap($headers);
        $headerCount = count($headers);

        $masterLookups = Cache::remember(AppCache::EMPLOYEE_IMPORT_MASTER_LOOKUPS, now()->addMinutes(15), function () {
            return [
                'units' => MasterDepartment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'sub_depts' => MasterSubDepartment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'positions' => MasterEmployeePosition::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'status' => MasterEmployeeStatusEmployment::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'education' => MasterEmployeeEducation::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'grades' => MasterEmployeeGrade::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
                'mkg' => MasterEmployeeServiceGrade::query()
                    ->pluck('id', 'service_grade')
                    ->mapWithKeys(fn ($id, $serviceGrade) => [(string) $serviceGrade => (int) $id])
                    ->toArray(),
                'agreements' => MasterEmployeeAgreement::query()->pluck('id', 'name')
                    ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                    ->toArray(),
            ];
        });

        $mkgById = Cache::remember(AppCache::EMPLOYEE_IMPORT_MKG_BY_ID, now()->addMinutes(15), function () {
            return MasterEmployeeServiceGrade::query()
                ->pluck('id')
                ->flip()
                ->toArray();
        });

        $normalizeUniqueValue = static function ($value, string $column): ?string {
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

        $uniques = [
            'pin' => [],
            'nippam' => [],
            'email' => [],
            'office_email' => [],
            'username' => [],
            'id_number' => [],
        ];
        $activeEmployeeIdsByIdentifier = [
            'nippam' => [],
            'pin' => [],
            'email' => [],
            'office_email' => [],
            'username' => [],
        ];
        $employeePinsById = [];

        $employeeReferenceRows = Employee::withTrashed()
            ->get(['id', 'name', 'pin', 'nippam', 'email', 'office_email', 'username', 'id_number', 'deleted_at']);

        foreach ($employeeReferenceRows as $employee) {
            $isDeleted = $employee->deleted_at !== null;
            $employeeId = (int) $employee->id;

            $pinValue = $normalizeUniqueValue($employee->pin, 'pin');
            $employeePinsById[$employeeId] = $pinValue;

            foreach (['pin', 'nippam', 'email', 'office_email', 'username', 'id_number'] as $col) {
                $val = $normalizeUniqueValue($employee->{$col}, $col);
                if ($val === null) {
                    continue;
                }

                $uniques[$col][$val] = [
                    'id' => $employeeId,
                    'name' => $employee->name,
                    'is_deleted' => $isDeleted,
                ];

                if (! $isDeleted && array_key_exists($col, $activeEmployeeIdsByIdentifier)) {
                    $activeEmployeeIdsByIdentifier[$col][$val] = $employeeId;
                }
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
            foreach ($rowData as $k => $v) {
                $rowData[$k] = trim((string) $v);
            }

            if (! array_filter($rowData, fn ($value) => $value !== '')) {
                continue;
            }

            if (static::isEmployeeImportInstructionRow($rowData, $instructionTemplateByHeader)) {
                continue;
            }

            $normalizedImportRows[] = [
                'line_number' => $actualRowInFile,
                'row' => $rowData,
            ];

            $providedPin = $normalizeUniqueValue($rowData['pin'] ?? '', 'pin');
            if ($providedPin !== null) {
                $fileProvidedPins[$providedPin] = true;
            }
        }

        if ($normalizedImportRows === []) {
            $msg = 'Tidak ada baris data pegawai yang dapat diproses.';

            return [
                'ok' => false,
                'message' => $msg,
                'errors' => [$msg],
                'warnings' => [],
                'total' => 0,
                'new' => 0,
                'update' => 0,
            ];
        }

        $reservedNumericPins = [];
        foreach (array_merge(array_keys($uniques['pin']), array_keys($fileProvidedPins)) as $existingPin) {
            if (! ctype_digit((string) $existingPin)) {
                continue;
            }

            $numericPin = (int) $existingPin;
            if ($numericPin >= 1 && $numericPin <= 999) {
                $reservedNumericPins[$numericPin] = true;
            }
        }

        $nextAutoGeneratedPin = 1;
        $generateAutoPin = static function () use (&$reservedNumericPins, &$nextAutoGeneratedPin): ?string {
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
        $batchUniques = [
            'pin' => [],
            'nippam' => [],
            'email' => [],
            'office_email' => [],
            'username' => [],
            'id_number' => [],
        ];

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
                $matchedEmployeeIds = [];
                foreach (['nippam', 'pin', 'email', 'office_email', 'username'] as $identifierColumn) {
                    $identifierValue = $normalizeUniqueValue($rowData[$identifierColumn] ?? '', $identifierColumn);
                    if ($identifierValue === null) {
                        continue;
                    }

                    if (! isset($activeEmployeeIdsByIdentifier[$identifierColumn][$identifierValue])) {
                        continue;
                    }

                    $matchedEmployeeIds[] = (int) $activeEmployeeIdsByIdentifier[$identifierColumn][$identifierValue];
                }

                $matchedEmployeeIds = array_values(array_unique($matchedEmployeeIds));
                if (count($matchedEmployeeIds) > 1) {
                    $rowErrors[] = 'Data identitas (NIPPAM/PIN/Email/Username) mengarah ke lebih dari satu pegawai. Gunakan kolom ID untuk memastikan update tepat sasaran.';
                } elseif (count($matchedEmployeeIds) === 1) {
                    $resolvedEmployeeId = $matchedEmployeeIds[0];
                    $rowData['id'] = (string) $resolvedEmployeeId;
                }
            }

            if (
                $resolvedEmployeeId === null
                && $rowIdValue === ''
                && trim((string) ($rowData['nippam'] ?? '')) === ''
                && trim((string) ($rowData['pin'] ?? '')) === ''
                && trim((string) ($rowData['email'] ?? '')) === ''
                && trim((string) ($rowData['office_email'] ?? '')) === ''
                && trim((string) ($rowData['username'] ?? '')) === ''
            ) {
                $displayName = ($rowData['name'] ?? null) ?: 'N/A';
                $warnings[] = "Baris {$actualRowInFile} ({$displayName}) tidak memiliki ID/NIPPAM/PIN/Email/Username, sehingga diproses sebagai data pegawai baru.";
            }

            $isNewRow = empty($rowData['id']);
            $existingEmployeePin = $resolvedEmployeeId !== null
                ? ($employeePinsById[$resolvedEmployeeId] ?? null)
                : null;

            $smartLookup = static function (string $key, ?string $name) use ($masterLookups): ?int {
                if (empty($name)) {
                    return null;
                }

                $search = strtolower(trim($name));
                if (isset($masterLookups[$key][$search])) {
                    return $masterLookups[$key][$search];
                }

                if (is_numeric($name)) {
                    return (int) $name;
                }

                return null;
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

            $checkUnique = static function (string $column, $value, string $source = 'input') use (
                &$rowErrors,
                &$batchUniques,
                $uniques,
                $uniqueLabels,
                $normalizeUniqueValue,
                $resolvedEmployeeId,
                $actualRowInFile
            ): void {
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

            $leaveBalanceRaw = trim((string) ($rowData['leave_balance'] ?? ''));
            if ($leaveBalanceRaw === '') {
                $rowData['leave_balance'] = 12;
            } elseif (! preg_match('/^\d+$/', $leaveBalanceRaw)) {
                $rowErrors[] = "Saldo Cuti '{$leaveBalanceRaw}' tidak valid (harus angka bulat 0 atau lebih)";
            } else {
                $rowData['leave_balance'] = (int) $leaveBalanceRaw;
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

        $newCount = count(array_filter($processedData, fn ($item) => (bool) ($item['is_new'] ?? false)));
        $updateCount = count($processedData) - $newCount;

        if (! empty($errors)) {
            return [
                'ok' => false,
                'message' => 'Import dibatalkan: ditemukan '.count($errors).' kesalahan data.',
                'errors' => $errors,
                'warnings' => $warnings,
                'total' => count($processedData),
                'new' => $newCount,
                'update' => $updateCount,
            ];
        }

        Cache::put(
            static::getEmployeeImportPreviewCacheKey($userId),
            [
                'processed_data' => $processedData,
                'warnings' => $warnings,
                'generated_at' => now()->toIso8601String(),
                'generated_by' => $userId,
            ],
            now()->addMinutes(60)
        );
        Cache::forget(static::getEmployeeImportExecutionCacheKey($userId));

        return [
            'ok' => true,
            'message' => 'Preview import siap. Periksa data lalu klik Submit Import.',
            'errors' => [],
            'warnings' => $warnings,
            'total' => count($processedData),
            'new' => $newCount,
            'update' => $updateCount,
        ];
    }

    public static function runEmployeeImportCommit(array $processedData, array $warnings = [], array $options = [], ?array &$meta = null): bool
    {
        if (empty($processedData)) {
            $meta = [
                'success' => false,
                'error' => 'Tidak ada data preview yang bisa disimpan.',
                'stats' => ['created' => 0, 'updated' => 0, 'created_employee_ids' => []],
            ];

            return false;
        }

        $stats = ['created' => 0, 'updated' => 0, 'created_employee_ids' => []];
        $currentRowName = 'N/A';
        $currentRowIndex = 0;
        $authId = (int) ($options['user_id'] ?? (auth()->id() ?? 0));
        $now = now();
        $hasAccountUserCol = static::hasAccountUserIdColumn();

        $targetUpdateIds = [];
        foreach ($processedData as $data) {
            $isNewRow = (bool) ($data['is_new'] ?? empty(($data['row']['id'] ?? null)));
            if ($isNewRow) {
                continue;
            }

            $targetEmployeeId = trim((string) ($data['row']['id'] ?? ''));
            if ($targetEmployeeId === '' || ! ctype_digit($targetEmployeeId)) {
                continue;
            }

            $targetUpdateIds[] = (int) $targetEmployeeId;
        }

        $targetUpdateIds = array_values(array_unique($targetUpdateIds));
        $existingEmployeeById = [];
        if (! empty($targetUpdateIds)) {
            $existingEmployeeById = Employee::query()
                ->whereIn('id', $targetUpdateIds)
                ->get()
                ->keyBy('id')
                ->all();
        }

        try {
            Activity::withoutLogs(function () use (
                $processedData,
                &$stats,
                &$currentRowName,
                &$currentRowIndex,
                $authId,
                $now,
                $existingEmployeeById,
                $hasAccountUserCol
            ) {
                DB::transaction(function () use (
                    $processedData,
                    &$stats,
                    &$currentRowName,
                    &$currentRowIndex,
                    $authId,
                    $now,
                    $existingEmployeeById,
                    $hasAccountUserCol
                ) {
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

                        $clean = static fn ($val) => ($val === '' || $val === null) ? null : trim((string) $val);
                        $hasImportValue = static fn (string $key): bool => trim((string) ($rowData[$key] ?? '')) !== '';

                        $gender = strtolower(trim($rowData['gender'] ?? ''));
                        $gender = in_array($gender, ['male', 'female'], true) ? $gender : 'male';

                        $marital = strtolower(trim($rowData['marital_status'] ?? ''));
                        $marital = in_array($marital, ['single', 'married', 'divorced', 'widowed'], true) ? $marital : 'single';

                        $employeeData = [
                            'name' => $rowData['name'],
                        ];

                        if ($isNew || $hasImportValue('pin')) {
                            $employeeData['pin'] = $clean($effectivePin);
                        }

                        if ($isNew || $hasImportValue('gender')) {
                            $employeeData['gender'] = $gender;
                        }

                        if ($isNew || $hasImportValue('marital_status')) {
                            $employeeData['marital_status'] = $marital;
                        }

                        foreach ([
                            'religion',
                            'place_birth',
                            'blood_type',
                            'email',
                            'office_email',
                            'phone_number',
                            'id_number',
                            'familycard_number',
                            'npwp_number',
                            'bank_account_number',
                            'bpjs_tk_number',
                            'bpjs_kes_number',
                            'bpjs_kes_class',
                            'rek_dplk_pribadi',
                            'rek_dplk_bersama',
                            'dapenma_number',
                            'address',
                        ] as $column) {
                            if ($isNew || $hasImportValue($column)) {
                                $employeeData[$column] = $clean($rowData[$column] ?? null);
                            }
                        }

                        if ($isNew || $hasImportValue('bpjs_tk_status')) {
                            $employeeData['bpjs_tk_status'] = $clean($rowData['bpjs_tk_status'] ?? 'Aktif');
                        }

                        if ($isNew || $hasImportValue('bpjs_kes_status')) {
                            $employeeData['bpjs_kes_status'] = $clean($rowData['bpjs_kes_status'] ?? 'Aktif');
                        }

                        if ($isNew || $hasImportValue('dapenma_status')) {
                            $employeeData['dapenma_status'] = $clean($rowData['dapenma_status'] ?? 'Aktif');
                        }

                        if ($isNew || $hasImportValue('dapenma_phdp')) {
                            $employeeData['dapenma_phdp'] = (isset($rowData['dapenma_phdp']) && $rowData['dapenma_phdp'] !== '')
                                ? $rowData['dapenma_phdp']
                                : null;
                        }

                        if ($isNew || $hasImportValue('work_unit_name')) {
                            $employeeData['departments_id'] = $ids['dept_id'];
                            $employeeData['bagian_id'] = $ids['bagian_id'];
                            $employeeData['cabang_id'] = $ids['cabang_id'];
                            $employeeData['unit_id'] = $ids['unit_id'];
                        }

                        if ($isNew || $hasImportValue('sub_department_name')) {
                            $employeeData['sub_department_id'] = $ids['sub_dept_id'];
                        }

                        if ($isNew || $hasImportValue('position_name')) {
                            $employeeData['employee_position_id'] = $ids['pos_id'];
                        }

                        if ($isNew || $hasImportValue('employment_status_name')) {
                            $employeeData['employment_status_id'] = $ids['status_id'];
                        }

                        if ($isNew || $hasImportValue('education_name')) {
                            $employeeData['employee_education_id'] = $ids['edu_id'];
                        }

                        if ($isNew || $hasImportValue('grade_name')) {
                            $employeeData['basic_salary_id'] = $ids['grade_id'];
                        }

                        if ($isNew || $hasImportValue('mkg_years')) {
                            $employeeData['employee_service_grade_id'] = $ids['mkg_id'];
                        }

                        if ($isNew || $hasImportValue('agreement_type_name')) {
                            $employeeData['master_employee_agreement_id'] = $ids['agreement_id'];
                        }

                        foreach (static::getEmployeeImportDateColumns() as $dateColumn) {
                            if ($isNew || $hasImportValue($dateColumn)) {
                                $employeeData[$dateColumn] = static::normalizeEmployeeImportDate($rowData[$dateColumn] ?? '');
                            }
                        }

                        if ($isNew || $hasImportValue('leave_balance')) {
                            $employeeData['leave_balance'] = static::normalizeEmployeeImportLeaveBalance($rowData['leave_balance'] ?? null);
                        }

                        if (! empty($rowData['nippam']) && ($isNew || $hasImportValue('nippam'))) {
                            $employeeData['nippam'] = $rowData['nippam'];
                        }

                        $targetEmployeeId = trim((string) ($rowData['id'] ?? ''));
                        if (
                            ! $isNew
                            && $targetEmployeeId !== ''
                            && ctype_digit($targetEmployeeId)
                            && isset($existingEmployeeById[(int) $targetEmployeeId])
                        ) {
                            // Preserve existing users_id / account_user_id mapping on update.
                            $employee = $existingEmployeeById[(int) $targetEmployeeId];
                            $employee->fill($employeeData);
                            $employee->save();
                        } elseif (! $isNew && $targetEmployeeId !== '' && ctype_digit($targetEmployeeId)) {
                            throw new \RuntimeException("ID pegawai {$targetEmployeeId} tidak ditemukan untuk proses update.");
                        } else {
                            // Reuse an existing User matching email/office_email instead of
                            // creating duplicates or assigning the importing HR admin's ID.
                            $matchedUserId = static::findExistingUserIdForImportRow($rowData);
                            if ($matchedUserId !== null) {
                                $employeeData['users_id'] = $matchedUserId;
                                if ($hasAccountUserCol) {
                                    $employeeData['account_user_id'] = $matchedUserId;
                                }
                            } elseif ($authId > 0) {
                                // employees.users_id is NOT NULL in MySQL strict mode; store the
                                // creator/importer user while keeping account_user_id NULL until
                                // Step 2 account provisioning runs.
                                $employeeData['users_id'] = $authId;
                            }

                            $employee = Employee::create($employeeData);
                            $stats['created_employee_ids'][] = (int) $employee->id;
                        }

                        if ($isNew) {
                            EmployeeAppointment::create([
                                'employee_id' => $employee->id,
                                'decision_letter_number' => 'SK-IMPORT-'.now()->format('YmdHis'),
                                'appointment_date' => $employee->entry_date ?: $now,
                                'new_employment_status_id' => $employee->employment_status_id ?: 1,
                                'employee_grade_id' => $employee->basic_salary_id,
                                'is_applied' => true,
                                'applied_at' => $now,
                                'users_id' => $authId > 0 ? $authId : null,
                            ]);
                        }
                    }
                });
            });

            if (($stats['created'] + $stats['updated']) > 0) {
                try {
                    activity('employee_import')
                        ->causedBy($authId > 0 ? User::query()->find($authId) : null)
                        ->withProperties([
                            'created' => $stats['created'],
                            'updated' => $stats['updated'],
                            'warning_count' => count($warnings),
                        ])
                        ->log("Import pegawai batch: {$stats['created']} baru, {$stats['updated']} diperbarui.");
                } catch (Throwable) {
                    // Never fail import commit due to audit summary logging.
                }
            }

            $meta = [
                'success' => true,
                'stats' => $stats,
                'error' => null,
                'row_index' => null,
                'row_name' => null,
            ];

            return true;
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();
            $friendlyMessage = 'Terjadi kesalahan sistem saat menyimpan data.';

            if (str_contains($errorMessage, 'Duplicate entry') || str_contains($errorMessage, 'UNIQUE constraint failed')) {
                $friendlyMessage = static::buildEmployeeImportDuplicateMessage($errorMessage);
            } elseif (str_contains($errorMessage, 'Data truncated')) {
                $friendlyMessage = 'Format data tidak sesuai dengan batasan sistem (Data terlalu panjang atau pilihan tidak valid).';
            }

            Log::error("Import Error: {$errorMessage} | Row: {$currentRowIndex} | Name: {$currentRowName}");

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

    public static function employeeImportTemplateCsv(): StreamedResponse
    {
        $headers = static::getEmployeeImportHeaders();
        $instructions = static::getEmployeeImportInstructionRow();
        $sample = static::getEmployeeImportSampleRow();

        $callback = static function () use ($headers, $instructions, $sample): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $instructions);
            fputcsv($file, SpreadsheetSanitizer::sanitizeRow($sample));
            fclose($file);
        };

        return response()->streamDownload($callback, 'template_manajemen_pegawai.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public static function employeeImportTemplateExcel(): StreamedResponse
    {
        $headers = static::getEmployeeImportHeaders();
        $instructions = static::getEmployeeImportInstructionRow();
        $sample = static::getEmployeeImportSampleRow();
        $referenceRows = static::getEmployeeImportReferenceRows();

        $spreadsheet = new Spreadsheet;
        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle('Data Import');
        $dataSheet->fromArray($headers, null, 'A1');
        $dataSheet->fromArray($instructions, null, 'A2');
        $dataSheet->fromArray(SpreadsheetSanitizer::sanitizeRow($sample), null, 'A3');

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $dataSheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $dataSheet->getStyle("A1:{$lastColumn}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getFont()->getColor()->setARGB('FF92400E');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF3C7');
        $dataSheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setWrapText(true);
        $dataSheet->freezePane('A2');
        $dataSheet->setAutoFilter("A1:{$lastColumn}1");

        for ($i = 1; $i <= count($headers); $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $dataSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');
        $referenceSheet->fromArray(['Kolom', 'Status', 'Aturan', 'Catatan'], null, 'A1');
        $referenceSheet->fromArray($referenceRows, null, 'A2');
        $referenceSheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $referenceSheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1D4ED8');
        $referenceSheet->getStyle('A1:D200')->getAlignment()->setWrapText(true);

        $rowPointer = count($referenceRows) + 4;
        $referenceSheet->setCellValue("A{$rowPointer}", 'Referensi Data Master (bisa isi Nama atau ID)');
        $referenceSheet->getStyle("A{$rowPointer}")->getFont()->setBold(true);
        $rowPointer += 1;

        $appendMasterTable = static function (string $title, array $headerRow, array $rows) use ($referenceSheet, &$rowPointer): void {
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
                $referenceSheet->fromArray(SpreadsheetSanitizer::sanitizeRow($row), null, "A{$rowPointer}");
                $rowPointer++;
            }

            $rowPointer++;
        };

        $appendMasterTable(
            'Master Unit Kerja',
            ['ID', 'Nama Unit', 'Tipe'],
            MasterDepartment::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, $m->type])->toArray()
        );
        $appendMasterTable(
            'Master Sub Departemen',
            ['ID', 'Nama Sub Departemen', ''],
            MasterSubDepartment::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Jabatan',
            ['ID', 'Nama Jabatan', ''],
            MasterEmployeePosition::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Status Pegawai',
            ['ID', 'Status', ''],
            MasterEmployeeStatusEmployment::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Pendidikan',
            ['ID', 'Pendidikan', ''],
            MasterEmployeeEducation::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master Golongan',
            ['ID', 'Golongan', ''],
            MasterEmployeeGrade::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );
        $appendMasterTable(
            'Master MKG',
            ['ID', 'Service Grade', 'Deskripsi'],
            MasterEmployeeServiceGrade::query()->orderBy('service_grade')->get()->map(fn ($m) => [$m->id, $m->service_grade, $m->desc])->toArray()
        );
        $appendMasterTable(
            'Master Jenis SK/Perjanjian',
            ['ID', 'Jenis SK', ''],
            MasterEmployeeAgreement::query()->orderBy('name')->get()->map(fn ($m) => [$m->id, $m->name, ''])->toArray()
        );

        foreach (range('A', 'D') as $column) {
            $referenceSheet->getColumnDimension($column)->setAutoSize(true);
        }

        $exampleSheet = $spreadsheet->createSheet();
        $exampleSheet->setTitle('Contoh Pengisian');
        $exampleSheet->fromArray($headers, null, 'A1');
        $exampleSheet->fromArray(SpreadsheetSanitizer::sanitizeRow($sample), null, 'A2');

        $updateSample = $sample;
        $updateSample[0] = '1';
        $updateSample[3] = 'Budi Santoso Update';
        $updateSample[10] = 'budi.update@example.com';
        $exampleSheet->fromArray(SpreadsheetSanitizer::sanitizeRow($updateSample), null, 'A3');
        $exampleSheet->setCellValue('A5', 'Catatan: Baris 2 contoh data pegawai BARU (id kosong). Baris 3 contoh UPDATE (id diisi).');

        $exampleSheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $exampleSheet->getStyle("A1:{$lastColumn}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E40AF');
        $exampleSheet->freezePane('A2');
        for ($i = 1; $i <= count($headers); $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $exampleSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template_manajemen_pegawai.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export selected employees as CSV with eager loading, finance masking, and
     * CSV formula injection neutralization.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function employeeExportCsvResponse(array $ids): StreamedResponse
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));
        $headers = static::getEmployeeImportHeaders();
        $instructions = static::getEmployeeImportInstructionRow();
        $canViewFinance = PanelContext::canViewEmployeeFinance(auth()->user());

        $records = $cleanIds === []
            ? collect()
            : Employee::query()
                ->with([
                    'position:id,name',
                    'employmentStatus:id,name',
                    'education:id,name',
                    'grade:id,name',
                    'serviceGrade:id,service_grade',
                    'agreement:id,name',
                    'department:id,name',
                    'subDepartment:id,name',
                    'bagian:id,name',
                    'cabang:id,name',
                    'unit:id,name',
                ])
                ->whereIn('id', $cleanIds)
                ->orderBy('name')
                ->get();

        $maskFinance = static function (mixed $value) use ($canViewFinance): mixed {
            if ($canViewFinance || $value === null || $value === '') {
                return $value;
            }

            return '***';
        };

        $callback = static function () use ($records, $headers, $instructions, $maskFinance): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $instructions);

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

                $row = [
                    $record->id,
                    $record->nippam,
                    $record->pin,
                    $record->name,
                    $record->gender,
                    $record->place_birth,
                    $record->date_birth?->format('d-m-Y'),
                    $record->religion,
                    $record->marital_status,
                    $record->blood_type,
                    $record->email,
                    $record->office_email,
                    $record->phone_number,
                    $record->id_number,
                    $record->familycard_number,
                    $maskFinance($record->npwp_number),
                    $maskFinance($record->bank_account_number),
                    $maskFinance($record->bpjs_tk_number),
                    $record->bpjs_tk_status,
                    $maskFinance($record->bpjs_kes_number),
                    $record->bpjs_kes_status,
                    $record->bpjs_kes_class,
                    $maskFinance($record->rek_dplk_pribadi),
                    $maskFinance($record->rek_dplk_bersama),
                    $maskFinance($record->dapenma_number),
                    $maskFinance($record->dapenma_phdp),
                    $record->dapenma_status,
                    $record->address,
                    $unitType,
                    $unitName,
                    $record->subDepartment->name ?? $record->sub_department_id,
                    $record->position->name ?? $record->employee_position_id,
                    $record->employmentStatus->name ?? $record->employment_status_id,
                    $record->education->name ?? $record->employee_education_id,
                    $record->grade->name ?? $record->basic_salary_id,
                    $record->serviceGrade->service_grade ?? $record->employee_service_grade_id,
                    $record->agreement->name ?? $record->master_employee_agreement_id,
                    $record->entry_date?->format('d-m-Y'),
                    $record->probation_appointment_date?->format('d-m-Y'),
                    $record->leave_balance,
                    $record->agreement_date_start?->format('d-m-Y'),
                    $record->agreement_date_end?->format('d-m-Y'),
                    $record->grade_date_start?->format('d-m-Y'),
                    $record->grade_date_end?->format('d-m-Y'),
                    $record->periodic_salary_date_start?->format('d-m-Y'),
                    $record->periodic_salary_date_end?->format('d-m-Y'),
                ];

                fputcsv($file, array_map([static::class, 'sanitizeCsvCell'], $row));
            }

            fclose($file);
        };

        return response()->streamDownload($callback, 'export_pegawai_'.now()->format('YmdHis').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public static function generateFilteredPDFReport(?int $departmentId = null, ?int $positionId = null, ?int $statusId = null, ?int $educationId = null, ?int $gradeId = null, ?string $gender = null): StreamedResponse
    {
        $limit = trim((string) ini_get('memory_limit'));
        $limitBytes = match (strtolower(substr($limit, -1))) {
            'g' => (int) $limit * 1024 * 1024 * 1024,
            'm' => (int) $limit * 1024 * 1024,
            'k' => (int) $limit * 1024,
            default => $limit === '' || $limit === '-1' ? -1 : (int) $limit,
        };
        if ($limitBytes !== -1 && $limitBytes < 536870912) {
            @ini_set('memory_limit', '512M');
        }
        @set_time_limit(300);

        $query = Employee::query()->with([
            'department',
            'subDepartment',
            'position',
            'employmentStatus',
            'education',
            'grade',
        ]);

        if ($departmentId) {
            $query->where('departments_id', $departmentId);
        }
        if ($positionId) {
            $query->where('employee_position_id', $positionId);
        }
        if ($statusId) {
            $query->where('employment_status_id', $statusId);
        }
        if ($educationId) {
            $query->where('employee_education_id', $educationId);
        }
        if ($gradeId) {
            $query->where('basic_salary_id', $gradeId);
        }
        if (in_array($gender, ['male', 'female'], true)) {
            $query->where('gender', $gender);
        }

        $employees = $query->get();

        $statusStats = [
            'permanent' => $employees->filter(fn ($e) => $e->employmentStatus && stripos($e->employmentStatus->name, 'tetap') !== false)->count(),
            'contract' => $employees->filter(fn ($e) => $e->employmentStatus && stripos($e->employmentStatus->name, 'kontrak') !== false)->count(),
            'probation' => $employees->filter(fn ($e) => $e->employmentStatus && stripos($e->employmentStatus->name, 'percobaan') !== false)->count(),
        ];

        $departmentStats = $employees->groupBy('department.name')
            ->map(fn ($group) => $group->count())
            ->sortDesc()
            ->take(5);

        $pdf = Pdf::loadView('reports.employee-report', [
            'data' => [
                'employees' => $employees,
                'status_stats' => $statusStats,
                'department_stats' => $departmentStats,
                'total_employees' => $employees->count(),
            ],
            'generated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            'filters' => [
                'department' => $departmentId ? MasterDepartment::find($departmentId)?->name : 'Semua',
                'position' => $positionId ? MasterEmployeePosition::find($positionId)?->name : 'Semua',
                'status' => $statusId ? MasterEmployeeStatusEmployment::find($statusId)?->name : 'Semua',
                'education' => $educationId ? MasterEmployeeEducation::find($educationId)?->name : 'Semua',
                'grade' => $gradeId ? MasterEmployeeGrade::find($gradeId)?->name : 'Semua',
                'gender' => match ($gender) {
                    'male' => 'Laki-laki',
                    'female' => 'Perempuan',
                    default => 'Semua',
                },
            ],
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, 'Report_Pegawai_Filtered_'.now()->format('Y-m-d_H-i-s').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public static function sanitizeCsvCell(mixed $value): mixed
    {
        return SpreadsheetSanitizer::sanitizeCell($value);
    }

    private static function findExistingUserIdForImportRow(array $rowData): ?int
    {
        $emails = array_values(array_unique(array_filter([
            strtolower(trim((string) ($rowData['email'] ?? ''))),
            strtolower(trim((string) ($rowData['office_email'] ?? ''))),
        ], fn (string $email) => $email !== '')));

        if ($emails === []) {
            return null;
        }

        return User::query()
            ->where(function ($query) use ($emails): void {
                foreach ($emails as $email) {
                    $query->orWhereRaw('LOWER(email) = ?', [$email]);
                }
            })
            ->value('id');
    }

    private static function hasAccountUserIdColumn(): bool
    {
        if (static::$hasAccountUserIdColumn === null) {
            static::$hasAccountUserIdColumn = Schema::hasColumn('employees', 'account_user_id');
        }

        return static::$hasAccountUserIdColumn;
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

    private static function getEmployeeImportSampleRow(): array
    {
        $edu = MasterEmployeeEducation::query()->orderBy('name')->first()?->name ?? 'S1';
        $pos = MasterEmployeePosition::query()->orderBy('name')->first()?->name ?? 'Staff';
        $grade = MasterEmployeeGrade::query()->orderBy('name')->first()?->name ?? 'A1';
        $status = MasterEmployeeStatusEmployment::query()->orderBy('name')->first()?->name ?? 'Pegawai Tetap';
        $dept = MasterDepartment::query()->orderBy('name')->first();
        $agreement = MasterEmployeeAgreement::query()->orderBy('name')->first()?->name ?? 'PKWTT';
        $mkg = (string) (MasterEmployeeServiceGrade::query()->orderBy('service_grade')->value('service_grade') ?? '0');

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
            $idCell !== ''
            && str_contains($idCell, 'kosongkan')
            && (str_contains($idCell, 'pegawai baru') || str_contains($idCell, 'untuk update'))
            && $nameCell === 'wajib'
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

        return ($matchedFieldCount / $comparableFieldCount) >= 0.8;
    }

    private static function normalizeEmployeeImportCellValue(mixed $value): string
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
        if (! preg_match("/Duplicate entry '(.+?)' for key '([^']+)'/i", $errorMessage, $matches)) {
            return 'Data ini sudah terdaftar (duplikasi nilai unik).';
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

    private static function normalizeEmployeeImportDate(mixed $dateValue): ?string
    {
        if ($dateValue === null || $dateValue === '') {
            return null;
        }

        if (is_numeric($dateValue)) {
            try {
                return SpreadsheetDate::excelToDateTimeObject((float) $dateValue)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $dateString = trim((string) $dateValue);
        if ($dateString === '') {
            return null;
        }

        foreach (['d-m-Y', 'd/m/Y', 'd.m.Y', 'Y-m-d'] as $format) {
            try {
                $parsedDate = Carbon::createFromFormat($format, $dateString);
                if ($parsedDate !== false) {
                    return $parsedDate->format('Y-m-d');
                }
            } catch (\Exception) {
            }
        }

        return null;
    }

    private static function normalizeEmployeeImportLeaveBalance(mixed $leaveBalanceValue): int
    {
        if ($leaveBalanceValue === null || $leaveBalanceValue === '') {
            return 12;
        }

        $leaveBalanceString = trim((string) $leaveBalanceValue);
        if ($leaveBalanceString === '' || ! preg_match('/^\d+$/', $leaveBalanceString)) {
            return 12;
        }

        return (int) $leaveBalanceString;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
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

        if (! in_array($extension, ['xls', 'xlsx'], true)) {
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

    /**
     * Provision user accounts for a slice of imported employees.
     * Shared by both Livewire interactive chunking (shared-hosting-safe) and ProcessEmployeeAccountProvisionJob.
     *
     * @param  array<int>  $employeeIds
     * @return array{processed: int, total: int, created: int, skipped: int, failed: int, is_done: bool, chunk_count: int}
     */
    public static function provisionEmployeeAccountsChunk(array $employeeIds, int $offset = 0, int $chunkSize = 15): array
    {
        $employeeIds = array_values(array_unique(array_filter(
            array_map(static fn ($value): int => (int) $value, $employeeIds),
            static fn (int $value): bool => $value > 0
        )));

        $totalRows = count($employeeIds);
        $offset = max(0, $offset);
        $chunkSize = max(1, min(100, $chunkSize));
        $chunkIds = array_slice($employeeIds, $offset, $chunkSize);

        if ($chunkIds === []) {
            return [
                'processed' => $totalRows,
                'total' => $totalRows,
                'created' => 0,
                'skipped' => 0,
                'failed' => 0,
                'is_done' => true,
                'chunk_count' => 0,
            ];
        }

        $employees = Employee::query()
            ->whereIn('id', $chunkIds)
            ->orderBy('id')
            ->get();

        $hasAccountUserId = self::$hasAccountUserIdColumn ??= Schema::hasColumn('employees', 'account_user_id');
        $chunkCreated = 0;
        $chunkSkipped = 0;
        $chunkFailed = 0;

        foreach ($employees as $employee) {
            try {
                if ($hasAccountUserId && ! empty($employee->account_user_id)) {
                    $chunkSkipped++;

                    continue;
                }

                [$email, $username] = self::buildUniqueEmployeeAccountCredentials($employee);

                $user = User::query()->create([
                    'name' => (string) $employee->name,
                    'email' => $email,
                    'username' => $username,
                    'password' => Hash::make(Str::password(16)),
                    'is_verified' => true,
                    'is_active' => true,
                ]);

                $user->assignRole('user');

                if ($hasAccountUserId) {
                    $employee->account_user_id = $user->id;
                }

                if (empty($employee->users_id)) {
                    $employee->users_id = $user->id;
                }

                $employee->save();

                $chunkCreated++;
            } catch (Throwable $exception) {
                $chunkFailed++;

                Log::error('Employee account provision row failed', [
                    'employee_id' => $employee->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $processedRows = min($totalRows, $offset + count($chunkIds));

        return [
            'processed' => $processedRows,
            'total' => $totalRows,
            'created' => $chunkCreated,
            'skipped' => $chunkSkipped,
            'failed' => $chunkFailed,
            'is_done' => $processedRows >= $totalRows,
            'chunk_count' => count($chunkIds),
        ];
    }

    /**
     * Build unique email & username credentials for a newly provisioned employee user account.
     *
     * @return array{0: string, 1: ?string}
     */
    public static function buildUniqueEmployeeAccountCredentials(Employee $employee): array
    {
        $baseEmail = trim((string) ($employee->email ?: $employee->office_email ?: "pegawai_{$employee->id}@pdam.com"));
        if ($baseEmail === '') {
            $baseEmail = "pegawai_{$employee->id}@pdam.com";
        }

        $email = $baseEmail;
        $counter = 1;
        while (User::query()->where('email', $email)->exists()) {
            $parts = explode('@', $baseEmail);
            $local = $parts[0] ?? "pegawai_{$employee->id}";
            $domain = $parts[1] ?? 'pdam.com';
            $email = "{$local}+{$counter}@{$domain}";
            $counter++;
        }

        $baseUsername = trim((string) ($employee->username ?: ''));
        if ($baseUsername === '') {
            return [$email, null];
        }

        $username = $baseUsername;
        $usernameCounter = 1;
        while (User::query()->where('username', $username)->exists()) {
            $username = "{$baseUsername}{$usernameCounter}";
            $usernameCounter++;
        }

        return [$email, $username];
    }

    /**
     * Send an in-app bell notification for import or account provisioning lifecycle events.
     */
    public static function notifyImportLifecycle(int $userId, string $title, string $body, string $type = 'success'): void
    {
        if ($userId <= 0) {
            return;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            return;
        }

        try {
            app(NotificationService::class)->sendToUser(
                $user,
                'kepegawaian',
                $title,
                $body,
                route('panel.employee.employees.index'),
                $type === 'danger' ? 'x' : 'check',
            );
        } catch (Throwable $exception) {
            Log::warning('Failed sending import lifecycle notification', [
                'user_id' => $userId,
                'title' => $title,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
