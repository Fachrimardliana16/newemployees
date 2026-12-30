# Product Requirements Document (PRD) — SIMPEG PDAM Purbalingga v2.0

**Produk:** Sistem Informasi Manajemen Kepegawaian (SIMPEG) — Perumda Air Minum Tirta Perwira (PDAM Purbalingga)  
**Repository Target:** `d:\DATA\KERJA\PROJECT IT\newemployees`  
**Sumber Referensi Bisnis:** `d:\DATA\KERJA\PROJECT IT\employeeapp`  
**Dokumen Terkait:** [AUDIT_REPORT.md](docs/AUDIT_REPORT.md) | [Design.md](Design.md) | [LAPORAN_REFACTORING_DAN_PARITAS_CRUD.md](LAPORAN_REFACTORING_DAN_PARITAS_CRUD.md)  
**Versi:** 2.1 (Implementasi & Paritas CRUD Selesai — Phase 0 s/d Phase 5E)  
**Tanggal:** 30 Desember 2026

---

## 1. Ringkasan Produk & Tujuan Proyek

SIMPEG v2.0 adalah hasil refactoring menyeluruh dari `employeeapp` ke arsitektur **Single Responsive Livewire 3 + Blade PWA** dengan identitas visual **Biru–Putih** di atas repository `newemployees`.

**Tujuan Utama:**
1. **Paritas Proses Bisnis 100%:** Seluruh alur kepegawaian, absensi ADMS/online, izin/cuti, surat tugas/SPPD, payroll, rekrutmen, dan administrasi sistem dari `employeeapp` berjalan sama lengkapnya dan lebih akurat.
2. **Konsolidasi UI & Penghapusan Duplikasi:** Menghapus total ketergantungan **Filament** serta menyatukan portal `/mobile/*` ke dalam `/panel/user/*` sehingga hanya ada **satu basis kode UI** yang responsif (Mobile, Tablet, Desktop) dan **PWA-ready**.
3. **Eliminasi Bug Kritis, Celah Keamanan & Bottleneck Performa:** Menutup seluruh temuan Critical/High/Medium pada [AUDIT_REPORT.md](docs/AUDIT_REPORT.md) termasuk keamanan file/backup/XSS/RBAC/PII/payroll `eval()`, serta mengoptimalkan query dan cron untuk lingkungan shared hosting.
4. **Pengalaman Pengguna Modern:** Antarmuka bersih, cepat, mudah dipahami oleh pegawai lapangan maupun staf HR/Admin, dengan standar desain konsisten pada [Design.md](Design.md).

---

## 2. Scope (Ruang Lingkup)

### 2.1 In-Scope
- Stabilisasi baseline `newemployees` (perbaikan 4 blocker boot/Filament & port 3 migrasi + 2 command ADMS + agregasi laporan dari `employeeapp`).
- Pembersihan total residu Filament (`composer.json`, provider, views, aset statis, helper) dan konsolidasi route `/mobile/*` → redirect permanen/sementara ke `/panel/user/*`.
- Refactoring visual tema **Biru–Putih** di 3 panel (`/panel/admin`, `/panel/employee`, `/panel/user`), halaman login, serta seluruh template cetak/PDF A4 (`resources/views/print/*`).
- Peningkatan **Unified Progressive Web App (PWA)**: installable di Android, iOS, dan Desktop; safe Service Worker untuk Laravel + Livewire 3; halaman offline; deteksi koneksi.
- Perbaikan seluruh bug fungsional kritis (pensiun, resolver pegawai, observer kontrak/promosi, SHS Kasubag, Carbon 3 GPS speed, jadwal dwibahasa, konsolidasi `state` & `attendance_status` absensi, payroll engine, surat tugas pengikut, import 2-langkah).
- Penguatan keamanan end-to-end (Policy, enkripsi PII, redaksi `activity_log`, backup terenkripsi & anti-path-traversal, safe payroll parser, validasi file/selfie, rate limiting).
- Optimalisasi performa (index komposit, query sargable, eliminasi N+1, invalidasi cache, queue job untuk operasi berat).

### 2.2 Out-of-Scope
- Perubahan protokol kawat (wire protocol) mesin absensi ZKTeco/ADMS `/iclock/cdata`, `/iclock/getrequest`, `/iclock/devicecmd` agar tetap kompatibel penuh dengan firmware mesin eksisting (pengamanan ditambahkan lewat konfigurasi allowlist/throttle tanpa merusak format respons `GET OPTION` & `C:ID:CMD`).
- Perubahan kontrak dasar endpoint mobile native Sanctum `/api/login`, `/api/logout`, `/api/me` (hanya diperkeras keamanannya: `throttle`, cek `is_active`/`is_verified`, expiry token).
- Pengembangan aplikasi native Android/iOS terpisah (cukup melalui PWA).
- Integrasi payment gateway / bank disbursement otomatis untuk payroll.

---

## 3. Persona Pengguna & Matriks Hak Akses (RBAC 3 Panel)

| Persona | Role / Permission Utama | Panel Akses | Kebutuhan Utama |
|---|---|---|---|
| **Superadmin / Tim IT** | `superadmin` (`access_admin_panel`) | `/panel/admin` + panel switcher ke `/panel/employee` & `/panel/user` | Pengelolaan akun & role, backup/restore, cache, log error & aktivitas, jadwal kerja, lokasi kantor, formula payroll, monitoring sistem |
| **Admin Kepegawaian / HR** | `admin` (`access_employee_panel` + `access_user_panel`) | `/panel/employee` + switcher mandiri `/panel/user` | Rekrutmen, data induk pegawai, import massal, kontrak/karir/KGB/pensiun, approval izin, absensi & mesin ADMS, surat tugas/SPPD, payroll, master data |
| **Pegawai (Kantor & Lapangan)** | `user` (`access_user_panel`) | `/panel/user` (Mobile PWA & Desktop) | Absensi GPS+selfie cepat, riwayat kehadiran, pengajuan izin/cuti & unduh formulir, laporan harian, dokumen pribadi, keluarga, pelatihan, surat tugas/SPPD saya, profil & notifikasi |

### Prinsip RBAC Wajib
1. **Isolasi Panel Ketat:** `EnsurePanelRole` & `User::canAccessPanel()` memvalidasi permission spesifik per panel (`access_admin_panel`, `access_employee_panel`, `access_user_panel`).
2. **Policy Per Model:** Semua model sensitif (Pegawai, Dokumen, Izin, Payroll, Gaji, Surat, Kontrak, Karir, Rekrutmen, Mesin, Jadwal, Lokasi, Role, User, ActivityLog) wajib memiliki otorisasi granular.
3. **Proteksi Akun Superadmin:** Non-superadmin dilarang memberikan, mengubah, atau menghapus role `superadmin`. Role `superadmin` dan akun superadmin aktif terakhir **tidak dapat dihapus atau dinonaktifkan** (`UserDeletionGuard` + policy/model guard yang tidak ter-bypass `Gate::before`).
4. **Anti Self-Approval:** Pengguna tidak dapat menyetujui/menolak pengajuan izin atau pensiun milik dirinya sendiri.
5. **Resolusi Pegawai Tunggal:** Semua fitur layanan mandiri menggunakan `employees.account_user_id` sebagai sumber kebenaran utama (fallback aman hanya bila null & cocok unik pada `email`/`office_email`, **tidak pernah** menggunakan `employees.users_id` creator).

---

## 4. Arsitektur Sistem & Konsolidasi Portal

### 4.1 Konsolidasi `/mobile/*` → `/panel/user/*`
Untuk mengakhiri duplikasi kode dan konflik state absensi (`in`/`out` vs `check_in`/`check_out`), seluruh route `/mobile/*` lama diarahkan (HTTP 301/302) ke padanan di `/panel/user/*`:

| Route Lama (`/mobile/*`) | Route Baru (`/panel/user/*`) |
|---|---|
| `/mobile/login` | `/panel/login` |
| `/mobile` | `/panel/user` |
| `/mobile/attendance` | `/panel/user/kehadiran` |
| `/mobile/permissions` | `/panel/user/izin` |
| `/mobile/permissions/create` | `/panel/user/izin/ajukan` |
| `/mobile/daily-reports` | `/panel/user/pribadi/laporan-harian` |
| `/mobile/documents` | `/panel/user/dokumen` |
| `/mobile/training` | `/panel/user/pribadi/pelatihan` |
| `/mobile/family` | `/panel/user/pribadi/keluarga` |
| `/mobile/retirement` | `/panel/user/pribadi/pensiun` |
| `/mobile/profile` | `/panel/user/profil` |
| `/` | `/panel` (redirect ke panel prioritas user, atau `/panel/login` jika guest) |

### 4.2 Arsitektur Service Layer Bersih
Seluruh logika bisnis berada di `app/Services/` dan `app/Support/` agar komponen Livewire, Console Commands, dan Jobs tetap tipis dan dapat diuji:
- `EmployeeImportService` *(baru — ekstraksi dari `EmployeeResource`)*: template CSV/XLSX, preview & validasi, commit chunked, PDF rekap terfilter.
- `EmployeeCareerService` *(sudah ada di `newemployees`)*: transaksi atomik realisasi pengangkatan, mutasi, KGB, kenaikan golongan, promosi/demosi, perpanjangan kontrak, dan pensiun.
- `AttendanceService`: jadwal dwibahasa + special schedule, `getAllowedStates()`, `calculateAttendanceStatus()`, `validateGps()`, `checkSpeedAnomaly()`, statistik bulanan terpadu (machine + online).
- `PayrollService`: kalkulasi gaji tetap/non-tetap, tunjangan/potongan 3-tier, safe arithmetic expression parser (pengganti `eval()`), rounding akurat.
- `LeaveFormPdfService`, `LetterNumberService` (atomik `Cache::lock`), `BackupService`, `NotificationService`.

---

## 5. Kebutuhan Fungsional Lengkap (FR-01 s/d FR-13)

### FR-01: Autentikasi, Sesi & RBAC
- **Alur:** Login bersama `/panel/login` menerima email atau username + password + toggle visibilitas password + opsi *Ingat saya*. Setelah sukses, mengarahkan ke panel prioritas (`admin` → `employee` → `user`).
- **Keamanan & Validasi:**
  - Rate limit login (mis. 5 percobaan/menit per kombinasi identitas+IP).
  - Cek wajib `is_active = true` dan `is_verified = true` di web, mobile, maupun `/api/login`.
  - Kebijakan password: minimal 8 karakter, kombinasi huruf & angka (wajib konfirmasi saat buat/ubah password).
  - Tidak ada password default hardcoded di source code maupun seeder produksi.
  - Manajemen Roles membaca daftar modul & permission dari `app/Support/*Registry` (tidak lagi memindai folder `app/Filament/*`).
- **Acceptance Criteria:** Akun nonaktif/belum terverifikasi ditolak di semua jalur; login brute-force terkena HTTP 429; non-superadmin tidak dapat melihat/memilih role `superadmin`.

### FR-02: Dashboard 3 Panel
- **Panel Pegawai (`/panel/user`):** Hero sapaan + jam live + status presensi hari ini + CTA cepat Absen; 4 KPI ringkas (Hadir, Terlambat, Izin, Alpa bulan berjalan yang mencakup data **mesin + online**); Quick Menu; 5 riwayat presensi terbaru; notifikasi surat/izin aktif.
- **Panel Kepegawaian (`/panel/employee`):** 4 KPI utama riil (tanpa sparkline dummy), distribusi status kerja/pendidikan/gender, tren kehadiran harian, daftar izin pending, alert kontrak akan habis (30 hari), dokumen kedaluwarsa, jadwal KGB/golongan/pensiun mendatang, daftar lamaran baru.
- **Panel Admin (`/panel/admin`):** Statistik user (memakai `is_verified`), statistik role, ringkasan log aktivitas hari ini & grafik tren, 10 aktivitas terbaru (dengan eager-load `causer`), status kesehatan mesin ADMS (online/offline/drift).
- **Acceptance Criteria:** Semua widget lazy/ringan, query ter-cache dengan TTL + invalidasi saat mutasi terkait, dan tampil rapi 2-kolom di mobile.

### FR-03: Rekrutmen, Interview & Arsip Lamaran
- **Alur:** `submitted` → `reviewed` → `interview_scheduled` → `interviewed` → `accepted` / `rejected` / `withdrawn`.
- **Aturan Bisnis:**
  - Multi-stage `InterviewProcess` dengan cetak profil pelamar & cetak hasil interview.
  - Aksi `process_decision` → `accepted` berjalan di dalam **`DB::transaction()`**: membuat snapshot `JobApplicationArchive`, membuat `EmployeeAgreement` (`PKT-YYYYMM-XXXX`), membuat/menautkan `Employee`, membuat `User` role `user` dengan token reset password/password acak aman (bukan hardcoded), serta mengisi **baik `employees.account_user_id` maupun `employee_agreements.employees_id`**.
  - `id_number` pelamar dienkripsi; berkas lamaran disimpan di disk `local` via signed controller.
  - Hapus `->live()` per keystroke pada input `id_number` (hitung panjang karakter via AlpineJS di klien).
- **Acceptance Criteria:** Tidak ada pegawai ganda saat menerima pelamar; kontrak awal langsung terhubung ke `employees_id`; berkas pelamar tidak dapat diakses publik tanpa auth.

### FR-04: Manajemen Pegawai & Import Massal 2-Langkah
- **Alur:** Daftar pegawai dengan filter collapsible (cari nama/NIPPAM/PIN, departemen, status kerja), pagination 15/25/50 (hapus opsi `'all'`/`1000`), detail pegawai dengan 8 tab on-demand (Personal, Kepegawaian, Finansial & Asuransi, Riwayat Karir, Surat Tugas & SPPD, Riwayat Presensi, Dokumen, Izin & Cuti).
- **Perbaikan Wajib:**
  - Satu sumber kebenaran definisi "Data Tidak Lengkap" (single method/constant).
  - Kolom virtual (`unit_kerja`, `basic_salary_amount`) **tidak ditandai** `sortable()` SQL; pencarian `id_number` terenkripsi dinonaktifkan dari `LIKE` SQL.
  - `Employee::generateNippam()` memakai `withTrashed()` di dalam `Cache::lock`.
  - `Employee::generateAutomaticFields()` hanya menghitung ulang `next_kgb_date`/`next_promotion_date` bila tanggal dasar `isDirty()`.
  - `EmployeeImportService` mengekstrak seluruh logika dari `EmployeeResource`: template CSV/XLSX, preview & validasi, commit chunked (`ProcessEmployeeImportJob`, 25 baris/chunk) + **log ringkasan audit** ke `activity_log`, dan ekspor CSV/XLSX bebas **formula injection** (prefix `'`).
  - Step 2 `ProcessEmployeeAccountProvisionJob` bebas Filament, otomatis memberi role `user`, menautkan `account_user_id`, dan menghasilkan link reset password / ekspor kredensial sekali-lihat terproteksi (bukan password hilang).
  - Konsisten menggunakan rentang PIN tunggal (≥ 1001 untuk auto-generate, hindari bentrok `1..999`).
- **Acceptance Criteria:** `/panel/employee/pegawai` berjalan tanpa `EmployeeResource`; export 500 pegawai < 30 query; import 200 pegawai sukses tanpa timeout dan meninggalkan log audit ringkasan.

### FR-05: Operasional Karir & Kontrak
- Seluruh 7 alur berjalan lewat **`EmployeeCareerService`** di dalam **`DB::transaction()`** (hapus side-effect destruktif pada observer):
  1. **Kontrak & Perpanjangan (`EmployeeAgreement`):** Match pegawai lewat `employees_id` (bukan `name`). Perpanjangan PKWT maks 2 tahun memperbarui kontrak lama menjadi `is_active = false` **tanpa** menimpa balik tanggal pegawai. Tidak lagi mereset `leave_balance`/`entry_date` dan menghormati custom `agreement_date_end`.
  2. **Pengangkatan (`EmployeeAppointment`):** Validasi jenjang status, realisasi menutup seluruh kontrak aktif (`employees_id`), mengupdate `permanent_appointment_date` & golongan/MKG.
  3. **Mutasi (`EmployeeMutation`):** Realisasi memperbarui `departments_id`, `sub_department_id`, **`bagian_id`, `cabang_id`, `unit_id`**, serta jabatan.
  4. **Kenaikan Golongan (`EmployeePromotion`):** Realisasi **hanya diizinkan bila `status === 'approved'`**. Tidak menimpa `grade_date_end = promotion_date`. Draft/Usulan tidak pernah mengubah data pegawai aktif. Riwayat tetap terlihat meski pegawai kemudian pensiun.
  5. **Promosi/Demosi Jabatan (`EmployeeCareerMovement`):** Realisasi memperbarui jabatan sekaligus seluruh kolom unit organisasi.
  6. **KGB (`EmployeePeriodicSalaryIncrease`):** Usulan `currentMkg + 2`, lookup nominal dari `MasterEmployeeBasicSalary`, tampilkan `old_mkg_label` historis yang benar, set `applied_at`/`applied_by` saat realisasi. Perbaiki relasi `approver()` → `applied_by`.
  7. **Pensiun/Resign (`EmployeeRetirement`):** Realisasi mengubah status ke `Pensiun`, menonaktifkan BPJS/Dapenma, dan menonaktifkan **`employees.account_user_id`** (BUKAN `users_id` admin!). Cast `handover_document` ke `array`. Hapus instruksi meminta `"password sistem"` di form.
- **Acceptance Criteria:** Realisasi pensiun memblokir login pegawai pensiun sementara akun admin tetap aktif; perpanjangan kontrak mempertahankan tanggal kontrak baru; draft kenaikan golongan tidak mengubah gaji/golongan pegawai.

### FR-06: Absensi Terpadu (ADMS iClock + Online GPS & Selfie + Jadwal)
- **Normalisasi Data Wajib:**
  - `state` kanonis tunggal: `check_in`, `check_out`, `break_in`, `break_out`, `ot_in`, `ot_out`, `dl_in`, `dl_out` (sediakan migrasi/backfill data historis `'in'`→`'check_in'`, `'out'`→`'check_out'`, `'early'`→`'early_out'`).
  - `attendance_status` kanonis tunggal: `on_time`, `late`, `early_out`.
- **ADMS iClock (`/iclock/*`):**
  - Port `MarkAttendanceCommandTimeouts` & `CleanupAttendanceCommandHistory` ke `newemployees`, hapus update timeout sinkron dari `AdmsController::getrequest()`.
  - Tambahkan opsi konfigurasi `ADMS_ALLOW_AUTO_REGISTER=false` (default allowlist `serial_number` terdaftar di DB, atau toggle opsional saat onboarding mesin baru) + rate limiting + optional IP allowlist.
  - Perbaiki `AutoProcessAttendanceLogs` agar memakai cursor/flag `processed_at` (tidak mengulang 800 baris pertama selamanya), menghitung `attendance_status` lewat `AttendanceService::calculateAttendanceStatus()`, dan berjalan juga pada hari **Sabtu**.
  - Perbaiki `AutoFixMachineTime` (tanpa `$this->confirm()` di cron, hanya target mesin online dengan `auto_sync_time = true`).
  - Perbaiki `SimulateMachineLog` agar menembak `/iclock/cdata`.
- **Online GPS + Selfie (`/panel/user/kehadiran`):**
  - Satu komponen Livewire terpadu (menggantikan `/mobile/attendance`), kamera langsung (`getUserMedia`) dengan face-guide oval, 3× pembacaan GPS (1 kali `$wire.set` batch bukan 4× terpisah), **modal laporan harian opsional/wajib saat `check_out`/`ot_out`**.
  - `AttendanceService`: perbaiki Carbon 3 `abs(diffInSeconds(...))` pada `checkSpeedAnomaly()`, baca nama hari dwibahasa (`AttendanceSchedule::forDay()`), **fail-closed** (`valid = false`) saat tidak ada lokasi kantor aktif, blokir absensi pada hari libur `AttendanceSpecialSchedule` (`is_working = false`) kecuali lembur/izin khusus, dan tolak payload `picture` non-`data:image` (validasi MIME + batas ukuran sebelum decode GD + `imagedestroy()`).
  - Tampilkan jarak yang benar (`distance_from_office`).
  - Amankan atau hapus route publik `/api/attendance/*` (wajibkan `auth`/`auth:sanctum` + validasi MIME ketat).
- **Acceptance Criteria:** Double check-in di hari sama ditolak; pegawai bergerak wajar antar hari tidak ditolak oleh bug speed anomaly; data mesin & online tampil menyatu di Dashboard, Riwayat Saya, dan Rekap Kehadiran.

### FR-07: Izin & Cuti
- Pengajuan mandiri di `/panel/user/izin/ajukan` (dukungan tanggal sakit retroaktif bila jenis izin = sakit).
- Validasi **kuota `remaining_leave_balance`** untuk jenis cuti tahunan dan **anti-overlap tanggal** (mengecualikan record sendiri saat edit serta mengecualikan pengajuan `rejected`).
- Self-service pegawai mendukung **Detail** dan **Edit** untuk pengajuan berstatus `pending`, serta **Batalkan** melalui *soft-delete* (selaras dengan MySQL ENUM `employee_permissions.approval_status`: `pending|approved|rejected`).
- Cetak formulir A4 via `LeaveFormPdfService` (`pdf.leave_form`), unggah scan TTD basah (`signed_form_path` / `scan_doc` di disk `local`).
- Persetujuan HR anti self-approval, notifikasi database ke HR saat pengajuan baru dan ke pegawai saat disetujui/ditolak.
- Eager-load & agregasi massal saldo cuti pada tabel daftar (bebas N+1 125+ query).
- **Acceptance Criteria:** Izin overlap ditolak; sisa cuti 0 memblokir cuti tahunan; edit/hapus hanya saat `pending`.

### FR-08: Surat Tugas & SPPD
- Penomoran otomatis atomik via `LetterNumberService` (`Cache::lock` + `MAX()` parsing) dijalankan **saat submit**, bukan `default()` saat form dibuka.
- Perbaiki `MasterStandarHargaSatuan::mapPositionToSpesifikasi()` (cek `'sub bagian'`/`'kasubag'`/`'unit'` **sebelum** `'bagian'`) dan seragamkan enum `shs_category`.
- Sinkronkan `additional_employee_ids` setiap kali `additional_employees_detail` disimpan agar pegawai pengikut tampil di **PDF Surat Tugas** dan **Panel Pegawai**.
- Seluruh file PDF, scan TTD (`signed_file_path`), bukti kunjungan (`visit_file_path`), dan `bukti_realisasi` disimpan konsisten di disk `local` dan disajikan lewat signed/auth controller.
- Hapus penghapusan file `bukti_realisasi` pada event `deleting` (pindahkan ke `forceDeleting`).
- Perbaiki scoping live preview total SPPD saat mengubah baris pengikut.
- **Acceptance Criteria:** Kasubag mendapat tarif SHS Kasubag (bukan Kabag); pengikut menerima notifikasi dan melihat surat di panel pegawai; soft-delete SPPD tidak menghapus bukti foto.

### FR-09: Payroll & Simulasi Gaji
- **Ganti `eval()`** di `PayrollService::evaluateFormula()` dengan safe arithmetic expression parser (tokenizer + shunting-yard/recursive descent yang hanya mendukung angka, `+ - * / ( )`, dan variabel whitelist `{base_salary}`, `{grade_salary}`, `{family_count}`, `{absent_count}`, `{late_count}`).
- Selaraskan enum `calculation_method` (`fixed`, `percentage`, `formula` — atau dukung eksplisit `percentage_base`/`percentage_gross` di UI & service) dan perbaiki warna badge `income`.
- Perbaiki `PayrollFormula::scopeForEmployee()` menggunakan `basic_salary_id` / nama golongan dan relasi `position->name`.
- Perbaiki `calculateRounding()` (pembulatan ke kelipatan 50/100 terdekat yang sesungguhnya, berbasis integer rupiah).
- Hitung `work_days` berdasarkan `AttendanceSchedule` + `AttendanceSpecialSchedule` + izin disetujui (tidak hanya `!isWeekend()`).
- Ganti `float` pada master nominal gaji menjadi `decimal:2`.
- Konsolidasikan/hapus `EmployeeSalaryResource` yang rusak (referensi kolom fiktif) agar menggunakan `EmployeePayroll` & master gaji yang valid.
- Generate payroll massal dijalankan secara terstruktur melalui `PayrollService::calculatePayroll` (mencatat jumlah berhasil/gagal per pegawai, tidak menelan exception diam-diam) dan mendukung pembukaan CRUD penuh pada modul `Proses Payroll` (`staf/payroll`) serta modal **Generasi Payroll Massal**, aksi **Setujui** / **Tandai Dibayar**, dan modal **Rincian Komponen `EmployeePayrollDetail`** pada `Ringkasan Payroll` (`/panel/employee/payroll`) maupun `Proses Payroll` (filter status pensiun berbasis flag/nama, hindari magic ID jika tidak diperlukan).
- **Acceptance Criteria:** Tidak ada fungsi `eval()` tersisa di codebase; formula golongan & jabatan cocok tepat; simulasi & hasil generate identik.

### FR-10: Layanan Mandiri Pegawai
- Seluruh modul tersedia responsif di `/panel/user`: Profil (fix relasi `grade` & `department`), Absensi Saya, Rekam Kehadiran, Izin & Cuti, Laporan Harian (CRUD), Dokumen Pribadi (CRUD + filter kedaluwarsa 30 hari + download auth), Data Keluarga (CRUD + enkripsi NIK + kontak darurat), Pelatihan (CRUD + upload sertifikat), Pengajuan Pensiun/Resign (CRUD saat pending), Surat Tugas & SPPD Saya, Notifikasi (lonceng + pengaturan kategori), Buku Panduan.
- Seluruh aksi create/update **mengisi `employee_id`/`employees_id` di server** dari `EmployeeResolver` (mengabaikan payload klien).
- **Acceptance Criteria:** Pegawai tidak bisa melihat/mengedit/menghapus data milik pegawai lain via manipulasi ID URL maupun payload Livewire.

### FR-11: Master Data (22+ Modul)
- Dikelola lewat satu komponen generik registry-driven (`Panel\MasterData\Index` + `MasterDataRegistry`): Bagian, Cabang, Unit, Sub Bagian, Jabatan, Golongan, MKG, Gaji Pokok, Standar UMK Non-Tetap, Tunjangan, Potongan, Tunjangan/Potongan per Golongan & Jabatan, SHS, Jenis Kontrak, Jenis Arsip, Jenis Izin, Jenis Pensiun, Jenis Kenaikan Pangkat, Pendidikan, Hubungan Keluarga, Status Kepegawaian.
- Setiap create/update/delete pada data master otomatis **meng-invalidate cache terkait** (`master_basic_salary_lookup`, `employee_list_lookups`, `attendance_schedules`, `office_locations`).

### FR-12: Laporan & Cetak Dokumen
- Pindahkan seluruh view `filament.print.*` ke `resources/views/print/*` dengan tampilan cetak A4 rapi (kop surat Perumda Air Minum Tirta Perwira Purbalingga).
- Wajib otorisasi berbasis permission/ownership pada seluruh route cetak & `ReportController`.
- Wajib batas rentang tanggal maksimum (mis. 93 hari untuk log mentah, 366 hari untuk rekap) agar aman dari OOM.
- Port optimasi dari `employeeapp`: `/attendance-summary-report` (pre-aggregated tanpa N+1, **mencakup log mesin + absensi online**), `/attendance-report` & `/attendance-logs-report-pdf` (1 baris per pegawai per tanggal, range sargable).
- Semua ekspor CSV/XLSX melewati helper sanitasi formula injection.

### FR-13: Panel Admin & Operasional Sistem
- **Pengaturan Jadwal Kerja & Lokasi Kantor:** Editor jadwal harian dengan validasi `late_threshold`; peta geofencing **Leaflet** (tanpa plugin Filament) dengan radius 10–1000m.
- **Users & Roles:** CRUD user dengan password policy kuat, proteksi `superadmin`, toggle aktif/verifikasi; CRUD role berbasis registry.
- **Activity Logs:** Eager-load `causer`, escaping HTML `e()` pada seluruh diff/JSON, **redaksi field PII & password** (`logExcept` di `LogsActivityTrait` + bersihkan riwayat lama bila mengandung PII).
- **System Error Logs (`laravel.log`):** Mendukung channel `daily` maupun `single`, baca blok tail efisien tanpa `fgetc` byte-by-byte, pagination, download & clear khusus `superadmin`.
- **Cache Manager:** Clear cache aplikasi/config/route/view & optimize khusus `superadmin`.
- **Backup Manager (`BackupService`):**
  - Validasi `basename()` + regex ketat (tutup path traversal).
  - Exclude `.env`, `.env.*`, `storage/logs`, `storage/framework`, dan **folder backup itu sendiri** (cegah recursive backup bomb).
  - Enkripsi arsip ZIP (AES-256) dengan password dari env `BACKUP_ARCHIVE_PASSWORD` (ditolak bila kosong untuk backup penuh).
  - Jalankan via Queue Job (tidak timeout HTTP), perbaiki SQL escaping (jaga leading zero string seperti NIPPAM/PIN, `SET FOREIGN_KEY_CHECKS=0`), urutkan daftar berdasarkan Unix timestamp, dan tampilkan ukuran tanpa membuka semua ZIP setiap load.
- **Dokumentasi Teknis:** Diperbarui sesuai arsitektur Livewire + Blade + PWA terbaru.

---

## 6. Kebutuhan Non-Fungsional (NFR)

### 6.1 Keamanan (NFR-SEC)
- Nol route publik serving file dari `storage/app/`. Semua file sensitif melalui `SecureFileController` (auth + signed URL + `realpath` + whitelist ekstensi) atau `DocumentDownloadController` (auth + ownership/permission check).
- Nol fungsi `eval()` pada logika bisnis.
- Nol password default hardcoded di kode maupun seeder produksi.
- Seluruh PII sensitif dienkripsi di DB (`id_number`, `familycard_number`, `npwp_number`, `bank_account_number`, `bpjs_tk_number`, `bpjs_kes_number`, `rek_dplk_pribadi`, `rek_dplk_bersama`, `dapenma_number`, `JobApplication.id_number`) dan dikecualikan dari `activity_log`.
- Session cookie produksi: `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `HttpOnly=true`, `SameSite=lax`.
- `APP_ENV=production`, `APP_DEBUG=false`, `TELESCOPE_ENABLED=false` di produksi.
- Security headers standar: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`.

### 6.2 Performa & Kesiapan Shared Hosting (NFR-PERF)
- Target server minimum: **RAM 1 GB / NPROC 30** (profil cron konservatif dengan `flock` + `withoutOverlapping()`).
- Target performa halaman panel: TTFB < 500 ms (lokal/staging), query ≤ 20 per halaman, nol N+1.
- Seluruh query filter tanggal memakai rentang sargable (`>= $start` dan `<= $end` / `< $nextDay`), bukan `whereDate`/`whereYear`/`whereMonth`.
- Index komposit wajib ditambahkan lewat migrasi:
  - `employee_attendance_records(pin, attendance_time, state)` (unique/index) & `(pin, source, attendance_time)`
  - `attendance_machine_commands(status, sent_at)` & `(status, completed_at)` (plus port index deadlock dari `employeeapp`)
  - `attendance_machine_logs(timestamp)` (port dari `employeeapp`)
  - `attendance_machine_communications(created_at)` & `(attendance_machine_id, created_at)`
  - `attendance_machines(last_heard_at, status)`
- `AttendanceMachine` & `AttendanceMachineCommand` tidak menulis log otomatis ke `activity_log`.

### 6.3 PWA & Offline (NFR-PWA)
- Dapat diinstal (installable) di Android Chrome, iOS Safari (Add to Home Screen), dan Desktop Chrome/Edge.
- Manifest root-scoped (`start_url: "/panel"`, `scope: "/"`) dengan ikon `any` & `maskable` terpisah.
- Service Worker **tidak pernah** meng-cache HTML terautentikasi, `/livewire/*`, `/api/*`, `/iclock/*`, `/image-view/*`, `/storage/*`, `/panel/login`, maupun unduhan dokumen/foto PII.
- Pembersihan runtime cache saat logout.
- Halaman `/offline.html` self-contained (seluruh aset/ikon ter-precache atau inline SVG).

### 6.4 Responsivitas, Dual-Theme & Aksesibilitas (NFR-UX)
- Mobile-first mendukung viewport `360px` s/d `1920px+` tanpa horizontal overflow tak disengaja.
- **Dual-Theme (System Auto / Light / Dark):** Mengikuti preferensi OS secara default (`color-scheme: light dark`, `light-dark()`, anti-FOUC inline script), dilengkapi tombol cepat di Topbar & Login serta kontrol 3-state (`Sistem | Terang | Gelap`) di dropdown profil. Template cetak A4 tetap dipin ke `color-scheme: light`.
- **Standar Button, Hover & Row Action:** Mengacu penuh pada [Design.md](Design.md) v1.4 (`.panel-btn-*`, `.panel-action-*`, hover guarded `@media (hover: hover)`, press feedback `scale`, dan tanpa override warna ad-hoc).
- Standar aksesibilitas **WCAG 2.1 Level AA** (kontras ≥ 4.5:1 teks normal, focus ring `:focus-visible` terlihat, Forced Colors Mode, keyboard navigable, label form `for`/`id`, `aria-label` pada icon button, `prefers-reduced-motion`).
- Target ukuran sentuh (touch target) minimum `40–44 px` di perangkat layar sentuh (`@media (pointer: coarse)`).

---

## 7. Roadmap Implementasi Bertahap & Kriteria Penerimaan

| Fase | Fokus Utama | Deliverable Utama | Gate / Verifikasi |
|---|---|---|---|
| **Phase 0** | Stabilisasi Baseline `newemployees` | Hapus registrasi provider Filament; perbaiki redirect `/`; ekstrak `EmployeeImportService` dari `EmployeeResource`; pindahkan 5 view `filament.print.*` ke `resources/views/print/*`; bersihkan residu Filament di `composer.json`/`AppServiceProvider`/`User`/`public`; port 3 migrasi + 2 command ADMS + optimasi `AdmsController` & laporan dari `employeeapp`. | Aplikasi boot bersih, `php artisan migrate` sukses, seluruh 12 Feature test lulus. |
| **Phase 1** | Security & Data Integrity Hardening | Fix seluruh temuan SEC-C01..C08 & SEC-H01..H09 (`eval()`→safe parser, `ManageBackup` traversal/encrypt/exclude `.env`, `LogsActivityTrait` `logExcept` PII, Policies, `/api/attendance/*` auth, ADMS allowlist option, hidden field tampering, password policy); fix BUG-C01..C13 & BUG-H01..H12 (pensiun `account_user_id`, resolver pegawai, observer kontrak/promosi, SHS Kasubag, Carbon 3 speed, state absensi kanonis, surat tugas pengikut, `ProcessEmployeeAccountProvisionJob`). | Audit keamanan internal nol temuan Critical/High; unit/feature test mencakup skenario bug kritis. |
| **Phase 2** | Blue–White UI Redesign & Responsive Polish | Implementasi penuh [Design.md](Design.md) (v1.1): token biru–putih di atas canvas ice-blue `#F4F7FB`, perbaikan branding `"Tirta Perwira"`, login split-screen, sidebar & topbar refine, dropdown kontras tinggi (`.panel-dropdown`, `bg-brand-600` selected state, transisi halus), form lembut (tinted input well + `.panel-check-tile` + dropzone biru), card-table mobile polish & header sticky biru lembut, modal & bottom-sheet beranimasi halus (`rounded-3xl`, `cubic-bezier(0.16, 1, 0.3, 1)`), camera/GPS UX upgrade + modal laporan harian saat checkout, template cetak/PDF A4 seragam tanpa CDN, dashboard SVG ringan. | Visual QA di 360px, 390px, 768px, 1280px, 1440px rapi tanpa overflow; modal smooth & dropdown kontras; kontras AA lolos. |
| **Phase 3** | Unified PWA & Konsolidasi `/mobile` | Manifest baru root-scoped + ikon `any`/`maskable` + screenshot mobile/desktop; Service Worker aman untuk Livewire 3; `offline.html` self-contained; banner install & offline; logout cache clear; redirect `/mobile/*` → `/panel/user/*` & deprecate controller/view mobile lama. | Lighthouse PWA installable pass; tidak ada foto/dokumen PII di Cache Storage setelah logout; CSRF tidak pernah stale. |
| **Phase 4** | Performa, Indexing & Verifikasi Akhir | Migrasi index komposit; konversi sisa `whereDate`/`whereYear` ke range sargable; invalidasi cache terpusat; async queue untuk payroll massal & backup; sanitasi CSV/Excel formula injection; regression test menyeluruh. | `php artisan test` 100% hijau; query count halaman utama ≤ 20; Lighthouse Perf ≥ 90, A11y ≥ 95, Best Practices ≥ 95. |
| **Phase 5A–5E** | Paritas Penuh CRUD & Workflow | Phase 5A (fondasi CRUD, soft-delete aman, filter deklaratif, modal Detail, bulk delete, validasi NIK terenkripsi, ENUM payroll); Phase 5B (form Pegawai 5 tab reaktif, sub-CRUD tunjangan/potongan, rekrutmen & arsip terdedikasi); Phase 5C (9 modul karir/kinerja reaktif, tab Usulan/Realisasi, PP Pasal 10, Surat Tugas & SPPD repeater/SHS/PDF); Phase 5D (full CRUD payroll & generasi massal, Kehadiran manual/sync/laporan/trash, ADMS Mesin Absensi & Log Mesin, import libur nasional); Phase 5E (sub-CRUD Tunjangan & Potongan Jabatan, filter Admin & modal Detail Pengguna, self-service Edit Izin & Profil). | Seluruh suite PHPUnit hijau (**163 passed, 4 skipped, 0 failed / 1.104 assertions**), `Blade errors: 0`, `npm run build` lulus bersih. |

### Status Implementasi & Verifikasi (30 Desember 2026)

- **Phase 0–4 + Dual-Theme UI/UX Polish:** Selesai diimplementasikan pada `newemployees` (termasuk [Design.md](Design.md) v1.4: Dual-Theme Light/Dark/System, standarisasi button/hover/row-action, teleported `search-select`, scrollbar modern, dan `offline.html`).
- **Phase 5A (Fondasi CRUD & Keamanan):** Perbaikan guard hapus pensiun, validasi overlap izin tanpa `rejected`/`cancelled`, soft-delete yang menjaga file fisik (`StaffCrud`, `MasterData`, `AdminCrud`), filter deklaratif, modal Detail, bulk delete, validasi keunikan NIK terenkripsi, serta penyelarasan ENUM `payroll_components.calculation_method` (`fixed|percentage|formula`).
- **Phase 5B (Pegawai & Rekrutmen):** Form Pegawai 5 tab reaktif (`/pegawai/tambah`, `/pegawai/{employee}/edit`), estimasi gaji/tunjangan/potongan live, guard hapus kontrak aktif, provisi akun impor pegawai, sub-CRUD tunjangan & potongan inline di profil pegawai, serta CRUD Lamaran Kerja, Hasil Interview, dan Arsip Lamaran terdedikasi.
- **Phase 5C (Operasional Karir, Kinerja & Surat Resmi):** Field reaktif & dependensi sub-bagian untuk `kontrak`, `pengangkatan`, `mutasi`, `kgb`, `kenaikan-golongan` (+5 dokumen PP Pasal 10), `promosi-demosi`, `pensiun` (`reason` wajib sesuai skema MySQL), `laporan-harian` (upload foto), `penilaian-kinerja` (skor kriteria A–E otomatis); tab Usulan/Realisasi, modal realisasi SK, approve/reject, perpanjangan PKWT, serta repeater pegawai tambahan, `bukti_realisasi`, kalkulasi SHS otomatis, PDF, dan rekap laporan untuk Surat Tugas & Perjalanan Dinas.
- **Phase 5D (Payroll, Kehadiran, ADMS & Jadwal Khusus):** Pembukaan CRUD penuh modul `payroll` beserta generasi payroll massal (`PayrollService`), aksi Setujui/Dibayar, dan modal rincian `EmployeePayrollDetail`; upgrade `Attendance\Index` (input absensi manual bypass GPS + foto, sinkronisasi nama PIN `Unknown`, filter lokasi/radius/arsip, cetak laporan & analisa PDF, view/restore/force-delete); kontrol ADMS jarak jauh pada `mesin-absensi` (`ATTLOG`, `USERINFO`, `REBOOT`, `DateTime`, `INFO`, bulk sync/fix drift, modal log komunikasi); upgrade `MachineLogs` (filter, proses log ke kehadiran, deteksi duplikat, cleanup log lama, export Excel `.xlsx`, PDF); serta import libur nasional Indonesia & klasifikasi cuti bersama SKB 3 Menteri pada `jadwal-khusus`.
- **Phase 5E (Master Jabatan, Admin Polish & Self-Service User):** Sub-CRUD Tunjangan & Potongan Jabatan (`MasterEmployeePositionBenefit` & `MasterEmployeePositionSalaryCut`) pada modul `jabatan`; filter lanjutan di `AdminCrud` (`lokasi-kantor`, `formula-payroll`) dan `Users\Index` (+ modal Detail Pengguna); serta peningkatan self-service user (`Permissions\Index`: edit pengajuan pending, modal Detail, perbaikan `cancelRequest` memakai soft-delete agar selaras dengan MySQL ENUM `pending|approved|rejected`; `Profile`: update telepon, alamat, golongan darah, agama, dan foto profil).
- **Migrasi:** `2026_12_29_150000_add_phase4_performance_indexes` telah dijalankan (`DONE`) pada MySQL `new-employee-app`.
- **Verifikasi build & otomatis terbaru (30 Desember 2026):**
  - `npm run build`: **Lulus** (`app-DWFFerOA.css` 146.47 kB / **24.29 kB gzip**, `app-DozMjvZK.js` 44.51 kB / **17.64 kB gzip**).
  - Blade compile & lint (`view:cache` + `php -l`): **`Blade errors: 0`**.
  - PHPUnit penuh (MySQL `new-employee-app`): **163 passed, 4 skipped, 0 failed (1.104 assertions)**.
- **Catatan verifikasi manual lanjutan:** Jalankan audit Lighthouse PWA/Perf/A11y/Best Practices dan tinjauan visual responsif akhir langsung di Chrome pada `http://127.0.0.1:8000` (beserta evaluasi pengetatan query count menuju target ≤ 20 pada halaman paling padat).
