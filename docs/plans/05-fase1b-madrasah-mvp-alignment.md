# Plan 05: Fase 1B — Penyelarasan & Pengayaan MVP MADRA (Madrasah Management System)

**Status:** Draft (Menunggu Persetujuan User)  
**Target Fase:** Fase 1B — Pengayaan Fondasi MVP sebelum Fase 2  
**Referensi:** `docs/DECISIONS.md` (ADR-010), Product Blueprint v1.0, & Technical Architecture v1.1

---

## Tujuan
Menyelaraskan fondasi Fase 1 yang sudah berjalan dengan identitas, struktur data, keamanan, dan kebutuhan operasional nyata **MADRA — Madrasah Management System (MTs Darussalam Ariyojeding)** tanpa membuang kode yang sudah terverifikasi, sekaligus menjaga seluruh migrasi 100% portable (SQLite WAL ↔ PostgreSQL).

## Ruang Lingkup
- **Termasuk:**
  - **Identitas Madrasah Lengkap & Halaman Edit (`/master/institution`):**
    - Tambah kolom di `school_profiles`: `nsm` (Nomor Statistik Madrasah), `desa`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `email`, `status_madrasah` (Negeri/Swasta), `nama_kepala_madrasah`, plus upload `logo`.
    - Update Setup Wizard (`/setup`), brand/copywriting ke **MADRA — Madrasah Management System**, dan tambahkan halaman edit Identitas Madrasah.
  - **Multi-Role RBAC Madrasah (`user_roles` M:N) & Pengaturan Pengguna (`/settings/users`):**
    - Tambah tabel pivot `user_roles` (`user_id`, `role_id`) & kolom `users.last_login_at`.
    - Standarisasi 8 role di `UserRole` & `RolePermissionSeeder`: `super_admin`, `headmaster`, `operator`, `head_of_administration`, `teacher`, `treasurer`, `staff`, `siswa` (tetap kompatibel dengan akun `admin` lama melalui migrasi data otomatis ke `super_admin`).
    - Halaman **Manajemen Pengguna & Role** (tambah user, assign multi-role / rangkap jabatan, aktif/nonaktifkan akun, reset password offline).
  - **Data Siswa Lengkap + Orang Tua/Wali + Soft Delete:**
    - Tambah kolom `students`: `nik` (dengan pembatasan akses), `tempat_lahir`, `tanggal_lahir`, `agama`, `alamat`, `telepon`, `tanggal_masuk`, `status_masuk`, `deleted_at` (soft delete).
    - Tambah tabel `guardians` & `student_guardians` (`relationship`: Ayah/Ibu/Wali, `is_primary`).
    - Tambah halaman **Detail Siswa** (`/master/students/{student}`: tab Profil, Data Orang Tua/Wali, Riwayat Kelas) serta filter kelas & status di daftar siswa.
  - **Guru & Tenaga Kependidikan + Riwayat Penugasan + Soft Delete:**
    - Perluas tabel `teachers` agar mencakup Guru & Tendik: `jenis_kelamin`, `tanggal_lahir`, `email`, `jenis_kepegawaian` (ASN/Non-ASN/GTY/GTT), `jabatan`, `pendidikan`, `alamat`, `deleted_at` (soft delete).
    - Tambah tabel `employee_assignments` (`teacher_id`, `academic_period_id`, `position`, `assignment_type`, `start_date`, `end_date`) + halaman **Detail Pegawai & Riwayat Penugasan**.
  - **Audit Log (`audit_logs`) — Wajib P0:**
    - Tabel `audit_logs` (`user_id`, `action`, `module`, `entity_type`, `entity_id`, `old_values` JSON, `new_values` JSON, `ip_address`, `user_agent`).
    - `AuditService` (otomatis menyaring field sensitif seperti `password`, `remember_token`, `two_factor_secret`) + pencatatan Login & CRUD Data Master + halaman **Audit Log** (`/system/audit-logs`, khusus `super_admin` & `headmaster`).
  - **Arsip Digital (`document_categories`, `documents`) — Target MVP:**
    - Tabel `document_categories` (mendukung kategori induk `parent_id`) + seeder 9 kategori default madrasah (Kelembagaan, Akademik, Kesiswaan, Kepegawaian, Keuangan, Sarpras, Surat Menyurat, Akreditasi, Kegiatan Madrasah).
    - Tabel `documents` (file disimpan di storage privat, validasi MIME/ukuran, visibility `private`/`restricted`/`shared`, download terproteksi hak akses) + halaman **Arsip Digital** (`/archive/documents`).
- **Tidak Termasuk (masuk Fase 2–4):**
  - Surat Masuk, Surat Keluar PDF, Disposisi, Layanan Surat, Agenda (Fase 2).
  - Presensi QR, Jadwal Pelajaran, CBT/LMS, Penilaian & Rapor (Fase 3).
  - Keuangan BOS/Komite/SPP & Inventaris Sarpras (Fase 4).

---

## Daftar Task

- [ ] **Task 1: Identitas Madrasah (NSM, Alamat Lengkap, Logo, Halaman Edit) & Branding MADRA**
  - Migrasi tambah kolom madrasah di `school_profiles` (`nsm`, `desa`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `email`, `status_madrasah`, `nama_kepala_madrasah`).
  - Perbarui `SetupWizardController` + `setup/index.tsx` (termasuk input NSM & status madrasah) dan buat `InstitutionController` + halaman `master/institution/edit.tsx` (termasuk upload logo ke `uploads/public/logo`).
  - Tulis feature test `tests/Feature/Master/InstitutionProfileTest.php`.
  - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [ ] **Task 2: Multi-Role RBAC Madrasah (`user_roles` M:N, 8 Role) & Manajemen Pengguna**
  - Migrasi tabel `user_roles` + kolom `users.last_login_at` + migrasi data role eksisting (`admin`→`super_admin`, `kepala_sekolah`→`headmaster`, `staf_tu`→`operator`, `guru`→`teacher`).
  - Perbarui `UserRole` enum, `User` model (`roles()`, `hasRole()`, `hasAnyRole()`, `hasPermission()`, `syncRoles()`), `RolePermissionSeeder`, `RoleMiddleware`, dan route middleware seluruh aplikasi.
  - Buat `UserManagementController` + halaman `system/users/index.tsx` (CRUD user, assign multi-role, aktif/nonaktif, reset password offline).
  - Perbarui test RBAC & tambah `tests/Feature/System/UserManagementTest.php`.
  - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [ ] **Task 3: Pengayaan Data Siswa (NIK, TTL, Orang Tua/Wali, Soft Delete) & Halaman Detail Siswa**
  - Migrasi tambah kolom identitas lengkap + `deleted_at` di `students`, serta buat tabel `guardians` & `student_guardians`.
  - Buat model `Guardian`, relasi `Student::guardians()`, soft delete pada `Student`, dan pembatasan tampil NIK hanya untuk role berwenang (`super_admin`, `operator`, `head_of_administration`).
  - Perbarui `StudentController`, `ExcelMasterService`, halaman daftar siswa (tambah filter status), dan buat halaman **Detail Siswa** (`master/students/show.tsx`: Profil, Orang Tua/Wali, Riwayat Kelas).
  - Tulis feature test `tests/Feature/Master/StudentGuardianAndDetailTest.php`.
  - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [ ] **Task 4: Pengayaan Data Guru & Pegawai (`teachers` + `employee_assignments` + Soft Delete)**
  - Migrasi tambah kolom kepegawaian + `deleted_at` di `teachers` dan buat tabel `employee_assignments`.
  - Buat model `EmployeeAssignment`, relasi di `Teacher`, perbarui `TeacherController` & `ExcelMasterService`, dan buat halaman **Detail Pegawai & Riwayat Penugasan** (`master/teachers/show.tsx`).
  - Tulis feature test `tests/Feature/Master/EmployeeAssignmentTest.php`.
  - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

- [ ] **Task 5: Audit Log (P0) & Arsip Digital (`document_categories`, `documents`) + Update Sidebar & Dashboard**
  - Migrasi `audit_logs`, `document_categories`, `documents` + `DocumentCategorySeeder` (9 kategori default madrasah).
  - Buat `AuditService` (otomatis redaksi field sensitif) + listener event Login + pencatatan di controller inti + halaman `/system/audit-logs`.
  - Buat `DocumentController` (upload privat, validasi MIME/ukuran, filter kategori/tahun, pencarian, download terproteksi) + halaman `/archive/documents`.
  - Perbarui `AppSidebar` (struktur menu MADRA sesuai hak akses role) dan `DashboardController` (tampilkan aktivitas terbaru dari Audit Log).
  - Tulis feature test `tests/Feature/System/AuditLogAndArchiveTest.php`.
  - **Verifikasi:** `npm run build`, `npm run types:check`, `php artisan test`, dan `vendor/bin/pint --test` lulus.

---

## Risiko & Catatan
- **Kompatibilitas Migrasi (SQLite ↔ PostgreSQL):** Hindari sintaks khusus SQLite atau PostgreSQL; gunakan `json` (bukan `jsonb` mentah), `softDeletes()`, dan foreign key standar Laravel agar migrasi berjalan mulus di SQLite WAL maupun PostgreSQL.
- **Migrasi Role Lama:** Semua middleware `role:admin` yang sudah ada akan diupdate ke `role:super_admin,operator` atau `role:super_admin` sesuai matriks hak akses di Product Blueprint v1.0.
