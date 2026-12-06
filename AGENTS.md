# AGENTS.md — Panduan Kerja Agent Proyek MADRA (Local-First School Server)

Dokumen ini adalah **Single Source of Truth** untuk semua AI coding agent (Antigravity, Claude Code, Codex, Cursor, Windsurf, dll.) yang bekerja di repository ini.

---

## 1. Protokol Awal Sesi (Wajib Sebelum Bertindak)

Sebelum menulis kode, membuat rencana, atau mengubah konfigurasi, baca secara berurutan:
1. `docs/STATUS.md` — pahami fase aktif, progres terakhir, dan *next step*.
2. `docs/DECISIONS.md` — pahami keputusan arsitektur yang sudah dikunci agar tidak dilanggar atau diulang.
3. `docs/blueprint-school-server-nativephp.md` — rujukan spesifikasi, skema database, dan roadmap utama.
4. Plan aktif di `docs/plans/` (jika sedang mengerjakan suatu fase/fitur).

---

## 2. Ringkasan Proyek & Batasan Arsitektur (Non-Negotiable)

- **Produk:** **MADRA — Madrasah Management System** (*Manage Smarter. Educate Better.*), All-in-One **Local-First Desktop Server (`.exe`)** untuk administrasi, tata usaha, akademik, presensi QR, CBT, keuangan, dan arsip madrasah via PC server & Wi-Fi LAN (serta opsional Cloudflare Tunnel).
- **Tech Stack Utama:**
  - Backend: **Laravel 13** + **Laravel Fortify** + **NativePHP (Desktop / Electron)**
  - Frontend: **Inertia.js** + **React 19** + **TypeScript** + **Tailwind CSS v4** + **shadcn/ui (Radix UI)**
  - Form/Tabel/Chart: **React Hook Form + Zod**, **TanStack Table**, **Recharts**
  - Database: **SQLite (WAL Mode)**
  - LAN HTTP Server: **FrankenPHP** (`0.0.0.0:3001`)
  - Tunnel Opsional: `cloudflared`
- **Aturan Arsitektur Wajib:**
  1. **Offline-First & LAN-First:** Jangan bergantung pada internet/CDN/SMTP. Nonaktifkan registrasi publik, verifikasi email, dan reset password via email di Fortify. Login menggunakan `username` (NISN/NIP/username).
  2. **SQLite WAL Mode Wajib:** Setiap boot koneksi SQLite harus menjalankan `PRAGMA journal_mode = WAL`, `foreign_keys = ON`, `busy_timeout = 5000`, `synchronous = NORMAL`. Hindari transaksi panjang atau tulis berat di dalam loop.
  3. **Jangan Pakai `php artisan serve` untuk LAN:** Gunakan binary sidecar **FrankenPHP** untuk akses multi-user LAN agar request paralel tidak saling antre.
  4. **Data Persisten di `userData`:** `database.sqlite`, `uploads/`, dan `backups/` wajib disimpan di direktori `userData` NativePHP (di luar folder instalasi aplikasi) agar aman saat update `.exe`.
  5. **Lokalisasi & Ringan untuk HP Siswa:** Bahasa default **Bahasa Indonesia (`id`)**, timezone mengikuti lokasi sekolah (`Asia/Jakarta` / `Asia/Makassar` / `Asia/Jayapura`). UI klien (presensi, CBT) harus ringan, mobile-first, dan minim animasi berat.
  6. **RBAC Multi-Role Madrasah:** Role inti adalah `super_admin`, `headmaster`, `operator`, `head_of_administration`, `teacher`, `treasurer`, `staff`, dan `siswa` (mendukung multi-role `user_roles` untuk rangkap jabatan staf madrasah). Data inti (siswa, pegawai, surat, transaksi) menggunakan **soft delete** dan **audit log**.

---

## 3. Workflow Pengembangan Wajib

Setiap perubahan fitur, modul, atau refactor besar **wajib** mengikuti 5 tahap ini:

### Tahap 1 — Klarifikasi & Spec Singkat
- Pastikan ruang lingkup fitur cocok dengan `docs/blueprint-school-server-nativephp.md` dan `docs/STATUS.md`.
- Jika ada ambiguitas yang berdampak besar pada desain/UX/skema DB, tanyakan ke user sebelum lanjut.

### Tahap 2 — Buat Plan Tertulis (`docs/plans/`)
- Sebelum menulis kode untuk fitur baru atau fase baru, buat file rencana di `docs/plans/NN-nama-fitur.md` (lihat template di `docs/plans/README.md`).
- Pecah pekerjaan menjadi task-task kecil yang dapat diverifikasi secara independen.
- Minta persetujuan user sebelum eksekusi jika rencana menyangkut modul besar atau perubahan arsitektur.

### Tahap 3 — Eksekusi Bertahap
- Kerjakan satu task pada satu waktu sesuai urutan di plan.
- Jangan melakukan *scope creep* (ubah file/fitur di luar task yang sedang dikerjakan).
- Catat setiap keputusan teknis penting (pemilihan library, trade-off arsitektur, perubahan skema) ke `docs/DECISIONS.md`.

### Tahap 4 — Verifikasi Sebelum Klaim Selesai
- **Dilarang** menyatakan task selesai tanpa menjalankan verifikasi nyata dan melihat hasilnya lulus:
  - Backend: test Laravel (`php artisan test`) / migrasi bersih.
  - Frontend: typecheck (`npm run types` / `tsc --noEmit`), lint, dan build (`npm run build`).
  - Runtime: uji fitur yang diubah secara langsung jika memungkinkan.
- Saat debugging, selalu cari **akar masalah (*root cause*)** terlebih dahulu sebelum menambal gejala.

### Tahap 5 — Update Memori Proyek & Commit
- Setiap selesai satu task/milestone:
  1. Centang item di file plan aktif (`docs/plans/...`).
  2. Perbarui `docs/STATUS.md` (progres terakhir, task berikutnya, dan blocker jika ada).
  3. Perbarui `docs/DECISIONS.md` jika ada keputusan teknis baru.
  4. Jika Git sudah aktif, buat commit kecil dan deskriptif per task (format: `feat:`, `fix:`, `docs:`, `chore:`).

---

## 4. Konvensi Direktori Dokumentasi

```text
docs/
├── blueprint-school-server-nativephp.md  # Blueprint arsitektur & roadmap utama
├── STATUS.md                             # Status hidup (fase aktif & next step)
├── DECISIONS.md                          # Log keputusan arsitektur (ADR)
└── plans/                                # Rencana implementasi per fase/fitur
    ├── README.md                         # Panduan & template plan
    └── 01-...md                          # Plan per milestone
```

---

## 5. Perintah Penting Proyek

- Backend test: `php artisan test`
- PHP lint/format: `vendor/bin/pint --test` (perbaiki otomatis: `vendor/bin/pint`)
- Static analysis: `vendor/bin/phpstan analyse`
- Frontend dev/build: `npm run dev` / `npm run build`
- Frontend lint/format: `npm run check` / `npm run check:fix`
- Type check: `npm run types:check` (`tsc --noEmit`)
- NativePHP dev: `php artisan native:run` (atau `composer native:dev`)
- NativePHP migrate (dev DB): `php artisan native:migrate`
- NativePHP build Windows: `php artisan native:build win`
