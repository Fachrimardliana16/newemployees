<?php

namespace Tests\Feature;

use App\Livewire\Panel\Employees\Index as EmployeeIndex;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeMutation;
use App\Models\EmployeePromotion;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
use App\Services\EmployeeCareerService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PanelEmployeeAuditFixesTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    private function admin(): ?User
    {
        return User::query()->where('email', 'yuninur@pdampurbalingga.co.id')->first();
    }

    private function employeePanelUser(array $permissions): User
    {
        $user = User::query()->create([
            'name' => 'Audit Employee Panel User',
            'email' => 'audit-employee-panel-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'is_verified' => true,
            'is_active' => true,
        ]);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_limited_employee_panel_user_cannot_open_staff_crud_or_payroll(): void
    {
        DB::beginTransaction();

        try {
            $user = $this->employeePanelUser(['access_employee_panel', 'view_any_employee']);
            $employee = Employee::query()->first();

            $this->actingAs($user);

            $this->get('/panel/employee/pegawai')->assertOk();
            $this->get('/panel/employee/staf/gaji')->assertForbidden();
            $this->get('/panel/employee/payroll')->assertForbidden();
            $this->get('/panel/employee/absensi')->assertForbidden();
            $this->get('/panel/employee/master/gaji-pokok')->assertForbidden();

            if ($employee) {
                $this->get('/panel/employee/pegawai/'.$employee->id)->assertForbidden();
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_finance_tab_is_hidden_without_payroll_permission(): void
    {
        $admin = $this->admin();
        $superadmin = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $admin || ! $superadmin || ! $employee) {
            $this->markTestSkipped('Seeded users/employee are not available.');
        }

        $this->actingAs($admin);
        $this->get('/panel/employee/pegawai/'.$employee->id)
            ->assertOk()
            ->assertDontSee('Finansial & Asuransi');

        $this->actingAs($superadmin);
        $this->get('/panel/employee/pegawai/'.$employee->id)
            ->assertOk()
            ->assertSee('Finansial & Asuransi');
    }

    public function test_agreement_observer_does_not_reassign_employee_login_or_reset_profile(): void
    {
        $employee = Employee::query()->whereNotNull('users_id')->first();
        $admin = $this->admin();
        $agreementType = MasterEmployeeAgreement::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();
        $position = MasterEmployeePosition::query()->first();
        $department = MasterDepartment::query()->first();
        $grade = MasterEmployeeGrade::query()->first();

        if (! $employee || ! $admin || ! $agreementType || ! $status || ! $position || ! $department || ! $grade) {
            $this->markTestSkipped('Seeded agreement references are not available.');
        }

        DB::beginTransaction();

        try {
            $originalUserId = $employee->users_id;
            $originalLeave = $employee->leave_balance;
            $originalName = $employee->name;

            $agreement = EmployeeAgreement::query()->create([
                'employees_id' => $employee->id,
                'agreement_number' => 'AUDIT-'.uniqid(),
                'name' => 'Nama Kontrak Berbeda',
                'agreement_id' => $agreementType->id,
                'employment_status_id' => $status->id,
                'employee_position_id' => $position->id,
                'departments_id' => $department->id,
                'basic_salary_id' => $grade->id,
                'agreement_date_start' => now()->toDateString(),
                'users_id' => $admin->id,
            ]);

            $employee->refresh();

            $this->assertSame($originalUserId, $employee->users_id);
            $this->assertSame($originalLeave, $employee->leave_balance);
            $this->assertSame($originalName, $employee->name);

            $agreement->update(['is_active' => false]);
            $employee->refresh();

            $this->assertSame($originalUserId, $employee->users_id);
            $this->assertSame($originalLeave, $employee->leave_balance);
            $this->assertSame($originalName, $employee->name);
        } finally {
            DB::rollBack();
        }
    }

    public function test_draft_promotion_does_not_change_employee_salary_until_applied(): void
    {
        $employee = Employee::query()->whereNotNull('basic_salary_id')->first();
        $grades = MasterEmployeeGrade::query()->where('id', '!=', $employee?->basic_salary_id)->limit(2)->get();
        $superadmin = $this->superadmin();

        if (! $employee || $grades->count() < 2 || ! $superadmin) {
            $this->markTestSkipped('Promotion references are not available.');
        }

        DB::beginTransaction();

        try {
            $originalSalary = $employee->basic_salary_id;

            $promotion = EmployeePromotion::query()->create([
                'decision_letter_number' => 'AUDIT-PROMO-'.uniqid(),
                'promotion_date' => now()->toDateString(),
                'employee_id' => $employee->id,
                'old_basic_salary_id' => $originalSalary,
                'new_basic_salary_id' => $grades->firstWhere('id', '!=', $originalSalary)?->id ?? $grades->last()->id,
                'status' => 'draft',
                'is_applied' => false,
                'users_id' => $superadmin->id,
            ]);

            $this->assertSame($originalSalary, $employee->fresh()->basic_salary_id);
            $this->assertFalse((bool) $promotion->fresh()->is_applied);

            app(EmployeeCareerService::class)->apply('kenaikan-golongan', $promotion);

            $employee->refresh();
            $this->assertSame($promotion->new_basic_salary_id, $employee->basic_salary_id);
            $this->assertTrue((bool) $promotion->fresh()->is_applied);
            $this->assertSame('approved', $promotion->fresh()->status);
            $this->assertNotNull($promotion->fresh()->applied_at);
        } finally {
            DB::rollBack();
        }
    }

    public function test_mutation_realisation_updates_employee_and_marks_record_applied(): void
    {
        $employee = Employee::query()
            ->whereNotNull('departments_id')
            ->whereNotNull('employee_position_id')
            ->first();
        $superadmin = $this->superadmin();
        $department = MasterDepartment::query()->first();
        $position = MasterEmployeePosition::query()->first();

        if (! $employee || ! $superadmin || ! $department || ! $position) {
            $this->markTestSkipped('Mutation references are not available.');
        }

        DB::beginTransaction();

        try {
            $mutation = EmployeeMutation::query()->create([
                'decision_letter_number' => 'AUDIT-MUTASI-'.uniqid(),
                'mutation_date' => now()->toDateString(),
                'employee_id' => $employee->id,
                'old_department_id' => $employee->departments_id,
                'old_position_id' => $employee->employee_position_id,
                'new_department_id' => $department->id,
                'new_position_id' => $position->id,
                'is_applied' => false,
                'users_id' => $superadmin->id,
            ]);

            app(EmployeeCareerService::class)->apply('mutasi', $mutation);

            $employee->refresh();
            $this->assertSame($department->id, $employee->departments_id);
            $this->assertSame($position->id, $employee->employee_position_id);
            $this->assertTrue((bool) $mutation->fresh()->is_applied);
            $this->assertNotNull($mutation->fresh()->applied_at);
        } finally {
            DB::rollBack();
        }
    }

    public function test_employee_deletion_deactivates_linked_account_and_restore_reactivates_it(): void
    {
        $superadmin = $this->superadmin();

        if (! $superadmin) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        DB::beginTransaction();

        try {
            $user = $this->employeePanelUser(['access_user_panel']);
            $user->assignRole('user');

            $employee = Employee::query()->create([
                'name' => 'Audit Delete Employee',
                'email' => 'audit-delete-'.uniqid().'@example.test',
                'users_id' => $user->id,
            ]);

            $this->actingAs($superadmin);

            Livewire::test(EmployeeIndex::class)
                ->call('confirmDelete', $employee->id)
                ->call('deleteEmployee');

            $this->assertSoftDeleted('employees', ['id' => $employee->id]);
            $this->assertFalse((bool) $user->fresh()->is_active);

            Livewire::test(EmployeeIndex::class)
                ->call('restoreEmployee', $employee->id);

            $this->assertNotSoftDeleted('employees', ['id' => $employee->id]);
            $this->assertTrue((bool) $user->fresh()->is_active);
        } finally {
            DB::rollBack();
        }
    }

    public function test_recruitment_generic_crud_is_blocked_and_proper_page_renders(): void
    {
        $superadmin = $this->superadmin();

        if (! $superadmin) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($superadmin);

        $this->get('/panel/employee/staf/lamaran-kerja')->assertNotFound();
        $this->get('/panel/employee/staf/arsip-lamaran')->assertNotFound();
        $this->get('/panel/employee/rekrutmen/lamaran')->assertOk();
        $this->get('/panel/employee/rekrutmen/lamaran?archived=1')->assertOk();

        $application = \App\Models\JobApplication::query()->first();

        if ($application) {
            $this->get('/panel/employee/rekrutmen/lamaran/'.$application->id)->assertOk();
        }
    }

    public function test_dplk_and_dapenma_numbers_are_encrypted_at_rest(): void
    {
        $employee = Employee::query()->whereNotNull('rek_dplk_pribadi')->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded DPLK data is not available.');
        }

        $raw = DB::table('employees')->where('id', $employee->id)->first();
        $plain = (string) $employee->rek_dplk_pribadi;

        $this->assertNotSame('', $plain);
        $this->assertNotSame($plain, (string) $raw->rek_dplk_pribadi);
    }

    public function test_employee_profile_print_hides_finance_for_admin(): void
    {
        $admin = $this->admin();
        $superadmin = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $admin || ! $superadmin || ! $employee) {
            $this->markTestSkipped('Seeded users/employee are not available.');
        }

        $this->actingAs($admin);
        $this->get(route('employees.print', $employee->id))
            ->assertOk()
            ->assertDontSee('No. Rekening Bank');

        $this->actingAs($superadmin);
        $this->get(route('employees.print', $employee->id))
            ->assertOk()
            ->assertSee('No. Rekening Bank');
    }

    public function test_employee_export_masks_finance_columns_for_admin(): void
    {
        $admin = $this->admin();
        $employee = Employee::query()->whereNotNull('rek_dplk_pribadi')->first();

        if (! $admin || ! $employee) {
            $this->markTestSkipped('Seeded admin/employee finance data is not available.');
        }

        $this->actingAs($admin);

        $response = \App\Filament\Employee\Resources\EmployeeResource::employeeExportCsvResponse([$employee->id]);

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString('***', $csv);
        $this->assertStringNotContainsString((string) $employee->rek_dplk_pribadi, $csv);
    }

    public function test_employee_dashboard_adds_filament_widgets_with_permission_limits(): void
    {
        $superadmin = $this->superadmin();
        $admin = $this->admin();

        if (! $superadmin || ! $admin) {
            $this->markTestSkipped('Seeded users are not available.');
        }

        $this->actingAs($superadmin);
        $this->get('/panel/employee')
            ->assertOk()
            ->assertSee('Ringkasan hari ini')
            ->assertSee('Rekrutmen')
            ->assertSee('interview terjadwal')
            ->assertSee('pegawai aktif')
            ->assertSee('Komposisi Pegawai')
            ->assertSee('Kehadiran Hari Ini')
            ->assertSee('Tren Kehadiran Harian')
            ->assertSee('Pemantauan &amp; agenda', false)
            ->assertSee('Ulang Tahun Bulan Ini')
            ->assertSee('Kenaikan Berkala Tahun Ini')
            ->assertSee('Kenaikan Golongan Tahun Ini')
            ->assertSee('Terlambat Tertinggi')
            ->assertSee('Tidak Berangkat Tertinggi')
            ->assertSee('Golongan Tertinggi')
            ->assertSee('Jadwal Pembaruan Kontrak')
            ->assertSee('Sedang Izin / Tidak Masuk / Cuti')
            ->assertSee('Akan Pensiun Tahun Ini')
            ->assertSee('Kontrak Kerja')
            ->assertSee('Izin &amp; Cuti', false);

        $this->actingAs($admin);
        $this->get('/panel/employee')
            ->assertOk()
            ->assertSee('Ringkasan hari ini')
            ->assertSee('pegawai aktif')
            ->assertSee('Komposisi Pegawai')
            ->assertSee('Ulang Tahun Bulan Ini')
            ->assertSee('Golongan Tertinggi')
            ->assertSee('Sedang Izin / Tidak Masuk / Cuti')
            ->assertSee('Akan Pensiun Tahun Ini')
            ->assertDontSee('Rekrutmen')
            ->assertDontSee('interview terjadwal')
            ->assertDontSee('Kehadiran Hari Ini')
            ->assertDontSee('Tren Kehadiran Harian')
            ->assertDontSee('Kenaikan Berkala Tahun Ini')
            ->assertDontSee('Kenaikan Golongan Tahun Ini')
            ->assertDontSee('Terlambat Tertinggi')
            ->assertDontSee('Tidak Berangkat Tertinggi')
            ->assertDontSee('Jadwal Pembaruan Kontrak');
    }

    public function test_attendance_filter_uses_real_attendance_states(): void
    {
        $superadmin = $this->superadmin();

        if (! $superadmin) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($superadmin);

        $this->get('/panel/employee/absensi')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('check_in');
    }
}
