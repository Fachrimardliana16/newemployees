<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SecurePublicUploads extends Command
{
    protected $signature = 'simpeg:secure-public-uploads {--dry-run : Show what would be moved}';

    protected $description = 'Move sensitive uploaded files from the public disk to private storage.';

    /** @var array<int, string> */
    private array $directories = [
        'attendance-photos',
        'employee-documents',
        'employee-training-docs',
        'permissions',
        'training-photos',
        'training-docs',
        'retirement-docs',
        'retirements',
        'assignment_letters_complete',
        'business_travel_letters_complete',
        'attendance',
        'retirements',
    ];

    public function handle(): int
    {
        $publicRoot = storage_path('app/public');
        $privateRoot = storage_path('app/private');
        $moved = 0;

        foreach ($this->directories as $directory) {
            $source = $publicRoot.DIRECTORY_SEPARATOR.$directory;
            $target = $privateRoot.DIRECTORY_SEPARATOR.$directory;

            if (! is_dir($source)) {
                continue;
            }

            $files = File::allFiles($source);
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$directory.': '.count($files).' file');

            if ($this->option('dry-run')) {
                $moved += count($files);

                continue;
            }

            foreach ($files as $file) {
                $relative = $file->getRelativePathname();
                $destination = $target.DIRECTORY_SEPARATOR.$relative;

                File::ensureDirectoryExists(dirname($destination));

                if (File::exists($destination)) {
                    continue;
                }

                File::move($file->getPathname(), $destination);
                $moved++;
            }

            File::deleteDirectory($source);
        }

        if (! $this->option('dry-run')) {
            $link = public_path('storage');

            if (is_link($link)) {
                File::delete($link);
                $this->warn('Symlink public/storage dihapus agar file tidak dapat diakses langsung.');
            }
        }

        $this->info(($this->option('dry-run') ? 'Akan dipindahkan: ' : 'Dipindahkan: ').$moved.' file.');

        return self::SUCCESS;
    }
}
