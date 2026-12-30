<?php

namespace Tests\Feature;

use App\Livewire\Panel\AdminCrud\Index as AdminCrudIndex;
use App\Livewire\Panel\MasterData\Index as MasterDataIndex;
use App\Livewire\Panel\Permissions\Create as PermissionsCreate;
use App\Livewire\Panel\PersonalData\Index as PersonalDataIndex;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Models\AttendanceSchedule;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeFamily;
use App\Models\EmployeePermission;
use App\Models\EmployeeRetirement;
use App\Models\EmployeeSalaryCut;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeFamily;
use App\Models\MasterEmployeePermission;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterPromotionType;
use App\Models\MasterStandarHargaSatuan;
use App\Models\MasterSubDepartment;
use App\Models\PayrollComponent;
use App\Models\User;
use App\Support\StaffCrudRegistry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5ACrudFoundationTest extends TestCase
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

    public function test_personal_data_retirement_blocks_deleting_processed_records_and_allows_view(): void
    {
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $owner = User::query()->where('email', $employee->email)->first();

        if (! $owner) {
            $owner = User::factory()->create([
                'email' => $employee->email ?: 'retire-test-'.uniqid().'@example.test',
            ]);
            if (! $employee->email) {
                $employee->update(['email' => $owner->email]);
            }
        }

        $approved = EmployeeRetirement::create([
            'employee_id' => $employee->id,
            'retirement_date' => now()->addMonths(2)->toDateString(),
            'reason' => 'Uji pensiun disetujui',
            'approval_status' => 'approved',
            'users_id' => $owner->id,
        ]);

        $rejected = EmployeeRetirement::create([
            'employee_id' => $employee->id,
            'retirement_date' => now()->addMonths(3)->toDateString(),
            'reason' => 'Uji pensiun ditolak',
            'approval_status' => 'rejected',
            'users_id' => $owner->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(PersonalDataIndex::class, ['module' => 'pensiun'])
            ->call('openView', $approved->id)
            ->assertSet('viewingId', $approved->id)
            ->assertSee('Uji pensiun disetujui')
            ->call('closeView')
            ->assertSet('viewingId', null);

        Livewire::test(PersonalDataIndex::class, ['module' => 'pensiun'])
            ->call('confirmDelete', $approved->id)
            ->assertForbidden();

        Livewire::test(PersonalDataIndex::class, ['module' => 'pensiun'])
            ->set('deletingId', $rejected->id)
            ->call('delete')
            ->assertForbidden();

        $this->assertNotNull(EmployeeRetirement::query()->find($approved->id));
        $this->assertNotNull(EmployeeRetirement::query()->find($rejected->id));
    }

    public function test_staff_crud_soft_delete_preserves_file_restore_and_force_delete_removes_file(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $testPath = 'employee-documents/phase5a-test-'.uniqid().'.pdf';
        Storage::disk('local')->put($testPath, '%PDF-1.4 phase5a test');

        try {
            $doc = EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_type' => 'other',
                'document_name' => 'Dokumen Uji Phase 5A',
                'file_path' => $testPath,
                'uploaded_by' => 'hr',
                'users_id' => $user->id,
            ]);

            $this->actingAs($user);

            // Soft delete preserves physical file
            Livewire::test(StaffCrudIndex::class, ['module' => 'dokumen-pegawai'])
                ->call('confirmDelete', $doc->id)
                ->call('delete');

            $this->assertSoftDeleted('employee_documents', ['id' => $doc->id]);
            $this->assertTrue(Storage::disk('local')->exists($testPath));

            // Restore brings row back
            Livewire::test(StaffCrudIndex::class, ['module' => 'dokumen-pegawai'])
                ->set('trashed', 'only')
                ->call('restore', $doc->id);

            $this->assertNotNull(EmployeeDocument::query()->find($doc->id));
            $this->assertTrue(Storage::disk('local')->exists($testPath));

            // Force delete removes DB row AND physical file
            Livewire::test(StaffCrudIndex::class, ['module' => 'dokumen-pegawai'])
                ->call('confirmDelete', $doc->id)
                ->call('delete')
                ->set('trashed', 'only')
                ->call('forceDelete', $doc->id);

            $this->assertNull(EmployeeDocument::withTrashed()->find($doc->id));
            $this->assertFalse(Storage::disk('local')->exists($testPath));
        } finally {
            if (Storage::disk('local')->exists($testPath)) {
                Storage::disk('local')->delete($testPath);
            }
        }
    }

    public function test_permissions_allow_overlap_with_cancelled_and_hr_without_employee_sees_create_button(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();
        $permissionType = MasterEmployeePermission::query()
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%cuti%'])
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%leave%'])
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%sakit%'])
            ->first() ?? MasterEmployeePermission::query()->first();

        if (! $employee || ! $permissionType) {
            $this->markTestSkipped('Seeded employee or permission type is not available.');
        }

        $start = now()->addDays(40)->toDateString();
        $end = now()->addDays(41)->toDateString();

        EmployeePermission::create([
            'employee_id' => $employee->id,
            'permission_id' => $permissionType->id,
            'start_permission_date' => $start,
            'end_permission_date' => $end,
            'permission_desc' => 'Izin ditolak sebelumnya',
            'approval_status' => 'rejected',
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(PermissionsCreate::class)
            ->set('employee_id', (string) $employee->id)
            ->set('permission_id', (string) $permissionType->id)
            ->set('start_permission_date', $start)
            ->set('end_permission_date', $end)
            ->set('permission_desc', 'Pengajuan baru menimpa izin ditolak')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(
            EmployeePermission::query()
                ->where('employee_id', $employee->id)
                ->where('permission_desc', 'Pengajuan baru menimpa izin ditolak')
                ->where('approval_status', 'pending')
                ->exists()
        );

        // Second attempt overlapping the pending permission must fail
        Livewire::test(PermissionsCreate::class)
            ->set('employee_id', (string) $employee->id)
            ->set('permission_id', (string) $permissionType->id)
            ->set('start_permission_date', $start)
            ->set('end_permission_date', $end)
            ->set('permission_desc', 'Pengajuan duplikat pending')
            ->call('save')
            ->assertHasErrors(['end_permission_date']);

        // HR user without an Employee record sees "+ Ajukan Izin"
        $hrWithoutEmployee = User::factory()->create([
            'email' => 'hr-no-emp-'.uniqid().'@example.test',
            'is_active' => true,
            'is_verified' => true,
        ]);
        $hrWithoutEmployee->givePermissionTo(['view_any_employee_permission', 'create_employee_permission']);
        if ($user->roles()->exists()) {
            $hrWithoutEmployee->assignRole($user->roles()->first()->name);
        }

        $this->actingAs($hrWithoutEmployee)
            ->get('/panel/employee/izin')
            ->assertOk()
            ->assertSee('Ajukan Izin');
    }

    public function test_staff_crud_jadwal_khusus_defaults_is_working_false_and_payroll_status_map(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'jadwal-khusus'])
            ->call('openCreate')
            ->assertSet('form.is_working', false);

        $payrollMeta = StaffCrudRegistry::get('payroll');
        $statusColumn = collect($payrollMeta['columns'])->firstWhere('field', 'payment_status');
        $this->assertIsArray($statusColumn);
        $this->assertArrayHasKey('calculated', $statusColumn['map']);
        $this->assertArrayHasKey('approved', $statusColumn['map']);
        $this->assertArrayHasKey('draft', $statusColumn['map']);
        $this->assertArrayHasKey('paid', $statusColumn['map']);
    }

    public function test_staff_crud_pinjaman_formats_percent_vs_rp_visibility_filter_view_and_bulk_delete(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $pct = EmployeeSalaryCut::create([
            'employee_id' => $employee->id,
            'cut_name' => 'Potongan Persen Uji 5A',
            'cut_type' => 'permanent',
            'calculation_type' => 'percentage',
            'amount' => 2.5,
            'start_date' => now()->toDateString(),
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $fixed = EmployeeSalaryCut::create([
            'employee_id' => $employee->id,
            'cut_name' => 'Cicilan Tetap Uji 5A',
            'cut_type' => 'temporary',
            'calculation_type' => 'fixed',
            'amount' => 150000,
            'start_date' => now()->toDateString(),
            'installment_months' => 6,
            'paid_months' => 1,
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        $component = Livewire::test(StaffCrudIndex::class, ['module' => 'pinjaman'])
            ->set('search', 'Uji 5A')
            ->assertSee('2,5%')
            ->assertSee('Rp 150.000')
            ->set('filters.cut_type', 'permanent')
            ->assertSee('Potongan Persen Uji 5A')
            ->assertDontSee('Cicilan Tetap Uji 5A')
            ->call('openView', $pct->id)
            ->assertSet('viewingId', $pct->id)
            ->assertSee('Potongan Persen Uji 5A')
            ->call('closeView');

        // Visibility: installment_months & paid_months hidden when cut_type === 'permanent'
        $pinjamanMeta = StaffCrudRegistry::get('pinjaman');
        $installmentField = collect($pinjamanMeta['fields'])->firstWhere('name', 'installment_months');
        $paidField = collect($pinjamanMeta['fields'])->firstWhere('name', 'paid_months');

        $component->call('openCreate')
            ->set('form.cut_type', 'permanent');

        $this->assertFalse($component->instance()->isFieldVisible($installmentField));
        $this->assertFalse($component->instance()->isFieldVisible($paidField));

        $component->set('form.cut_type', 'temporary');
        $this->assertTrue($component->instance()->isFieldVisible($installmentField));
        $this->assertTrue($component->instance()->isFieldVisible($paidField));

        // Bulk delete removes selected records
        $component->call('closeForm')
            ->set('filters.cut_type', '')
            ->set('selectedIds', [(string) $pct->id, (string) $fixed->id])
            ->call('deleteSelected');

        $this->assertDatabaseMissing('employee_salary_cuts', ['id' => $pct->id]);
        $this->assertDatabaseMissing('employee_salary_cuts', ['id' => $fixed->id]);
    }

    public function test_data_keluarga_rejects_duplicate_encrypted_nik_and_overlength_nik(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();
        $relation = MasterEmployeeFamily::query()->first();

        if (! $employee || ! $relation) {
            $this->markTestSkipped('Seeded employee or family relation is not available.');
        }

        $nik = '330301'.random_int(1000000000, 9999999999);

        EmployeeFamily::create([
            'employees_id' => $employee->id,
            'master_employee_families_id' => $relation->id,
            'family_name' => 'Anggota Pertama Uji 5A',
            'family_gender' => 'male',
            'family_id_number' => $nik,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Reject duplicate encrypted NIK
        Livewire::test(StaffCrudIndex::class, ['module' => 'data-keluarga'])
            ->call('openCreate')
            ->set('form.employees_id', (string) $employee->id)
            ->set('form.master_employee_families_id', (string) $relation->id)
            ->set('form.family_name', 'Anggota Duplikat Uji 5A')
            ->set('form.family_gender', 'female')
            ->set('form.family_id_number', $nik)
            ->call('save')
            ->assertHasErrors(['form.family_id_number']);

        // Reject > 20 chars
        Livewire::test(StaffCrudIndex::class, ['module' => 'data-keluarga'])
            ->call('openCreate')
            ->set('form.employees_id', (string) $employee->id)
            ->set('form.master_employee_families_id', (string) $relation->id)
            ->set('form.family_name', 'Anggota Panjang Uji 5A')
            ->set('form.family_gender', 'male')
            ->set('form.family_id_number', str_repeat('1', 21))
            ->call('save')
            ->assertHasErrors(['form.family_id_number']);
    }

    public function test_master_data_mkg_shs_promotion_type_view_filter_and_bulk_delete(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        // MKG rejects non-numeric and > 33
        Livewire::test(MasterDataIndex::class, ['module' => 'mkg'])
            ->call('openCreate')
            ->set('form.service_grade', 'abc')
            ->call('save')
            ->assertHasErrors(['form.service_grade']);

        Livewire::test(MasterDataIndex::class, ['module' => 'mkg'])
            ->call('openCreate')
            ->set('form.service_grade', 34)
            ->call('save')
            ->assertHasErrors(['form.service_grade']);

        $validMkg = MasterEmployeeServiceGrade::query()->where('service_grade', 33)->exists() ? null : 33;
        if ($validMkg !== null) {
            Livewire::test(MasterDataIndex::class, ['module' => 'mkg'])
                ->call('openCreate')
                ->set('form.service_grade', 33)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();
        }

        // SHS accepts non-1000 amount
        Livewire::test(MasterDataIndex::class, ['module' => 'shs'])
            ->call('openCreate')
            ->set('form.code', 'SHS-5A-'.uniqid())
            ->set('form.name', 'SHS Non Kelipatan Uji 5A')
            ->set('form.category', 'Uji')
            ->set('form.amount', 125500)
            ->set('form.unit', 'per_day')
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $shs = MasterStandarHargaSatuan::query()->where('name', 'SHS Non Kelipatan Uji 5A')->first();
        $this->assertNotNull($shs);
        $this->assertEquals(125500, (float) $shs->amount);

        // jenis-kenaikan-pangkat sets users_id and enforces unique code
        $uniqueCode = 'KP-5A-'.random_int(100, 999);
        Livewire::test(MasterDataIndex::class, ['module' => 'jenis-kenaikan-pangkat'])
            ->call('openCreate')
            ->set('form.code', $uniqueCode)
            ->set('form.name', 'Kenaikan Pangkat Uji 5A')
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $kp = MasterPromotionType::query()->where('code', $uniqueCode)->first();
        $this->assertNotNull($kp);
        $this->assertSame($user->id, $kp->users_id);

        Livewire::test(MasterDataIndex::class, ['module' => 'jenis-kenaikan-pangkat'])
            ->call('openCreate')
            ->set('form.code', $uniqueCode)
            ->set('form.name', 'Kenaikan Pangkat Duplikat 5A')
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasErrors(['form.code']);

        // openView, relation filter on sub-bagian, and bulk delete
        $deptA = MasterDepartment::create(['name' => 'Dept Uji A 5A', 'type' => 'Bagian', 'is_active' => true, 'users_id' => $user->id]);
        $deptB = MasterDepartment::create(['name' => 'Dept Uji B 5A', 'type' => 'Bagian', 'is_active' => true, 'users_id' => $user->id]);
        $subA = MasterSubDepartment::create(['departments_id' => $deptA->id, 'name' => 'Sub Uji Alpha 5A', 'is_active' => true, 'users_id' => $user->id]);
        $subB = MasterSubDepartment::create(['departments_id' => $deptB->id, 'name' => 'Sub Uji Beta 5A', 'is_active' => true, 'users_id' => $user->id]);

        Livewire::test(MasterDataIndex::class, ['module' => 'sub-bagian'])
            ->set('filters.departments_id', (string) $deptA->id)
            ->assertSee('Sub Uji Alpha 5A')
            ->assertDontSee('Sub Uji Beta 5A')
            ->call('openView', $subA->id)
            ->assertSet('viewingId', $subA->id)
            ->assertSee('Sub Uji Alpha 5A')
            ->call('closeView')
            ->set('filters.departments_id', '')
            ->set('selectedIds', [(string) $subA->id, (string) $subB->id])
            ->call('deleteSelected');

        $this->assertNull(MasterSubDepartment::query()->find($subA->id));
        $this->assertNull(MasterSubDepartment::query()->find($subB->id));
    }

    public function test_admin_crud_komponen_payroll_and_jadwal_kehadiran(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        // Decimal default_amount accepted
        $decCode = 'DEC_5A_'.random_int(100, 999);
        Livewire::test(AdminCrudIndex::class, ['module' => 'komponen-payroll'])
            ->call('openCreate')
            ->set('form.component_name', 'Komponen Desimal Uji 5A')
            ->set('form.component_code', $decCode)
            ->set('form.component_type', 'deduction')
            ->set('form.calculation_method', 'percentage')
            ->set('form.default_amount', 2.5)
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $dec = PayrollComponent::query()->where('component_code', $decCode)->first();
        $this->assertNotNull($dec);
        $this->assertEquals(2.5, (float) $dec->default_amount);

        // Null default_amount allowed when formula
        $formulaCode = 'FRM_5A_'.random_int(100, 999);
        Livewire::test(AdminCrudIndex::class, ['module' => 'komponen-payroll'])
            ->call('openCreate')
            ->set('form.component_name', 'Komponen Formula Uji 5A')
            ->set('form.component_code', $formulaCode)
            ->set('form.component_type', 'bonus')
            ->set('form.calculation_method', 'formula')
            ->set('form.default_amount', '')
            ->set('form.formula', 'base_salary * 0.1')
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(PayrollComponent::query()->where('component_code', $formulaCode)->exists());

        // Filter by component_type
        Livewire::test(AdminCrudIndex::class, ['module' => 'komponen-payroll'])
            ->set('search', 'Uji 5A')
            ->set('filters.component_type', 'bonus')
            ->assertSee('Komponen Formula Uji 5A')
            ->assertDontSee('Komponen Desimal Uji 5A');

        // jadwal-kehadiran includes late_threshold in table & View modal
        $schedule = AttendanceSchedule::query()->first();
        if ($schedule) {
            Livewire::test(AdminCrudIndex::class, ['module' => 'jadwal-kehadiran'])
                ->assertSee('Batas Telat')
                ->call('openView', $schedule->id)
                ->assertSet('viewingId', $schedule->id)
                ->assertSee('Batas Telat');
        }
    }
}
