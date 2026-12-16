# Changelog

Semua perubahan penting pada **MADRA — Madrasah Management System** dicatat pada file ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]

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
