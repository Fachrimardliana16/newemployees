<?php

namespace Tests\Feature;

use App\Livewire\Panel\Permissions\Index as PermissionsIndex;
use App\Livewire\Panel\StaffLetters\Index as StaffLettersIndex;
use App\Models\Employee;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\MasterEmployeeGrade;
use App\Models\MasterEmployeePosition;
use App\Models\User;
use App\Services\BackupService;
use App\Services\LetterNumberService;
use App\Support\PanelMenu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MainFeaturesIntegrationTest extends TestCase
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

    public function test_point1_backup_database_runs_without_proc_open_and_creates_zip_dump(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive extension is not available.');
        }

        $service = new BackupService;
        $before = $service->backups()->pluck('path')->all();
        $created = null;

        try {
            $ok = $service->runDatabase();
            $this->assertTrue($ok, 'BackupService::runDatabase() failed: '.$service->log);

            $after = $service->backups()->pluck('path')->all();
            $diff = array_values(array_diff($after, $before));
            $this->assertNotEmpty($diff);
            $created = $diff[0];

            $zipPath = Storage::disk('local')->path($created);
            $this->assertFileExists($zipPath);

            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($zipPath) === true);

            $hasDump = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) ($zip->statIndex($i)['name'] ?? '');
                if (str_starts_with($name, 'db-dumps/') && str_ends_with($name, '.sql')) {
                    $hasDump = true;
                    break;
                }
            }
            $zip->close();

            $this->assertTrue($hasDump, 'Backup ZIP does not contain db-dumps/*.sql.');
        } finally {
            if ($created) {
                Storage::disk('local')->delete($created);
            }
        }
    }

    public function test_point2_assignment_number_uses_perumdam_and_is_duplicate_safe(): void
    {
        $user = $this->superadmin();
        $year = now()->year;
        $emp = Employee::query()->whereNotNull('employee_position_id')->first();

        if (! $emp) {
            $pos = MasterEmployeePosition::query()->first();
            $emp = Employee::create([
                'name' => 'Pegawai Uji Nomor PERUMDAM',
                'employee_position_id' => $pos?->id,
                'users_id' => $user->id,
            ]);
        }

        // Seed a high sequence number with legacy /PDAM/ format and verify next uses /PERUMDAM/ and increments past it
        EmployeeAssignmentLetter::create([
            'assigning_employee_id' => $emp->id,
            'employee_position_id' => $emp->employee_position_id ?? MasterEmployeePosition::query()->value('id'),
            'registration_number' => "987/ST/KEPEG/PDAM/XII/{$year}",
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'task' => 'Uji Urutan Legacy PDAM',
            'status' => 'on progress',
            'users_id' => $user->id,
        ]);

        $number = LetterNumberService::generateAssignmentNumber();
        $this->assertStringContainsString('/ST/KEPEG/PERUMDAM/', $number);
        $this->assertStringStartsWith('988/ST/KEPEG/PERUMDAM/', $number);
        $this->assertStringEndsWith("/{$year}", $number);
    }

    public function test_point3_permissions_report_and_employee_pdf_grade_gender_filters(): void
    {
        $user = $this->superadmin();
        $grade = MasterEmployeeGrade::query()->first();

        $this->actingAs($user);

        // Permissions printable report renders with unified kop surat
        $this->get(route('permissions.report'))
            ->assertOk()
            ->assertSee('LAPORAN IZIN & CUTI PEGAWAI', false)
            ->assertSee('TIRTA PERWIRA');

        // Employee filtered PDF with grade & gender returns valid PDF stream
        $query = array_filter([
            'grade' => $grade?->id,
            'gender' => 'male',
        ]);
        $response = $this->get('/panel/employee/pegawai/report-pdf?'.http_build_query($query));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_point4_has_per_page_updates_pagination_on_panel_components(): void
    {
        $user = $this->superadmin();
        $this->actingAs($user);

        Livewire::test(PermissionsIndex::class)
            ->assertSet('perPage', '10')
            ->set('perPage', '20')
            ->assertSet('perPage', '20')
            ->set('perPage', 'all')
            ->assertSet('perPage', 'all')
            ->set('perPage', 'invalid')
            ->assertSet('perPage', '10');

        $this->get('/panel/employee/izin')
            ->assertOk()
            ->assertSee('Jumlah data per halaman');
    }

    public function test_point5_staff_letters_full_page_create_edit_and_webp_completion_upload(): void
    {
        Storage::fake('local');

        $user = $this->superadmin();
        $pos = MasterEmployeePosition::query()->first();
        if (! $pos) {
            $this->markTestSkipped('Seeded employee position is not available.');
        }

        $emp = Employee::create([
            'name' => 'Pegawai Uji FullPage SPPD',
            'employee_position_id' => $pos->id,
            'users_id' => $user->id,
        ]);

        $this->actingAs($user);

        // Full-page create routes render cleanly
        $this->get('/panel/employee/surat-staf/tugas/buat')
            ->assertOk()
            ->assertSee('Buat Surat Tugas')
            ->assertSee('Ubah Nomor');

        $this->get('/panel/employee/surat-staf/dinas/buat')
            ->assertOk()
            ->assertSee('Buat Perjalanan Dinas')
            ->assertSee('Ringkasan Biaya Perjalanan');

        $letter = EmployeeBusinessTravelLetter::create([
            'registration_number' => '991/SPPD/DIR/PERUMDAMTP/XII/'.now()->year,
            'employee_id' => $emp->id,
            'destination' => 'Yogyakarta',
            'purpose_of_trip' => 'Uji Selesai SPPD '.uniqid(),
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'status' => 'on progress',
            'users_id' => $user->id,
        ]);

        // Full-page edit route renders cleanly
        $this->get('/panel/employee/surat-staf/dinas/'.$letter->id.'/ubah')
            ->assertOk()
            ->assertSee('Ubah Perjalanan Dinas')
            ->assertSee('Ubah Nomor');

        // Locked registration number & explicit edit toggle work
        Livewire::test(StaffLettersIndex::class, ['type' => 'dinas'])
            ->call('openEdit', $letter->id)
            ->assertSet('form.registration_number', $letter->registration_number)
            ->assertSet('registrationNumberEditable', false)
            ->call('toggleRegistrationNumberEdit')
            ->assertSet('registrationNumberEditable', true);

        // Completing SPPD with JPG archive & JPG proof optimizes both to WebP
        Livewire::test(StaffLettersIndex::class, ['type' => 'dinas'])
            ->call('openUpload', $letter->id, 'visit')
            ->set('uploadFile', UploadedFile::fake()->image('kunjungan.jpg', 600, 400))
            ->set('completionBukti.0.nama_dokumen', 'Kwitansi Uji')
            ->set('completionBukti.0.nominal', 150000)
            ->set('completionBuktiUploads.0', UploadedFile::fake()->image('nota.jpg', 500, 500))
            ->call('saveUpload')
            ->assertHasNoErrors();

        $letter->refresh();
        $this->assertSame('selesai', $letter->status);
        $this->assertStringEndsWith('.webp', (string) $letter->visit_file_path);
        Storage::disk('local')->assertExists($letter->visit_file_path);

        $proofPath = $letter->bukti_realisasi[0]['foto_bukti'] ?? '';
        $this->assertStringEndsWith('.webp', $proofPath);
        Storage::disk('local')->assertExists($proofPath);
    }

    public function test_point6_manual_book_and_activity_log_moved_to_profile_menu(): void
    {
        $user = $this->superadmin();
        $employeeMenuLabels = collect(PanelMenu::groups('employee', $user))
            ->pluck('label')
            ->all();
        $userMenuLabels = collect(PanelMenu::groups('user', $user))
            ->pluck('label')
            ->all();

        $this->assertNotContains('Bantuan', $employeeMenuLabels);
        $this->assertNotContains('Bantuan', $userMenuLabels);

        $this->actingAs($user)
            ->get('/panel/employee')
            ->assertOk()
            ->assertSee('Manual Book')
            ->assertSee('Log Aktivitas Saya');
    }
}
