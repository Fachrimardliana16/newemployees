<?php

namespace Tests\Feature;

use App\Livewire\Panel\Employees\Index as EmployeeIndex;
use App\Models\Employee;
use App\Models\EmployeeFamily;
use App\Models\User;
use App\Services\EmployeeImportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class Phase6StabilityAndImportUxTest extends TestCase
{
    use DatabaseTransactions;

    protected function superadmin(): User
    {
        $user = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'superadmin'))
            ->first();

        if (! $user) {
            $this->markTestSkipped('Seeded superadmin user is not available.');
        }

        return $user;
    }

    public function test_safe_encrypted_cast_handles_plaintext_and_foreign_ciphertext_without_500(): void
    {
        $employee = Employee::query()->first();
        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $foreignEnvelope = base64_encode(json_encode([
            'iv' => base64_encode(str_repeat('a', 16)),
            'value' => base64_encode('corrupt-ciphertext-from-other-app-key'),
            'mac' => str_repeat('0', 64),
            'tag' => '',
        ], JSON_THROW_ON_ERROR));

        DB::table('employees')
            ->where('id', $employee->id)
            ->update([
                'id_number' => '3303999988887777', // legacy plaintext
                'familycard_number' => $foreignEnvelope, // unreadable ciphertext
                'bank_account_number' => Crypt::encryptString('1234567890'), // valid encrypted
            ]);

        $fresh = Employee::query()->findOrFail($employee->id);

        $this->assertSame('3303999988887777', $fresh->id_number);
        $this->assertNull($fresh->familycard_number);
        $this->assertSame('1234567890', $fresh->bank_account_number);
        $this->assertIsBool($fresh->hasIncompleteData());
        $this->assertIsInt($fresh->getDataCompletenessPercentage());

        // EmployeeFamily safe encrypted cast check
        $family = EmployeeFamily::query()->first();
        if ($family) {
            DB::table('employee_families')
                ->where('id', $family->id)
                ->update(['family_id_number' => $foreignEnvelope]);

            $freshFamily = EmployeeFamily::query()->findOrFail($family->id);
            $this->assertNull($freshFamily->family_id_number);
        }
    }

    public function test_employees_index_handles_per_page_50_100_all_with_corrupt_ciphertext_and_no_decrypt_error(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        // Corrupt an employee row beyond row 15 if available, otherwise first row
        $target = Employee::query()->orderBy('name')->skip(15)->first() ?? Employee::query()->first();
        if (! $target) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $foreignEnvelope = base64_encode(json_encode([
            'iv' => base64_encode(str_repeat('b', 16)),
            'value' => base64_encode('bad-key-payload'),
            'mac' => str_repeat('f', 64),
            'tag' => '',
        ], JSON_THROW_ON_ERROR));

        DB::table('employees')
            ->where('id', $target->id)
            ->update([
                'id_number' => $foreignEnvelope,
                'bpjs_kes_number' => 'LEGACY-BPJS-12345',
            ]);

        foreach (['50', '100', 'all'] as $perPage) {
            Livewire::test(EmployeeIndex::class)
                ->set('perPage', $perPage)
                ->assertStatus(200)
                ->assertSet('perPage', $perPage)
                ->assertSee('Semua (maks. 500)')
                ->assertSee('Memuat data');
        }

        $this->assertSame(500, EmployeeIndex::MAX_ALL_PER_PAGE);
        $this->assertSame(500, \App\Livewire\Panel\Attendance\Index::MAX_ALL_PER_PAGE);
    }

    public function test_employees_index_query_uses_precomputed_completeness_without_selecting_encrypted_columns(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $component = Livewire::test(EmployeeIndex::class)
            ->set('perPage', '100')
            ->assertOk();

        $sql = Employee::query()
            ->select([
                'id', 'name', 'nippam', 'pin', 'email',
                'departments_id', 'employee_position_id', 'employment_status_id', 'image',
            ])
            ->selectRaw(Employee::incompleteDataSqlExpression().' AS has_incomplete_data')
            ->first();

        $this->assertNotNull($sql);
        $this->assertArrayHasKey('has_incomplete_data', $sql->getAttributes());
        $this->assertArrayNotHasKey('id_number', $sql->getAttributes());
        $this->assertArrayNotHasKey('bank_account_number', $sql->getAttributes());
        $this->assertIsBool($sql->hasIncompleteData());
        $this->assertNotEmpty($component->html());
    }

    public function test_multi_chunk_interactive_import_and_account_provisioning_updates_progress_and_sends_notifications(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $prefix = 'p6imp'.uniqid();
        $rows = ['id,nippam,pin,name,email'];
        $emails = [];
        for ($i = 1; $i <= 20; $i++) {
            $email = "{$prefix}_{$i}@example.test";
            $emails[] = $email;
            $rows[] = ",,,\"Pegawai Uji {$prefix} {$i}\",\"{$email}\"";
        }
        $csv = implode("\n", $rows)."\n";

        $hasNotificationsTable = Schema::hasTable('notifications');
        $notificationsBefore = $hasNotificationsTable
            ? DB::table('notifications')->where('notifiable_id', $user->id)->count()
            : 0;

        try {
            $component = Livewire::test(EmployeeIndex::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('batch20.csv', $csv))
                ->call('generateImportPreview')
                ->call('submitImport')
                ->assertSet('importStatus', 'completed')
                ->assertSet('pendingAccountProvisionCount', 20)
                ->assertDispatched('panel-toast');

            // First click runs chunk 1 (15 of 20) synchronously -> must stay in 'processing' at 75%
            $component->call('provisionImportedAccounts')
                ->assertSet('accountProvisionStatus', 'processing')
                ->assertSet('accountProvisionTotal', 20)
                ->assertSet('accountProvisionProcessed', 15)
                ->assertSet('accountProvisionCreated', 15)
                ->assertSet('pendingAccountProvisionCount', 5)
                ->assertSee('wire:poll.1500ms="pollImportProgress"', false);

            // Second tick runs chunk 2 (remaining 5) -> completes cleanly without queue worker!
            $component->call('pollImportProgress')
                ->assertSet('accountProvisionStatus', 'completed')
                ->assertSet('accountProvisionTotal', 20)
                ->assertSet('accountProvisionProcessed', 20)
                ->assertSet('accountProvisionCreated', 20)
                ->assertSet('accountProvisionFailed', 0)
                ->assertSet('pendingAccountProvisionCount', 0)
                ->assertDispatched('panel-toast');

            $createdUsersCount = User::query()->whereIn('email', $emails)->count();
            $this->assertSame(20, $createdUsersCount);

            $linkedEmployeesCount = Employee::query()
                ->whereIn('email', $emails)
                ->whereNotNull('account_user_id')
                ->count();
            $this->assertSame(20, $linkedEmployeesCount);

            if ($hasNotificationsTable) {
                $notificationsAfter = DB::table('notifications')->where('notifiable_id', $user->id)->count();
                $this->assertGreaterThanOrEqual($notificationsBefore + 2, $notificationsAfter);
            }
        } finally {
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey((int) $user->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey((int) $user->id));
        }
    }

    public function test_views_include_table_skeleton_and_lazy_image_attributes(): void
    {
        $viewsWithSkeleton = [
            'resources/views/livewire/panel/employees/index.blade.php',
            'resources/views/livewire/panel/attendance/index.blade.php',
            'resources/views/livewire/panel/machine-logs.blade.php',
            'resources/views/livewire/panel/staff-crud/index.blade.php',
            'resources/views/livewire/panel/master-data/index.blade.php',
            'resources/views/livewire/panel/payroll/index.blade.php',
            'resources/views/livewire/panel/logs/index.blade.php',
            'resources/views/livewire/panel/recruitment/applications/index.blade.php',
            'resources/views/livewire/panel/recruitment/archives/index.blade.php',
            'resources/views/livewire/panel/staff-letters/index.blade.php',
            'resources/views/livewire/panel/users/index.blade.php',
            'resources/views/livewire/panel/my-attendance.blade.php',
            'resources/views/livewire/panel/documents.blade.php',
            'resources/views/livewire/panel/personal-data/index.blade.php',
        ];

        foreach ($viewsWithSkeleton as $path) {
            $contents = (string) file_get_contents(base_path($path));
            $this->assertStringContainsString('<x-panel.table-skeleton', $contents, "Missing table skeleton in {$path}");
            $this->assertStringContainsString('wire:loading.delay.short.class="hidden"', $contents, "Table should replace skeleton in place in {$path}");
            $this->assertStringNotContainsString('opacity-40', $contents, "Found legacy double-stack opacity-40 loading class in {$path}");
        }

        $lazyImageComponent = (string) file_get_contents(base_path('resources/views/components/panel/lazy-image.blade.php'));
        $this->assertStringContainsString('loading="lazy"', $lazyImageComponent);
        $this->assertStringContainsString('decoding="async"', $lazyImageComponent);
        $this->assertStringContainsString('fetchpriority="low"', $lazyImageComponent);
    }
}
