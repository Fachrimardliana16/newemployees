<?php

namespace App\Jobs;

use App\Services\EmployeeImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessEmployeeAccountProvisionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    /**
     * @param  array<int>  $employeeIds
     */
    public function __construct(
        public int $userId,
        public array $employeeIds = [],
        public int $offset = 0,
        public int $chunkSize = 25
    ) {
        $this->userId = max(0, $this->userId);
        $this->employeeIds = array_values(array_unique(array_filter(
            array_map(static fn ($value) => (int) $value, $this->employeeIds),
            static fn (int $value) => $value > 0
        )));
        $this->offset = max(0, $this->offset);
        $this->chunkSize = max(1, min(100, $this->chunkSize));
    }

    public function handle(): void
    {
        if (empty($this->employeeIds)) {
            $this->markFailedStatus('Daftar pegawai untuk pembuatan akun tidak ditemukan.');

            return;
        }

        $totalRows = count($this->employeeIds);
        $executionPayload = EmployeeImportService::getEmployeeImportExecutionPayload($this->userId);
        $currentStatus = $executionPayload['account_provision_status'] ?? null;

        if (! in_array($currentStatus, ['queued', 'processing'], true)) {
            EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($executionPayload, [
                'account_provision_status' => 'processing',
                'account_provision_queued_at' => $executionPayload['account_provision_queued_at'] ?? now()->toIso8601String(),
                'account_provision_started_at' => now()->toIso8601String(),
                'account_provision_total' => $totalRows,
                'account_provision_processed' => (int) ($executionPayload['account_provision_processed'] ?? 0),
                'account_provision_created' => (int) ($executionPayload['account_provision_created'] ?? 0),
                'account_provision_skipped' => (int) ($executionPayload['account_provision_skipped'] ?? 0),
                'account_provision_failed' => (int) ($executionPayload['account_provision_failed'] ?? 0),
                'account_provision_error_message' => null,
            ]), $this->userId);
        }

        $result = EmployeeImportService::provisionEmployeeAccountsChunk(
            $this->employeeIds,
            $this->offset,
            $this->chunkSize
        );

        if ($result['chunk_count'] === 0) {
            $this->markCompletedStatus($totalRows);

            return;
        }

        $executionPayload = EmployeeImportService::getEmployeeImportExecutionPayload($this->userId);
        $processedRows = $result['processed'];
        $created = (int) ($executionPayload['account_provision_created'] ?? 0) + $result['created'];
        $skipped = (int) ($executionPayload['account_provision_skipped'] ?? 0) + $result['skipped'];
        $failed = (int) ($executionPayload['account_provision_failed'] ?? 0) + $result['failed'];

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($executionPayload, [
            'account_provision_status' => $result['is_done'] ? 'completed' : 'processing',
            'account_provision_finished_at' => $result['is_done'] ? now()->toIso8601String() : null,
            'account_provision_total' => $totalRows,
            'account_provision_processed' => $processedRows,
            'account_provision_offset' => $processedRows,
            'account_provision_created' => $created,
            'account_provision_skipped' => $skipped,
            'account_provision_failed' => $failed,
            'pending_account_provision_count' => max(0, $totalRows - ($created + $skipped + $failed)),
        ]), $this->userId);

        if ($result['is_done']) {
            EmployeeImportService::notifyImportLifecycle(
                $this->userId,
                'Pembuatan Akun Pegawai Selesai',
                "Pembuatan akun selesai: {$created} berhasil, {$skipped} dilewati, {$failed} gagal.",
                $failed > 0 && $created === 0 ? 'danger' : 'success'
            );

            return;
        }

        static::dispatch($this->userId, $this->employeeIds, $processedRows, $this->chunkSize);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Employee account provision queue failed', [
            'user_id' => $this->userId,
            'offset' => $this->offset,
            'message' => $exception->getMessage(),
        ]);

        $this->markFailedStatus('Proses pembuatan akun gagal dijalankan oleh worker queue.');
    }

    private function markCompletedStatus(int $totalRows): void
    {
        $executionPayload = EmployeeImportService::getEmployeeImportExecutionPayload($this->userId);

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($executionPayload, [
            'account_provision_status' => 'completed',
            'account_provision_finished_at' => now()->toIso8601String(),
            'account_provision_total' => $totalRows,
            'account_provision_processed' => $totalRows,
            'account_provision_offset' => $totalRows,
            'pending_account_provision_count' => 0,
        ]), $this->userId);
    }

    private function markFailedStatus(string $message): void
    {
        $executionPayload = EmployeeImportService::getEmployeeImportExecutionPayload($this->userId);

        EmployeeImportService::setEmployeeImportExecutionPayload(array_merge($executionPayload, [
            'account_provision_status' => 'failed',
            'account_provision_failed_at' => now()->toIso8601String(),
            'account_provision_error_message' => $message,
        ]), $this->userId);

        EmployeeImportService::notifyImportLifecycle(
            $this->userId,
            'Pembuatan Akun Pegawai Gagal',
            $message,
            'danger'
        );
    }
}
