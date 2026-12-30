<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Creates database and full backups with PDO + ZipArchive so the panel
 * still works on hosts where proc_open (mysqldump) is disabled.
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
            $lastModified = $disk->lastModified($path);
            $cacheKey = 'backup_zip_type:'.md5($path.':'.$lastModified);

            $type = Cache::remember($cacheKey, now()->addHours(12), function () use ($fullPath): string {
                $detected = 'Database';

                if (class_exists(\ZipArchive::class) && is_file($fullPath)) {
                    $zip = new \ZipArchive;

                    if ($zip->open($fullPath) === true) {
                        for ($i = 0; $i < $zip->numFiles; $i++) {
                            $name = $zip->statIndex($i)['name'] ?? '';

                            if (! str_starts_with($name, 'db-dumps/')) {
                                $detected = 'Lengkap';
                                break;
                            }
                        }

                        $zip->close();
                    }
                }

                return $detected;
            });

            return [
                'name' => basename($path),
                'size' => round($disk->size($path) / 1024 / 1024, 2).' MB',
                'type' => $type,
                'created_at' => Carbon::createFromTimestamp($lastModified)->format('d/m/Y H:i:s'),
                'path' => $path,
                'timestamp' => $lastModified,
            ];
        })
            ->sortByDesc('timestamp')
            ->map(function (array $item): array {
                unset($item['timestamp']);

                return $item;
            })
            ->values();
    }

    public function runDatabase(): bool
    {
        return $this->createArchive(false, 'Backup database');
    }

    public function runFull(): bool
    {
        return $this->createArchive(true, 'Backup lengkap');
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

    private function createArchive(bool $includeFiles, string $label): bool
    {
        $this->log = "=== {$label} ===\n";
        $zipPath = null;
        $dumpPath = null;

        try {
            @set_time_limit(900);

            if (! class_exists(\ZipArchive::class)) {
                throw new \RuntimeException('Ekstensi ZipArchive tidak tersedia di server.');
            }

            $disk = Storage::disk('local');
            $disk->makeDirectory('employeeapp');

            $timestamp = now()->format('Y-m-d-H-i-s');
            $baseName = (string) config('backup.backup.name', 'employeeapp');
            $relativePath = 'employeeapp/'.$baseName.'-'.($includeFiles ? 'full' : 'db').'-'.$timestamp.'.zip';
            $zipPath = $disk->path($relativePath);

            $tempDirectory = storage_path('app/backup-temp');

            if (! is_dir($tempDirectory)) {
                mkdir($tempDirectory, 0775, true);
            }

            $dumpPath = $tempDirectory.'/db-dump-'.$timestamp.'.sql';

            $this->log .= "Membuat dump database...\n";
            $dump = (new PhpDatabaseDumper)->dumpTo($dumpPath);
            $this->log .= 'Dump selesai: '.number_format($dump['bytes'] / 1048576, 2)." MB.\n";

            $zip = new \ZipArchive;

            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Gagal membuat arsip ZIP.');
            }

            if ($includeFiles) {
                $this->log .= "Menambahkan file aplikasi...\n";
                $fileCount = $this->addProjectFiles($zip);
                $this->log .= 'File ditambahkan: '.number_format($fileCount, 0, ',', '.').".\n";
            }

            $dumpName = 'db-dumps/'.config('database.default', 'mysql').'-'.$timestamp.'.'.$dump['extension'];
            $zip->addFile($dumpPath, $dumpName);

            if (! $zip->close()) {
                throw new \RuntimeException('Gagal menutup arsip ZIP.');
            }

            @unlink($dumpPath);
            $dumpPath = null;

            $size = is_file($zipPath) ? (int) filesize($zipPath) : 0;
            $this->log .= "Backup selesai: {$relativePath} (".number_format($size / 1048576, 2)." MB).\n";

            $this->pruneBackups();

            return true;
        } catch (\Throwable $exception) {
            $this->log .= "\nFATAL ERROR: ".$exception->getMessage();

            if ($zipPath && is_file($zipPath)) {
                @unlink($zipPath);
            }

            return false;
        } finally {
            if ($dumpPath && is_file($dumpPath)) {
                @unlink($dumpPath);
            }
        }
    }

    private function addProjectFiles(\ZipArchive $zip): int
    {
        $include = (array) config('backup.backup.source.files.include', [base_path()]);
        $exclude = array_map(fn ($path): string => $this->normalizePath((string) $path), (array) config('backup.backup.source.files.exclude', []));

        $base = rtrim($this->normalizePath(base_path()), '/').'/';
        $exclude[] = $this->normalizePath(storage_path('app/private/employeeapp'));
        $exclude[] = $this->normalizePath(storage_path('app/backup-temp'));

        $count = 0;

        foreach ($include as $root) {
            $root = $this->normalizePath((string) $root);

            if (! file_exists($root)) {
                continue;
            }

            if (is_file($root)) {
                if (! $this->isExcluded($root, $exclude)) {
                    $zip->addFile($root, ltrim(str_replace($base, '', $root), '/'));
                    $count++;
                }

                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $filePath = $this->normalizePath($file->getPathname());

                if ($this->isExcluded($filePath, $exclude)) {
                    continue;
                }

                $relative = str_starts_with($filePath, $base)
                    ? substr($filePath, strlen($base))
                    : ltrim($filePath, '/');

                $zip->addFile($filePath, $relative);
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $exclude
     */
    private function isExcluded(string $path, array $exclude): bool
    {
        foreach ($exclude as $prefix) {
            if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix.'/'))) {
                return true;
            }
        }

        return false;
    }

    private function normalizePath(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    private function pruneBackups(): void
    {
        $disk = Storage::disk('local');

        $files = collect($disk->files('employeeapp'))
            ->filter(fn (string $path): bool => str_ends_with(strtolower($path), '.zip'))
            ->map(fn (string $path): array => [
                'path' => $path,
                'time' => $disk->lastModified($path),
                'size' => $disk->size($path),
            ])
            ->sortByDesc('time')
            ->values();

        $maxBackups = 30;
        $maxBytes = 5000 * 1024 * 1024;
        $total = (int) $files->sum('size');
        $kept = 0;

        foreach ($files as $file) {
            $kept++;

            if ($kept > $maxBackups || ($total > $maxBytes && $kept > 1)) {
                $disk->delete($file['path']);
                $total -= $file['size'];
            }
        }
    }
}
