# Plan 19: Portal + Login Terpadu & Penjadwalan Mengajar Pintar

**Status:** Selesai  
**Target Fase:** Penyempurnaan UX & Akademik Pasca v0.1.0-beta.2  
**Referensi Blueprint:** Bagian 6 (Auth Offline-Friendly), Fase 1B (White-Label Branding), Fase 3A (Tugas Mengajar & Jadwal Pelajaran)

## Tujuan

1. Meningkatkan tampilan **Halaman Awal (`/`)** dan **Halaman Login (`/login`)** menjadi **Portal + Login Terpadu** bergaya resmi portal instansi (split-screen identitas madrasah + form login langsung tanpa 2× klik, otomatis redirect ke `/dashboard` jika sudah login, serta landing pra-setup MADRA yang lebih profesional).
2. Mempercepat pengisian **Tugas Mengajar (JTM)** agar tidak input satu-satu melalui input multi-kelas, batch matrix per kelas, salin dari periode sebelumnya, impor/ekspor Excel (`.xlsx`), serta pengaturan **Hari Ketersediaan Guru**.
3. Mempermudah penyusunan **Jadwal Mengajar** agar cepat dan dijamin **anti-bentrok** melalui pengaturan **Slot Jam Pelajaran** (termasuk jadwal hari Jumat lebih pendek), **Generator Jadwal Otomatis** 1-klik dari Tugas Mengajar, serta **Grid Matriks Interaktif** dengan cek bentrok real-time dan edit/hapus slot.

## Ruang Lingkup

- **Termasuk:**
    - Redesign `/` & `/login` menjadi Portal + Login Terpadu (resmi, responsif HP, offline-first) + redirect otomatis `/` → `/dashboard` saat sudah login.
    - Redesign tampilan pra-setup `/` sebelum Setup Wizard selesai.
    - Penambahan kolom `available_days` (JSON nullable) pada `teachers` untuk **Hari Ketersediaan Guru**.
    - Penyempurnaan modul **Tugas Mengajar** (`/academic/teaching-assignments`): input multi-kelas, batch matrix per kelas, salin dari periode sebelumnya, impor/ekspor Excel `.xlsx` (OpenSpout v5) dengan template & validasi per baris, panel atur Hari Ketersediaan Guru, serta filter kelas/guru dan rekap JTM lengkap.
    - Penyempurnaan modul **Jadwal Pelajaran** (`/academic/schedules`): pengaturan Slot Jam Pelajaran (5/6 hari aktif, slot pelajaran/istirahat/upacara, profil khusus hari Jumat lebih pendek), Generator Jadwal Otomatis anti-bentrok (menghormati JTM, ketersediaan guru, istirahat, dan pengelompokan JP), editor grid matriks interaktif (tambah rentang jam, edit, hapus, indikator sisa JTM & bentrok real-time), serta penyesuaian cetak jadwal.
- **Tidak Termasuk:**
    - Perubahan mekanisme autentikasi Fortify (tetap offline via `username`, tanpa registrasi publik/SMTP).
    - Penjadwalan berbasis ruangan khusus otomatis (ruangan tetap opsional per slot).

## Daftar Task

- [x] **Task 1: Portal + Login Terpadu & Landing Pra-Setup (`/` & `/login`)**
    - Perbarui route `/` (redirect ke `/dashboard` jika sudah login & madrasah sudah terkonfigurasi; kirim data profil madrasah lengkap + periode akademik aktif).
    - Buat komponen shared `PortalLoginView` bergaya resmi portal instansi (split-screen: kiri identitas madrasah, logo, jenjang/status/akreditasi, NSM/NPSN, tahun ajaran aktif, kepala madrasah, alamat & kontak; kanan form login Fortify; mobile-first langsung tampilkan form login tanpa scroll jauh).
    - Perbarui `resources/js/pages/welcome.tsx` (mode pra-setup 2 kolom + panduan 3 langkah; mode pasca-setup menggunakan `PortalLoginView`) dan `resources/js/pages/auth/login.tsx` agar konsisten.
    - Verifikasi: Feature test route `/` (pra-setup, guest pasca-setup, authenticated redirect ke `/dashboard`), `/login`, `npm run types:check`, `npm run build`.

- [x] **Task 2: Skema & Fitur Hari Ketersediaan Guru + Pengayaan Tugas Mengajar (Bulk, Matrix, Copy, Excel)**
    - Tambah migrasi kolom `available_days` (JSON nullable) pada tabel `teachers` & update model `Teacher`.
    - Tambah endpoint di `TeachingAssignmentController`:
        - `storeBulk` (1 guru + 1 mapel + JTM ke banyak kelas sekaligus),
        - `storeClassMatrix` (simpan batch semua mapel untuk 1 kelas),
        - `copyFromPeriod` (salin tugas mengajar dari periode sebelumnya dengan pemetaan nama kelas),
        - `updateAvailability` (atur hari ketersediaan guru),
        - `excelTemplate`, `excelExport`, `excelPreview`, `excelCommit` (via `TeachingAssignmentExcelService` menggunakan `openspout/openspout` v5).
    - Perbarui UI `resources/js/pages/academic/teaching-assignments/index.tsx` dengan mode input Multi-Kelas, Batch per Kelas, Salin Periode, Impor/Ekspor Excel, panel Ketersediaan Guru, filter kelas/guru, dan rekap JTM lengkap.
    - Verifikasi: Feature test PHPUnit untuk seluruh aksi bulk/matrix/copy/availability/Excel, `vendor/bin/phpstan analyse`, `npm run types:check`.

- [x] **Task 3: Master Slot Jam Pelajaran (Termasuk Hari Jumat Lebih Pendek) & Generator Jadwal Otomatis**
    - Buat `ScheduleTimeSlotService` (menyimpan konfigurasi `schedule_time_slots` di `system_settings`: `active_days`, `regular_slots`, `friday_slots`, lengkap dengan preset default madrasah).
    - Buat `AutoScheduleGeneratorService` (algoritma offline anti-bentrok berbasis backtracking/greedy: membaca JTM belum terjadwal, memecah JP menjadi blok berurutan mis. 2 JP, menghormati Hari Ketersediaan Guru, slot non-pelajaran, dan menjamin nol bentrok kelas & guru; mengembalikan ringkasan hasil + daftar sisa JP jika ada yang belum muat).
    - Tambah endpoint di `LessonScheduleController`: simpan pengaturan slot jam, generate jadwal otomatis (opsi hanya isi sisa / reset & susun ulang periode aktif), edit slot (`update`), dan simpan rentang jam (`store` mendukung multiple `period_numbers`).
    - Perbarui validasi di `ScheduleService` agar juga memvalidasi bentrok saat `update` dan memperingatkan/menolak jika guru tidak tersedia pada hari tersebut.
    - Verifikasi: Unit & Feature test PHPUnit untuk `ScheduleTimeSlotService`, `AutoScheduleGeneratorService` (termasuk ketersediaan guru, jadwal Jumat pendek, dan nol bentrok), serta `LessonScheduleController`.

- [x] **Task 4: Editor Grid Matriks Jadwal Interaktif & Cetak Jadwal**
    - Perbarui `resources/js/pages/academic/schedules/index.tsx`:
        - Panel/Modal **Pengaturan Slot Jam Pelajaran** (atur hari aktif, jam reguler, dan jam khusus hari Jumat).
        - Tombol **Generate Jadwal Otomatis** dengan dialog konfirmasi & ringkasan hasil (berhasil terplot vs sisa JP).
        - Tampilan **Grid Matriks (Hari × Slot Jam)** untuk mode filter per Kelas maupun per Guru, menampilkan baris Istirahat/Upacara secara visual dan menyesuaikan jumlah slot hari Jumat.
        - Klik sel kosong untuk tambah (bisa pilih rentang 1–3 JP berurutan), klik sel terisi untuk Edit/Hapus.
        - Indikator **sisa JTM** tiap Tugas Mengajar dan **deteksi bentrok/ketersediaan guru real-time** langsung di dropdown sebelum simpan.
    - Perbarui `resources/views/pdf/schedule-print.blade.php` agar mendukung slot jam & hari aktif sesuai pengaturan.
    - Verifikasi: `composer ci:check` (`vp check`, `tsc --noEmit`, `pint`, `phpstan`, `phpunit`) dan `npm run build` lulus 100%.

- [x] **Task 5: Dokumentasi & Update Status**
    - Perbarui `docs/STATUS.md`, `docs/DECISIONS.md` (ADR baru bila ada keputusan arsitektur penting), dan centang semua item di plan ini.
    - Verifikasi: Pastikan working tree bersih dan siap commit.

## Risiko & Catatan

- **Performa Generator Jadwal di SQLite WAL:** Seluruh komputasi penjadwalan dilakukan di memori PHP terlebih dahulu, lalu hasil akhirnya ditulis ke SQLite dalam **satu transaksi singkat** (`DB::transaction`) agar tidak memicu `database is locked`.
- **Kompatibilitas Data Lama:** Jadwal lama yang sudah ada sebelum pengaturan slot jam tetap terbaca normal; pengaturan slot jam menyediakan preset default otomatis jika belum pernah dikonfigurasi.
- **Impor Excel Tugas Mengajar:** Pencocokan kelas/mapel/guru dilakukan secara case-insensitive dengan validasi pratinjau per baris sebelum commit agar operator melihat error dengan jelas.
