<?php

namespace Tests\Feature;

use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Livewire\Panel\StaffLetters\Index as StaffLettersIndex;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAppointment;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\EmployeeCareerMovement;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeeMutation;
use App\Models\EmployeePeriodicSalaryIncrease;
use App\Models\EmployeePromotion;
use App\Models\EmployeeRetirement;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeRetirementType;
use App\Models\MasterEmployeeServiceGrade;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterStandarHargaSatuan;
use App\Models\PerformanceAppraisal;
use App\Models\User;
use App\Support\StaffCrudRegistry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5CCareerAndLettersTest extends TestCase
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

    public function test_contract_reactive_autofill_and_pkwt_renewal(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $dept = MasterDepartment::query()->first();
        $pos = MasterEmployeePosition::query()->first();
        $agreementType = MasterEmployeeAgreement::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();

        if (! $dept || ! $pos || ! $agreementType || ! $status) {
            $this->markTestSkipped('Seeded contract references not available.');
        }

        $employee = Employee::create([
            'name' => 'Pegawai Uji Kontrak 5C',
            'departments_id' => $dept->id,
            'employee_position_id' => $pos->id,
            'employment_status_id' => $status->id,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Reactive employees_id auto-fills fields
        Livewire::test(StaffCrudIndex::class, ['module' => 'kontrak'])
            ->call('openCreate')
            ->set('form.employees_id', (string) $employee->id)
            ->assertSet('form.name', (string) $employee->name)
            ->assertSet('form.departments_id', (string) $employee->departments_id)
            ->assertSet('form.employee_position_id', (string) $employee->employee_position_id);

        // Create active PKWT contract and renew it
        $old = EmployeeAgreement::create([
            'employees_id' => $employee->id,
            'agreement_number' => 'PKWT-OLD-'.uniqid(),
            'name' => $employee->name,
            'agreement_id' => $agreementType->id,
            'employee_position_id' => $employee->employee_position_id,
            'employment_status_id' => $employee->employment_status_id ?: $status->id,
            'departments_id' => $employee->departments_id,
            'agreement_date_start' => now()->subYear()->toDateString(),
            'agreement_date_end' => now()->toDateString(),
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        Livewire::test(StaffCrudIndex::class, ['module' => 'kontrak'])
            ->call('openRenewModal', $old->id)
            ->set('renewStartDate', now()->addDay()->toDateString())
            ->set('renewDuration', 2)
            ->set('renewDoc', UploadedFile::fake()->create('kontrak-baru.pdf', 120, 'application/pdf'))
            ->call('saveRenewContract')
            ->assertHasNoErrors();

        $this->assertFalse((bool) $old->fresh()->is_active);
        $this->assertTrue(
            EmployeeAgreement::query()
                ->where('employees_id', $employee->id)
                ->where('id', '!=', $old->id)
                ->where('is_active', true)
                ->exists()
        );
    }

    public function test_appointment_reactive_validation_and_realization_modal(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $statuses = MasterEmployeeStatusEmployment::query()->limit(2)->get();
        $grade = MasterEmployeeGrade::query()->first();

        if ($statuses->count() < 2 || ! $grade) {
            $this->markTestSkipped('Seeded appointment references not available.');
        }

        $oldStatus = $statuses[0];
        $newStatus = $statuses[1];

        $employee = Employee::create([
            'name' => 'Pegawai Uji Pengangkatan 5C',
            'employment_status_id' => $oldStatus->id,
            'basic_salary_id' => $grade->id,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Reactive auto-fill and reject identical status
        Livewire::test(StaffCrudIndex::class, ['module' => 'pengangkatan'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->assertSet('form.old_employment_status_id', (string) $oldStatus->id)
            ->set('form.decision_letter_number', 'SK-ANGKAT-SAME-5C')
            ->set('form.appointment_date', now()->toDateString())
            ->set('form.new_employment_status_id', (string) $oldStatus->id)
            ->set('form.employee_grade_id', (string) $grade->id)
            ->call('save')
            ->assertHasErrors(['form.new_employment_status_id']);

        // Valid proposal + realization via modal
        $appointment = EmployeeAppointment::create([
            'decision_letter_number' => 'SK-ANGKAT-5C-'.uniqid(),
            'appointment_date' => now()->toDateString(),
            'employee_id' => $employee->id,
            'old_employment_status_id' => $oldStatus->id,
            'new_employment_status_id' => $newStatus->id,
            'employee_grade_id' => $grade->id,
            'is_applied' => false,
            'users_id' => $user->id,
        ]);

        Livewire::test(StaffCrudIndex::class, ['module' => 'pengangkatan'])
            ->call('openApplyModal', $appointment->id)
            ->set('applySkNumber', 'SK-REAL-5C')
            ->set('applyDate', now()->toDateString())
            ->set('applyDoc', UploadedFile::fake()->create('sk-angkat.pdf', 100, 'application/pdf'))
            ->call('confirmApply')
            ->assertHasNoErrors();

        $appointment->refresh();
        $employee->refresh();
        $this->assertTrue((bool) $appointment->is_applied);
        $this->assertSame('SK-REAL-5C', $appointment->decision_letter_number);
        $this->assertSame($newStatus->id, $employee->employment_status_id);
        $this->assertNotEmpty($appointment->docs);
    }

    public function test_mutation_and_career_movement_reactive_tabs_and_auto_apply(): void
    {
        $user = $this->superadmin();
        $depts = MasterDepartment::query()->limit(2)->get();
        $positions = MasterEmployeePosition::query()->limit(2)->get();

        if ($depts->count() < 2 || $positions->count() < 2) {
            $this->markTestSkipped('Seeded department/position references not available.');
        }

        $employee = Employee::create([
            'name' => 'Pegawai Uji Mutasi 5C',
            'departments_id' => $depts[0]->id,
            'employee_position_id' => $positions[0]->id,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Mutasi: reactive old dept/pos + auto-apply on create
        $skMutasi = 'SK-MUTASI-5C-'.uniqid();
        Livewire::test(StaffCrudIndex::class, ['module' => 'mutasi'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->assertSet('form.old_department_id', (string) $depts[0]->id)
            ->assertSet('form.old_position_id', (string) $positions[0]->id)
            ->set('form.decision_letter_number', $skMutasi)
            ->set('form.mutation_date', now()->toDateString())
            ->set('form.new_department_id', (string) $depts[1]->id)
            ->set('form.new_position_id', (string) $positions[1]->id)
            ->set('form.is_applied', true)
            ->call('save')
            ->assertHasNoErrors();

        $mutation = EmployeeMutation::query()->where('decision_letter_number', $skMutasi)->first();
        $this->assertNotNull($mutation);
        $this->assertTrue((bool) $mutation->is_applied);
        $this->assertSame($depts[1]->id, $employee->fresh()->departments_id);
        $this->assertSame($positions[1]->id, $employee->fresh()->employee_position_id);

        // Applied tabs filter proposal vs realized
        Livewire::test(StaffCrudIndex::class, ['module' => 'mutasi'])
            ->call('setAppliedTab', 'realized')
            ->assertSee($skMutasi)
            ->call('setAppliedTab', 'proposal')
            ->assertDontSee($skMutasi);

        // Promosi-demosi: reactive auto-fill + create
        $skPromosi = 'SK-PROMO-5C-'.uniqid();
        Livewire::test(StaffCrudIndex::class, ['module' => 'promosi-demosi'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->assertSet('form.old_department_id', (string) $depts[1]->id)
            ->set('form.decision_letter_number', $skPromosi)
            ->set('form.movement_date', now()->toDateString())
            ->set('form.type', 'promotion')
            ->set('form.new_department_id', (string) $depts[0]->id)
            ->set('form.new_position_id', (string) $positions[0]->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(EmployeeCareerMovement::query()->where('decision_letter_number', $skPromosi)->exists());
    }

    public function test_kgb_live_salary_lookup(): void
    {
        $user = $this->superadmin();
        $salaryRow = MasterEmployeeBasicSalary::query()->whereNotNull('amount')->first();
        $employee = Employee::query()->first();

        if (! $salaryRow || ! $employee) {
            $this->markTestSkipped('Seeded KGB basic salary matrix not available.');
        }

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'kgb'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->set('form.new_basic_salary_id', (string) $salaryRow->employee_grade_id)
            ->set('form.new_employee_service_grade_id', (string) $salaryRow->employee_service_grade_id)
            ->assertSet('form.total_basic_salary', (string) $salaryRow->amount);
    }

    public function test_promotion_pp_pasal_10_fields_and_approve_reject_workflow(): void
    {
        $user = $this->superadmin();
        $grades = MasterEmployeeGrade::query()->limit(2)->get();
        $employee = Employee::query()->first();

        if ($grades->count() < 2 || ! $employee) {
            $this->markTestSkipped('Seeded promotion references not available.');
        }

        // Verify all 5 PP Pasal 10 document fields are registered
        $fieldNames = array_column(StaffCrudRegistry::get('kenaikan-golongan')['fields'], 'name');
        foreach (['dpk_file', 'work_report_file', 'attendance_proof', 'previous_sk_file', 'diploma_file'] as $docField) {
            $this->assertContains($docField, $fieldNames);
        }

        $this->actingAs($user);

        $promo = EmployeePromotion::create([
            'decision_letter_number' => 'SK-GOL-5C-'.uniqid(),
            'promotion_date' => now()->toDateString(),
            'employee_id' => $employee->id,
            'old_basic_salary_id' => $grades[0]->id,
            'new_basic_salary_id' => $grades[1]->id,
            'status' => 'submitted',
            'is_applied' => false,
            'users_id' => $user->id,
        ]);

        // Approve
        Livewire::test(StaffCrudIndex::class, ['module' => 'kenaikan-golongan'])
            ->call('approveRecord', $promo->id);
        $this->assertSame('approved', $promo->fresh()->status);

        // Reject with reason
        Livewire::test(StaffCrudIndex::class, ['module' => 'kenaikan-golongan'])
            ->call('openRejectModal', $promo->id)
            ->set('rejectReason', 'Berkas DPK belum lengkap')
            ->call('confirmReject')
            ->assertHasNoErrors();

        $promo->refresh();
        $this->assertSame('rejected', $promo->status);
        $this->assertSame('Berkas DPK belum lengkap', $promo->rejection_note);
    }

    public function test_retirement_approve_reject_and_apply(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $type = MasterEmployeeRetirementType::query()->first() ?: MasterEmployeeRetirementType::create([
            'name' => 'Pensiun Normal Uji 5C',
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $employee = Employee::create([
            'name' => 'Pegawai Uji Pensiun 5C',
            'users_id' => $user->id,
        ]);

        $retirement = EmployeeRetirement::create([
            'employee_id' => $employee->id,
            'master_employee_retirement_type_id' => $type->id,
            'retirement_date' => now()->toDateString(),
            'last_working_day' => now()->toDateString(),
            'reason' => 'Pensiun batas usia kerja uji 5C',
            'approval_status' => 'pending',
            'is_applied' => false,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'pensiun'])
            ->call('openRejectModal', $retirement->id)
            ->set('rejectReason', 'Perlu verifikasi aset')
            ->call('confirmReject')
            ->assertHasNoErrors();
        $this->assertSame('rejected', $retirement->fresh()->approval_status);

        Livewire::test(StaffCrudIndex::class, ['module' => 'pensiun'])
            ->call('approveRecord', $retirement->id);
        $this->assertSame('approved', $retirement->fresh()->approval_status);

        Livewire::test(StaffCrudIndex::class, ['module' => 'pensiun'])
            ->call('openApplyModal', $retirement->id)
            ->set('applyDate', now()->toDateString())
            ->set('applyDoc', UploadedFile::fake()->create('sk-pensiun.pdf', 100, 'application/pdf'))
            ->call('confirmApply')
            ->assertHasNoErrors();

        $this->assertTrue((bool) $retirement->fresh()->is_applied);
    }

    public function test_performance_appraisal_auto_calculates_score_and_grade(): void
    {
        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee not available.');
        }

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'penilaian-kinerja'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->set('form.appraisal_period', 'Q4-5C-'.uniqid())
            ->set('form.appraisal_date', now()->toDateString())
            ->set('criteriaScores.kualitas_kerja', '90')
            ->set('criteriaScores.kuantitas_kerja', '80')
            ->set('criteriaScores.kedisiplinan', '85')
            ->set('criteriaScores.kerjasama', '85')
            ->set('criteriaScores.inisiatif', '90')
            ->assertSet('form.total_score', 86.0)
            ->assertSet('form.performance_grade', 'B')
            ->set('form.status', 'submitted')
            ->call('save')
            ->assertHasNoErrors();

        $appraisal = PerformanceAppraisal::query()
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($appraisal);
        $this->assertSame('submitted', $appraisal->status);
        $this->assertSame(86.0, (float) $appraisal->total_score);
        $this->assertSame('B', $appraisal->performance_grade);
        $this->assertIsArray($appraisal->criteria_scores);
        $this->assertSame(90.0, (float) ($appraisal->criteria_scores['kualitas_kerja'] ?? 0));
    }

    public function test_daily_report_supports_image_upload(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee not available.');
        }

        $fieldNames = array_column(StaffCrudRegistry::get('laporan-harian')['fields'], 'name');
        $this->assertContains('image', $fieldNames);

        $this->actingAs($user);

        $desc = 'Laporan Harian Uji Foto 5C '.uniqid();
        Livewire::test(StaffCrudIndex::class, ['module' => 'laporan-harian'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->set('form.daily_report_date', now()->toDateString())
            ->set('form.work_status', 'completed')
            ->set('form.work_description', $desc)
            ->set('uploads.image', UploadedFile::fake()->image('bukti.jpg', 400, 300))
            ->call('save')
            ->assertHasNoErrors();

        $report = EmployeeDailyReport::query()->where('work_description', $desc)->first();
        $this->assertNotNull($report);
        $this->assertNotEmpty($report->image);
        Storage::disk('local')->assertExists($report->image);
    }

    public function test_assignment_letter_repeater_autofill_and_signatory_toggle(): void
    {
        $user = $this->superadmin();
        $pos = MasterEmployeePosition::query()->first();

        if (! $pos) {
            $this->markTestSkipped('Seeded employee position not available.');
        }

        $employees = collect([
            Employee::create(['name' => 'Pegawai Tugas A 5C', 'employee_position_id' => $pos->id, 'users_id' => $user->id]),
            Employee::create(['name' => 'Pegawai Tugas B 5C', 'employee_position_id' => $pos->id, 'users_id' => $user->id]),
        ]);

        $this->actingAs($user);

        $task = 'Tugas Repeater Uji 5C '.uniqid();
        Livewire::test(StaffLettersIndex::class, ['type' => 'tugas'])
            ->call('openCreate')
            ->set('form.start_date', now()->toDateString())
            ->set('form.end_date', now()->toDateString())
            ->set('form.assigning_employee_id', (string) $employees[0]->id)
            ->assertSet('form.employee_position_id', (string) $employees[0]->employee_position_id)
            ->set('form.task', $task)
            ->set('form.is_manual_signatory', true)
            ->set('form.signatory_name', 'Direktur Uji')
            ->set('form.signatory_position', 'Direktur Utama')
            ->call('addAdditionalEmployee')
            ->set('additionalEmployees.0.employee_id', (string) $employees[1]->id)
            ->call('save')
            ->assertHasNoErrors();

        $letter = EmployeeAssignmentLetter::query()->where('task', $task)->first();
        $this->assertNotNull($letter);
        $this->assertSame('Direktur Uji', $letter->signatory_name);
        $this->assertNull($letter->signatory_employee_id);
        $this->assertContains($employees[1]->id, $letter->additional_employee_ids ?? []);
        $this->assertNotEmpty($letter->additional_employees_detail);
    }

    public function test_business_travel_shs_calc_bukti_pdf_view_and_export_report(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $pos = MasterEmployeePosition::query()->first();
        $shs = MasterStandarHargaSatuan::query()->where('amount', '>', 0)->first();

        if (! $pos || ! $shs) {
            $this->markTestSkipped('Seeded position or SHS data not available.');
        }

        $employees = collect([
            Employee::create(['name' => 'Pegawai Dinas A 5C', 'employee_position_id' => $pos->id, 'users_id' => $user->id]),
            Employee::create(['name' => 'Pegawai Dinas B 5C', 'employee_position_id' => $pos->id, 'users_id' => $user->id]),
        ]);

        $this->actingAs($user);

        $purpose = 'Perjalanan Dinas Uji 5C '.uniqid();
        $component = Livewire::test(StaffLettersIndex::class, ['type' => 'dinas'])
            ->call('openCreate')
            ->set('form.start_date', '2026-12-01')
            ->set('form.end_date', '2026-12-03')
            ->set('form.employee_id', (string) $employees[0]->id)
            ->set('form.destination', 'Semarang')
            ->set('form.purpose_of_trip', $purpose)
            ->set('form.shs_category', $shs->category)
            ->set('form.shs_location', $shs->location)
            ->set('form.accommodation_reserve_cost', 500000)
            ->call('addAdditionalEmployee')
            ->set('additionalEmployees.0.employee_id', (string) $employees[1]->id)
            ->assertSet('form.trip_duration_days', 3)
            ->assertSet('form.total_employees', 2)
            ->call('addBuktiRealisasi')
            ->set('buktiRealisasi.0.nama_dokumen', 'Tiket Kereta')
            ->set('buktiRealisasi.0.nominal', 250000)
            ->set('buktiUploads.0', UploadedFile::fake()->create('tiket.pdf', 80, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $letter = EmployeeBusinessTravelLetter::query()->where('purpose_of_trip', $purpose)->first();
        $this->assertNotNull($letter);
        $this->assertSame(3, (int) $letter->trip_duration_days);
        $this->assertSame(2, (int) $letter->total_employees);
        $this->assertGreaterThanOrEqual(500000.0, (float) $letter->total_cost);
        $this->assertNotEmpty($letter->bukti_realisasi);
        $this->assertNotEmpty($letter->bukti_realisasi[0]['foto_bukti'] ?? null);
        Storage::disk('local')->assertExists($letter->bukti_realisasi[0]['foto_bukti']);

        // Expected total = accommodation_reserve_cost + (mainPocket + addPocket) * days
        $mainPocket = StaffLettersIndex::resolvePocketMoneyAmount($employees[0]->id, $shs->category, $shs->location);
        $addPocket = StaffLettersIndex::resolvePocketMoneyAmount($employees[1]->id, $shs->category, $shs->location);
        $expectedTotal = 500000.0 + (($mainPocket + $addPocket) * 3);
        $this->assertEqualsWithDelta($expectedTotal, (float) $letter->total_cost, 0.01);

        // View modal renders letter details
        $component->call('openView', $letter->id)
            ->assertSee($letter->registration_number)
            ->assertSee('Tiket Kereta');

        // Export report streams PDF
        $component->call('exportReport')
            ->assertFileDownloaded();

        // Generate PDF & clean up created private PDF file
        $generatedPath = null;
        try {
            $component->call('generatePdf', $letter->id);
            $letter->refresh();
            $this->assertNotEmpty($letter->pdf_file_path);
            $generatedPath = storage_path('app/private/'.$letter->pdf_file_path);
            $this->assertFileExists($generatedPath);
        } finally {
            if ($generatedPath && file_exists($generatedPath)) {
                @unlink($generatedPath);
            }
        }
    }
}
