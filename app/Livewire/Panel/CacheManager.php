<?php

namespace App\Livewire\Panel;

use App\Support\AppCache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Activitylog\Facades\Activity;

#[Layout('layouts.panel')]
#[Title('Kelola Cache')]
class CacheManager extends Component
{
    public function mount(): void
    {
        $this->authorizeManager();
    }

    public function clearAll(): void
    {
        // Do not clear the application cache here: import preview/execution
        // payloads live in the default cache store, so cache:clear could erase
        // an import that is still being processed. Application cache has its
        // own explicit action below.
        AppCache::forgetAllOperational();
        $this->runActions(['config:clear', 'route:clear', 'view:clear'], 'Cache konfigurasi, route, view, dan cache operasional berhasil dibersihkan.');
    }

    public function clearApp(): void
    {
        $this->runActions(['cache:clear'], 'Application cache dibersihkan.');
    }

    public function clearConfig(): void
    {
        $this->runActions(['config:clear'], 'Configuration cache dibersihkan.');
    }

    public function clearRoute(): void
    {
        $this->runActions(['route:clear'], 'Route cache dibersihkan.');
    }

    public function clearView(): void
    {
        $this->runActions(['view:clear'], 'Compiled views dibersihkan.');
    }

    public function optimize(): void
    {
        $this->runActions(['config:cache', 'view:cache'], 'Configuration dan compiled view berhasil di-cache.');
    }

    /**
     * @param  array<int, string>  $commands
     */
    private function runActions(array $commands, string $successMessage): void
    {
        $this->authorizeManager();

        try {
            foreach ($commands as $command) {
                Artisan::call($command);
            }

            Activity::causedBy(Auth::user())->withProperties(['commands' => $commands])->log('Menjalankan aksi cache admin.');
            session()->flash('success', $successMessage);
        } catch (\Throwable $exception) {
            session()->flash('error', 'Gagal menjalankan perintah: '.$exception->getMessage());
        }
    }

    private function authorizeManager(): void
    {
        abort_unless(Auth::user()?->hasRole('superadmin'), 403);
    }

    public function render(): View
    {
        $this->authorizeManager();

        return view('livewire.panel.cache-manager');
    }
}
