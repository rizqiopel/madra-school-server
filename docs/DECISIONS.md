# Architecture Decision Records (DECISIONS.md)

Log keputusan teknis penting proyek **MADRA Local-First School Server**. Setiap agent wajib membaca file ini sebelum mengubah arsitektur, dan mencatat keputusan baru saat ada pemilihan teknologi atau trade-off signifikan.

---

## ADR-001: Arsitektur Local-First Desktop dengan NativePHP

- **Tanggal:** 2026-12-06
- **Status:** Disetujui (dari Blueprint v1.1)
- **Keputusan:** Aplikasi dibungkus sebagai desktop installer Windows (`.exe`) menggunakan NativePHP (Electron) dengan Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4.
- **Alasan:** Operator sekolah tidak perlu menginstal XAMPP/Laragon atau mengurus server manual; cukup install satu `.exe` dan langsung jalan offline.

## ADR-002: SQLite WAL Mode sebagai Database Utama

- **Tanggal:** 2026-12-06
- **Status:** Disetujui (dari Blueprint v1.1)
- **Keputusan:** Menggunakan SQLite dengan pragma wajib (`journal_mode = WAL`, `foreign_keys = ON`, `busy_timeout = 5000`, `synchronous = NORMAL`).
- **Alasan:** Zero-config embedded database yang cepat untuk baca/tulis paralel di LAN sekolah sekaligus mudah di-backup/restore sebagai satu file.

## ADR-003: FrankenPHP Sidecar untuk Server Multi-User LAN

- **Tanggal:** 2026-12-06
- **Status:** Disetujui (dari Blueprint v1.1)
- **Keputusan:** Menggunakan binary sidecar `frankenphp.exe` pada `0.0.0.0:3001` untuk melayani perangkat guru/siswa di Wi-Fi LAN, bukan `php artisan serve`.
- **Alasan:** `php artisan serve` bersifat _single-threaded_ dan akan macet saat diakses banyak perangkat bersamaan (presensi/CBT).

## ADR-004: Autentikasi Offline-Friendly (Fortify + Username)

- **Tanggal:** 2026-12-06
- **Status:** Disetujui (dari Blueprint v1.1)
- **Keputusan:** Login menggunakan `username` (NISN/NIP/username) dan `password`. Fitur registrasi publik, verifikasi email, dan reset password via email dinonaktifkan; diganti dengan Reset Password oleh Admin & Generate Akun Massal.
- **Alasan:** Lingkungan jaringan sekolah offline tidak memiliki mail server/SMTP.

## ADR-005: Penyimpanan Persisten di Direktori `userData`

- **Tanggal:** 2026-12-06
- **Status:** Disetujui (dari Blueprint v1.1)
- **Keputusan:** `database.sqlite`, `uploads/`, dan `backups/` wajib disimpan di folder `userData` NativePHP (di luar folder instalasi aplikasi), disertai auto-backup sebelum migrasi skema baru.
- **Alasan:** Mencegah kehilangan data sekolah saat aplikasi diperbarui ke versi `.exe` baru.

## ADR-006: Paket `nativephp/desktop` v2.6.0 & `laravel/react-starter-kit:dev-main`

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan `nativephp/desktop` (`^2.6`, menggantikan `nativephp/electron` yang sudah deprecated/abandoned) yang mendukung resmi Laravel 13 dan PHP 8.5 (binary win-x64).
    - Menjalankan desktop dev via `php artisan native:run` / `composer native:dev` (karena `native:serve` sudah deprecated di v2.6).
    - Mematikan `Password::uncompromised()` di `AppServiceProvider` agar validasi password tidak bergantung pada internet/API eksternal (offline-first), serta mematikan `nativephp.updater.enabled` secara default.
- **Alasan:** Menjamin kompatibilitas penuh dengan Laravel 13.45 + PHP 8.5.13 dan menjaga prinsip offline-first sekolah.

## ADR-007: RBAC Native Eloquent (`UserRole` Enum) & QR Code Offline (`chillerlan/php-qrcode` v6)

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan enum `App\Enums\UserRole` + tabel RBAC native (`roles`, `permissions`, `role_has_permissions`) dan `RoleMiddleware` daripada menambah package eksternal berat.
    - Menggunakan `chillerlan/php-qrcode` v6 (`QRMarkupSVG::class`, `outputBase64: true`) untuk menghasilkan QR Code SVG offline secara langsung di server tanpa dependensi eksternal.
    - Binary sidecar (`bin/frankenphp.exe`, `bin/cloudflared.exe`) dikecualikan dari Git via `.gitignore` dan didokumentasikan di `bin/README.md`.
- **Alasan:** Menjaga ketergantungan ringan, bebas konflik versi Laravel 13, dan repo Git tetap ramping.

## ADR-008: OpenSpout v5 untuk Excel (`.xlsx`) & TanStack Table v8 + RHF/Zod

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan `openspout/openspout` v5 untuk baca/tulis `.xlsx` (template, pratinjau validasi per baris, impor chunked 100 baris per transaksi SQLite WAL, dan ekspor).
    - Mengunci `@tanstack/react-table` di `^8` untuk komponen `DataTable` reusable bersama `react-hook-form` + `zod` + `@hookform/resolvers`.
    - Menamai model Eloquent untuk tabel `classes` sebagai `App\Models\SchoolClass` (menghindari keyword `Class` di PHP).
- **Alasan:** OpenSpout berbasis streaming sehingga hemat RAM di PC server sekolah (RAM 4 GB) dan kompatibel penuh dengan PHP 8.5; TanStack Table v8 stabil dan konsisten dengan pola shadcn/ui.

## ADR-009: Backup/Restore Arsip `.zip` Native (`ZipArchive`) & Safety Restore Windows

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan `ZipArchive` bawaan PHP (`ext-zip`) untuk mengemas `database.sqlite` (setelah `PRAGMA wal_checkpoint(TRUNCATE)`), folder `uploads/`, dan `manifest.json` tanpa dependensi backup berat.
    - Saat restore di Windows, `BackupRestoreService` wajib membuat safety backup `pre-restore`, memanggil `DB::purge()` + `gc_collect_cycles()` untuk melepas file-lock SQLite, menghapus `-wal`/`-shm` lama, lalu menjalankan `migrate --force`.
    - Integrasi `Native\Desktop\Dialog` di desktop NativePHP dengan fallback download/upload HTTP untuk akses browser LAN.
- **Alasan:** Menghindari error file-lock Windows saat menimpa `.sqlite`, memastikan data sekolah aman jika file backup korup, dan menjaga ukuran installer tetap ringan.

## ADR-010: Penyelarasan Produk MADRA — Madrasah Management System (Local-First + Roadmap Gabungan)

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    1. **Identitas Produk:** Dikunci sebagai **MADRA — Madrasah Management System** (_Manage Smarter. Educate Better._), bersifat generik untuk madrasah (MI/MTs/MA/sederajat) yang konfigurasinya diisi melalui Setup Wizard.
    2. **Arsitektur Tetap Local-First Desktop:** Tetap menggunakan NativePHP Desktop (`.exe`) + SQLite WAL + FrankenPHP LAN (`0.0.0.0:3001`), namun seluruh migrasi dan query Eloquent wajib dijaga portable agar sewaktu-waktu dapat dipindah ke PostgreSQL Cloud tanpa bongkar skema.
    3. **Multi-Role RBAC Madrasah:** Memperluas RBAC menjadi relasi M:N (`user_roles`) dengan 8 role terstandar: `super_admin`, `headmaster` (Kepala Madrasah), `operator`, `head_of_administration` (Kepala TU), `teacher` (Guru/Wali Kelas), `treasurer` (Bendahara), `staff` (Staf Administrasi), dan `siswa` (untuk Presensi QR & CBT).
    4. **Roadmap Gabungan:**
        - **Fase 1B (Plan 05):** Pengayaan MVP Madrasah (Identitas Madrasah + NSM, Multi-Role & Manajemen User, Siswa Lengkap + Orang Tua/Wali + Soft Delete, Pegawai/Guru + Riwayat Penugasan, Audit Log, Arsip Digital).
        - **Fase 2:** Administrasi & Persuratan TU (Surat Masuk, Surat Keluar PDF, Disposisi, Layanan Surat, Agenda).
        - **Fase 3:** Akademik, Presensi QR (`@zxing/browser`), CBT/LMS Ringan, Penilaian/Rapor, & Kepegawaian.
        - **Fase 4:** Keuangan Madrasah (BOS/Komite/SPP, Anggaran, Transaksi), Inventaris Sarpras, & Cloudflare Tunnel (`cloudflared`).
- **Alasan:** Menyatukan kebutuhan nyata tata usaha & administrasi madrasah (tanpa biaya VPS bulanan dan 100% offline-ready) dengan kapabilitas LAN sekolah (Presensi QR & CBT).

## ADR-011: Kompatibilitas Langsung Impor Multi-Sheet EMIS 4.0 (GTK & Siswa)

- **Tanggal:** 2026-12-06
- **Status:** Disetujui
- **Keputusan:**
    - `ExcelMasterService` mendukung dua format secara otomatis (_auto-detect_): template resmi MADRA dan file export langsung **EMIS 4.0** (`Daftar_GTK.xlsx` & `Daftar_Siswa_*.xlsx`) lintas seluruh sheet.
    - Menambahkan kolom minimal yang relevan pada `teachers` (`nik` dengan proteksi role, `tempat_lahir`, `kategori_gtk` = `guru` | `tenaga_kependidikan`), tanpa menambah kolom operasional EMIS yang tidak dipakai (`penempatan`, `total_jtm`, `email_madrasah_digital`, `kebutuhan_khusus`, `disabilitas`, `nomor_kip_pip`, dan mengabaikan `Password Awal`).
    - Saat impor siswa EMIS, rombel pada kolom `Tingkat - Rombel` otomatis dibuatkan di `classes` dan siswa langsung didaftarkan ke `class_enrollments` pada periode akademik aktif (kecuali sheet/status `Tanpa Kelas atau Rombel`), serta orang tua/wali (`Ayah`, `Ibu`, `Wali` non-duplikat) otomatis ditautkan ke `guardians`.
- **Alasan:** Memangkas waktu input awal operator madrasah secara drastis karena file unduhan EMIS dapat langsung diunggah ke MADRA tanpa edit manual di Excel, sambil menjaga skema tetap ramping dan aman.

## ADR-012: Modul AI sebagai Fase Terpisah (Add-on Opsional, Bukan Dependensi Inti)

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:**
    - Modul AI ditempatkan sebagai **Fase 5 (Add-on Opsional)** setelah fondasi sistem inti (Fase 1–4) matang, bukan disisipkan lebih awal atau menjadi dependensi wajib.
    - Seluruh fitur inti MADRA wajib 100% berjalan normal secara offline tanpa AI.
    - Ketika dibangun nanti, modul AI menggunakan arsitektur **Provider Pluggable** (Cloud BYOK atau Local LLM OpenAI-compatible seperti Ollama di LAN), akses data melalui **Tool Calling terkurasi yang mewarisi RBAC user** (bukan SQL bebas), **redaksi PII otomatis** untuk mode cloud, **Human-in-the-Loop** untuk aksi tulis, serta pencatatan di `audit_logs`.
    - Mulai Fase 2 dan seterusnya, logika bisnis tetap dipisahkan bersih di `app/Services/` dan konten surat/dokumen disimpan secara terstruktur (perihal, isi teks/HTML, ringkasan) agar siap diintegrasikan sebagai _AI Tools_ di Fase 5 tanpa refactor besar.
- **Alasan:** AI berperan sebagai alat bantu untuk mempercepat dan mempermudah kerja pengguna, bukan menggantikan sistem administrasi inti yang harus kokoh, deterministik, dan offline-first sejak awal.

## ADR-013: Engine PDF Offline (`dompdf/dompdf` v3.1) & Kop Surat Dinamis Negeri/Swasta

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan `dompdf/dompdf` (`^3.1`) secara langsung melalui `App\Services\LetterPdfService` (dengan `isRemoteEnabled = false`, font standar `Times-Roman`, logo & QR verifikasi di-embed sebagai data URI base64) tanpa wrapper pihak ketiga agar 100% kompatibel dengan Laravel 13 + PHP 8.5 dan offline-first.
    - Pengaturan Kop Surat (`App\Services\LetterheadService`) disimpan terstruktur di `system_settings` (`letterhead_config`) dengan dua auto-preset sesuai `SchoolProfile->status_madrasah`:
        - **Preset Negeri:** Baris 1 Kementerian Agama RI, Baris 2 Kantor Kemenag Kab/Kota, Baris 3 Utama Nama Madrasah, 1 logo kiri default.
        - **Preset Swasta:** Baris 1 Nama Yayasan/Lembaga Penyelenggara, Baris 2 Utama Nama Madrasah, Baris 3 opsional Sub-lembaga / SK Kemenkumham / Akta Notaris, Baris Identitas (NSM/NPSN/Akreditasi), mendukung 1 atau 2 logo (kiri & kanan).
    - Menyediakan juga **Mode Upload Gambar Kop Jadi** (`PNG`/`JPG`) sebagai alternatif bagi madrasah yang sudah memiliki desain kop sendiri.
- **Alasan:** Menjawab kebutuhan nyata perbedaan tata naskah dinas Madrasah Negeri (Kemenag) dan Madrasah Swasta (Yayasan) secara fleksibel dan bebas ketergantungan internet.

## ADR-014: Presensi QR Hybrid (`@zxing/browser` Kamera + USB Barcode/Manual Fallback)

- **Tanggal:** 2026-12-07
- **Status:** Disetujui
- **Keputusan:**
    - Menggunakan token QR bertanda tangan HMAC-SHA256 lokal (`MADRA:STU:{id}:{sig}` dan `MADRA:GTK:{id}:{sig}`) yang dirender offline via `chillerlan/php-qrcode` ke halaman cetak kartu A4.
    - Halaman Scanner Presensi (`/attendance/scanner`) menyediakan dua jalur input sekaligus: kamera browser (`@zxing/browser`) dan input keyboard auto-focus untuk USB QR/Barcode Scanner atau input NISM/NISN/NIP manual, lengkap dengan cooldown anti-double-scan dan deteksi otomatis hari libur.
- **Alasan:** Browser modern membatasi akses kamera pada alamat IP LAN HTTP non-HTTPS; menyediakan jalur USB scanner & input manual berdampingan menjamin presensi gerbang/kelas tetap 100% berjalan di semua perangkat sekolah offline.

## ADR-015: Scope Data Guru Terpusat (`TeacherScopeService`) & Dashboard Berbasis Kapabilitas

- **Tanggal:** 2026-12-13
- **Status:** Disetujui
- **Keputusan:**
    - Pembatasan data guru tidak ditulis ulang di tiap controller, melainkan dipusatkan di `App\Services\TeacherScopeService` (cache per request) dengan bypass penuh untuk `super_admin`, `headmaster`, `operator`, dan `head_of_administration`; role lain (guru) dibatasi ke pasangan kelas–mapel dari `teaching_assignments` ditambah kelas yang ia menjadi wali kelas (`classes.wali_kelas_id`).
    - Controller akademik (nilai, rapor, jadwal, rekap presensi, LMS materi/tugas, bank soal) memakai service tersebut baik untuk memfilter daftar pilihan maupun memvalidasi aksi tulis; permintaan ID di luar scope di-reset ke pilihan pertama yang sah, bukan ditolak 500.
    - Dashboard mengirim `capabilities` eksplisit (`global_stats`, `master_actions`, `administration`, `attendance_summary`, `finance`) plus `stats` yang bernilai `null` untuk non-pimpinan, serta `teacherSummary`/`studentSummary` sesuai peran; frontend tidak lagi menebak hak dari daftar role mentah.
- **Alasan:** Satu sumber kebenaran mencegah scope yang tidak konsisten antar modul, menjaga query tetap ringkas (satu query daftar ID per request), dan membuat UI mengikuti hak akses backend secara deklaratif.

## ADR-016: Proteksi `super_admin` Aktif Terakhir

- **Tanggal:** 2026-12-13
- **Status:** Disetujui
- **Keputusan:** `App\Services\UserRoleGuardService` menolak perubahan yang menghapus role `super_admin` atau menonaktifkan akun bila pengguna tersebut adalah satu-satunya `super_admin` aktif. Penolakan dikembalikan sebagai redirect dengan pesan `error` (pola yang sudah dipakai `UserManagementController`), bukan 422, agar konsisten dengan validasi lain di halaman pengguna.
- **Alasan:** Sistem local-first tidak memiliki jalur pemulihan admin via email/CLI; kehilangan super admin aktif berarti aplikasi terkunci permanen. Penjagaan di satu service memudahkan pengujian dan mencegah logika tersebar.

## ADR-017: Portal + Login Terpadu & Generator Jadwal Otomatis Offline

- **Tanggal:** 2026-12-17
- **Status:** Disetujui
- **Keputusan:**
    - Menyatukan `/` (pasca-setup) dan `/login` ke satu komponen split-screen resmi (`PortalLoginView`) yang menampilkan identitas madrasah + periode aktif berdampingan dengan form login, serta mengarahkan pengguna terautentikasi di `/` langsung ke `/dashboard`.
    - Menyimpan **Hari Ketersediaan Guru** di kolom JSON nullable `teachers.available_days` (`null` = tersedia semua hari aktif) agar portabel antara SQLite dan PostgreSQL tanpa tabel pivot tambahan.
    - Menyimpan **Master Slot Jam Pelajaran** (`active_days`, `regular_slots`, dan `friday_slots` khusus hari Jumat lebih pendek) di `system_settings` (`schedule_time_slots`), serta menjalankan algoritma penjadwalan anti-bentrok (`AutoScheduleGeneratorService`) seluruhnya di memori PHP lalu menulis hasil akhir dalam satu `DB::transaction` singkat agar aman di SQLite WAL.
- **Alasan:** Memangkas langkah login di jaringan LAN, mempercepat input tugas mengajar & jadwal madrasah tanpa risiko bentrok kelas/guru, dan menjaga performa SQLite WAL tetap stabil.

## ADR-018: Pengaturan Aktif/Nonaktifkan Modul (`ModuleConfigService`) & Standar Surat PMA Nomor 12 Tahun 2026

- **Tanggal:** 2027-01-02
- **Status:** Disetujui
- **Keputusan:**
    - Menambahkan sistem feature-flag modul di `App\Services\ModuleConfigService` (disimpan di `system_settings` kunci `enabled_modules`, default seluruh 12 modul opsional aktif agar backward-compatible) yang ditegakkan lewat middleware `EnsureModuleEnabled` (`module:<key>`), filter sidebar `app-sidebar.tsx`, dan gating widget di `DashboardDataService`. Modul inti (Dashboard, Data Master, Sistem & Server) selalu aktif.
    - Menyelaraskan standar surat keluar dengan **PMA Nomor 12 Tahun 2026** tentang Tata Naskah Dinas pada Kementerian Agama (pengganti KMA 9/2016) sebagai default baru (`letter_standard = pma_2026`, font Arial/Helvetica 11pt, pilihan kertas `A4`/`F4`, margin penjilidan 25mm, baris Lampiran, penulisan tujuan `Yth.`, serta token penomoran `{kode_jabatan}` dan `{kode_naskah}`), sambil tetap mempertahankan mode `klasik` dan preset penomoran lama.
- **Alasan:** Memberi fleksibilitas madrasah menyederhanakan menu sesuai kesiapan adopsi tanpa menghapus data, sekaligus memastikan tata naskah dinas MADRA mengikuti regulasi Kemenag terbaru tahun 2026.

---

### Template ADR Baru

```markdown
## ADR-XXX: Judul Keputusan

- **Tanggal:** YYYY-MM-DD
- **Status:** Usulan | Disetujui | Digantikan oleh ADR-YYY
- **Keputusan:** Apa yang diputuskan secara spesifik.
- **Alasan:** Kenapa memilih opsi ini dan trade-off apa yang diterima.
```
