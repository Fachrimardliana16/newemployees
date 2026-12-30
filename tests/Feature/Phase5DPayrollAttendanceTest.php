<?php

namespace Tests\Feature;

use App\Livewire\Panel\Attendance\Index as AttendanceIndex;
use App\Livewire\Panel\MachineLogs;
use App\Livewire\Panel\Payroll\Index as PayrollIndex;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineCommand;
use App\Models\AttendanceMachineCommunication;
use App\Models\AttendanceMachineLog;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeePayroll;
use App\Models\MasterOfficeLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5DPayrollAttendanceTest extends TestCase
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

    public function test_staff_payroll_crud_mass_generation_approve_and_paid(): void
    {
        $user = $this->superadmin();
        $employee = Employee::create([
            'name' => 'Pegawai Uji Payroll 5D',
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Create manual payroll via StaffCrud (READ_ONLY_MODULES unlocked)
        $period = '2026-10-01';
        Livewire::test(StaffCrudIndex::class, ['module' => 'payroll'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->set('form.payroll_period', $period)
            ->set('form.base_salary', 3000000)
            ->set('form.total_allowance', 500000)
            ->set('form.total_deduction', 200000)
            ->set('form.total_bonus', 100000)
            ->set('form.gross_salary', 3600000)
            ->set('form.net_salary', 3400000)
            ->set('form.work_days', 22)
            ->set('form.present_days', 22)
            ->set('form.late_count', 0)
            ->set('form.absent_count', 0)
            ->set('form.overtime_hours', 0)
            ->set('form.payment_status', 'calculated')
            ->call('save')
            ->assertHasNoErrors();

        $payroll = EmployeePayroll::query()
            ->where('employee_id', $employee->id)
            ->whereDate('payroll_period', $period)
            ->first();

        $this->assertNotNull($payroll);
        $this->assertSame('calculated', $payroll->payment_status);

        // Approve & mark paid via StaffCrud
        Livewire::test(StaffCrudIndex::class, ['module' => 'payroll'])
            ->call('approvePayroll', $payroll->id);
        $this->assertSame('approved', $payroll->fresh()->payment_status);

        Livewire::test(StaffCrudIndex::class, ['module' => 'payroll'])
            ->call('markPayrollPaid', $payroll->id);
        $this->assertSame('paid', $payroll->fresh()->payment_status);
        $this->assertNotNull($payroll->fresh()->payment_date);

        // Payroll\Index view modal + mass generation modal render
        Livewire::test(PayrollIndex::class)
            ->set('period', '2026-10')
            ->call('openView', $payroll->id)
            ->assertSee('Pegawai Uji Payroll 5D')
            ->assertSee('3.400.000');

        // Delete manual payroll via StaffCrud
        Livewire::test(StaffCrudIndex::class, ['module' => 'payroll'])
            ->call('confirmDelete', $payroll->id)
            ->call('delete');
        $this->assertDatabaseMissing('employee_payrolls', ['id' => $payroll->id]);

        // Mass generation via PayrollService
        Livewire::test(PayrollIndex::class)
            ->call('openMassPayrollModal')
            ->set('massPayrollPeriod', '2026-11')
            ->call('generateMassPayroll')
            ->assertHasNoErrors();

        $this->assertTrue(
            EmployeePayroll::query()
                ->where('employee_id', $employee->id)
                ->whereDate('payroll_period', '2026-11-01')
                ->exists()
        );
    }

    public function test_attendance_manual_input_sync_names_view_and_soft_delete(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $pin = '99'.random_int(10000, 99999);
        $employee = Employee::create([
            'name' => 'Pegawai Uji Absensi 5D',
            'pin' => $pin,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Manual attendance bypass
        Livewire::test(AttendanceIndex::class)
            ->call('openManualModal')
            ->set('manualForm.employee_id', (string) $employee->id)
            ->set('manualForm.state', 'in')
            ->set('manualForm.attendance_time', now()->format('Y-m-d\TH:i'))
            ->set('manualForm.attendance_status', 'late')
            ->set('manualForm.verification', 'Izin datang terlambat uji 5D')
            ->set('manualPhoto', UploadedFile::fake()->image('bukti-manual.jpg', 320, 240))
            ->call('saveManualAttendance')
            ->assertHasNoErrors();

        $record = EmployeeAttendanceRecord::query()
            ->where('pin', $pin)
            ->where('device', 'Bypass Admin')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame('manual', $record->source);
        $this->assertTrue((bool) $record->is_within_radius);
        Storage::disk('local')->assertExists($record->picture);

        // Unknown name sync
        $unknown = EmployeeAttendanceRecord::create([
            'pin' => $pin,
            'employee_name' => "Unknown (PIN: {$pin})",
            'attendance_time' => now()->subHour(),
            'state' => 'check_in',
            'attendance_status' => 'on_time',
            'users_id' => $user->id,
        ]);

        Livewire::test(AttendanceIndex::class)
            ->call('syncUnknownNames');
        $this->assertSame('Pegawai Uji Absensi 5D', $unknown->fresh()->employee_name);

        // View, soft-delete, restore, force-delete
        Livewire::test(AttendanceIndex::class)
            ->call('openView', $record->id)
            ->assertSee('Izin datang terlambat uji 5D')
            ->call('confirmDelete', $record->id)
            ->call('delete');
        $this->assertSoftDeleted('employee_attendance_records', ['id' => $record->id]);

        Livewire::test(AttendanceIndex::class)
            ->call('restore', $record->id);
        $this->assertNotSoftDeleted('employee_attendance_records', ['id' => $record->id]);

        Livewire::test(AttendanceIndex::class)
            ->call('forceDelete', $record->id);
        $this->assertDatabaseMissing('employee_attendance_records', ['id' => $record->id]);
    }

    public function test_adms_machine_commands_bulk_sync_and_communications_modal(): void
    {
        $user = $this->superadmin();
        $location = MasterOfficeLocation::query()->first();

        if (! $location) {
            $location = MasterOfficeLocation::create([
                'name' => 'Kantor Uji 5D',
                'code' => 'UJI5D',
                'latitude' => -7.388,
                'longitude' => 109.363,
                'radius' => 100,
                'is_active' => true,
                'users_id' => $user->id,
            ]);
        }

        $online = AttendanceMachine::create([
            'serial_number' => 'SN5D-ON-'.uniqid(),
            'name' => 'Mesin Online 5D',
            'master_office_location_id' => $location->id,
            'last_heard_at' => now()->subMinute(),
            'time_drift_seconds' => 120,
            'status' => 'online',
        ]);

        AttendanceMachineCommunication::create([
            'attendance_machine_id' => $online->id,
            'serial_number' => $online->serial_number,
            'endpoint' => 'cdata',
            'method' => 'POST',
            'response_code' => 200,
            'response_body' => 'OK',
        ]);

        $this->actingAs($user);

        // Single remote commands
        foreach ([
            'sync_logs' => 'DATA QUERY ATTLOG',
            'sync_users' => 'DATA QUERY USERINFO',
            'reboot' => 'REBOOT',
            'refresh_info' => 'DATA QUERY INFO',
            'force_set_time' => 'SET OPTIONS DateTime=',
        ] as $action => $expectedPrefix) {
            Livewire::test(StaffCrudIndex::class, ['module' => 'mesin-absensi'])
                ->call('sendMachineCommand', $online->id, $action);

            $this->assertTrue(
                AttendanceMachineCommand::query()
                    ->where('attendance_machine_id', $online->id)
                    ->where('command', 'like', $expectedPrefix.'%')
                    ->where('status', 'pending')
                    ->exists()
            );
        }

        // Bulk commands
        $beforeCount = AttendanceMachineCommand::query()->where('attendance_machine_id', $online->id)->count();
        Livewire::test(StaffCrudIndex::class, ['module' => 'mesin-absensi'])
            ->call('syncAllOnlineMachines')
            ->call('fixAllMachineTimeDrift');
        $afterCount = AttendanceMachineCommand::query()->where('attendance_machine_id', $online->id)->count();
        $this->assertGreaterThanOrEqual($beforeCount + 2, $afterCount);

        // Comms modal
        Livewire::test(StaffCrudIndex::class, ['module' => 'mesin-absensi'])
            ->call('openMachineComms', $online->id)
            ->assertSee('Upload Data')
            ->assertSee('OK');
    }

    public function test_machine_logs_process_duplicates_cleanup_and_excel_export(): void
    {
        $user = $this->superadmin();
        $location = MasterOfficeLocation::query()->first() ?: MasterOfficeLocation::create([
            'name' => 'Kantor Log 5D',
            'code' => 'LOG5D',
            'latitude' => -7.388,
            'longitude' => 109.363,
            'radius' => 100,
            'is_active' => true,
            'users_id' => $user->id,
        ]);

        $machine = AttendanceMachine::create([
            'serial_number' => 'SNLOG-'.uniqid(),
            'name' => 'Mesin Log 5D',
            'master_office_location_id' => $location->id,
            'last_heard_at' => now(),
            'status' => 'online',
        ]);

        $pin = '88'.random_int(10000, 99999);
        Employee::create([
            'name' => 'Pegawai Log 5D',
            'pin' => $pin,
            'users_id' => $user->id,
        ]);

        $todayLog = AttendanceMachineLog::create([
            'attendance_machine_id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'pin' => $pin,
            'timestamp' => now()->setTime(7, 15, 0),
            'type' => '0',
            'raw_payload' => 'PIN='.$pin,
        ]);

        $dupLog = AttendanceMachineLog::create([
            'attendance_machine_id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'pin' => $pin,
            'timestamp' => now()->setTime(7, 16, 0),
            'type' => '0',
            'raw_payload' => 'PIN='.$pin,
        ]);

        $oldLog = AttendanceMachineLog::create([
            'attendance_machine_id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'pin' => $pin,
            'timestamp' => now()->subMonths(10),
            'type' => '0',
            'raw_payload' => 'OLD',
        ]);

        $this->actingAs($user);

        // Process single & auto-process today
        Livewire::test(MachineLogs::class)
            ->call('processLogToAttendance', $todayLog->id)
            ->call('autoProcessToday');
        $this->assertTrue(EmployeeAttendanceRecord::query()->where('pin', $pin)->exists());

        // Duplicate detection
        Livewire::test(MachineLogs::class)
            ->call('detectDuplicates')
            ->assertSet('duplicateIds', fn (array $ids): bool => in_array($dupLog->id, $ids, true));

        // Excel export streams file
        Livewire::test(MachineLogs::class)
            ->call('openReportModal')
            ->set('reportMachineId', (string) $machine->id)
            ->call('exportLogsExcel')
            ->assertFileDownloaded();

        // Soft delete & restore
        Livewire::test(MachineLogs::class)
            ->call('deleteLog', $dupLog->id);
        $this->assertSoftDeleted('attendance_machine_logs', ['id' => $dupLog->id]);

        Livewire::test(MachineLogs::class)
            ->call('restoreLog', $dupLog->id);
        $this->assertNotSoftDeleted('attendance_machine_logs', ['id' => $dupLog->id]);

        // Cleanup old logs (> 6 months)
        Livewire::test(MachineLogs::class)
            ->call('openCleanupModal')
            ->set('cleanupMonths', 6)
            ->call('cleanupOldLogs');
        $this->assertDatabaseMissing('attendance_machine_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('attendance_machine_logs', ['id' => $todayLog->id]);
    }

    public function test_special_schedule_import_national_holidays_classifies_cuti_bersama(): void
    {
        $user = $this->superadmin();
        $employee = Employee::create([
            'name' => 'Pegawai Uji Libur 5D',
            'users_id' => $user->id,
        ]);

        Http::fake([
            'https://libur.deno.dev/api*' => Http::response([
                ['date' => '2027-03-10', 'name' => 'Hari Raya Idul Fitri'],
                ['date' => '2027-03-11', 'name' => 'Hari Raya Idul Fitri'],
                ['date' => '2027-03-12', 'name' => 'Hari Raya Idul Fitri'],
            ], 200),
        ]);

        $this->actingAs($user);

        Livewire::test(StaffCrudIndex::class, ['module' => 'jadwal-khusus'])
            ->call('openHolidayImportModal')
            ->set('holidayYear', 2027)
            ->set('holidayEmployeeId', (string) $employee->id)
            ->set('holidaySkipExisting', true)
            ->call('importNationalHolidays')
            ->assertHasNoErrors();

        $schedules = AttendanceSpecialSchedule::query()
            ->where('employee_id', $employee->id)
            ->orderBy('date')
            ->get();

        $this->assertCount(3, $schedules);
        $this->assertSame('libur_nasional', $schedules[0]->type);
        $this->assertSame('libur_nasional', $schedules[1]->type);
        $this->assertSame('cuti_bersama', $schedules[2]->type);
        $this->assertFalse((bool) $schedules[0]->is_working);
    }
}
