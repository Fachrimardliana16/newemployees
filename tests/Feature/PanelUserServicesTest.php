<?php

namespace Tests\Feature;

use App\Livewire\Panel\Letters\Index as LettersIndex;
use App\Livewire\Panel\PersonalData\Index as PersonalDataIndex;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeeFamily;
use App\Models\MasterEmployeeFamily;
use App\Models\User;
use App\Support\LetterRegistry;
use App\Support\PersonalDataRegistry;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PanelUserServicesTest extends TestCase
{
    private function employeeUser(): ?User
    {
        return User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();
    }

    public function test_user_service_pages_render(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        foreach (array_keys(PersonalDataRegistry::all()) as $module) {
            $this->get('/panel/user/pribadi/'.$module)->assertOk();
        }

        foreach (array_keys(LetterRegistry::all()) as $type) {
            $this->get('/panel/user/surat/'.$type)->assertOk();
        }

        $this->get('/panel/user/kehadiran')->assertOk();
        $this->get('/panel/user/panduan')->assertOk()->assertSee('Buku Panduan Pegawai');
    }

    public function test_unknown_personal_module_and_letter_type_return_not_found(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $this->get('/panel/user/pribadi/tidak-ada')->assertNotFound();
        $this->get('/panel/user/surat/tidak-ada')->assertNotFound();
    }

    public function test_daily_report_is_scoped_to_the_current_employee(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(PersonalDataIndex::class, ['module' => 'laporan-harian'])
                ->call('openCreate')
                ->set('form.daily_report_date', now()->format('Y-m-d'))
                ->set('form.work_status', 'completed')
                ->set('form.work_description', 'Uji laporan harian Livewire')
                ->set('form.desc', 'Catatan uji')
                ->call('save')
                ->assertHasNoErrors();

            $record = EmployeeDailyReport::query()
                ->where('work_description', 'Uji laporan harian Livewire')
                ->first();

            $this->assertNotNull($record);
            $this->assertSame((int) $user->employee->id, (int) $record->employee_id);
            $this->assertSame((int) $user->id, (int) $record->users_id);

            $other = EmployeeDailyReport::query()
                ->where('employee_id', '!=', $user->employee->id)
                ->whereNotNull('work_description')
                ->first();

            $component = Livewire::test(PersonalDataIndex::class, ['module' => 'laporan-harian'])
                ->assertSee('Uji laporan harian Livewire');

            if ($other) {
                $component->assertDontSee($other->work_description);
            }

            Livewire::test(PersonalDataIndex::class, ['module' => 'laporan-harian'])
                ->call('confirmDelete', $record->id)
                ->call('delete');

            $this->assertNull(EmployeeDailyReport::query()->find($record->id));
        } finally {
            DB::rollBack();
        }
    }

    public function test_daily_report_requires_work_description(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        Livewire::test(PersonalDataIndex::class, ['module' => 'laporan-harian'])
            ->call('openCreate')
            ->set('form.work_description', '')
            ->call('save')
            ->assertHasErrors(['form.work_description']);
    }

    public function test_family_member_uses_the_employees_id_owner_column(): void
    {
        $user = $this->employeeUser();
        $familyType = MasterEmployeeFamily::query()->where('is_active', true)->first();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        if (! $familyType) {
            $this->markTestSkipped('Seeded family relation type is not available.');
        }

        $this->actingAs($user);

        DB::beginTransaction();

        try {
            Livewire::test(PersonalDataIndex::class, ['module' => 'keluarga'])
                ->call('openCreate')
                ->set('form.master_employee_families_id', $familyType->id)
                ->set('form.family_name', 'Anggota Keluarga Uji')
                ->set('form.family_gender', 'male')
                ->call('save')
                ->assertHasNoErrors();

            $record = EmployeeFamily::query()->where('family_name', 'Anggota Keluarga Uji')->first();

            $this->assertNotNull($record);
            $this->assertSame((int) $user->employee->id, (int) $record->employees_id);
        } finally {
            DB::rollBack();
        }
    }

    public function test_signed_assignment_letters_are_listed_for_the_employee(): void
    {
        $user = $this->employeeUser();

        if (! $user?->employee) {
            $this->markTestSkipped('Seeded employee user is not available.');
        }

        $this->actingAs($user);

        $letter = EmployeeAssignmentLetter::query()
            ->whereNotNull('signed_file_path')
            ->whereNotNull('registration_number')
            ->where(function ($query) use ($user): void {
                $query->where('assigning_employee_id', $user->employee->id)
                    ->orWhereJsonContains('additional_employee_ids', $user->employee->id)
                    ->orWhereJsonContains('additional_employee_ids', (string) $user->employee->id);
            })
            ->first();

        if (! $letter) {
            $this->markTestSkipped('No signed assignment letter for the seeded employee.');
        }

        Livewire::test(LettersIndex::class, ['type' => 'tugas'])
            ->assertOk()
            ->assertSee($letter->registration_number);
    }
}
