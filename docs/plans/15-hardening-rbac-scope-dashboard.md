# Plan 15: Hardening RBAC, Scope Guru, Dashboard per Role & Branding

**Status:** Selesai — 7 dari 8 task dikerjakan; Task 3 (penegakan tabel `permissions`) **ditunda** atas permintaan user.
**Target Fase:** Pasca Fase 5 (hardening sebelum uji LAN & build `.exe`)
**Referensi Blueprint:** RBAC multi-role, modul Akademik/Presensi/Keuangan/Sarpras, identitas madrasah

## Tujuan

Menutup celah otorisasi dan pengalaman UI yang ditemukan saat review:

1. Guru hanya dapat melihat/menilai data siswa pada kelas & mapel yang benar-benar dia ampu (`teaching_assignments`), ditambah kelas yang ia jadikan wali kelas.
2. Tabel `permissions` (yang sudah di-seed `RolePermissionSeeder`) benar-benar ditegakkan pada level route/middleware, bukan hanya `role:`.
3. Sistem tidak pernah bisa kehilangan `super_admin` terakhir (penurunan role maupun penonaktifan akun).
4. Dashboard menampilkan kartu/widget sesuai peran pengguna, bukan satu dashboard generik untuk semua.
5. Menu Keuangan dan Sarpras dipisah menjadi dua grup navigasi dengan gating masing-masing.
6. Logo madrasah yang diunggah di Identitas Madrasah tampil konsisten di dashboard/sidebar/favicon.

## Ruang Lingkup

- **Termasuk:** middleware & gate permission, scope guru, proteksi `super_admin`, komposisi dashboard per role, pemisahan menu sidebar, perbaikan logo/branding, update dokumen.
- **Tidak termasuk:** perubahan skema database baru (kecuali benar-benar diperlukan), refactor besar controller lain, fitur baru di luar 6 catatan.

## Temuan Awal (hasil pembacaan kode)

| #   | Catatan                 | Kondisi saat ini                                                                                                                                                                                                                                                                        | Dampak                                                                        |
| --- | ----------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| 1   | Scope guru              | `GradeController@index` mengambil seluruh `classes` & `subjects` pada periode aktif; `saveBulk` hanya divalidasi `exists`. `TeachingAssignment` sudah ada dan `Teacher` punya `user_id`, tetapi belum dipakai untuk membatasi.                                                          | Guru bisa membuka/mengisi nilai kelas & mapel yang bukan ampuannya.           |
| 2   | Tabel `permissions`     | `permissions`, `role_has_permissions`, model `Role`/`Permission` sudah ada dan di-seed; belum ada middleware/`Gate` yang memakainya. Otorisasi masih `role:` di `routes/web.php`.                                                                                                       | Perubahan permission di seeder tidak berefek; audit RBAC tidak bermakna.      |
| 3   | `super_admin` terakhir  | `UserManagementController@update` memanggil `syncRoles()` tanpa cek jumlah `super_admin` aktif; tidak ada endpoint hapus, tetapi role bisa diturunkan & akun bisa dinonaktifkan.                                                                                                        | Sistem bisa terkunci tanpa admin.                                             |
| 4   | Dashboard per role      | `DashboardController` sudah menyembunyikan sebagian data (LAN, audit, keuangan) lewat `hasAnyRole`, tetapi `stats` (guru/siswa/kelas/mapel/dokumen/akun) dan kartu "Aksi Cepat Data Master" selalu dikirim ke semua role. `dashboard.tsx` hanya membedakan `isAdmin`/`canManageMaster`. | Siswa/guru melihat angka global madrasah dan aksi yang bukan haknya.          |
| 5   | Menu Keuangan & Sarpras | Satu grup `Keuangan & Sarpras`; item inventaris muncul untuk semua staf (`isStaffMember`), tanpa pembeda hak.                                                                                                                                                                           | Guru/staf non-sarpras melihat menu inventaris; grup tidak mencerminkan modul. |
| 6   | Logo brand              | `AppLogo` & `welcome.tsx` sudah memakai `school.logo_url`; dashboard (`dashboard.tsx`) hanya menampilkan nama sekolah tanpa logo. `app.blade.php` mendefinisikan `apple-touch-icon` dua kali (logo madrasah + default).                                                                 | Logo unggahan tidak terlihat di area dashboard; metadata favicon ambigu.      |

## Daftar Task

- [x] **Task 1: Helper scope guru (backend)**
    - Buat `app/Services/TeacherScopeService.php` (atau trait `app/Http/Controllers/Concerns/ScopesTeacherData.php`) dengan method:
        - `assignedClassIds(User $user, ?int $periodId)`, `assignedSubjectIds(...)`, `homeroomClassIds(...)`, `canTeachClassSubject(...)`.
        - Resolusi `Teacher` dari `users.id` → `teachers.user_id`; role `super_admin`, `operator`, `head_of_administration`, `headmaster` = bypass penuh.
    - Verifikasi: `php artisan test --filter=TeacherScope`.

- [x] **Task 2: Terapkan scope pada modul akademik**
    - `Academic\GradeController` (`index`, `saveBulk`): filter `classes`/`subjects` + validasi kepemilikan; kelas wali kelas boleh dilihat (read-only kecuali mapel yang diampu).
    - `Academic\ReportCardController`: guru hanya bisa cetak rapor kelas ampuannya/wali kelas; siswa hanya rapornya sendiri (cek ulang).
    - `Academic\LessonScheduleController` & `Attendance\AttendanceRecapController`: batasi pilihan kelas sesuai ampuannya (tanpa memblokir admin).
    - `Lms\LmsMaterialController`, `Lms\LmsAssignmentController`, `Cbt\QuestionBankController`: bank soal/materi guru difilter pemilik atau mapel ampuannya.
    - Verifikasi: feature test per role (guru A tidak bisa akses kelas guru B) + `npm run types:check`.

- [~] **Task 3 (DITUNDA): Tegakkan tabel `permissions`**
    - **Catatan:** Ditunda atas permintaan user (2026-12-13). `User::hasPermission()` sudah tersedia di `app/Models/User.php` dan tercakup `tests/Feature/RbacMiddlewareTest.php`; penegakan middleware/Gate belum dipasang. Lanjutkan pada plan terpisah bila disetujui.
    - Tambah middleware `app/Http/Middleware/EnsureUserHasPermission.php` (alias `permission`) + definisi `Gate::before` untuk `super_admin` di `AppServiceProvider`.
    - Petakan permission seeder ke grup route di `routes/web.php` (tambahkan `permission:...` berlapis dengan `role:` yang sudah ada, bukan menggantikannya pada rute sensitif).
    - Tambah `User::hasPermission()` (via `roles.permissions`) dan unit test matriks role → permission.
    - Verifikasi: `php artisan test --filter=PermissionMiddleware`, `php artisan route:list --path=finance` untuk memastikan middleware terpasang.

- [x] **Task 4: Proteksi `super_admin` terakhir**
    - `UserManagementController@update`: tolak (422 + pesan) jika `syncRoles` akan menghapus `super_admin` dari pengguna aktif terakhir, atau jika akun `super_admin` aktif terakhir dinonaktifkan.
    - Guard juga di `store` (tidak relevan) dan service `UserRoleService` agar logika tidak tersebar.
    - Verifikasi: feature test "tidak bisa menurunkan super_admin terakhir" & "masih bisa jika ada 2 super_admin".

- [x] **Task 5: Dashboard per role**
    - Backend: susun props per kapabilitas (`can` map): `stats.global` hanya untuk admin/headmaster/operator/HoA; guru dapat statistik kelas & jam mengajar; siswa dapat kehadiran, tagihan, agenda, jadwal.
    - Frontend `dashboard.tsx`: render kartu berdasarkan `can`, hilangkan "Aksi Cepat Data Master" untuk non-admin, tambah kartu ringkas guru/siswa.
    - Verifikasi: `npm run types:check`, `npm run build`, cek manual login per role.

- [x] **Task 6: Pisah menu Keuangan dan Sarpras**
    - `app-sidebar.tsx`: pecah `keuanganSarprasItems` → `keuanganItems` (Kas & Anggaran, Tagihan & SPP) dan `sarprasItems` (Inventaris, Peminjaman, Pemeliharaan bila ada), dengan gating `canManageFinance` dan `canManageInventory` (super_admin/operator/HoA/staff terkait).
    - Selaraskan label grup "Keuangan" & "Sarpras".
    - Verifikasi: `npm run types:check`, cek sidebar per role.

- [x] **Task 7: Perbaikan logo/branding**
    - Tambah logo madrasah pada header `dashboard.tsx` (pakai `school.logo_url`, fallback `AppLogoIcon`).
    - Rapikan `app.blade.php`: `apple-touch-icon` hanya satu (logo madrasah bila ada, fallback default), pastikan `favicon` tidak menimpa logo.
    - Pastikan `logoUrl()` menambahkan cache-buster (`?v=updated_at`) agar logo baru langsung tampil.
    - Verifikasi: unggah logo → cek sidebar, header dashboard, tab browser; `npm run build`.

- [x] **Task 8: Dokumentasi & verifikasi akhir**
    - Update `docs/DECISIONS.md` (ADR middleware permission & scope guru), `docs/STATUS.md`, centang plan ini.
    - Jalankan: `vendor/bin/pint --test`, `php artisan test`, `npm run types:check`, `npm run build`.
    - Commit terpisah per task (`feat:`/`fix:`/`docs:`).

## Risiko & Catatan

- **Regression akses:** penerapan `permission:` bisa memblokir rute yang sebelumnya terbuka; lakukan bertahap (Task 3) dan uji login tiap role.
- **Data `teaching_assignments` belum lengkap:** jika madrasah belum mengisi penugasan, guru akan melihat halaman kosong. Sediakan pesan "Belum ada penugasan" + arahan ke menu Tugas Mengajar (bukan fallback ke semua kelas).
- **Performa:** scope menambah query; gunakan `whereIn` dengan id yang sudah di-cache per request, hindari query di dalam loop.
- **Konsistensi label:** pemisahan menu mengubah navigasi; pastikan breadcrumb/route name tidak berubah agar tautan lama tetap valid.

## Hasil Implementasi (2026-12-13)

- **Task 1:** `app/Services/TeacherScopeService.php` (cache per request): `bypasses()`, `teacherId()`, `allowedClassIds()`, `taughtSubjectIds()`, `homeroomClassIds()`, `canAccessClass()`, `isHomeroomOf()`, `canTeach()`.
- **Task 2:** scope diterapkan pada `Academic\GradeController`, `Academic\ReportCardController`, `Academic\LessonScheduleController` (+ `print`), `Attendance\AttendanceRecapController` (+ `export`), `Lms\LmsMaterialController`, `Lms\LmsAssignmentController`, `Cbt\QuestionBankController`. Guru tanpa penugasan mendapat banner arahan ke menu Tugas Mengajar.
- **Task 4:** `app/Services/UserRoleGuardService.php` + guard di `UserManagementController@update` (tolak penurunan/penonaktifan `super_admin` aktif terakhir).
- **Task 5:** `DashboardController` mengirim `capabilities`, `stats` (null untuk non-pimpinan), `teacherSummary`, `studentSummary`; `dashboard.tsx` merender kartu sesuai kapabilitas.
- **Task 6:** sidebar dipecah menjadi grup `Keuangan` (`canManageFinance`) dan `Sarpras` (`canManageInventory`: super_admin/operator/HoA/staff).
- **Task 7:** logo madrasah tampil di header dashboard (fallback nama), `apple-touch-icon` tunggal, `logoUrl()` memakai cache-buster `?v=updated_at`.
- **Verifikasi:** `vendor/bin/pint --test` lulus; `php artisan test` 111/111 lulus (772 assertion); `npm run types:check` lulus; `npm run build` lulus. `npm run check` masih melaporkan 27 berkas lama yang belum terformat (pre-existing, di luar perubahan plan ini).
