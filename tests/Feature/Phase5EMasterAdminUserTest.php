<?php

namespace Tests\Feature;

use App\Livewire\Panel\AdminCrud\Index as AdminCrudIndex;
use App\Livewire\Panel\MasterData\Index as MasterDataIndex;
use App\Livewire\Panel\Permissions\Index as PermissionsIndex;
use App\Livewire\Panel\Profile;
use App\Livewire\Panel\Users\Index as UsersIndex;
use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\MasterEmployeeBenefit;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeePositionBenefit;
use App\Models\MasterEmployeePositionSalaryCut;
use App\Models\MasterEmployeePermission;
use App\Models\MasterEmployeeSalaryCut;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5EMasterAdminUserTest extends TestCase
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

    public function test_master_position_benefits_and_salary_cuts_sub_crud(): void
    {
        $user = $this->superadmin();
        $position = MasterEmployeePosition::query()->first() ?: MasterEmployeePosition::create([
            'name' => 'Jabatan Uji 5E',
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $benefit = MasterEmployeeBenefit::query()->first() ?: MasterEmployeeBenefit::create([
            'name' => 'Tunjangan Uji 5E',
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $cut = MasterEmployeeSalaryCut::query()->first() ?: MasterEmployeeSalaryCut::create([
            'name' => 'Potongan Uji 5E',
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Position Benefit create / edit / delete
        $comp = Livewire::test(MasterDataIndex::class, ['module' => 'jabatan'])
            ->call('openPositionComp', $position->id, 'benefits')
            ->set('benefitForm.benefit_id', (string) $benefit->id)
            ->set('benefitForm.amount', '750000')
            ->set('benefitForm.desc', 'Tunjangan jabatan uji 5E')
            ->call('savePositionBenefit')
            ->assertHasNoErrors();

        $pb = MasterEmployeePositionBenefit::query()
            ->where('employee_position_id', $position->id)
            ->where('desc', 'Tunjangan jabatan uji 5E')
            ->first();
        $this->assertNotNull($pb);

        $comp->call('editPositionBenefit', $pb->id)
            ->set('benefitForm.amount', '900000')
            ->call('savePositionBenefit')
            ->assertHasNoErrors();
        $this->assertEquals(900000.0, (float) $pb->fresh()->amount);

        $comp->call('deletePositionBenefit', $pb->id);
        $this->assertDatabaseMissing('master_employee_position_benefit', ['id' => $pb->id]);

        // Position Salary Cut create / edit / delete
        $comp->call('setPositionCompTab', 'cuts')
            ->set('cutForm.salary_cuts_id', (string) $cut->id)
            ->set('cutForm.amount', '50000')
            ->set('cutForm.desc', 'Potongan jabatan uji 5E')
            ->call('savePositionCut')
            ->assertHasNoErrors();

        $pc = MasterEmployeePositionSalaryCut::query()
            ->where('employee_position_id', $position->id)
            ->where('desc', 'Potongan jabatan uji 5E')
            ->first();
        $this->assertNotNull($pc);

        $comp->call('editPositionCut', $pc->id)
            ->set('cutForm.amount', '75000')
            ->call('savePositionCut')
            ->assertHasNoErrors();
        $this->assertEquals(75000.0, (float) $pc->fresh()->amount);

        $comp->call('deletePositionCut', $pc->id);
        $this->assertDatabaseMissing('master_employee_position_salary_cuts', ['id' => $pc->id]);
    }

    public function test_admin_users_filters_view_modal_and_admin_crud_filters(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        // Users\Index filters & view modal
        Livewire::test(UsersIndex::class)
            ->set('roleFilter', 'superadmin')
            ->set('verifiedFilter', '1')
            ->set('activeFilter', '1')
            ->assertSee($user->email)
            ->call('openView', $user->id)
            ->assertSee('Detail Pengguna')
            ->assertSee($user->name);

        // AdminCrud\Index filters render cleanly on lokasi-kantor & formula-payroll
        Livewire::test(AdminCrudIndex::class, ['module' => 'lokasi-kantor'])
            ->set('filters.is_active', '1')
            ->assertOk();

        Livewire::test(AdminCrudIndex::class, ['module' => 'formula-payroll'])
            ->set('filters.applies_to', 'all')
            ->set('filters.is_active', '1')
            ->assertOk();
    }

    public function test_user_permission_edit_view_and_cancel_without_enum_error(): void
    {
        $email = 'emp5e-'.uniqid().'@example.test';
        $empUser = User::factory()->create([
            'email' => $email,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $employee = Employee::create([
            'name' => 'Pegawai Izin 5E',
            'email' => $email,
            'account_user_id' => $empUser->id,
            'users_id' => $empUser->id,
        ]);

        $permType = MasterEmployeePermission::query()->first() ?: MasterEmployeePermission::create([
            'name' => 'Izin Pribadi Uji 5E',
            'is_active' => true,
            'users_id' => $empUser->id,
        ]);

        $pending = EmployeePermission::create([
            'employee_id' => $employee->id,
            'permission_id' => $permType->id,
            'start_permission_date' => '2026-12-10',
            'end_permission_date' => '2026-12-11',
            'permission_desc' => 'Alasan awal 5E',
            'approval_status' => 'pending',
            'users_id' => $empUser->id,
        ]);

        $this->actingAs($empUser);

        // View & Edit pending permission
        Livewire::test(PermissionsIndex::class)
            ->call('openView', $pending->id)
            ->assertSee('Alasan awal 5E')
            ->call('closeView')
            ->call('openEdit', $pending->id)
            ->set('editForm.permission_desc', 'Alasan diperbarui 5E')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertSame('Alasan diperbarui 5E', $pending->fresh()->permission_desc);

        // Cancel soft-deletes cleanly (no SQL 1265 ENUM error)
        Livewire::test(PermissionsIndex::class)
            ->call('cancelRequest', $pending->id);

        $this->assertSoftDeleted('employee_permissions', ['id' => $pending->id]);
        $this->assertSame('pending', EmployeePermission::withTrashed()->find($pending->id)?->approval_status);
    }

    public function test_user_profile_contact_and_photo_self_service_update(): void
    {
        Storage::fake('local');

        $email = 'prof5e-'.uniqid().'@example.test';
        $empUser = User::factory()->create([
            'email' => $email,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $employee = Employee::create([
            'name' => 'Pegawai Profil 5E',
            'email' => $email,
            'account_user_id' => $empUser->id,
            'users_id' => $empUser->id,
        ]);

        $this->actingAs($empUser);

        Livewire::test(Profile::class)
            ->call('openContactForm')
            ->set('contact_phone', '081234567890')
            ->set('contact_blood_type', 'O')
            ->set('contact_religion', 'Islam')
            ->set('contact_address', 'Jl. Uji Self-Service No. 5')
            ->set('contact_photo', UploadedFile::fake()->image('avatar5e.jpg', 300, 300))
            ->call('updateContact')
            ->assertHasNoErrors();

        $employee->refresh();
        $this->assertSame('081234567890', $employee->phone_number);
        $this->assertSame('O', $employee->blood_type);
        $this->assertSame('Islam', $employee->religion);
        $this->assertSame('Jl. Uji Self-Service No. 5', $employee->address);
        $this->assertNotEmpty($employee->image);
        Storage::disk('local')->assertExists($employee->image);
    }
}
