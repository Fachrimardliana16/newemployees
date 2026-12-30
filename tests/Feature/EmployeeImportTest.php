<?php

namespace Tests\Feature;

use App\Services\EmployeeImportService;
use App\Livewire\Panel\Employees\Index;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    private function superadmin(): ?User
    {
        return User::query()->where('email', 'fachri@pdampurbalingga.co.id')->first();
    }

    public function test_employee_import_preview_can_be_generated(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $csv = "id,nippam,pin,name,employment_status_name\n,,,\"Pegawai Uji Import\",\n";

        Livewire::test(Index::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('employees.csv', $csv))
            ->call('generateImportPreview')
            ->assertHasNoErrors()
            ->assertSet('showImportPreview', true)
            ->assertSet('importSummary.total', 1)
            ->assertSet('importSummary.new', 1)
            ->assertSee('Pegawai Uji Import');
    }

    public function test_employee_import_can_be_submitted_and_processed(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $csv = "id,nippam,pin,name,email\n,,,\"Pegawai Uji Submit\",\"pegawai.import.uji@example.test\"\n";

        DB::beginTransaction();

        try {
            Livewire::test(Index::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('employees.csv', $csv))
                ->call('generateImportPreview')
                ->assertSet('showImportPreview', true)
                ->call('submitImport')
                ->assertSet('importStatus', 'completed');

            $this->assertDatabaseHas('employees', [
                'name' => 'Pegawai Uji Submit',
                'email' => 'pegawai.import.uji@example.test',
            ]);
        } finally {
            DB::rollBack();
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($user->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey($user->id));
        }
    }

    public function test_employee_import_reuses_existing_user_instead_of_creating_duplicate(): void
    {
        $actor = $this->superadmin();

        if (! $actor) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($actor);

        DB::beginTransaction();

        try {
            $existingUser = User::query()->create([
                'name' => 'Pegawai User Existing',
                'email' => 'existing.user.import@example.test',
                'username' => 'existinguserimport',
                'password' => 'password123',
                'is_verified' => true,
                'is_active' => true,
            ]);
            $existingUser->assignRole('user');

            $userCount = User::query()->count();
            $csv = "id,nippam,pin,name,email\n,,,\"Pegawai User Existing\",\"existing.user.import@example.test\"\n";

            Livewire::test(Index::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('employees.csv', $csv))
                ->call('generateImportPreview')
                ->call('submitImport')
                ->assertSet('importStatus', 'completed');

            $this->assertSame($userCount, User::query()->count());
            $this->assertDatabaseHas('employees', [
                'name' => 'Pegawai User Existing',
                'users_id' => $existingUser->id,
            ]);
        } finally {
            DB::rollBack();
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($actor->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey($actor->id));
        }
    }

    public function test_employee_import_preserves_existing_user_mapping_on_update(): void
    {
        $actor = $this->superadmin();

        if (! $actor) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($actor);

        DB::beginTransaction();

        try {
            $owner = User::query()->create([
                'name' => 'Pemilik Mapping',
                'email' => 'pemilik.mapping@example.test',
                'username' => 'pemilikmapping',
                'password' => 'password123',
                'is_verified' => true,
                'is_active' => true,
            ]);
            $owner->assignRole('user');

            $employee = Employee::query()->create([
                'name' => 'Pegawai Mapping Lama',
                'users_id' => $owner->id,
            ]);

            $csv = "id,nippam,pin,name\n{$employee->id},{$employee->nippam},{$employee->pin},\"Pegawai Mapping Baru\"\n";

            Livewire::test(Index::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('employees.csv', $csv))
                ->call('generateImportPreview')
                ->call('submitImport')
                ->assertSet('importStatus', 'completed');

            $this->assertSame($owner->id, $employee->fresh()->users_id);
            $this->assertSame('Pegawai Mapping Baru', $employee->fresh()->name);
        } finally {
            DB::rollBack();
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($actor->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey($actor->id));
        }
    }

    public function test_large_employee_import_is_processed_in_chunks(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $lines = ['id,nippam,pin,name,email'];
        for ($i = 1; $i <= 27; $i++) {
            $lines[] = ",,,\"Pegawai Chunk {$i}\",\"pegawai.chunk.{$i}@example.test\"";
        }
        $csv = implode("\n", $lines)."\n";

        DB::beginTransaction();

        try {
            $component = Livewire::test(Index::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('employees.csv', $csv))
                ->call('generateImportPreview')
                ->call('submitImport');

            $this->assertSame('processing', $component->get('importStatus'));
            $this->assertSame(25, $component->get('importProcessed'));

            $component->call('pollImportProgress');

            $this->assertSame('completed', $component->get('importStatus'));
            $this->assertSame(27, $component->get('importProcessed'));
            $this->assertSame(27, Employee::query()->where('name', 'like', 'Pegawai Chunk %')->count());
        } finally {
            DB::rollBack();
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey($user->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey($user->id));
        }
    }

    public function test_employee_can_be_deleted_from_panel(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            $employee = Employee::query()->create([
                'name' => 'Pegawai Uji Hapus',
                'users_id' => $user->id,
            ]);

            Livewire::test(Index::class)
                ->call('confirmDelete', $employee->id)
                ->assertSet('showDeleteModal', true)
                ->call('deleteEmployee')
                ->assertSet('showDeleteModal', false);

            $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        } finally {
            DB::rollBack();
        }
    }

    public function test_employee_import_templates_can_be_downloaded(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get(route('panel.employee.employees.import-template', ['format' => 'csv']))
            ->assertOk();

        $this->get(route('panel.employee.employees.import-template', ['format' => 'xlsx']))
            ->assertOk();
    }

    public function test_employee_list_has_import_and_export_actions(): void
    {
        $user = $this->superadmin();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/employee/pegawai')
            ->assertOk()
            ->assertSee('Import Data')
            ->assertSee('Import Data Pegawai')
            ->assertSee('Template Excel')
            ->assertSee('Template CSV')
            ->assertSee('Cetak');
    }
}
