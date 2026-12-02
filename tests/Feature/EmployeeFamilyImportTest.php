<?php

namespace Tests\Feature;

use App\Livewire\Panel\Employees\FamilyImport;
use App\Models\Employee;
use App\Models\MasterEmployeeFamily;
use App\Models\User;
use App\Support\EmployeeFamilyImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeFamilyImportTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    public function test_family_import_preview_can_be_generated(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->whereNotNull('nippam')->first();
        $relationship = MasterEmployeeFamily::query()->first();

        if (! $user || ! $employee || ! $relationship) {
            $this->markTestSkipped('Seeded user, employee, or family master is not available.');
        }

        $this->actingAs($user);

        $csv = "id,employee_id,employee_nippam,employee_name,relationship,family_name,family_gender,family_id_number,family_place_birth,family_date_birth,family_address,family_phone,is_emergency_contact\n"
            .",,{$employee->nippam},,{$relationship->name},Anggota Uji Keluarga,male,,Purbalingga,01-01-2010,Jl. Uji,081234567890,1\n";

        Livewire::test(FamilyImport::class)
            ->call('open')
            ->set('file', UploadedFile::fake()->createWithContent('families.csv', $csv))
            ->call('generatePreview')
            ->assertHasNoErrors()
            ->assertSet('showPreview', true)
            ->assertSet('summary.total', 1)
            ->assertSet('summary.new', 1)
            ->assertSee('Anggota Uji Keluarga');
    }

    public function test_family_import_can_be_submitted(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->whereNotNull('nippam')->first();
        $relationship = MasterEmployeeFamily::query()->first();

        if (! $user || ! $employee || ! $relationship) {
            $this->markTestSkipped('Seeded user, employee, or family master is not available.');
        }

        $this->actingAs($user);

        $csv = "id,employee_id,employee_nippam,employee_name,relationship,family_name,family_gender,family_id_number,family_place_birth,family_date_birth,family_address,family_phone,is_emergency_contact\n"
            .",,{$employee->nippam},,{$relationship->name},Anggota Submit Keluarga,female,,Purbalingga,02-02-2012,Jl. Submit,081298765432,1\n";

        DB::beginTransaction();

        try {
            Livewire::test(FamilyImport::class)
                ->call('open')
                ->set('file', UploadedFile::fake()->createWithContent('families.csv', $csv))
                ->call('generatePreview')
                ->assertSet('showPreview', true)
                ->call('submit')
                ->assertSet('status', 'completed');

            $this->assertDatabaseHas('employee_families', [
                'employees_id' => $employee->id,
                'family_name' => 'Anggota Submit Keluarga',
                'family_gender' => 'female',
            ]);
        } finally {
            DB::rollBack();
            Cache::forget(EmployeeFamilyImport::previewKey($user->id));
            Cache::forget(EmployeeFamilyImport::executionKey($user->id));
        }
    }

    public function test_family_import_templates_can_be_downloaded(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get(route('panel.employee.employees.family-template', ['format' => 'csv']))
            ->assertOk();

        $this->get(route('panel.employee.employees.family-template', ['format' => 'xlsx']))
            ->assertOk();
    }

    public function test_employee_list_has_family_import_menu(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/pegawai')
            ->assertOk()
            ->assertSee('Import Data Pegawai')
            ->assertSee('Import Data Keluarga');
    }
}
