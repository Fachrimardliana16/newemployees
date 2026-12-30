<div class="space-y-6">
    <div class="panel-card p-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dokumentasi Teknis</h1>
        <p class="mt-1 text-sm text-slate-500">Panduan singkat arsitektur, alur data, dan operasional aplikasi SIMPEG.</p>
    </div>

    <div class="panel-card p-6 text-sm text-slate-600">
        <h2 class="text-lg font-bold text-slate-900">🏗️ Arsitektur & Stack</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5">
            <li><strong>Framework:</strong> Laravel 12, PHP 8.2+.</li>
            <li><strong>Panel:</strong> Livewire 3 + Blade (panel utama) dan Filament 3 (panel lama yang masih berjalan berdampingan).</li>
            <li><strong>Styling:</strong> Tailwind CSS 4 via Vite, font Plus Jakarta Sans self-hosted.</li>
            <li><strong>Paket utama:</strong> Spatie Permission, Activity Log, Media Library, <code>spatie/laravel-backup</code>; barryvdh DomPDF.</li>
            <li><strong>Database:</strong> SQLite untuk pengembangan; produksi disarankan MySQL/PostgreSQL.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Struktur panel</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><code>/panel/admin</code> — administrasi sistem (akses <code>access_admin_panel</code>).</li>
            <li><code>/panel/employee</code> — operasional kepegawaian (akses <code>access_employee_panel</code>).</li>
            <li><code>/panel/user</code> — layanan mandiri pegawai (akses <code>access_user_panel</code>).</li>
            <li>Superadmin melewati semua pembatasan panel.</li>
            <li>Matriks akses bawaan: superadmin → admin, kepegawaian, user; admin → kepegawaian, user; user → user.</li>
            <li>Middleware <code>panel.access</code> memeriksa akun aktif/terverifikasi, lalu <code>panel.role</code> membatasi panel yang dipilih.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Pola kode panel</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>Komponen Livewire di <code>app/Livewire/Panel</code>, view di <code>resources/views/livewire/panel</code>.</li>
            <li>CRUD berulang memakai registry: <code>MasterDataRegistry</code>, <code>AdminCrudRegistry</code>, <code>PersonalDataRegistry</code>, <code>LetterRegistry</code>.</li>
            <li>Scope data pribadi memakai <code>EmployeeResolver</code> (users_id → email → office_email).</li>
            <li>Akses file lewat route <code>/image-view/{path}</code> yang memakai signed URL + autentikasi, atau controller ber-otorisasi; jangan memakai URL publik mentah.</li>
            <li>Signed URL berlaku 120 menit. Path traversal, <code>.env</code>, log, framework, livewire-tmp, dan arsip backup ditolak sebelum file dibaca.</li>
            <li><code>PanelContext</code> hanya untuk navigasi/konteks tampilan; otorisasi wajib memakai permission atau policy, bukan panel yang sedang dibuka.</li>
        </ul>
    </div>

    <div class="panel-card p-6 text-sm text-slate-600">
        <h2 class="text-lg font-bold text-slate-900">💾 Skema Database Inti</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5">
            <li><strong>Kepegawaian:</strong> <code>employees</code> (identitas, jabatan, golongan, status), <code>employee_families</code>, <code>employee_documents</code>, <code>employee_trainings</code>, <code>employee_retirements</code>.</li>
            <li><strong>Absensi:</strong> <code>attendance_schedules</code>, <code>attendance_special_schedules</code>, <code>employee_attendance_records</code>, <code>attendance_machine_logs</code>, <code>master_office_locations</code>.</li>
            <li><strong>Payroll:</strong> <code>master_employee_basic_salary</code>, <code>master_employee_grade_benefit</code>, <code>master_employee_grade_salary_cuts</code>, <code>employee_salaries</code>, <code>employee_payrolls</code>, <code>payroll_formulas</code>, <code>payroll_components</code>.</li>
            <li><strong>Surat:</strong> <code>employee_assignment_letters</code>, <code>employee_business_travel_letters</code> (PDF, arsip TTD, cap kunjungan).</li>
            <li><strong>Master data:</strong> <code>master_departments</code> (bagian/cabang/unit), <code>master_sub_departments</code>, <code>master_employee_positions</code>, <code>master_employee_grades</code>, dan tabel referensi lain.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Relasi kunci</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><code>users</code> terhubung ke <code>employees</code> lewat <code>users_id</code>; fallback pencocokan email.</li>
            <li>Absensi memakai <code>pin</code> pegawai sebagai kunci mesin dan catatan online.</li>
            <li>Payroll menggabungkan golongan + MKG (gaji pokok), tunjangan/potongan per golongan, dan komponen formula.</li>
        </ul>
    </div>

    <div class="panel-card p-6 text-sm text-slate-600">
        <h2 class="text-lg font-bold text-slate-900">💰 PayrollService</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5">
            <li>Perhitungan payroll terpusat di <code>App\Services\PayrollService</code>; jangan menduplikasi rumus di komponen.</li>
            <li>Komponen payroll menentukan tipe (pendapatan/potongan/bonus) dan metode hitung (fixed, persentase gaji pokok, persentase gross, formula kustom).</li>
            <li>Formula payroll menentukan cakupan (status/golongan/jabatan/semua) dan daftar komponen yang dipakai.</li>
            <li>Simulasi payroll harus memakai service yang sama dengan proses final.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Approval workflow</h3>
        <ol class="mt-2 list-decimal space-y-1 pl-5">
            <li>Pengajuan dibuat dengan status <code>pending</code>.</li>
            <li>Atasan/HR menyetujui atau menolak; isi <code>approved_by</code>, <code>approved_at</code>, dan catatan.</li>
            <li>Aksi approve/reject hanya tersedia untuk panel admin/kepegawaian.</li>
            <li>Gunakan transaksi database untuk perubahan status yang melibatkan beberapa tabel.</li>
        </ol>
    </div>

    <div class="panel-card p-6 text-sm text-slate-600">
        <h2 class="text-lg font-bold text-slate-900">📎 File Upload & Keamanan</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5">
            <li>Dokumen, scan izin, foto absensi, dan lampiran pribadi disimpan di disk private <code>local</code> dan diakses lewat route ber-auth/signed URL.</li>
            <li>Jangan menjalankan <code>storage:link</code> di server panel baru. Jalankan <code>php artisan simpeg:secure-public-uploads</code> untuk memindahkan file lama dari public disk dan menghapus symlink publik.</li>
            <li>Validasi tipe dan ukuran file di server; jangan hanya mengandalkan atribut HTML.</li>
            <li>Foto absensi disimpan di <code>attendance-photos</code>; dokumen di folder sesuai modul.</li>
            <li>Jangan menampilkan kredensial, token, atau data sensitif di log dan pesan error.</li>
            <li>User dapat mengganti kata sandi dan kontak sendiri dari halaman Profil; perubahan tercatat di activity log.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Development guidelines</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>Tambahkan modul Livewire baru lewat registry yang sesuai; hindari duplikasi CRUD.</li>
            <li>Gunakan <code>PanelContext::route('...')</code> di dalam komponen, jangan hardcode nama route panel.</li>
            <li>Tambahkan smoke test render + aksi utama untuk setiap modul baru.</li>
            <li>Jalankan <code>vendor/bin/pint</code> dan test panel sebelum commit.</li>
            <li>Migrasi database harus reversible dan tidak mengubah data tanpa backup.</li>
        </ul>
    </div>

    <div class="panel-card p-6 text-sm text-slate-600">
        <h2 class="text-lg font-bold text-slate-900">🚀 Deployment Checklist</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5">
            <li>Set <code>APP_ENV=production</code>, <code>APP_DEBUG=false</code>, dan konfigurasi database produksi.</li>
            <li>Jalankan <code>composer install --no-dev</code>, <code>npm run build</code>, <code>php artisan migrate --force</code>.</li>
            <li>Jalankan <code>php artisan optimize</code> dan pastikan queue worker aktif.</li>
            <li>Buat backup database sebelum migrasi.</li>
            <li>Periksa permission storage dan akses tulis ke folder backup.</li>
            <li>Menu <strong>Kelola Backup</strong> hanya untuk superadmin; backup memakai <code>php artisan backup:run</code> dari <code>spatie/laravel-backup</code>.</li>
            <li>Backup lengkap mengecualikan <code>.env</code>, log, framework, livewire-tmp, cache, SQLite database, dan arsip backup lama agar tidak menggandakan file besar/sensitif.</li>
            <li>Setiap aksi cache, backup, unduh, dan hapus dicatat ke activity log dengan pelakunya.</li>
            <li>Jangan menjalankan <code>storage:link</code>; file sensitif harus tetap di disk private.</li>
        </ul>

        <h3 class="mt-5 font-bold text-slate-900">Common issues</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><strong>GPS gagal:</strong> pastikan HTTPS/localhost, izin lokasi aktif, dan akurasi GPS memadai.</li>
            <li><strong>File tidak tampil:</strong> pastikan file berada di disk <code>local</code>, path database sesuai, dan symlink <code>public/storage</code> tidak dibuat.</li>
            <li><strong>Perubahan config tidak terbaca:</strong> bersihkan config cache lewat menu Kelola Cache.</li>
            <li><strong>Data master tidak bisa dihapus:</strong> masih dipakai relasi; nonaktifkan lewat kolom Aktif.</li>
            <li><strong>Pegawai ganda setelah import:</strong> jalankan <code>php artisan simpeg:repair-employee-duplicates</code> untuk memeriksa, lalu <code>--apply</code> untuk memperbaiki pemetaan user dan baris duplikat tanpa data terkait.</li>
        </ul>
    </div>
</div>
