# Plan 21: Paket Fitur `v0.2.0` — Detail Siswa, Demografi Dashboard, Jurnal Guru & Kelas, Progres Download, Toggle Modul & Standar Surat PMA 12/2026

**Status:** Selesai — 7/7 task  
**Target Fase:** Rilis Minor `v0.2.0`  
**Referensi:** `docs/STATUS.md`, `docs/DECISIONS.md`, `docs/blueprint-school-server-nativephp.md`, PMA Nomor 12 Tahun 2026 (Tata Naskah Dinas Kementerian Agama)

---

## Tujuan

Menambahkan 6 peningkatan fungsional utama yang diminta pengguna secara terukur, tetap 100% offline-first, ringan di SQLite WAL & HP LAN, serta terverifikasi penuh lewat test otomatis dan build produksi:

1. **Detail Siswa menampilkan Kelas & Rombel aktif** (beserta tingkat, jurusan/peminatan, wali kelas, dan periode akademik) secara menonjol di kartu profil & ringkasan, melengkapi riwayat rombel.
2. **Dashboard Admin menampilkan Demografi Siswa lengkap:** total siswa Laki-laki vs Perempuan keseluruhan, sebaran siswa per **Tingkat/Kelas** (L, P, Total), sebaran siswa per **Rombel** (L, P, Total), dan sebaran **Umur** siswa (L, P, Total + rata-rata umur).
3. **Menu Jurnal Harian Guru & Administrasi Kelas:**
    - **Jurnal Harian Guru** (per penugasan mengajar / kelas + mapel): input & daftar catatan jurnal mengajar digital **plus** generator paket cetak PDF siap print (**Cover**, **Daftar Nilai**, **Daftar Hadir**, **Template/Isian Jurnal Mengajar**).
    - **Administrasi Kelas** (per rombel / wali kelas): input & daftar jurnal kelas harian **plus** generator paket cetak PDF siap print (**Template/Isian Jurnal Kelas** dan **Absensi Siswa**).
4. **Notifikasi & Progres Download Pembaruan Aplikasi (`.exe`):** Modal pembaruan aplikasi di `SidebarAppMeta` yang menampilkan detail rilis baru, ukuran installer `.exe`, progress bar real-time (`%`, MB terunduh / total MB), toast notifikasi saat mulai/selesai/gagal, serta tombol **Buka Folder** / **Jalankan Installer** setelah selesai (plus notifikasi unduhan internal MADRA).
5. **Pengaturan Aktif/Nonaktifkan Modul (Feature Flags):** halaman khusus Super Admin (`/system/modules`) untuk mengaktifkan atau menonaktifkan modul opsional (Persuratan & TU, Jadwal Pelajaran, Presensi QR, CBT, LMS, Penilaian & Rapor, Jurnal Guru & Kelas, Cuti GTK, Keuangan, Inventaris Sarpras, Arsip Digital, Asisten AI), menyembunyikan menu di sidebar & dashboard, serta memblokir akses route modul nonaktif lewat middleware `EnsureModuleEnabled` (Master Data & Sistem tetap wajib aktif).
6. **Penyelarasan Standar Surat dengan PMA Nomor 12 Tahun 2026:** menambah preset tata naskah dinas **PMA 12/2026** sebagai default baru (font Arial/sans-serif 11–12pt, pilihan ukuran kertas `A4` / `F4`, margin resmi, dukungan **Kode Jabatan** penandatangan & **Kode Naskah Khusus** pada format penomoran, susunan Nomor/Sifat/Lampiran/Hal sejajar tanggal di kanan, serta format `Yth.`), sementara preset lama tetap tersedia agar surat lama tetap kompatibel.

---

## Ruang Lingkup

- **Termasuk:**
    - Pembaruan `StudentController::show`, `resources/js/pages/master/students/show.tsx`.
    - Pembaruan `DashboardDataService` dan komponen demografi baru di `resources/js/pages/dashboard.tsx`.
    - Migrasi database baru: `teaching_journals` (Jurnal Harian Guru) dan `class_journals` (Jurnal Kelas), model, `JournalPdfService`, `TeachingJournalController`, `ClassJournalController`, view Blade PDF (`resources/views/pdf/journals/*`), serta halaman React baru di `resources/js/pages/academic/journals/*`.
    - Utilitas & komponen global `DownloadProgressProvider` / `useTrackedDownload` + interceptor klik tautan download global di layout aplikasi (menampilkan toast + progress bar real-time untuk seluruh download PDF/Excel/ZIP).
    - `ModuleConfigService`, middleware `EnsureModuleEnabled`, route & halaman `/system/modules`, integrasi ke `HandleInertiaRequests`, `app-sidebar.tsx`, dan `DashboardDataService`.
    - Pembaruan `LetterNumberingService`, `LetterheadService`, `LetterPdfService`, `resources/views/pdf/outgoing-letter.blade.php`, dan halaman pengaturan/form surat keluar untuk standar **PMA Nomor 12 Tahun 2026**.
    - Feature tests untuk setiap fitur baru + verifikasi penuh `composer ci:check` & `npm run build`.
- **Tidak Termasuk:**
    - Integrasi langsung API Srikandi/TTE BSrE online (MADRA tetap 100% offline-first; QR verifikasi lokal tetap dipakai).
    - Penegakan granular tabel `permissions` per aksi (tetap terpisah jika dikerjakan kemudian).

---

## Daftar Task

- [x] **Task 1: Detail Siswa — Tampilkan Data Kelas & Rombel Aktif**
    - Lengkapi `StudentController::show()` agar mengirim `activeEnrollment` (tingkat, nama rombel, jurusan, wali kelas, periode akademik aktif) serta memperkaya `enrollments` dengan wali kelas & status aktif.
    - Perbarui `resources/js/pages/master/students/show.tsx` agar menampilkan badge & baris data **Kelas / Tingkat**, **Rombel**, dan **Wali Kelas** langsung di kartu header/profil siswa (dan riwayat rombel di bawahnya).
    - Verifikasi: Feature test di `StudentController`/Master test + `tsc --noEmit`.

- [x] **Task 2: Dashboard Admin — Demografi Siswa (L/P Keseluruhan, per Tingkat, per Rombel, & per Umur)**
    - Tambahkan `buildStudentDemographics(?AcademicPeriod $activePeriod)` di `DashboardDataService.php` (aktif untuk role pimpinan/admin/operator/kepala TU):
        - Ringkasan total aktif: `total`, `male`, `female`, `average_age`.
        - Breakdown per **Tingkat/Kelas** (`tingkat`, `male`, `female`, `total`).
        - Breakdown per **Rombel** (`class_id`, `class_name`, `tingkat`, `male`, `female`, `total`).
        - Breakdown per **Umur** (`age_label` / tahun umur, `male`, `female`, `total`, termasuk kategori "Belum diisi" bila `tanggal_lahir` kosong).
    - Buat komponen `StudentDemographicsCard` di `resources/js/components/dashboard/` dengan tab ringkas (**Ringkasan & Tingkat**, **Per Rombel**, **Per Umur**) + bar/tabel L/P yang responsif.
    - Verifikasi: Feature test di `DashboardTest` + `tsc --noEmit`.

- [x] **Task 3: Fitur Mengaktifkan & Menonaktifkan Modul (`ModuleConfigService` + `/system/modules`)**
    - Buat `app/Services/ModuleConfigService.php` yang menyimpan konfigurasi modul di `system_settings` (`enabled_modules`, default semua aktif agar backward-compatible, kecuali `ai` yang tetap mengikuti `AiConfigService`).
    - Daftar modul yang dapat di-toggle Super Admin:
        - `administration` (Persuratan & TU)
        - `schedule` (Jadwal Pelajaran & Tugas Mengajar)
        - `attendance` (Presensi QR & Kehadiran)
        - `cbt` (Ujian CBT & Bank Soal)
        - `lms` (LMS Materi & Tugas)
        - `grading` (Penilaian & Rapor)
        - `journals` (Jurnal Harian Guru & Administrasi Kelas)
        - `hr` (Cuti & Izin GTK)
        - `finance` (Keuangan BOS/SPP)
        - `inventory` (Inventaris Sarpras)
        - `archive` (Arsip Digital)
        - `ai` (Asisten AI — sinkron dengan `AiConfigService`)
    - Buat middleware `App\Http\Middleware\EnsureModuleEnabled` (alias `module:...`) dan terapkan pada grup route modul terkait di `routes/web.php`.
    - Bagikan `enabledModules` via `HandleInertiaRequests`, filter item di `app-sidebar.tsx`, dan sesuaikan `DashboardDataService` agar widget modul nonaktif tidak tampil.
    - Buat controller & halaman `resources/js/pages/system/modules.tsx` (khusus `super_admin`) dengan toggle switch per modul + deskripsi dampaknya.
    - Verifikasi: Feature test `ModuleToggleTest.php` (toggle simpan, akses route modul nonaktif ditolak 403/redirect, modul wajib tidak bisa dimatikan).

- [x] **Task 4: Menu Jurnal Harian Guru & Administrasi Kelas (Input Digital + Paket Cetak PDF)**
    - Buat migrasi `create_teaching_and_class_journals_tables`:
        - `teaching_journals`: `academic_period_id`, `teaching_assignment_id`, `teacher_id`, `class_id`, `subject_id`, `journal_date`, `meeting_number`, `jam_ke`, `topic` (materi/TP), `activities` (kegiatan pembelajaran), `attendance_summary` (H/S/I/A), `notes` (catatan/refleksi), `created_by`.
        - `class_journals`: `academic_period_id`, `class_id`, `journal_date`, `jam_ke`, `subject_id` (nullable), `teacher_id` (nullable), `topic`, `teacher_present` (boolean), `absent_students` (text), `notes`, `created_by`.
    - Buat model `TeachingJournal` & `ClassJournal`, serta `JournalPdfService` (DomPDF offline) dengan 6 jenis dokumen cetak PDF:
        - **Jurnal Harian Guru:** (1) **Cover** Administrasi Guru (berlogo madrasah, nama guru, NIP, mapel, kelas, periode), (2) **Daftar Nilai** (terisi daftar siswa rombel + nilai dari `student_grades` atau kolom kosong siap tulis), (3) **Daftar Hadir** (terisi daftar siswa rombel + grid pertemuan/tanggal), (4) **Template / Rekap Jurnal Mengajar** (berisi entri digital yang sudah diinput + baris kosong siap tulis).
        - **Administrasi Kelas:** (5) **Template / Rekap Jurnal Kelas** (berisi entri jurnal kelas + baris kosong siap tulis), (6) **Absensi Siswa Kelas** (format rekap bulanan/harian siap cetak per rombel lengkap dengan kolom H/S/I/A & tanda tangan wali kelas).
        - Sertakan juga tombol **Unduh Paket Lengkap (1 PDF Gabungan)** untuk Guru dan untuk Kelas agar praktis sekali klik!
    - Hormati `TeacherScopeService` (guru hanya melihat kelas/mapel yang diampu & kelas wali kelasnya; admin/kepala madrasah/TU melihat semua).
    - Buat halaman `resources/js/pages/academic/journals/teaching.tsx` dan `resources/js/pages/academic/journals/class.tsx`, serta daftarkan di sidebar grup **Akademik** (tergating modul `journals`).
    - Verifikasi: Feature test `JournalModuleTest.php` (CRUD jurnal guru & kelas, scope guru, dan render 6 PDF + PDF gabungan).

- [x] **Task 5: Notifikasi & Progres Download Pembaruan Aplikasi (`.exe`)**
    - Perkaya `AppUpdateService::fetchLatestRelease()` agar turut mengambil metadata aset installer `.exe` dari GitHub Releases (`asset_name`, `asset_download_url`, `asset_size`, `release_notes`).
    - Tambahkan layanan unduh pembaruan di `AppUpdateService` & controller `System/AppUpdateController`:
        - `POST /system/update-download`: mengunduh installer `.exe` ke folder `Downloads` (atau `storage/app/updates/` jika tidak tersedia) menggunakan streaming HTTP dengan callback progres yang menulis status (`downloading`, `completed`, `failed`, `downloaded_bytes`, `total_bytes`, `percent`, `saved_path`, `error`) ke file status JSON secara berkala.
        - `GET /system/update-download/status`: mengembalikan progres unduhan real-time untuk di-poll UI setiap ~500ms.
        - `POST /system/update-download/open`: membuka folder tempat `.exe` tersimpan (`Shell::showInFolder`) atau menjalankan installer (`Shell::openFile`) pada mode Desktop NativePHP.
    - Perbarui `resources/js/components/sidebar-app-meta.tsx` dengan **Modal Pembaruan Aplikasi**: tombol **Unduh Pembaruan (.exe)**, progress bar real-time (`%` + `MB / MB`), toast notifikasi saat mulai, selesai, dan gagal, serta tombol **Buka Folder** / **Jalankan Installer** (dan tetap menyediakan tautan manual ke GitHub Releases).
    - Verifikasi: Feature test di `AppUpdateAndExcelFallbackTest.php` + `tsc --noEmit` & `vp check`.

- [x] **Task 6: Penyelarasan Standar Surat dengan PMA Nomor 12 Tahun 2026**
    - Perbarui `LetterNumberingService`:
        - Tambah preset **`pma_2026`** (_Standar Kemenag — PMA 12/2026_): mendukung token baru `{kode_jabatan}` dan `{kode_naskah}` (opsional, misal `BA`, `ST`, `SK`), contoh format `{seq}/{kode_jabatan}/{klasifikasi}/{bulan_angka}/{tahun}` dan `{seq}/{instansi}/{klasifikasi}/{bulan_angka}/{tahun}`.
        - Jadikan preset `pma_2026` sebagai default baru untuk instalasi baru sambil tetap mempertahankan 5 preset lama agar surat & konfigurasi lama tidak berubah paksa.
    - Perbarui `LetterheadService` & `LetterPdfService`:
        - Tambah opsi **Standar Tata Naskah** (`standard`: `pma_2026` | `klasik`), **Font** (`Arial`/`Helvetica` sebagai default PMA 12/2026 vs `Times-Roman` klasik), dan **Ukuran Kertas** (`A4` | `F4` / `215mm x 330mm`).
        - Perbarui `resources/views/pdf/outgoing-letter.blade.php` untuk menerapkan layout PMA 12/2026: font Arial/sans-serif 11pt, margin proporsional (kiri lebih lebar untuk penjilidan), blok **Nomor / Sifat / Lampiran / Hal** di kiri sejajar tanggal di kanan, penulisan tujuan **`Yth.`**, dan dukungan **Kode Jabatan** pada blok penandatangan.
    - Perbarui UI pengaturan surat & form surat keluar (`resources/js/pages/administration/outgoing-letters/index.tsx` atau halaman pengaturan kop/penomoran terkait) agar operator dapat memilih standar `PMA 12/2026`, ukuran kertas (`A4`/`F4`), dan kode jabatan.
    - Verifikasi: Feature test di `AdministrationTest` / `LetterPdfTest` (memastikan preset PMA 12/2026, kertas F4/A4, font Arial, dan backward-compatibility preset lama lulus).

- [x] **Task 7: Verifikasi Menyeluruh, Update Dokumentasi & Persiapan `v0.2.0`**
    - Jalankan `composer ci:check` (`vp check`, `tsc --noEmit`, `pint --test`, `phpstan`, `phpunit`) dan `npm run build`.
    - Perbarui `docs/STATUS.md`, `docs/DECISIONS.md` (catatan ADR untuk Module Feature Flags & Standar Surat PMA 12/2026), dan `CHANGELOG.md`.

---

## Risiko & Catatan

- **DomPDF Font Arial:** DomPDF membawa font built-in `Helvetica` (metrik identik dengan Arial di PDF standar) tanpa memerlukan file `.ttf` eksternal yang memperbesar ukuran `.exe`; kita gunakan `font-family: Arial, Helvetica, sans-serif` dengan `defaultFont = 'Helvetica'` pada mode PMA 12/2026 agar 100% offline dan ringan.
- **Backward Compatibility:** Semua modul default `true` (kecuali AI mengikuti pengaturan AI) dan surat lama tetap tampil normal tanpa migrasi destruktif.
- **NativePHP / Electron Download:** Karena Electron tidak menampilkan download bar seperti Chrome secara default, penggunaan `fetch` + `Blob` + `DownloadToastOverlay` di frontend memberikan feedback visual yang konsisten baik di jendela Desktop NativePHP maupun di browser HP/laptop lewat Wi-Fi LAN.
