# Plan 10: Fase 3B — Bank Soal, Ujian CBT & LMS Ringan

**Status:** Selesai  
**Target Fase:** Fase 3B — Bank Soal, Ujian CBT & LMS Ringan (Bagian 2 dari 3 untuk Fase 3)  
**Referensi Blueprint & ADR:** `docs/STATUS.md` (Fase 3B), `docs/blueprint-school-server-nativephp.md` (Bagian 5, 7, 8), `docs/DECISIONS.md` (`ADR-002`, `ADR-008`, `ADR-010`, `ADR-012`)

---

## Tujuan

Membangun modul **Ujian CBT Offline/LAN** dan **LMS Ringan** yang ringan di HP siswa spek rendah serta aman untuk akses simultan pada SQLite WAL:

1. **Bank Soal (`question_banks`, `questions`)** multi tipe soal (Pilihan Ganda, Benar/Salah, Esai) lengkap dengan **Impor Soal Excel (`.xlsx`)** & template siap pakai.
2. **Ujian CBT (`cbt_exams`, `cbt_exam_attempts`, `cbt_exam_answers`)** dengan token ujian opsional, acak soal & opsi, timer hitung mundur sinkron server, **auto-save** per jawaban, **log pengawasan anti-contek** (deteksi pindah tab/kehilangan fokus), koreksi otomatis PG/Benar-Salah, koreksi manual Esai, dan ekspor hasil ke Excel (`.xlsx`).
3. **LMS Ringan (`lms_materials`, `lms_assignments`, `lms_submissions`)** untuk berbagi materi/lampiran berkas di LAN, penugasan kelas dengan tenggat waktu, pengumpulan tugas siswa, dan penilaian + umpan balik guru.

---

## Ruang Lingkup

- **Termasuk:**
    - Migrasi 8 tabel (`question_banks`, `questions`, `cbt_exams`, `cbt_exam_attempts`, `cbt_exam_answers`, `lms_materials`, `lms_assignments`, `lms_submissions`) dengan index optimal SQLite WAL.
    - Service Layer terpisah (`app/Services/`):
        - `QuestionExcelService` (unduh template `.xlsx` & impor soal massal OpenSpout v5 dalam transaksi chunked)
        - `CbtExamService` (mulai ujian + acak urutan soal deterministik per siswa, simpan auto-save jawaban, hitung skor otomatis, catat pelanggaran pindah tab, submit & ekspor hasil `.xlsx`)
    - Halaman UI ringan & mobile-first:
        - `/cbt/question-banks` & `/cbt/question-banks/{bank}` (Kelola Bank Soal, tambah/edit soal, impor Excel)
        - `/cbt/exams` (Kelola Ujian untuk Guru/Admin; Daftar Ujian Tersedia untuk Siswa)
        - `/cbt/exams/{exam}/take` (Ruang Ujian Siswa fokus tanpa distraksi sidebar, timer, navigasi nomor soal, auto-save, deteksi pindah tab)
        - `/cbt/exams/{exam}/results` (Monitoring peserta, log pelanggaran, koreksi Esai, ekspor `.xlsx`)
        - `/lms/materials` (Materi pembelajaran & unduh berkas privat LAN)
        - `/lms/assignments` (Tugas kelas, pengumpulan jawaban/file oleh siswa, & penilaian guru)
    - Grup Sidebar collapsible baru: **CBT & LMS**.
    - Test otomatis Feature & Unit (`php artisan test`), PHPStan, Pint, `npm run types:check`, `vp check`, dan `npm run build`.
- **Tidak Termasuk:**
    - Pengawasan webcam/proctoring AI (tidak cocok untuk HP spek rendah offline).
    - Penilaian akhir & cetak Rapor PDF (Plan 11 / Fase 3C).

---

## Rancangan RBAC Fase 3B

| Fitur                      | `super_admin` / `operator` / `head_of_administration` | `headmaster`  |     `teacher`      |            `siswa`            |
| -------------------------- | :---------------------------------------------------: | :-----------: | :----------------: | :---------------------------: |
| Bank Soal & Impor Excel    |                         Penuh                         |     Baca      |  Kelola Bank Soal  |               -               |
| Kelola Ujian CBT & Koreksi |                         Penuh                         | Baca & Pantau |  Kelola & Koreksi  |               -               |
| Mengerjakan Ujian CBT      |                           -                           |       -       |         -          |    Kerjakan Ujian Kelasnya    |
| Materi Pembelajaran (LMS)  |                         Penuh                         |     Baca      |   Kelola Materi    |      Baca & Unduh Materi      |
| Tugas & Pengumpulan (LMS)  |                         Penuh                         |     Baca      | Buat Tugas & Nilai | Kumpulkan Tugas & Lihat Nilai |

---

## Daftar Task

### Task 1: Skema Database, 8 Model Eloquent & Service CBT/Impor Soal

- [x] Buat migrasi `create_cbt_and_lms_tables.php` untuk 8 tabel (`question_banks`, `questions`, `cbt_exams`, `cbt_exam_attempts`, `cbt_exam_answers`, `lms_materials`, `lms_assignments`, `lms_submissions`).
- [x] Buat 8 Model Eloquent lengkap dengan relasi, casts, `#[Fillable]`, dan PHPDoc PHPStan.
- [x] Buat `QuestionExcelService` (generate template `.xlsx` soal PG/Benar-Salah/Esai + impor massal via `openspout/openspout` v5).
- [x] Buat `CbtExamService` (start/resume attempt dengan urutan soal tersimpan, auto-save jawaban, log pelanggaran `tab_switch_count`, auto-grading PG & Benar/Salah, hitung `total_score`, dan ekspor hasil `.xlsx`).
- **Verifikasi:** Feature/Unit test `CbtServiceTest`, `vendor/bin/phpstan analyse --memory-limit=512M`.

### Task 2: Modul Bank Soal & Impor Soal Excel

- [x] Buat `QuestionBankController` (`/cbt/question-banks`, detail bank soal, CRUD soal, unduh template & impor `.xlsx`).
- [x] Buat halaman UI `resources/js/pages/cbt/question-banks/index.tsx` dan `resources/js/pages/cbt/question-banks/show.tsx`.
- **Verifikasi:** Feature test `QuestionBankTest` (CRUD bank soal, tambah soal PG/Esai, impor `.xlsx`).

### Task 3: Modul Ujian CBT (Kelola Ujian, Ruang Ujian Siswa, Auto-Save, Anti-Contek & Koreksi)

- [x] Buat `CbtExamController` (`/cbt/exams`, CRUD ujian, start attempt dengan cek token/jadwal, halaman ruang ujian `/cbt/exams/{exam}/take`, endpoint JSON auto-save jawaban & lapor pindah tab, submit ujian, halaman hasil & koreksi Esai `/cbt/exams/{exam}/results`, dan ekspor nilai `.xlsx`).
- [x] Buat halaman UI:
    - `resources/js/pages/cbt/exams/index.tsx` (adaptif: kelola ujian untuk Guru/Admin, daftar ujian aktif + input token untuk Siswa)
    - `resources/js/pages/cbt/exams/take.tsx` (tampilan ujian fokus mobile-first tanpa sidebar, countdown timer, indikator status simpan, deteksi `visibilitychange`/`blur`, navigasi nomor soal)
    - `resources/js/pages/cbt/exams/results.tsx` (tabel nilai peserta, badge pelanggaran pindah tab, dialog koreksi nilai Esai, tombol ekspor `.xlsx`)
- **Verifikasi:** Feature test `CbtExamFlowTest` (alur lengkap siswa mulai ujian → auto-save PG & Esai → catat pindah tab → submit → nilai PG otomatis → guru koreksi Esai → ekspor `.xlsx`).

### Task 4: Modul LMS Ringan (Materi Pembelajaran & Tugas Siswa)

- [x] Buat `LmsMaterialController` (`/lms/materials`, upload lampiran privat ke `uploads/lms/materials/`, download ber-RBAC).
- [x] Buat `LmsAssignmentController` (`/lms/assignments`, CRUD tugas oleh guru, pengumpulan teks/file oleh siswa ke `uploads/lms/submissions/`, download lampiran, dan penilaian + feedback oleh guru).
- [x] Buat halaman UI:
    - `resources/js/pages/lms/materials/index.tsx`
    - `resources/js/pages/lms/assignments/index.tsx`
- **Verifikasi:** Feature test `LmsMaterialAndAssignmentTest` (upload materi, siswa kumpulkan tugas, guru beri nilai & feedback, uji isolasi RBAC).

### Task 5: Integrasi Sidebar & Verifikasi Akhir Fase 3B

- [x] Tambahkan grup menu collapsible **CBT & LMS** di `resources/js/components/app-sidebar.tsx` (`Bank Soal`, `Ujian CBT`, `Materi Pembelajaran`, `Tugas Siswa`).
- [x] Jalankan verifikasi menyeluruh: `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=512M` (seluruh file Fase 3B), `vp check`, `npm run types:check`, dan `npm run build`.
- [x] Perbarui `docs/STATUS.md`, `docs/DECISIONS.md`, centang semua item di plan ini, dan buat commit bersih.

---

## Risiko & Mitigasi

- **Konkurensi tulis SQLite saat puluhan siswa auto-save bersamaan:**
    - _Mitigasi:_ Setiap request `POST /cbt/attempts/{attempt}/answer` hanya melakukan 1 `updateOrCreate` ringan pada `cbt_exam_answers` tanpa transaksi panjang; `PRAGMA busy_timeout = 5000` dan WAL mode sudah aktif global.
- **HP siswa ter-refresh / kehilangan sinyal Wi-Fi sebentar saat ujian:**
    - _Mitigasi:_ `question_order_json` disimpan di `cbt_exam_attempts` dan setiap jawaban di-auto-save ke server; saat halaman di-refresh, siswa langsung melanjutkan di sisa waktu & jawaban terakhir tanpa kehilangan progres.
