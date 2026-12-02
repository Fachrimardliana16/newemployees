<?php

namespace Tests\Feature;

use App\Livewire\Panel\MasterData\Index as MasterDataIndex;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeArchiveType;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterSubDepartment;
use App\Models\User;
use App\Support\MasterDataRegistry;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PanelMasterDataTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    public function test_all_registered_master_modules_render_in_employee_panel(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        foreach (MasterDataRegistry::all() as $key => $meta) {
            $this->get('/panel/employee/master/'.$key)
                ->assertOk()
                ->assertSee($meta['title']);
        }
    }

    public function test_unknown_master_module_returns_not_found(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/master/tidak-ada')->assertNotFound();
    }

    public function test_master_menu_points_to_livewire_pages(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee')
            ->assertOk()
            ->assertSee('/panel/employee/master/bagian')
            ->assertSee('/panel/employee/master/jenis-izin');
    }

    public function test_create_update_and_delete_bagian(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(MasterDataIndex::class, ['module' => 'bagian'])
                ->call('openCreate')
                ->set('form.name', 'Bagian Uji Livewire')
                ->set('form.desc', 'Dibuat oleh test')
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $record = MasterDepartment::query()
                ->where('name', 'Bagian Uji Livewire')
                ->first();

            $this->assertNotNull($record);
            $this->assertSame('Bagian', $record->type);
            $this->assertSame($user->id, $record->users_id);

            Livewire::test(MasterDataIndex::class, ['module' => 'bagian'])
                ->call('openEdit', $record->id)
                ->assertSet('form.name', 'Bagian Uji Livewire')
                ->set('form.name', 'Bagian Uji Revisi')
                ->call('save')
                ->assertHasNoErrors();

            $this->assertSame('Bagian Uji Revisi', $record->fresh()->name);

            Livewire::test(MasterDataIndex::class, ['module' => 'bagian'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertNull(MasterDepartment::query()->find($record->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_master_module_requires_a_name(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        Livewire::test(MasterDataIndex::class, ['module' => 'jenis-arsip'])
            ->call('openCreate')
            ->set('form.name', '')
            ->call('save')
            ->assertHasErrors(['form.name']);

        $this->assertSame(0, MasterEmployeeArchiveType::query()->where('name', '')->count());
    }

    public function test_sub_bagian_requires_an_existing_department(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            $department = MasterDepartment::query()->where('is_active', true)->first();

            if (! $department) {
                $this->markTestSkipped('No active department in the seeded database.');
            }

            Livewire::test(MasterDataIndex::class, ['module' => 'sub-bagian'])
                ->call('openCreate')
                ->set('form.name', 'Sub Bagian Uji Livewire')
                ->set('form.departments_id', $department->id)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $record = MasterSubDepartment::query()->where('name', 'Sub Bagian Uji Livewire')->first();

            $this->assertNotNull($record);
            $this->assertSame($department->id, (int) $record->departments_id);

            Livewire::test(MasterDataIndex::class, ['module' => 'sub-bagian'])
                ->call('openCreate')
                ->set('form.name', 'Sub Bagian Tanpa Induk')
                ->set('form.departments_id', null)
                ->call('save')
                ->assertHasErrors(['form.departments_id']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_user_panel_has_no_master_data_routes(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/user/master/bagian')->assertNotFound();
        $this->get('/panel/employee/master/bagian')->assertRedirect(route('panel.user.dashboard'));
    }

    public function test_create_update_and_delete_gaji_pokok(): void
    {
        $user = $this->superadmin();
        $grade = MasterEmployeeGrade::query()->where('is_active', true)->first();
        $serviceGrade = MasterEmployeeServiceGrade::query()->where('is_active', true)->first();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        if (! $grade || ! $serviceGrade) {
            $this->markTestSkipped('Seeded grade or service grade is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(MasterDataIndex::class, ['module' => 'gaji-pokok'])
                ->call('openCreate')
                ->set('form.employee_grade_id', $grade->id)
                ->set('form.employee_service_grade_id', $serviceGrade->id)
                ->set('form.amount', 4500000)
                ->set('form.desc', 'Uji gaji pokok Livewire')
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $record = MasterEmployeeBasicSalary::query()
                ->where('desc', 'Uji gaji pokok Livewire')
                ->first();

            $this->assertNotNull($record);
            $this->assertSame((int) $grade->id, (int) $record->employee_grade_id);
            $this->assertSame((int) $serviceGrade->id, (int) $record->employee_service_grade_id);
            $this->assertSame(4500000.0, (float) $record->amount);

            Livewire::test(MasterDataIndex::class, ['module' => 'gaji-pokok'])
                ->call('openEdit', $record->id)
                ->assertSet('form.amount', fn ($value): bool => (float) $value === 4500000.0)
                ->set('form.amount', 5000000)
                ->call('save')
                ->assertHasNoErrors();

            $this->assertSame(5000000.0, (float) $record->fresh()->amount);

            Livewire::test(MasterDataIndex::class, ['module' => 'gaji-pokok'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertNull(MasterEmployeeBasicSalary::query()->find($record->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_gaji_pokok_validates_relations_and_amount(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        Livewire::test(MasterDataIndex::class, ['module' => 'gaji-pokok'])
            ->call('openCreate')
            ->set('form.employee_grade_id', null)
            ->set('form.employee_service_grade_id', null)
            ->set('form.amount', '')
            ->call('save')
            ->assertHasErrors([
                'form.employee_grade_id',
                'form.employee_service_grade_id',
                'form.amount',
            ]);
    }

    public function test_search_matches_related_grade_name(): void
    {
        $user = $this->superadmin();
        $record = MasterEmployeeBasicSalary::query()->with('employeeGrade')->first();

        if (! $user || ! $record?->employeeGrade) {
            $this->markTestSkipped('Seeded basic salary with a grade is not available.');
        }

        $this->actingAs($user);

        Livewire::test(MasterDataIndex::class, ['module' => 'gaji-pokok'])
            ->set('search', $record->employeeGrade->name)
            ->assertOk()
            ->assertSee($record->employeeGrade->name);
    }
}
