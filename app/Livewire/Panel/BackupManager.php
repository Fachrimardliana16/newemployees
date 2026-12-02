<?php

namespace App\Livewire\Panel;

use App\Services\BackupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Activitylog\Facades\Activity;

#[Layout('layouts.panel')]
#[Title('Kelola Backup')]
class BackupManager extends Component
{
    public string $consoleOutput = '';

    public ?string $deletingPath = null;

    public function runDatabase(): void
    {
        $this->authorizeManager();
        $service = new BackupService;
        $ok = $service->runDatabase();

        $this->consoleOutput = $service->log;
        Activity::causedBy(Auth::user())->withProperties(['success' => $ok])->log('Menjalankan backup database.');
        session()->flash($ok ? 'success' : 'error', $ok ? 'Backup database selesai.' : 'Backup database gagal.');
    }

    public function runFull(): void
    {
        $this->authorizeManager();
        $service = new BackupService;
        $ok = $service->runFull();

        $this->consoleOutput = $service->log;
        Activity::causedBy(Auth::user())->withProperties(['success' => $ok])->log('Menjalankan backup lengkap.');
        session()->flash($ok ? 'success' : 'error', $ok ? 'Backup lengkap selesai.' : 'Backup lengkap gagal.');
    }

    public function download(string $path)
    {
        $this->authorizeManager();
        abort_unless(BackupService::isAllowedPath($path) && Storage::disk('local')->exists($path), 404);

        Activity::causedBy(Auth::user())->withProperties(['path' => $path])->log('Mengunduh file backup.');

        return Storage::disk('local')->download($path);
    }

    public function confirmDelete(string $path): void
    {
        $this->authorizeManager();
        abort_unless(BackupService::isAllowedPath($path), 404);

        $this->deletingPath = $path;
    }

    public function cancelDelete(): void
    {
        $this->deletingPath = null;
    }

    public function delete(): void
    {
        $this->authorizeManager();
        abort_unless($this->deletingPath !== null && BackupService::isAllowedPath($this->deletingPath), 404);

        $deleted = (new BackupService)->delete($this->deletingPath);

        if ($deleted) {
            Activity::causedBy(Auth::user())->withProperties(['path' => $this->deletingPath])->log('Menghapus file backup.');
            session()->flash('success', 'Backup berhasil dihapus.');
        } else {
            session()->flash('error', 'Backup gagal dihapus.');
        }

        $this->deletingPath = null;
    }

    private function authorizeManager(): void
    {
        abort_unless(Auth::user()?->hasRole('superadmin'), 403);
    }

    public function render(): View
    {
        $this->authorizeManager();

        return view('livewire.panel.backup-manager', [
            'backups' => (new BackupService)->backups(),
        ]);
    }
}
