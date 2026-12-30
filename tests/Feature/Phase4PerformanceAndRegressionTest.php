<?php

namespace Tests\Feature;

use App\Jobs\ProcessBulkPayrollJob;
use App\Jobs\RunBackupJob;
use App\Models\Employee;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\User;
use App\Services\BackupService;
use App\Services\PayrollService;
use App\Support\AppCache;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase4PerformanceAndRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function superadmin(): ?User
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();
    }

    public function test_phase4_composite_indexes_exist(): void
    {
        $expected = [
            'employee_attendance_records' => [
                ['pin', 'attendance_time'],
                ['attendance_time', 'state'],
                ['pin', 'state', 'attendance_time'],
            ],
            'employee_permissions' => [
                ['employee_id', 'approval_status', 'start_permission_date'],
                ['approval_status', 'start_permission_date', 'end_permission_date'],
            ],
            'employee_payrolls' => [
                ['employee_id', 'payroll_period'],
                ['payroll_period', 'payment_status'],
            ],
            'employee_daily_reports' => [
                ['employee_id', 'daily_report_date'],
            ],
            'employee_agreement' => [
                ['employees_id', 'is_active'],
                ['is_active', 'agreement_date_end'],
            ],
            'attendance_special_schedules' => [
                ['employee_id', 'date'],
            ],
            'employees' => [
                ['employment_status_id', 'deleted_at'],
                ['departments_id', 'deleted_at'],
                ['next_kgb_date'],
                ['next_promotion_date'],
                ['agreement_date_end'],
            ],
        ];

        foreach ($expected as $table => $columnSets) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} should exist.");

            $indexes = array_map(
                fn (array $index): array => array_map('strtolower', $index['columns'] ?? []),
                Schema::getIndexes($table),
            );

            foreach ($columnSets as $cols) {
                $target = array_map('strtolower', $cols);
                $this->assertContains(
                    $target,
                    $indexes,
                    "Missing index on {$table}(".implode(', ', $cols).')',
                );
            }
        }
    }

    public function test_app_cache_invalidation_clears_operational_caches_and_preserves_imports(): void
    {
        Cache::put(AppCache::EMPLOYEE_STATS_OVERVIEW, ['total' => 1], 60);
        Cache::put(AppCache::EMPLOYEE_STATUS_TAB_COUNTS, [1 => 1], 60);
        Cache::put(AppCache::MASTER_BASIC_SALARY_LOOKUP, ['1_1' => 1000000], 60);
        Cache::put(AppCache::EMPLOYEE_IMPORT_MASTER_LOOKUPS, ['units' => []], 60);
        Cache::put(AppCache::EMPLOYEE_IMPORT_MKG_BY_ID, [1 => 0], 60);
        Cache::put(AppCache::NOTIFICATION_STAFF_RECIPIENTS, collect(), 60);
        Cache::put('employee_import_preview_payload_user_999', ['processed_data' => ['keep']], 60);

        AppCache::forgetAllOperational();

        $this->assertFalse(Cache::has(AppCache::EMPLOYEE_STATS_OVERVIEW));
        $this->assertFalse(Cache::has(AppCache::EMPLOYEE_STATUS_TAB_COUNTS));
        $this->assertFalse(Cache::has(AppCache::MASTER_BASIC_SALARY_LOOKUP));
        $this->assertFalse(Cache::has(AppCache::EMPLOYEE_IMPORT_MASTER_LOOKUPS));
        $this->assertFalse(Cache::has(AppCache::EMPLOYEE_IMPORT_MKG_BY_ID));
        $this->assertFalse(Cache::has(AppCache::NOTIFICATION_STAFF_RECIPIENTS));
        $this->assertTrue(Cache::has('employee_import_preview_payload_user_999'));
        Cache::forget('employee_import_preview_payload_user_999');

        $salary = MasterEmployeeBasicSalary::query()->first();
        if ($salary) {
            Cache::put(AppCache::MASTER_BASIC_SALARY_LOOKUP, ['stale' => 1], 60);
            $originalAmount = $salary->amount;
            $salary->amount = $originalAmount + 1;
            $salary->save();
            $this->assertFalse(Cache::has(AppCache::MASTER_BASIC_SALARY_LOOKUP));
        }
    }

    public function test_spreadsheet_sanitizer_neutralizes_formula_injection(): void
    {
        $this->assertSame("'=CMD|' /C calc'!A0", SpreadsheetSanitizer::sanitizeCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", SpreadsheetSanitizer::sanitizeCell('+1+1'));
        $this->assertSame("'-2+3", SpreadsheetSanitizer::sanitizeCell('-2+3'));
        $this->assertSame("'@SUM(1+1)", SpreadsheetSanitizer::sanitizeCell('@SUM(1+1)'));
        $this->assertSame("'\t=1", SpreadsheetSanitizer::sanitizeCell("\t=1"));
        $this->assertSame("'\r=1", SpreadsheetSanitizer::sanitizeCell("\r=1"));

        $this->assertSame(123, SpreadsheetSanitizer::sanitizeCell(123));
        $this->assertSame(45.67, SpreadsheetSanitizer::sanitizeCell(45.67));
        $this->assertNull(SpreadsheetSanitizer::sanitizeCell(null));
        $this->assertSame('Budi Santoso', SpreadsheetSanitizer::sanitizeCell('Budi Santoso'));
        $this->assertSame('budi@example.com', SpreadsheetSanitizer::sanitizeCell('budi@example.com'));
        $this->assertSame('30-01-1990', SpreadsheetSanitizer::sanitizeCell('30-01-1990'));

        $sanitizedRow = SpreadsheetSanitizer::sanitizeRow(['=SUM(A1)', 'Normal', 99]);
        $this->assertSame(["'=SUM(A1)", 'Normal', 99], $sanitizedRow);
    }

    public function test_process_bulk_payroll_job_updates_progress_cache(): void
    {
        $user = $this->superadmin();
        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $totalEmployees = Employee::query()->count();
        if ($totalEmployees === 0) {
            $this->markTestSkipped('No employees available for bulk payroll job test.');
        }

        $mockPayroll = Mockery::mock(PayrollService::class);
        $mockPayroll->shouldReceive('calculatePayroll')
            ->times($totalEmployees)
            ->andReturn(new \App\Models\EmployeePayroll);

        $periodYm = now()->format('Y-m');
        $job = new ProcessBulkPayrollJob($periodYm, (int) $user->id, 50);
        $job->handle($mockPayroll);

        $progress = Cache::get(ProcessBulkPayrollJob::progressCacheKey((int) $user->id));
        $this->assertIsArray($progress);
        $this->assertSame('completed', $progress['status']);
        $this->assertSame($periodYm, $progress['period']);
        $this->assertSame($totalEmployees, $progress['total']);
        $this->assertSame($totalEmployees, $progress['processed']);
        $this->assertSame($totalEmployees, $progress['succeeded']);
        $this->assertSame(0, $progress['failed']);

        Cache::forget(ProcessBulkPayrollJob::progressCacheKey((int) $user->id));
    }

    public function test_run_backup_job_records_status_and_activity_log(): void
    {
        $user = $this->superadmin();
        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $mockBackup = Mockery::mock(BackupService::class);
        $mockBackup->log = 'Simulated database backup succeeded.';
        $mockBackup->shouldReceive('runDatabase')->once()->andReturn(true);

        $job = new RunBackupJob('database', (int) $user->id);
        $job->handle($mockBackup);

        $status = Cache::get(RunBackupJob::statusCacheKey((int) $user->id));
        $this->assertIsArray($status);
        $this->assertSame('completed', $status['status']);
        $this->assertSame('database', $status['type']);
        $this->assertTrue($status['success']);
        $this->assertSame('Simulated database backup succeeded.', $status['log']);

        $this->assertTrue(
            Activity::query()
                ->where('causer_id', $user->id)
                ->where('description', 'Menjalankan Backup database di background.')
                ->exists(),
        );

        Cache::forget(RunBackupJob::statusCacheKey((int) $user->id));
    }

    public function test_key_panel_pages_stay_within_healthy_query_bounds(): void
    {
        $user = $this->superadmin();
        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        foreach (['/panel/user', '/panel/employee/pegawai', '/panel/admin'] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $response = $this->get($url);
            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            $response->assertOk();
            $this->assertLessThan(
                60,
                count($queries),
                "Route {$url} executed ".count($queries).' queries (threshold: 60).',
            );
        }
    }
}
