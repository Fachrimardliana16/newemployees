<?php

namespace Tests\Feature;

use App\Livewire\Panel\Employees\Form as EmployeeForm;
use App\Livewire\Panel\Employees\Index as EmployeeIndex;
use App\Livewire\Panel\Employees\Show as EmployeeShow;
use App\Livewire\Panel\Recruitment\Applications\Form as ApplicationForm;
use App\Livewire\Panel\Recruitment\Applications\Index as ApplicationIndex;
use App\Livewire\Panel\Recruitment\Applications\Show as ApplicationShow;
use App\Livewire\Panel\Recruitment\Archives\Index as ArchiveIndex;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeBenefit;
use App\Models\EmployeeSalaryCut;
use App\Models\InterviewProcess;
use App\Models\JobApplication;
use App\Models\JobApplicationArchive;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeEducation;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeeNonPermanentSalary;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterSubDepartment;
use App\Models\User;
use App\Services\EmployeeImportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5BEmployeeRecruitmentTest extends TestCase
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

    public function test_employee_create_and_edit_form_with_reactive_unit_and_duplicate_nik_guard(): void
    {
        $user = $this->superadmin();
        $bagian = MasterDepartment::bagian()->first();
        $position = MasterEmployeePosition::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();

        if (! $bagian || ! $position || ! $status) {
            $this->markTestSkipped('Seeded employee master data is not available.');
        }

        $subDept = MasterSubDepartment::query()->where('departments_id', $bagian->id)->first();
        $nik = '330301'.random_int(1000000000, 9999999999);
        $this->actingAs($user);

        // Route renders cleanly
        $this->get('/panel/employee/pegawai/tambah')->assertOk()->assertSee('Tambah Pegawai');

        // Create employee with blank NIPPAM/PIN (auto-generated)
        Livewire::test(EmployeeForm::class)
            ->set('form.name', 'Pegawai Baru Uji 5B')
            ->set('form.gender', 'male')
            ->set('form.date_birth', '1992-05-14')
            ->set('form.place_birth', 'Purbalingga')
            ->set('form.marital_status', 'single')
            ->set('form.id_number', $nik)
            ->set('work_unit_type', 'bagian')
            ->set('form.bagian_id', (string) $bagian->id)
            ->set('form.sub_department_id', $subDept ? (string) $subDept->id : '')
            ->set('form.employee_position_id', (string) $position->id)
            ->set('form.employment_status_id', (string) $status->id)
            ->set('form.entry_date', now()->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $created = Employee::query()->where('name', 'Pegawai Baru Uji 5B')->first();
        $this->assertNotNull($created);
        $this->assertNotEmpty($created->nippam);
        $this->assertNotEmpty($created->pin);
        $this->assertSame($bagian->id, $created->departments_id);
        $this->assertSame($bagian->id, $created->bagian_id);

        // Attach a user link and verify edit preserves users_id
        $linkedUser = User::factory()->create([
            'email' => 'emp5b-'.uniqid().'@example.test',
            'is_active' => true,
            'is_verified' => true,
        ]);
        $created->update(['users_id' => $linkedUser->id]);

        $this->get('/panel/employee/pegawai/'.$created->id.'/edit')->assertOk()->assertSee('Edit Pegawai');

        Livewire::test(EmployeeForm::class, ['employee' => $created])
            ->set('form.name', 'Pegawai Revisi Uji 5B')
            ->call('save')
            ->assertHasNoErrors();

        $created->refresh();
        $this->assertSame('Pegawai Revisi Uji 5B', $created->name);
        $this->assertSame($linkedUser->id, $created->users_id);

        // Reject duplicate encrypted NIK on another create
        Livewire::test(EmployeeForm::class)
            ->set('form.name', 'Pegawai Duplikat NIK 5B')
            ->set('form.gender', 'female')
            ->set('form.date_birth', '1993-02-10')
            ->set('form.place_birth', 'Purbalingga')
            ->set('form.marital_status', 'single')
            ->set('form.id_number', $nik)
            ->set('work_unit_type', 'bagian')
            ->set('form.bagian_id', (string) $bagian->id)
            ->set('form.employee_position_id', (string) $position->id)
            ->set('form.employment_status_id', (string) $status->id)
            ->set('form.entry_date', now()->toDateString())
            ->call('save')
            ->assertHasErrors(['form.id_number']);
    }

    public function test_employee_index_blocks_deleting_employee_with_active_contract_and_allows_without(): void
    {
        $user = $this->superadmin();
        $dept = MasterDepartment::query()->first();
        $pos = MasterEmployeePosition::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();
        $agrType = MasterEmployeeAgreement::query()->first();
        $grade = MasterEmployeeGrade::query()->first();

        if (! $dept || ! $pos || ! $status || ! $agrType || ! $grade) {
            $this->markTestSkipped('Seeded references not available.');
        }

        $withContract = Employee::create(['name' => 'Pegawai Kontrak Aktif 5B', 'users_id' => $user->id]);
        $withoutContract = Employee::create(['name' => 'Pegawai Tanpa Kontrak 5B', 'users_id' => $user->id]);

        EmployeeAgreement::create([
            'employees_id' => $withContract->id,
            'agreement_number' => 'PKWT-5B-'.uniqid(),
            'name' => $withContract->name,
            'agreement_id' => $agrType->id,
            'employment_status_id' => $status->id,
            'employee_position_id' => $pos->id,
            'departments_id' => $dept->id,
            'basic_salary_id' => $grade->id,
            'agreement_date_start' => now()->subMonth()->toDateString(),
            'agreement_date_end' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Guard blocks deleting employee with active contract
        Livewire::test(EmployeeIndex::class)
            ->call('confirmDelete', $withContract->id)
            ->call('deleteEmployee')
            ->assertSet('actionError', fn (string $msg): bool => str_contains($msg, 'kontrak aktif'));

        $this->assertNotNull(Employee::query()->find($withContract->id));

        // Allows deleting employee without active contract
        Livewire::test(EmployeeIndex::class)
            ->call('confirmDelete', $withoutContract->id)
            ->call('deleteEmployee');

        $this->assertSoftDeleted('employees', ['id' => $withoutContract->id]);

        // Education filter on report-pdf returns 200
        $edu = MasterEmployeeEducation::query()->first();
        $this->get('/panel/employee/pegawai/report-pdf'.($edu ? '?education='.$edu->id : ''))
            ->assertOk();
    }

    public function test_employee_import_accumulates_created_ids_and_provisions_user_accounts(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $email = 'import5b-'.uniqid().'@example.test';
        $csv = "id,nippam,pin,name,email\n,,,\"Pegawai Import Akun 5B\",\"{$email}\"\n";

        try {
            $component = Livewire::test(EmployeeIndex::class)
                ->set('importFile', UploadedFile::fake()->createWithContent('emp5b.csv', $csv))
                ->call('generateImportPreview')
                ->call('submitImport')
                ->assertSet('importStatus', 'completed');

            $created = Employee::query()->where('email', $email)->first();
            $this->assertNotNull($created);

            $payload = EmployeeImportService::getEmployeeImportExecutionPayload((int) $user->id);
            $this->assertContains((int) $created->id, $payload['created_employee_ids'] ?? []);
            $this->assertGreaterThan(0, (int) ($payload['pending_account_provision_count'] ?? 0));

            $component->call('provisionImportedAccounts')
                ->assertSet('accountProvisionStatus', 'completed');

            $created->refresh();
            $this->assertNotNull($created->account_user_id ?? $created->users_id);
        } finally {
            Cache::forget(EmployeeImportService::getEmployeeImportPreviewCacheKey((int) $user->id));
            Cache::forget(EmployeeImportService::getEmployeeImportExecutionCacheKey((int) $user->id));
        }
    }

    public function test_employee_show_inline_benefits_and_salary_cuts_crud(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $this->actingAs($user);

        // Benefit CRUD
        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('openBenefitCreate')
            ->set('benefitForm.benefit_name', 'Tunjangan Inline Uji 5B')
            ->set('benefitForm.amount', 250000)
            ->call('saveBenefit')
            ->assertHasNoErrors();

        $benefit = EmployeeBenefit::query()
            ->where('employee_id', $employee->id)
            ->where('benefit_name', 'Tunjangan Inline Uji 5B')
            ->first();
        $this->assertNotNull($benefit);

        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('openBenefitEdit', $benefit->id)
            ->set('benefitForm.amount', 350000)
            ->call('saveBenefit')
            ->assertHasNoErrors();

        $this->assertEquals(350000, (float) $benefit->fresh()->amount);

        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('deleteBenefit', $benefit->id);

        $this->assertNull(EmployeeBenefit::query()->find($benefit->id));

        // Salary Cut CRUD
        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('openCutCreate')
            ->set('cutForm.cut_name', 'Potongan Inline Uji 5B')
            ->set('cutForm.cut_type', 'temporary')
            ->set('cutForm.calculation_type', 'fixed')
            ->set('cutForm.amount', 100000)
            ->set('cutForm.start_date', now()->toDateString())
            ->set('cutForm.installment_months', 10)
            ->set('cutForm.paid_months', 2)
            ->call('saveCut')
            ->assertHasNoErrors()
            ->assertSee('2 / 10');

        $cut = EmployeeSalaryCut::query()
            ->where('employee_id', $employee->id)
            ->where('cut_name', 'Potongan Inline Uji 5B')
            ->first();
        $this->assertNotNull($cut);

        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('openCutEdit', $cut->id)
            ->set('cutForm.paid_months', 3)
            ->call('saveCut')
            ->assertHasNoErrors();

        $this->assertSame(3, (int) $cut->fresh()->paid_months);

        Livewire::test(EmployeeShow::class, ['employee' => $employee])
            ->call('setTab', 'finance')
            ->call('deleteCut', $cut->id);

        $this->assertNull(EmployeeSalaryCut::query()->find($cut->id));
    }

    public function test_recruitment_applications_workflow_archives_and_interview_result_sync(): void
    {
        $user = $this->superadmin();
        $dept = MasterDepartment::query()->first();
        $pos = MasterEmployeePosition::query()->first();
        $edu = MasterEmployeeEducation::query()->first();

        if (! $dept || ! $pos || ! $edu) {
            $this->markTestSkipped('Seeded recruitment references are not available.');
        }

        Storage::fake('public');
        $this->actingAs($user);

        // Route renders
        $this->get('/panel/employee/rekrutmen/lamaran/tambah')->assertOk()->assertSee('Tambah Lamaran Kerja');

        $uniqueDigits = (string) random_int(1000000000, 9999999999);
        $email = 'pelamar5b-'.uniqid().'@example.test';
        $phone = '0812'.random_int(10000000, 99999999);

        Livewire::test(ApplicationForm::class)
            ->set('form.name', 'Pelamar Uji 5B')
            ->set('form.id_number', '330301'.$uniqueDigits)
            ->set('form.place_birth', 'Purbalingga')
            ->set('form.date_birth', '1998-03-15')
            ->set('form.gender', 'female')
            ->set('form.marital_status', 'single')
            ->set('form.address', 'Jl. Uji Rekrutmen No. 5B')
            ->set('form.phone_number', $phone)
            ->set('form.email', $email)
            ->set('photoUpload', UploadedFile::fake()->image('foto.jpg', 400, 400))
            ->set('form.applied_department_id', (string) $dept->id)
            ->set('form.applied_position_id', (string) $pos->id)
            ->set('form.education_level_id', (string) $edu->id)
            ->set('form.education_institution', 'Universitas Uji 5B')
            ->set('form.education_graduation_year', 2021)
            ->call('save')
            ->assertHasNoErrors();

        $app = JobApplication::query()->where('email', $email)->first();
        $this->assertNotNull($app);

        // Edit works before finalized
        $this->get('/panel/employee/rekrutmen/lamaran/'.$app->id.'/edit')->assertOk();
        Livewire::test(ApplicationForm::class, ['application' => $app])
            ->set('form.name', 'Pelamar Uji 5B Revisi')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Pelamar Uji 5B Revisi', $app->fresh()->name);

        // Schedule interview creates InterviewProcess
        Livewire::test(ApplicationIndex::class)
            ->call('openScheduleModal', $app->id)
            ->set('scheduleForm.interview_datetime', now()->addDays(2)->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('scheduleForm.interview_location', 'Kantor Pusat')
            ->set('scheduleForm.interviewer_name', 'HRD Penguji')
            ->call('saveScheduleInterview')
            ->assertHasNoErrors();

        $app->refresh();
        $this->assertSame('interview_scheduled', $app->status);

        $interview = InterviewProcess::query()->where('job_application_id', $app->id)->first();
        $this->assertNotNull($interview);

        // Interview quick update_result syncs back to JobApplication
        Livewire::test(StaffCrudIndex::class, ['module' => 'interview'])
            ->call('openInterviewResult', $interview->id)
            ->set('interviewResultForm.result', 'passed')
            ->set('interviewResultForm.score', 88)
            ->set('interviewResultForm.feedback', 'Komunikasi sangat baik')
            ->call('saveInterviewResult')
            ->assertHasNoErrors();

        $interview->refresh();
        $app->refresh();
        $this->assertSame('completed', $interview->status);
        $this->assertSame('interviewed', $app->status);
        $this->assertSame('passed', $app->interview_results['last_result'] ?? null);
        $this->assertEquals(88, $app->interview_results['last_score'] ?? null);

        // Also test mark interviewed modal on a second application
        $app2 = $app->replicate(['application_number', 'id_number', 'phone_number', 'email']);
        $app2->id_number = '330302'.random_int(1000000000, 9999999999);
        $app2->phone_number = '0813'.random_int(10000000, 99999999);
        $app2->email = 'pelamar5b-2-'.uniqid().'@example.test';
        $app2->status = 'interview_scheduled';
        $app2->save();

        Livewire::test(ApplicationIndex::class)
            ->call('openInterviewedModal', $app2->id)
            ->set('interviewedForm.overall_score', 91)
            ->set('interviewedForm.recommendation', 'highly_recommended')
            ->call('saveMarkInterviewed')
            ->assertHasNoErrors();

        $this->assertSame('interviewed', $app2->fresh()->status);

        // Archive application soft-deletes source & creates JobApplicationArchive
        Livewire::test(ApplicationIndex::class)
            ->call('openArchiveModal', $app->id)
            ->set('archiveReason', 'Kuota posisi sudah terpenuhi')
            ->call('archiveApplication')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('job_applications', ['id' => $app->id]);
        $archive = JobApplicationArchive::query()->where('job_application_id', $app->id)->first();
        $this->assertNotNull($archive);

        // Dedicated Archive pages still render 200 even after source application is soft-deleted!
        $this->get('/panel/employee/rekrutmen/arsip')
            ->assertOk()
            ->assertSee('Pelamar Uji 5B Revisi');

        $this->get('/panel/employee/rekrutmen/arsip/'.$archive->id)
            ->assertOk()
            ->assertSee('Pelamar Uji 5B Revisi')
            ->assertSee('Kuota posisi sudah terpenuhi');

        // Backward-compat route still returns 200
        $this->get('/panel/employee/rekrutmen/lamaran?archived=1')->assertOk();

        // Livewire archive filter check
        Livewire::test(ArchiveIndex::class)
            ->set('decision', 'archived')
            ->assertSee('Pelamar Uji 5B Revisi');
    }

    public function test_accepting_new_job_application_creates_archive_user_employee_and_agreement_with_synced_username(): void
    {
        $user = $this->superadmin();
        $dept = MasterDepartment::query()->first();
        $pos = MasterEmployeePosition::query()->first();
        $edu = MasterEmployeeEducation::query()->first();
        $agrType = MasterEmployeeAgreement::query()->first();
        $nonPermStatus = MasterEmployeeStatusEmployment::query()->whereIn('id', [1, 2, 3])->first();
        $nonPermSalary = MasterEmployeeNonPermanentSalary::query()->first();

        $status = $nonPermStatus && $nonPermSalary
            ? $nonPermStatus
            : MasterEmployeeStatusEmployment::query()->first();
        $grade = MasterEmployeeGrade::query()->first();

        if (! $dept || ! $pos || ! $edu || ! $agrType || ! $status) {
            $this->markTestSkipped('Seeded recruitment acceptance references are not available.');
        }

        if (in_array((int) $status->id, [1, 2, 3], true) && ! $nonPermSalary) {
            $this->markTestSkipped('Seeded non-permanent salary reference is not available.');
        }

        if (in_array((int) $status->id, [4, 5], true) && ! $grade) {
            $this->markTestSkipped('Seeded grade reference is not available.');
        }

        $subDept = MasterSubDepartment::query()->where('departments_id', $dept->id)->first();
        $uniqueDigits = (string) random_int(1000000000, 9999999999);
        $email = 'terima5b-'.uniqid().'@example.test';
        $phone = '0814'.random_int(10000000, 99999999);
        $startDate = now()->addMonth()->toDateString();
        $expectedEndDate = now()->addMonth()->addYears(2)->toDateString();

        $this->actingAs($user);

        $app = JobApplication::create([
            'name' => 'Aulia Uji Terima',
            'id_number' => '330303'.$uniqueDigits,
            'place_birth' => 'Purbalingga',
            'date_birth' => '1995-06-15',
            'gender' => 'male',
            'marital_status' => 'single',
            'address' => 'Jl. Uji Terima No. 10',
            'phone_number' => $phone,
            'email' => $email,
            'applied_department_id' => $dept->id,
            'applied_sub_department_id' => $subDept?->id,
            'applied_position_id' => $pos->id,
            'education_level_id' => $edu->id,
            'education_institution' => 'Universitas Uji',
            'education_graduation_year' => 2018,
            'status' => 'interviewed',
        ]);

        $component = Livewire::test(ApplicationShow::class, ['application' => $app])
            ->set('decision', 'accepted')
            ->set('decision_reason', 'Memenuhi seluruh kriteria seleksi')
            ->set('proposed_agreement_type_id', (string) $agrType->id)
            ->set('proposed_employment_status_id', (string) $status->id)
            ->set('proposed_salary', '2500000')
            ->set('proposed_start_date', $startDate);

        if (in_array((int) $status->id, [1, 2, 3], true)) {
            $component->set('proposed_non_permanent_salary_id', (string) $nonPermSalary->id);
        } elseif (in_array((int) $status->id, [4, 5], true)) {
            $component->set('proposed_grade_id', (string) $grade->id);
        }

        $component->call('decide')
            ->assertHasNoErrors()
            ->assertRedirect();

        $app->refresh();
        $this->assertSame('accepted', $app->status);

        $archive = JobApplicationArchive::query()->where('job_application_id', $app->id)->first();
        $this->assertNotNull($archive);

        $employee = Employee::query()->where('email', $email)->first();
        $this->assertNotNull($employee);

        $newUser = User::query()->find($employee->users_id);
        $this->assertNotNull($newUser);
        $this->assertTrue($newUser->hasRole('user'));
        $this->assertSame($newUser->id, $employee->users_id);
        $this->assertSame($newUser->id, $employee->account_user_id);
        $this->assertSame($newUser->username, $employee->username);
        $this->assertSame($newUser->email, $employee->office_email);
        $this->assertNotEmpty($employee->nippam);
        $this->assertNotEmpty($employee->pin);
        $this->assertSame($startDate, $employee->agreement_date_start?->toDateString());
        $this->assertSame($expectedEndDate, $employee->agreement_date_end?->toDateString());
        $this->assertSame(12, (int) $employee->leave_balance);

        $agreement = EmployeeAgreement::query()
            ->where('job_application_archives_id', $archive->id)
            ->first();
        $this->assertNotNull($agreement);
        $this->assertSame($employee->id, $agreement->employees_id);
    }

    public function test_standalone_employee_agreement_without_employee_creates_employee_with_users_id(): void
    {
        $user = $this->superadmin();
        $dept = MasterDepartment::query()->first();
        $pos = MasterEmployeePosition::query()->first();
        $edu = MasterEmployeeEducation::query()->first();
        $agrType = MasterEmployeeAgreement::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();
        $nonPermSalary = MasterEmployeeNonPermanentSalary::query()->first();

        if (! $dept || ! $pos || ! $edu || ! $agrType || ! $status) {
            $this->markTestSkipped('Seeded agreement references are not available.');
        }

        $this->actingAs($user);

        $email = 'kontrak-mandiri-'.uniqid().'@example.test';

        $agreement = EmployeeAgreement::create([
            'employees_id' => null,
            'agreement_number' => 'PKT-TEST-'.uniqid(),
            'name' => 'Pegawai Kontrak Mandiri',
            'place_birth' => 'Purbalingga',
            'date_birth' => '1994-01-20',
            'gender' => 'male',
            'marital_status' => 'single',
            'address' => 'Jl. Kontrak Mandiri No. 1',
            'phone_number' => '0815'.random_int(10000000, 99999999),
            'email' => $email,
            'agreement_id' => $agrType->id,
            'employee_position_id' => $pos->id,
            'employment_status_id' => $status->id,
            'non_permanent_salary_id' => $nonPermSalary?->id,
            'employee_education_id' => $edu->id,
            'agreement_date_start' => now()->toDateString(),
            'departments_id' => $dept->id,
            'users_id' => $user->id,
        ]);

        $employee = Employee::query()->where('email', $email)->first();
        $this->assertNotNull($employee);
        $this->assertSame($user->id, $employee->users_id);
        $this->assertSame($nonPermSalary?->id, $employee->non_permanent_salary_id);
        $this->assertSame($employee->id, $agreement->fresh()->employees_id);
    }
}
