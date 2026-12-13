# Plan 03: Fase 1 — Minggu 3 (Data Master & Impor/Ekspor Excel)

**Status:** Selesai  
**Target Fase:** Fase 1 — Minggu 3  
**Referensi Blueprint:** Bagian 2.1, 2.2, 5.2, 6, dan 7 (Fase 1 Minggu 3)

---

## Tujuan

Menyelesaikan seluruh modul **Data Master Sekolah** (Periode Akademik, Mata Pelajaran, Guru, Siswa, Kelas/Rombel, dan Penempatan Siswa) lengkap dengan **Generate Akun / Reset Password Offline**, tabel interaktif (**TanStack Table**), validasi form type-safe (**React Hook Form + Zod**), serta **Impor & Ekspor Excel (`.xlsx`)** menggunakan `openspout/openspout` dengan pratinjau dan validasi error per baris.

## Ruang Lingkup

- **Termasuk:**
    - **Migrasi & Model Data Master (6 Tabel):**
        - `academic_periods` (`tahun_ajaran`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `is_active`)
        - `teachers` (`user_id`, `nip`, `nuptk`, `nama`, `telepon`, `foto_path`, `status`)
        - `students` (`user_id`, `nisn` UNIQUE, `nis`, `nama`, `jenis_kelamin`, `foto_path`, `status`)
        - `classes` (`academic_period_id`, `nama`, `tingkat`, `jurusan`, `wali_kelas_id`)
        - `class_enrollments` (`student_id`, `class_id`, `academic_period_id`, unique `student_id + academic_period_id`)
        - `subjects` (`kode` UNIQUE, `nama`, `kelompok`, `kkm`)
    - **Dependency Frontend & Backend:**
        - Frontend: `@tanstack/react-table`, `react-hook-form`, `zod`, `@hookform/resolvers`.
        - Backend: `openspout/openspout` (ringan, hemat RAM 4 GB, cepat untuk `.xlsx` di PHP 8.5).
    - **CRUD & Aksi Domain Sekolah (akses `role:admin,staf_tu`):**
        - **Periode Akademik** (`/master/academic-periods`): CRUD + tombol _Aktifkan Periode_ (hanya 1 periode aktif dalam 1 transaksi DB).
        - **Mata Pelajaran** (`/master/subjects`): CRUD dengan kode unik, kelompok mapel, dan KKM.
        - **Guru** (`/master/teachers`): CRUD + tombol _Generate Akun Login_ (username = NIP/NUPTK/slug) & _Reset Password_.
        - **Siswa** (`/master/students`): CRUD + tombol _Generate Akun Massal_ (username = NISN) & _Reset Password_.
        - **Kelas / Rombel & Penempatan** (`/master/classes`): CRUD kelas per periode akademik + pilih wali kelas + kelola daftar siswa di kelas (`class_enrollments`).
    - **Impor & Ekspor Excel (`.xlsx`) untuk Guru & Siswa:**
        - Download template `.xlsx` siap isi.
        - Upload `.xlsx` → **pratinjau & validasi error per baris** (duplikat NISN/NIP, kolom wajib kosong, format salah) sebelum konfirmasi impor ke SQLite dalam transaksi singkat.
        - Ekspor daftar Guru & Siswa ke `.xlsx`.
    - **Navigasi Sidebar:** Grup menu **Data Master** di `AppSidebar` untuk `admin` dan `staf_tu`.
- **Tidak Termasuk (masuk Plan 04 — Minggu 4):**
    - Backup & Restore `.sqlite` + folder upload via native file dialog.
    - Uji beban simultan LAN & build installer `.exe` (`php artisan native:build win`).

---

## Daftar Task

- [x] **Task 1: Migrasi 6 Tabel Master, Model Eloquent, Relasi & Factory**
    - Buat migrasi untuk `academic_periods`, `teachers`, `students`, `classes`, `class_enrollments`, dan `subjects`.
    - Buat model `AcademicPeriod`, `Teacher`, `Student`, `SchoolClass` (tabel `classes`), `ClassEnrollment`, dan `Subject` lengkap dengan relasi Eloquent & factory.
    - Install `openspout/openspout` (Composer) serta `@tanstack/react-table`, `react-hook-form`, `zod`, `@hookform/resolvers` (npm).
    - **Verifikasi:** `php artisan migrate:fresh --seed`, `php artisan test`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 2: CRUD Periode Akademik & Mata Pelajaran (Backend + UI TanStack Table & RHF+Zod)**
    - Buat komponen tabel reusable (`resources/js/components/school/data-table.tsx`) berbasis TanStack Table (search, sort, pagination).
    - Buat `AcademicPeriodController`, `SubjectController`, FormRequest validasi, dan halaman Inertia `master/academic-periods/index.tsx` & `master/subjects/index.tsx`.
    - Tulis feature test `tests/Feature/Master/AcademicPeriodAndSubjectTest.php` (CRUD, aturan 1 periode aktif, RBAC `admin`/`staf_tu` vs `siswa`).
    - **Verifikasi:** `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 3: CRUD Guru, Siswa, Generate Akun Offline & Reset Password**
    - Buat `AccountProvisioningService` untuk generate akun login otomatis (single & massal untuk guru/siswa dengan default password terstandar yang ditampilkan sekali ke admin) serta reset password oleh admin/staf TU.
    - Buat `TeacherController`, `StudentController`, FormRequest validasi, dan halaman Inertia `master/teachers/index.tsx` & `master/students/index.tsx`.
    - Tulis feature test `tests/Feature/Master/TeacherAndStudentTest.php` (CRUD, generate akun massal, reset password, proteksi duplikat NISN/username).
    - **Verifikasi:** `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 4: CRUD Kelas/Rombel & Penempatan Siswa (`class_enrollments`)**
    - Buat `SchoolClassController` & `ClassEnrollmentController` (CRUD kelas per periode akademik, assign wali kelas, tambah/keluarkan siswa ke kelas dengan validasi unik per periode).
    - Buat halaman Inertia `master/classes/index.tsx` & `master/classes/enrollments.tsx` (atau dialog penempatan siswa massal per kelas).
    - Tulis feature test `tests/Feature/Master/SchoolClassAndEnrollmentTest.php`.
    - **Verifikasi:** `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, dan `npm run build` lulus.

- [x] **Task 5: Impor & Ekspor Excel (`.xlsx`) dengan Pratinjau & Validasi Per Baris**
    - Buat `App\Services\ExcelMasterService` berbasis `openspout/openspout` untuk:
        - Generate template `.xlsx` (Guru & Siswa).
        - Parse & validasi baris `.xlsx` → mengembalikan ringkasan valid/error per nomor baris untuk pratinjau UI.
        - Commit impor baris valid ke SQLite dalam transaksi singkat (chunked, aman untuk SQLite WAL).
        - Ekspor `.xlsx` Guru & Siswa.
    - Buat `MasterExcelController` + komponen modal/halaman `ExcelImporter` di halaman Guru & Siswa, serta perbarui navigasi sidebar `AppSidebar`.
    - Tulis feature test `tests/Feature/Master/MasterExcelTest.php` (template download, preview error per baris, commit impor, ekspor `.xlsx`).
    - **Verifikasi:** `php artisan test`, `vendor/bin/pint --test`, `npm run types:check`, dan `npm run build` lulus.

---

## Risiko & Catatan

- **Penamaan model untuk tabel `classes`:** Karena `Class` adalah reserved keyword di PHP, model Eloquent diberi nama `App\Models\SchoolClass` dengan `protected $table = 'classes';`.
- **SQLite WAL & Impor Massal:** Saat impor ratusan siswa dari Excel, seluruh insert dibungkus transaksi singkat (atau per-chunk 100 baris) agar tidak memicu `database is locked` bagi pengguna LAN lain.
- **NativePHP `post-update-cmd`:** Saat menjalankan `composer require openspout/openspout`, pastikan memeriksa `git status` agar `config/nativephp.php` dan `app/Providers/NativeAppServiceProvider.php` tidak tertimpa oleh `native:install --force`.
