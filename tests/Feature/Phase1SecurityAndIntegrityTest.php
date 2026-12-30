<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\EmployeeMutation;
use App\Models\EmployeeRetirement;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeRetirementType;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\MasterStandarHargaSatuan;
use App\Models\PayrollFormula;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\EmployeeCareerService;
use App\Services\LetterNumberService;
use App\Services\PayrollService;
use App\Support\SafeFormulaEvaluator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1SecurityAndIntegrityTest extends TestCase
{
    public function test_safe_formula_evaluator_handles_arithmetic_and_rejects_injection(): void
    {
        $this->assertEqualsWithDelta(1050.0, SafeFormulaEvaluator::evaluate('{base_salary} * 0.1 + 50', ['base_salary' => 10000]), 0.0001);
        $this->assertEqualsWithDelta(20.0, SafeFormulaEvaluator::evaluate('(2 + 3) * (6 - 2)'), 0.0001);
        $this->assertEqualsWithDelta(-7.5, SafeFormulaEvaluator::evaluate('-(5 + 2.5)'), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate('100 / 0'), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate("system('id')"), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate('phpinfo()'), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate('1 + 1; exit;'), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate('{unknown_var} + 10'), 0.0001);
        $this->assertEqualsWithDelta(0.0, SafeFormulaEvaluator::evaluate('(1 + 2'), 0.0001);
    }

    public function test_payroll_service_rounding_rounds_up_to_nearest_50(): void
    {
        $service = new class extends PayrollService
        {
            public function roundingFor(float $gross, float $net): float
            {
                return $this->calculateRounding($gross, $net);
            }
        };

        $this->assertSame(40.0, $service->roundingFor(1000010, 1000010));
        $this->assertSame(0.0, $service->roundingFor(1000050, 1000050));
        $this->assertSame(20.0, $service->roundingFor(1000030, 1000030));
        $this->assertSame(0.0, $service->roundingFor(0, 0));
    }

    public function test_payroll_formula_scope_for_employee_matches_grade_and_position(): void
    {
        $grade = MasterEmployeeGrade::query()->first();
        $position = MasterEmployeePosition::query()->first();
        $user = User::query()->first();

        if (! $grade || ! $position || ! $user) {
            $this->markTestSkipped('Seeded grade, position, or user master data is not available.');
        }

        DB::beginTransaction();

        try {
            $employee = Employee::query()->create([
                'name' => 'Test Formula Employee',
                'email' => 'formula-'.Str::random(6).'@example.test',
                'basic_salary_id' => $grade->id,
                'employee_position_id' => $position->id,
                'users_id' => $user->id,
            ]);
            $employee->load(['employmentStatus', 'grade', 'position']);

            $gradeFormula = PayrollFormula::query()->create([
                'formula_name' => 'Test Grade Formula',
                'formula_code' => 'TST-GRD-'.Str::upper(Str::random(6)),
                'applies_to' => 'grade',
                'applies_to_value' => (string) $employee->grade?->name,
                'formula_components' => [],
                'percentage_multiplier' => 1.0,
                'is_active' => true,
            ]);

            $positionFormula = PayrollFormula::query()->create([
                'formula_name' => 'Test Position Formula',
                'formula_code' => 'TST-POS-'.Str::upper(Str::random(6)),
                'applies_to' => 'position',
                'applies_to_value' => (string) $employee->position?->id,
                'formula_components' => [],
                'percentage_multiplier' => 1.0,
                'is_active' => true,
            ]);

            $matchedIds = PayrollFormula::query()
                ->whereIn('id', [$gradeFormula->id, $positionFormula->id])
                ->forEmployee($employee)
                ->pluck('id')
                ->all();

            $this->assertContains($gradeFormula->id, $matchedIds);
            $this->assertContains($positionFormula->id, $matchedIds);
        } finally {
            DB::rollBack();
        }
    }

    public function test_shs_mapping_prioritizes_kasubag_before_kabag(): void
    {
        $this->assertSame(
            'Kasubag / Ka Unit / AMD',
            MasterStandarHargaSatuan::mapPositionToSpesifikasi('Kepala Sub Bagian Umum')
        );
        $this->assertSame(
            'Kasubag / Ka Unit / AMD',
            MasterStandarHargaSatuan::mapPositionToSpesifikasi('Kasubag Keuangan')
        );
        $this->assertSame(
            'Kepala Bagian / Ka.SPI / Kepala Cabang',
            MasterStandarHargaSatuan::mapPositionToSpesifikasi('Kepala Bagian Keuangan')
        );
    }

    public function test_attendance_speed_anomaly_handles_carbon_3_diff_direction(): void
    {
        $employee = Employee::query()->first();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $service = new AttendanceService;

        DB::beginTransaction();

        try {
            // Base point: Purbalingga (-7.3881, 109.3639) 30 minutes ago
            $record = EmployeeAttendanceRecord::query()->create([
                'pin' => $employee->attendancePin(),
                'employee_name' => $employee->name,
                'attendance_time' => now()->subMinutes(30),
                'state' => 'check_in',
                'source' => 'online',
                'check_latitude' => -7.3881,
                'check_longitude' => 109.3639,
                'attendance_status' => 'on_time',
            ]);

            // ~5 km away in 30 minutes (~10 km/h) -> must be allowed
            $normal = $service->checkSpeedAnomaly($employee, -7.3431, 109.3639);
            $this->assertFalse($normal['reject'], '5 km in 30 minutes should not be rejected.');

            // Move previous record to 10 minutes ago and test ~500 km away -> must be rejected
            $record->update(['attendance_time' => now()->subMinutes(10)]);
            $teleport = $service->checkSpeedAnomaly($employee, -7.3881, 113.9000);
            $this->assertTrue($teleport['reject'], '500 km in 10 minutes should be rejected.');
        } finally {
            DB::rollBack();
        }
    }

    public function test_retirement_deactivates_account_user_id_and_protects_admin_users_id(): void
    {
        $admin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first()
            ?? User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();

        if (! $admin) {
            $this->markTestSkipped('Required admin user is not available.');
        }

        DB::beginTransaction();

        try {
            $this->actingAs($admin);

            $retirementType = MasterEmployeeRetirementType::query()->first()
                ?? MasterEmployeeRetirementType::query()->create([
                    'name' => 'Pensiun Normal Test',
                    'code' => 'TST-PN-'.Str::upper(Str::random(4)),
                    'is_active' => true,
                    'users_id' => $admin->id,
                ]);

            $loginUser = User::query()->create([
                'name' => 'Pegawai Pensiun Test',
                'email' => 'pensiun-'.Str::random(6).'@example.test',
                'username' => 'pensiun_'.Str::lower(Str::random(6)),
                'password' => Hash::make('Password123!'),
                'is_active' => true,
                'is_verified' => true,
            ]);
            $loginUser->assignRole('user');

            $employee = Employee::query()->create([
                'name' => 'Pegawai Pensiun Test',
                'email' => $loginUser->email,
                'users_id' => $admin->id,
                'account_user_id' => $loginUser->id,
            ]);

            $retirement = EmployeeRetirement::query()->create([
                'employee_id' => $employee->id,
                'master_employee_retirement_type_id' => $retirementType->id,
                'retirement_date' => now()->toDateString(),
                'last_working_day' => now()->toDateString(),
                'reason' => 'Pensiun test',
                'approval_status' => 'pending',
                'users_id' => $admin->id,
            ]);

            app(EmployeeCareerService::class)->apply('pensiun', $retirement);

            $this->assertFalse((bool) $loginUser->fresh()->is_active, 'account_user_id must be deactivated.');
            $this->assertTrue((bool) $admin->fresh()->is_active, 'Admin/HR user in users_id must remain active.');
        } finally {
            DB::rollBack();
        }
    }

    public function test_mutation_syncs_bagian_cabang_unit_columns_by_department_type(): void
    {
        $employee = Employee::query()->first();
        $position = MasterEmployeePosition::query()->first();
        $superadmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();

        if (! $employee || ! $position || ! $superadmin) {
            $this->markTestSkipped('Required seeded references for mutation test are missing.');
        }

        $bagian = MasterDepartment::query()->where('type', 'bagian')->first();
        $cabang = MasterDepartment::query()->where('type', 'cabang')->first();

        if (! $bagian || ! $cabang) {
            $this->markTestSkipped('Seeded bagian and cabang departments are not available.');
        }

        DB::beginTransaction();

        try {
            $this->actingAs($superadmin);

            $mutationToBagian = EmployeeMutation::query()->create([
                'decision_letter_number' => 'P1-MUT-BAG-'.uniqid(),
                'mutation_date' => now()->toDateString(),
                'employee_id' => $employee->id,
                'old_department_id' => $employee->departments_id ?: $cabang->id,
                'old_position_id' => $employee->employee_position_id ?: $position->id,
                'new_department_id' => $bagian->id,
                'new_position_id' => $position->id,
                'is_applied' => false,
                'users_id' => $superadmin->id,
            ]);

            app(EmployeeCareerService::class)->apply('mutasi', $mutationToBagian);
            $employee->refresh();

            $this->assertSame($bagian->id, $employee->departments_id);
            $this->assertSame($bagian->id, $employee->bagian_id);
            $this->assertNull($employee->cabang_id);
            $this->assertNull($employee->unit_id);

            $mutationToCabang = EmployeeMutation::query()->create([
                'decision_letter_number' => 'P1-MUT-CAB-'.uniqid(),
                'mutation_date' => now()->toDateString(),
                'employee_id' => $employee->id,
                'old_department_id' => $bagian->id,
                'old_position_id' => $position->id,
                'new_department_id' => $cabang->id,
                'new_position_id' => $position->id,
                'is_applied' => false,
                'users_id' => $superadmin->id,
            ]);

            app(EmployeeCareerService::class)->apply('mutasi', $mutationToCabang);
            $employee->refresh();

            $this->assertSame($cabang->id, $employee->departments_id);
            $this->assertNull($employee->bagian_id);
            $this->assertSame($cabang->id, $employee->cabang_id);
            $this->assertNull($employee->unit_id);
        } finally {
            DB::rollBack();
        }
    }

    public function test_attendance_api_routes_reject_unauthenticated_guests(): void
    {
        $this->postJson('/api/attendance/upload-photo')->assertUnauthorized();
        $this->postJson('/api/attendance/validate-location', [
            'latitude' => -7.3881,
            'longitude' => 109.3639,
        ])->assertUnauthorized();
    }

    public function test_api_login_rejects_inactive_and_unverified_users(): void
    {
        DB::beginTransaction();

        try {
            $inactive = User::query()->create([
                'name' => 'Inactive User',
                'email' => 'inactive-'.Str::random(6).'@example.test',
                'username' => 'inactive_'.Str::lower(Str::random(6)),
                'password' => Hash::make('SecretPass123!'),
                'is_active' => false,
                'is_verified' => true,
            ]);

            $unverified = User::query()->create([
                'name' => 'Unverified User',
                'email' => 'unverified-'.Str::random(6).'@example.test',
                'username' => 'unverified_'.Str::lower(Str::random(6)),
                'password' => Hash::make('SecretPass123!'),
                'is_active' => true,
                'is_verified' => false,
            ]);

            $this->postJson('/api/login', [
                'email' => $inactive->email,
                'password' => 'SecretPass123!',
            ])->assertStatus(422);

            $this->postJson('/api/login', [
                'email' => $unverified->email,
                'password' => 'SecretPass123!',
            ])->assertStatus(422);
        } finally {
            DB::rollBack();
        }
    }

    public function test_adms_rejects_unregistered_device_and_disallowed_ip(): void
    {
        DB::beginTransaction();

        try {
            config()->set('services.adms.allow_auto_register', false);
            config()->set('services.adms.allowed_ips', []);

            $this->get('/iclock/cdata?SN=UNREGISTERED-TEST-SN-999')
                ->assertStatus(403)
                ->assertSee('UNREGISTERED_DEVICE');

            config()->set('services.adms.allowed_ips', ['10.255.255.250']);

            $this->get('/iclock/cdata?SN=ANY-SN')
                ->assertStatus(403)
                ->assertSee('FORBIDDEN');

            $this->get('/iclock/getrequest?SN=ANY-SN')
                ->assertStatus(403)
                ->assertSee('FORBIDDEN');

            $this->post('/iclock/devicecmd?SN=ANY-SN')
                ->assertStatus(403)
                ->assertSee('FORBIDDEN');
        } finally {
            DB::rollBack();
        }
    }

    public function test_letter_number_service_generates_monotonic_unique_numbers(): void
    {
        $employee = Employee::query()->first();
        $position = MasterEmployeePosition::query()->first();
        $superadmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();

        if (! $employee || ! $position || ! $superadmin) {
            $this->markTestSkipped('Required seeded references for letter numbering test are missing.');
        }

        DB::beginTransaction();

        try {
            $this->actingAs($superadmin);

            $st1 = LetterNumberService::generateAssignmentNumber();
            EmployeeAssignmentLetter::query()->create([
                'registration_number' => $st1,
                'assigning_employee_id' => $employee->id,
                'employee_position_id' => $position->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'task' => 'Test ST 1',
                'status' => 'on progress',
                'users_id' => $superadmin->id,
            ]);
            $st2 = LetterNumberService::generateAssignmentNumber();

            $this->assertNotSame($st1, $st2);
            $seq1 = (int) strtok($st1, '/');
            $seq2 = (int) strtok($st2, '/');
            $this->assertSame($seq1 + 1, $seq2);

            $spd1 = LetterNumberService::generateBusinessTravelNumber();
            EmployeeBusinessTravelLetter::query()->create([
                'registration_number' => $spd1,
                'employee_id' => $employee->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'destination' => 'Jakarta',
                'purpose_of_trip' => 'Test SPPD 1',
                'status' => 'on progress',
                'users_id' => $superadmin->id,
            ]);
            $spd2 = LetterNumberService::generateBusinessTravelNumber();

            $this->assertNotSame($spd1, $spd2);
            $spdSeq1 = (int) strtok($spd1, '/');
            $spdSeq2 = (int) strtok($spd2, '/');
            $this->assertSame($spdSeq1 + 1, $spdSeq2);
        } finally {
            DB::rollBack();
        }
    }

    public function test_business_travel_letter_preserves_bukti_realisasi_on_soft_delete(): void
    {
        $employee = Employee::query()->first();
        $superadmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();

        if (! $employee || ! $superadmin) {
            $this->markTestSkipped('Required seeded references for travel letter test are missing.');
        }

        Storage::fake('public');
        Storage::fake('local');

        $path = 'travel-bukti/test-bukti-'.Str::random(6).'.jpg';
        Storage::disk('public')->put($path, 'dummy-content');

        DB::beginTransaction();

        try {
            $this->actingAs($superadmin);

            $letter = EmployeeBusinessTravelLetter::query()->create([
                'registration_number' => '999/SPPD/DIR/PERUMDAMTP/XII/'.now()->year,
                'employee_id' => $employee->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'destination' => 'Bandung',
                'purpose_of_trip' => 'Test Soft Delete Preservation',
                'bukti_realisasi' => [['foto_bukti' => $path]],
                'status' => 'on progress',
                'users_id' => $superadmin->id,
            ]);

            $letter->delete();
            Storage::disk('public')->assertExists($path);

            $letter->forceDelete();
            Storage::disk('public')->assertMissing($path);
        } finally {
            DB::rollBack();
        }
    }

    public function test_agreement_observer_preserves_explicit_custom_end_date(): void
    {
        $employee = Employee::query()->first();
        $agreementType = MasterEmployeeAgreement::query()->first();
        $position = MasterEmployeePosition::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();
        $grade = MasterEmployeeGrade::query()->first();
        $department = MasterDepartment::query()->first();
        $user = User::query()->first();

        if (! $employee || ! $agreementType || ! $position || ! $status || ! $grade || ! $department || ! $user) {
            $this->markTestSkipped('Seeded master data for agreement test is not available.');
        }

        DB::beginTransaction();

        try {
            $this->actingAs($user);

            $agreement = EmployeeAgreement::query()->create([
                'employees_id' => $employee->id,
                'agreement_id' => $agreementType->id,
                'employee_position_id' => $position->id,
                'employment_status_id' => $status->id,
                'basic_salary_id' => $grade->id,
                'departments_id' => $department->id,
                'agreement_number' => 'PKT-TEST-'.Str::upper(Str::random(6)),
                'name' => $employee->name,
                'email' => $employee->email,
                'agreement_date_start' => '2026-01-01',
                'agreement_date_end' => '2027-01-01',
                'is_active' => true,
                'users_id' => $user->id,
            ]);

            $agreement->update([
                'agreement_date_start' => '2026-02-01',
                'agreement_date_end' => '2026-08-15',
            ]);

            $this->assertSame('2026-08-15', $agreement->fresh()->agreement_date_end->toDateString());
        } finally {
            DB::rollBack();
        }
    }
}
