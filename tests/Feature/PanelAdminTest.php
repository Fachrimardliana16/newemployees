<?php

namespace Tests\Feature;

use App\Livewire\Panel\AdminCrud\Index as AdminCrudIndex;
use App\Livewire\Panel\Logs\Index as LogsIndex;
use App\Livewire\Panel\Roles\Index as RolesIndex;
use App\Livewire\Panel\Users\Index as UsersIndex;
use App\Models\AttendanceSchedule;
use App\Models\MasterOfficeLocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PanelAdminTest extends TestCase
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
            ->first();
    }

    public function test_admin_pages_render(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        foreach ([
            '/panel/admin/data/jadwal-kehadiran',
            '/panel/admin/data/lokasi-kantor',
            '/panel/admin/data/formula-payroll',
            '/panel/admin/data/komponen-payroll',
            '/panel/admin/pengguna',
            '/panel/admin/peran',
            '/panel/admin/log/activity',
            '/panel/admin/log/system',
            '/panel/admin/cache',
            '/panel/admin/backup',
            '/panel/admin/dokumentasi',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_menu_has_no_filament_links(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/admin')
            ->assertOk()
            ->assertSee('/panel/admin/pengguna')
            ->assertSee('/panel/admin/log/activity')
            ->assertSee('/panel/admin/dokumentasi')
            ->assertDontSee('/admin/users')
            ->assertDontSee('/admin/manage-cache')
            ->assertDontSee('/admin/attendance-schedules');
    }

    public function test_admin_menu_matches_filament_items(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/admin')
            ->assertOk()
            ->assertSee('Technical Documentation')
            ->assertSee('Jadwal Kehadiran')
            ->assertSee('Lokasi Kantor')
            ->assertSee('Formula Payroll')
            ->assertSee('Komponen Payroll')
            ->assertSee('Pengguna')
            ->assertSee('Peran')
            ->assertSee('Log Aktivitas')
            ->assertSee('Error Log')
            ->assertSee('Kelola Cache')
            ->assertSee('Kelola Backup')
            ->assertSee('Pengaturan Sistem')
            ->assertDontSee('Pemantauan');
    }

    public function test_unknown_admin_module_returns_not_found(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/admin/data/tidak-ada')->assertNotFound();
    }

    public function test_schedule_can_be_updated_but_not_created_or_deleted(): void
    {
        $user = $this->superadmin();
        $record = AttendanceSchedule::query()->first();

        if (! $user || ! $record) {
            $this->markTestSkipped('Seeded superadmin or schedule is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(AdminCrudIndex::class, ['module' => 'jadwal-kehadiran'])
                ->call('openEdit', $record->id)
                ->set('form.late_threshold', '07:15')
                ->set('form.check_in_start', '06:00')
                ->set('form.check_in_end', '07:30')
                ->set('form.check_out_start', '16:00')
                ->set('form.check_out_end', '17:00')
                ->call('save')
                ->assertHasNoErrors();

            $this->assertSame('07:15', substr((string) $record->fresh()->late_threshold, 0, 5));
        } finally {
            DB::rollBack();
        }
    }

    public function test_office_location_create_and_delete(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(AdminCrudIndex::class, ['module' => 'lokasi-kantor'])
                ->call('openCreate')
                ->assertSee('Pilih Lokasi di Peta')
                ->set('form.name', 'Kantor Uji')
                ->set('form.code', 'TST-01')
                ->set('form.latitude', '-6.200000')
                ->set('form.longitude', '106.816666')
                ->set('form.radius', 100)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $record = MasterOfficeLocation::query()->where('code', 'TST-01')->first();

            $this->assertNotNull($record);
            $this->assertSame(100, (int) $record->radius);

            Livewire::test(AdminCrudIndex::class, ['module' => 'lokasi-kantor'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertSoftDeleted($record);
        } finally {
            DB::rollBack();
        }
    }

    public function test_user_can_be_created_and_deleted(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(UsersIndex::class)
                ->call('openCreate')
                ->set('form.name', 'User Uji Livewire')
                ->set('form.email', 'user.uji@example.test')
                ->set('form.username', 'useruji')
                ->set('form.password', 'password123')
                ->set('form.roles', ['admin'])
                ->set('form.is_verified', true)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $created = User::query()->where('email', 'user.uji@example.test')->first();

            $this->assertNotNull($created);
            $this->assertTrue($created->hasRole('admin'));

            Livewire::test(UsersIndex::class)
                ->call('confirmDelete', $created->id)
                ->call('delete');

            $this->assertNull(User::query()->find($created->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_role_can_be_created_and_deleted(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(RolesIndex::class)
                ->call('openCreate')
                ->set('form.name', 'role-uji-livewire')
                ->set('form.panel_permissions', ['access_user_panel'])
                ->set('form.permissions', [])
                ->call('save')
                ->assertHasNoErrors();

            $role = Role::query()->where('name', 'role-uji-livewire')->first();

            $this->assertNotNull($role);
            $this->assertTrue($role->hasPermissionTo('access_user_panel'));

            Livewire::test(RolesIndex::class)
                ->call('confirmDelete', $role->id)
                ->call('delete');

            $this->assertNull(Role::query()->find($role->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_non_admin_user_cannot_open_admin_pages(): void
    {
        $user = $this->activeRegularUser();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/admin/pengguna')->assertRedirect(route('panel.user.dashboard'));
        $this->get('/panel/admin/backup')->assertRedirect(route('panel.user.dashboard'));
    }

    public function test_image_view_requires_signature_and_blocks_traversal(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        Storage::fake('public');
        Storage::disk('public')->put('photos/test.jpg', base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAH/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAqf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/AX//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/AX//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAY/AX//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/IV//2gAMAwEAAgADAAAAEP/EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQMBAT8QH//EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQIBAT8QH//EABQQAQAAAAAAAAAAAAAAAAAAABD/2gAIAQEAAT8QH//Z'));

        $this->actingAs($user);

        $valid = URL::temporarySignedRoute('image-view', now()->addMinutes(5), ['path' => 'photos/test.jpg']);
        $this->get($valid)->assertOk();

        foreach (['../.env', 'foo/../../.env', 'employeeapp/backup.zip', 'logs/laravel.log'] as $path) {
            $signed = URL::temporarySignedRoute('image-view', now()->addMinutes(5), ['path' => $path]);
            $this->get($signed)->assertNotFound();
        }

        $unsigned = route('image-view', ['path' => 'photos/test.jpg']);
        $this->get($unsigned)->assertForbidden();
    }

    public function test_admin_crud_view_modal_is_read_only_and_opens(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            $record = MasterOfficeLocation::query()->create([
                'name' => 'Kantor Lihat',
                'code' => 'VIEW-01',
                'latitude' => -6.2,
                'longitude' => 106.8,
                'radius' => 100,
                'is_active' => true,
            ]);

            Livewire::test(AdminCrudIndex::class, ['module' => 'lokasi-kantor'])
                ->call('openView', $record->id)
                ->assertSet('viewingId', $record->id)
                ->assertSet('showForm', false)
                ->assertSee('Kantor Lihat')
                ->call('closeView')
                ->assertSet('viewingId', null);
        } finally {
            DB::rollBack();
        }
    }

    public function test_users_can_be_bulk_verified_and_deleted(): void
    {
        $actor = $this->superadmin();

        if (! $actor) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($actor);

        DB::beginTransaction();

        try {
            $first = User::query()->create([
                'name' => 'Bulk Satu',
                'email' => 'bulk.satu@example.test',
                'username' => 'bulksatu',
                'password' => 'password123',
                'is_verified' => false,
                'is_active' => true,
            ]);
            $first->assignRole('user');

            $second = User::query()->create([
                'name' => 'Bulk Dua',
                'email' => 'bulk.dua@example.test',
                'username' => 'bulkdua',
                'password' => 'password123',
                'is_verified' => false,
                'is_active' => true,
            ]);
            $second->assignRole('user');

            Livewire::test(UsersIndex::class)
                ->set('selectedUserIds', [(string) $first->id, (string) $second->id])
                ->call('verifySelected');

            $this->assertTrue($first->fresh()->is_verified);
            $this->assertTrue($second->fresh()->is_verified);

            Livewire::test(UsersIndex::class)
                ->set('selectedUserIds', [(string) $first->id, (string) $second->id])
                ->call('deleteSelected');

            $this->assertNull(User::query()->find($first->id));
            $this->assertNull(User::query()->find($second->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_role_bulk_delete_skips_builtin_roles(): void
    {
        $actor = $this->superadmin();

        if (! $actor) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($actor);

        DB::beginTransaction();

        try {
            $custom = Role::query()->create(['name' => 'role-bulk-uji', 'guard_name' => 'web']);
            $builtin = Role::query()->where('name', 'user')->firstOrFail();

            Livewire::test(RolesIndex::class)
                ->set('selectedRoleIds', [(string) $custom->id, (string) $builtin->id])
                ->call('deleteSelected');

            $this->assertNull(Role::query()->find($custom->id));
            $this->assertNotNull(Role::query()->find($builtin->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_activity_log_filters_and_reset_work(): void
    {
        $actor = $this->superadmin();

        if (! $actor) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($actor);

        DB::beginTransaction();

        try {
            Activity::query()->create([
                'log_name' => 'default',
                'description' => 'filter-unik-aktivitas',
                'event' => 'created',
                'causer_type' => $actor->getMorphClass(),
                'causer_id' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Livewire::test(LogsIndex::class, ['type' => 'activity'])
                ->set('event', 'created')
                ->set('causer', $actor->name)
                ->set('dateFrom', now()->toDateString())
                ->set('dateTo', now()->toDateString())
                ->assertSee('filter-unik-aktivitas')
                ->call('resetFilters')
                ->assertSet('event', '')
                ->assertSet('causer', '')
                ->assertSet('dateFrom', '')
                ->assertSet('dateTo', '');
        } finally {
            DB::rollBack();
        }
    }

    public function test_office_location_code_must_be_alpha_dash(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(AdminCrudIndex::class, ['module' => 'lokasi-kantor'])
                ->call('openCreate')
                ->set('form.name', 'Kantor Kode Salah')
                ->set('form.code', 'KODE SALAH!')
                ->set('form.latitude', '-6.2')
                ->set('form.longitude', '106.8')
                ->set('form.radius', 100)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasErrors(['form.code']);

            $this->assertDatabaseMissing('master_office_locations', ['name' => 'Kantor Kode Salah']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_limited_admin_menu_and_superadmin_pages_follow_permissions(): void
    {
        DB::beginTransaction();

        try {
            $role = Role::query()->create(['name' => 'admin-terbatas-uji', 'guard_name' => 'web']);
            $role->givePermissionTo('access_admin_panel');

            $user = User::query()->create([
                'name' => 'Admin Terbatas Uji',
                'email' => 'admin.terbatas@example.test',
                'username' => 'adminterbatas',
                'password' => 'password123',
                'is_verified' => true,
                'is_active' => true,
            ]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get('/panel/admin')
                ->assertOk()
                ->assertSee('Dashboard')
                ->assertDontSee('Kelola Cache')
                ->assertDontSee('Kelola Backup')
                ->assertDontSee('Manajemen Pengguna');

            $this->get('/panel/admin/cache')->assertForbidden();
            $this->get('/panel/admin/backup')->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }
}
