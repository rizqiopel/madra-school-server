# Changelog

Semua perubahan penting pada **MADRA — Madrasah Management System** dicatat pada file ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]

## [0.2.0] - 2027-01-02

### Added

- **Detail Siswa — Kelas & Rombel Aktif:** Halaman detail siswa (`/master/students/{id}`) kini menampilkan badge & informasi Kelas/Tingkat, Rombel aktif, Jurusan/Peminatan, Wali Kelas, dan Jenis Kelamin secara menonjol beserta riwayat rombel.
- **Dashboard Admin — Demografi Siswa:** Kartu demografi baru menampilkan jumlah siswa Laki-laki & Perempuan keseluruhan, rata-rata umur, serta tab rincian **Per Kelas/Tingkat**, **Per Rombel**, dan **Per Umur** (masing-masing memisahkan L, P, dan Total).
- **Kelola Modul (`/system/modules`):** Super Admin dapat mengaktifkan atau menonaktifkan 12 modul opsional (Persuratan, Arsip, Cuti GTK, Jadwal, Presensi QR, Jurnal Guru & Kelas, Penilaian/Rapor, CBT, LMS, Keuangan, Sarpras, Asisten AI) dengan proteksi middleware `EnsureModuleEnabled` dan penyembunyian otomatis di sidebar & dashboard.
- **Jurnal Harian Guru & Administrasi Kelas:** Modul baru `/academic/teaching-journals` (input jurnal digital + cetak PDF Cover, Daftar Nilai, Daftar Hadir, Template/Rekap Jurnal Mengajar, serta Paket Lengkap PDF) dan `/academic/class-journals` (input jurnal kelas + cetak PDF Template/Rekap Jurnal Kelas, Absensi Siswa bulanan, serta Paket Lengkap PDF).
- **Progres & Notifikasi Unduh Pembaruan Aplikasi (`.exe`):** Modal pembaruan di sidebar kini menampilkan progress bar real-time (`%` & MB terunduh / total MB), toast notifikasi saat mulai/selesai/gagal, serta tombol **Jalankan Installer** dan **Buka Folder Unduhan**.
- **Standar Surat PMA Nomor 12 Tahun 2026:** Preset penomoran default baru `PMA 12/2026` dengan token `{kode_jabatan}` dan `{kode_naskah}`, pilihan kertas `A4`/`F4`, font Arial/Helvetica 11pt, baris Lampiran, dan format tujuan `Yth.` (preset lama & mode klasik tetap tersedia).

## [0.1.1] - 2026-12-28

Rilis patch untuk memperbaiki error `500 Server Error` saat perangkat di jaringan Wi-Fi LAN mengakses Server LAN (FrankenPHP port `3001`).

### Fixed

- **Server LAN FrankenPHP (`LanServerService`):** Membuat `storage/framework/frankenphp/php.ini` secara dinamis saat runtime dengan `extension_dir` menunjuk langsung ke `bin/ext` milik instalasi aktif (melalui environment `PHPRC`), memperbaiki kegagalan muat driver `pdo_sqlite` (`PDOException: could not find driver`) akibat path `extension_dir` absolut yang sebelumnya ter-hardcode di `bin/php.ini`.
- **Fallback Windows (`startDetachedFallback`):** Meneruskan variabel environment runtime (`MADRA_LAN_SERVER=1` dan `PHPRC`) ke proses FrankenPHP yang dijalankan di luar NativePHP.

## [0.1.0] - 2026-12-22

Rilis publik perdana **MADRA — Madrasah Management System** yang menggabungkan seluruh fondasi Fase 1–5, penyempurnaan dari rangkaian prarilis `v0.1.0-beta.1` hingga `v0.1.0-beta.4`.

### Added

- **Portal + Login Terpadu, Dashboard Adaptif 8 Peran & Penjadwalan Pintar:** Split-screen portal instansi, workspace harian kondisional per peran (termasuk tumpuk otomatis multi-role), input Tugas Mengajar massal, hari ketersediaan guru, master slot jam pelajaran (termasuk profil Jumat pendek), dan generator jadwal otomatis anti-bentrok.
- **Identitas & Ikon Resmi MADRA:** Aset logo vektor resmi serta ikon desktop `.exe`, System Tray, dan favicon terintegrasi penuh.

### Changed

- **Mekanisme Pengecekan Update (`AppUpdateService`):** Instalasi rilis stabil (`v0.1.0`) kini menyaring rilis `prerelease` secara default agar hanya menawarkan pembaruan stabil, sementara pengguna versi beta tetap menerima notifikasi pembaruan ke `v0.1.0`.

## [0.1.0-beta.4] - 2026-12-20

### Added

- **Identitas & Ikon Resmi MADRA:** Penambahan master vektor logo resmi (`docs/branding/madra-mark-color.svg`, `madra-mark-mono.svg`, `madra-lockup.svg`) serta pembaruan penuh ikon desktop `.exe`/taskbar (`public/icon.ico`, `public/icon.png`), System Tray (`public/IconTemplate.png`, `IconTemplate@2x.png`), favicon browser (`public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png`), dan komponen `AppLogoIcon`.

## [0.1.0-beta.3] - 2026-12-18

### Added

- **Portal + Login Terpadu (`/` & `/login`):** Tampilan split-screen resmi portal instansi (logo, jenjang/status, akreditasi, NSM/NPSN, tahun ajaran aktif, kepala madrasah, alamat & kontak) berdampingan dengan form login Fortify offline, responsif untuk HP di jaringan LAN, dan auto-redirect `/` → `/dashboard` saat sudah login.
- **Tugas Mengajar Massal, Salin Periode & Impor Excel:** Input **Multi-Kelas** sekaligus, **Isi Cepat per Kelas (Batch Matrix)**, **Salin dari Periode Sebelumnya**, serta **Impor/Ekspor Excel (`.xlsx`)** lengkap dengan template dan pratinjau validasi per baris.
- **Hari Ketersediaan Guru:** Pengaturan hari hadir masing-masing guru (`teachers.available_days`) yang otomatis dihormati saat penyusunan jadwal.
- **Master Slot Jam Pelajaran & Profil Hari Jumat Pendek:** Pengaturan hari aktif KBM (5/6 hari), slot pelajaran/istirahat/pembiasaan reguler, serta profil khusus hari Jumat lebih pendek (`schedule_time_slots`).
- **Generator Jadwal Otomatis Anti-Bentrok & Grid Matriks Interaktif:** Susun jadwal 1-klik dari Tugas Mengajar (`AutoScheduleGeneratorService`, tanpa memotong jam istirahat, menghormati ketersediaan guru, nol bentrok kelas/guru), disertai editor **Grid Matriks (Hari × Jam)** dengan indikator sisa JTM dan deteksi bentrok real-time.

## [0.1.0-beta.2] - 2026-12-16

### Added

- **Penomoran Surat Keluar Fleksibel:** Pilihan 5 preset format madrasah/Kemenag, token `{sifat}` & `{tahun_ajaran}`, nomor urut awal, aturan reset tahunan/lanjut terus, sifat surat default (`B`/`P`/`S`/`R`), serta mode penomoran otomatis/manual per surat keluar.
- **Multi-Penandatangan Surat Keluar:** Dukungan 1 hingga 4 penandatangan lengkap dengan keterangan atas opsional (`Mengetahui,`), pengisian cepat dari data GTK, dan tata letak PDF adaptif.

### Changed

- **QR Verifikasi Surat Keluar:** Kode QR verifikasi dipindahkan ke bagian footer bawah halaman PDF (`@page` margin bawah disesuaikan) tanpa mengulangi teks nomor surat.

### Fixed

- **Penanggalan Surat PDF:** Tata letak tabel header meta surat kini memakai `table-layout: fixed` dan lebar kolom proporsional agar tanggal surat tidak melebihi batas tepi kanan halaman A4.

## [0.1.0-beta.1] - 2026-12-14

### Added

- **Fase 1 & 1B (Fondasi Server, Master Data & Identitas Madrasah):**
    - Aplikasi desktop local-first berbasis NativePHP Desktop v2.6 + Laravel 13 + Inertia/React 19 + SQLite WAL Mode.
    - First-Run Setup Wizard, autentikasi offline via `username`, System Tray (`MenuBar`), Panel Server LAN (FrankenPHP + QR Code offline), dan Backup/Restore `.zip`.
    - Multi-Role RBAC (8 peran madrasah), Manajemen Pengguna, Data Siswa/GTK/Orang Tua dengan soft delete, impor langsung Excel EMIS 4.0, Audit Log, Arsip Digital, dan White-Label Branding madrasah.
- **Fase 2 (Administrasi & Persuratan TU):**
    - Surat Masuk, Disposisi Kepala Madrasah, Surat Keluar (penomoran Kemenag, 6 template bawaan, Kop Surat Negeri/Swasta, cetak PDF offline DomPDF + QR verifikasi), Layanan Surat mandiri via LAN, dan Agenda Madrasah.
- **Fase 3 (Akademik, Presensi QR, CBT, LMS, Rapor & Kepegawaian):**
    - Pembagian JTM, Jadwal Pelajaran anti-bentrok, Kartu QR massal + Scanner Presensi hybrid (`@zxing/browser` + USB Scanner/manual), dan Rekap Kehadiran `.xlsx`.
    - Bank Soal, Ujian CBT (token, acak, timer, auto-save, deteksi pindah tab), LMS Ringan (Materi & Tugas), Penilaian & Cetak Rapor PDF offline, Kenaikan Kelas Massal, dan Cuti/Izin GTK.
- **Fase 4 (Keuangan, Sarpras & Cloudflare Tunnel):**
    - Buku Kas Umum (BOS/Komite/Operasional), Tagihan & Pembayaran SPP + Kuitansi PDF A5, Inventaris Sarpras, serta integrasi opsional `cloudflared` (Quick Tunnel & Named Tunnel).
- **Fase 5 (Asisten AI Opsional):**
    - Provider AI pluggable (Ollama/LM Studio lokal & Cloud BYOK, nonaktif secara default) dengan 6 read-only tools RBAC-aware, redaksi PII otomatis, dan Audit Log.
- **Hardening RBAC & Dashboard:**
    - Pembatasan scope data guru (`TeacherScopeService`), proteksi `super_admin` aktif terakhir (`UserRoleGuardService`), dashboard & sidebar berbasis kapabilitas role, dan pemisahan grup Keuangan/Sarpras.
