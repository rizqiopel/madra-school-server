# Plan 17: Dashboard Awal Adaptif per Peran & Visualisasi Grafik

**Status:** Selesai  
**Target Fase:** Pasca Fase 5 — Penyempurnaan UX Dashboard  
**Referensi:** `docs/DECISIONS.md` (ADR-015), `app/Http/Controllers/DashboardController.php`, `resources/js/pages/dashboard.tsx`

---

## Tujuan

Merombak tampilan halaman awal (`/dashboard`) agar benar-benar menyesuaikan kebutuhan kerja harian **seluruh 8 peran madrasah** (`super_admin`, `headmaster`, `operator`, `head_of_administration`, `teacher`, `treasurer`, `staff`, `siswa`) dengan pendekatan **tumpuk otomatis berbasis prioritas (Opsi B)** untuk akun multi-role serta penambahan **visualisasi grafik** (`recharts`) yang ringan dan 100% offline.

---

## Ruang Lingkup

- **Termasuk:**
    - Sapaan personal di header dashboard (nama pengguna, sapaan waktu WIB/WITA/WIT, badge peran aktif, identitas & logo madrasah, periode akademik aktif).
    - Arsitektur backend terstruktur: mengekstrak logika pengumpulan data dashboard ke `App\Services\DashboardDataService` agar `DashboardController` tetap ramping, hanya menjalankan query yang dibutuhkan peran aktif, dan menghormati `TeacherScopeService`.
    - Instalasi `recharts` (sesuai stack `AGENTS.md`) dan pembuatan komponen grafik reusable yang ringan, responsif, dan mendukung dark mode.
    - Pemecahan UI `dashboard.tsx` menjadi komponen widget modular di `resources/js/components/dashboard/` agar mudah dipelihara dan tersusun otomatis berdasarkan urutan prioritas peran (Opsi B).
    - Cakupan widget & grafik untuk seluruh 8 peran:
        1. **Super Admin & Operator:** KPI Master Data, Status Server LAN + info backup terakhir, Aksi Cepat Master, Grafik Tren Kehadiran 7 Hari, Persuratan, Audit Log, Agenda.
        2. **Kepala Madrasah (`headmaster`):** Blok **Butuh Persetujuan** (Cuti GTK pending, Disposisi belum selesai, Layanan Surat pending), KPI Sekolah, Grafik Tren Kehadiran 7 Hari, Grafik Arus Kas 6 Bulan (Pemasukan vs Pengeluaran), Agenda.
        3. **Kepala TU & Staf TU (`head_of_administration`, `staff`):** Blok **Antrean Persuratan & Layanan** di posisi prioritas atas (Layanan Surat pending, Surat Masuk/Keluar bulan ini, Disposisi), Aksi Cepat TU, Kehadiran Hari Ini (dengan grafik 7 hari untuk Kepala TU), Agenda.
        4. **Bendahara (`treasurer`):** Ringkasan Saldo Kas per sumber dana (BOS/Komite/Operasional) & Piutang SPP di posisi teratas, **Grafik Arus Kas 6 Bulan**, **5 Transaksi Terakhir**, Aksi Cepat Catat Kas/Tagihan SPP, Agenda _(tidak lagi dibebani kartu kehadiran harian sekolah)_.
        5. **Guru / Wali Kelas (`teacher`):** **Jadwal Mengajar Hari Ini** (jam, kelas, mapel, ruang), Ringkasan Mengajar & status Wali Kelas, **Aksi Cepat Guru** (Penilaian, Presensi Harian, CBT, LMS, Rapor PDF bila wali kelas), **Ujian CBT & Tugas LMS aktif** pada kelas yang diampu, Disposisi untuk saya & status cuti, Agenda.
        6. **Siswa (`siswa`) — Mobile-First & Ringan:** **Ujian CBT Aktif / Mendatang** (tombol langsung kerjakan), **Jadwal Pelajaran Hari Ini**, **Tugas LMS Mendatang** (status sudah/belum kumpul + deadline), **Ringkasan Kehadiran Bulan Ini** (visual progress/bar ringan tanpa chart berat), Status Tagihan SPP + tombol pengajuan Layanan Surat, Agenda.
    - Pengujian Feature Test untuk seluruh 8 peran + skenario multi-role (misal Guru merangkap Bendahara).
- **Tidak Termasuk:**
    - Drag-and-drop kustomisasi posisi widget per user.
    - Perubahan aturan RBAC route atau penegakan tabel `permissions` (tetap sesuai ADR-015).

---

## Arsitektur Komposisi Multi-Role (Opsi B)

Setiap blok widget dikontrol oleh flag `sections` / `capabilities` dari backend dan dirender berurutan sesuai prioritas peran utama user (dan peran rangkapnya):

1. **Header Personal & Madrasah** (semua peran)
2. **Blok Fokus Harian Prioritas Atas:**
    - Siswa → _CBT Aktif & Jadwal Hari Ini & Tugas LMS_
    - Guru → _Jadwal Mengajar Hari Ini & Ringkasan Mengajar + Aksi Cepat Guru_
    - Kepala Madrasah → _Butuh Persetujuan (Cuti GTK, Disposisi, Layanan Surat)_
    - Kepala TU / Staf TU → _Antrean Persuratan & Layanan TU_
    - Bendahara → _Ringkasan Keuangan & Grafik Arus Kas 6 Bulan + 5 Transaksi Terakhir_
    - Super Admin / Operator → _KPI Master Data + Server LAN & Backup Terakhir_
3. **Blok Analitik & Operasional Pendukung** (Grafik Tren Kehadiran 7 Hari, Grafik Arus Kas untuk pimpinan/admin, Aksi Cepat Master, Ringkasan Persuratan/Keuangan sekunder)
4. **Agenda Mendatang** (semua peran sesuai visibilitas) & **Audit Log Terbaru** (pimpinan/admin)

> Untuk akun multi-role (mis. Guru + Bendahara), kedua blok prioritas (_Jadwal & Ringkasan Guru_ + _Keuangan & Arus Kas_) otomatis tampil berurutan tanpa duplikasi widget bersama seperti Agenda.

---

## Daftar Task

- [x] **Task 1:** Tambah dependensi `recharts` & komponen chart dasar (`resources/js/components/dashboard/charts.tsx`)
    - Install `recharts` via npm, buat 2 komponen grafik responsif & dark-mode ready: `AttendanceTrendChart` (7 hari terakhir: Hadir & Terlambat) dan `CashflowChart` (6 bulan terakhir: Pemasukan vs Pengeluaran).
    - Verifikasi: `npm run types:check` dan `npm run build` lulus.

- [x] **Task 2:** Bangun `App\Services\DashboardDataService` & refactor `DashboardController`
    - Kumpulkan data secara lazy/kondisional per peran (`greeting`, `roleLabels`, `approvalsSummary`, `attendanceTrend`, `financeCashflow`, `recentTransactions`, `lan` + `latestBackup`, `teacherWorkspace`, `studentWorkspace`).
    - Verifikasi: `vendor/bin/phpstan analyse --memory-limit=512M` 0 error.

- [x] **Task 3:** Pecah & bangun komponen widget dashboard modular (`resources/js/components/dashboard/`)
    - Buat komponen terpisah di `resources/js/components/dashboard/` (`types.ts`, `charts.tsx`, `role-workspaces.tsx`, `operations-sections.tsx`) dan rakit di `resources/js/pages/dashboard.tsx` dengan urutan prioritas adaptif (Opsi B) untuk seluruh 8 peran dan multi-role.
    - Verifikasi: `npm run check`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 4:** Tulis & jalankan Feature Test untuk seluruh 8 peran + multi-role
    - Perbarui `tests/Feature/DashboardTest.php` mencakup 8 peran + skenario multi-role (`teacher` + `treasurer`).
    - Verifikasi: `composer ci:check` lulus 100% (`vp check`, `tsc --noEmit`, `pint`, `phpstan` level 7 0 error, `phpunit` 115/115 — 926 assertions).

- [x] **Task 5:** Update dokumentasi (`docs/STATUS.md`, `docs/plans/17-dashboard-adaptif-per-peran.md`) & commit

---

## Risiko & Catatan

- **Performa HP Siswa:** Untuk role `siswa`, komponen Recharts tidak dimuat/dirender (cukup progress bar CSS ringan untuk persentase kehadiran), sehingga halaman tetap sangat cepat di HP spek rendah lewat Wi-Fi LAN.
- **Query SQLite WAL:** Semua agregasi 7 hari dan 6 bulan menggunakan query `GROUP BY` tunggal (bukan query per hari/bulan dalam loop) agar tetap cepat dan hemat I/O.
- **Bundle Size:** `recharts` hanya di-import pada halaman dashboard (code-split otomatis oleh Vite) sehingga tidak membebani halaman login, presensi QR, atau ujian CBT.
