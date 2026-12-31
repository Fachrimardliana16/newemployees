<?php

namespace Tests\Feature;

use App\Livewire\Panel\NotificationBell;
use App\Models\Employee;
use App\Models\User;
use App\Support\AppCache;
use App\Support\EmployeeResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class Phase6PerformanceStage1Test extends TestCase
{
    use DatabaseTransactions;

    private function superadmin(): User
    {
        $user = User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        return $user;
    }

    public function test_employee_resolver_memoizes_per_request_and_invalidates_on_save(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $owner = User::factory()->create([
            'email' => 'resolver-test-'.uniqid().'@example.test',
            'is_active' => true,
            'is_verified' => true,
        ]);
        $owner->assignRole('user');
        $employee->update(['account_user_id' => $owner->id]);

        EmployeeResolver::forgetCache();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $first = EmployeeResolver::for($owner);
        $firstQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $second = EmployeeResolver::for($owner);
        $secondQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($employee->id, $first?->id);
        $this->assertSame($employee->id, $second?->id);
        $this->assertGreaterThan(0, $firstQueries);
        $this->assertSame(0, $secondQueries, 'Repeat EmployeeResolver::for() call should run 0 DB queries.');

        // Saving employee invalidates memoized cache
        $employee->update(['account_user_id' => null]);
        $afterDetach = EmployeeResolver::for($owner);
        $this->assertNull($afterDetach);
    }

    public function test_notification_bell_lazy_loads_list_only_when_open(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(NotificationBell::class)->assertSet('open', false);
        $closedQueries = collect(DB::getQueryLog())->pluck('query')->all();
        DB::disableQueryLog();

        $fetchedListWhenClosed = collect($closedQueries)->contains(
            fn (string $q): bool => str_contains($q, 'notifications') && str_contains(strtolower($q), 'limit 8')
        );
        $this->assertFalse($fetchedListWhenClosed, 'NotificationBell must not load latest 8 notifications while dropdown is closed.');

        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(NotificationBell::class)->set('open', true);
        $openQueries = collect(DB::getQueryLog())->pluck('query')->all();
        DB::disableQueryLog();

        $fetchedListWhenOpen = collect($openQueries)->contains(
            fn (string $q): bool => str_contains($q, 'notifications') && str_contains(strtolower($q), 'limit 8')
        );
        $this->assertTrue($fetchedListWhenOpen, 'NotificationBell should load latest 8 notifications when dropdown opens.');
    }

    public function test_dashboard_caches_aggregates_and_reduces_queries(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        AppCache::forgetDashboard();
        Cache::forget('panel_badges_employee_'.$user->id);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/panel/employee')->assertOk();
        $coldQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->get('/panel/employee')->assertOk();
        $warmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        fwrite(STDOUT, "\n[BENCHMARK] /panel/employee queries: cold={$coldQueries}, warm={$warmQueries}\n");

        $this->assertLessThan($coldQueries, $warmQueries, 'Warm cached dashboard should run fewer DB queries than cold dashboard.');
    }

    public function test_print_views_use_local_vite_css_instead_of_external_cdn(): void
    {
        $views = [
            resource_path('views/print/permissions-report.blade.php'),
            resource_path('views/reports/employee-profile.blade.php'),
            resource_path('views/job-applications/print-profile.blade.php'),
        ];

        foreach ($views as $path) {
            $html = File::get($path);
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $html, basename($path).' still references Tailwind CDN.');
            $this->assertStringNotContainsString('fonts.googleapis.com', $html, basename($path).' still references Google Fonts CDN.');
            $this->assertStringContainsString("@vite(['resources/css/app.css'])", $html, basename($path).' missing local Vite CSS.');
        }
    }

    public function test_logo_assets_are_optimized_and_service_worker_updated(): void
    {
        $webp = public_path('assets/images/logo-pdam.webp');
        $png = public_path('assets/images/logo-pdam.png');

        $this->assertFileExists($webp);
        $this->assertFileExists($png);
        $this->assertLessThan(25 * 1024, filesize($webp), 'logo-pdam.webp should be under 25 KB.');
        $this->assertLessThan(45 * 1024, filesize($png), 'logo-pdam.png should be under 45 KB.');

        $sw = File::get(public_path('sw.js'));
        $this->assertStringContainsString('simpeg-tp-shell-v2', $sw);
        $this->assertStringContainsString("pathname.startsWith('/vendor/livewire/')", $sw);
        $this->assertStringContainsString('/assets/images/logo-pdam.webp', $sw);
    }
}
