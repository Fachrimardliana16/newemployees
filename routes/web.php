<?php

use App\Http\Controllers\AdmsController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Panel\DocumentDownloadController;
use App\Http\Controllers\Panel\EmployeePhotoController;
use App\Http\Controllers\Panel\EmployeeUtilityController;
use App\Http\Controllers\Panel\LogoutController;
use App\Http\Controllers\Panel\PanelHomeController;
use App\Http\Controllers\Panel\PublicStorageController;
use App\Http\Controllers\Panel\SecureFileController;
use App\Http\Controllers\PrintReportController;
use App\Http\Controllers\ReportController;
use App\Livewire\Panel\AdminCrud\Index as PanelAdminCrud;
use App\Livewire\Panel\Attendance\Index as PanelAttendanceIndex;
use App\Livewire\Panel\Auth\Login as PanelLogin;
use App\Livewire\Panel\BackupManager as PanelBackupManager;
use App\Livewire\Panel\CacheManager as PanelCacheManager;
use App\Livewire\Panel\Dashboard as PanelDashboard;
use App\Livewire\Panel\Documents as PanelDocuments;
use App\Livewire\Panel\Employees\Form as PanelEmployeeForm;
use App\Livewire\Panel\Employees\Index as PanelEmployeeIndex;
use App\Livewire\Panel\Employees\Show as PanelEmployeeShow;
use App\Livewire\Panel\Letters\Index as PanelLettersIndex;
use App\Livewire\Panel\Logs\Index as PanelLogsIndex;
use App\Livewire\Panel\MachineLogs as PanelMachineLogs;
use App\Livewire\Panel\ManualBook as PanelManualBook;
use App\Livewire\Panel\MasterData\Index as PanelMasterDataIndex;
use App\Livewire\Panel\MyActivityLog as PanelMyActivityLog;
use App\Livewire\Panel\MyAttendance as PanelMyAttendance;
use App\Livewire\Panel\NotificationSettings as PanelNotificationSettings;
use App\Livewire\Panel\Payroll\Index as PanelPayrollIndex;
use App\Livewire\Panel\PayrollSimulation as PanelPayrollSimulation;
use App\Livewire\Panel\Permissions\Create as PanelPermissionCreate;
use App\Livewire\Panel\Permissions\Index as PanelPermissionIndex;
use App\Livewire\Panel\PersonalData\Index as PanelPersonalDataIndex;
use App\Livewire\Panel\Profile as PanelProfile;
use App\Livewire\Panel\Recruitment\Applications\Form as PanelRecruitmentApplicationForm;
use App\Livewire\Panel\Recruitment\Applications\Index as PanelRecruitmentApplications;
use App\Livewire\Panel\Recruitment\Applications\Show as PanelRecruitmentApplicationShow;
use App\Livewire\Panel\Recruitment\Archives\Index as PanelRecruitmentArchives;
use App\Livewire\Panel\Recruitment\Archives\Show as PanelRecruitmentArchiveShow;
use App\Livewire\Panel\RecordAttendance as PanelRecordAttendance;
use App\Livewire\Panel\Roles\Index as PanelRolesIndex;
use App\Livewire\Panel\StaffCrud\Index as PanelStaffCrud;
use App\Livewire\Panel\StaffLetters\Index as PanelStaffLetters;
use App\Livewire\Panel\TechnicalDocumentation as PanelTechnicalDocumentation;
use App\Livewire\Panel\Users\Index as PanelUsersIndex;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Route;

// Authenticated bridge for legacy files written to the public disk.
Route::get('/storage/{path}', PublicStorageController::class)
    ->where('path', '.*')
    ->middleware('auth')
    ->name('storage.file');

// Signed, authenticated file bridge for restrictive hostings without symlink.
Route::get('/image-view/{path}', SecureFileController::class)
    ->where('path', '.*')
    ->middleware(['auth', 'signed'])
    ->name('image-view');

// Redirect root to unified Livewire panel home
Route::redirect('/', '/panel');

Route::get('/login', PanelLogin::class)->name('login');
Route::redirect('/admin/login', '/login');
Route::redirect('/employee/login', '/login');
Route::redirect('/user/login', '/login');

// ─── Legacy Mobile Portal Redirects (Consolidated into Unified /panel PWA) ───
Route::prefix('mobile')->name('mobile.')->group(function () {
    Route::redirect('/', '/panel/user')->name('dashboard');
    Route::redirect('/login', '/panel/login')->name('login');
    Route::redirect('/attendance', '/panel/user/kehadiran')->name('attendance');
    Route::redirect('/permissions', '/panel/user/izin')->name('permissions');
    Route::redirect('/permissions/create', '/panel/user/izin/ajukan')->name('permissions.create');
    Route::redirect('/permissions/{id}', '/panel/user/izin')->name('permissions.show');
    Route::redirect('/daily-reports', '/panel/user/pribadi/laporan-harian')->name('daily-reports');
    Route::redirect('/profile', '/panel/user/profil')->name('profile');
    Route::redirect('/documents', '/panel/user/dokumen')->name('documents');
    Route::redirect('/training', '/panel/user/pribadi/pelatihan')->name('training');
    Route::redirect('/family', '/panel/user/pribadi/keluarga')->name('family');
    Route::redirect('/retirement', '/panel/user/pribadi/pensiun')->name('retirement');
    Route::redirect('/{any}', '/panel/user')->where('any', '.*');
});

// API routes for attendance
Route::prefix('api/attendance')->middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('/upload-photo', [AttendanceController::class, 'uploadPhoto'])->name('api.attendance.upload-photo');
    Route::post('/validate-location', [AttendanceController::class, 'validateLocation'])->name('api.attendance.validate-location');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/job-applications/{record}/print', [PrintReportController::class, 'jobApplicationProfile'])->name('job-applications.print');
    Route::get('/job-applications/{record}/print-interview-result', [PrintReportController::class, 'jobApplicationInterviewResult'])->name('job-applications.print-interview-result');
    Route::get('/employees/{record}/print', [PrintReportController::class, 'employeeProfile'])->name('employees.print');
    Route::get('/attendance-records/{record}/print', [PrintReportController::class, 'attendanceSlip'])->name('attendance.print');
    Route::get('/attendance-report', [PrintReportController::class, 'attendanceReport'])->name('attendance.report');
    Route::get('/attendance-summary-report', [PrintReportController::class, 'attendanceSummaryReport'])->name('attendance.summary.report');
    Route::get('/permissions-report', [PrintReportController::class, 'permissionsReport'])->name('permissions.report');
    Route::get('/daily-reports-report', [PrintReportController::class, 'dailyReportsReport'])->name('daily-reports.report');

    Route::get('/career-movement-report', [ReportController::class, 'careerMovement'])->name('report.career-movement');
    Route::get('/career-schedule-report', [ReportController::class, 'careerSchedule'])->name('report.career-schedule');
    Route::get('/kgb-schedule-report', [ReportController::class, 'kgbSchedule'])->name('report.kgb-schedule');
    Route::get('/promotion-schedule-report', [ReportController::class, 'promotionSchedule'])->name('report.promotion-schedule');
    Route::get('/contract-schedule-report', [ReportController::class, 'contractSchedule'])->name('report.contract-schedule');

    Route::get('/attendance-logs-report-pdf', [PrintReportController::class, 'attendanceLogsReportPdf'])->name('attendance.logs.report.pdf');
});

// ADMS (Attendance Machine) Routes - Root Level
Route::middleware('throttle:180,1')->group(function () {
    Route::any('/iclock/cdata', [AdmsController::class, 'cdata']);
    Route::get('/iclock/getrequest', [AdmsController::class, 'getrequest']);
    Route::any('/iclock/devicecmd', [AdmsController::class, 'devicecmd']);
});

/*
|--------------------------------------------------------------------------
| Livewire + Blade Panel (/panel)
|--------------------------------------------------------------------------
| Panel utama aplikasi yang memakai user, role, permission, dan aturan
| bisnis yang sama lintas panel admin, kepegawaian, dan user.
*/
Route::prefix('panel')->name('panel.')->group(function () {
    Route::get('/login', PanelLogin::class)->name('login');
    Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

    Route::get('/', PanelHomeController::class)->middleware(['auth', 'panel.access'])->name('home');

    foreach (PanelContext::keys() as $panel) {
        Route::prefix($panel)
            ->name($panel.'.')
            ->middleware(['auth', 'panel.access', 'panel.role:'.$panel])
            ->group(function () use ($panel) {
                Route::get('/', PanelDashboard::class)->name('dashboard');

                // Halaman mandiri yang tersedia di semua panel.
                Route::get('/profil', PanelProfile::class)->name('profile');
                Route::get('/absensi-saya', PanelMyAttendance::class)->name('my-attendance');
                Route::get('/kehadiran', PanelRecordAttendance::class)->name('attendance.record');
                Route::get('/pribadi/{module}', PanelPersonalDataIndex::class)->name('personal.index');
                Route::get('/surat/{type}', PanelLettersIndex::class)->name('letters.index');
                Route::get('/panduan', PanelManualBook::class)->name('manual-book');
                Route::get('/notifikasi', PanelNotificationSettings::class)->name('notification-settings');
                Route::get('/izin', PanelPermissionIndex::class)->name('permissions.index');
                Route::get('/izin/ajukan', PanelPermissionCreate::class)->name('permissions.create');
                Route::get('/dokumen', PanelDocuments::class)->name('documents.index');
                Route::get('/dokumen/{document}/unduh', DocumentDownloadController::class)->name('documents.download');
                Route::get('/pegawai/{employee}/foto', EmployeePhotoController::class)->name('employees.photo');

                if ($panel === 'admin') {
                    Route::get('/data/{module}', PanelAdminCrud::class)->name('crud.index');
                    Route::get('/pengguna', PanelUsersIndex::class)->name('users.index');
                    Route::get('/peran', PanelRolesIndex::class)->name('roles.index');
                    Route::get('/log/{type}', PanelLogsIndex::class)->name('logs.index');
                    Route::get('/cache', PanelCacheManager::class)->name('cache');
                    Route::get('/backup', PanelBackupManager::class)->name('backup');
                    Route::get('/dokumentasi', PanelTechnicalDocumentation::class)->name('documentation');
                }

                if ($panel === 'employee') {
                    Route::get('/staf/{module}', PanelStaffCrud::class)->name('staff.index');
                    Route::get('/log-mesin', PanelMachineLogs::class)->name('machine-logs.index');
                    Route::get('/log-saya', PanelMyActivityLog::class)->name('my-activity.index');
                    Route::get('/simulasi-payroll', PanelPayrollSimulation::class)->name('payroll-simulation');
                    Route::get('/surat-staf/{type}/buat', PanelStaffLetters::class)->name('staff-letters.create');
                    Route::get('/surat-staf/{type}/{letter}/ubah', PanelStaffLetters::class)->name('staff-letters.edit');
                    Route::get('/surat-staf/{type}', PanelStaffLetters::class)->name('staff-letters.index');
                    Route::get('/rekrutmen/lamaran', PanelRecruitmentApplications::class)->name('recruitment.applications.index');
                    Route::get('/rekrutmen/lamaran/tambah', PanelRecruitmentApplicationForm::class)->name('recruitment.applications.create');
                    Route::get('/rekrutmen/lamaran/{application}/edit', PanelRecruitmentApplicationForm::class)->name('recruitment.applications.edit');
                    Route::get('/rekrutmen/lamaran/{application}', PanelRecruitmentApplicationShow::class)->name('recruitment.applications.show');
                    Route::get('/rekrutmen/arsip', PanelRecruitmentArchives::class)->name('recruitment.archives.index');
                    Route::get('/rekrutmen/arsip/{archive}', PanelRecruitmentArchiveShow::class)->withTrashed()->name('recruitment.archives.show');

                    Route::get('/pegawai', PanelEmployeeIndex::class)->name('employees.index');
                    Route::get('/pegawai/tambah', PanelEmployeeForm::class)->name('employees.create');
                    Route::get('/pegawai/template/{format}', [EmployeeUtilityController::class, 'importTemplate'])->name('employees.import-template');
                    Route::get('/pegawai/keluarga/template/{format}', [EmployeeUtilityController::class, 'familyTemplate'])->name('employees.family-template');
                    Route::get('/pegawai/report-pdf', [EmployeeUtilityController::class, 'reportPdf'])->name('employees.report-pdf');
                    Route::get('/pegawai/{employee}/edit', PanelEmployeeForm::class)->name('employees.edit');
                    Route::get('/pegawai/{employee}', PanelEmployeeShow::class)->name('employees.show');
                    Route::get('/absensi', PanelAttendanceIndex::class)->name('attendance.index');
                    Route::get('/payroll', PanelPayrollIndex::class)->name('payroll.index');
                    Route::get('/master/{module}', PanelMasterDataIndex::class)->name('master.index');
                }
            });
    }
});
