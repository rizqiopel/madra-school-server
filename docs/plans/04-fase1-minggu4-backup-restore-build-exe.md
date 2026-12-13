# Plan 04: Fase 1 — Minggu 4 (Backup/Restore, Dashboard Sekolah, Uji LAN & Build `.exe`)

**Status:** Selesai  
**Target Fase:** Fase 1 — Minggu 4 (Penutup MVP Fase 1)  
**Referensi Blueprint:** Bagian 2.2, 4, 6, 7 (Fase 1 Minggu 4), dan 8

---

## Tujuan

Menyelesaikan penutup **Fase 1 (MVP Core & Fondasi Server)** dengan fitur **Backup & Restore `.sqlite` + folder `uploads/`** (mendukung NativePHP file dialog sekaligus browser download/upload fallback), **Dashboard Ringkasan Sekolah** yang informatif, serta skrip & verifikasi kesiapan **uji LAN simultan** dan **build installer Windows `.exe`** (`php artisan native:build win`).

## Ruang Lingkup

- **Termasuk:**
    - **Backup & Restore Penuh (`BackupRestoreService`):**
        - Ekspansi layanan backup agar menghasilkan arsip `.zip` konsisten berisi:
            1. Snapshot `database.sqlite` (setelah `PRAGMA wal_checkpoint(TRUNCATE)`).
            2. Folder `uploads/` (`storage/app/public/uploads` & `storage/app/private/uploads` jika ada).
            3. `manifest.json` (versi aplikasi, timestamp, nama sekolah, NPSN, jumlah tabel/baris ringkas).
        - Riwayat daftar backup lokal di `storage/app/private/backups/` (ukuran, waktu, tombol Unduh & Hapus).
        - **Native File Dialog (`Native\Desktop\Dialog`):** Saat dijalankan di desktop NativePHP, admin bisa langsung memilih folder tujuan simpan backup atau memilih file `.zip` / `.sqlite` dari Windows Explorer. Saat diakses dari browser LAN, otomatis memakai download/upload HTTP standar.
        - **Restore Aman:** Validasi integritas file `.zip` / header SQLite (`SQLite format 3\0`), membuat **safety backup otomatis** sebelum menimpa database aktif, `DB::purge()`, ganti file `.sqlite` (hapus `-wal`/`-shm` lama), pulihkan `uploads/`, lalu jalankan `php artisan migrate --force` agar skema selalu sinkron.
    - **Halaman Inertia Backup & Restore (`/system/backups`, khusus `role:admin`):**
        - Tombol _Buat Backup Sekarang_, _Simpan ke Folder (Desktop)_, tabel riwayat backup, serta form _Restore Database_ dengan konfirmasi tegas.
        - Tambah menu **Backup & Restore** di `AppSidebar` untuk `admin`.
    - **Dashboard Ringkasan Sekolah (`/dashboard`):**
        - Ganti placeholder bawaan starter kit dengan ringkasan nyata: identitas sekolah, periode akademik aktif, statistik jumlah Guru, Siswa, Kelas, Mata Pelajaran, status Server LAN, serta tautan cepat sesuai role.
    - **Kesiapan Uji LAN & Build Installer Windows `.exe`:**
        - Verifikasi konfigurasi produksi di `config/nativephp.php` (nama produk, icon, `cleanup_exclude_files`, `app_id`).
        - Buat panduan & checklist uji LAN simultan (Desktop Admin + 5–10 HP Wi-Fi) serta uji instalasi `.exe` bersih di `docs/TESTING-LAN-AND-BUILD.md`.
        - Jalankan static analysis (`vendor/bin/phpstan analyse` jika siap / `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, `npm run build`) dan dry-run verifikasi kesiapan `php artisan native:build win`.
- **Tidak Termasuk (masuk Fase 2 — Minggu 5–7):**
    - Presensi QR siswa & guru (`@zxing/browser`).
    - Jadwal pelajaran & papan pengumuman.

---

## Daftar Task

- [x] **Task 1: `BackupRestoreService` (Arsip `.zip` SQLite WAL + `uploads/` + Safety Restore)**
    - Buat `app/Services/BackupRestoreService.php` (menggunakan `ZipArchive` + `DatabaseBackupService`):
        - `createArchive(string $reason = 'manual'): array` (checkpoint WAL → bungkus `database.sqlite`, `uploads/`, `manifest.json` ke `.zip`).
        - `listArchives(): array` (daftar file `.zip` / `.sqlite` di folder backups beserta ukuran & timestamp).
        - `validateBackupFile(string $path): void` (verifikasi file `.zip` berisi SQLite valid atau file `.sqlite` ber-header `SQLite format 3\0`).
        - `restoreFromArchive(string $path): array` (auto safety-backup terlebih dahulu, purge koneksi DB, hapus `-wal`/`-shm`, restore `.sqlite` + `uploads/`, jalankan `migrate --force`).
    - Tulis feature test `tests/Feature/System/BackupRestoreTest.php` (create zip, validasi file corrupt ditolak, restore memulihkan data yang terhapus + membuat safety backup).
    - **Verifikasi:** `php artisan test` & `vendor/bin/pint --test` lulus.

- [x] **Task 2: Controller, Native File Dialog & UI Halaman Backup & Restore (`/system/backups`)**
    - Buat `app/Http/Controllers/System/BackupController.php` (`index`, `store`, `download`, `destroy`, `restore`, `exportNative`, `importNative` menggunakan `Native\Desktop\Dialog` saat running di desktop NativePHP).
    - Daftarkan route `/system/backups/*` di bawah `role:admin`.
    - Buat halaman Inertia `resources/js/pages/system/backups.tsx` & tambahkan menu **Backup & Restore** di `AppSidebar`.
    - Tambah feature test HTTP untuk RBAC, create, download, delete, dan upload restore di `tests/Feature/System/BackupRestoreTest.php`.
    - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [x] **Task 3: Dashboard Ringkasan Sekolah (`/dashboard`)**
    - Buat `app/Http/Controllers/DashboardController.php` untuk mengirim statistik nyata (`school`, `activePeriod`, counts Guru/Siswa/Kelas/Mapel, status LAN Server, role user).
    - Perbarui `resources/js/pages/dashboard.tsx` dengan kartu statistik bersih, status periode aktif, info akses LAN (untuk admin), dan tautan cepat sesuai role dalam Bahasa Indonesia.
    - Perbarui `tests/Feature/DashboardTest.php`.
    - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [x] **Task 4: Audit Kesiapan Produksi, Panduan Uji LAN & Build Windows `.exe`**
    - Periksa `config/nativephp.php` & `composer.json` agar build produksi bersih dan ringan.
    - Buat `docs/TESTING-LAN-AND-BUILD.md` berisi checklist uji simultan (Desktop Admin + 5–10 HP di Wi-Fi), verifikasi Windows Firewall port `3001`, dan langkah build `php artisan native:build win` + uji di PC Windows bersih.
    - Jalankan verifikasi akhir seluruh proyek (`php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, `npm run build`) dan perbarui `docs/STATUS.md` + `docs/DECISIONS.md`.
    - **Verifikasi:** Seluruh test, lint, typecheck, dan production asset build lulus 100%.

---

## Risiko & Catatan

- **File lock SQLite saat Restore di Windows:** Di Windows, file `.sqlite` yang masih dipegang koneksi PDO tidak bisa ditimpa sebelum `DB::purge($connection)` dipanggil. `BackupRestoreService::restoreFromArchive()` wajib menutup koneksi (`DB::purge()` + `gc_collect_cycles()`) sebelum menyalin file hasil restore.
- **Build `.exe` (`php artisan native:build win`):** Proses electron-builder mengunduh paket Electron & mengemas installer (~5–10 menit); di Task 4 kita verifikasi seluruh prasyarat & asset produksi siap, dan eksekusi build `.exe` aktual bisa langsung dijalankan sesuai konfirmasi user.
