<?php

namespace Tests\Feature;

use App\Livewire\Panel\Attendance\Index as AttendanceIndex;
use App\Livewire\Panel\Employees\Index as EmployeeIndex;
use App\Livewire\Panel\Logs\Index as LogsIndex;
use App\Livewire\Panel\MachineLogs;
use App\Livewire\Panel\MasterData\Index as MasterDataIndex;
use App\Livewire\Panel\Payroll\Index as PayrollIndex;
use App\Livewire\Panel\Recruitment\Applications\Index as RecruitmentApplicationsIndex;
use App\Livewire\Panel\Recruitment\Archives\Index as RecruitmentArchivesIndex;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Livewire\Panel\Users\Index as UsersIndex;
use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class Phase6BulkActionsAndSortTest extends TestCase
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

    public function test_employees_index_renders_always_visible_bulk_action_bar_and_attendance_export(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $employees = Employee::query()->orderBy('name')->limit(2)->get();
        if ($employees->count() < 2) {
            $this->markTestSkipped('Need at least 2 seeded employees.');
        }

        Livewire::test(EmployeeIndex::class)
            ->assertOk()
            ->assertSee('Pilih semua di halaman ini')
            ->assertSee('Export Absensi')
            ->assertSee('Export Pegawai')
            ->assertSee('Hapus Terpilih')
            ->call('openAttendanceExportModal')
            ->assertSet('showAttendanceExportModal', false)
            ->assertSee('Pilih minimal satu pegawai untuk export data absensi.')
            ->set('selectedEmployeeIds', $employees->pluck('id')->map(fn ($id) => (string) $id)->all())
            ->call('openAttendanceExportModal')
            ->assertSet('showAttendanceExportModal', true)
            ->assertSee('Cetak &amp; Export Data Absensi', false)
            ->assertSee('Analisa (PDF)')
            ->assertSee('Rekap Log (PDF)')
            ->assertSee('Export Excel');
    }

    public function test_employees_bulk_attendance_excel_exports_only_selected_employees_and_pdf_routes_return_200(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $selected = Employee::query()->orderBy('id')->first();
        $other = Employee::query()->where('id', '!=', $selected?->id)->orderBy('id')->first();
        $machine = AttendanceMachine::query()->first();

        if (! $selected || ! $other) {
            $this->markTestSkipped('Need at least 2 seeded employees.');
        }

        if (! $machine) {
            $locationId = \App\Models\MasterOfficeLocation::query()->value('id');
            if (! $locationId) {
                $locationId = \App\Models\MasterOfficeLocation::query()->create([
                    'name' => 'Kantor Uji P6',
                    'latitude' => -7.39,
                    'longitude' => 109.36,
                    'radius' => 100,
                    'is_active' => true,
                ])->id;
            }

            $machine = AttendanceMachine::query()->create([
                'name' => 'Mesin Uji P6',
                'serial_number' => 'SN-P6-'.uniqid(),
                'master_office_location_id' => $locationId,
                'is_active' => true,
            ]);
        }

        $selectedPin = '9901'.random_int(10, 99);
        $otherPin = '9902'.random_int(10, 99);
        $selected->update(['pin' => $selectedPin]);
        $other->update(['pin' => $otherPin]);

        $today = now()->toDateString();
        AttendanceMachineLog::query()->create([
            'attendance_machine_id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'pin' => $selectedPin,
            'timestamp' => now()->setTime(7, 55, 0),
            'type' => '0',
        ]);
        AttendanceMachineLog::query()->create([
            'attendance_machine_id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'pin' => $otherPin,
            'timestamp' => now()->setTime(8, 5, 0),
            'type' => '0',
        ]);

        // Direct service check confirms strictly selected employee rows only
        $response = \App\Services\AttendanceLogExportService::exportExcel([
            'from_date' => $today,
            'to_date' => $today,
            'employee_ids' => [$selected->id],
        ], 'Test_Selected_Absensi');

        $this->assertInstanceOf(StreamedResponse::class, $response);

        ob_start();
        $response->sendContent();
        $binary = (string) ob_get_clean();

        $tmpFile = tempnam(sys_get_temp_dir(), 'attxlsx_');
        file_put_contents($tmpFile, $binary);
        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $rows = $spreadsheet->getActiveSheet()->toArray();
            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($tmpFile);
        }

        // Header + exactly 1 log row (the selected employee, NOT the other employee)
        $this->assertCount(2, $rows);
        $this->assertSame((string) $selectedPin, (string) $rows[1][4]);

        // Livewire download action succeeds
        Livewire::test(EmployeeIndex::class)
            ->set('selectedEmployeeIds', [(string) $selected->id])
            ->set('attendanceExportFrom', $today)
            ->set('attendanceExportTo', $today)
            ->call('exportSelectedAttendanceExcel')
            ->assertFileDownloaded();

        // Both multi-employee PDF report routes return 200
        $this->get(route('attendance.logs.report.pdf', [
            'from_date' => $today,
            'to_date' => $today,
            'employee_id' => [$selected->id, $other->id],
        ]))->assertOk();

        $this->get(route('attendance.summary.report', [
            'from_date' => $today,
            'to_date' => $today,
            'employee_id' => [$selected->id, $other->id],
        ]))->assertOk();

        // Employee without PIN must NOT leak other employees' logs on PDF report
        $noPinEmp = Employee::query()->create([
            'name' => 'Pegawai Tanpa PIN '.uniqid(),
            'email' => 'nopin-'.uniqid().'@example.test',
            'pin' => null,
            'users_id' => $user->id,
        ]);
        $emptyResp = \App\Services\AttendanceLogExportService::exportExcel([
            'from_date' => $today,
            'to_date' => $today,
            'employee_ids' => [$noPinEmp->id],
        ]);
        ob_start();
        $emptyResp->sendContent();
        $emptyBinary = (string) ob_get_clean();
        $tmpEmpty = tempnam(sys_get_temp_dir(), 'attempty_');
        file_put_contents($tmpEmpty, $emptyBinary);
        try {
            $emptySheet = IOFactory::load($tmpEmpty);
            $emptyRows = $emptySheet->getActiveSheet()->toArray();
            $emptySheet->disconnectWorksheets();
        } finally {
            @unlink($tmpEmpty);
        }
        $this->assertCount(1, $emptyRows); // header only, 0 leaked logs
    }

    public function test_employees_bulk_restore_selected_in_archive_mode(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $emp1 = Employee::query()->create([
            'name' => 'Arsip Uji 1 '.uniqid(),
            'email' => 'arsip1-'.uniqid().'@example.test',
            'users_id' => $user->id,
        ]);
        $emp2 = Employee::query()->create([
            'name' => 'Arsip Uji 2 '.uniqid(),
            'email' => 'arsip2-'.uniqid().'@example.test',
            'users_id' => $user->id,
        ]);
        $emp1->delete();
        $emp2->delete();

        Livewire::test(EmployeeIndex::class)
            ->set('showArchived', true)
            ->assertSee('Pulihkan Terpilih')
            ->set('selectedEmployeeIds', [(string) $emp1->id, (string) $emp2->id])
            ->call('restoreSelected')
            ->assertSet('selectedEmployeeIds', [])
            ->assertSee('2 pegawai berhasil dipulihkan.');

        $this->assertNotSoftDeleted('employees', ['id' => $emp1->id]);
        $this->assertNotSoftDeleted('employees', ['id' => $emp2->id]);
    }

    public function test_employees_index_sorting_and_invalid_column_guard(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        $component = Livewire::test(EmployeeIndex::class)
            ->call('sortBy', 'name')
            ->assertSet('sortField', 'name')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'name')
            ->assertSet('sortDirection', 'desc')
            ->call('sortBy', 'nippam')
            ->assertSet('sortField', 'nippam')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'department')
            ->assertSet('sortField', 'department')
            ->assertOk()
            ->call('sortBy', 'position')
            ->assertSet('sortField', 'position')
            ->assertOk()
            ->call('sortBy', 'status')
            ->assertSet('sortField', 'status')
            ->assertOk();

        // Malicious / unknown column must be ignored safely
        $component->call('sortBy', 'password; DROP TABLE employees;--')
            ->assertSet('sortField', 'status')
            ->assertOk();
    }

    public function test_sorting_works_across_other_major_panel_tables(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        Livewire::test(UsersIndex::class)
            ->call('sortBy', 'name')->assertSet('sortField', 'name')->assertOk()
            ->call('sortBy', 'username')->assertSet('sortField', 'username')->assertOk()
            ->call('sortBy', 'is_active')->assertSet('sortField', 'is_active')->assertOk();

        Livewire::test(AttendanceIndex::class)
            ->call('sortBy', 'employee_name')->assertSet('sortField', 'employee_name')->assertOk()
            ->call('sortBy', 'attendance_time')->assertSet('sortField', 'attendance_time')->assertSet('sortDirection', 'desc')->assertOk();

        Livewire::test(MachineLogs::class)
            ->call('sortBy', 'machine')->assertSet('sortField', 'machine')->assertOk()
            ->call('sortBy', 'employee')->assertSet('sortField', 'employee')->assertOk()
            ->call('sortBy', 'pin')->assertSet('sortField', 'pin')->assertOk();

        Livewire::test(RecruitmentApplicationsIndex::class)
            ->call('sortBy', 'name')->assertSet('sortField', 'name')->assertOk()
            ->call('sortBy', 'status')->assertSet('sortField', 'status')->assertOk();

        Livewire::test(RecruitmentArchivesIndex::class)
            ->call('sortBy', 'decision')->assertSet('sortField', 'decision')->assertOk()
            ->call('sortBy', 'decision_date')->assertSet('sortField', 'decision_date')->assertSet('sortDirection', 'desc')->assertOk();

        Livewire::test(PayrollIndex::class)
            ->call('sortBy', 'employee')->assertSet('sortField', 'employee')->assertOk()
            ->call('sortBy', 'net_salary')->assertSet('sortField', 'net_salary')->assertOk();

        Livewire::test(LogsIndex::class, ['type' => 'activity'])
            ->call('sortBy', 'description')->assertSet('sortField', 'description')->assertOk()
            ->call('sortBy', 'event')->assertSet('sortField', 'event')->assertOk();

        Livewire::test(MasterDataIndex::class, ['module' => 'bagian'])
            ->call('sortBy', 'name')->assertSet('sortField', 'name')->assertOk()
            ->call('sortBy', 'non_existent_col')->assertSet('sortField', 'name')->assertOk();

        Livewire::test(StaffCrudIndex::class, ['module' => 'gaji'])
            ->call('sortBy', 'basic_salary')->assertSet('sortField', 'basic_salary')->assertOk()
            ->call('sortBy', 'employee.name')->assertSet('sortField', 'basic_salary')->assertOk();
    }
}
