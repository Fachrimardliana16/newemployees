<?php

namespace Tests\Feature;

use App\Livewire\Panel\Employees\Show;
use App\Livewire\Panel\NotificationBell;
use App\Livewire\Panel\NotificationSettings;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\PanelNotification;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PanelUiTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    private function activeRegularUser(): ?User
    {
        $andjar = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();
        if ($andjar && $andjar->is_active && $andjar->is_verified) {
            return $andjar;
        }

        return User::role('user')
            ->where('is_active', true)
            ->where('is_verified', true)
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['superadmin', 'admin']))
            ->get()
            ->first(fn (User $u): bool => \App\Support\EmployeeResolver::for($u) !== null);
    }

    public function test_notification_settings_page_renders_in_every_panel(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        foreach (['admin', 'employee', 'user'] as $panel) {
            $this->get('/panel/'.$panel.'/notifikasi')
                ->assertOk()
                ->assertSee('Pengaturan Notifikasi');
        }
    }

    public function test_notification_settings_can_be_saved(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(NotificationSettings::class)
                ->set('settings.izin', false)
                ->set('settings.payroll', true)
                ->call('save')
                ->assertHasNoErrors();

            $settings = $user->fresh()->notification_settings;

            $this->assertFalse((bool) ($settings['izin'] ?? true));
            $this->assertTrue((bool) ($settings['payroll'] ?? false));
        } finally {
            DB::rollBack();
        }
    }

    public function test_notification_bell_shows_unread_and_can_mark_all_read(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            $user->notify(new PanelNotification('Judul Uji Bell', 'Body notifikasi uji.', '/panel/admin', 'sistem', 'bell'));

            $this->assertSame(1, $user->fresh()->unreadNotifications()->count());

            Livewire::test(NotificationBell::class)
                ->set('open', true)
                ->assertSee('Judul Uji Bell');

            Livewire::test(NotificationBell::class)
                ->call('markAllRead');

            $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
        } finally {
            DB::rollBack();
        }
    }

    public function test_profile_dropdown_shows_panel_switch_only_for_superadmin(): void
    {
        $superadmin = $this->superadmin();
        $user = $this->activeRegularUser();

        if (! $superadmin || ! $user) {
            $this->markTestSkipped('Seeded users are not available.');
        }

        $this->actingAs($superadmin);
        $this->get('/panel/admin')->assertOk()->assertSee('Pindah panel');

        $this->actingAs($user);
        $this->get('/panel/user')->assertOk()->assertDontSee('Pindah panel');
    }

    public function test_admin_role_can_access_user_panel(): void
    {
        $user = User::query()->where('email', 'yuninur@pdampurbalingga.co.id')->first();

        if (! $user || ! $user->hasPermissionTo('access_user_panel')) {
            $this->markTestSkipped('Seeded admin role does not have user panel access.');
        }

        $this->actingAs($user);

        $this->get('/panel/user')
            ->assertOk()
            ->assertSee('Pindah panel');
    }

    public function test_user_panel_has_mobile_bottom_navigation(): void
    {
        $user = $this->activeRegularUser();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/user')
            ->assertOk()
            ->assertSee('data-bottom-nav', false)
            ->assertSee('Navigasi utama')
            ->assertSee('/panel/user/dokumen')
            ->assertSee('/panel/user/kehadiran')
            ->assertSee('/panel/user/surat/tugas')
            ->assertSee('/panel/user/profil')
            ->assertSee('Buka menu')
            ->assertSee('Perumda Air Minum Tirta Perwira · 2026');
    }

    public function test_employee_panel_has_no_mobile_bottom_navigation(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee')
            ->assertOk()
            ->assertDontSee('data-bottom-nav', false)
            ->assertDontSee('Navigasi utama');
    }

    public function test_record_attendance_links_to_attendance_history(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        if (! \App\Support\EmployeeResolver::for($user)) {
            $this->markTestSkipped('Seeded user is not linked to an employee.');
        }

        $this->get('/panel/user/kehadiran')
            ->assertOk()
            ->assertSee('/panel/user/absensi-saya')
            ->assertSee('Riwayat Absensi Saya');
    }

    public function test_employee_detail_renders_every_tab(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $user || ! $employee) {
            $this->markTestSkipped('Seeded superadmin or employee is not available.');
        }

        $this->actingAs($user);

        foreach (['personal', 'employment', 'finance', 'career', 'letters', 'attendance', 'documents', 'permissions'] as $tab) {
            Livewire::test(Show::class, ['employee' => $employee])
                ->call('setTab', $tab)
                ->assertOk();
        }
    }

    public function test_employee_list_uses_panel_pagination_and_has_no_back_button(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/pegawai')
            ->assertOk()
            ->assertDontSee('Kembali ke dashboard')
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya');
    }
}
