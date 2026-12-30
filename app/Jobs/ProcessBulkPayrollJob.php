<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessBulkPayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        public string $periodYm,
        public int $userId,
        public int $chunkSize = 50,
    ) {
        $this->userId = max(0, $this->userId);
        $this->chunkSize = max(1, min(200, $this->chunkSize));
    }

    public static function progressCacheKey(int $userId): string
    {
        return "bulk_payroll_progress_user_{$userId}";
    }

    public function handle(PayrollService $payrollService): void
    {
        $period = Carbon::createFromFormat('Y-m', $this->periodYm)->startOfMonth();
        $total = Employee::query()->count();
        $processed = 0;
        $succeeded = 0;
        $failed = 0;
        $errors = [];
        $startedAt = now()->toIso8601String();

        $this->putProgress([
            'status' => 'processing',
            'period' => $this->periodYm,
            'started_at' => $startedAt,
            'finished_at' => null,
            'total' => $total,
            'processed' => 0,
            'succeeded' => 0,
            'failed' => 0,
            'errors' => [],
        ]);

        Employee::query()
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($employees) use (
                $payrollService,
                $period,
                $total,
                $startedAt,
                &$processed,
                &$succeeded,
                &$failed,
                &$errors,
            ): void {
                foreach ($employees as $employee) {
                    $processed++;

                    try {
                        $payrollService->calculatePayroll($employee, $period, $this->userId);
                        $succeeded++;
                    } catch (Throwable $exception) {
                        $failed++;
                        Log::error('Bulk payroll calculation failed for employee', [
                            'employee_id' => $employee->id,
                            'period' => $this->periodYm,
                            'message' => $exception->getMessage(),
                        ]);

                        if (count($errors) < 20) {
                            $errors[] = "Pegawai #{$employee->id} ({$employee->name}): {$exception->getMessage()}";
                        }
                    }
                }

                $this->putProgress([
                    'status' => 'processing',
                    'period' => $this->periodYm,
                    'started_at' => $startedAt,
                    'finished_at' => null,
                    'total' => $total,
                    'processed' => $processed,
                    'succeeded' => $succeeded,
                    'failed' => $failed,
                    'errors' => $errors,
                ]);
            });

        $this->putProgress([
            'status' => 'completed',
            'period' => $this->periodYm,
            'started_at' => $startedAt,
            'finished_at' => now()->toIso8601String(),
            'total' => $total,
            'processed' => $processed,
            'succeeded' => $succeeded,
            'failed' => $failed,
            'errors' => $errors,
        ]);

        $this->notifyUser(
            'Proses Payroll Massal Selesai',
            "Periode {$this->periodYm}: {$succeeded} berhasil, {$failed} gagal dari {$total} pegawai.",
            $failed > 0 ? 'warning' : 'check',
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Bulk payroll queue job failed', [
            'period' => $this->periodYm,
            'user_id' => $this->userId,
            'message' => $exception->getMessage(),
        ]);

        $existing = Cache::get(self::progressCacheKey($this->userId), []);

        $this->putProgress(array_merge([
            'period' => $this->periodYm,
            'total' => 0,
            'processed' => 0,
            'succeeded' => 0,
            'failed' => 0,
            'errors' => [],
        ], $existing, [
            'status' => 'failed',
            'finished_at' => now()->toIso8601String(),
            'error_message' => $exception->getMessage(),
        ]));

        $this->notifyUser(
            'Proses Payroll Massal Gagal',
            "Periode {$this->periodYm}: ".$exception->getMessage(),
            'x',
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function putProgress(array $payload): void
    {
        Cache::put(self::progressCacheKey($this->userId), $payload, now()->addHours(6));
    }

    private function notifyUser(string $title, string $body, string $icon = 'check'): void
    {
        if ($this->userId <= 0) {
            return;
        }

        $user = User::query()->find($this->userId);
        if (! $user) {
            return;
        }

        app(NotificationService::class)->sendToUser(
            $user,
            'payroll',
            $title,
            $body,
            route('panel.employee.staff.index', ['module' => 'payroll']),
            $icon,
        );
    }
}
