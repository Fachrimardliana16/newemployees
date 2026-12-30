# Laporan Audit Komprehensif Aplikasi `employeeapp` & Analisis Baseline `newemployees`

**Tanggal Audit:** 29 Desember 2026  
**Objek Audit Utama:** `d:\DATA\KERJA\PROJECT IT\employeeapp` (SIMPEG PDAM Purbalingga / Perumda Air Minum Tirta Perwira)  
**Target Refactoring:** `d:\DATA\KERJA\PROJECT IT\newemployees`  
**Status Perubahan Kode:** Read-only (tidak ada file kode aplikasi yang diubah)

> **Catatan Transparansi Cakupan Baca:**  
> Hampir seluruh file inti aplikasi telah diaudit langsung. Beberapa file luar-workspace di `employeeapp` tidak dapat dibuka karena kendala izin/sandbox: `.env` (access denied), `.env.example` (tidak ada di root `employeeapp`), serta beberapa file minor yang timeout saat dibaca oleh subagent (`master_employee_basic_salary` resource, 2 widget sekunder `EmployeeBirthdayWidget`/`EmployeeContractWidget`, `DailyAttendanceTrendChart`, `config/auth.php`, `CreateEmployee{Appointment,Mutation,Promotion}.php`, `EmployeeMutation.php`, `pdf/leave_form.blade.php`, dan `reports/employee-{profile,report}.blade.php`). Seluruh temuan dan nomor baris pada laporan ini strictly merujuk pada file yang telah diverifikasi langsung.

---

## 1. Ringkasan Eksekutif & Inventaris Arsitektur

Aplikasi `employeeapp` adalah sistem informasi kepegawaian (SIMPEG) end-to-end berbasis **Laravel 12** & **PHP 8.2/8.3** yang mencakup rekrutmen, data induk pegawai, mutasi/promosi/KGB/pensiun, absensi mesin fingerprint/wajah **ADMS (iClock)**, absensi online GPS + selfie, izin/cuti, surat tugas & SPPD, payroll, layanan mandiri pegawai, portal mobile PWA terpisah, serta panel administrasi sistem.

### 1.1 Perbandingan Skala Arsitektur (`employeeapp` vs `newemployees`)

| Komponen Arsitektur | `employeeapp` (Sumber) | `newemployees` (Baseline Saat Ini) | Keterangan |
|---|---:|---:|---|
| Total Source File (non-vendor/storage/build) | 769 | — | Termasuk file Filament & Mobile |
| Eloquent Models (`app/Models`) | 58 | — | Sama secara domain inti |
| Migrations (`database/migrations`) | 141 | 145 | +7 eksklusif `newemployees`, −3 late-Nov dari `employeeapp` |
| Seeders (`database/seeders`) | 29 | — | Termasuk `RoleSeeder`, `UserSeeder`, `PnsSalarySeeder`, `MasterShsCsvSeeder` |
| Filament Admin Panel | 8 Resources, 4 Pages, 5 Widgets | Dihapus* | *Masih ada sisa registrasi di `bootstrap/providers.php` |
| Filament Employee Panel | 50 Resources, 2 Pages, 12 Widgets | Dihapus* | *Masih di-import `EmployeeResource` di beberapa file |
| Filament User Panel | 9 Resources, 3 Pages | Dihapus* | *Route `/` masih redirect ke `/user` (404) |
| Livewire 3 Panel Components | — | 33 | Menggantikan 3 panel Filament di `/panel/{admin,employee,user}` |
| Panel Support Classes (`app/Support`) | 1 (`NumberToWords`) | 16 | Registry-driven CRUD, `PanelContext`, `PanelMenu`, `PanelBadges`, dll. |
| Panel HTTP Controllers (`Controllers/Panel`) | — | 6 | `SecureFileController`, `PublicStorageController`, `DocumentDownloadController`, dll. |
| Mobile PWA Controllers (`Controllers/Mobile`) | 10 | 10 | Masih ada duplikasi rute `/mobile/*` |
| Console Commands (`app/Console/Commands`) | 6 | 6 | −2 ADMS commands baru, +2 command perbaikan (`simpeg:*`) |
| Services (`app/Services`) | 4 | 7 | +3 baru: `BackupService`, `EmployeeCareerService`, `NotificationService` |
| Queue Jobs (`app/Jobs`) | 2 | 1 | `ProcessEmployeeAccountProvisionJob` belum diport |
| Model Observers (`app/Observers`) | 2 | — | `EmployeeAgreementObserver`, `EmployeePromotionObserver` |
| Authorization Policies (`app/Policies`) | 3 | 3 | Hanya `EmployeePolicy`, `RolePolicy`, `UserPolicy` |
| Feature Test Files (`tests/Feature`) | 1 (default) | 12 | 11 test suite panel/audit/import/GPS baru |

### 1.2 Tech Stack

- **Backend:** PHP `^8.2` (platform `8.3.30`), Laravel Framework `^12.0`, Laravel Sanctum `^4.3`
- **UI Lama (`employeeapp`):** Filament `^3.3`, `dotswan/filament-map-picker` `^1.8`, `rmsramos/activitylog` `^1.0`, plus portal `/mobile` dengan CSS custom (`public/css/mobile-app.css` 1.255 baris) & `public/js/mobile-app.js`
- **UI Baru (`newemployees`):** Livewire 3 + Blade + **Tailwind CSS v4** (`@tailwindcss/vite`), Vite `^7.0.4`, `@fontsource-variable/plus-jakarta-sans` (self-hosted), `leaflet` `^1.9.4`
- **Package Pendukung:** `spatie/laravel-permission` `^6.21`, `spatie/laravel-activitylog` `^4.10`, `spatie/laravel-backup` `^9.3`, `spatie/laravel-medialibrary` `^11.13`, `barryvdh/laravel-dompdf` `^3.1`, `phpoffice/phpspreadsheet` `^5.6`, `joshembling/image-optimizer` `^1.6`, `dedoc/scramble` `^0.13.18`
- **Dev Tools:** `barryvdh/laravel-debugbar`, `laravel/telescope`, `phpunit/phpunit` `^11.5.3`

---

## 2. Peta Alur & Workflow Lengkap (`employeeapp`)

### 2.1 Autentikasi, RBAC & Multi-Panel Routing
- Entry root `/` diarahkan ke `/user`. Login bersama di `/login` (`App\Filament\Pages\Auth\Login`) mendukung email atau username dengan filter `is_active = true`.
- 3 panel Filament:
  - `/admin` (`AdminPanelProvider`, warna Amber) → middleware `check.role:superadmin` → permission `access_admin_panel`
  - `/employee` (`EmployeePanelProvider`, warna Blue) → middleware `check.role:admin` → permission `access_employee_panel`
  - `/user` (`UserPanelProvider`, warna Green) → middleware `check.role:user` → permission `access_user_panel`
- `CheckUserRole` memverifikasi `is_active && is_verified`. Jika user tidak punya akses ke panel target, akan diredirect ke panel pertama yang diizinkan; jika tidak punya satu pun, di-logout.
- `AppServiceProvider` menambahkan `Gate::before` yang memberikan semua ability kepada role `superadmin`.
- Autentikasi API Sanctum tersedia di `routes/api.php`: `POST /api/login`, `POST /api/logout`, `GET /api/me`.
- Portal Mobile PWA terpisah tersedia di `/mobile/*` (auth email+password, tanpa username login, hanya mengizinkan role `user` atau `superadmin`).
- Auth event (`Login`, `Logout`, `Failed`) dicatat oleh `app/Listeners/LogAuthActivity.php` ke Spatie Activitylog (tanpa field `password`).

### 2.2 Rekrutmen → Multi-Stage Interview → Arsip → Hiring / Kontrak
1. **Job Application (`JobApplicationResource`, `JobApplication`):** Auto-generate `application_number` (`APP-YYYYMM-XXXX`), lifecycle status: `submitted` → `reviewed` → `interview_scheduled` → `interviewed` → `accepted` / `rejected` / `withdrawn`.
2. **Penjadwalan Interview (`schedule_interview`):** Mengubah status menjadi `interview_scheduled`, menyimpan JSON jadwal, dan membuat baris `InterviewProcess` tahap 1 (`HR Interview`).
3. **Proses Interview (`InterviewProcessResource`):** Mendukung multi-stage (`HR Interview`, `User Interview`, `Psikotes`, `Medical Check Up`, `Final Interview`). Aksi `update_result` menyinkronkan status `interviewed` + JSON `interview_results` kembali ke `JobApplication`. Tersedia cetak profil pelamar dan cetak hasil interview.
4. **Keputusan (`process_decision`):**
   - Jika `accepted`: membuat snapshot JSON immutable di `JobApplicationArchive::createFromJobApplication()`, membuat kontrak `EmployeeAgreement::createFromJobApplication()` (`PKT-YYYYMM-XXXX`), membuat akun `User` (`@pdampurbalingga.co.id`, role `user`, password hardcoded `'pdam891706'`), dan menjalankan `Employee::updateOrCreate(['email' => ...])`.
   - Jika `rejected`: menyimpan snapshot ke `JobApplicationArchive`.
5. **Arsip (`JobApplicationArchiveResource`):** Read-only snapshot (`application_data`, `interview_data`, keputusan, dan tautan ke kontrak).

### 2.3 Manajemen Pegawai & Import Massal 2-Langkah
- **Auto-generated fields (`Employee::generateAutomaticFields()`, `Employee.php:129-168`):** `retirement` (`date_birth + 56 thn`), `age`, `username` (slug nama depan), `nippam` (`ym` + 5 digit di bawah `Cache::lock`), `pin` (sekuensial mulai `1001` di bawah `Cache::lock`), `next_kgb_date` (`periodic_salary_date_start + 2 thn`), dan `next_promotion_date` (`grade_date_start + 4 thn`).
- **Enkripsi kolom:** 6 kolom di-cast `'encrypted'`: `id_number` (KTP), `familycard_number` (KK), `npwp_number`, `bank_account_number`, `bpjs_tk_number`, `bpjs_kes_number`.
- **Struktur organisasi:** Pilihan radio `bagian_id` / `cabang_id` / `unit_id` dicerminkan ke `departments_id` dan `sub_department_id`.
- **Import Pegawai 2-Langkah:**
  - **Langkah 1 (Preview + Chunked Import):** Mendukung CSV/XLS/XLSX (sheet `Data Import`). Validasi seluruh baris di memori terhadap master data & duplikasi `Employee::withTrashed()`, auto-generate PIN `1..999`, simpan payload preview di Cache 60 menit. Commit dijalankan per chunk 25 baris via `ProcessEmployeeImportJob` (self-chaining, `Activity::withoutLogs`, `DB::transaction`), membuat `EmployeeAppointment` awal (`SK-IMPORT-...`), dan polling progres setiap 5 detik di `ListEmployees`.
  - **Langkah 2 (Provision Akun Opsional):** Dijalankan terpisah via `ProcessEmployeeAccountProvisionJob` per chunk 25 pegawai untuk membuat `User` dan mengisi `employees.account_user_id`.

### 2.4 Operasional Karir & Kontrak (Pola Usulan vs Realisasi)
- **Kontrak / Perjanjian Kerja (`EmployeeAgreementResource`):** Perpanjangan PKWT (`renew_contract`, maks 2 tahun), menonaktifkan kontrak lama. `EmployeeAgreementObserver` otomatis menghitung `agreement_date_end = start + 2 thn` dan menyinkronkan ke `Employee`.
- **Pengangkatan (`EmployeeAppointmentResource`):** Validasi jenjang status (`Magang`/`THL` → `Kontrak` → `Calon Pegawai`/`Pegawai Tetap`). Realisasi (`terapkan_pengangkatan`) memperbarui status kerja, golongan, MKG, `grade_date_start`, `permanent_appointment_date`, dan menonaktifkan kontrak aktif.
- **Mutasi (`EmployeeMutationResource`):** Perpindahan lateral antar departemen/sub-departemen (mengunci jabatan sama). Realisasi (`apply_mutation`) memperbarui `departments_id`, `sub_department_id`, `employee_position_id`.
- **Kenaikan Golongan (`EmployeePromotionResource`):** Khusus pegawai tetap; siklus 4 tahun; upload persyaratan PP Pasal 10 (DPK, laporan kerja, bukti absensi, SK lama, ijazah); dual status (`draft`/`submitted`/`approved`/`rejected` + `is_applied`). Realisasi mereset MKG ke `0` dan memperbarui `basic_salary_id` + `grade_date_start`.
- **Promosi & Demosi Jabatan (`EmployeeCareerMovementResource`):** Perubahan jabatan (`new_position_id != old_position_id`) dengan opsi terapkan langsung atau usulan.
- **KGB (`EmployeePeriodicSalaryIncreaseResource`):** Khusus pegawai tetap; siklus 2 tahun (`currentMkg + 2`), lookup gaji pokok baru dari `MasterEmployeeBasicSalary`.
- **Pensiun / Resign (`EmployeeRetirementResource`):** Pegawai mengajukan mandiri (notice ≥ 30 hari, berita acara handover, aset, dokumen). HR merealisasikan dengan mengubah status pegawai ke `Pensiun`, menonaktifkan BPJS/Dapenma, dan menonaktifkan akun user terkait.

### 2.5 Absensi & ADMS iClock
- **Endpoint ADMS (`routes/web.php:699-701`, CSRF exempt di `bootstrap/app.php:17-19`):**
  - `ANY /iclock/cdata`: Handshake (GET) + upload log `ATTLOG`/`USER` (POST).
  - `GET /iclock/getrequest`: Heartbeat + pengiriman command antrean `C:{id}:{command}` + auto-polling `DATA QUERY INFO` setiap 10 menit.
  - `ANY /iclock/devicecmd`: Feedback eksekusi command + parsing info firmware/DateTime/drift.
- **Scheduler (`routes/console.php`, timezone `Asia/Jakarta`):**
  - `attendance:auto-sync` tiap 30 menit (Sen–Jum 07:00–17:00) dengan circuit breaker 15 menit & global cap 150 command.
  - `attendance:auto-process` tiap jam (Sen–Jum 08:00–18:00, `--chunk=100 --max-records=800`).
  - `attendance:auto-fix-time` harian 00:30 (`REBOOT` jika drift > 60 detik).
  - `attendance:mark-command-timeouts` tiap menit (command `sent` > 2 menit → `failed`).
  - `check-machine-time-sync` tiap 2 jam, `mark-offline-machines` tiap 5 menit.
  - Cleanup bertahap: command > 60 hari (03:10 harian), komunikasi > 14 hari (03:40 harian), raw logs > 1 tahun (tanggal 1, 02:00).
- **Absensi Online GPS + Selfie (4 jalur berbeda di `employeeapp`):**
  1. Active User Panel `RecordAttendance` (3x pembacaan GPS 2 detik, jitter Haversine, kamera selfie cermin WebP ≤ 1024px, `AttendanceService::validateGps` & `checkSpeedAnomaly`).
  2. Mobile PWA `MobileAttendanceController` (1x GPS, JPEG base64, modal wajib laporan harian saat `out`/`ot_out`, tanpa `AttendanceService`).
  3. Dead/Unrouted `MyAttendanceResource` / `CreateMyAttendance`.
  4. Dead/Unrouted `EmployeeAttendanceRecordResource` form (`create_manual` modal tetap aktif di list).
- **Jadwal:** `AttendanceSchedule` (6 hari: `Senin`–`Sabtu`) & `AttendanceSpecialSchedule` (override libur/kerja per pegawai per tanggal).

### 2.6 Izin / Cuti, Surat Tugas & SPPD
- **Izin & Cuti (`EmployeePermissionResource`, `MyPermissionResource`):** Approval **single-step** (`pending` → `approved` / `rejected`). Cetak formulir PDF via `LeaveFormPdfService` (`pdf.leave_form` A4), HR wajib mengunggah `scan_doc` bertanda tangan basah saat menyetujui. Izin disetujui otomatis masuk ke `/attendance-report` dan `/attendance-summary-report`.
- **Surat Tugas (`EmployeeAssignmentLetterResource`) & SPPD (`EmployeeBusinessTravelLetterResource`):**
  - Penomoran via `LetterNumberService`: `{seq:03}/ST/KEPEG/PDAM/{ROMAWI}/{TAHUN}` dan `{seq:03}/SPPD/DIR/PERUMDAMTP/{ROMAWI}/{TAHUN}`.
  - SPPD memetakan `position` + `grade` lewat `MasterStandarHargaSatuan::mapPositionToSpesifikasi()` untuk menentukan uang saku harian (`pocket_money_cost`), dihitung ulang server-side (`accommodation_reserve_cost + sum(pocket_money_cost * days)`).
  - PDF 2 halaman SPPD + Rincian Anggaran memakai `NumberToWords::convert()`.
  - Siklus dokumen: Draft → Cetak PDF → Upload arsip TTD basah (`signed_file_path`) → Muncul di panel pegawai → Pegawai upload bukti kunjungan (`visit_file_path`) → Status otomatis menjadi `selesai` (serta repeater `bukti_realisasi` WebP untuk SPPD).

### 2.7 Payroll Engine
- **Hierarki Gaji Pokok:**
  - Pegawai Tetap / ASN: matriks `MasterEmployeeBasicSalary` (`employee_grade_id` × `employee_service_grade_id` / MKG). CPNS/Calon memakai multiplier `0.80` bila tidak ada formula khusus.
  - Non-Tetap / THL / Magang: `MasterEmployeeNonPermanentSalary` (THL dikalikan `present_days`, Magang bulanan).
- **Hierarki Tunjangan & Potongan (3-tier):**
  1. Level Jabatan (`MasterEmployeePositionBenefit`, `MasterEmployeePositionSalaryCut`)
  2. Level Golongan (`MasterEmployeeGradeBenefit`, `MasterEmployeeGradeSalaryCut`)
  3. Level Individu (`EmployeeBenefit`, `EmployeeSalaryCut` — mendukung cicilan `temporary` dan `permanent`)
- **Formula & Komponen:** `PayrollFormula` (menentukan `formula_components` & `percentage_multiplier`) dan `PayrollComponent` (`income`, `deduction`, `bonus`; metode `fixed`, `percentage`, `formula`).
- **Absen/Terlambat & Pembulatan:** `POT_ABSEN` (formula) dan `POT_LATE` (`default_amount * late_count`), plus `ROUNDING`.
- **Eksekusi:** Generate massal sinkron di `ListEmployeePayrolls.php:16-58` dan pratinjau interaktif di `SimulasiPayroll.php`.

### 2.8 Layanan Mandiri Pegawai, Mobile PWA & Panel Admin
- **Layanan Mandiri (`/user`):** Data Kepegawaian (9 partial riwayat), Record Attendance, Absensi Saya, Izin & Cuti, Laporan Harian, Dokumen (alert kedaluwarsa 30 hari), Keluarga, Pelatihan, Pensiun/Resign, Surat Tugas, SPPD, Buku Panduan.
- **Portal Mobile PWA (`/mobile/*`):** 10 controller terpisah (Dashboard, Attendance + modal daily report, Permissions, Daily Reports, Profile, Documents, Training, Family, Retirement, Auth) + `public/manifest.json`, `public/sw.js` (`portal-pegawai-v6`), `public/offline.html`.
- **Panel Admin (`/admin`):** Users, Roles (auto-scan file `app/Filament/*/Resources`), Activity Logs, System Error Logs (`laravel.log`), Cache Manager, Backup Manager (pure-PHP ZIP), Attendance Schedules, Office Locations (MapPicker), Payroll Formulas & Components, Technical Documentation.

---

## 3. Audit Kelebihan (`employeeapp`)

1. **Mitigasi Deadlock & Circuit Breaker ADMS:** `MarkAttendanceCommandTimeouts.php:35-109` dan `AdmsController.php:130-162` menerapkan retry deadlock (`SQLSTATE 40001` / error `1213`) dengan backoff linear; `AutoSyncAttendanceMachines.php:40-89` memakai jeda otomatis 15 menit saat semua mesin offline dan batas backlog global.
2. **Optimasi Shared Hosting pada ADMS:** Heartbeat di-throttle minimal 30 detik (`AdmsController.php:167-184`), log komunikasi sukses di-sampling 1 dari 20 request (`AdmsController.php:121-125`), parsing `ATTLOG` memakai cache nama pegawai per batch 200 baris, dan seluruh cleanup berjalan per chunk dengan `withoutOverlapping()`.
3. **Distributed Lock untuk Penomoran Pegawai:** `Employee::generateNippam()` dan `Employee::generatePin()` (`Employee.php:176-222`) menggunakan `Cache::lock(...)->block(5, ...)` untuk mencegah tabrakan konkuren.
4. **Optimasi Pembacaan Daftar Pegawai:** `EmployeeResource::getLookupData()` (`EmployeeResource.php:57-83`) mengganti 9 eager-load relation dengan cache map 1 jam + memoization statis; `Employee::resolveDataCompleteness()` (`Employee.php:510-548`) men-cache hasil dekripsi kelengkapan data per instance (`$_computedCache`).
5. **Arsitektur Import Pegawai Asinkron:** Pemisahan validasi preview, commit per chunk 25 baris via queue job, dan provisioning akun terpisah mencegah timeout HTTP pada import massal.
6. **Kalkulasi Ulang SPPD Server-Side:** `Create/EditEmployeeBusinessTravelLetter` menjalankan `recalculateFormData()` di server sehingga mencegah manipulasi biaya uang saku dari sisi klien.
7. **Pre-Aggregation pada `/attendance-summary-report`:** `routes/web.php:340-414` menarik log mesin, izin disetujui, dan jadwal khusus dalam query `toBase()` massal sebelum loop `employees × days` (bebas N+1).
8. **Arsip Rekrutmen Immutable:** `JobApplicationArchive` menyimpan snapshot JSON lengkap saat keputusan akhir sehingga riwayat tidak berubah ketika data master diedit.
9. **Audit Autentikasi:** `LogAuthActivity` mencatat `Login`, `Logout`, dan `Failed` lengkap dengan IP & User-Agent tanpa menyimpan password.
10. **Dashboard Widget Ter-cache & Lazy:** Widget utama memakai `$isLazy = true` dan `Cache::remember()` (5 menit–1 jam).
11. **Migrasi Index Defensif:** `2026_11_24_100000_...php:14-63` memeriksa `information_schema.statistics` sebelum menambah/menghapus index sehingga idempotent.

---

## 4. Audit Kelemahan, Bug Fungsional & Integritas Data

### 4.1 Critical

| ID | Lokasi (`employeeapp`) | Deskripsi Bug / Risiko Data | Dampak |
|---|---|---|---|
| **BUG-C01** | `EmployeeRetirementResource.php:319-321`, `CreateEmployeeRetirement.php:62-64` | Realisasi pensiun menjalankan `User::where('id', $employee->users_id)->update(['is_active' => false])`. Kolom `users_id` adalah **creator/admin HR**, bukan akun login pegawai (`account_user_id`). | **Admin HR terkunci keluar**, sedangkan akun pegawai pensiun tetap aktif. |
| **BUG-C02** | `app/Models/Employee.php:230-258` | `scopeForAccountUser()` fallback ke `whereNull('account_user_id')->where('users_id', $userId)`, lalu `resolveForUser()` menempelkan `orWhere('email' / 'office_email' / 'username')` tanpa urutan prioritas (`->first()`). | Admin HR yang membuat data pegawai tanpa `account_user_id` dapat terikat ke pegawai acak di `/user` & API. |
| **BUG-C03** | `app/Observers/EmployeePromotionObserver.php:14-18, 36-54`; `EmployeePromotionResource.php:518` | Observer `created()` langsung mengubah `basic_salary_id` & `grade_date_start` meski status masih `draft`/`is_applied = false`. Selain itu, observer mengupdate `grade_date_end => $employeePromotion->promotion_date` (sama dengan `grade_date_start`). Aksi `terapkan_kenaikan` tidak memverifikasi `status === 'approved'`. | Usulan/draft kenaikan golongan langsung merusak data gaji & tanggal golongan aktif pegawai. |
| **BUG-C04** | `app/Observers/EmployeeAgreementObserver.php:35-37, 51, 73-74`; `EmployeeAgreementResource.php:493-524` | Mencocokkan pegawai berdasarkan **`name`**, menimpa `agreement_date_end = start + 2 thn`, mereset `entry_date` & `leave_balance => 12`. Pada `renew_contract`, kontrak baru dibuat dulu lalu kontrak lama di-update `is_active = false`, sehingga observer menimpa data pegawai **kembali ke kontrak lama yang kedaluwarsa**. | Salah target pegawai, kuota cuti ter-reset, tanggal kontrak kembali kedaluwarsa, & kolom non-fillable `contract_duration` diabaikan. |
| **BUG-C05** | `app/Models/MasterStandarHargaSatuan.php:76-82`; `EmployeeBusinessTravelLetterResource.php:252-256` | `str_contains($name, 'bagian')` dicek sebelum `'sub bagian'`. Karena `'kepala sub bagian'` mengandung `'bagian'`, **Kasubag selalu masuk tier Kepala Bagian** (uang saku lebih tinggi). Kategori SHS hardcoded Bahasa Indonesia juga tidak cocok dengan `getCategoryOptions()`. | **Kelebihan bayar (overpayment) SPPD** untuk seluruh Kasubag. |
| **BUG-C06** | `app/Services/AttendanceService.php:232` | `max(1, now()->diffInSeconds($last->attendance_time))` di Carbon 3 menghasilkan nilai **negatif** untuk waktu lampau, sehingga `max(1, negatif)` selalu bernilai **`1` detik**. | Perpindahan > 139m dalam 24 jam selalu dianggap kecepatan > 500 km/jam dan **absensi ditolak**. |
| **BUG-C07** | `MobileAttendanceController.php:174`; `AttendanceService.php:377-379` | Query `AttendanceSchedule::where('day', now()->format('l'))` memakai nama hari Bahasa Inggris (`Monday`), padahal database di-seed Bahasa Indonesia (`Senin`–`Sabtu`). | Jadwal selalu `null` di Mobile PWA (validasi jam & telat mati total) dan statistik bulanan fallback ke hardcoded `'07:30:59'`. |
| **BUG-C08** | `app/Filament/Employee/Resources/EmployeeSalaryResource.php:37-92` | Mereferensikan kolom yang tidak ada di `EmployeeSalary` (`employees_id`, `current_basic_salary`, `salary_effective_date`, `previous_basic_salary`, dll.) dan relasi `employee.employee_name`. | Resource gaji crash saat create/edit/list. |
| **BUG-C09** | `app/Models/PayrollFormula.php:51-71` | `scopeForEmployee()` membandingkan `applies_to_value` dengan kolom fiktif `$employee->master_employee_grade_id` (aslinya `basic_salary_id`, sedangkan form menyimpan **nama** golongan) dan `$employee->jabatan` (aslinya relasi `position->name`). | Formula berbasis golongan & jabatan **tidak pernah cocok**. |
| **BUG-C10** | `PayrollComponentResource.php:67-71, 149`; `PayrollService.php:247-259, 369-381, 515` | Form menyimpan `percentage_base`, `percentage_gross`, `custom_formula`, tetapi `PayrollService` hanya membaca `fixed`, `percentage`, `formula`. `PayrollService::evaluateFormula()` memanggil `$employee->grade?->base_salary` (properti tidak ada). `PayrollComponentResource` badge warna mengecek `'allowance'` bukan `'income'`. | Komponen persentase/formula diam-diam bernilai **Rp 0**. |
| **BUG-C11** | `app/Services/PayrollService.php:158-167` | `calculateRounding()` hanya memeriksa `if ($net % 10 != 0) return 50;` — menambahkan flat Rp 50 alih-alih membulatkan ke kelipatan 50/100 terdekat (dan `%` pada float membuang desimal). | Perhitungan gaji bersih tidak tepat / tidak konsisten. |
| **BUG-C12** | `app/Jobs/ProcessEmployeeAccountProvisionJob.php:89-97` | Membuat `User` dengan password acak `Str::password(12)` tanpa email/reset link dan **tanpa assign role/permission Spatie**. | Akun hasil provision import tidak bisa login ke panel mana pun (`CheckUserRole` me-logout). |
| **BUG-C13** | `JobApplicationResource.php:658-705` | `process_decision` memicu `EmployeeAgreementObserver` membuat `Employee` dengan `users_id = HR admin`, lalu `updateOrCreate` menimpa `users_id = $user->id` — tetapi `account_user_id` dan `employee_agreement.employees_id` tetap `null`, tanpa `DB::transaction()`. | Duplikasi pegawai & kegagalan deaktivasi kontrak saat pengangkatan (`EmployeeAppointmentResource.php:380`). |

### 4.2 High

- **BUG-H01 — Fragmentasi `state` & `attendance_status` Absensi:** Web/ADMS menyimpan `check_in`/`check_out` dan `early_out`, sedangkan Mobile PWA (`MobileAttendanceController.php:37, 74`) dan bypass manual (`ListEmployeeAttendanceRecords.php:80, 103`) menyimpan `in`/`out` dan `early`. Akibatnya: `TodayAttendanceChart`, `DailyAttendanceTrendChart`, `MobileDashboardController`, filter `EmployeeAttendanceRecordResource`, badge `MyAttendanceResource`, dan cek duplikat di `RecordAttendance` saling tidak melihat data (memungkinkan **double check-in** lewat Web + Mobile di hari yang sama).
- **BUG-H02 — `AutoProcessAttendanceLogs` & `AdmsController` Hardcode `'on_time'` + Tanpa Cursor + Lewati Sabtu:** `AutoProcessAttendanceLogs.php:123-131` dan `AdmsController.php:668` selalu mengisi `'attendance_status' => 'on_time'`. `AutoProcessAttendanceLogs` tidak memiliki cursor/`processed_at`; jika log harian > 800, setiap jam memproses **800 baris yang sama** dan baris 801+ terlewat permanen. Scheduler (`routes/console.php:15-29`) memakai `->weekdays()`, padahal jadwal mencakup hari Sabtu.
- **BUG-H03 — Pegawai Pengikut Rusak di Surat Tugas PDF & Panel Pegawai:** Admin menyimpan pengikut ke `additional_employees_detail`, namun `pdf/assignment-letter.blade.php:189-192` dan panel User (`EmployeeAssignmentLetterResource.php:35,53`, `EmployeeBusinessTravelLetterResource.php:35,53`) membaca `additional_employee_ids` yang tidak pernah disinkronkan.
- **BUG-H04 — `view_pdf` Surat Tugas Selalu Gagal (Mismatch Disk):** PDF disimpan di `storage/app/private/` (`EmployeeAssignmentLetterResource.php:448`), namun tombol `view_pdf` (`line 418`) mengecek `storage/app/public/`.
- **BUG-H05 — Mutasi & Promosi Jabatan Tidak Memperbarui `bagian_id`/`cabang_id`/`unit_id`:** `EmployeeMutationResource.php:414-418`, `EmployeeCareerMovementResource.php:322-326`, dan `CreateEmployeeCareerMovement.php:42-46` hanya mengubah `departments_id`/`sub_department_id`, sehingga daftar pegawai tetap menampilkan unit lama.
- **BUG-H06 — Generator Nomor Non-Atomik:** `LetterNumberService.php:20,35`, `JobApplication.php:151-155`, `EmployeeAgreement.php:237-240` memakai `count() + 1` tanpa lock/transaksi; form Surat Tugas & SPPD mengisi `registration_number` di `default()` saat form dibuka sehingga rawan duplikat saat dibuka bersamaan. `Employee::generateNippam()` lupa `withTrashed()`.
- **BUG-H07 — SQL 500 pada Kolom Virtual Sortable/Searchable:** `EmployeeResource.php:739,777` (`unit_kerja`, `basic_salary_amount`), `JobApplicationArchiveResource.php:113-118` (`snapshot_name`, `snapshot_position`), `EmployeePromotionResource.php:346` (`salary_increase`), `EmployeeAgreementResource.php:309` (`education_grade`). Selain itu `EmployeeResource.php:701` (`id_number->searchable()`) mencari `LIKE` pada ciphertext terenkripsi.
- **BUG-H08 — Bug Resource & Model PHP 8:**
  - `PerformanceAppraisalResource.php:46,53,67,101`: `criteria_scores` (array) pakai `TextInput`, relasi `approved_by_user` tidak ada (`approver()`), `calculateGrade()` tidak pernah dipanggil.
  - `EmployeeFamilyResource.php:144`: `str_repeat('*', strlen($state) - 6)` crash `ValueError` jika NIK < 6 karakter.
  - `User\EmployeeRetirementResource.php:115`: `handover_document` `multiple()` tanpa cast `'array'` di model.
  - `AttendanceSpecialScheduleResource.php:85-89`: `match ($state)` tanpa branch `default`.
- **BUG-H09 — Tidak Ada `DB::transaction()` pada Aksi Realisasi Multi-Tabel:** Pengangkatan, Mutasi, Kenaikan Golongan, Promosi/Demosi, KGB, Pensiun, Perpanjangan Kontrak, dan Hiring mengeksekusi serangkaian `.update()`/`.create()` tanpa transaksi.
- **BUG-H10 — Console Command Rusak:** `SimulateMachineLog.php:53` menembak `/api/iclock/cdata` yang sudah pindah ke `/iclock/cdata`; `AutoFixMachineTime.php:32-74` memakai `$this->confirm()` interaktif di dalam cron harian, mengirim `REBOOT` ke mesin offline, dan mengabaikan `auto_sync_time = false`; `MarkAttendanceCommandTimeouts.php:58` hardcode pesan `"dalam 2 menit"`.
- **BUG-H11 — `/attendance-summary-report` & `getMonthlyStatsForEmployee()` Tidak Akurat:** Summary report (`routes/web.php:457-478`) menganggap pegawai **Alpa** jika lupa check-out dan hanya membaca `AttendanceMachineLog` (mengabaikan absensi online). `AttendanceService::getMonthlyStatsForEmployee()` mengabaikan absensi online, salah hitung durasi izin lintas bulan, dan meng-hardcode libur Minggu saja.
- **BUG-H12 — `AttendanceService::getAllowedStates()` Izinkan Absen di Hari Libur Khusus:** Saat `is_working = false`, `$schedule` null → `$states` kosong → jatuh ke fallback `check_in`/`check_out` (`AttendanceService.php:54-93`).

### 4.3 Medium

- **BUG-M01:** `record-attendance.blade.php:297` menampilkan `$record->distance_meters` yang selalu `null` (disimpan ke `distance_from_office`).
- **BUG-M02:** Aksi deteksi/tandai duplikat di `AttendanceMachineLogResource.php:196-206, 403-417` hanya mengubah properti memori sementara lalu menampilkan toast sukses (no-op).
- **BUG-M03:** Kuota cuti (`remaining_leave_balance`) tidak divalidasi saat pengajuan izin; validasi overlap absen di `MyPermissionResource` dan memakai `$get('../id')` yang salah di edit `EmployeePermissionResource.php:100`.
- **BUG-M04:** `EmployeeBusinessTravelLetter.php:93-95` menghapus file `bukti_realisasi` fisik saat event `deleting` (terjadi juga saat **soft-delete**, merusak fitur restore).
- **BUG-M05:** `Employee::generateAutomaticFields()` menimpa `next_kgb_date` & `next_promotion_date` setiap kali record di-update.
- **BUG-M06:** `EmployeeAgreement` & `JobApplication` berelasi dengan `Employee` lewat `email` (bukan FK); `MyDailyReportResource` & `User\EmployeeRetirementResource` lookup by personal `email` bukan `account_user_id`.
- **BUG-M07:** Duplikasi trait 100% identik (`HasUserCreator.php` & `HasUserTracking.php`); 3 definisi berbeda untuk "Data Tidak Lengkap" (16 vs 10 vs 7 field); 3 taksonomi berbeda untuk `EmployeeDocument`; `UserSeeder.php:32-46` memindai folder `app/Filament/`.
- **BUG-M08:** Bug Minor Admin/Payroll: `UserStatsWidget.php:18-20` mengecek `email_verified_at` bukan `is_verified`; `EmployeePeriodicSalaryIncrease::approver()` merujuk `approved_by` bukan `applied_by`; `MasterEmployeeBasicSalary::amount` & `MasterEmployeeNonPermanentSalary::amount` cast `float` bukan `decimal:2`; `MasterEmployeeNonPermanentSalary` import `LogsActivityTrait` tapi lupa `use`; `NumberToWords::convert(0)` mengembalikan string kosong; `Employee.php:90,93` duplikat key `'grade_date_start'`.
- **BUG-M09:** Bug Mobile PWA: `mobile/profile/index.blade.php:123,127` memanggil relasi fiktif `masterRank` & `masterDepartment`; `mobile/permissions/index.blade.php:19,23` menghitung ringkasan hanya dari 15 item halaman aktif; `pull-to-refresh` me-reload halaman saat scroll modal; `sw.js` memakai scope `/mobile/` (tidak mencakup URL `/mobile` tanpa trailing slash) & cache-key mismatch (`?v=2.7`); Background Sync (`syncPendingAttendance`) belum ada writer IndexedDB dan menghapus antrean meski HTTP 419/500.
- **BUG-M10:** `RecordAttendance.php:236-240` mengirim float ke `imagescale()` & tidak membebaskan resource GD; `RecordAttendance.php:121` hanya mengecek `empty(latitude)` tanpa `longitude`.
- **BUG-M11:** `EmployeeResource.php:3347` melepas `SoftDeletingScope` tanpa memasang `TrashedFilter`; `EmployeeAgreementResource.php:85-87` memanggil `where('like')` pada Eloquent Collection (selalu 0); `EmployeeBusinessTravelLetterResource.php:339` salah scope `$get`/`$set` di dalam Repeater; `EmployeeRetirementResource.php:274` pakai `whereMonth` tanpa `whereYear`.

---

## 5. Audit Keamanan (Security)

### 5.1 Critical

1. **SEC-C01 — Unauthenticated Arbitrary File Read & Path Traversal (`/image-view/{path}`)**  
   `routes/web.php:22-38` — Route publik tanpa middleware `auth` dengan wildcard `.*` dan fallback langsung ke `storage_path('app/' . $path)` tanpa canonicalization (`realpath`) maupun whitelist ekstensi. Berpotensi membocorkan `.env`, log aplikasi, dokumen privat (`storage/app/private`), dan seluruh foto pegawai/absensi.
2. **SEC-C02 — Arbitrary File Download & Deletion (Path Traversal) di `ManageBackup`**  
   `app/Filament/Admin/Pages/ManageBackup.php:312-326` — Action Livewire publik `downloadBackup($path)` dan `deleteBackup($path)` meneruskan parameter `$path` mentah ke `Storage::disk('local')->download($path)` / `delete($path)` tanpa validasi `basename()` maupun whitelist direktori `employeeapp/`.
3. **SEC-C03 — Full Backup Mengemas `.env` (`APP_KEY` & Kredensial DB) dalam ZIP Tak Terenkripsi**  
   `app/Filament/Admin/Pages/ManageBackup.php:267-295`, `config/backup.php:29-33, 165-177` — Backup penuh hanya mengecualikan `['vendor', 'node_modules', '.git', 'backup-temp']` sehingga `.env` tersimpan satu paket dengan SQL dump tanpa enkripsi. Karena `APP_KEY` ikut bocor, enkripsi kolom PII pada database menjadi tidak berguna.
4. **SEC-C04 — Plaintext PII & Password Hash Tercatat di `activity_log`**  
   `app/Traits/LogsActivityTrait.php:10-17` — Konfigurasi `->logAll()` tanpa `logExcept()`. Mengubah `Employee` memicu dekripsi otomatis Laravel cast `'encrypted'` sehingga **NIK, KK, NPWP, nomor rekening, dan BPJS** tersimpan plaintext di tabel `activity_log.properties`, beserta hash `password` & `remember_token` milik `User`.
5. **SEC-C05 — Stored XSS di Activity Log Viewer & Tabel Filament**  
   `app/Filament/Admin/Resources/ActivityLogResource.php:95-149` — Menggabungkan key/value/JSON `activity_log` ke HTML mentah (`->html()`) tanpa `e()`. Input user (mis. nama pelamar, catatan harian, alasan izin) dapat mengeksekusi JS di sesi admin (risiko session hijacking). Pola serupa ditemukan pada `->html()` / `HtmlString` di `EmployeeResource`, `JobApplicationResource`, `EmployeeAppointmentResource`, `EmployeeMutationResource`, `EmployeePromotionResource`, `EmployeeCareerMovementResource`, `EmployeePeriodicSalaryIncreaseResource`, `EmployeeRetirementResource`, `EmployeeAssignmentLetterResource`, `EmployeeBusinessTravelLetterResource`, dan `EmployeeAttendanceRecordResource.php:176-178`.
6. **SEC-C06 — Broken Access Control / IDOR pada Semua Route Cetak & Laporan + `User\EmployeeDocumentResource`**  
   `routes/web.php:85-696` — Seluruh endpoint cetak/laporan (`/employees/{record}/print`, `/job-applications/{record}/print*`, `/attendance-records/{record}/print`, `/attendance-report`, `/attendance-summary-report`, `/daily-reports-report`, `/attendance-logs-report-pdf`, `/career-*-report`, `/kgb-schedule-report`, `/promotion-schedule-report`, `/contract-schedule-report`) hanya dilindungi `middleware(['auth'])`. Pegawai biasa dapat mengakses data seluruh perusahaan. Selain itu, `User\EmployeeDocumentResource.php:123` hanya memfilter `table()->modifyQueryUsing()` tanpa `getEloquentQuery()`, membuka IDOR horizontal ke dokumen KTP/KK rekan kerja.
7. **SEC-C07 — Code Execution Risk via `eval()` di `PayrollService`**  
   `app/Services/PayrollService.php:524` — Menggunakan `eval("return $formula;");` dengan input `payroll_components.formula` yang tidak divalidasi di `PayrollComponentResource.php:100-106`. Meski di-strip regex `[^0-9\+\-\*\/\.\(\)]`, penggunaan `eval()` tetap merupakan anti-pattern kritis (risiko syntax error/DoS/bypass bila regex berubah di masa depan) dan wajib diganti safe arithmetic expression parser.
8. **SEC-C08 — Hardcoded Password Default di Source Code**  
   `app/Filament/Employee/Resources/JobApplicationResource.php:675` dan `database/seeders/UserSeeder.php:100,130` menggunakan password statis `'pdam891706'` untuk semua akun superadmin, admin, dan pegawai baru hasil rekrutmen tanpa paksa ganti password saat login pertama.

### 5.2 High

- **SEC-H01 — Endpoint `/api/attendance/*` Tanpa Autentikasi:** `routes/web.php:80-83` (`upload-photo` & `validate-location`). Tamu dapat mengunggah file 5MB berulang ke `public` disk (ekstensi dipaksa `.jpg` tanpa cek MIME sebenarnya, error message bocor) dan mengenumerasi geofence kantor.
- **SEC-H02 — Endpoint ADMS `/iclock/*` Tanpa Autentikasi, Rate Limit, maupun IP Allowlist:** `routes/web.php:699-701` + `AdmsController.php:196-214, 255-269` melakukan **auto-register** untuk `SN` sembarang dan menerima `ATTLOG` palsu maupun pembajakan command antrean.
- **SEC-H03 — Minimnya Authorization Policy & `canAccess()`:** Hanya 3 policy (`Employee`, `Role`, `User`). Tidak ada policy untuk payroll, surat, izin, dokumen, jadwal, lokasi kantor, maupun log. Halaman `ManageBackup`, `ManageCache`, `TechnicalDocumentation`, dan `SystemLogResource` tidak memiliki `canAccess()`. `User::canAccessPanel()` (`User.php:27-44`) mengabaikan `$panel->getId()`.
- **SEC-H04 — Eskalasi Role & Kebijakan Password Lemah:** `UserResource.php:66-79` mengizinkan pemberian role `superadmin` oleh non-superadmin dan tidak menerapkan `Password::min(8)` / konfirmasi. `Gate::before` di `AppServiceProvider.php:34-36` mem-bypass proteksi `RolePolicy::delete()` sehingga role `superadmin` bisa terhapus.
- **SEC-H05 — PII Belum Terenkripsi & Dokumen Rahasia di Disk Publik:** `JobApplication.id_number`, `EmployeeFamily.family_id_number`, `rek_dplk_pribadi`, `rek_dplk_bersama`, `dapenma_number` belum terenkripsi. Scan KTP/KK/NPWP/SK/kontrak/medical disimpan di disk `public`. Form `User\EmployeeRetirementResource.php:106` meminta pegawai menulis `"password sistem"` ke kolom plaintext `handover_notes`.
- **SEC-H06 — Bypass Anti-Fake GPS & Bypass Foto Selfie:** Telemetry GPS (`gps_accuracy`, `gps_jitter`) sepenuhnya dari klien; `AttendanceService::validateGps()` **fail-open** (`valid => true`) bila tidak ada kantor aktif; Mobile PWA tidak menjalankan `AttendanceService`; validasi `'picture' => 'required|string'` dapat dibypass dengan string non-`data:image` sehingga foto tersimpan `null`.
- **SEC-H07 — Hidden Field Tampering (Ownership Injection):** `User\EmployeeFamilyResource.php:95` & `User\EmployeeTrainingResource.php:66` menerima `employees_id` / `employee_id` dari input `Hidden` klien (dan keduanya ada di `$fillable`).
- **SEC-H08 — Unrestricted File Uploads & Unvalidated Base64 Decode:** Aksi realisasi `EmployeeAppointmentResource.php:349-353` & `EmployeeRetirementResource.php:305-308` tidak memiliki `acceptedFileTypes()` maupun `maxSize()` di disk `public`. Decode base64 selfie tidak membatasi ukuran sebelum `imagecreatefromstring()` (risiko OOM / decompression bomb).
- **SEC-H09 — Brute Force & Bypass Akun Nonaktif di API/Mobile Login:** `POST /api/login` (`AuthController.php:17-36`) dan `POST /mobile/login` (`MobileAuthController`) tidak memiliki `throttle`, tidak mengecek `is_active` / `is_verified`, dan token Sanctum tidak memiliki masa kedaluwarsa.

### 5.3 Medium

- **SEC-M01 — Kebocoran Cache Foto PII di Service Worker:** `public/sw.js` aturan Cache-First regex `/\.(jpg|png|...)$/` menyimpan semua gambar terautentikasi (`/image-view/*.jpg`) ke Cache Storage selamanya lintas sesi/logout.
- **SEC-M02 — Formula Injection (CSV/Excel):** `EmployeeResource.php:1957-2004` dan `AttendanceMachineLogResource.php:304-312, 476-483` tidak menetralisir awalan `=`, `+`, `-`, `@`.
- **SEC-M03 — Hardening Session/Cookie & Dev Tools:** `config/session.php` default `encrypt => false`, `secure => null`; `config/telescope.php` default `enabled => true` (termitigasi oleh cek `environment('local')` di `AppServiceProvider`, tapi fatal bila `APP_ENV=local` terbawa ke produksi); Scramble `/docs/api` terbuka di `local`; `config/backup.php:205` masih memakai email placeholder `'your@example.com'`.
- **SEC-M04 — Client-Side XSS:** `Toast.show()` di `public/js/mobile-app.js:41` memakai `innerHTML`; aksi cetak memakai `$livewire->js("window.open('{$url}')")` tanpa `Js::from()`.
- **SEC-M05 — Celah Audit Trail:** Import massal pegawai berjalan di `Activity::withoutLogs` tanpa satu pun log ringkasan; `PerformanceAppraisal` tidak memakai `LogsActivityTrait`; mass query `User::where(...)->update()` mem-bypass event model.

---

## 6. Audit Performa & Skalabilitas

1. **PERF-01 (Critical) — Recursive Backup Bomb & Timeout di `ManageBackup`:** `runFullBackup()` tidak mengecualikan `storage/app/private/employeeapp` sehingga setiap backup mengemas seluruh backup sebelumnya secara eksponensial. Berjalan sinkron di HTTP request (rentan 504 timeout), membuka ribuan file descriptor (`ulimit -n` crash), SQL dump `is_numeric()` **menghilangkan nol depan NIPPAM/PIN**, `getBackups()` memindai isi semua ZIP pada setiap render halaman, dan sorting berdasarkan string `d/m/Y` (salah urutan).
2. **PERF-02 (High) — `ListSystemLogs` I/O & Memory Exhaustion:** Membaca `laravel.log` mundur byte-demi-byte (`fseek` + `fgetc`), memuat seluruh tail ke RAM + regex lookahead `/s` (risiko `pcre.backtrack_limit` / OOM), tanpa pagination nyata, dan hanya membaca channel `single`.
3. **PERF-03 (High) — N+1 Queries Parah:**
   - `EmployeePermissionResource` & `MyPermissionResource`: ~125+ query per 25 baris (lazy relation + `remaining_leave_balance` SQL + `accumulated_days` hydrating model per baris).
   - `EmployeeResource` bulk export (`line 1933`): memanggil `$record->load(11 relations)` **di dalam `foreach`** → 5.500 query untuk 500 pegawai.
   - `AttendanceMachineLogResource` (`auto_process_today` & `bulk_process`): 3N+1 query per baris sinkron.
   - `ActivityLogTableWidget`, `JobApplicationListWidget`, `EmployeePeriodicSalaryIncreaseResource:222` (`oldSalaryGrade->basic_salary`), `AutoSyncAttendanceMachines`, `AutoFixMachineTime`.
   - `EmployeeAttendanceRecordResource:304-312` (`sync_names`): N query `UPDATE` satu-per-satu.
   - `record-attendance.blade.php`: 4x `$wire.$set()` terpisah + 2 raw query Eloquent langsung di dalam Blade pada setiap render.
   - `EmployeeBusinessTravelLetterResource:173-185`: query `Employee` ganda per pengikut.
4. **PERF-04 (High) — Query Non-Sargable Mematikan Index B-Tree:** Penggunaan `whereDate()` / `whereYear()` / `whereMonth()` / `TRIM()` di `AutoProcessAttendanceLogs`, `AttendanceMachineLogResource`, `EmployeeAttendanceRecordResource`, `MyAttendanceResource`, `RecordAttendance`, `AttendanceStatsWidget`, `AttendanceService`, `Employee::scopeDueFor*`, `EmployeeAgreement::scopeDueToExpireInYear`, `ActivityLogStatsWidget`, `EmployeeStats`, dan `LetterNumberService`.
5. **PERF-05 (High) — Index Komposit Penting yang Hilang:**
   - `employee_attendance_records`: `(pin, attendance_time, state)` (juga mencegah race-condition duplikat `updateOrCreate`) dan `(pin, source, attendance_time)`.
   - `attendance_machine_commands`: `(status, sent_at)` dan `(status, completed_at)` (index yang ada diawali `attendance_machine_id`).
   - `attendance_machine_communications`: `created_at` (untuk cleanup) dan `(attendance_machine_id, created_at)` (untuk modal).
   - `attendance_machines`: `(last_heard_at, status)`.
6. **PERF-06 (High) — Beban Memori Tak Terbatas & Export Sinkron:**
   - `DataKepegawaian` (User panel) memuat seluruh riwayat absensi/log/laporan/surat sepanjang masa kerja padahal UI hanya menampilkan 15 terbaru.
   - Import pegawai memuat & mendekripsi seluruh `Employee::withTrashed()` ke RAM saat upload.
   - Semua export DomPDF & PhpSpreadsheet berjalan sinkron tanpa batas rentang tanggal (`/attendance-report`, `/attendance-logs-report-pdf`, dll.).
   - `ListEmployeePayrolls` menghitung gaji seluruh pegawai secara sinkron dan menelan error (`catch (\Exception $e) {}`).
7. **PERF-07 (Medium) — Cache Stale, Bloat Log & Polling:**
   - 8+ cache key tidak di-invalidate saat data master berubah (`employee_list_lookups`, `master_basic_salary_lookup`, `employee_tabs_data`, `employee_stats_overview`, `nav_badge_*`).
   - `AttendanceMachine` & `AttendanceMachineCommand` memakai `LogsActivityTrait` sehingga membengkakkan tabel `activity_log` oleh proses otomatis.
   - `AttendanceMachineResource` melakukan `->poll('30s')` per tab terbuka.
   - `JobApplicationResource.php:66` memasang `->live()` pada `id_number` hanya untuk penghitung karakter `strlen()` (round-trip server tiap ketikan).
   - `RoleResource` memanggil `glob()` ke 3 direktori setiap form render.
   - `AttendanceStatsWidget:46-48` menghitung `$overtimeCount` lalu membuangnya.

---

## 7. Analisis Baseline `newemployees` (Kelebihan, Blocker & Drift dari `employeeapp`)

Git history `newemployees` saat ini memiliki 1 commit: `7971b30 Initial import from employeeapp (excluding Filament paths)`.

### 7.1 Peningkatan yang Sudah Ada di `newemployees`
- **3-Panel Livewire 3 + Blade (`/panel/{admin,employee,user}`)** dengan **33 komponen Livewire**, 16 class `app/Support/*`, 6 controller `Controllers/Panel/*`, tema awal biru-putih (`brand-*`), font lokal **Plus Jakarta Sans Variable**, dan **Leaflet 1.9.4** (menggantikan map picker Filament).
- **Komponen UI responsif awal:** collapsible sidebar tersimpan di `localStorage`, bottom navigation bar khusus panel `user` (`env(safe-area-inset-bottom)`), `.panel-table` auto-stack menjadi kartu di `<768px`, `search-select`, `filter`, `status-badge`.
- **3 Service Baru:** `BackupService`, `EmployeeCareerService`, `NotificationService` (notifikasi database per kategori dengan lonceng & preferensi user).
- **7 Migrasi Keamanan/Notifikasi Eksklusif:** `notification_settings` di `users`, `grant_user_panel_to_admin_role`, `extend_employee_permission_workflow` (`signed_form_path`), enkripsi `family_id_number` + perluasan kolom, permission khusus `import/export/report_employee_data`, dan enkripsi `rek_dplk_pribadi`/`rek_dplk_bersama`/`dapenma_number`.
- **Hardening Keamanan yang Sudah Diterapkan:** `SecureFileController` (signed + auth + anti path traversal + whitelist ekstensi), `PublicStorageController` (auth), upload ke disk `local`, `UploadLimiter`, `UserDeletionGuard` + proteksi detach last-superadmin, cek otorisasi di route laporan/cetak, anti-self-approval izin, login rate limiter di `Panel\Auth\Login`, `AttendanceSchedule::forDay()` dwibahasa, serta **11 test suite Feature baru**.

### 7.2 Empat Blocker Kritis (Aplikasi `newemployees` Belum Bisa Boot / Jalan Penuh)
1. **BOOT-CRASH di `bootstrap/providers.php:5-7`:** Masih mendaftarkan `AdminPanelProvider`, `EmployeePanelProvider`, dan `UserPanelProvider` yang sudah dihapus → fatal error `Class not found` saat boot.
2. **Root Redirect Rusak (`routes/web.php:82`):** `Route::redirect('/', '/user')` mengarah ke panel Filament lama → **404 Not Found**.
3. **Referensi Kelas `EmployeeResource` yang Sudah Dihapus:** Masih di-import/dipanggil di:
   - `app/Livewire/Panel/Employees/Index.php` (baris 5 dan ±15 pemanggilan — langsung crash di `mount()`)
   - `routes/web.php` (baris 3, 740–759: download template CSV/XLSX & report PDF)
   - `app/Jobs/ProcessEmployeeImportJob.php` (baris 5, 7 — juga masih import `Filament\Notifications\Notification`)
   - `tests/Feature/EmployeeImportTest.php` & `tests/Feature/PanelEmployeeAuditFixesTest.php:339`
4. **5 View `filament.print.*` Hilang:** Masih dipanggil oleh `routes/web.php` baris 183 (`attendance-slip`), 283 (`attendance-report`), 552 (`attendance-summary`), 590 (`daily-report`), dan 664 (`attendance-logs`).
- **Sisa Residu Filament:** `AppServiceProvider.php:80-93` (`Select/Hidden::configureUsing`), `User.php` (`implements FilamentUser`), `layouts/auth.blade.php` (`@filamentStyles/@filamentScripts`), `composer.json` (masih require `filament/filament`, `dotswan/filament-map-picker`, `rmsramos/activitylog`, hook `@php artisan filament:upgrade`), `bootstrap/cache/*.php`, `public/{css,js}/filament|dotswan|rmsramos`, duplikat import `'./bootstrap'` di `resources/js/app.js`, dan typo `"Tirta Periwra 2026"` di `components/panel/sidebar.blade.php:83`.

### 7.3 Lima Drift Fitur Terbaru `employeeapp` yang Belum Ada di `newemployees`
1. **3 Migrasi Akhir Nov 2026:**
   - `2026_11_19_130000_add_account_user_id_to_employees_table.php`
   - `2026_11_24_100000_add_deadlock_mitigation_indexes_to_attendance_machine_commands_table.php`
   - `2026_11_30_125700_add_timestamp_indexes_to_attendance_machine_logs_table.php`
2. **2 Console Command ADMS + Optimasi `AdmsController`:** `CleanupAttendanceCommandHistory.php` & `MarkAttendanceCommandTimeouts.php`. Di `newemployees`, `AdmsController::getrequest()` masih menjalankan `UPDATE` timeout sinkron setiap menit per mesin (rawan deadlock).
3. **`ProcessEmployeeAccountProvisionJob.php`:** Belum ada di `newemployees` (saat diport harus dilepas dari Filament, assign role `user`, dan kirim link reset password/token aman).
4. **Optimasi & Agregasi Laporan Absensi (`routes/web.php`):**
   - `/attendance-summary-report` di `newemployees` masih menjalankan N+1 (`EmployeePermission::exists()` per pegawai × hari).
   - `/attendance-report` & `/attendance-logs-report-pdf` belum agregasi 1-baris/pegawai/hari dan masih memakai `whereDate`.
5. **Duplikasi Portal & Celah Tersisa:** `newemployees` masih memuat `/mobile/*` (duplikat dengan `/panel/user`, menyimpan state `in`/`out` yang berbeda) dan `/api/attendance/*` masih tanpa autentikasi. `manifest.json` & `sw.js` belum terhubung ke `/panel`.
