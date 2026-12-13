# Plan 01: Fase 1 — Minggu 1 (Inisialisasi Proyek & Fondasi NativePHP)

**Status:** Selesai  
**Target Fase:** Fase 1 — Minggu 1  
**Referensi Blueprint:** Bagian 2, 4, 5.1, 6, dan 7 (Fase 1 Minggu 1)

---

## Tujuan

Menghasilkan fondasi proyek aplikasi desktop **MADRA Local-First School Server** yang berjalan bersih di Windows dengan stack **Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui + NativePHP Desktop**, terhubung ke **SQLite WAL Mode**, menjalankan **auto-migrate + auto-backup** saat startup, dan memiliki **System Tray (`MenuBar`)** aktif di background.

## Ruang Lingkup

- **Termasuk:**
    - Inisialisasi aplikasi Laravel 13 + React Starter Kit (Inertia.js, React 19, TypeScript, Tailwind CSS v4, shadcn/ui, Fortify) langsung di root repository (`H:\01_Projects\MADRA_PROJECT`).
    - Setup & verifikasi kompatibilitas NativePHP Desktop (Electron) pada PHP 8.5 / Laravel 13.
    - Konfigurasi SQLite WAL Mode (`journal_mode = WAL`, `foreign_keys = ON`, `busy_timeout = 5000`, `synchronous = NORMAL`) di `AppServiceProvider`, plus konfigurasi lokasi penyimpanan persisten (`userData`).
    - Mekanisme auto-backup `.sqlite` sebelum migrasi + auto-migrate (`php artisan migrate --force`) saat startup di `NativeAppServiceProvider`.
    - Setup System Tray (`MenuBar`) dengan status server dan aksi dasar (Buka Jendela Admin, Keluar) serta memastikan aplikasi tetap berjalan di background saat jendela ditutup.
    - Pengaturan default lokalisasi Bahasa Indonesia (`id`) dan timezone (`Asia/Jakarta`, dapat diubah di pengaturan sekolah nanti).
- **Tidak Termasuk (masuk Plan 02 — Minggu 2):**
    - First-Run Setup Wizard (Profil Sekolah & Super Admin).
    - Konfigurasi lengkap Fortify offline & RBAC tabel/middleware.
    - Integrasi sidecar FrankenPHP (`0.0.0.0:3001`) & halaman Panel Server LAN.

---

## Daftar Task

- [x] **Task 1: Inisialisasi Laravel 13 + Inertia + React 19 + TypeScript + Tailwind v4 + shadcn/ui**
    - Buat proyek Laravel 13 (menggunakan React Starter Kit / `composer create-project` atau setup Inertia + React 19 + TS + Tailwind v4 + shadcn/ui) di root repo tanpa menimpa `AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, dan `docs/`.
    - Gabungkan `.gitignore` bawaan Laravel dengan rule lokal (`/.agents/`).
    - Set default locale `id` dan timezone `Asia/Jakarta` di `config/app.php` & `.env.example`.
    - **Verifikasi:** `php artisan --version`, `php artisan test`, `npx tsc --noEmit`, dan `npm run build` semua lulus tanpa error.

- [x] **Task 2: Konfigurasi SQLite WAL Mode & Layanan Auto-Backup Sebelum Migrasi**
    - Tambahkan pragma SQLite wajib (`WAL`, `foreign_keys = ON`, `busy_timeout = 5000`, `synchronous = NORMAL`) di `app/Providers/AppServiceProvider.php`.
    - Buat `app/Services/DatabaseBackupService.php` untuk melakukan backup aman (WAL checkpoint + salin `.sqlite` ke folder `backups/`).
    - Tulis feature test untuk memastikan pragma WAL aktif dan backup membuat file valid sebelum migrasi.
    - **Verifikasi:** `php artisan test` lulus (termasuk test baru untuk SQLite WAL & backup).

- [x] **Task 3: Instalasi & Konfigurasi NativePHP Desktop + Auto-Migrate Startup**
    - Cek versi package NativePHP Desktop terbaru yang kompatibel dengan Laravel 13 + PHP 8.5, instal via Composer, dan jalankan `php artisan native:install`.
    - Konfigurasi `config/nativephp.php` (nama aplikasi, app ID, versi, penyimpanan `userData`).
    - Catat versi & detail kompatibilitas NativePHP di `docs/DECISIONS.md`.
    - Konfigurasi `app/Providers/NativeAppServiceProvider.php` untuk menjalankan auto-backup + `php artisan migrate --force` saat startup, serta membuka jendela utama Electron.
    - **Verifikasi:** `php artisan native:serve` berhasil membuka jendela desktop aplikasi dan migrasi berjalan bersih.

- [x] **Task 4: Setup System Tray (`MenuBar`) & Background Persistence**
    - Tambahkan `MenuBar` (System Tray) di `NativeAppServiceProvider` dengan menu: Status Server, Buka Dashboard Admin, dan Keluar Aplikasi.
    - Pastikan menutup jendela utama tidak mematikan proses aplikasi (tetap hidup di tray).
    - Lengkapi bagian "Perintah Penting Proyek" di `AGENTS.md` sesuai script aktual di `package.json` & `composer.json`.
    - **Verifikasi:** Uji manual jendela ditutup → tray tetap aktif → klik "Buka Dashboard Admin" memunculkan jendela kembali → `php artisan test` & `npm run build` tetap lulus.

---

## Risiko & Catatan

- **Environment terverifikasi (2026-12-06):** Git `2.53.0`, PHP `8.5.13` (ekstensi `pdo_sqlite`, `sqlite3`, `zip`, `mbstring`, `openssl`, `fileinfo`, `curl`, `gd`, `intl` aktif), Composer `2.11.3`, Node.js `v24.14.1`, npm `11.14.1`.
- **Kompatibilitas NativePHP + PHP 8.5 / Laravel 13:** Perlu dicek saat Task 3; jika ada batasan versi binary PHP bawaan NativePHP atau constraint Composer, akan dicatat di `docs/DECISIONS.md` dan didiskusikan sebelum mengambil workaround.
- **Lokasi kode:** Aplikasi Laravel ditempatkan langsung di root `H:\01_Projects\MADRA_PROJECT\` (bukan subfolder `school-server/`) agar command dan struktur Git lebih bersih.
