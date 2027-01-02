# Status Pengembangan — MADRA Local-First School Server

> **Aturan Update:** Setiap agent wajib memperbarui file ini setiap selesai satu task/milestone agar sesi atau agent berikutnya bisa langsung melanjutkan tanpa kehilangan konteks.

**Terakhir diperbarui:** 2027-01-02  
**Fase Aktif:** Paket Fitur `v0.2.0` (Plan 21 Selesai — Siap Review & Build Rilis `v0.2.0`)  
**Plan Terakhir Selesai:** [21-fitur-v020-demografi-jurnal-modul-pma2026.md](./plans/21-fitur-v020-demografi-jurnal-modul-pma2026.md) _(Status: Selesai — 7/7 task)_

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

### Fase 1B — Penyelarasan & Pengayaan MVP MADRA (Plan 05 — Selesai)

- [x] Identitas Madrasah lengkap (NSM 12 digit, alamat terstruktur, kepala madrasah, logo, halaman edit `/master/institution`)
- [x] Multi-Role RBAC 8 role madrasah (`user_roles` M:N) & Manajemen Pengguna (`/system/users`)
- [x] Data Siswa lengkap (NISM 18 digit otomatis & manual, NIK terproteksi, TTL & deteksi umur otomatis, Orang Tua/Wali, soft delete, Detail Siswa)
- [x] Data Guru & Pegawai (deteksi umur otomatis, TMT mulai tugas & lama pengabdian di madrasah, Riwayat Penugasan `employee_assignments`, soft delete, Detail Pegawai)
- [x] Audit Log (`audit_logs` dengan redaksi field sensitif di `/system/audit-logs`) & Arsip Digital (`document_categories` 9 kategori + `documents` storage privat di `/archive/documents`)
- [x] Penyesuaian Impor Excel EMIS 4.0 (Plan 06): penambahan `nik` (terproteksi), `tempat_lahir`, `kategori_gtk` pada GTK; pembacaan multi-sheet EMIS (`Daftar_GTK.xlsx` & `Daftar_Siswa_*.xlsx`), sanitasi format EMIS, auto-create kelas + `class_enrollments`, dan auto-link `guardians` (64/64 test lulus)
- [x] Penyempurnaan UX Madrasah & White-Label Branding (Plan 07): Landing Page pra-setup, logo madrasah menggantikan branding MADRA (sidebar, login, favicon, setup upload), jenjang khusus madrasah (`RA`/`MI`/`MTs`/`MA`/`MAK`), integrasi Kepala Madrasah & Pengguna/Peran dengan Data Guru, tingkat kelas dinamis per jenjang, Ekspor/Impor Excel & preset kurikulum Mata Pelajaran Kemenag (KMA 450/2024 & 1503/2025), status Lulus/Mutasi siswa (+ lulus massal per rombel) & Pensiun/Mutasi guru, serta sidebar dikelompokkan per modul (69/69 test lulus)

### Fase 2 — Administrasi & Persuratan TU (Plan 08 — Selesai)

- [x] Surat Masuk (`incoming_letters`), Disposisi Kepala Madrasah (`letter_dispositions` + cetak Lembar Disposisi), Surat Keluar (`outgoing_letters` dengan penomoran otomatis Kemenag + 6 template bawaan + Kop Surat Dinamis Negeri/Swasta + PDF offline DomPDF + QR verifikasi + 1-klik simpan ke Arsip Digital)
- [x] Layanan Surat (`letter_requests`: penerbitan cepat TU & pengajuan mandiri Siswa/Guru via LAN) & Agenda Kegiatan Madrasah (`school_agendas` bervisibilitas role + ringkasan di Dashboard) — 78/78 test lulus, PHPStan 0 error pada modul Fase 2, `tsc --noEmit` & `npm run build` bersih

### Fase 3 — Akademik, Presensi QR, CBT & Kepegawaian

- [x] **Fase 3A (Plan 09 — Selesai):** Pembagian Tugas Mengajar (JTM), Jadwal Pelajaran anti-bentrok + cetak, Pengaturan Jam Masuk/Telat & Hari Libur, Generator Kartu QR Massal offline, Scanner Presensi QR (`@zxing/browser` + USB Scanner/manual), Presensi Harian Siswa/GTK, dan Rekap Kehadiran Bulanan + Ekspor Excel (`.xlsx`)
- [x] **Fase 3B (Plan 10 — Selesai):** Bank Soal (PG/Benar-Salah/Esai + impor Excel `.xlsx`), Ujian CBT (token, acak soal/opsi, timer, auto-save, anti-contek deteksi pindah tab, koreksi otomatis & Esai, ekspor `.xlsx`), dan LMS Ringan (Materi Pembelajaran & Tugas/Pengumpulan/Penilaian Siswa)
- [x] **Fase 3C (Plan 11 — Selesai):** Penilaian Akademik (bobot Formatif/STS/SAS, predikat KKM otomatis, tarik rata-rata CBT/LMS), Catatan Wali Kelas & Cetak Rapor PDF offline berkop madrasah + rekap absensi, Kenaikan Kelas Massal antar periode, dan Cuti/Izin/Dinas Luar GTK + sinkronisasi otomatis presensi GTK (87/87 test lulus)

### Fase 4 — Keuangan BOS/SPP, Inventaris Sarpras & Akses Internet (Plan 12 — Selesai)

- [x] Keuangan Madrasah: Buku Kas Umum multi sumber dana (BOS/Komite/Operasional) + bukti kuitansi privat + ekspor `.xlsx`; Tagihan & Pembayaran SPP/iuran siswa + generate massal per kelas + cicilan/lunas + auto-sinkron kas + cetak Kuitansi PDF offline A5 berkop madrasah (`dompdf/dompdf`) + ringkasan kas di Dashboard
- [x] Inventaris Sarpras: Lokasi/ruangan, daftar barang & kondisi, peminjaman/pengembalian, dan log pemeliharaan (`/inventory/items`)
- [x] Integrasi opsional sidecar `cloudflared` (Cloudflare Tunnel: mode Quick Tunnel & Named Tunnel Token) di Panel Server (`/system/server`) — 92/92 test lulus (618 assertions), PHPStan 0 error, `vp check`, `tsc --noEmit` & `npm run build` bersih

### Fase 5 — Asisten AI Opsional (Add-on Terintegrasi) (Plan 13 — Selesai)

- [x] Pengaturan Provider AI Pluggable (`/system/ai`: Ollama/LM Studio lokal & Cloud BYOK OpenAI/Gemini/OpenRouter/Groq) dengan default nonaktif (100% offline-first), API key terenkripsi, dan tombol Tes Koneksi
- [x] Asisten Data & Produktivitas (`/ai/assistant`) berbasis 6 Curated Read-Only Tools RBAC-aware + Redaksi PII Otomatis (NIK, NISM/NIP, NISN, HP, email) + Human-in-the-Loop + Audit Log
- [x] Hardening Asisten AI (Plan 14 - Selesai): penyelarasan matriks RBAC tool dengan route modul (arsip, kehadiran, surat, agenda `leaders_only`), batas waktu total (deadline) per pesan AI + paksa jawaban teks di iterasi terakhir, redaksi PII pada riwayat `assistant` & format nomor HP/NISM/NISN, deteksi endpoint lokal aman (termasuk `[::1]`) - 101/101 test lulus (683 assertions), Pint & PHPStan 0 error

### Hardening Pasca Fase 5 (Plan 15 - Selesai, 7/8 task)

- [x] Scope data guru (`TeacherScopeService`): penilaian, rapor/catatan wali kelas, jadwal (index + cetak), rekap presensi (index + ekspor), materi/tugas LMS, dan bank soal dibatasi ke kelas & mapel yang diampu (ditambah kelas wali kelas); role `super_admin`/`headmaster`/`operator`/`head_of_administration` tetap bypass. Guru tanpa penugasan melihat banner arahan ke menu Tugas Mengajar
- [x] Proteksi `super_admin` aktif terakhir (`UserRoleGuardService`): penurunan role & penonaktifan akun ditolak bila tidak ada super admin aktif lain
- [x] Dashboard per role: `stats` global hanya untuk pimpinan/admin, kartu `teacherSummary` (kelas/mapel/siswa/wali kelas) untuk guru, dan `studentSummary` (kehadiran bulan ini + tagihan) untuk siswa
- [x] Sidebar dipecah menjadi grup **Keuangan** dan **Sarpras** dengan gating terpisah (inventaris tidak lagi tampil untuk guru/siswa)
- [x] Logo madrasah tampil di header dashboard, `apple-touch-icon` tunggal, dan `logoUrl()` memakai cache-buster
- [~] Penegakan tabel `permissions` (middleware/Gate) **ditunda** atas permintaan user; `User::hasPermission()` sudah ada dan teruji, siap dipakai pada plan lanjutan
- Verifikasi Plan 16 (Publikasi GitHub): `composer ci:check` lulus 100% (`vp check` 137 file bersih, `tsc --noEmit` bersih, `pint` lulus, `phpstan` level 7 0 error, `phpunit` 111/111 — 772 assertions). Repository publik `https://github.com/rizqiopel/madra-school-server` (MIT) telah dibuat lengkap dengan `README.md`, `LICENSE`, `CHANGELOG.md`, `CONTRIBUTING.md`, dan template GitHub Issues.
- [x] **Dashboard Adaptif 8 Peran & Grafik (Plan 17 — Selesai):** `DashboardDataService` kondisional per peran, urutan tumpuk otomatis multi-role (Opsi B), grafik `recharts` (`AttendanceTrendChart` 7 hari & `CashflowChart` 6 bulan), workspace harian khusus Guru (Jadwal Hari Ini, CBT, Aksi Cepat), Siswa (CBT Aktif, Jadwal Hari Ini, Tugas LMS, progress kehadiran ringan), Kepala Madrasah (Butuh Persetujuan), Bendahara (Keuangan detail + 5 transaksi terakhir tanpa noise kehadiran), TU, dan Admin/Operator (`latestBackup`) — Verifikasi `composer ci:check` lulus 100% (`phpunit` 115/115 — 926 assertions, `phpstan` 0 error, `vp build` bersih).
- [x] **Portal + Login Terpadu & Penjadwalan Mengajar Pintar (Plan 19 — Selesai):** Redesign `/` & `/login` menjadi Portal + Login Terpadu bergaya resmi portal instansi (auto-redirect `/` → `/dashboard` saat sudah login, landing pra-setup 2 kolom); pengayaan Tugas Mengajar (input multi-kelas, batch matrix per kelas, salin periode, impor/ekspor Excel `.xlsx`, dan Hari Ketersediaan Guru `teachers.available_days`); Master Slot Jam Pelajaran (`ScheduleTimeSlotService` termasuk profil khusus hari Jumat lebih pendek), Generator Jadwal Otomatis anti-bentrok (`AutoScheduleGeneratorService`), dan Grid Matriks Jadwal interaktif dengan deteksi bentrok/ketersediaan real-time — Verifikasi penuh lulus (`phpunit` 130/130 — 1.074 assertions, `pint` lulus, `phpstan` 0 error, `tsc --noEmit`, `vp check` 147 file, & `vp build` bersih).

- [x] **Paket Fitur `v0.2.0` (Plan 21 — Selesai):** Detail siswa menampilkan kelas/rombel aktif & wali kelas; Dashboard Admin menampilkan demografi siswa (L/P keseluruhan, per tingkat/kelas, per rombel, per umur); Pengaturan aktif/nonaktifkan 12 modul opsional (`/system/modules` + `EnsureModuleEnabled`); Menu Jurnal Harian Guru (Cover, Daftar Nilai, Daftar Hadir, Jurnal Mengajar + Paket PDF) & Administrasi Kelas (Jurnal Kelas, Absensi Siswa + Paket PDF); Modal unduh pembaruan aplikasi (`.exe`) dengan progress bar real-time (`%` & MB), toast notifikasi, dan buka folder/jalankan installer; serta penyelarasan standar surat keluar ke **PMA Nomor 12 Tahun 2026** (font Arial/Helvetica 11pt, pilihan kertas A4/F4, token `{kode_jabatan}`/`{kode_naskah}`, Lampiran & `Yth.`).

---

## Next Step (Langkah Berikutnya)

1. Uji langsung fitur Plan 21 di browser/NativePHP, lalu naikkan versi ke `v0.2.0` jika sudah siap rilis.
2. Jalankan `npm run build` dan `php artisan native:build win` untuk menghasilkan installer **`v0.2.0`**, lalu uji upgrade di atas `v0.1.1`.
3. Terbitkan tag & GitHub Release **`v0.2.0`** lengkap dengan `.exe` dan `SHA256SUMS.txt`.

## Blocker / Catatan

- Branch `main` di GitHub sudah dilindungi Ruleset `Protect main` (anti-hapus, anti-force-push, wajib status check `ci`, dengan bypass Admin), dan Dependabot PR #1 sudah di-merge.
- Rilis prarilis `v0.1.0-beta.1`–`v0.1.0-beta.4` telah diterbitkan; Plan 18 (`18-live-demo-online.md`) dibatalkan dan digantikan oleh konsep Interactive Guided Demo statis di `madra.web.id`.
