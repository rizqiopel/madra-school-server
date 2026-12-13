# Plan 16: Publikasi Repository GitHub & Rencana Distribusi Publik

**Status:** Sedang Dikerjakan (Publikasi Repo & Etalase GitHub Selesai; Rilis `.exe` Menunggu Uji LAN)  
**Target Fase:** Pasca Fase 5 — Rilis Publik & Distribusi (`v0.1.0-beta.1`)  
**Referensi:** `docs/STATUS.md`, `docs/TESTING-LAN-AND-BUILD.md`, `bin/README.md`

---

## Tujuan

Menyiapkan repository GitHub publik yang rapi, aman, dan ramah bagi dua jenis pengunjung dari media sosial:

1. **Operator / Pengguna Madrasah (Non-Teknis):** Bisa langsung mengunduh installer Windows (`.exe`) dari halaman **GitHub Releases** dan mencobanya tanpa install PHP/Node/XAMPP.
2. **Developer / Kontributor:** Bisa clone repository, melihat arsitektur, menjalankan secara lokal, dan melapor bug atau memberi masukan melalui GitHub Issues/Discussions.

---

## Ruang Lingkup

- **Termasuk:**
    - Audit keamanan & kebersihan file sebelum push publik (`.env`, database uji, metadata sensitif, `.gitignore`).
    - Pembuatan `README.md` utama yang menarik untuk pengunjung media sosial (fitur, screenshot/demo, cara coba via `.exe` maupun dari source).
    - Penetapan `LICENSE`, `CHANGELOG.md`, `CONTRIBUTING.md`, serta template GitHub Issue (Bug Report & Feature Request).
    - Pembaruan metadata proyek (`composer.json`, `package.json`, `config/nativephp.php`).
    - Perbaikan kompatibilitas GitHub Actions CI (`.github/workflows/tests.yml`) agar status badge CI langsung hijau saat pertama kali push.
    - Pembuatan repository GitHub, push `main`, dan publikasi **GitHub Release** pertama lengkap dengan installer `.exe`, checksum SHA256, dan panduan singkat Windows SmartScreen + Firewall LAN.
    - Strategi distribusi & kanal feedback (tagging versi SemVer, aset visual/screenshot untuk sosmed, dan alur rilis berikutnya).
- **Tidak Termasuk:**
    - Pembelian sertifikat _Windows Code Signing_ berbayar (EV/OV) pada rilis awal (didokumentasikan dengan panduan SmartScreen).
    - Auto-updater berbasis server cloud berbayar (cukup notifikasi/unduh manual via GitHub Releases pada tahap awal).
    - Deployment SaaS/hosting cloud terpusat (tetap local-first).

---

## Strategi Distribusi (Dua Jalur Pengguna)

### Jalur A — Pengguna Madrasah / Tester Non-Teknis (Utama untuk Sosmed)

- **Kanal:** **GitHub Releases** (gratis, dukungan file hingga 2 GB per aset — installer `.exe` saat ini ~144 MB).
- **Aset Rilis:**
    1. `MADRA-School-Server-<versi>-setup.exe` (installer Windows x64).
    2. `SHA256SUMS.txt` (verifikasi integritas file unduhan).
    3. **Release Notes** dalam Bahasa Indonesia: daftar fitur utama, syarat minimum PC (Windows 10/11 64-bit, RAM 4 GB), langkah instalasi, catatan **Windows SmartScreen** (_More info → Run anyway_ karena belum code-signed), dan panduan **Firewall LAN** port `3001`.
- **Skema Versi (SemVer):**
    - Rilis perdana publik: `v0.1.0-beta.1` (atau `v0.1.0` — menandai tahap _public preview_ / uji coba komunitas sambil mengumpulkan feedback dari sosmed).
    - Setelah uji lapangan stabil: `v1.0.0`.

### Jalur B — Developer / Kontributor

- **Kanal:** Source code langsung di repository GitHub.
- **Kemudahan Coba Cepat:**
    - Instruksi _Quick Start_ 4–5 perintah (`git clone`, `composer setup`, `npm run build`, `php artisan native:run` atau `composer dev`).
    - Panduan mengunduh binary sidecar `bin/frankenphp.exe` & `bin/cloudflared.exe` (tetap di-gitignore agar repo ringan).
    - Opsional: _Demo Seeder_ (`DemoSchoolSeeder`) untuk mengisi data contoh madrasah (siswa, guru, jadwal, surat, kas) agar penguji tidak mulai dari nol.

---

## Daftar Task

### Bagian 1 — Audit & Kebersihan Repo Sebelum Publikasi

- [x] **Task 1:** Audit file terlacak Git & riwayat commit
    - Pastikan tidak ada `.env`, file `.sqlite` berisi data pribadi/uji nyata, API key, atau binary besar di Git history.
    - Cek file lokal seperti `GEMINI.md` dan `docs/` apakah ingin ikut dipublikasikan atau dipindah/di-ignore.
    - Perbarui metadata `composer.json` (`name`, `description`, `license`) dan `config/nativephp.php` (`website`, `repository.url`, `copyright`).
    - Verifikasi: `git ls-files` bersih dari secret/binary & `git status` bersih.

- [x] **Task 2:** Pastikan GitHub Actions CI (`.github/workflows/tests.yml`) hijau
    - Cek isi script `composer ci:check` dan selaraskan dengan kondisi lokal (termasuk 27 file lama `npm run check` yang belum terformat dan 43 temuan PHPStan level 7 agar CI langsung hijau saat push pertama).
    - Verifikasi: `composer ci:check` lulus 100% secara lokal (`vp check` 137 file bersih, `tsc --noEmit` bersih, `pint` lulus, `phpstan` level 7 0 error, `phpunit` 111/111 — 772 assertions).

### Bagian 2 — Dokumentasi & Etalase GitHub (Siap Dibagikan di Sosmed)

- [x] **Task 3:** Buat `README.md` utama di root proyek
    - Isi: tagline & nilai jual MADRA (Local-First, 1 `.exe`, Offline-First, Wi-Fi LAN, Impor EMIS 4.0), tabel ringkasan fitur Fase 1–5, tautan **Download Installer Windows (GitHub Releases)**, panduan _Quick Start_ untuk developer, tech stack, dan tautan lapor bug/diskusi.
    - Verifikasi: Preview markdown rapi, semua tautan relatif valid.

- [x] **Task 4:** Tambah dokumen standar open-source & template komunitas
    - Buat `LICENSE` (MIT License).
    - Buat `CHANGELOG.md` (format Keep a Changelog untuk rilis pertama).
    - Buat `CONTRIBUTING.md` (aturan alur PR, standar lint/test, cara lapor bug).
    - Buat `.github/ISSUE_TEMPLATE/bug_report.yml` & `feature_request.yml` agar feedback dari penonton sosmed terstruktur (versi Windows, langkah reproduksi, screenshot).
    - Verifikasi: File tersedia di root dan `.github/ISSUE_TEMPLATE/`.

- [x] **Task 5 (Opsional):** Siapkan aset visual (`docs/screenshots/`) & banner Social Preview (`1280×640`)
    - 6 screenshot tampilan kunci (`01-dashboard.png` s.d. `06-keuangan-bos.png`) + `social-preview.png` (`1280×640`) disimpan di `docs/screenshots/` dan ditampilkan di `README.md`.
    - Tinggal unggah `docs/screenshots/social-preview.png` di GitHub _Settings → General → Social preview_ (GitHub API belum mendukung upload Social Preview otomatis).

### Bagian 3 — Pembuatan Repo GitHub & Rilis Perdana

- [x] **Task 6:** Buat repository GitHub & push branch `main`
    - Buat repo publik `https://github.com/rizqiopel/madra-school-server` via `gh repo create` dengan deskripsi dan topics (`madrasah`, `laravel`, `nativephp`, `school-management`, `offline-first`, `indonesia`).
    - Verifikasi: `git remote -v` terhubung, push `main` berhasil, workflow GitHub Actions berjalan.

- [ ] **Task 7:** Build installer `.exe` terbaru & publikasikan GitHub Release pertama
    - Pastikan `bin/frankenphp.exe` ikut terbawa (atau terdokumentasi jelas cara pasangnya) sesuai konfigurasi `nativephp`.
    - Jalankan `npm run build` dan `php artisan native:build win`.
    - Hitung hash `SHA256` installer dengan PowerShell `Get-FileHash`.
    - Buat git tag (mis. `v0.1.0-beta.1`) dan unggah `.exe` + `SHA256SUMS.txt` ke GitHub Releases via `gh release create`.
    - Verifikasi: Unduh ulang `.exe` dari halaman GitHub Releases di mesin uji / folder bersih dan pastikan bisa di-install & membuka Setup Wizard.

---

## Checklist Siap Bagikan ke Sosial Media

- [ ] Tautan repo GitHub punya **Social Preview banner** (1280×640) sehingga muncul kartu gambar rapi saat di-share.
- [ ] Di bagian atas `README.md` langsung terlihat jelas: **"Mau langsung coba tanpa coding? Unduh installer `.exe` di [Releases]"**.
- [ ] Tersedia peringatan jujur & ramah soal status **Beta** (anjuran backup rutin via menu Backup `.zip`) dan **Windows SmartScreen** (karena belum code-signed).
- [ ] Jalur komunikasi jelas: GitHub Issues untuk bug, GitHub Discussions untuk ide/pertanyaan.

---

## Risiko & Catatan

- **Windows SmartScreen Warning:** Karena installer `.exe` belum ditandatangani sertifikat EV Code Signing, Windows akan menampilkan peringatan _"Windows protected your PC"_. Solusi jangka pendek: sertakan screenshot panduan _"More info → Run anyway"_ + `SHA256SUMS.txt` di Release Notes.
- **Bundling `frankenphp.exe`:** Perlu dipastikan saat `php artisan native:build win` apakah `bin/frankenphp.exe` otomatis masuk ke paket installer atau perlu ditaruh di folder tertentu agar pengguna non-teknis tidak perlu mengunduh sidecar manual.
- **Ukuran & Kuota GitHub Releases:** File ~144 MB sangat aman di GitHub Releases (batas 2 GB per file, bandwidth unduh gratis untuk repo publik).
- **CI GitHub Actions (PHP Version):** Workflow `.github/workflows/tests.yml` saat ini masih memakai PHP `8.3`, sementara `composer.lock` (`openspout` v5.15 & `symfony/*` v8.2) membutuhkan PHP `>= 8.4`. Perlu dinaikkan ke PHP `8.4`/`8.5` (plus syarat PHP di `README.md` & `composer.json`) pada pembaruan berikutnya agar badge CI hijau.
- **Proteksi Branch `main`:** Opsional mengaktifkan GitHub Ruleset ringan (anti-force-push, anti-hapus, dan wajib lulus check `ci` untuk PR, dengan bypass Admin).
