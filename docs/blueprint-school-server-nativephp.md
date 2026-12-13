# Blueprint Rencana Pengembangan: Local-First School Server (NativePHP)

**Versi Dokumen:** 1.1  
**Tanggal:** 6 Desember 2026  
**Arsitektur Target:** Desktop School Server (`.exe`) + Akses Multi-User Wi-Fi LAN + Opsional Akses Internet (Cloudflare Tunnel)  
**Tech Stack Utama:** Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4 + Laravel Fortify + NativePHP (Desktop) + SQLite (WAL Mode)

---

## 1. Ringkasan Eksekutif

Dokumen ini merupakan cetak biru (_blueprint_) pengembangan dari nol untuk sistem **All-in-One School Server & LMS** berbasis **Local-First Desktop Architecture**. Sistem di-install pada satu komputer/laptop server sekolah sebagai aplikasi desktop (`.exe`), dapat dioperasikan langsung oleh admin di PC tersebut, sekaligus melayani akses simultan dari perangkat guru dan siswa (HP/laptop) melalui jaringan Wi-Fi LAN sekolah tanpa ketergantungan internet.

### Tujuan Utama

- **Instalasi Mudah:** Satu installer desktop (`.exe`) tanpa perlu setup XAMPP/Laragon manual oleh operator sekolah.
- **Offline-First & Multi-User LAN:** Tetap berjalan cepat tanpa internet di jaringan Wi-Fi lokal sekolah.
- **Siap Online (Opsional):** Dapat diekspos ke internet kapan saja via _Cloudflare Tunnel_ (`cloudflared`) tanpa IP publik atau konfigurasi router.
- **Arsitektur Modern & Terstruktur:** Dibangun dari awal dengan **Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4** sehingga ringan, bersih, dan mudah dikembangkan bertahap.

---

## 2. Tech Stack & Dependensi Utama

### 2.1 Komponen Inti Sistem

| Lapisan                  | Teknologi                                         | Peran                                                                                                                      |
| ------------------------ | ------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| **Desktop Wrapper**      | NativePHP (Desktop / Electron)                    | Membungkus Laravel + PHP + SQLite menjadi aplikasi desktop `.exe` dengan System Tray (`MenuBar`) dan native file dialog.   |
| **Backend Framework**    | Laravel 13 + Laravel Fortify                      | Routing, logika bisnis, ORM Eloquent, autentikasi, dan manajemen sesi.                                                     |
| **Frontend Bridge & UI** | Inertia.js + React 19 + TypeScript                | SPA modern dengan server-side routing tanpa perlu menulis REST API terpisah untuk UI utama.                                |
| **Styling & Komponen**   | Tailwind CSS v4 (OKLCh) + shadcn/ui (Radix UI)    | UI konsisten, aksesibel, responsif (mobile-first untuk HP siswa/guru), dengan dukungan tema terang/gelap.                  |
| **Tabel, Form & Chart**  | TanStack Table, React Hook Form + Zod, Recharts   | Tabel data (sort/filter/export), validasi form type-safe, dan grafik analitik sekolah.                                     |
| **Navigasi & UX**        | Command Palette (`Cmd+K`), i18n, Theme Customizer | Pencarian cepat antar halaman, dukungan multi-bahasa (default Indonesia), dan pengaturan tampilan.                         |
| **Database**             | SQLite (`WAL Mode`)                               | Embedded database tanpa server terpisah, cepat untuk baca/tulis bersamaan di LAN.                                          |
| **LAN HTTP Server**      | FrankenPHP (binary)                               | Server HTTP multi-threaded pada `0.0.0.0:3001` agar puluhan–ratusan perangkat LAN dapat mengakses aplikasi secara paralel. |
| **Tunneling (Opsional)** | `cloudflared` (Cloudflare Tunnel)                 | Akses jarak jauh/internet tanpa IP publik.                                                                                 |

### 2.2 Package Khusus Domain Sekolah

- **Impor/Ekspor Excel:** `openspout/openspout` atau `maatwebsite/excel` (impor data siswa, guru, nilai, soal CBT).
- **QR Code & Barcode:** `chillerlan/php-qrcode` (generate kartu siswa/URL server) dan `@zxing/browser` (scan kamera di browser HP untuk presensi).
- **Cetak Dokumen/Rapor:** `barryvdh/laravel-dompdf` atau cetak langsung via CSS `@media print`.
- **Backup Database:** `spatie/laravel-backup` atau service khusus SQLite backup dengan WAL checkpoint.
- **Animasi Ringan:** Gunakan transisi CSS ringan (atau `Framer Motion` secara selektif hanya pada komponen non-kritis) agar tetap responsif di HP siswa spek rendah saat presensi dan ujian CBT.

---

## 3. Arsitektur Sistem (NativePHP + Multi-User LAN)

Secara default, server PHP internal milik NativePHP hanya mengikat ke `127.0.0.1` (khusus jendela desktop Electron). Untuk kebutuhan **School Server**, sistem menggunakan dua jalur masuk yang mengarah ke **satu kode Laravel dan satu database SQLite** yang sama:

1. **Jalur Desktop (Admin):** Electron Window → NativePHP internal PHP (`127.0.0.1`) → Laravel Core.
2. **Jalur LAN (Guru/Siswa):** Browser HP/Laptop di Wi-Fi sekolah → **FrankenPHP** (`0.0.0.0:3001`) → Laravel Core.
3. **Jalur Internet (Opsional):** `cloudflared` → FrankenPHP (`127.0.0.1:3001`) → Laravel Core.

```mermaid
flowchart TB
    subgraph Desktop["PC Server Sekolah (NativePHP App .exe)"]
        UI["Electron Window\n(Admin Desktop UI)"]
        TRAY["System Tray / MenuBar\n(Status Server & Kontrol)"]
        LOCAL["NativePHP Internal PHP\n(127.0.0.1)"]
        LAN["LAN Server (FrankenPHP)\n0.0.0.0:3001"]
        TUNNEL["Cloudflared Sidecar (Opsional)\nAkses Internet"]
    end

    subgraph Clients["Perangkat di Wi-Fi Sekolah"]
        HP["HP Siswa / Guru\n(http://IP-SERVER:3001)"]
        LAP["Laptop Staf / Lab CBT\n(http://IP-SERVER:3001)"]
    end

    subgraph App["Laravel 13 + Inertia + React 19"]
        CORE["Routes, Controllers, Fortify Auth, RBAC,\nServices (Master, Presensi, CBT, SPP)"]
    end

    subgraph Data["Persistent Storage (userData)"]
        DB[("SQLite (WAL Mode)\ndatabase.sqlite")]
        FILES["Uploads & Backups\n(Logo, Foto, Lampiran)"]
    end

    UI --> LOCAL --> CORE
    HP --> LAN --> CORE
    LAP --> LAN
    TUNNEL --> LAN
    CORE --> DB
    CORE --> FILES
```

> **Catatan Konkurensi:** Hindari menggunakan `php artisan serve` untuk server LAN karena bersifat _single-threaded_ (request akan saling antre/macet saat diakses banyak siswa). Gunakan **FrankenPHP** agar request paralel berjalan lancar.

---

## 4. Struktur Direktori Proyek

```text
school-server/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Setup/              # First-run setup wizard & profil sekolah
│   │   │   ├── Master/             # Periode, Kelas, Mapel, Guru, Siswa
│   │   │   ├── System/             # Panel LAN, QR Server, Backup/Restore, Tunnel
│   │   │   ├── Attendance/         # (Fase 2) Presensi QR, jadwal, hari libur
│   │   │   ├── Academic/           # (Fase 3) CBT, LMS, Penilaian & Rapor
│   │   │   └── Finance/            # (Fase 4) SPP, tagihan, surat, koperasi
│   │   ├── Middleware/
│   │   │   ├── RoleMiddleware.php
│   │   │   └── EnsureSchoolConfigured.php
│   │   └── Requests/               # FormRequest validasi sisi server
│   ├── Models/                     # Eloquent models
│   ├── Services/                   # Logika bisnis (Excel, Backup, LanServer, Tunnel)
│   └── Providers/
│       ├── AppServiceProvider.php      # PRAGMA SQLite WAL + Timezone
│       └── NativeAppServiceProvider.php # Window, MenuBar/Tray, Auto-migrate, LAN start
├── bin/                            # Binary sidecar (frankenphp.exe, cloudflared.exe)
├── database/
│   ├── migrations/                 # Skema database versioned
│   └── seeders/                    # Role, permission, dan data awal
├── resources/js/
│   ├── api/                        # Helper khusus jika ada aksi async non-Inertia
│   ├── components/
│   │   ├── ui/                     # shadcn/ui primitives
│   │   └── school/                 # QrServerCard, ExcelImporter, QrScanner
│   ├── layouts/                    # AppLayout, AuthLayout, ExamLayout
│   ├── locales/                    # id.json (default), en.json
│   ├── pages/                      # Inertia pages (Setup, Dashboard, Master/*, System/*)
│   └── types/                      # TypeScript interfaces & DTO
└── config/
    ├── nativephp.php               # Konfigurasi build & runtime NativePHP
    └── fortify.php                 # Konfigurasi Auth offline-friendly
```

---

## 5. Desain Database Inti (MVP Fase 1)

### 5.1 Konfigurasi Wajib SQLite (`AppServiceProvider`)

Setiap koneksi SQLite wajib menjalankan pragma berikut saat aplikasi boot:

```sql
PRAGMA journal_mode = WAL;
PRAGMA foreign_keys = ON;
PRAGMA busy_timeout = 5000;
PRAGMA synchronous = NORMAL;
```

### 5.2 Tabel Inti Fase 1

| Tabel                   | Kolom Utama                                                                                      | Fungsi                                                               |
| ----------------------- | ------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------- |
| `school_profiles`       | `id`, `nama_sekolah`, `npsn` (UNIQUE), `jenjang`, `akreditasi`, `alamat`, `telepon`, `logo_path` | Data identitas sekolah (diisi saat First-Run Wizard).                |
| `academic_periods`      | `id`, `tahun_ajaran`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `is_active`                | Periode akademik aktif (mis. `2026/2027 - Ganjil`).                  |
| `users`                 | `id`, `username` (UNIQUE), `name`, `email` (nullable), `password`, `role`, `is_active`           | Akun login semua pengguna.                                           |
| `roles` & `permissions` | `id`, `name`, `guard_name`, pivot `role_has_permissions`                                         | Kontrol akses granular (RBAC).                                       |
| `teachers`              | `id`, `user_id` (FK), `nip`, `nuptk`, `nama`, `telepon`, `foto_path`, `status`                   | Master data guru/tendik.                                             |
| `students`              | `id`, `user_id` (FK), `nisn` (UNIQUE), `nis`, `nama`, `jenis_kelamin`, `foto_path`, `status`     | Master data siswa.                                                   |
| `classes`               | `id`, `academic_period_id` (FK), `nama`, `tingkat`, `jurusan`, `wali_kelas_id` (FK)              | Rombongan belajar per periode.                                       |
| `class_enrollments`     | `id`, `student_id` (FK), `class_id` (FK), `academic_period_id` (FK)                              | Relasi histori siswa di kelas (memudahkan kenaikan kelas di Fase 3). |
| `subjects`              | `id`, `kode` (UNIQUE), `nama`, `kelompok`, `kkm`                                                 | Master mata pelajaran.                                               |
| `system_settings`       | `key` (PK), `value`                                                                              | Pengaturan port LAN, mode tunnel, dan preferensi server.             |

---

## 6. Prinsip Konfigurasi untuk Lingkungan Sekolah Offline/LAN

1. **Laravel Fortify (Mode Offline):**
    - Nonaktifkan `Features::registration()`, `Features::emailVerification()`, dan `Features::resetPasswords()` (karena jaringan LAN offline tidak memiliki mail server/SMTP).
    - Login menggunakan `username` (NISN/NIP/username) dan `password`.
    - Sediakan fitur **Reset Password oleh Admin** serta tombol **Generate Akun Massal** untuk guru & siswa.
2. **RBAC Sekolah:**
    - Rancang role sejak awal sesuai struktur sekolah: `admin`, `kepala_sekolah`, `guru`, `staf_tu`, dan `siswa`.
3. **Lokalisasi (i18n) & Zona Waktu:**
    - Jadikan **Bahasa Indonesia (`id`)** sebagai bahasa default.
    - Set timezone sesuai lokasi sekolah (`Asia/Jakarta`, `Asia/Makassar`, atau `Asia/Jayapura`) agar jam presensi pagi dan batas waktu ujian tidak meleset karena perbedaan UTC.
4. **Penyimpanan Persisten (`userData`):**
    - Simpan `database.sqlite`, folder `uploads/` (foto siswa, logo, lampiran), dan folder `backups/` di direktori data pengguna NativePHP — **bukan** di dalam folder instalasi aplikasi — agar data tetap aman saat aplikasi di-update.

---

## 7. Roadmap Pengembangan Bertahap (14 Minggu)

### Fase 1 — MVP Core & Fondasi Server (Minggu 1–4)

_Target: Installer `.exe` berjalan stabil di PC sekolah, data master masuk, dan HP di Wi-Fi sekolah dapat login._

- **Minggu 1 — Inisialisasi Proyek & Fondasi NativePHP:**
    - Inisialisasi proyek Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui.
    - Setup NativePHP Desktop, konfigurasi SQLite WAL mode, dan auto-migrate (`php artisan migrate --force`) saat startup.
    - Setup **System Tray (`MenuBar`)** agar server tetap hidup di background saat jendela ditutup.
- **Minggu 2 — Setup Wizard, Auth & Panel Server LAN:**
    - Buat _First-Run Setup Wizard_ (input Profil Sekolah + buat akun Super Admin pertama).
    - Konfigurasi Fortify (login via username, mode offline) & sistem RBAC role sekolah.
    - Integrasikan sidecar **FrankenPHP** pada port `3001` + halaman **Panel Server** (deteksi IP LAN otomatis, QR Code URL, status Start/Stop).
- **Minggu 3 — Data Master & Impor/Ekspor Excel:**
    - CRUD Periode Akademik, Kelas/Rombel, Mata Pelajaran, Guru, Siswa, dan Penempatan Kelas (`class_enrollments`) dengan TanStack Table + React Hook Form + Zod.
    - Impor & Ekspor Excel (`openspout/openspout` atau `maatwebsite/excel`) lengkap dengan pratinjau & validasi error per baris.
- **Minggu 4 — Backup/Restore, Uji LAN & Build `.exe` Pertama:**
    - Fitur Backup & Restore `.sqlite` + folder upload menggunakan native file dialog.
    - Uji akses simultan (Desktop Admin + 5–10 HP di Wi-Fi LAN).
    - Build installer Windows (`php artisan native:build win`) dan uji instalasi di PC Windows bersih.

### Fase 2 — Operasional Harian Sekolah (Minggu 5–7)

- **Presensi Siswa & Guru:** Generator kartu QR, scanner kamera browser HP (`@zxing/browser`), aturan jam masuk/telat, hari libur, dan rekap kehadiran bulanan.
- **Jadwal Pelajaran & Pengumuman:** Manajemen jadwal per kelas/guru dan papan pengumuman berbasis role di dashboard.

### Fase 3 — Akademik, LMS & CBT (Minggu 8–11)

- **Bank Soal & Ujian CBT:** Impor soal Excel, multi tipe soal (PG, esai, menjodohkan), timer ujian, acak soal/opsi, _auto-save_ jawaban, dan log pengawasan anti-contek (deteksi pindah tab).
- **LMS Ringan:** Upload materi/berkas lampiran dan pengumpulan tugas siswa.
- **Penilaian & Rapor:** Input nilai Kurikulum Merdeka, bobot nilai, cetak rapor (PDF / `@media print`), serta fitur **Kenaikan Kelas** massal antar periode akademik.

### Fase 4 — Administrasi & Akses Internet (Minggu 12–14)

- **Keuangan / SPP:** Master jenis tagihan, generate tagihan massal, keringanan SPP, pencatatan pembayaran, kwitansi, dan laporan pemasukan.
- **Persuratan & Ekosistem Tambahan:** Generator surat resmi sekolah, modul perpustakaan/koperasi/ekstrakurikuler.
- **Akses Internet (Opsional):** Integrasi sidecar `cloudflared` (Cloudflare Tunnel) yang dikontrol langsung dari Panel Server.

---

## 8. Risiko Teknis & Mitigasi

| Risiko                                         | Dampak                                                             | Mitigasi                                                                                                                                                         |
| ---------------------------------------------- | ------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Windows Firewall memblokir port `3001`**     | HP di Wi-Fi sekolah tidak bisa membuka halaman server.             | Tambahkan panduan 1-klik / pop-up instruksi bagi operator untuk mengizinkan akses di _Private Networks_, atau jalankan rule firewall saat instalasi NSIS.        |
| **SQLite `database is locked` saat jam sibuk** | Error saat banyak siswa submit jawaban CBT/presensi bersamaan.     | Wajib aktifkan `WAL mode`, `busy_timeout = 5000`, gunakan transaksi singkat, dan hindari operasi tulis berat di dalam loop.                                      |
| **Data hilang saat update versi `.exe`**       | Database sekolah ter-reset ketika installer versi baru dijalankan. | Simpan DB & file upload di folder `userData` (di luar direktori program) dan jalankan **auto-backup `.sqlite`** otomatis sebelum menjalankan migrasi skema baru. |
| **Ukuran installer & konsumsi RAM tinggi**     | Berat di PC sekolah spek rendah (RAM 4 GB).                        | Pasang hanya package/komponen UI yang benar-benar dibutuhkan, matikan dev-tools di production build, dan gunakan UI ringan untuk klien HP.                       |
