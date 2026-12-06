# Status Pengembangan — MADRA Local-First School Server

> **Aturan Update:** Setiap agent wajib memperbarui file ini setiap selesai satu task/milestone agar sesi atau agent berikutnya bisa langsung melanjutkan tanpa kehilangan konteks.

**Terakhir diperbarui:** 2026-12-06  
**Fase Aktif:** Fase 1B — Penyelarasan & Pengayaan MVP MADRA (Madrasah Management System, ADR-010)  
**Plan Aktif:** [05-fase1b-madrasah-mvp-alignment.md](./plans/05-fase1b-madrasah-mvp-alignment.md) *(Draft — menunggu persetujuan user)*

---

## Ringkasan Progres Saat Ini

- [x] Blueprint sistem selesai ([blueprint-school-server-nativephp.md](./blueprint-school-server-nativephp.md))
- [x] Workflow lintas-agent disiapkan (`AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, `docs/STATUS.md`, `docs/DECISIONS.md`, `docs/plans/`)
- [x] Inisialisasi Git repository (`git init`) & cek environment lokal (PHP 8.5.13, Composer 2.11.3, Node v24.14.1, npm 11.14.1)
- [x] Draft Plan 01 selesai ([01-fase1-minggu1-init-nativephp.md](./plans/01-fase1-minggu1-init-nativephp.md))
- [x] Inisialisasi aplikasi Laravel 13 + Inertia + React 19 + TS + Tailwind v4 + shadcn/ui (`Laravel 13.45.0`, 42/42 test lulus, `tsc --noEmit` & `npm run build` bersih)

---

## Roadmap Checklist

### Fase 1 — MVP Core & Fondasi Server (Minggu 1–4)
- [x] **Minggu 1 — Inisialisasi Proyek & Fondasi NativePHP**
  - [x] Setup Laravel 13 + Inertia.js + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui
  - [x] Konfigurasi SQLite WAL Mode (`config/database.php` & `AppServiceProvider`) + `DatabaseBackupService` (45/45 test lulus)
  - [x] Setup NativePHP Desktop v2.6.0 & auto-migrate (`php artisan migrate --force`) + auto-backup saat startup
  - [x] Setup System Tray (`MenuBar`) agar server tetap aktif di background (`OpenMainWindowRequested` + `Menu::quit`)
- [x] **Minggu 2 — Setup Wizard, Auth & Panel Server LAN**
  - [x] First-Run Setup Wizard (Profil Sekolah + Super Admin pertama) & `EnsureSchoolConfigured` middleware
  - [x] Konfigurasi Laravel Fortify mode offline (login via `username`) & RBAC (`admin`, `kepala_sekolah`, `guru`, `staf_tu`, `siswa`)
  - [x] Integrasi sidecar FrankenPHP (`0.0.0.0:3001`) + halaman Panel Server (`/system/server`: deteksi IP LAN, QR Code SVG offline, Start/Stop, ubah port, panduan Firewall)
- [x] **Minggu 3 — Data Master & Impor/Ekspor Excel**
  - [x] CRUD Periode Akademik, Kelas/Rombel, Mata Pelajaran, Guru, Siswa, dan `class_enrollments` dengan TanStack Table v8 + React Hook Form + Zod + Provisioning Akun Offline
  - [x] Impor/Ekspor Excel (`.xlsx` via `openspout/openspout` v5) lengkap dengan template, pratinjau & validasi error per baris
- [x] **Minggu 4 — Backup/Restore, Dashboard Sekolah, Uji LAN & Kesiapan Build `.exe`**
  - [x] Backup & Restore `.sqlite` + folder `uploads/` (`.zip`) via `Native\Desktop\Dialog` & browser fallback (`/system/backups`)
  - [x] Dashboard Ringkasan Sekolah (`/dashboard`) dengan data nyata & aksi cepat sesuai role
  - [x] Checklist uji LAN simultan & build Windows `.exe` ([TESTING-LAN-AND-BUILD.md](./TESTING-LAN-AND-BUILD.md)) — build pertama berhasil (`nativephp/electron/dist/MADRA School Server-0.1.0-setup.exe`, 143.87 MB)

### Fase 1B — Penyelarasan & Pengayaan MVP MADRA (Plan 05)
- [ ] Identitas Madrasah lengkap (NSM, alamat terstruktur, kepala madrasah, logo, halaman edit)
- [ ] Multi-Role RBAC 8 role madrasah (`user_roles` M:N) & Manajemen Pengguna/Role
- [ ] Data Siswa lengkap (NIK terproteksi, TTL, Orang Tua/Wali, soft delete, Detail Siswa)
- [ ] Data Guru & Pegawai + Riwayat Penugasan (`employee_assignments`) + soft delete
- [ ] Audit Log (`audit_logs`) & Arsip Digital (`document_categories`, `documents`)

### Fase 2 — Administrasi & Persuratan TU
- [ ] Surat Masuk, Surat Keluar (penomoran otomatis + template + PDF), Disposisi Kepala Madrasah
- [ ] Layanan Surat (Surat Aktif, Keterangan, Tugas) & Agenda Kegiatan Madrasah

### Fase 3 — Akademik, Presensi QR, CBT & Kepegawaian
- [ ] Jadwal Pelajaran, Pembagian Tugas Mengajar & Presensi QR Siswa/Guru (`@zxing/browser`)
- [ ] Bank Soal & Ujian CBT + LMS Ringan
- [ ] Penilaian, Rapor, Kenaikan Kelas Massal & Cuti/Izin Pegawai

### Fase 4 — Keuangan BOS/SPP, Inventaris Sarpras & Akses Internet
- [ ] Keuangan Madrasah (Sumber Dana BOS/Komite/SPP, Anggaran, Transaksi + Bukti, Laporan)
- [ ] Inventaris Sarpras (Barang, Lokasi, Peminjaman, Pemeliharaan)
- [ ] Integrasi opsional sidecar `cloudflared` (Cloudflare Tunnel)

---

## Next Step (Langkah Berikutnya)

1. Review & setujui [docs/plans/05-fase1b-madrasah-mvp-alignment.md](./plans/05-fase1b-madrasah-mvp-alignment.md).
2. Eksekusi **Task 1** Plan 05: Identitas Madrasah lengkap (NSM, alamat terstruktur, kepala madrasah, logo, halaman edit) & branding MADRA.

## Blocker / Catatan

- Belum ada blocker.
