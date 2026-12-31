<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Phase6PerformanceStage2Test extends TestCase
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

    public function test_route_cache_succeeds_with_zero_closures(): void
    {
        try {
            $exitCode = Artisan::call('route:cache');
            $output = Artisan::output();

            $this->assertSame(0, $exitCode, 'php artisan route:cache failed: '.$output);
            $this->assertFileExists(app()->getCachedRoutesPath());
        } finally {
            Artisan::call('route:clear');
        }
    }

    public function test_extracted_controller_routes_work_identically(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        $this->actingAs($user);

        $this->get('/mobile/permissions/123')->assertRedirect('/panel/user/izin');
        $this->get(route('permissions.report'))->assertOk()->assertSee('TIRTA PERWIRA');
        $this->get(route('attendance.report'))->assertOk();
        $this->get(route('daily-reports.report'))->assertOk();
        $this->get('/panel/employee/pegawai/template/csv')->assertOk();
        $this->get('/panel/employee/pegawai/keluarga/template/csv')->assertOk();

        $pdf = $this->get('/panel/employee/pegawai/report-pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

        if ($employee) {
            $this->get(route('employees.print', $employee))->assertOk();
        }
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $login = $this->get('/panel/login');
        $login->assertOk();
        $login->assertHeader('X-Content-Type-Options', 'nosniff');
        $login->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $login->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $login->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=()');

        $user = $this->superadmin();
        $panel = $this->actingAs($user)->get('/panel/employee');
        $panel->assertOk();
        $panel->assertHeader('X-Content-Type-Options', 'nosniff');
        $panel->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_sidebar_internal_links_enable_wire_navigate(): void
    {
        $user = $this->superadmin();
        $html = $this->actingAs($user)->get('/panel/employee')->assertOk()->getContent();

        $this->assertStringContainsString('wire:navigate', $html);
        $this->assertMatchesRegularExpression('/<aside[^>]*id="panel-sidebar".*wire:navigate/s', $html);
    }
}
