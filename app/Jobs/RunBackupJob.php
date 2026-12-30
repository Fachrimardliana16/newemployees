<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\BackupService;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Facades\Activity;
use Throwable;

class RunBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        public string $type = 'database',
        public int $userId = 0,
    ) {
        $this->type = $this->type === 'full' ? 'full' : 'database';
        $this->userId = max(0, $this->userId);
    }

    public static function statusCacheKey(int $userId): string
    {
        return "backup_job_status_user_{$userId}";
    }

    public function handle(BackupService $service): void
    {
        $startedAt = now()->toIso8601String();
        $label = $this->type === 'full' ? 'Backup lengkap' : 'Backup database';

        $this->putStatus([
            'status' => 'processing',
            'type' => $this->type,
            'started_at' => $startedAt,
            'finished_at' => null,
            'success' => null,
            'log' => '',
        ]);

        $ok = $this->type === 'full' ? $service->runFull() : $service->runDatabase();

        $user = $this->userId > 0 ? User::query()->find($this->userId) : null;

        if ($user) {
            Activity::causedBy($user)
                ->withProperties([
                    'type' => $this->type,
                    'success' => $ok,
                    'queued' => true,
                ])
                ->log("Menjalankan {$label} di background.");
        }

        $this->putStatus([
            'status' => $ok ? 'completed' : 'failed',
            'type' => $this->type,
            'started_at' => $startedAt,
            'finished_at' => now()->toIso8601String(),
            'success' => $ok,
            'log' => $service->log,
        ]);

        $this->notifyUser(
            $ok ? "{$label} Selesai" : "{$label} Gagal",
            $ok ? "{$label} berhasil dijalankan di background." : "{$label} gagal dijalankan. Periksa log pada halaman backup.",
            $ok ? 'check' : 'x',
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Backup queue job failed', [
            'type' => $this->type,
            'user_id' => $this->userId,
            'message' => $exception->getMessage(),
        ]);

        $this->putStatus([
            'status' => 'failed',
            'type' => $this->type,
            'started_at' => null,
            'finished_at' => now()->toIso8601String(),
            'success' => false,
            'log' => $exception->getMessage(),
        ]);

        $this->notifyUser(
            'Backup Gagal',
            'Proses backup di background gagal: '.$exception->getMessage(),
            'x',
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function putStatus(array $payload): void
    {
        Cache::put(self::statusCacheKey($this->userId), $payload, now()->addHours(6));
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
            'sistem',
            $title,
            $body,
            route('panel.admin.backup'),
            $icon,
        );
    }
}
