<?php

namespace Tests\Feature;

use App\Livewire\Panel\MyAttendance;
use App\Livewire\Panel\Permissions\Index;
use App\Livewire\Panel\Permissions\Index as PermissionIndex;
use App\Livewire\Panel\Profile;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDocument;
use App\Models\EmployeeFamily;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeeFamily;
use App\Models\MasterEmployeePermission;
use App\Models\User;
use App\Services\AttendanceService;
use App\Support\EmployeeResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class PanelUserAuditFixesTest extends TestCase
{
    private function employeeUser(): ?User
    {
        return User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();
    }

    public function test_all_profile_tabs_render(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        foreach (['profil', 'keluarga', 'pelatihan', 'kehadiran', 'izin', 'kontrak', 'karir', 'dokumen'] as $tab) {
            $this->get('/panel/user/profil?tab='.$tab)->assertOk();
        }
    }

    public function test_attendance_summary_uses_real_attendance_states(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            EmployeeAttendanceRecord::query()->create([
                'pin' => $user->employee->attendancePin(),
                'employee_name' => $user->employee->name,
                'attendance_time' => now()->setTime(8, 15),
                'state' => 'check_in',
                'source' => 'online',
                'attendance_status' => 'late',
                'users_id' => $user->id,
            ]);

            Livewire::test(MyAttendance::class)
                ->assertViewHas('summary', fn ($summary): bool => (int) $summary->total_in >= 1)
                ->assertSee('Masuk periode ini')
                ->assertSee('Masuk');
        } finally {
            DB::rollBack();
        }
    }

    public function test_employee_without_machine_pin_can_see_own_attendance(): void
    {
        DB::beginTransaction();

        try {
            $user = User::query()->create([
                'name' => 'Pegawai Tanpa Pin',
                'email' => 'tanpa.pin@example.test',
                'username' => 'tanpa-pin',
                'password' => 'password123',
                'is_verified' => true,
                'is_active' => true,
            ]);

            $employee = Employee::withoutEvents(fn () => Employee::query()->create([
                'name' => 'Pegawai Tanpa Pin',
                'users_id' => $user->id,
                'pin' => null,
            ]));

            EmployeeAttendanceRecord::query()->create([
                'pin' => $employee->id,
                'employee_name' => $employee->name,
                'attendance_time' => now(),
                'state' => 'check_in',
                'source' => 'online',
                'attendance_status' => 'on_time',
                'users_id' => $user->id,
            ]);

            $this->actingAs($user);

            Livewire::test(MyAttendance::class)
                ->assertViewHas('records', fn ($records): bool => $records->total() >= 1);
        } finally {
            DB::rollBack();
        }
    }

    public function test_schedule_outside_work_window_has_no_attendance_states(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        Carbon::setTestNow(Carbon::parse('2026-11-23 10:53:00'));

        try {
            $states = (new AttendanceService)->getAllowedStates($user->employee, now());

            $this->assertSame([], $states);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_employee_resolver_rejects_ambiguous_user_links(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        DB::beginTransaction();

        try {
            Employee::withoutEvents(fn () => Employee::query()->create([
                'name' => 'Duplikat Resolver',
                'users_id' => $user->id,
                'pin' => '999999',
            ]));

            $this->assertNull(EmployeeResolver::for($user));
        } finally {
            DB::rollBack();
        }
    }

    public function test_private_documents_are_downloadable_by_the_owner(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        Storage::fake('local');
        Storage::disk('local')->put('employee-documents/private-test.pdf', 'private-content');

        DB::beginTransaction();

        try {
            $document = EmployeeDocument::query()->create([
                'employee_id' => $user->employee->id,
                'document_type' => 'Sertifikat',
                'document_name' => 'Dokumen Privat',
                'file_path' => 'employee-documents/private-test.pdf',
                'uploaded_by' => 'employee',
                'users_id' => $user->id,
            ]);

            $this->actingAs($user);

            $this->get('/panel/user/dokumen/'.$document->id.'/unduh')
                ->assertOk()
                ->assertDownload('Dokumen Privat');
        } finally {
            DB::rollBack();
        }
    }

    public function test_password_and_contact_can_be_updated_from_profile(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(Profile::class)
                ->call('openPasswordForm')
                ->set('current_password', 'pdam891706')
                ->set('password', 'PasswordBaru123')
                ->set('password_confirmation', 'PasswordBaru123')
                ->call('updatePassword')
                ->assertHasNoErrors();

            $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));

            Livewire::test(Profile::class)
                ->call('openContactForm')
                ->set('contact_phone', '081234567890')
                ->set('contact_address', 'Alamat Uji')
                ->call('updateContact')
                ->assertHasNoErrors();

            $this->assertSame('081234567890', $user->fresh()->employee->phone_number);
        } finally {
            DB::rollBack();
        }
    }

    public function test_attendance_print_route_rejects_another_employees_record(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        DB::beginTransaction();

        try {
            $other = Employee::query()->where('id', '!=', $user->employee->id)->firstOrFail();
            $record = EmployeeAttendanceRecord::query()->create([
                'pin' => $other->attendancePin(),
                'employee_name' => $other->name,
                'attendance_time' => now(),
                'state' => 'check_in',
                'source' => 'online',
                'attendance_status' => 'on_time',
                'users_id' => $user->id,
            ]);

            $this->actingAs($user);

            $this->get(route('attendance.print', $record))->assertNotFound();
        } finally {
            DB::rollBack();
        }
    }

    public function test_private_file_is_not_served_by_the_public_storage_route(): void
    {
        $user = $this->employeeUser();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        Storage::fake('local');
        Storage::disk('local')->put('attendance-photos/private.jpg', 'private');

        $this->actingAs($user);

        $this->get('/storage/attendance-photos/private.jpg')->assertNotFound();

        $signed = URL::temporarySignedRoute('image-view', now()->addMinutes(5), ['path' => 'attendance-photos/private.jpg']);

        $this->get($signed)->assertOk();
    }

    public function test_staff_cannot_approve_their_own_permission_request(): void
    {
        $admin = User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
        $type = MasterEmployeePermission::query()->first();

        if (! $admin?->employee || ! $type) {
            $this->markTestSkipped('Seeded superadmin employee or permission type is not available.');
        }

        Storage::fake('local');
        DB::beginTransaction();

        try {
            $permission = EmployeePermission::query()->create([
                'employee_id' => $admin->employee->id,
                'permission_id' => $type->id,
                'start_permission_date' => now()->addDays(3)->toDateString(),
                'end_permission_date' => now()->addDays(4)->toDateString(),
                'permission_desc' => 'Pengajuan sendiri',
                'approval_status' => 'pending',
                'users_id' => $admin->id,
            ]);

            $this->actingAs($admin);

            Livewire::test(Index::class)
                ->call('openAction', $permission->id, 'approved')
                ->set('approvalFile', UploadedFile::fake()->create('ttd.pdf', 100, 'application/pdf'))
                ->call('confirmAction');

            $this->assertSame('pending', $permission->fresh()->approval_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_approval_requires_a_signed_form_upload(): void
    {
        $admin = User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
        $type = MasterEmployeePermission::query()->first();
        $employee = Employee::query()->where('id', '!=', $admin?->employee?->id)->first();

        if (! $admin || ! $type || ! $employee) {
            $this->markTestSkipped('Seeded approval fixtures are not available.');
        }

        DB::beginTransaction();

        try {
            $permission = EmployeePermission::query()->create([
                'employee_id' => $employee->id,
                'permission_id' => $type->id,
                'start_permission_date' => now()->addDays(3)->toDateString(),
                'end_permission_date' => now()->addDays(4)->toDateString(),
                'permission_desc' => 'Butuh TTD',
                'approval_status' => 'pending',
                'users_id' => $admin->id,
            ]);

            $this->actingAs($admin);

            Livewire::test(Index::class)
                ->call('openAction', $permission->id, 'approved')
                ->call('confirmAction')
                ->assertHasErrors('approvalFile');

            $this->assertSame('pending', $permission->fresh()->approval_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_user_without_employee_does_not_see_attendance_navigation(): void
    {
        DB::beginTransaction();

        try {
            $user = User::query()->create([
                'name' => 'User Tanpa Pegawai',
                'email' => 'tanpa.pegawai@example.test',
                'username' => 'tanpa-pegawai',
                'password' => 'password123',
                'is_verified' => true,
                'is_active' => true,
            ]);
            $user->assignRole('user');

            $this->actingAs($user);

            $this->get('/panel/user')
                ->assertOk()
                ->assertDontSee('/panel/user/kehadiran')
                ->assertSee('/panel/user/profil');
        } finally {
            DB::rollBack();
        }
    }

    public function test_family_id_number_is_encrypted_at_rest(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $familyType = MasterEmployeeFamily::query()->first();

        if (! $familyType) {
            $this->markTestSkipped('Seeded family relation is not available.');
        }

        DB::beginTransaction();

        try {
            $family = EmployeeFamily::query()->create([
                'employees_id' => $user->employee->id,
                'master_employee_families_id' => $familyType->id,
                'family_name' => 'Keluarga Enkripsi',
                'family_gender' => 'male',
                'family_id_number' => '1234567890123456',
                'users_id' => $user->id,
            ]);

            $raw = DB::table('employee_families')->where('id', $family->id)->value('family_id_number');

            $this->assertNotSame('1234567890123456', $raw);
            $this->assertSame('1234567890123456', $family->fresh()->family_id_number);
        } finally {
            DB::rollBack();
        }
    }

    public function test_employee_can_download_leave_form_pdf(): void
    {
        $user = $this->employeeUser();
        $type = MasterEmployeePermission::query()->first();

        if (! $user?->employee || ! $type) {
            $this->markTestSkipped('Seeded employee user or permission type is not available.');
        }

        DB::beginTransaction();

        try {
            $permission = EmployeePermission::query()->create([
                'employee_id' => $user->employee->id,
                'permission_id' => $type->id,
                'start_permission_date' => now()->addDay()->toDateString(),
                'end_permission_date' => now()->addDays(2)->toDateString(),
                'permission_desc' => 'Form cuti uji',
                'approval_status' => 'pending',
                'users_id' => $user->id,
            ]);

            $this->actingAs($user);

            Livewire::test(PermissionIndex::class)
                ->call('downloadForm', $permission->id)
                ->assertFileDownloaded();
        } finally {
            DB::rollBack();
        }
    }

    public function test_employee_cannot_open_hr_report_routes(): void
    {
        $user = $this->employeeUser();
        $other = Employee::query()->where('id', '!=', $user?->employee?->id)->first();

        if (! $user?->employee || ! $other) {
            $this->markTestSkipped('Seeded employee fixtures are not available.');
        }

        $this->actingAs($user);

        $this->get('/attendance-report')->assertNotFound();
        $this->get('/daily-reports-report')->assertNotFound();
        $this->get('/employees/'.$other->id.'/print')->assertNotFound();

        foreach (['promotion', 'mutation', 'retirement', 'appointment', 'psi', 'career_movement'] as $type) {
            $this->get('/career-movement-report?type='.$type)->assertNotFound();
        }
    }
}
