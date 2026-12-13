# Plan 02: Fase 1 — Minggu 2 (Setup Wizard, Auth Offline, RBAC & Panel Server LAN)

**Status:** Selesai  
**Target Fase:** Fase 1 — Minggu 2  
**Referensi Blueprint:** Bagian 3, 4, 5.2, 6, dan 7 (Fase 1 Minggu 2)

---

## Tujuan

Menyelesaikan fondasi autentikasi offline sekolah, _First-Run Setup Wizard_, sistem RBAC 5 role sekolah, serta integrasi server LAN **FrankenPHP** (`0.0.0.0:3001`) lengkap dengan halaman **Panel Server** (deteksi IP LAN otomatis, QR Code URL, kontrol Start/Stop, dan panduan Windows Firewall).

## Ruang Lingkup

- **Termasuk:**
    - Skema database inti Minggu 2:
        - Update tabel `users` (`username` UNIQUE, `email` nullable, `role`, `is_active`).
        - Tabel `school_profiles` (`nama_sekolah`, `npsn` UNIQUE, `jenjang`, `akreditasi`, `alamat`, `telepon`, `timezone`, `logo_path`).
        - Tabel `system_settings` (`key` PK, `value`).
        - Tabel RBAC (`roles`, `permissions`, `role_has_permissions`) + Seeder role & permission inti (`admin`, `kepala_sekolah`, `guru`, `staf_tu`, `siswa`).
    - Konfigurasi **Laravel Fortify Mode Offline**:
        - Login menggunakan `username` (NISN/NIP/username) dan `password`, serta cek `is_active = true`.
        - Nonaktifkan registrasi publik, verifikasi email, dan reset password via email.
        - Sesuaikan halaman Login (`resources/js/pages/auth/login.tsx`) dalam Bahasa Indonesia & hapus tautan registrasi/lupa password email (ganti dengan informasi hubungi Admin/Operator Sekolah).
        - Tambah `RoleMiddleware` & enum `UserRole`.
    - **First-Run Setup Wizard**:
        - Middleware `EnsureSchoolConfigured` yang mengarahkan semua akses ke `/setup` selama `school_profiles` belum terisi atau belum ada akun `admin`.
        - Controller & halaman Inertia `Setup` (`/setup`) untuk mengisi Profil Sekolah (termasuk timezone WIB/WITA/WIT) + membuat akun Super Admin pertama (`username`, `name`, `password`), lalu otomatis login ke Dashboard.
    - **Sidecar FrankenPHP & Panel Server LAN**:
        - `LanServerService` untuk deteksi IP LAN lokal otomatis (filter loopback/virtual adapter), mengelola port dari `system_settings` (default `3001`), dan kontrol Start/Stop/Status binary sidecar `bin/frankenphp.exe` (dengan deteksi status binary jika belum diunduh + panduan/command).
        - Install `chillerlan/php-qrcode` untuk generate QR Code URL server LAN (`http://<IP-LAN>:<PORT>`) secara 100% offline (SVG data URI).
        - Halaman Inertia **Panel Server** (`/system/server`, khusus `admin`) lengkap dengan status LAN Server, tombol Start/Stop, pengaturan port, QR Code untuk scan HP siswa/guru, dan panduan 1-klik izin Windows Firewall port `3001`.
        - Penyesuaian navigasi sidebar Bahasa Indonesia + share `schoolProfile` & `auth.user.role` via `HandleInertiaRequests`.
- **Tidak Termasuk (masuk Plan 03 — Minggu 3):**
    - CRUD Data Master (Periode Akademik, Kelas, Mapel, Guru, Siswa, `class_enrollments`).
    - Impor/Ekspor Excel & Generate Akun Massal.
    - Backup/Restore via native file dialog (Minggu 4).

---

## Daftar Task

- [x] **Task 1: Migrasi Skema Inti (`users`, `school_profiles`, `system_settings`, RBAC) & Seeder**
    - Buat migrasi untuk mengubah `users` (`username` unique, `email` nullable, `role`, `is_active`), membuat `school_profiles`, `system_settings`, dan tabel RBAC (`roles`, `permissions`, `role_has_permissions`).
    - Buat enum `App\Enums\UserRole`, model `SchoolProfile`, `SystemSetting`, `Role`, `Permission`, serta `RolePermissionSeeder` untuk 5 role inti (`admin`, `kepala_sekolah`, `guru`, `staf_tu`, `siswa`).
    - Update `User` model & `UserFactory`.
    - **Verifikasi:** `php artisan migrate:fresh --seed` & `php artisan test` lulus.

- [x] **Task 2: Konfigurasi Fortify Offline (`username` Login) & RBAC Middleware**
    - Update `config/fortify.php` (`username => 'username'`, nonaktifkan `registration`, `emailVerification`, `resetPasswords`) dan `FortifyServiceProvider` (autentikasi dengan cek `is_active = true` + pesan error Bahasa Indonesia).
    - Buat `RoleMiddleware` dan daftarkan alias `role` di `bootstrap/app.php`.
    - Update halaman `resources/js/pages/auth/login.tsx` agar memakai field `username` (NISN/NIP/Username) dalam Bahasa Indonesia, tanpa link registrasi/reset email.
    - Perbarui test autentikasi di `tests/Feature/Auth/` & tambah test RBAC + akun nonaktif.
    - **Verifikasi:** `php artisan test`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 3: First-Run Setup Wizard & Middleware `EnsureSchoolConfigured`**
    - Buat `EnsureSchoolConfigured` middleware (redirect ke `/setup` jika profil sekolah belum ada; redirect dari `/setup` ke `/dashboard` jika sudah terkonfigurasi).
    - Buat `App\Http\Controllers\Setup\SetupWizardController` + `StoreSetupRequest` (validasi Profil Sekolah + akun Super Admin pertama + simpan timezone & `system_settings` default dalam 1 transaksi DB).
    - Buat halaman Inertia `resources/js/pages/setup/index.tsx` (stepper 2 langkah: Identitas Sekolah → Akun Super Admin, responsif & Bahasa Indonesia).
    - Share data `school` dan `auth.user.role` di `HandleInertiaRequests`.
    - Tulis feature test `tests/Feature/SetupWizardTest.php`.
    - **Verifikasi:** `php artisan test`, `npm run types:check`, `npm run build` lulus.

- [x] **Task 4: `LanServerService` (FrankenPHP Sidecar) + QR Code + Halaman Panel Server**
    - Install `chillerlan/php-qrcode` via Composer.
    - Buat `App\Services\LanServerService` (deteksi IP LAN lokal, cek ketersediaan `bin/frankenphp.exe`, start/stop/status proses FrankenPHP di `0.0.0.0:<port>`, simpan & baca pengaturan port di `system_settings`).
    - Buat `App\Http\Controllers\System\ServerPanelController` (hanya role `admin`) untuk melihat status, mengubah port, dan Start/Stop server LAN + generate QR Code SVG.
    - Buat halaman Inertia `resources/js/pages/system/server.tsx` (status server, IP & URL LAN, QR Code siap scan HP, tombol Start/Stop, ubah port, dan panduan Windows Firewall port `3001`) + tautan di sidebar admin.
    - Tulis feature test `tests/Feature/ServerPanelTest.php` (RBAC, deteksi status, update port, QR generation).
    - **Verifikasi:** `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, dan `npm run build` lulus.

---

## Risiko & Catatan

- **Binary `bin/frankenphp.exe`:** Binary FrankenPHP (~40–60 MB) tidak di-commit ke Git (akan dimasukkan ke `.gitignore` di `bin/*.exe` beserta `bin/README.md` cara mengunduh/menempatkannya), namun `LanServerService` akan langsung mendeteksi jika file tersedia dan menampilkan status jelas di Panel Server bila belum ada.
- **Test eksisting Starter Kit:** Karena login berpindah dari `email` ke `username` dan `registration`/`emailVerification` dimatikan, test bawaan starter kit (`AuthenticationTest`, `ProfileUpdateTest`, dll.) akan disesuaikan agar mencerminkan kontrak offline-first sekolah.
- **SQLite WAL + `EnsureSchoolConfigured`:** Cek status konfigurasi sekolah akan di-cache ringan agar tidak memicu query berlebih pada setiap request LAN.
