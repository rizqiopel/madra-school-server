# Plan 09: Fase 3A — Jadwal Pelajaran, Tugas Mengajar & Presensi QR

**Status:** Selesai  
**Target Fase:** Fase 3A — Akademik & Presensi QR (Bagian 1 dari 3 untuk Fase 3)  
**Referensi Blueprint & ADR:** `docs/STATUS.md` (Fase 3), `docs/blueprint-school-server-nativephp.md` (Bagian 2.2, 5, 7), `docs/DECISIONS.md` (`ADR-008`, `ADR-010`, `ADR-012`)

> **Catatan Pembagian Fase 3:** Agar setiap milestone tetap fokus, teruji, dan mudah diuji langsung di browser, Fase 3 dibagi menjadi 3 plan terpisah:
>
> - **Plan 09 (Fase 3A):** Pembagian Tugas Mengajar, Jadwal Pelajaran, Kartu QR, Scanner Presensi QR (`@zxing/browser`), Hari Libur & Rekap Kehadiran Bulanan.
> - **Plan 10 (Fase 3B):** Bank Soal, Ujian CBT (timer, acak soal, auto-save, anti-contek) & LMS Ringan (materi + tugas).
> - **Plan 11 (Fase 3C):** Penilaian, Cetak Rapor PDF, Kenaikan Kelas Massal & Cuti/Izin Pegawai.

---

## Tujuan

Membangun fondasi operasional akademik dan kehadiran harian madrasah secara offline-first & mobile-friendly di LAN:

1. **Pembagian Tugas Mengajar (`teaching_assignments`)** per periode akademik aktif (kelas × mata pelajaran × guru × JTM/jam per minggu).
2. **Jadwal Pelajaran (`lesson_schedules`)** dengan **deteksi bentrok otomatis** (guru maupun kelas), tampilan grid mingguan per kelas/guru, jadwal pribadi untuk Guru & Siswa, dan cetak jadwal (`@media print`).
3. **Kartu QR & Presensi QR Siswa/GTK** (`@zxing/browser` kamera HP/laptop + dukungan **USB QR/Barcode Scanner & input manual** sebagai fallback non-HTTPS di LAN), aturan jam masuk/telat/pulang, dan daftar hari libur madrasah.
4. **Presensi Harian per Kelas/GTK** (input cepat Hadir/Terlambat/Sakit/Izin/Alpa oleh Wali Kelas/Guru/TU) dan **Rekap Kehadiran Bulanan + Ekspor Excel (`.xlsx`)**.

---

## Ruang Lingkup

- **Termasuk:**
    - Skema database & model Eloquent (SQLite WAL + portable PostgreSQL):
        - `teaching_assignments` (`academic_period_id`, `class_id`, `subject_id`, `teacher_id`, `hours_per_week`)
        - `lesson_schedules` (`academic_period_id`, `teaching_assignment_id`, `class_id`, `subject_id`, `teacher_id`, `day_of_week`, `period_number`, `start_time`, `end_time`, `room`)
        - `attendance_holidays` (`date`, `name`, `type`, `description`)
        - `student_attendances` (`student_id`, `class_id`, `academic_period_id`, `date`, `status`, `check_in_at`, `check_out_at`, `method`, `note`, `recorded_by`)
        - `teacher_attendances` (`teacher_id`, `academic_period_id`, `date`, `status`, `check_in_at`, `check_out_at`, `method`, `note`, `recorded_by`)
    - Service Layer terpisah (`app/Services/`):
        - `ScheduleService` (validasi bentrok guru/kelas & builder grid jadwal mingguan)
        - `AttendanceQrService` (generate token QR deterministik + SVG offline, verifikasi token, proses scan masuk/pulang + deteksi terlambat)
        - `AttendanceRecapService` (agregasi rekap bulanan siswa/GTK & ekspor Excel `.xlsx` via `openspout/openspout`)
    - Frontend React + TypeScript + `@zxing/browser` (mobile-first, ringan untuk HP siswa/guru di LAN).
    - Grup Sidebar baru (collapsible): **Akademik & Presensi** + widget ringkasan kehadiran hari ini di `/dashboard`.
    - Test otomatis Feature & Unit (`php artisan test`), PHPStan, Pint, `npm run types:check`, dan `npm run build`.
- **Tidak Termasuk:**
    - Bank Soal, Ujian CBT & LMS Ringan (Plan 10 / Fase 3B).
    - Penilaian, Rapor, Kenaikan Kelas Massal & Cuti/Izin Pegawai (Plan 11 / Fase 3C).
    - Integrasi mesin fingerprint/face recognition hardware eksternal.

---

## Rancangan RBAC Fase 3A

| Fitur                                | `super_admin` / `operator` / `head_of_administration` | `headmaster`  |        `teacher`         | `staff` / `treasurer` |        `siswa`         |
| ------------------------------------ | :---------------------------------------------------: | :-----------: | :----------------------: | :-------------------: | :--------------------: |
| Pembagian Tugas Mengajar             |                         Penuh                         |     Baca      |   Baca (milik sendiri)   |           -           |           -            |
| Jadwal Pelajaran                     |                         Penuh                         |     Baca      |  Baca (jadwal mengajar)  |         Baca          | Baca (jadwal kelasnya) |
| Scanner Presensi QR & Cetak Kartu QR |                         Penuh                         |     Baca      | Scan & Cetak Kartu Kelas |    Scan (Piket/TU)    | Lihat Kartu QR sendiri |
| Presensi Harian (Manual/Koreksi)     |                         Penuh                         |     Baca      |  Input/Koreksi Kelasnya  |      Input Piket      | Lihat riwayat sendiri  |
| Rekap Kehadiran & Ekspor Excel       |                         Penuh                         | Baca & Ekspor |      Rekap Kelasnya      |         Baca          |           -            |
| Pengaturan Jam Masuk & Hari Libur    |                         Penuh                         |     Baca      |            -             |           -           |           -            |

---

## Daftar Task

### Task 1: Skema Database, Model & Service Jadwal + Presensi QR

- [x] Buat migrasi `create_academic_schedule_and_attendance_tables.php` untuk 5 tabel (`teaching_assignments`, `lesson_schedules`, `attendance_holidays`, `student_attendances`, `teacher_attendances`) lengkap dengan unique index (`student_id + date`, `teacher_id + date`, `academic_period_id + class_id + subject_id`) dan index performa SQLite WAL.
- [x] Buat 5 Model Eloquent (`TeachingAssignment`, `LessonSchedule`, `AttendanceHoliday`, `StudentAttendance`, `TeacherAttendance`) dengan relasi, casts, `#[Fillable]`, dan PHPDoc PHPStan.
- [x] Buat `ScheduleService` (validasi anti-bentrok guru & kelas pada hari/jam yang tumpang tindih + builder matrix jadwal Senin–Sabtu).
- [x] Buat `AttendanceQrService`:
    - Pengaturan jam masuk/pulang/toleransi telat di `system_settings` (`attendance_config`).
    - Token QR deterministik & verifikasi HMAC-ringan lokal (`MADRA:STU:{id}:{sig}` & `MADRA:GTK:{id}:{sig}`), render SVG offline via `chillerlan/php-qrcode`.
    - Proses scan otomatis: deteksi hari libur, check-in (`hadir` / `terlambat`), check-out, dan anti-double-scan (mis. jeda minimal 5 menit).
- **Verifikasi:** Unit/Feature test `ScheduleAndAttendanceServiceTest`, `vendor/bin/phpstan analyse --memory-limit=512M`.

### Task 2: Modul Pembagian Tugas Mengajar & Jadwal Pelajaran

- [x] Buat `TeachingAssignmentController` (`/academic/teaching-assignments`) dengan CRUD + tampilan total JTM per guru.
- [x] Buat `LessonScheduleController` (`/academic/schedules`) dengan CRUD anti-bentrok, filter per kelas / per guru, tampilan grid mingguan adaptif (Guru & Siswa otomatis melihat jadwalnya), serta halaman cetak jadwal (`@media print`).
- [x] Buat halaman UI:
    - `resources/js/pages/academic/teaching-assignments/index.tsx`
    - `resources/js/pages/academic/schedules/index.tsx`
    - `resources/views/pdf/schedule-print.blade.php`
- **Verifikasi:** Feature test `TeachingAssignmentAndScheduleTest` (termasuk uji penolakan bentrok guru & kelas + akses siswa/guru).

### Task 3: Modul Pengaturan Jam Presensi, Hari Libur & Generator Kartu QR

- [x] Buat `AttendanceSettingController` (`/attendance/settings`): pengaturan jam masuk siswa & GTK, toleransi keterlambatan, jam pulang, hari aktif, serta CRUD Hari Libur (`attendance_holidays`).
- [x] Buat endpoint & tampilan **Kartu QR Massal** (`/attendance/qr-cards` & cetak `@media print` grid kartu rapi berisi logo madrasah, nama, NISM/NISN atau NIP, kelas, dan QR Code SVG offline) + tampilan Kartu QR pribadi untuk Siswa/Guru.
- [x] Buat halaman UI `resources/js/pages/attendance/settings/index.tsx` dan `resources/views/pdf/qr-cards.blade.php`.
- **Verifikasi:** Feature test `AttendanceSettingsAndQrCardTest`.

### Task 4: Modul Scanner Presensi QR (`@zxing/browser`) & Input Presensi Harian

- [x] Pasang `@zxing/browser` (dan `@zxing/library`) via `npm install`.
- [x] Buat `AttendanceScanController` (`/attendance/scanner` + endpoint JSON `POST /attendance/scanner/process`) yang memproses hasil scan QR kamera maupun input keyboard/USB barcode scanner secara real-time tanpa reload halaman, lengkap dengan feed 15 scan terakhir.
- [x] Buat `DailyAttendanceController` (`/attendance/daily`): input & koreksi presensi harian siswa per kelas dan presensi harian GTK (bulk save dalam satu transaksi singkat SQLite WAL) + tab "Riwayat Kehadiran Saya" untuk Siswa/Guru.
- [x] Buat halaman UI:
    - `resources/js/pages/attendance/scanner/index.tsx` (mobile-first, ringan, auto-focus input USB scanner + tombol aktifkan kamera `@zxing/browser`, indikator hijau/kuning/merah).
    - `resources/js/pages/attendance/daily/index.tsx`.
- **Verifikasi:** Feature test `AttendanceScanAndDailyTest` (check-in hadir, check-in terlambat, check-out, anti-double-scan, bulk save harian).

### Task 5: Modul Rekap Kehadiran Bulanan & Ekspor Excel (`.xlsx`)

- [x] Buat `AttendanceRecapService` & `AttendanceRecapController` (`/attendance/recap` & `/attendance/recap/export`):
    - Rekap bulanan Siswa per Kelas dan Rekap bulanan GTK (Hadir, Terlambat, Sakit, Izin, Alpa, Persentase Kehadiran).
    - Ekspor `.xlsx` langsung menggunakan `openspout/openspout` v5.
- [x] Buat halaman UI `resources/js/pages/attendance/recap/index.tsx`.
- **Verifikasi:** Feature test `AttendanceRecapTest` (perhitungan rekap + response `.xlsx` valid).

### Task 6: Integrasi Sidebar, Dashboard & Verifikasi Akhir Fase 3A

- [x] Tambahkan grup menu collapsible **Akademik & Presensi** di `resources/js/components/app-sidebar.tsx` (`Tugas Mengajar`, `Jadwal Pelajaran`, `Scan Presensi QR`, `Presensi Harian`, `Rekap Kehadiran`, `Pengaturan & Kartu QR`).
- [x] Perbarui `DashboardController` & `resources/js/pages/dashboard.tsx` untuk menampilkan ringkasan kehadiran siswa & GTK hari ini.
- [x] Jalankan verifikasi menyeluruh:
    - `php artisan test`
    - `vendor/bin/pint --test`
    - `vendor/bin/phpstan analyse --memory-limit=512M` (seluruh file Fase 3A)
    - `npm run types:check`, `vp check`, dan `npm run build`
- [x] Perbarui `docs/STATUS.md`, `docs/DECISIONS.md`, centang semua item di plan ini, dan buat commit bersih.

---

## Risiko & Mitigasi

- **Browser HP memblokir kamera pada HTTP non-HTTPS di LAN (`http://192.168.x.x:3001`):**
    - _Mitigasi:_ Kamera `@zxing/browser` bekerja mulus di `localhost` (PC server) dan HTTPS (Cloudflare Tunnel / Chrome flag). Untuk akses HTTP biasa di LAN, halaman Scanner menyediakan **mode auto-focus USB Barcode/QR Scanner** dan **input kode/NISM manual** secara berdampingan sehingga presensi tetap berjalan 100% di situasi apa pun.
- **Lonjakan request scan bersamaan saat jam masuk pagi di SQLite:**
    - _Mitigasi:_ Setiap scan hanya menjalankan 1 query lookup + 1 insert/update singkat dalam WAL mode (`busy_timeout = 5000`), tanpa transaksi panjang.
