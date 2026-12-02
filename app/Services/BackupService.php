<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/**
 * Thin adapter around spatie/laravel-backup. The package handles database
 * dumps, ZIP creation, compression and retention; this class only exposes
 * the files to the admin panel.
 */
class BackupService
{
    public string $log = '';

    /**
     * @return Collection<int, array{name: string, size: string, type: string, created_at: string, path: string}>
     */
    public function backups(): Collection
    {
        $disk = Storage::disk('local');
        $paths = collect($disk->files())
            ->merge($disk->files('employeeapp'))
            ->filter(fn (string $path): bool => str_ends_with(strtolower($path), '.zip'))
            ->unique()
            ->values();

        return $paths->map(function (string $path) use ($disk): array {
            $fullPath = $disk->path($path);
            $type = 'Database';

            if (class_exists(\ZipArchive::class) && is_file($fullPath)) {
                $zip = new \ZipArchive;

                if ($zip->open($fullPath) === true) {
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $name = $zip->statIndex($i)['name'] ?? '';

                        if (! str_starts_with($name, 'db-dumps/')) {
                            $type = 'Lengkap';
                            break;
                        }
                    }

                    $zip->close();
                }
            }

            return [
                'name' => basename($path),
                'size' => round($disk->size($path) / 1024 / 1024, 2).' MB',
                'type' => $type,
                'created_at' => Carbon::createFromTimestamp($disk->lastModified($path))->format('d/m/Y H:i:s'),
                'path' => $path,
            ];
        })->sortByDesc('created_at')->values();
    }

    public function runDatabase(): bool
    {
        return $this->run(['--only-db' => true], 'Backup database');
    }

    public function runFull(): bool
    {
        return $this->run([], 'Backup lengkap');
    }

    public function delete(string $path): bool
    {
        if (! self::isAllowedPath($path)) {
            return false;
        }

        return Storage::disk('local')->delete($path);
    }

    public static function isAllowedPath(string $path): bool
    {
        if (str_contains($path, '..') || str_starts_with($path, '/')) {
            return false;
        }

        if (str_starts_with($path, 'employeeapp/')) {
            return (bool) preg_match('/^employeeapp\/[A-Za-z0-9._-]+\.zip$/', $path);
        }

        return (bool) preg_match('/^[A-Za-z0-9._-]+\.zip$/', $path);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function run(array $options, string $label): bool
    {
        $this->log = "=== {$label} ===\n";

        try {
            @set_time_limit(900);

            $options['--disable-notifications'] = true;
            $exitCode = Artisan::call('backup:run', $options);
            $this->log .= Artisan::output();

            if ($exitCode !== 0) {
                $this->log .= "\nBackup gagal (exit code {$exitCode}).";

                return false;
            }

            $this->log .= "\nBackup selesai.";

            return true;
        } catch (\Throwable $exception) {
            $this->log .= "\nFATAL ERROR: ".$exception->getMessage();

            return false;
        }
    }
}
