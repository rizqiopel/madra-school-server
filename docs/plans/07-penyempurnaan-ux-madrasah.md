# Plan 07 — Penyempurnaan UX Madrasah, White-Label Branding & Integrasi Data Master

## Konteks & Tujuan

Menindaklanjuti 10 catatan hasil uji coba langsung oleh user terhadap aplikasi MADRA (MVP Fase 1 + Fase 1B + Impor EMIS) agar aplikasi terasa sepenuhnya milik madrasah, seluruh modul data master saling terintegrasi, dan alur administrasi siswa/guru mencakup siklus penuh (aktif, lulus, pensiun, mutasi).

## Daftar Task

- [x] **Task 1 — Landing Page sebelum Setup, Logo White-Label & Jenjang Khusus Madrasah:**
    - Izinkan rute `/` (`home`) tampil sebagai Landing Page MADRA sebelum Setup selesai (dengan tombol "Mulai Pengaturan Madrasah" → `/setup`).
    - Tambahkan upload logo opsional pada Setup Wizard (`SetupController` + `setup/index.tsx`).
    - Ubah komponen branding (`app-logo.tsx`, `auth-simple-layout.tsx`, `auth-card-layout.tsx`, `auth-split-layout.tsx`, `app-header.tsx`, `app.blade.php` favicon/title) agar otomatis memakai `school.logo_url` dan `school.nama_sekolah` begitu logo diunggah.
    - Rapikan dropdown `jenjang` di Setup Wizard & Identitas Madrasah khusus untuk madrasah: `RA`, `MI`, `MTs`, `MA`, `MAK`.
- [x] **Task 2 — Integrasi Kepala Madrasah & Pengguna/Peran dengan Data Guru:**
    - Migrasi `school_profiles`: tambah `headmaster_teacher_id` (`nullable`, FK ke `teachers`, `nullOnDelete`).
    - Di halaman Identitas Madrasah (`/master/institution`), sediakan dropdown pilih Kepala Madrasah dari Data Guru/Pegawai (otomatis sinkron `nama_kepala_madrasah`) sekaligus tetap mendukung input manual.
    - Di halaman Pengguna & Peran (`/system/users`), tampilkan info pegawai/siswa tertaut pada tabel dan sediakan dropdown opsional "Tautkan ke Guru/Tendik" pada form tambah/ubah pengguna.
- [x] **Task 3 — Tingkat Kelas Otomatis Sesuai Jenjang & Ekspor/Impor Excel Mata Pelajaran:**
    - Ubah input `tingkat` pada halaman Kelas & Rombel (`/master/classes`) menjadi pilihan dropdown otomatis sesuai `school.jenjang` (`RA` → Kelompok A/B; `MI` → Kelas 1–6; `MTs` → Kelas 7–9; `MA`/`MAK` → Kelas 10–12).
    - Tambahkan tipe `subjects` di `ExcelMasterService` + `MasterExcelController` (template, preview validasi, commit, export `.xlsx`) dan pasang `<ExcelImporter type="subjects" label="Mata Pelajaran" />` di `/master/subjects`.
- [x] **Task 4 — Status Lulus & Mutasi Siswa + Pensiun & Mutasi Guru/Tendik:**
    - Migrasi `students` & `teachers`: tambah `tanggal_keluar` (`date`, nullable) dan `keterangan_keluar` (`string(255)`, nullable); migrasi nilai status `pindah` → `mutasi` pada siswa.
    - Perbarui `StudentRequest`, `StudentController` (termasuk aksi `updateExitStatus` / lulus massal per rombel), dan UI `students/index.tsx` + `students/show.tsx` untuk status `aktif`, `lulus`, `mutasi`, `nonaktif` + detail tanggal & keterangan keluar.
    - Perbarui `TeacherRequest`, `TeacherController`, `DurationFormatter` (hitung masa tugas sampai `tanggal_keluar` jika sudah pensiun/mutasi), dan UI `teachers/index.tsx` + `teachers/show.tsx` untuk status `aktif`, `pensiun`, `mutasi`, `nonaktif` + otomatis nonaktifkan akun login saat pensiun/mutasi.
- [x] **Task 5 — Pengelompokan Menu Sidebar Sesuai Modul:**
    - Perbarui `app-sidebar.tsx` & `nav-main.tsx` untuk mengelompokkan navigasi dalam grup yang jelas: **Utama**, **Data Master**, **Arsip & Dokumen**, dan **Sistem & Server**.
- [x] **Task 6 — Verifikasi Menyeluruh, Update Dokumentasi & Commit:**
    - Tambah/sesuaikan Feature Test untuk semua fitur baru.
    - Jalankan `php artisan migrate --force`, `npm run types:check`, `npm run build`, `php artisan test`, `vendor\bin\pint --test`.
    - Update `docs/plans/07-penyempurnaan-ux-madrasah.md`, `docs/STATUS.md`, `docs/DECISIONS.md`, dan buat commit rapi.
