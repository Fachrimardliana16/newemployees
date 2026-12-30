<?php

namespace Tests\Feature;

use App\Livewire\Panel\PayrollSimulation;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Livewire\Panel\StaffLetters\Index as StaffLettersIndex;
use App\Models\Employee;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBenefit;
use App\Models\EmployeeMutation;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeePosition;
use App\Models\User;
use App\Support\StaffCrudRegistry;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PanelStaffCrudTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    public function test_staff_modules_render_in_employee_panel(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        foreach (array_keys(StaffCrudRegistry::all()) as $module) {
            $this->get('/panel/employee/staf/'.$module)
                ->assertOk()
                ->assertSee(StaffCrudRegistry::get($module)['title']);
        }
    }

    public function test_unknown_staff_module_returns_not_found(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/staf/tidak-ada')->assertNotFound();
    }

    public function test_machine_log_and_my_activity_pages_render(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/log-mesin')->assertOk();
        $this->get('/panel/employee/log-saya')->assertOk();
    }

    public function test_simulation_and_staff_letters_render(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/simulasi-payroll')->assertOk();
        $this->get('/panel/employee/surat-staf/tugas')->assertOk();
        $this->get('/panel/employee/surat-staf/dinas')->assertOk();
        $this->get('/panel/employee/surat-staf/tidak-ada')->assertNotFound();
    }

    public function test_payroll_simulation_calculates_for_an_employee(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $user || ! $employee) {
            $this->markTestSkipped('Seeded superadmin or employee is not available.');
        }

        $this->actingAs($user);

        Livewire::test(PayrollSimulation::class)
            ->set('employee_id', (string) $employee->id)
            ->set('payroll_period', now()->format('Y-m-d'))
            ->call('calculate')
            ->assertSet('result', fn ($result): bool => is_array($result) && isset($result['net_salary']));
    }

    public function test_staff_assignment_letter_create_and_delete(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();
        $position = MasterEmployeePosition::query()->first();

        if (! $user || ! $employee || ! $position) {
            $this->markTestSkipped('Seeded assignment letter references are not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(StaffLettersIndex::class, ['type' => 'tugas'])
                ->call('openCreate')
                ->set('form.start_date', now()->format('Y-m-d'))
                ->set('form.end_date', now()->format('Y-m-d'))
                ->set('form.assigning_employee_id', $employee->id)
                ->set('form.employee_position_id', $position->id)
                ->set('form.task', 'Tugas uji Livewire')
                ->call('save')
                ->assertHasNoErrors();

            $record = EmployeeAssignmentLetter::query()->where('task', 'Tugas uji Livewire')->first();

            $this->assertNotNull($record);

            Livewire::test(StaffLettersIndex::class, ['type' => 'tugas'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertSoftDeleted($record);
        } finally {
            DB::rollBack();
        }
    }

    public function test_benefit_create_update_and_delete(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $user || ! $employee) {
            $this->markTestSkipped('Seeded superadmin or employee is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(StaffCrudIndex::class, ['module' => 'tunjangan'])
                ->call('openCreate')
                ->set('form.employee_id', $employee->id)
                ->set('form.benefit_name', 'Tunjangan Uji Livewire')
                ->set('form.amount', 250000)
                ->set('form.is_active', true)
                ->call('save')
                ->assertHasNoErrors();

            $record = EmployeeBenefit::query()->where('benefit_name', 'Tunjangan Uji Livewire')->first();

            $this->assertNotNull($record);
            $this->assertSame((int) $employee->id, (int) $record->employee_id);

            Livewire::test(StaffCrudIndex::class, ['module' => 'tunjangan'])
                ->call('openEdit', $record->id)
                ->set('form.amount', 300000)
                ->call('save')
                ->assertHasNoErrors();

            $this->assertSame(300000.0, (float) $record->fresh()->amount);

            Livewire::test(StaffCrudIndex::class, ['module' => 'tunjangan'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertSoftDeleted($record);
        } finally {
            DB::rollBack();
        }
    }

    public function test_salary_cut_validates_required_fields(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'pinjaman'])
            ->call('openCreate')
            ->set('form.cut_name', '')
            ->set('form.cut_type', '')
            ->set('form.amount', '')
            ->call('save')
            ->assertHasErrors([
                'form.employee_id',
                'form.cut_name',
                'form.cut_type',
                'form.amount',
            ]);
    }

    public function test_mutation_create_and_delete_without_applying(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();
        $department = MasterDepartment::query()->first();
        $position = MasterEmployeePosition::query()->first();

        if (! $user || ! $employee || ! $department || ! $position) {
            $this->markTestSkipped('Seeded employee mutation references are not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(StaffCrudIndex::class, ['module' => 'mutasi'])
                ->call('openCreate')
                ->set('form.decision_letter_number', 'SK-UJI-LIVEWIRE')
                ->set('form.mutation_date', now()->format('Y-m-d'))
                ->set('form.employee_id', $employee->id)
                ->set('form.old_department_id', $department->id)
                ->set('form.old_position_id', $position->id)
                ->set('form.new_department_id', $department->id)
                ->set('form.new_position_id', $position->id)
                ->call('save')
                ->assertHasNoErrors();

            $record = EmployeeMutation::query()->where('decision_letter_number', 'SK-UJI-LIVEWIRE')->first();

            $this->assertNotNull($record);

            Livewire::test(StaffCrudIndex::class, ['module' => 'mutasi'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertSoftDeleted($record);
        } finally {
            DB::rollBack();
        }
    }

    public function test_payroll_module_supports_crud_and_mass_generation(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'payroll'])
            ->assertDontSee('hanya dapat dilihat')
            ->assertSee('+ Tambah')
            ->assertSee('Generasi Payroll Massal');
    }

    public function test_staff_letter_rejects_end_date_before_start_date(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();
        $position = MasterEmployeePosition::query()->first();

        if (! $user || ! $employee || ! $position) {
            $this->markTestSkipped('Seeded assignment letter references are not available.');
        }

        $this->actingAs($user);

        Livewire::test(StaffLettersIndex::class, ['type' => 'tugas'])
            ->call('openCreate')
            ->set('form.start_date', '2026-11-20')
            ->set('form.end_date', '2026-11-19')
            ->set('form.assigning_employee_id', $employee->id)
            ->set('form.employee_position_id', $position->id)
            ->set('form.task', 'Tanggal terbalik')
            ->call('save')
            ->assertHasErrors(['form.end_date']);
    }

    public function test_user_panel_cannot_open_staff_modules(): void
    {
        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();

        if (! $user) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/staf/gaji')->assertRedirect(route('panel.user.dashboard'));
        $this->get('/panel/user/staf/gaji')->assertNotFound();
    }
}
