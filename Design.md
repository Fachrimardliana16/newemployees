# Design.md — Sistem Desain Biru–Putih & Arsitektur PWA SIMPEG PDAM Purbalingga

**Produk:** SIMPEG — Perumda Air Minum Tirta Perwira (PDAM Purbalingga)  
**Target Aplikasi:** `d:\DATA\KERJA\PROJECT IT\newemployees` (Livewire 3 + Blade + Tailwind CSS v4)  
**Dokumen Terkait:** [PRD.md](PRD.md) | [AUDIT_REPORT.md](docs/AUDIT_REPORT.md) | [LAPORAN_REFACTORING_DAN_PARITAS_CRUD.md](LAPORAN_REFACTORING_DAN_PARITAS_CRUD.md)  
**Versi:** 1.4  
**Tanggal:** 30 Desember 2026

---

## 1. Prinsip Desain & Identitas Visual

Tema visual **"Tirta Perwira Blue & Crisp White"** terinspirasi dari karakter air bersih yang jernih, modern, profesional, dan tepercaya.

### 1.1 Empat Prinsip Inti
1. **Jernih & Tenang (Clarity First):** Permukaan dominan putih bersih dan abu-abu biru sangat lembut (`slate-50/100`), minim ornamentasi berlebihan agar data kepegawaian yang padat mudah dipindai.
2. **Proporsi Warna 60–30–10:**
   - **60% Putih & Ice Slate:** Canvas halaman (`#F8FAFC` / `#F1F5F9`), kartu (`#FFFFFF`), topbar (`#FFFFFF`), modal & form.
   - **30% Biru Korporat:** Sidebar navigasi (`#1E3A8A` → `#1D4ED8`), tombol aksi utama (`#2563EB`), link aktif, focus ring, FAB presensi, dan aksen header profil.
   - **10% Aksen Semantik:** Emerald (sukses/hadir/disetujui), Amber (pending/peringatan/terlambat), Rose (error/alpa/ditolak/hapus), Sky (informasi/dinas luar/proses).
3. **Satu UI untuk Semua Layar (Mobile-First, Desktop-Strong):** Dirancang nyaman dioperasikan satu tangan oleh pegawai lapangan di layar 360px, namun tetap padat, efisien, dan tajam di layar desktop 1440px+ untuk tim HR/Admin.
4. **Identitas Konsisten:** Nama merek resmi yang digunakan di seluruh aplikasi, sidebar, login, manifest PWA, dan kop PDF adalah **Perumda Air Minum Tirta Perwira** (perbaiki typo `Tirta Periwra 2026` di `components/panel/sidebar.blade.php:83`).

---

## 2. Design Tokens (Tailwind CSS v4 `@theme`)

Token didefinisikan di `resources/css/app.css` agar konsisten di seluruh komponen Livewire, Blade, dan fallback offline:

```css
@theme {
    /* Tipografi (Self-Hosted via @fontsource-variable/plus-jakarta-sans) */
    --font-sans: 'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;

    /* Brand Blue — Tirta Perwira */
    --color-brand-50:  #EFF6FF; /* Tint latar badge/hover sangat lembut */
    --color-brand-100: #DBEAFE; /* Focus ring & active soft surface */
    --color-brand-200: #BFDBFE; /* Border accent aktif */
    --color-brand-300: #93C5FD; /* Ikon aktif di latar biru gelap */
    --color-brand-400: #60A5FA; /* Dekoratif & grafik sekunder */
    --color-brand-500: #3B82F6; /* Focus border & highlight */
    --color-brand-600: #2563EB; /* Primary button & FAB */
    --color-brand-700: #1D4ED8; /* Primary hover, theme_color PWA, teks brand */
    --color-brand-800: #1E40AF; /* Sidebar utama */
    --color-brand-900: #1E3A8A; /* Sidebar gradient & header hero gelap */
    --color-brand-950: #172554; /* Deep anchor / kontras tinggi */

    /* Surface & Netral */
    --color-surface-canvas: #F4F7FB; /* Latar belakang ice-blue sangat lembut agar kartu putih menonjol */
    --color-surface-subtle: #F8FAFC; /* Header tabel sekunder / zebra / area upload */
    --color-surface-card:   #FFFFFF; /* Kartu, modal, topbar */
    --color-surface-input:  #F8FAFC; /* Input well lembut saat istirahat, putih bersih saat fokus */
    --color-border-default: #E2E8F0; /* Garis pemisah & border kartu (slate-200) */
    --color-border-input:   #CBD5E1; /* Border kontrol input (slate-300) */

    /* Radius */
    --radius-control: 0.75rem; /* 12px — input, button, dropdown item */
    --radius-card:    1.5rem;  /* 24px — card desktop (`sm:rounded-3xl`, mobile `rounded-2xl`) */
    --radius-sheet:   1.5rem;  /* 24px — bottom sheet mobile & modal dialog (`rounded-3xl`) */
}
```

### 2.1 Sistem Dual-Theme (Light Mode, Dark Mode & System Auto)

Aplikasi mendukung penuh **3 mode tema** (`Sistem / Auto`, `Terang`, `Gelap`) yang selaras dengan identitas **Tirta Perwira Blue**. Default mengikuti preferensi OS (`prefers-color-scheme`), dapat diubah kapan saja via tombol cepat di Topbar / halaman Login (2-state comfort toggle) maupun segmented control 3-state di dropdown profil.

| Token Semantik | Light Mode | Dark Mode | Penggunaan |
|---|---|---|---|
| `--color-surface-canvas` | `#F4F7FB` | `#0B1324` | Latar belakang utama aplikasi |
| `--color-surface-card` | `#FFFFFF` | `#111C33` | Kartu KPI, tabel, kontainer utama |
| `--color-surface-subtle` | `#F8FAFC` | `#162440` | Permukaan sekunder, header list, toolbar |
| `--color-surface-elevated` | `#FFFFFF` | `#182745` | Modal sheet, dropdown, popover |
| `--color-surface-input` | `#F8FAFC` | `#0E172A` | Input well saat istirahat |
| `--color-surface-input-focus` | `#FFFFFF` | `#14223D` | Input saat hover/fokus |
| `--color-surface-table-head` | `#F3F7FE` | `#15233E` | Header sticky `.panel-table` |
| `--color-surface-table-row-hover` | `rgb(239 246 255 / 0.65)` | `rgb(30 58 138 / 0.28)` | Hover baris tabel |
| `--color-border-default` | `#E2E8F0` | `#233454` | Border kartu & pemisah |
| `--color-border-subtle` | `#F1F5F9` | `#1B2A47` | Divider internal |
| `--color-border-input` | `#CBD5E1` | `#31476E` | Border kontrol form & tombol sekunder |
| `--color-border-brand` | `#BFDBFE` | `#284D8F` | Border aksen biru, modal, dropdown |
| `--color-text-primary` | `#0F172A` | `#F1F5F9` | Judul & teks utama |
| `--color-text-secondary` | `#334155` | `#CBD5E1` | Label & isi tabel |
| `--color-text-muted` | `#64748B` | `#94A3B8` | Caption, hint, metadata |
| `--color-brand-accent` | `#2563EB` | `#3B82F6` | Tombol primer & `accent-color` |
| `--color-brand-hover` | `#1D4ED8` | `#2563EB` | Hover tombol primer |
| `--color-brand-soft-bg` | `#EFF6FF` | `#172A4F` | Latar tombol soft, badge brand, hover menu |
| `--color-brand-soft-text` | `#1D4ED8` | `#93C5FD` | Teks aksen biru di permukaan soft |
| `--color-focus-outline` | `#2563EB` | `#60A5FA` | Outline keyboard `:focus-visible` |
| `--color-scrollbar-track` / `thumb` | `transparent` / `rgb(148 163 184 / 0.45)` | `transparent` / `rgb(148 163 184 / 0.34)` | Scrollbar tipis modern (`scrollbar-width: thin`, tanpa panah kaku & tanpa transisi) |
| `--color-dropdown-hover-bg` / `text` | `#DBEAFE` / `#1E3A8A` | `#223D73` / `#F8FAFC` | Highlight latar penuh item dropdown saat hover/navigasi keyboard |

**Aturan Implementasi Dual-Theme:**
- **Deklarasi Root & Anti-FOUC:** `<meta name="color-scheme" content="light dark">` di `<head>` diikuti skrip inline blocking singkat yang membaca `localStorage('color-scheme')` dan menyetel `content`, `data-theme`, serta `data-resolved-theme`. CSS `:root` memakai `color-scheme: light dark` dan memetakan balik `<meta>` melalui `:root:has(> head > meta[name="color-scheme"][content="..."])` + fallback `[data-resolved-theme="..."]`.
- **Tokens via `light-dark()` + Fallback:** Semua token menggunakan `light-dark(var(--...-light), var(--...-dark))` di dalam `@supports`, disertai fallback `@media (prefers-color-scheme: dark)`.
- **UX Toggle & Sinkronisasi Lintas Tab:**
  - *Quick toggle* (`.panel-btn-icon`) di Topbar & Login memakai logika **two-state comfort toggle**: jika target sama dengan tema OS saat ini, key `localStorage` dihapus agar kembali mengikuti OS secara otomatis.
  - *Segmented control 3-state* (`Sistem` | `Terang` | `Gelap`) berada di dropdown profil Topbar dan menampilkan status resolved OS (`Auto (Terang)` / `Auto (Gelap)`).
  - Event `storage` menyinkronkan perubahan tema antar tab secara langsung.
- **Pengecualian Wajib:** Sidebar biru (`#panel-sidebar`), wadah logo PDAM (`.preserve-light`), tombol hero di atas gradien biru (`.panel-btn-on-dark`, `.panel-btn-ghost-on-dark`), tombol solid semantik, dan seluruh template cetak A4 (`@media print` / `resources/views/print/*` dengan `<meta name="color-scheme" content="light">`) **selalu mempertahankan kontras tinggi**.
- **Halaman Offline (`public/offline.html`):** Turut mendukung `color-scheme: light dark` dan `light-dark()` agar selaras dengan preferensi tema pengguna.

### 2.2 Token Warna Semantik (WCAG AA ≥ 4.5:1)

| Makna | Background | Teks | Border | Contoh Penggunaan |
|---|---|---|---|---|
| **Brand / Info** | `#EFF6FF` (`brand-50`) | `#1D4ED8` (`brand-700`) | `#BFDBFE` (`brand-200`) | Role badge, status `Proses`, `Dinas Luar`, tab aktif |
| **Success** | `#ECFDF5` (`emerald-50`) | `#047857` (`emerald-700`) | `#A7F3D0` (`emerald-200`) | `Hadir`, `Tepat Waktu`, `Disetujui`, `Aktif`, `Selesai`, `Realisasi` |
| **Warning** | `#FFFBEB` (`amber-50`) | `#B45309` (`amber-700`) | `#FDE68A` (`amber-200`) | `Pending`, `Terlambat`, `Pulang Awal`, `Usulan`, `Akan Berakhir` |
| **Danger** | `#FFF1F2` (`rose-50`) | `#BE123C` (`rose-700`) | `#FECDD3` (`rose-200`) | `Alpa`, `Ditolak`, `Non-Aktif`, `Error`, `Hapus`, `Fake GPS` |
| **Neutral / Draft** | `#F1F5F9` (`slate-100`) | `#475569` (`slate-600`) | `#CBD5E1` (`slate-300`) | `Draft`, `Arsip`, `Tidak Ada Data` |

### 2.3 Skala Tipografi
Seluruh angka keuangan, NIPPAM, PIN, jam live, dan KPI wajib memakai `tabular-nums` agar kolom sejajar vertikal.

| Level | Kelas Tailwind | Ukuran / Line-Height | Bobot | Penggunaan |
|---|---|---|---|---|
| Display / Hero | `text-2xl sm:text-3xl tracking-tight` | 24px / 30px | `700` Bold | Jam live presensi, total Take Home Pay, judul login |
| Page Title | `text-xl sm:text-2xl tracking-tight` | 20px / 24px | `700` Bold | Judul utama setiap halaman |
| Section Heading | `text-base sm:text-lg` | 16px / 18px | `700` Bold | Judul seksi form/detail/grafik |
| Card Title / KPI Value | `text-2xl tabular-nums` | 24px | `800` ExtraBold | Angka statistik KPI |
| Body | `text-sm leading-relaxed` | 14px / 22px | `400–500` | Paragraf, sel tabel, isi form |
| Label / Button | `text-sm` | 14px | `600` SemiBold | Label input, teks tombol, item navigasi |
| Caption / Helper | `text-xs` | 12px | `400–500` | Hint input, timestamp, subtitle |
| Overline / Table Head | `text-[11px] uppercase tracking-wider` | 11px | `700` Bold | Header kolom tabel, judul grup sidebar, label kartu mobile |

### 2.4 Elevation (Shadow) & Z-Index Layering
- **Shadow Card:** `shadow-sm` (`0 1px 2px rgba(15, 23, 42, 0.05)`) + `border border-slate-200`.
- **Shadow Dropdown / Popover:** `shadow-xl` (`0 20px 25px -5px rgba(15, 23, 42, 0.1)`) + `border border-slate-200`.
- **Shadow Bottom Nav:** `shadow-[0_-6px_24px_rgba(15,23,42,0.08)]`.
- **Shadow FAB Presensi:** `shadow-lg shadow-brand-600/35 ring-4 ring-white`.

| Layer | Z-Index | Elemen |
|---|---|---|
| Konten & Tabel Sticky | `z-10`–`z-20` | Sticky `<thead>`, kartu normal |
| Topbar Sticky | `z-30` | Header aplikasi putih (`h-16` / `h-14` mobile) |
| Bottom Navigation | `z-40` | Navigasi bawah mobile (panel pegawai) |
| Sidebar Backdrop | `z-[45]` | Overlay blur gelap di mobile/tablet |
| Sidebar Drawer / Fixed | `z-50` | Sidebar biru utama |
| Modal / Bottom-Sheet | `z-[60]` | Dialog konfirmasi, form modal, modal laporan harian |
| Dropdown Portal / Toast | `z-[70]` | `search-select` fixed panel, notifikasi toast |

---

## 3. Sistem Layout Multi-Device

| Viewport | Breakpoint | Sidebar | Bottom Nav | Grid KPI | Tabel |
|---|---|---|---|---|---|
| **Mobile** | `< 768px` (uji: 360px, 390px) | Slide-over drawer (hamburger) | **Aktif** (5 tombol + FAB tengah untuk `user`; ringkas opsional untuk `admin`/`employee`) | 2 kolom (`grid-cols-2 gap-3`) | Auto-stack menjadi **daftar kartu** (`.panel-table`) |
| **Tablet** | `768px–1023px` (uji: 768px) | Slide-over drawer (hamburger) | Aktif untuk `user` | 2–3 kolom | Scroll horizontal rapi atau stack |
| **Desktop** | `1024px–1279px` (uji: 1024px) | Fixed **collapsible** (`288px` / `80px`) | Nonaktif (`lg:hidden`) | 4 kolom | Tabel penuh sticky header |
| **Wide** | `≥ 1280px` (uji: 1440px, 1920px) | Fixed **collapsible** (`288px` / `80px`) | Nonaktif | 4 kolom | Tabel penuh (`max-w-[1440px]` untuk halaman tabel HR padat) |

### 3.1 Sidebar Biru (`components/panel/sidebar.blade.php`)
- **Warna:** Gradient vertikal halus `bg-gradient-to-b from-brand-900 via-brand-800 to-brand-900` dengan border kanan `border-brand-700/40`.
- **Header Brand:** Logo PDAM dalam wadah putih bersih (`bg-white rounded-xl p-1.5 shadow-sm`), teks `SIMPEG` + subtitle `Tirta Perwira`.
- **Item Menu Aktif:** Pill putih transparan tegas (`bg-white text-brand-800 shadow-sm font-semibold`) atau `bg-white/15 text-white border-l-4 border-white` (pilih satu konsisten — rekomendasi: **solid putih + teks `brand-800`** untuk kontras & kesan biru-putih paling tajam!).
- **Item Inactive:** `text-blue-100/85 hover:bg-white/10 hover:text-white`.
- **Grup Menu:** Label kecil `text-[10px] uppercase tracking-widest text-blue-300/80`.
- **Mode Ciut (Desktop Collapsed, `80px`):** Sembunyikan label & badge teks, tampilkan ikon terpusat + `title`/tooltip saat hover; state disimpan di `localStorage` dan diterapkan via skrip inline di `<head>` untuk mencegah kedipan layout (FOUC).
- **Footer Sidebar:** `Perumda Air Minum Tirta Perwira · 2026`.

### 3.2 Topbar Putih (`layouts/panel.blade.php`)
- `sticky top-0 z-30 h-14 sm:h-16 bg-white/95 backdrop-blur border-b border-slate-200`.
- Kiri: tombol toggle sidebar (desktop) / hamburger (mobile) + judul halaman & breadcrumb/subtitle ringkas.
- Kanan: indikator offline compact (jika offline), badge panel/role (`hidden md:inline-flex`), lonceng notifikasi (`notification-bell`), dan dropdown profil (Profil Saya, Pengaturan Notifikasi, Pindah Panel khusus user multi-panel, Instal Aplikasi PWA, Keluar).

---

## 4. Katalog Komponen UI & Standar Interaksi (`resources/views/components/panel/*`)

### 4.1 Standar Aturan Button, Hover, Focus, Press & Row Actions

Seluruh tombol dan aksi tabel **wajib** memakai kelas sistem desain di `resources/css/app.css`. **Dilarang** menimpa warna tombol secara ad-hoc (mis. `panel-btn-primary bg-rose-600`) atau mencampur kelas `blue-*` mentah di luar token `brand-*`.

| Kelas | Fungsi & Pemakaian | Hover (`@media (hover: hover)`) | Active / Press | Disabled |
|---|---|---|---|---|
| `.panel-btn-primary` | Aksi utama halaman/form (`Simpan`, `Masuk`, `+ Tambah`) | `--color-brand-hover` + shadow biru lebih dalam | `scale: 0.975` | `opacity: 0.55`, non-interaktif |
| `.panel-btn-secondary` | Aksi netral (`Batal`, `Unduh`, `Filter`, `Tutup`) | Tint `--color-brand-soft-bg`, border `--color-border-brand`, teks `--color-brand-soft-text` | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-soft` | Aksi sekunder beraksen (`Filter aktif`, `Instal PWA`) | `--color-brand-soft-hover` | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-success` | Konfirmasi positif (`Setujui`, `Terapkan`) | `#047857` + shadow emerald | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-warning` | Aksi peringatan terkonfirmasi | `#B45309` + shadow amber | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-danger` | Konfirmasi destruktif solid (`Ya, hapus`, `Ya, bersihkan`) | `#BE123C` + shadow rose | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-danger-soft` | Aksi destruktif sekunder (`Hapus terpilih` bulk toolbar) | `--color-danger-soft-hover` | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-ghost` | Aksi minimal tanpa border | `--color-surface-subtle` + teks primer | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-icon` | Tombol ikon persegi `40×40px` (Toggle Sidebar, Theme, Bell) | Tint `--color-brand-soft-bg` + border brand | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-on-dark` | CTA utama di atas hero gradien biru (`Rekam Kehadiran`) | `#EFF6FF` + lift shadow (tetap terang di Dark Mode) | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-ghost-on-dark` | CTA sekunder di atas hero gradien biru (`Absensi Saya`) | `bg-white/24` + border `white/45` | `scale: 0.975` | `opacity: 0.55` |
| `.panel-btn-sm` | Modifier ukuran kompak untuk toolbar/bulk/toast | Mengikuti varian induknya | `scale: 0.975` | `opacity: 0.55` |

**Aksi Baris Tabel (`.panel-action`):**

| Kelas | Kegunaan |
|---|---|
| `.panel-action .panel-action-primary` | `Edit`, `Detail`, `PDF`, `Unduh`, `Pilih semua` |
| `.panel-action .panel-action-neutral` | `Lihat`, `Cetak`, `Arsip TTD`, `Kunjungan`, `Bersihkan` |
| `.panel-action .panel-action-success` | `Pulihkan`, `Selesaikan`, `Terapkan` |
| `.panel-action .panel-action-warning` | Aksi butuh perhatian |
| `.panel-action .panel-action-danger` | `Hapus`, `Tolak` |

**Aturan State Interaksi Komposabel:**
- **Hover:** Selalu dibungkus `@media (hover: hover)` agar perangkat sentuh tidak mengalami *sticky hover*.
- **Focus-Visible:** Semua elemen interaktif menampilkan `outline: 2px solid var(--color-focus-outline); outline-offset: 2px` hanya saat navigasi keyboard (tidak muncul saat klik mouse). Dalam `@media (forced-colors: active)`, outline berubah ke `CanvasText`.
- **Press Feedback:** `scale: 0.975` (tombol) / `0.965` (aksi tabel) dengan durasi `120ms`.
- **Loading State:** `wire:loading` menampilkan spinner SVG halus + `disabled`.

2. **Form Inputs, Checkbox Tiles & `x-panel.search-select` (High-Contrast Dropdown):**
   - Input/Textarea/Select (`.panel-input`): *tinted input well* (`bg-slate-50/80 border-slate-200/90 rounded-xl py-2.5 px-3.5 text-sm`), berubah menjadi putih bersih + border `brand-300` saat hover, dan `bg-white border-brand-500 ring-4 ring-brand-100` saat fokus. Error state: `border-rose-400 focus:ring-rose-100` + pesan kecil `text-xs text-rose-600`.
   - Checkbox & toggle di dalam form/modal menggunakan `.panel-check-tile` (kartu pill interaktif lembut yang berubah ke tint biru `bg-brand-50 border-brand-400 text-brand-900` saat dicentang via `:has(:checked)`).
   - Wajib pasangan `<label for="...">` dan `id="..."` yang cocok.
   - **Dropdown `.panel-dropdown` & `x-panel.search-select`:**
     - `x-panel.search-select` **wajib** memakai **`x-teleport="body"`** dengan `position: fixed` dan kalkulasi viewport dinamis (`positionPanel()`: auto-flip ke atas bila ruang bawah sempit, clamped horizontal, re-position saat scroll container) agar **tidak pernah terpotong atau meleset di dalam modal** akibat CSS `transform`/`overflow-y: auto`.
     - Keyframe modal (`.panel-modal-sheet`) berakhir di `transform: none` agar tidak meninggalkan containing block permanen.
     - Kontainer berbingkai kontras biru lembut: `.panel-dropdown` + `.panel-dropdown-header` (gradien adaptif Light/Dark) + `.panel-dropdown-search-wrap`.
     - **Kontras state opsi (full-row background highlight):**
       - Opsi standar & menu aksi (`.panel-dropdown-item`): saat hover maupun navigasi keyboard (`.panel-dropdown-item-active`), seluruh baris berubah ke **`--color-dropdown-hover-bg` (`#DBEAFE` Light / `#223D73` Dark)** dengan teks **`--color-dropdown-hover-text` (`#1E3A8A` Light / `#F8FAFC` Dark)** — bukan hanya teks yang berubah warna.
       - Opsi terpilih (`.panel-dropdown-item-selected`): solid **`--color-brand-accent` (`#2563EB` Light / `#3B82F6` Dark) + teks putih `#FFFFFF`** dengan ikon centang putih (tetap kontras meski di-hover).
       - Aksi destruktif (`.panel-dropdown-item-danger`): teks & latar rose lembut adaptif Light/Dark.
     - Dropdown profil topbar, lonceng notifikasi, dan menu Laporan/Import pegawai mengikuti kontrak `.panel-dropdown-*` yang sama.
   - File Upload Dropzone: area garis putus biru lembut (`border-dashed border-brand-200 bg-brand-50/40 hover:bg-brand-50/70`), tombol `file:` solid biru `bg-brand-600 text-white`, menampilkan format & ukuran maksimal yang diizinkan.

3. **KPI / Stat Cards:**
   - Kartu putih lembut `.panel-card`: `rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-[0_1px_3px_rgba(15,23,42,0.04),0_8px_24px_-8px_rgba(30,58,138,0.08)]`.
   - Baris atas: label uppercase kecil + icon container bulat/rounded (`h-10 w-10 bg-brand-50 text-brand-700` atau warna semantik).
   - Nilai utama: `text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums`.
   - Baris bawah: keterangan/tren kontekstual (`text-xs text-slate-500`), tanpa sparkline dummy.

4. **Data Table & Responsive Card-Stack (`.panel-table`):**
   - **Desktop (`≥ 768px`):** Dalam `panel-card overflow-hidden` → wrapper `overflow-x-auto` (`tabindex="0" role="region"`). Header sticky memakai tint biru lembut (`#F3F7FE`, border bawah `#DBEAFE`, teks `#334155`). Baris memiliki transisi warna halus dengan hover `#EFF6FF` transparan (`55%`).
   - **Mobile (`< 768px`):** Setiap `<tr>` menjadi kartu terpisah dengan padding rapi, `border-b border-slate-200`, tiap `<td>` menampilkan label kolom otomatis dari `data-label` (kiri uppercase abu-abu) dan nilai (kanan). Baris aksi di bagian bawah rata kanan dengan tombol sentuh minimal `40px`.
   - Pagination footer: ringkasan jumlah (`Menampilkan 1–15 dari 120`), selector per-page (15/25/50), tombol halaman responsif.

5. **Filter Toolbar:**
   - Toolbar ringkas di atas tabel: kolom cari cepat (desktop) + tombol **Filter** (`bg-white border border-slate-200`, berubah ke `.panel-btn-soft` saat ada filter aktif dengan badge jumlah) + tombol aksi utama (`+ Tambah` biru).
   - Panel filter collapsible (`x-collapse`/transition) di bawah toolbar; tampilkan **active filter chips** biru lembut yang bisa ditutup satu-satu + tombol `Reset Filter`.

6. **Tabs (`.panel-tabs` / `.panel-tab`):**
   - Horizontal scrollable (`overflow-x-auto no-scrollbar`), tab aktif memakai `text-brand-700 border-b-2 border-brand-600 bg-brand-50/50 font-semibold`, tab nonaktif `text-slate-500 hover:text-slate-800`.

7. **Modals & Bottom-Sheet (`.panel-modal-backdrop` / `.panel-modal-sheet`):**
   - **Animasi halus & kurva natural (`cubic-bezier(0.16, 1, 0.3, 1)`):**
     - Backdrop: fade-in `200ms` (`bg-slate-950/45 backdrop-blur-sm`).
     - Mobile (`< 640px`): slide-up bottom-sheet `260ms` (`translateY(28px) → 0`), sudut `rounded-t-3xl`, drag-handle pill (`h-1 w-10 bg-slate-200`), padding aman `env(safe-area-inset-bottom)`.
     - Desktop (`≥ 640px`): centered dialog subtle pop-in `220ms` (`translateY(10px) scale(0.97) → 0 scale(1)`), sudut `rounded-3xl`, border `brand-100/80`, bayangan lembut `shadow-2xl shadow-brand-950/20`.
     - Wajib menghormati `@media (prefers-reduced-motion: reduce)` untuk mengurangi durasi transisi.
   - **Struktur internal konsisten:** `.panel-modal-header` (judul, subjudul singkat, tombol tutup `×` ber-`aria-label`) + area konten `overscroll-contain` + `.panel-modal-footer` (garis pemisah tipis, tombol batal sekunder di kiri / primer atau danger di kanan).

8. **Badges, Alerts, Toast & Empty States:**
   - Status badge pill (`rounded-full px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1.5`) dengan dot kecil opsional.
   - Toast notifikasi pojok kanan atas (desktop) / atas-tengah di bawah header (mobile) — wajib render pesan via **`textContent`** (aman XSS).
   - Empty state: ikon line dalam lingkaran biru muda `bg-brand-50`, judul singkat jelas, kalimat penjelasan, dan tombol aksi primer opsional.
   - Skeleton loader: `animate-pulse bg-slate-200/80 rounded-lg` untuk widget dashboard & lazy tab.

9. **Komponen Khusus HR:**
   - **Camera + GPS Attendance Card:**
     - Viewfinder kamera `aspect-[3/4] sm:aspect-[4/3]` dengan bingkai panduan wajah oval putih transparan (`border-2 border-dashed border-white/70`), tombol shutter besar biru-putih, tombol ulangi foto.
     - Status GPS pill: menampilkan indikator multi-sampling (`Mengunci lokasi 2/3...`), akurasi (`±12 m`), jarak ke kantor (`45 m dari Kantor Pusat`), badge status (`Dalam Radius` hijau / `Di Luar Radius` merah).
     - Selector status absensi berbentuk pill radio (`Masuk`, `Pulang`, `Lembur Masuk`, `Lembur Pulang`, `Dinas Luar`) yang hanya menampilkan status valid sesuai jadwal.
     - Pada `check_out`/`ot_out`, muncul bottom-sheet/modal laporan harian sebelum submit final.
   - **Leaflet Geofence Map Picker:** Peta interaktif dengan pin biru + lingkaran radius transparan `brand-600/20`, sinkron dua arah dengan input latitude/longitude/radius.
   - **Approval Timeline:** Garis vertikal biru/abu-abu dengan simpul status (`Diajukan` → `Menunggu` → `Disetujui/Ditolak`), tanggal, aktor, dan catatan.
   - **Standar Cetak / PDF A4 (`resources/views/print/*`):** Kop surat resmi **Perumda Air Minum Tirta Perwira Kabupaten Purbalingga** dengan aksen garis biru korporat (`#1D4ED8`) & hitam cetak tajam, margin 15mm, header tabel berulang (`thead { display: table-header-group; }`), footer nomor halaman & waktu cetak.

### 4.2 Pola UI Operasional & Paritas CRUD (Phase 5A–5E)

Standar pola tambahan yang diterapkan merata di seluruh modul CRUD agar perilaku bisnis dari `employeeapp` konsisten dan rapi secara visual:

1. **Multi-Tab Reactive Forms:** Form berkolom padat seperti `Employees\Form` (5 tab: Pribadi, Kepegawaian, Finansial, Keluarga/Kontak, Dokumen) dan `Recruitment\Applications\Form` menggunakan tab `.panel-tabs` horizontal scrollable dengan estimasi finansial live (gaji pokok, tunjangan, potongan) yang otomatis diperbarui saat golongan/MKG/jabatan berubah.
2. **Workflow Counter Pill Tabs:** Modul berbasis status (`pengangkatan`, `mutasi`, `kgb`, `kenaikan-golongan`, `promosi-demosi`, `pensiun`, `Lamaran Kerja`) menampilkan filter cepat berbentuk pil dengan penghitung jumlah (`Semua`, `Usulan`, `Realisasi`). Tab aktif menggunakan `bg-brand-600 text-white shadow-sm`, tab nonaktif memakai surface kartu lembut + border netral.
3. **Dynamic Inline Repeaters & Ringkasan Biaya Otomatis:** Pada `StaffLetters\Index` (`tugas` & `dinas`), baris `additionalEmployees` dan `buktiRealisasi` memakai kartu repeater responsif (tambah/hapus baris, dropdown pegawai, upload `foto_bukti` ke disk `local`). Khusus `dinas`, kartu **Ringkasan Biaya Otomatis** (`bg-brand-50/50 border-brand-200`) menampilkan durasi hari, jumlah peserta, uang saku SHS, dan total biaya secara live.
4. **Modal Sub-CRUD Bertab & Rincian:**
   - **Tunjangan & Potongan Jabatan** (`MasterData\Index` modul `jabatan`): modal 2 tab (`Tunjangan` / `Potongan`) dengan form inline tambah/ubah + tabel daftar.
   - **Tunjangan & Potongan Pegawai** (`Employees\Show` tab `Finansial`): modal tambah/ubah inline.
   - **Rincian Komponen Payroll** (`Payroll\Index` & `StaffCrud\Index` modul `payroll`): menampilkan kartu ringkasan Gaji Kotor/Potongan/Bersih, grid kehadiran 5 kolom, serta tabel komponen `EmployeePayrollDetail` dengan badge semantik (`Pendapatan`, `Bonus`, `Potongan`).
5. **Monitoring & Kontrol Mesin ADMS:** Modul `mesin-absensi` menampilkan badge status `online_badge` (`Online` emerald / `Offline` rose), label `time_drift_label`, filter kondisi (`online` / `drift > 20d`), tombol perintah jarak jauh (`Tarik Data`, `Tarik User`, `Restart/Jam`, `Set Waktu`, `Cek Info`), serta modal **Log Komunikasi** 50 entri terbaru.
6. **Panel Skor Kriteria Kinerja:** Pada `penilaian-kinerja`, blok 5 kolom `criteriaScores` (`Kualitas Kerja`, `Kuantitas Kerja`, `Kedisiplinan`, `Kerjasama`, `Inisiatif`, skala 0–100) menghitung otomatis rata-rata `total_score` dan `performance_grade` (`A–E`).
7. **Standar Kompilasi Blade (`@php` Block Rule):** Dilarang mencampur directive inline `@php(...)` dengan blok multiline `@php ... @endphp` dalam satu file Blade (mencegah collision parser `compileRawPhp` pada Laravel). Selalu gunakan blok `@php ...; @endphp`.

---

## 5. Blueprint Layar Utama

### 5.1 Halaman Login (`/panel/login`)
- **Desktop (Split 2 Kolom):**
```text
+-------------------------------+-----------------------------------+
|  [Gradient Biru 900 -> 700]   |          [Putih Bersih]           |
|                               |                                   |
|   [Logo PDAM - wadah putih]   |   Masuk ke SIMPEG                 |
|   Perumda Air Minum           |   Gunakan email atau username     |
|   Tirta Perwira               |                                   |
|                               |   [ Email / Username          ]   |
|   Sistem Informasi            |   [ Password            (mata)]   |
|   Manajemen Kepegawaian       |   [x] Ingat saya                  |
|                               |                                   |
|   • Absensi GPS & Mesin       |   [      Masuk ke Sistem      ]   |
|   • Layanan Mandiri Pegawai   |                                   |
|   • Karir, Surat & Payroll    |   [i] Bantuan akun: hubungi HR    |
|                               |                                   |
|   © 2026 PDAM Purbalingga     |   [+ Instal Aplikasi (jika PWA)]  |
+-------------------------------+-----------------------------------+
```
- **Mobile:** Header biru kompak melengkung di bawah (`rounded-b-3xl`) berisi logo + judul singkat, diikuti kartu form putih terangkat (`-mt-6 rounded-2xl shadow-lg`), tanpa scroll horizontal.

### 5.2 Dashboard Pegawai (`/panel/user`)
```text
+--------------------------------------------------+
| [≡] Dashboard                [● Offline?] [🔔][A]|
+--------------------------------------------------+
| +----------------------------------------------+ |
| | [Hero Gradient Biru]         08:21:45 WIB    | |
| | Selamat pagi, Budi Santoso   Sel, 29 Des     | |
| | Status hari ini: Belum Absen Masuk           | |
| | [ 📸 Rekam Kehadiran Sekarang ]  [Lihat Log] | |
| +----------------------------------------------+ |
| +-----------------------+ +--------------------+ |
| | Hadir Bulan Ini   18  | | Terlambat        1 | |
| +-----------------------+ +--------------------+ |
| +-----------------------+ +--------------------+ |
| | Izin / Cuti        2  | | Alpa             0 | |
| +-----------------------+ +--------------------+ |
| Menu Cepat (grid 3/4 kolom):                     |
| [Absensi] [Izin] [Lap.Harian] [Dokumen]          |
| [Keluarga] [Pelatihan] [Surat] [Pensiun]         |
|                                                  |
| Riwayat Presensi Terbaru (5 kartu)               |
+--------------------------------------------------+
|  [Beranda] [Dokumen] (📸 Absen) [Surat] [Profil] |  <- Bottom Nav (<1024px)
+--------------------------------------------------+
```

### 5.3 Dashboard Kepegawaian & Admin (`/panel/employee`, `/panel/admin`)
```text
+----------+--------------------------------------------------------------------+
| [Sidebar | [≡] Dashboard Kepegawaian                       [🔔] [Avatar v]   |
|  Biru]   +--------------------------------------------------------------------+
|          | [ Total Pegawai ] [ Hadir Hari Ini ] [ Izin Pending ] [ Kontrak ] |
| • Dash   |      184               162 (88%)            4              7       |
| • Pegaw  +----------------------------------+---------------------------------+
| • Absen  | Tren Kehadiran 14 Hari (SVG)     | Komposisi Status Pegawai (Donut)|
| • Izin   +----------------------------------+---------------------------------+
| • Surat  | Perlu Tindakan (Izin / Lamaran / Kontrak / Dokumen Kedaluwarsa)    |
| • Payr   | • Izin Cuti — Siti Rahayu (2 hari)              [Lihat & Proses]  |
| • Master +--------------------------------------------------------------------+
```

### 5.4 Detail Pegawai (`/panel/employee/pegawai/{id}`)
- Header kartu profil biru-putih: avatar/foto (auth route, lazy) + nama + NIPPAM/PIN + jabatan + unit kerja + badge status + ring progress kelengkapan data + tombol `Edit` & `Cetak Profil`.
- Strip `.panel-tabs` horizontal (8 tab dimuat on-demand via Livewire): `Personal` | `Kepegawaian` | `Finansial & Asuransi` | `Riwayat Karir` | `Surat Tugas & SPPD` | `Riwayat Presensi` | `Dokumen` | `Izin & Cuti`.

### 5.5 Rekam Kehadiran (`/panel/user/kehadiran`)
- Dua kolom di desktop (`lg:grid-cols-12`: 7 kolom Kamera+GPS+State, 5 kolom Info Jadwal & Timeline Hari Ini); satu kolom tumpuk rapi di mobile.
- Jika kamera ditolak: tampilkan panduan izin kamera per browser + tombol `Coba Lagi`.

### 5.6 Simulasi & Slip Payroll (`/panel/employee/simulasi-payroll`)
- Form atas: `Pilih Pegawai` (`search-select`) + `Periode Bulan`.
- Ringkasan kartu putih dua kolom (`Pendapatan` hijau/biru vs `Potongan` rose) dengan footer highlight biru (`bg-brand-900 text-white rounded-2xl`): **Gaji Bersih (Take Home Pay)** dalam `tabular-nums` besar + rincian hari kerja/hadir/terlambat/alpa.

---

## 6. Arsitektur PWA (Progressive Web App) Unified

### 6.1 Konfigurasi `public/manifest.json`
```json
{
  "name": "SIMPEG PDAM Purbalingga",
  "short_name": "SIMPEG PDAM",
  "description": "Sistem Informasi Manajemen Kepegawaian Perumda Air Minum Tirta Perwira Kabupaten Purbalingga",
  "start_url": "/panel",
  "scope": "/",
  "display": "standalone",
  "orientation": "any",
  "theme_color": "#1D4ED8",
  "background_color": "#FFFFFF",
  "lang": "id",
  "icons": [
    { "src": "/images/icons/icon-192x192.png", "sizes": "192x192", "type": "image/png", "purpose": "any" },
    { "src": "/images/icons/icon-512x512.png", "sizes": "512x512", "type": "image/png", "purpose": "any" },
    { "src": "/images/icons/icon-maskable-192x192.png", "sizes": "192x192", "type": "image/png", "purpose": "maskable" },
    { "src": "/images/icons/icon-maskable-512x512.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable" }
  ],
  "screenshots": [
    { "src": "/images/screenshots/mobile-dashboard.png", "sizes": "390x844", "type": "image/png", "form_factor": "narrow" },
    { "src": "/images/screenshots/desktop-dashboard.png", "sizes": "1280x720", "type": "image/png", "form_factor": "wide" }
  ],
  "shortcuts": [
    { "name": "Rekam Kehadiran", "short_name": "Absen", "url": "/panel/user/kehadiran", "icons": [{ "src": "/images/icons/icon-192x192.png", "sizes": "192x192" }] },
    { "name": "Ajukan Izin", "short_name": "Izin", "url": "/panel/user/izin/ajukan", "icons": [{ "src": "/images/icons/icon-192x192.png", "sizes": "192x192" }] },
    { "name": "Riwayat Absensi", "short_name": "Riwayat", "url": "/panel/user/absensi-saya", "icons": [{ "src": "/images/icons/icon-192x192.png", "sizes": "192x192" }] }
  ]
}
```
> **Catatan:** Ikon `"any"` dan `"maskable"` **harus dipisah** dan screenshot harus memiliki rasio nyata (`narrow` & `wide`), bukan reuse ikon 512×512.

### 6.2 Meta Tags di `layouts/panel.blade.php` & `layouts/panel-auth.blade.php`
```html
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1D4ED8">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="SIMPEG PDAM">
<link rel="manifest" href="/manifest.json">
<link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
```

### 6.3 Strategi Caching Aman Service Worker (`public/sw.js`)
Dirancang khusus untuk **Laravel + Livewire 3** tanpa membocorkan data PII maupun menyebabkan error CSRF `419`:

| Kategori Request | Strategi | Alasan |
|---|---|---|
| Semua non-GET (`POST`, `PUT`, `PATCH`, `DELETE`) | **Network Only** (bypass SW) | Transaksi form & Livewire update tidak boleh di-cache |
| `/livewire/*`, `/api/*`, `/iclock/*` | **Network Only** | State dinamis Livewire, API Sanctum, & protokol mesin ADMS |
| `/login`, `/panel/login`, `/panel/logout`, `/mobile/login` | **Network Only** | Mencegah token CSRF stale & masalah autentikasi |
| `/image-view/*`, `/storage/*`, `/panel/*/dokumen/*/unduh`, `/panel/*/pegawai/*/foto`, `/panel/*/backup*` | **Network Only** | **Wajib!** Mencegah foto KTP/selfie/dokumen PII tersimpan di Cache Storage lintas sesi |
| Aset hashed Vite `/build/assets/*` (same-origin) | **Cache First** (runtime versioned cache) | Aman permanen karena nama file mengandung hash konten |
| Ikon & logo statis `/images/icons/*`, `/assets/images/*` | **Cache First** (precache/runtime) | Cepat untuk app shell & offline page |
| Navigasi HTML (`request.mode === 'navigate'`) | **Network First** *(tanpa menyimpan HTML ke cache)* → fallback `/offline.html` | Data selalu segar & terautentikasi; saat offline tampil halaman offline biru-putih yang rapi |

### 6.4 Siklus Hidup & UX PWA
- **Registrasi:** Di `resources/js/app.js` pada root scope (`navigator.serviceWorker.register('/sw.js', { scope: '/' })`) hanya pada context aman (HTTPS atau `localhost`).
- **Logout Cache Hygiene:** Saat form logout disubmit, kirim `postMessage({ type: 'CLEAR_RUNTIME_CACHE' })` ke SW agar seluruh cache non-shell dibersihkan.
- **`public/offline.html`:** Desain biru-putih bersih dengan inline SVG (tidak bergantung ikon eksternal yang belum ter-precache), tombol `Coba Muat Ulang`, dan link kembali ke `/panel` tanpa auto-redirect paksa ke `/mobile`.
- **Install UX:** Tangkap event `beforeinstallprompt` untuk menampilkan tombol halus `"Instal Aplikasi"` di halaman login/dropdown profil (Android/Desktop), serta kartu panduan singkat *"Ketuk Share → Tambah ke Layar Utama"* khusus browser iOS Safari.
- **Offline Banner:** Baris ramping amber di bawah header (`Anda sedang offline — menampilkan status koneksi terbatas`) saat event `offline` aktif, otomatis menghilang saat `online`.
- **Update UX:** Saat SW baru aktif (`controllerchange`), tampilkan toast biru *"Versi baru tersedia — Muat ulang"*.
- **Tanpa Custom Pull-to-Refresh:** Hapus handler JS pull-to-refresh lama yang merusak scroll modal; gunakan native browser behavior (`overscroll-behavior-y`).

---

## 7. Aksesibilitas, Performance Budget & Checklist QA

### 7.1 Standar Aksesibilitas (WCAG 2.1 AA)
- Focus ring terlihat pada seluruh elemen interaktif (`focus-visible:ring-4 focus-visible:ring-brand-100 focus-visible:outline-none`).
- Kontras teks ≥ 4.5:1 (normal) dan ≥ 3:1 (teks besar/ikon aktif).
- Navigasi keyboard penuh untuk sidebar, dropdown profil, lonceng notifikasi, `search-select`, tab, dan modal (`Escape` menutup overlay).
- `aria-current="page"` pada menu & item bottom nav aktif; `aria-expanded` & `aria-controls` pada toggle sidebar/filter; `aria-label` pada seluruh icon-only button.
- Hormati `@media (prefers-reduced-motion: reduce)` untuk mematikan transisi/animasi.

### 7.2 Performance Budget
- **CSS Vite (gzipped):** ≤ 35 KB (Tailwind v4 purged). **Tercapai:** `app-DWFFerOA.css` 146.47 kB (**24.29 kB gzip**).
- **JS Vite (gzipped, tanpa Leaflet chunk):** ≤ 45 KB (Leaflet dimuat hanya di halaman peta lokasi kantor via dynamic import). **Tercapai:** `app-DozMjvZK.js` 44.51 kB (**17.64 kB gzip**).
- **Kompilasi Blade:** `view:cache` + `php -l` **`Blade errors: 0`**.
- **Font:** Self-hosted `Plus Jakarta Sans Variable` latin subset; nol permintaan Google Fonts/CDN eksternal.
- **Grafik Dashboard:** SVG ringan/CSS progress ring (tanpa bundle Chart.js berat).
- **Target Lighthouse (Mobile & Desktop):**
  - Performance ≥ **90**
  - Accessibility ≥ **95**
  - Best Practices ≥ **95**
  - PWA Installability: **Pass**

### 7.3 Matrix QA Lintas Viewport (Wajib Sebelum Rilis)
| Viewport | Perangkat Representatif | Skenario Verifikasi |
|---|---|---|
| `360 × 800` | Android Entry | Login, Dashboard Pegawai, Bottom Nav + FAB, Kamera/GPS, Filter & Card-Table, Modal bottom-sheet, Offline page |
| `390 × 844` | iPhone Modern | Safe-area notch & home indicator (`viewport-fit=cover`), iOS install guide, overflow horizontal = 0 |
| `768 × 1024` | Tablet Portrait | Drawer sidebar, grid KPI 2 kolom, form 2 kolom, Detail Pegawai tabs |
| `1280 × 800` | Laptop Standar | Sidebar expanded & collapsed tanpa FOUC, dropdown `search-select` tidak terpotong, cetak PDF A4 |
| `1440 × 900` | Desktop Wide | Kepadatan tabel Data Pegawai/Payroll/Log Mesin, multi-panel switcher, Lighthouse Desktop |
