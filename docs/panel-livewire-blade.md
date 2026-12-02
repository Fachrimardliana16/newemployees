# Panel Livewire + Blade (3 Panel)

Panel alternatif yang berjalan **berdampingan** dengan Filament. Filament belum dihapus. Setiap panel Livewire memakai user, role, permission, dan aturan bisnis yang sama seperti panel Filament pasangannya.

- Font: Plus Jakarta Sans, di-self-host lewat `@fontsource-variable/plus-jakarta-sans` + Vite.
- Sidebar: biru (`brand-700/800`), responsif, menu mengikuti panel aktif.
- Login bersama: `/panel/login`. Setelah login, user diarahkan ke panel sesuai permission.

## 1. Tiga Panel

| Panel | URL | Akses | Menu utama |
|---|---|---|---|
| Admin | `/panel/admin` | `access_admin_panel` / superadmin | Dashboard, pemantauan pegawai/absensi/izin/payroll, pengaturan sistem, payroll, user & role, log, cache, backup |
| Kepegawaian | `/panel/employee` | `access_employee_panel` | Rekrutmen, manajemen pegawai, kompensasi, operasional, absensi, kinerja, surat dinas, master data, bantuan |
| Pegawai | `/panel/user` | `access_user_panel` | Dashboard, data kepegawaian, absensi, izin/cuti, dokumen, layanan mandiri, surat resmi, manual book |

`/panel` dan `/panel/login` memilih panel pertama yang diizinkan, dengan urutan admin, kepegawaian, pegawai.

## 2. Struktur

| Lapisan | Lokasi |
|---|---|
| Route | `routes/web.php` (blok `Livewire + Blade Panel`) |
| Konteks panel | `app/Support/PanelContext.php` |
| Middleware akses | `app/Http/Middleware/EnsurePanelRole.php` |
| Menu per panel | `app/Support/PanelMenu.php` |
| Format status | `app/Support/PanelFormat.php` |
| Resolver pegawai | `app/Support/EmployeeResolver.php` (`users_id`, lalu `email`, lalu `office_email`) |
| Komponen | `app/Livewire/Panel/**` |
| View | `resources/views/livewire/panel/**` |
| Layout | `resources/views/layouts/panel.blade.php`, `panel-auth.blade.php` |
| Komponen UI | `resources/views/components/panel/*` |
| Test | `tests/Feature/PanelSmokeTest.php` |

Nama route memakai prefiks panel:

```text
panel.admin.dashboard
panel.admin.employees.index
panel.employee.attendance.index
panel.user.permissions.index
```

Di dalam komponen/view gunakan `PanelContext::route('permissions.index')`; jangan hardcode `route('panel.permissions.index')` karena route sekarang per panel.

## 3. Halaman Livewire

Halaman berikut tersedia di panel yang sesuai dan memakai scope panel:

| Modul | Route | Perilaku |
|---|---|---|
| Dashboard | `/{panel}` | Admin/kepegawaian: statistik global. Pegawai: ringkasan pribadi |
| Data pegawai | `/{panel}/pegawai` | Hanya panel admin/kepegawaian. Search, filter, pagination 15/25/50 |
| Detail pegawai | `/{panel}/pegawai/{id}` | Tab profil, keluarga, dokumen, absensi, izin |
| Absensi global | `/{panel}/absensi` | Hanya panel admin/kepegawaian. Rentang tanggal + filter |
| Absensi saya | `/{panel}/absensi-saya` | Data berdasarkan pegawai milik user |
| Izin & cuti | `/{panel}/izin` | Panel staff: semua pengajuan + approve/reject. Panel pegawai: hanya milik sendiri |
| Ajukan izin | `/{panel}/izin/ajukan` | Validasi overlap, status `pending`, dokumen PDF/JPG/PNG ≤5 MB |
| Payroll | `/{panel}/payroll` | Hanya panel admin/kepegawaian. Read-only + total bersih |
| Profil saya | `/{panel}/profil` | Profil, keluarga, pelatihan, dokumen |
| Dokumen saya | `/{panel}/dokumen` | Daftar, unggah, unduh dokumen pribadi |
| Rekam kehadiran | `/{panel}/kehadiran` | GPS + foto selfie, validasi `AttendanceService`, hanya status yang diizinkan jadwal |
| Laporan harian | `/{panel}/pribadi/laporan-harian` | CRUD laporan milik sendiri |
| Data keluarga | `/{panel}/pribadi/keluarga` | CRUD anggota keluarga dan kontak darurat |
| Pelatihan | `/{panel}/pribadi/pelatihan` | CRUD pelatihan dengan foto dan dokumen |
| Pensiun / resign | `/{panel}/pribadi/pensiun` | Pengajuan, unggah surat, pantau status approval |
| Surat tugas | `/{panel}/surat/tugas` | Daftar surat bertanda tangan, unduh PDF, unggah scan kunjungan |
| Perjalanan dinas | `/{panel}/surat/dinas` | Sama untuk surat perjalanan dinas |
| Buku panduan | `/{panel}/panduan` | Panduan penggunaan panel pegawai |
| Master data | `/{panel}/master/{module}` | 22 modul CRUD: bagian, cabang, unit, sub bagian, jabatan, golongan, MKG, gaji pokok, tunjangan/potongan per golongan, jenis kontrak/arsip/tunjangan/izin/pengunduran diri/kenaikan pangkat, pendidikan, hubungan keluarga, potongan gaji, status kepegawaian, SHS, standar UMK. Cari + filter status, nilai uang berformat Rupiah |
| Konfigurasi admin | `/{panel}/data/{module}` | Jadwal kehadiran, lokasi kantor, formula payroll, komponen payroll (khusus panel admin) |
| Pengguna | `/{panel}/pengguna` | CRUD akun, role, verifikasi, dan status aktif |
| Peran | `/{panel}/peran` | CRUD role dan permission per panel/menu |
| Log | `/{panel}/log/{type}` | `activity` = log aktivitas Spatie, `system` = pembaca laravel.log (unduh/bersihkan) |
| Kelola cache | `/{panel}/cache` | Bersihkan cache aplikasi/config/route/view, optimasi |
| Kelola backup | `/{panel}/backup` | Backup per tabel, database, dan lengkap; unduh/hapus arsip |
| Dokumentasi teknis | `/{panel}/dokumentasi` | Panduan arsitektur, skema, deployment, dan troubleshooting |
| Modul staf | `/{panel}/staf/{module}` | 21 modul kepegawaian: payroll (gaji, proses, tunjangan, pinjaman), operasional (kontrak, pengangkatan, mutasi, KGB, golongan, promosi), rekrutmen (lamaran, interview, arsip), absensi (mesin, jadwal khusus, laporan harian), kinerja, keluarga, dokumen, pelatihan, pensiun |
| Simulasi payroll | `/{panel}/simulasi-payroll` | Pratinjau slip gaji memakai `PayrollService` |
| Log mesin presensi | `/{panel}/log-mesin` | Data absensi mentah dari mesin fingerprint/ADMS |
| Log aktivitas saya | `/{panel}/log-saya` | Riwayat perubahan yang dilakukan pengguna sendiri |
| Surat staf | `/{panel}/surat-staf/{type}` | `tugas`/`dinas`: buat/ubah surat, cetak PDF, unggah arsip TTD, selesaikan kunjungan |
| Foto pegawai | `/{panel}/pegawai/{id}/foto` | Staff panel atau pemilik data |
| Unduh dokumen | `/{panel}/dokumen/{id}/unduh` | Staff panel atau pemilik data |

## 4. Menu dan Modul Filament

`PanelMenu` menyusun menu per panel. Modul yang sudah punya halaman Livewire memakai route internal. Modul yang belum diport tetap tampil di menu dan mengarah ke layar Filament yang sudah ada, sehingga alur bisnis tidak hilang.

Contoh modul yang masih memakai layar Filament:

- Tidak ada lagi. Seluruh menu di ketiga panel sudah memakai halaman Livewire.
- File Filament (resource, page, widget) sengaja belum dihapus dan masih dapat diakses langsung lewat URL lama. Hapus hanya setelah yakin tidak ada alur yang bergantung padanya.

Menu eksternal ditandai ikon panah keluar di sidebar. Jangan hapus Filament sebelum semua modul di atas punya padanan Livewire dan lulus test.

Master data yang sudah diport memakai satu komponen generik
(`App\Livewire\Panel\MasterData\Index`) dan konfigurasi di
`App\Support\MasterDataRegistry`. Untuk memindahkan modul master data baru,
cukup tambah entri di registry, lalu ubah item menu dari `external()` menjadi
`internalParams()`; tidak perlu membuat komponen atau view baru.

## 5. Kontrol Akses

- `panel.role:{panel}` memeriksa `access_admin_panel`, `access_employee_panel`, atau `access_user_panel`; superadmin melewati semua.
- User tanpa akses panel dialihkan ke panel yang diizinkan, bukan hanya ditolak.
- Panel `user` hanya mendaftarkan route data pribadi; route global seperti pegawai/absensi/payroll tidak tersedia (404).
- Scope data pribadi memakai `EmployeeResolver`, bukan hanya `$user->employee`.
- Approve/reject izin hanya tersedia di panel admin/kepegawaian.
- Foto dan dokumen dicek di controller: staff panel atau pemilik data.

## 6. Keputusan Performa

- Kolom selektif pada daftar pegawai; field terenkripsi tidak diambil.
- Eager load terbatas sesuai yang dirender.
- Range tanggal sargable (`>=` / `<`), bukan `whereDate`.
- Pagination kecil 15-20 baris.
- Tab dimuat on-demand.
- Tanpa Chart.js/Leaflet di panel ini.
- Font lokal via Vite, tanpa Google Fonts/CDN.
- Layout tanpa SPA.
- Akses file lewat controller ber-auth, bukan `/image-view`.

## 7. Test

```bash
DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/database.sqlite" \
  php artisan test tests/Feature/PanelSmokeTest.php \
                   tests/Feature/PanelMasterDataTest.php \
                   tests/Feature/PanelUserServicesTest.php \
                   tests/Feature/PanelAdminTest.php \
                   tests/Feature/PanelStaffCrudTest.php
```

Mencakup:
- render panel admin, kepegawaian, dan pegawai untuk superadmin;
- perbedaan menu tiap panel;
- user role `user` hanya bisa membuka panel pegawai dan data pribadi;
- panel admin/kepegawaian dialihkan untuk user tanpa akses;
- login memilih panel sesuai permission;
- pengajuan izin + validasi overlap + approve;
- unggah dokumen pribadi;
- foto/dokumen pegawai lain ditolak.

## 8. Cara Menambah Modul Berikutnya

1. Buat komponen `App\Livewire\Panel\{Modul}\Index`.
2. Tambahkan route di grup panel yang tepat di `routes/web.php`.
3. Tambahkan item menu di `PanelMenu` memakai `internal()` / `internalParams()`. `external()` tidak dipakai lagi karena seluruh menu sudah Livewire.
4. Pakai service/observer yang sudah ada; jangan menduplikasi aturan bisnis.
5. Tambahkan smoke test render + aksi utama.
6. Pertimbangkan badge di `PanelBadges` bila modul butuh angka pemberitahuan.

## 9. Navigasi, Notifikasi, dan Tampilan Mobile

- Profil pengguna dan tombol keluar ada di dropdown pojok kanan navbar, bukan lagi di sidebar.
- Pindah panel juga ada di dropdown profil dan **hanya tampil untuk superadmin**, sama seperti konfigurasi menu Filament.
- Sidebar menampilkan badge angka dari `PanelBadges` (izin pending, surat berjalan, interview pending, lamaran baru, dokumen kedaluwarsa).
- Footer sidebar: `Tirta Periwra 2026`.
- Lonceng notifikasi memakai tabel `notifications`; jumlah belum dibaca tampil di lonceng. Notifikasi dibuat lewat `NotificationService` dan `PanelNotification` (kanal database).
- Kategori notifikasi: `izin`, `surat`, `kepegawaian`, `payroll`, `sistem`. Pengguna bisa mematikan kategori lewat menu **Pengaturan Notifikasi** di dropdown profil. Preferensi disimpan di kolom JSON `users.notification_settings`.
- Trigger notifikasi saat ini: pengajuan izin baru, hasil approve/reject izin, surat bertanda tangan, pengajuan pensiun, dan perubahan data payroll.
- Panel pegawai memakai bottom navigation 5 tombol di mobile/tablet: Dashboard, Dokumen, Absensi, Surat, Profil. Tombol hamburger tetap ada agar seluruh menu sidebar dapat diakses; sidebar tidak lagi disembunyikan di mobile.
- Menu **Record Attendance** membuka kamera langsung (getUserMedia), mengambil foto ke canvas, lalu mengunggahnya ke Livewire. Kamera butuh HTTPS atau `localhost`. Halaman ini juga punya tombol menuju **Riwayat Absensi Saya**.
- Anti fake GPS berlapis di `AttendanceService::validateGps`: akurasi tidak wajar (≤0.5m), koordinat nol, umur lokasi >120 detik, jam perangkat tidak sinkron, jitter terlalu kecil, akurasi terlalu sempurna, koordinat identik berulang 30 hari, radius kantor, dan anomaly kecepatan/teleport. Indikasi kuat ditolak di form web; indikasi lemah tetap dicatat di `is_fake_gps_suspected`/`gps_flag_reason` untuk verifikasi HR. Browser tidak bisa mendeteksi aplikasi mock GPS secara langsung, jadi lapisan ini bersifat heuristik dan sebaiknya dikombinasikan dengan foto selfie.
- Ikon sidebar memakai `resources/views/components/panel/icon.blade.php`; tambahkan path baru di sana bila memakai nama ikon baru.
- Seluruh dropdown form memakai komponen `x-panel.search-select` (pencarian di dalam dropdown, panel fixed agar tidak terpotong modal). Dropdown profil dan lonceng dibatasi `max-w-[calc(100vw-2rem)]` agar proporsional di mobile.
- Filter halaman Data Pegawai (cari, departemen, status kerja) disembunyikan di balik tombol **Filter** dan baru muncul saat diklik.
- Dashboard memakai kartu statistik 2 kolom dan daftar kartu di mobile; tabel absensi berubah menjadi daftar kartu di bawah `lg`. Bottom navigation hanya ada di panel pegawai.
- Tab detail pegawai mengikuti Filament: Data Personal, Kepegawaian, Finansial & Asuransi, Riwayat Karir, Surat Tugas & SPPD, Riwayat Presensi, ditambah Dokumen dan Izin & Cuti.
- Semua tabel daftar memakai class `panel-table`. Di bawah 768px tabel otomatis berubah menjadi daftar kartu; label kolom diambil dari `<thead>` oleh `resources/js/app.js` dan disimpan sebagai `data-label`.
- Tab memakai `panel-tabs`/`panel-tab` agar bisa digulir horizontal dan ukurannya mengecil di mobile.
