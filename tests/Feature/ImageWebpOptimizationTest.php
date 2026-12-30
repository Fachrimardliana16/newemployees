<?php

namespace Tests\Feature;

use App\Livewire\Panel\Attendance\Index as AttendanceIndex;
use App\Livewire\Panel\Employees\Form as EmployeeForm;
use App\Livewire\Panel\Profile;
use App\Livewire\Panel\StaffCrud\Index as StaffCrudIndex;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDailyReport;
use App\Models\MasterDepartment;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeeStatusEmployment;
use App\Models\User;
use App\Support\PanelFiles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImageWebpOptimizationTest extends TestCase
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

    public function test_panel_files_converts_and_resizes_jpeg_and_png_to_webp_and_preserves_pdf(): void
    {
        Storage::fake('local');

        $jpeg = UploadedFile::fake()->image('oversized.jpg', 2400, 1600);
        $storedJpeg = PanelFiles::storeOptimized($jpeg, 'tests-webp', 'local', 1080, 80);

        $this->assertStringEndsWith('.webp', $storedJpeg);
        Storage::disk('local')->assertExists($storedJpeg);
        $bytes = Storage::disk('local')->get($storedJpeg);
        $this->assertStringStartsWith('RIFF', $bytes);
        $this->assertSame('WEBP', substr($bytes, 8, 4));
        $info = getimagesizefromstring($bytes);
        $this->assertIsArray($info);
        $this->assertLessThanOrEqual(1080, $info[0]);
        $this->assertLessThanOrEqual(1080, $info[1]);

        $png = UploadedFile::fake()->image('graphic.png', 1800, 1200);
        $storedPng = PanelFiles::storeOptimized($png, 'tests-webp', 'local', 1080, 80);
        $this->assertStringEndsWith('.webp', $storedPng);
        Storage::disk('local')->assertExists($storedPng);

        $pdf = UploadedFile::fake()->create('document.pdf', 50, 'application/pdf');
        $storedPdf = PanelFiles::storeOptimized($pdf, 'tests-webp', 'local', 1080, 80);
        $this->assertStringEndsWith('.pdf', $storedPdf);
        Storage::disk('local')->assertExists($storedPdf);
    }

    public function test_profile_photo_converts_to_webp_and_is_served_by_employee_photo_controller(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $email = 'webp-prof-'.uniqid().'@example.test';
        $empUser = User::factory()->create([
            'email' => $email,
            'is_active' => true,
            'is_verified' => true,
        ]);
        $empUser->assignRole('user');

        $employee = Employee::create([
            'name' => 'Pegawai Uji WebP',
            'email' => $email,
            'account_user_id' => $empUser->id,
            'users_id' => $empUser->id,
        ]);

        $this->actingAs($empUser);

        Livewire::test(Profile::class)
            ->call('openContactForm')
            ->set('contact_phone', '081234567890')
            ->set('contact_photo', UploadedFile::fake()->image('selfie.jpg', 1600, 1600))
            ->call('updateContact')
            ->assertHasNoErrors();

        $employee->refresh();
        $this->assertStringEndsWith('.webp', (string) $employee->image);
        Storage::disk('local')->assertExists($employee->image);

        // EmployeePhotoController must serve photos stored on either local or public disk
        $this->get('/panel/user/pegawai/'.$employee->id.'/foto')
            ->assertOk();
    }

    public function test_attendance_manual_and_daily_report_uploads_convert_to_webp(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $pin = '77'.random_int(10000, 99999);
        $employee = Employee::create([
            'name' => 'Pegawai Uji Upload WebP',
            'pin' => $pin,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Manual attendance bypass photo
        Livewire::test(AttendanceIndex::class)
            ->call('openManualModal')
            ->set('manualForm.employee_id', (string) $employee->id)
            ->set('manualForm.state', 'in')
            ->set('manualForm.attendance_time', now()->format('Y-m-d\TH:i'))
            ->set('manualForm.attendance_status', 'on_time')
            ->set('manualForm.verification', 'Uji konversi WebP')
            ->set('manualPhoto', UploadedFile::fake()->image('manual.jpg', 1920, 1080))
            ->call('saveManualAttendance')
            ->assertHasNoErrors();

        $attRecord = EmployeeAttendanceRecord::query()->where('pin', $pin)->first();
        $this->assertNotNull($attRecord);
        $this->assertStringEndsWith('.webp', (string) $attRecord->picture);
        Storage::disk('local')->assertExists($attRecord->picture);

        // Daily report image via StaffCrud
        $desc = 'Laporan WebP '.uniqid();
        Livewire::test(StaffCrudIndex::class, ['module' => 'laporan-harian'])
            ->call('openCreate')
            ->set('form.employee_id', (string) $employee->id)
            ->set('form.daily_report_date', now()->toDateString())
            ->set('form.work_status', 'completed')
            ->set('form.work_description', $desc)
            ->set('uploads.image', UploadedFile::fake()->image('laporan.png', 2000, 1500))
            ->call('save')
            ->assertHasNoErrors();

        $report = EmployeeDailyReport::query()->where('work_description', $desc)->first();
        $this->assertNotNull($report);
        $this->assertStringEndsWith('.webp', (string) $report->image);
        Storage::disk('local')->assertExists($report->image);
    }

    public function test_employee_form_photo_converts_to_webp_on_public_disk(): void
    {
        Storage::fake('public');

        $user = $this->superadmin();
        $bagian = MasterDepartment::bagian()->first();
        $position = MasterEmployeePosition::query()->first();
        $status = MasterEmployeeStatusEmployment::query()->first();

        if (! $bagian || ! $position || ! $status) {
            $this->markTestSkipped('Seeded employee master data is not available.');
        }

        $this->actingAs($user);
        $nik = '330309'.random_int(1000000000, 9999999999);

        Livewire::test(EmployeeForm::class)
            ->set('form.name', 'Pegawai Foto WebP')
            ->set('form.gender', 'male')
            ->set('form.date_birth', '1991-04-12')
            ->set('form.place_birth', 'Purbalingga')
            ->set('form.marital_status', 'single')
            ->set('form.id_number', $nik)
            ->set('work_unit_type', 'bagian')
            ->set('form.bagian_id', (string) $bagian->id)
            ->set('form.employee_position_id', (string) $position->id)
            ->set('form.employment_status_id', (string) $status->id)
            ->set('form.entry_date', now()->toDateString())
            ->set('photo', UploadedFile::fake()->image('emp-avatar.jpg', 1800, 1800))
            ->call('save')
            ->assertHasNoErrors();

        $created = Employee::query()->where('name', 'Pegawai Foto WebP')->first();
        $this->assertNotNull($created);
        $this->assertStringEndsWith('.webp', (string) $created->image);
        Storage::disk('public')->assertExists($created->image);
    }
}
