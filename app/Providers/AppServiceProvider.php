<?php

namespace App\Providers;

use App\Models\EmployeeAgreement;
use App\Observers\EmployeeAgreementObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local') && config('telescope.enabled') !== false) {
            if (class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
                $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
                $this->app->register(TelescopeServiceProvider::class);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Overlay Debugbar menutupi bottom navigator dan footer sidebar di halaman panel.
        if (class_exists(\Barryvdh\Debugbar\Middleware\InjectDebugbar::class)) {
            config([
                'debugbar.except' => array_values(array_unique(array_merge(
                    (array) config('debugbar.except', []),
                    ['panel', 'panel/*'],
                ))),
            ]);
        }

        // Register Auth Event Subscriber for Activity Logging
        \Illuminate\Support\Facades\Event::subscribe(\App\Listeners\LogAuthActivity::class);

        // Never allow the last superadmin to be detached through any UI or command.
        \Illuminate\Support\Facades\Event::listen(
            \Spatie\Permission\Events\RoleDetached::class,
            function (\Spatie\Permission\Events\RoleDetached $event): void {
                $model = $event->model;
                $roles = $event->rolesOrIds;

                if (! $model instanceof \App\Models\User) {
                    return;
                }

                $detachedSuperadmin = collect($roles)->contains(
                    fn ($role) => (is_object($role) ? ($role->name ?? '') : $role) === 'superadmin'
                );

                if (! $detachedSuperadmin || $model->fresh()?->hasRole('superadmin')) {
                    return;
                }

                if (\App\Models\User::query()->role('superadmin')->count() === 0) {
                    $model->assignRole('superadmin');

                    throw new \RuntimeException('Superadmin terakhir tidak boleh diturunkan role-nya.');
                }
            },
        );

        // Implicitly grant "Super Admin" role all permissions
        // This works in the local environment and when using spatie/laravel-permission
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole('superadmin') ? true : null;
        });

        // Register model observers. Promotion realisation is handled explicitly
        // by EmployeeCareerService so draft proposals never change salary.
        EmployeeAgreement::observe(EmployeeAgreementObserver::class);
    }
}
