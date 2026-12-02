<?php

namespace Tests\Feature;

use App\Livewire\Panel\Auth\Login as PanelLogin;
use App\Livewire\Panel\Documents as PanelDocuments;
use App\Livewire\Panel\Employees\Show;
use App\Livewire\Panel\Permissions\Create as PermissionCreate;
use App\Livewire\Panel\Permissions\Index as PermissionIndex;
use App\Livewire\Panel\Profile;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeeArchiveType;
use App\Models\MasterEmployeePermission;
use App\Models\User;
use App\Support\EmployeeResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelSmokeTest extends TestCase
{
    public function test_panel_pages_render_for_seeded_superadmin(): void
    {
        $user = User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel')->assertRedirect(route('panel.admin.dashboard'));

        foreach ([
            '/panel/admin',
            '/panel/admin/absensi-saya',
            '/panel/admin/izin',
            '/panel/admin/izin/ajukan',
            '/panel/admin/profil',
            '/panel/admin/dokumen',
            '/panel/employee',
            '/panel/employee/pegawai',
            '/panel/user',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Employee operational pages are no longer mounted under the admin
        // panel; they must be accessed through the employee panel.
        $this->get('/panel/admin/pegawai')->assertNotFound();
        $this->get('/panel/admin/absensi')->assertNotFound();
        $this->get('/panel/admin/payroll')->assertNotFound();

        $this->get('/panel/admin')->assertSee('Admin Panel');
        $this->get('/panel/admin')->assertSee('Manajemen Pengguna');
        $this->get('/panel/employee')->assertSee('Manajemen Pegawai');
        $this->get('/panel/employee')->assertSee('Rekrutmen & Seleksi');
        $this->get('/panel/user')->assertSee('Panel Pegawai');
        $this->get('/panel/user')->assertSee('Data Mandiri');

        $employee = Employee::query()->first();

        if ($employee) {
            $this->get('/panel/employee/pegawai/'.$employee->id)->assertOk();

            foreach (['keluarga', 'dokumen', 'absensi', 'izin'] as $tab) {
                Livewire::test(Show::class, ['employee' => $employee])
                    ->call('setTab', $tab)
                    ->assertOk();
            }
        }
    }

    public function test_employee_role_uses_employee_panel_and_global_modules(): void
    {
        $user = User::role('admin')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded admin-role user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel')->assertRedirect(route('panel.employee.dashboard'));

        foreach ([
            '/panel/employee',
            '/panel/employee/pegawai',
            '/panel/employee/izin',
            '/panel/employee/izin/ajukan',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Admin may manage employees and permission requests, but payroll,
        // attendance, master salary data, and recruitment require their own
        // permissions.
        $this->get('/panel/employee/absensi')->assertForbidden();
        $this->get('/panel/employee/payroll')->assertForbidden();
        $this->get('/panel/employee/master/gaji-pokok')->assertForbidden();
        $this->get('/panel/employee/staf/gaji')->assertForbidden();

        $this->get('/panel/employee')->assertDontSee('Rekrutmen & Seleksi');
        $this->get('/panel/employee')->assertDontSee('Ringkasan Payroll');
        $this->get('/panel/admin')->assertRedirect(route('panel.employee.dashboard'));
        $this->get('/panel/user')->assertOk()->assertSee('Panel Pegawai');
    }

    public function test_user_panel_is_scoped_to_own_data(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        if (! EmployeeResolver::for($user)) {
            $this->markTestSkipped('Seeded employee user is not linked to an employee.');
        }

        $this->actingAs($user);

        $this->get('/panel')->assertRedirect(route('panel.user.dashboard'));

        foreach (['/panel/user', '/panel/user/absensi-saya', '/panel/user/izin', '/panel/user/profil', '/panel/user/dokumen'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/panel/user')->assertSee('Panel Pegawai');
        $this->get('/panel/user')->assertSee('Data Mandiri');

        foreach (['keluarga', 'pelatihan', 'dokumen'] as $tab) {
            Livewire::test(Profile::class)
                ->call('setTab', $tab)
                ->assertOk();
        }

        $this->get('/panel/admin')->assertRedirect(route('panel.user.dashboard'));
        $this->get('/panel/employee')->assertRedirect(route('panel.user.dashboard'));
        $this->get('/panel/user/pegawai')->assertNotFound();
        $this->get('/panel/user/payroll')->assertNotFound();
        $this->get('/panel/user/absensi')->assertNotFound();

        $otherEmployee = Employee::query()->where('id', '!=', $user->employee->id)->first();

        if ($otherEmployee) {
            $this->get('/panel/user/pegawai/'.$otherEmployee->id.'/foto')->assertNotFound();

            $document = EmployeeDocument::create([
                'employee_id' => $otherEmployee->id,
                'document_type' => 'Lain',
                'document_name' => 'Dokumen Lain',
                'file_path' => 'employee-documents/tidak-ada.pdf',
                'uploaded_by' => 'hr',
            ]);

            try {
                $this->get('/panel/user/dokumen/'.$document->id.'/unduh')->assertNotFound();
            } finally {
                $document->forceDelete();
            }
        }
    }

    public function test_permission_request_validates_overlap_and_can_be_approved(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();
        $type = MasterEmployeePermission::query()->first();

        if (! $user?->employee || ! $type) {
            $this->markTestSkipped('Seeded employee or permission type is not available.');
        }

        DB::beginTransaction();

        try {
            $this->actingAs($user);

            Livewire::test(PermissionCreate::class)
                ->set('permission_id', (string) $type->id)
                ->set('start_permission_date', now()->addDays(10)->toDateString())
                ->set('end_permission_date', now()->addDays(12)->toDateString())
                ->set('permission_desc', 'Keperluan keluarga')
                ->set('scan_doc', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'))
                ->call('save')
                ->assertHasNoErrors();

            $this->assertDatabaseHas('employee_permissions', [
                'employee_id' => $user->employee->id,
                'approval_status' => 'pending',
            ]);

            Livewire::test(PermissionCreate::class)
                ->set('permission_id', (string) $type->id)
                ->set('start_permission_date', now()->addDays(11)->toDateString())
                ->set('end_permission_date', now()->addDays(13)->toDateString())
                ->set('permission_desc', 'Tanggal overlap')
                ->call('save')
                ->assertHasErrors('end_permission_date');

            $permission = EmployeePermission::query()->where('employee_id', $user->employee->id)->latest('id')->first();

            $admin = User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
            $this->actingAs($admin);

            Livewire::test(PermissionIndex::class)
                ->call('openAction', $permission->id, 'approved')
                ->set('notes', 'Disetujui')
                ->set('approvalFile', UploadedFile::fake()->create('ttd.pdf', 100, 'application/pdf'))
                ->call('confirmAction')
                ->assertHasNoErrors();

            $this->assertSame('approved', $permission->fresh()->approval_status);
            $this->assertSame($admin->id, $permission->fresh()->approved_by);
        } finally {
            DB::rollBack();
        }
    }

    public function test_panel_login_accepts_seeded_employee(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->get('/panel/login')->assertOk();

        Livewire::test(PanelLogin::class)
            ->set('email', $user->email)
            ->set('password', 'pdam891706')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('panel.user.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_employee_can_upload_own_document(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        Storage::fake('local');
        DB::beginTransaction();

        try {
            $this->actingAs($user);
            $archiveType = MasterEmployeeArchiveType::query()->where('is_active', true)->first();

            Livewire::test(PanelDocuments::class)
                ->call('openUpload')
                ->set('document_name', 'Sertifikat Uji')
                ->set('document_type', 'Sertifikat')
                ->set('archive_type_id', (string) ($archiveType?->id ?? ''))
                ->set('file', UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'))
                ->call('save')
                ->assertHasNoErrors();

            $this->assertDatabaseHas('employee_documents', [
                'employee_id' => $user->employee->id,
                'document_name' => 'Sertifikat Uji',
                'uploaded_by' => 'employee',
            ]);
        } finally {
            DB::rollBack();
        }
    }
}
