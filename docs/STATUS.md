# Status Pengembangan — MADRA Local-First School Server

> **Aturan Update:** Setiap agent wajib memperbarui file ini setiap selesai satu task/milestone agar sesi atau agent berikutnya bisa langsung melanjutkan tanpa kehilangan konteks.

**Terakhir diperbarui:** 2026-12-06  
**Fase Aktif:** Fase 1 — MVP Core & Fondasi Server (Minggu 3 selesai; siap masuk Minggu 4)  
**Plan Aktif:** [04-fase1-minggu4-backup-restore-build-exe.md](./plans/04-fase1-minggu4-backup-restore-build-exe.md) *(Draft — menunggu persetujuan user)*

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
- [ ] **Minggu 4 — Backup/Restore, Uji LAN & Build `.exe` Pertama**
  - [ ] Backup & Restore `.sqlite` + folder upload via native file dialog
  - [ ] Uji akses simultan (Desktop Admin + 5–10 HP di Wi-Fi LAN)
  - [ ] Build installer Windows (`php artisan native:build win`) & uji di PC Windows bersih

### Fase 2 — Operasional Harian Sekolah (Minggu 5–7)
- [ ] Presensi Siswa & Guru (QR card, `@zxing/browser`, jam masuk/telat, hari libur, rekap)
- [ ] Jadwal Pelajaran & Pengumuman berbasis role

### Fase 3 — Akademik, LMS & CBT (Minggu 8–11)
- [ ] Bank Soal & Ujian CBT (impor soal, timer, acak, auto-save, log pindah tab)
- [ ] LMS Ringan (materi & tugas)
- [ ] Penilaian Kurikulum Merdeka, Rapor & Kenaikan Kelas massal

### Fase 4 — Administrasi & Akses Internet (Minggu 12–14)
- [ ] Keuangan / SPP (jenis tagihan, generate massal, pembayaran, kwitansi, laporan)
- [ ] Persuratan & modul tambahan (perpustakaan/koperasi/ekskul)
- [ ] Integrasi opsional sidecar `cloudflared` (Cloudflare Tunnel)

---

## Next Step (Langkah Berikutnya)

1. Review & setujui [docs/plans/04-fase1-minggu4-backup-restore-build-exe.md](./plans/04-fase1-minggu4-backup-restore-build-exe.md).
2. Eksekusi **Task 1** Plan 04: `BackupRestoreService` (arsip `.zip` SQLite WAL + `uploads/` + validasi & safety restore).

## Blocker / Catatan

- Belum ada blocker.
