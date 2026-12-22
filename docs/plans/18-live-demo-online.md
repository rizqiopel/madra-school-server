# Plan 18: Mode Live Demo Online & Paket Deploy

**Status:** Dibatalkan (Digantikan oleh Interactive Guided Demo statis di `madra.web.id` / repo terpisah `00_MADRA_LANDING`)  
**Target Fase:** Pasca Rilis Beta `v0.1.0-beta.1` — Promosi & Evaluasi Publik  
**Referensi:** `docs/DECISIONS.md` (ADR-001, ADR-004, ADR-010, ADR-015), `app/Providers/AppServiceProvider.php`, `app/Services/DashboardDataService.php`, `database/seeders/DatabaseSeeder.php`

> **Catatan Pembatalan (2026-12-22):** Live Demo diposisikan sebagai jembatan interaktif ringan menuju unduhan `.exe` (tanpa backend Laravel & SQLite) agar bebas beban pemeliharaan server dan lebih selaras dengan situs publik `madra.web.id`. Dokumen ini tetap disimpan sebagai referensi teknis jika suatu saat dibutuhkan sandbox penuh berbasis Docker/VPS.

---

## Tujuan

Menyediakan **Mode Live Demo** interaktif yang aman untuk di-host secara online (Docker + FrankenPHP + SQLite WAL) maupun untuk presentasi lokal/Cloudflare Tunnel, lengkap dengan data simulasi realistis lintas seluruh modul Fase 1–5, fitur pindah peran 1-klik untuk seluruh 8 peran madrasah (+ akun rangkap jabatan), guardrail keamanan, dan mekanisme reset database otomatis berkala — dengan **nol dampak** terhadap instalasi desktop `.exe` (offline-first) saat `MADRA_DEMO_MODE=false` (nilai default).

---

## Ruang Lingkup

- **Termasuk:**
    - Konfigurasi terpusat `config/madra.php` (`MADRA_DEMO_MODE=false`, `MADRA_DEMO_RESET_INTERVAL_HOURS=6`, `MADRA_TRUST_PROXIES`, serta daftar resmi akun demo).
    - Dukungan reverse proxy (`trustProxies` kondisional di `bootstrap/app.php`) dan bypass otomatis middleware `PreventRegularBrowserAccess` saat `MADRA_DEMO_MODE=true` di `AppServiceProvider.php` agar akses browser publik berjalan mulus.
    - `Database\Seeders\DemoSeeder` berisi data fiktif sintetis lengkap (tanpa data pribadi nyata) dengan tanggal dinamis relatif terhadap `now()`, mencakup seluruh modul agar dashboard 8 peran, grafik `AttendanceTrendChart` (7 hari) & `CashflowChart` (6 bulan), antrean persetujuan Kamad, jadwal hari ini, presensi QR/harian, ujian CBT aktif (beserta token), LMS, rapor PDF, surat masuk/keluar PDF, tagihan & kuitansi SPP, inventaris sarpras, arsip digital, agenda, dan audit log langsung terisi.
    - Endpoint **Quick Login / Ganti Peran 1-Klik** (`App\Http\Controllers\Demo\DemoAuthController`, route `POST /demo/switch-role` dengan proteksi CSRF + throttle yang **hanya terdaftar saat `MADRA_DEMO_MODE=true`**) untuk 8 peran inti dan 1 akun multi-role.
    - Middleware guardrail `App\Http\Middleware\EnsureDemoSafeAction` (aktif hanya saat `MADRA_DEMO_MODE=true`) untuk memblokir aksi destruktif/host-level:
        - Kontrol sidecar FrankenPHP & Cloudflare Tunnel (`/system/server/*` mutasi).
        - Restore, hapus, dan dialog import/export native backup (`/system/backups/restore`, `import-native`, `export-native`, `destroy`).
        - Penguncian akun demo: ganti password (`user-password.update`), hapus akun (`profile.destroy`), pengaturan 2FA & Passkeys Fortify (`two-factor.*`, `passkeys.*`), serta penonaktifan, perubahan role, atau reset password akun-akun demo inti di `/system/users`.
        - Penyimpanan API key & tes koneksi AI (`/system/ai`, `/system/ai/test`) untuk mencegah kebocoran kredensial dan potensi SSRF ke jaringan internal host.
    - Antarmuka Mode Demo: komponen `DemoBanner` tipis di `AppSidebarLayout` (info mode demo, jadwal reset berkala, dan switcher pindah peran cepat), panel _"Coba Instan per Peran"_ di `resources/js/pages/auth/login.tsx`, penanda Live Demo di `resources/js/pages/welcome.tsx`, serta tipe `SharedDemo` di `resources/js/types/global.d.ts` dan shared props `demo` di `HandleInertiaRequests.php`.
    - Command reset database otomatis _zero-downtime_ `php artisan madra:demo-reset` (`App\Console\Commands\DemoResetCommand`) yang membangun SQLite baru di file temporary (`database.sqlite.next`) → menjalankan `migrate --force`, `DatabaseSeeder`, dan `DemoSeeder` → membersihkan berkas upload temporer → `DB::purge('sqlite')` → melakukan _atomic swap_ & membersihkan `-wal`/`-shm` (tetap aman saat `DB::prohibitDestructiveCommands(app()->isProduction())` aktif), beserta penjadwalan otomatisnya di `routes/console.php`.
    - Paket deploy kontainer siap pakai: `deploy/demo/Dockerfile` (multi-stage FrankenPHP + PHP 8.4/8.5 + Node untuk Wayfinder/`vp build`, dengan `composer install --no-dev --no-scripts`), `deploy/demo/Caddyfile`, `deploy/demo/entrypoint.sh` (auto-init database + `schedule:work` + FrankenPHP), `deploy/demo/docker-compose.yml` (`SESSION_DRIVER=file`, `CACHE_STORE=file`), serta panduan deploy `docs/DEPLOY-DEMO.md` (VPS/Coolify, Railway/Fly.io, dan presentasi cepat via Cloudflare Tunnel bawaan).
    - Feature test komprehensif `tests/Feature/DemoModeTest.php` yang menguji perilaku saat `MADRA_DEMO_MODE=false` maupun `MADRA_DEMO_MODE=true`.
- **Tidak Termasuk:**
    - Perubahan arsitektur instalasi desktop Windows `.exe` (NativePHP + SQLite WAL tetap 100% offline-first).
    - Penyediaan/pembelian VPS, domain, atau penyertaan API key AI cloud aktif di server demo.
    - Isolasi database multi-tenant per pengunjung (demo menggunakan satu database bersama dengan auto-reset berkala).

---

## Arsitektur & Daftar Akun Demo

Seluruh 9 akun di bawah dibuat oleh `DemoSeeder` dengan data fiktif sintetis dan terhubung ke panel **Ganti Peran 1-Klik** saat `MADRA_DEMO_MODE=true`:

| Username         | Role (`UserRole`)        | Fokus Pengujian Utama di Demo                                                                         |
| ---------------- | ------------------------ | ----------------------------------------------------------------------------------------------------- |
| `demo_admin`     | `super_admin`            | Akses penuh semua modul, Audit Log, Backup (daftar arsip), Manajemen Pengguna                         |
| `demo_kamad`     | `headmaster`             | Dashboard pimpinan, antrean persetujuan (cuti GTK, disposisi, layanan surat), grafik kas & presensi   |
| `demo_operator`  | `operator`               | Data Master (Guru, Siswa, Rombel, Mapel, Periode), Impor/Ekspor Excel, Panel Server                   |
| `demo_katu`      | `head_of_administration` | Surat Masuk/Keluar PDF, Disposisi, Layanan Surat, Arsip Digital, Agenda                               |
| `demo_guru`      | `teacher`                | Jadwal mengajar hari ini, Penilaian, Bank Soal, Ujian CBT, Materi & Tugas LMS, Rapor PDF              |
| `demo_bendahara` | `treasurer`              | Buku Kas Umum (BOS/Komite/Operasional), Grafik Arus Kas 6 bulan, Tagihan & Kuitansi SPP PDF           |
| `demo_staf`      | `staff`                  | Layanan surat TU, Agenda, Scanner Presensi QR / Presensi harian, Inventaris Sarpras                   |
| `demo_siswa`     | `siswa`                  | Dashboard mobile-first siswa, kerjakan Ujian CBT aktif, kumpul Tugas LMS, riwayat SPP & Layanan Surat |
| `demo_multirole` | `teacher` + `treasurer`  | Contoh akun rangkap jabatan madrasah (tumpuk otomatis workspace Guru + Bendahara di Dashboard)        |

> **Catatan Keamanan:** Saat `MADRA_DEMO_MODE=false` (kondisi default instalasi madrasah maupun dev biasa), route `/demo/switch-role` tidak didaftarkan (`404`), banner/panel demo tidak dirender, dan middleware guardrail demo tidak dijalankan.

---

## Daftar Task

- [ ] **Task 1:** Konfigurasi `config/madra.php`, `.env.example`, `AppServiceProvider`, `bootstrap/app.php`, dan `HandleInertiaRequests`
    - Buat `config/madra.php` untuk membaca `MADRA_DEMO_MODE`, `MADRA_DEMO_RESET_INTERVAL_HOURS`, `MADRA_TRUST_PROXIES`, dan daftar akun demo resmi.
    - Perbarui `AppServiceProvider::allowLanServerBrowserAccess()` agar juga melepas `PreventRegularBrowserAccess` ketika `config('madra.demo_mode')` aktif.
    - Tambahkan konfigurasi `trustProxies` kondisional di `bootstrap/app.php` (berbasis `MADRA_TRUST_PROXIES`) untuk lingkungan reverse proxy HTTPS.
    - Bagikan prop `demo` (`enabled`, `resetIntervalHours`, `accounts`) melalui `App\Http\Middleware\HandleInertiaRequests`.
    - Verifikasi: `vendor/bin/phpstan analyse --memory-limit=512M` 0 error dan `php artisan test` eksisting tetap hijau.

- [ ] **Task 2:** Middleware Guardrail `EnsureDemoSafeAction` & proteksi akun demo inti
    - Buat `App\Http\Middleware\EnsureDemoSafeAction` dan pasang pada web/route sensitif (hanya aktif ketika `config('madra.demo_mode') === true`).
    - Blokir mutasi `/system/server/*`, `/system/backups/restore`, `import-native`, `export-native`, `destroy`, `/system/ai`, `/system/ai/test`, `user-password.update`, `profile.destroy`, serta route 2FA/Passkeys Fortify (`two-factor.*`, `passkeys.*`).
    - Tambahkan penjagaan di `UserManagementController` (atau via request/service terkait) agar akun-akun demo inti tidak dapat diubah role-nya, dinonaktifkan, atau di-reset password-nya saat mode demo aktif.
    - Verifikasi: Feature test memastikan semua endpoint terlarang ditolak rapi (redirect flash error / 403) saat `MADRA_DEMO_MODE=true`, dan berjalan normal seperti biasa saat `MADRA_DEMO_MODE=false`.

- [ ] **Task 3:** Endpoint Quick Login / Switch Role `DemoAuthController`
    - Buat `App\Http\Controllers\Demo\DemoAuthController` dan daftarkan `POST /demo/switch-role` di `routes/web.php` di dalam kondisi `if (config('madra.demo_mode'))` dengan middleware `throttle`.
    - Validasi `username` terhadap daftar akun demo yang diizinkan di `config/madra.php`, lakukan login sesi (`Auth::login`), regenerasi session ID, dan arahkan ke `/dashboard`.
    - Verifikasi: Route `POST /demo/switch-role` mengembalikan `404` saat `MADRA_DEMO_MODE=false`, dan sukses berpindah peran ke dashboard saat `MADRA_DEMO_MODE=true`.

- [ ] **Task 4:** Bangun `Database\Seeders\DemoSeeder` (Data Simulasi Lengkap Fase 1–5)
    - Buat data fiktif sintetis (tanpa NIK/NIP/NISM/nomor HP asli): profil madrasah contoh (mis. _MTsN Nusantara Contoh_), periode akademik aktif, 6+ mata pelajaran Kemenag, rombel lintas tingkat, guru/GTK lengkap dengan TMT & riwayat penugasan, siswa lengkap dengan orang tua/wali & penempatan kelas.
    - Isi data operasional dengan tanggal dinamis relatif terhadap `now()` agar selalu relevan kapan pun demo dibuka:
        - Presensi siswa & GTK 7 hari terakhir (termasuk hari ini) untuk mengisi `AttendanceTrendChart` & ringkasan harian.
        - Jadwal pelajaran pada hari berjalan (`now()->dayOfWeekIso`) agar workspace Guru & Siswa langsung terisi.
        - Surat masuk, disposisi pending & selesai, surat keluar terbit, permohonan layanan surat pending, agenda madrasah, serta arsip digital.
        - Bank soal, 1–2 ujian CBT berstatus aktif (disertai token uji coba yang ditampilkan di catatan demo) & hasil ujian selesai, materi + tugas LMS, nilai & catatan wali kelas untuk cetak Rapor PDF, serta pengajuan cuti GTK pending.
        - Buku Kas Umum (BOS, Komite, Operasional) dengan transaksi pemasukan/pengeluaran 6 bulan terakhir (`CashflowChart`), tagihan SPP lunas/cicilan/belum bayar, inventaris lokasi/barang/peminjaman/pemeliharaan, serta contoh audit log.
    - Verifikasi: Jalankan `php artisan db:seed --class=DemoSeeder` pada database fresh tanpa error; seluruh halaman utama dan widget dashboard 8 peran tampil berisi data valid.

- [ ] **Task 5:** Command `madra:demo-reset` (_Atomic SQLite Swap_) & Penjadwalan Otomatis
    - Buat `App\Console\Commands\DemoResetCommand` (`madra:demo-reset`) yang hanya berjalan jika `MADRA_DEMO_MODE=true` (atau opsi eksplisit `--force`).
    - Bangun ulang database bersih di file temporary (`database.sqlite.next`) → jalankan migrasi (`--force`) pada koneksi temporary → jalankan `DatabaseSeeder` & `DemoSeeder` → bersihkan berkas upload sementara yang bukan aset bawaan demo → jalankan `DB::purge('sqlite')` → lakukan _atomic rename_ ke `database.sqlite` serta hapus `-wal`/`-shm` lama (sehingga tidak memicu larangan `DB::prohibitDestructiveCommands(app()->isProduction())` karena tidak menjalankan `migrate:fresh` atau `db:wipe`).
    - Jadwalkan `madra:demo-reset` di `routes/console.php` sesuai `MADRA_DEMO_RESET_INTERVAL_HOURS` saat mode demo aktif.
    - Verifikasi: Uji eksekusi `php artisan madra:demo-reset` dalam kondisi `APP_ENV=production` dan `MADRA_DEMO_MODE=true` berjalan sukses dan data kembali ke kondisi awal.

- [ ] **Task 6:** Antarmuka Mode Demo (`DemoBanner`, `login.tsx`, `welcome.tsx`, `global.d.ts`)
    - Perbarui `resources/js/types/global.d.ts` untuk menambahkan tipe `SharedDemo`.
    - Buat komponen `resources/js/components/demo/demo-banner.tsx` dan pasang di `resources/js/layouts/app/app-sidebar-layout.tsx` (hanya dirender jika `demo?.enabled` bernilai `true`), berisi label Mode Demo, informasi interval auto-reset, dan dropdown/tombol pindah peran instan.
    - Perbarui `resources/js/pages/auth/login.tsx` agar menampilkan panel _"Coba Instan per Peran (Mode Demo)"_ (9 tombol akun demo) di bawah form login reguler saat `demo?.enabled` aktif.
    - Perbarui `resources/js/pages/welcome.tsx` untuk menampilkan badge penanda Live Demo dan pintasan masuk cepat saat mode demo aktif.
    - Verifikasi: `npm run check`, `npm run types:check`, dan `npm run build` bersih tanpa error/warning TypeScript atau linter.

- [ ] **Task 7:** Paket Deploy Docker FrankenPHP (`deploy/demo/*`) & Panduan `docs/DEPLOY-DEMO.md`
    - Buat `deploy/demo/Dockerfile` (multi-stage berbasis `dunglas/frankenphp` + PHP 8.4/8.5 + Node.js untuk `vp build` / Wayfinder; menjalankan `composer install --no-dev --no-scripts` lalu `php artisan package:discover` agar tidak memanggil `native:install`).
    - Buat `deploy/demo/Caddyfile`, `deploy/demo/entrypoint.sh` (menyiapkan volume persisten SQLite & storage, menjalankan reset awal bila DB kosong, menjalankan `php artisan schedule:work` di background, dan menjalankan FrankenPHP), serta `deploy/demo/docker-compose.yml` (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `MADRA_DEMO_MODE=true`, `MADRA_TRUST_PROXIES=*`).
    - Tulis panduan ringkas `docs/DEPLOY-DEMO.md` yang mencakup cara deploy ke VPS/Coolify/Railway/Fly.io maupun cara presentasi instan langsung dari PC via Cloudflare Tunnel bawaan.
    - Verifikasi: Validasi konfigurasi Docker Compose / Dockerfile syntax (dan test build image jika Docker daemon tersedia di mesin lokal).

- [ ] **Task 8:** Pengujian Otomatis (`DemoModeTest`), Verifikasi CI Penuh, & Update Dokumentasi
    - Buat `tests/Feature/DemoModeTest.php` mencakup: endpoint switch-role nonaktif (`404`) saat `MADRA_DEMO_MODE=false`, quick login seluruh peran saat `MADRA_DEMO_MODE=true`, seluruh guardrail `EnsureDemoSafeAction` (server, backup restore, AI, ganti password/hapus akun/proteksi user demo), `DemoSeeder` idempotency, dan `madra:demo-reset` di `APP_ENV=production`.
    - Jalankan `composer ci:check` (`vp check`, `tsc --noEmit`, `pint --test`, `phpstan`, `phpunit`) dan `npm run build`.
    - Perbarui `docs/STATUS.md`, centang seluruh task di `docs/plans/18-live-demo-online.md`, dan catat keputusan arsitektur Mode Live Demo di `docs/DECISIONS.md` (ADR-017).

---

## Risiko & Catatan Teknis

- **Proteksi Perintah Destruktif di Production (`AppServiceProvider`):** `DB::prohibitDestructiveCommands(app()->isProduction())` memblokir `migrate:fresh` dan `db:wipe` ketika `APP_ENV=production`. Oleh karena itu `madra:demo-reset` wajib menggunakan pola _build-and-swap_ ke file SQLite baru (`database.sqlite.next` → `migrate --force` → seed → `DB::purge('sqlite')` → atomic rename), bukan `migrate:fresh`.
- **Script `native:install` pada `composer.json`:** `post-update-cmd` memanggil `php artisan native:install`. Di `deploy/demo/Dockerfile`, instalasi dependensi PHP harus memakai `--no-scripts` lalu menjalankan `php artisan package:discover --ansi` agar container server Linux tidak mengunduh binary Electron desktop.
- **Kebutuhan PHP saat Frontend Build (`vp build`):** Proyek memakai `@laravel/vite-plugin-wayfinder`, sehingga proses `npm run build` (`vp build`) membutuhkan binary PHP + artisan yang siap pakai. Tahap build frontend pada Dockerfile harus berada di image yang memiliki PHP dan Node sekaligus.
- **Konkurensi Session & Cache saat Reset SQLite:** Saat trafik demo ramai dan proses reset menukar file `database.sqlite`, penggunaan `SESSION_DRIVER=database` dan `CACHE_STORE=database` berisiko menimbulkan lock/error sesi. Environment demo online diset menggunakan `SESSION_DRIVER=file` dan `CACHE_STORE=file`.
- **Reverse Proxy HTTPS:** Hosting di balik Cloudflare, Coolify, Traefik, Railway, atau Fly.io mengakhiri TLS di proxy. `MADRA_TRUST_PROXIES=*` perlu aktif secara kondisional agar URL aset, cookie `Secure`, dan validasi CSRF tetap sinkron.
- **Privasi Data & Zero-Leak ke Rilis Desktop:** Seluruh data pada `DemoSeeder` wajib 100% fiktif (NIK, NISM, NIP, dan telepon sintetis), dan `MADRA_DEMO_MODE` wajib bernilai `false` secara default agar tidak pernah aktif di build installer `.exe`.
