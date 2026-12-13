# Plan 11: Fase 3C — Penilaian, Rapor PDF, Kenaikan Kelas Massal & Cuti/Izin GTK

**Status:** Selesai  
**Target Fase:** Fase 3C — Penutup Fase 3 (Bagian 3 dari 3)  
**Referensi Blueprint & ADR:** `docs/STATUS.md` (Fase 3C), `docs/blueprint-school-server-nativephp.md` (Bagian 7), `docs/DECISIONS.md` (`ADR-010`, `ADR-013`)

---

## Tujuan

Menuntaskan seluruh rangkaian **Fase 3** dengan 4 modul operasional akhir semester & kepegawaian:

1. **Penilaian Akademik (`student_grades`)** per Periode × Kelas × Mata Pelajaran dengan bobot nilai terkonfigurasi (Formatif/Tugas, STS/PTS, SAS/PAS), konversi predikat otomatis terhadap KKM, deskripsi capaian kompetensi, serta fitur 1-klik **Tarik Nilai dari CBT & LMS**.
2. **Rapor Siswa & Cetak Rapor PDF Offline (`student_report_notes` + `ReportCardService`)** berkop madrasah (`LetterheadService`), tabel nilai seluruh mapel, rekap ketidakhadiran otomatis dari `student_attendances`, catatan wali kelas, ekstrakurikuler, dan blok tanda tangan (Orang Tua, Wali Kelas, Kepala Madrasah).
3. **Kenaikan Kelas Massal (`/academic/promotions`)** untuk memindahkan rombongan siswa terpilih antar periode & kelas secara atomik dalam satu transaksi (`class_enrollments`), tanpa duplikasi.
4. **Cuti & Izin Pegawai / GTK (`employee_leaves`)** dengan pengajuan mandiri GTK, persetujuan Kepala Madrasah/Kepala TU, serta **sinkronisasi otomatis ke `teacher_attendances`** saat cuti/izin/dinas luar disetujui.

---

## Ruang Lingkup

- **Termasuk:**
    - Migrasi 3 tabel baru (`student_grades`, `student_report_notes`, `employee_leaves`) dengan unique index & performa SQLite WAL.
    - 3 Model Eloquent (`StudentGrade`, `StudentReportNote`, `EmployeeLeave`) + 2 Service (`GradingAndReportService`, `EmployeeLeaveService`).
    - Halaman UI:
        - `/academic/grades` (Input nilai massal per kelas × mapel, ubah bobot nilai, tarik nilai rata-rata dari CBT/LMS)
        - `/academic/report-cards` (Catatan wali kelas/ekskul + unduh Rapor PDF per siswa; tampilan rapor pribadi untuk Siswa)
        - `/academic/promotions` (Kenaikan kelas massal antar periode akademik)
        - `/hr/leaves` (Pengajuan cuti/izin/dinas luar GTK + persetujuan Pimpinan/TU + sinkronisasi presensi GTK)
    - Blade template Rapor PDF (`resources/views/pdf/report-card.blade.php`) via `dompdf/dompdf`.
    - Integrasi Sidebar (`app-sidebar.tsx`) & Test otomatis lengkap (`php artisan test`, `phpstan`, `pint`, `vp check`, `tsc --noEmit`, `npm run build`).
- **Tidak Termasuk:**
    - Modul Keuangan BOS/SPP & Inventaris Sarpras (Fase 4).

---

## Rancangan RBAC Fase 3C

| Fitur                           | `super_admin` / `operator` / `head_of_administration` | `headmaster`  |        `teacher`        | `staff` / `treasurer` |           `siswa`           |
| ------------------------------- | :---------------------------------------------------: | :-----------: | :---------------------: | :-------------------: | :-------------------------: |
| Input Penilaian & Bobot         |                         Penuh                         |     Baca      | Input Nilai Mapel/Kelas |           -           |              -              |
| Catatan Rapor & Cetak Rapor PDF |                         Penuh                         | Baca & Cetak  |   Wali Kelas & Cetak    |           -           | Lihat & Unduh Rapor Sendiri |
| Kenaikan Kelas Massal           |                         Penuh                         |     Baca      |            -            |           -           |              -              |
| Cuti & Izin GTK (Ajukan)        |                         Penuh                         |       -       |    Ajukan Cuti/Izin     |   Ajukan Cuti/Izin    |              -              |
| Cuti & Izin GTK (Setujui/Tolak) |    Penuh (`super_admin`/`head_of_administration`)     | Setujui/Tolak |            -            |           -           |              -              |

---

## Daftar Task

### Task 1: Skema Database, 3 Model & Service Penilaian/Rapor/Cuti

- [x] Buat migrasi `create_grading_report_and_leave_tables.php` (`student_grades`, `student_report_notes`, `employee_leaves`).
- [x] Buat 3 Model Eloquent (`StudentGrade`, `StudentReportNote`, `EmployeeLeave`) dengan relasi, casts, `#[Fillable]`, dan PHPDoc PHPStan.
- [x] Buat `GradingAndReportService`:
    - Pengaturan bobot nilai (`grading_weights` di `system_settings`: default `30 / 30 / 40`), kalkulasi nilai akhir & predikat (`A`/`B`/`C`/`D`) berbasis KKM mapel.
    - Helper tarik rata-rata nilai CBT & LMS siswa untuk suatu kelas × mapel.
    - Render **Rapor PDF** offline via `dompdf/dompdf` menggunakan Kop Madrasah (`LetterheadService`) + rekap ketidakhadiran otomatis dari `student_attendances`.
- [x] Buat `EmployeeLeaveService`: pengajuan cuti/izin, hitung hari efektif, approval + **auto-sync `teacher_attendances`** pada rentang tanggal cuti yang disetujui.
- **Verifikasi:** PHPStan 0 error pada semua model & service baru.

### Task 2: Modul Penilaian Akademik & Rapor PDF

- [x] Buat `GradeController` (`/academic/grades`, bulk save nilai per kelas × mapel, update bobot nilai, dan aksi tarik nilai dari CBT/LMS).
- [x] Buat `ReportCardController` (`/academic/report-cards`, simpan catatan wali kelas/sikap/ekskul/status kenaikan, dan unduh Rapor PDF `/academic/report-cards/{student}/pdf` dengan proteksi RBAC termasuk akses rapor pribadi Siswa).
- [x] Buat `resources/views/pdf/report-card.blade.php` + halaman UI `resources/js/pages/academic/grades/index.tsx` dan `resources/js/pages/academic/report-cards/index.tsx`.
- **Verifikasi:** Feature test input nilai, perhitungan predikat KKM, dan output PDF Rapor valid (`%PDF-`).

### Task 3: Modul Kenaikan Kelas Massal

- [x] Buat `ClassPromotionController` (`/academic/promotions`): pilih periode & kelas asal, pilih periode & kelas tujuan, pilih siswa, lalu pindahkan massal ke `class_enrollments` secara atomik (melewati siswa yang sudah terdaftar di periode tujuan) + catat di `AuditService`.
- [x] Buat halaman UI `resources/js/pages/academic/promotions/index.tsx`.
- **Verifikasi:** Feature test kenaikan kelas massal & uji anti-duplikat enrollment.

### Task 4: Modul Cuti & Izin Pegawai (GTK)

- [x] Buat `EmployeeLeaveController` (`/hr/leaves`): pengajuan cuti/izin dengan lampiran opsional privat (`uploads/leaves/`), download lampiran ber-RBAC, serta aksi Setujui/Tolak oleh Kepala Madrasah / Kepala TU / Super Admin yang otomatis mengisi `teacher_attendances`.
- [x] Buat halaman UI `resources/js/pages/hr/leaves/index.tsx`.
- **Verifikasi:** Feature test pengajuan cuti GTK → approval Kepala Madrasah → verifikasi sinkronisasi otomatis `teacher_attendances`.

### Task 5: Integrasi Sidebar & Verifikasi Akhir Fase 3C

- [x] Tambahkan menu `Penilaian`, `Rapor PDF`, `Kenaikan Kelas` ke grup **Akademik & Presensi**, dan `Cuti & Izin GTK` ke grup **Administrasi TU** di `resources/js/components/app-sidebar.tsx`.
- [x] Jalankan verifikasi menyeluruh: `php artisan test`, `vendor/bin/pint`, `vendor/bin/phpstan analyse --memory-limit=512M` (seluruh file Fase 3C), `vp check`, `npm run types:check`, dan `npm run build`.
- [x] Perbarui `docs/STATUS.md` (menandai seluruh **Fase 3 Selesai**), centang semua item di plan ini, dan buat commit bersih.
