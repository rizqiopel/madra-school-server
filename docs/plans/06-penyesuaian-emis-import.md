# Plan 06 — Penyesuaian Pendataan EMIS & Importer Excel Multi-Sheet

## Konteks & Tujuan

Berdasarkan analisis file export langsung **EMIS 4.0 Kemenag** (`Daftar_GTK.xlsx` dan `Daftar_Siswa_*.xlsx`), fondasi data master MADRA sudah sebagian besar selaras, namun membutuhkan penyesuaian terarah agar operator madrasah dapat langsung mengimpor file export EMIS tanpa perlu mengedit kolom atau menggabungkan sheet secara manual.

## Ruang Lingkup (Disetujui User)

1. **Penyesuaian Skema & UI Guru/Tendik (`teachers`):**
    - Menambahkan kolom `nik` (sensitif, akses dibatasi untuk `super_admin`, `operator`, `head_of_administration`), `tempat_lahir`, dan `kategori_gtk` (`guru` | `tenaga_kependidikan`).
    - _(Sesuai keputusan user: tidak menambahkan `penempatan`, `total_jtm`, `email_madrasah_digital` pada guru, dan tidak menambahkan `kebutuhan_khusus`, `disabilitas`, `nomor_kip_pip` pada siswa)._
2. **Upgrade Importer & Exporter Excel (`ExcelMasterService`):**
    - Auto-deteksi format: mendukung **template MADRA** sekaligus **file export langsung EMIS 4.0**.
    - Pembacaan **multi-sheet** otomatis (`Guru` + `Tenaga Kependidikan`, serta seluruh sheet rombel + `Tanpa Kelas atau Rombel`).
    - Sanitasi otomatis format EMIS: hapus tanda petik awal `'` pada `NIK`/`NUPTK`/`No HP`, konversi `Laki-laki`/`Perempuan` → `L`/`P`, normalisasi telepon `"0"` → kosong, status `Aktif Tanpa Rombel` → `aktif`, deduplikasi GTK berbasis `NIK`/`NUPTK`/`NIP`, dan abaikan kolom `Password Awal`.
    - **Auto-relasi saat impor siswa:**
        - Otomatis membuat kelas (`classes`) dan mendaftarkan siswa ke rombel (`class_enrollments`) pada periode akademik aktif dari kolom `Tingkat - Rombel` (kecuali sheet/status `Tanpa Kelas atau Rombel`).
        - Otomatis membuat dan menautkan data orang tua/wali (`guardians` + `student_guardians`) dari kolom `Nama Ayah Kandung`, `Nama Ibu Kandung`, dan `Nama Wali` (tanpa duplikasi jika Nama Wali sama dengan Ayah/Ibu).
3. **Pembaruan UI & Verifikasi:**
    - Perbarui dialog `ExcelImporter` agar menampilkan ringkasan format terdeteksi, jumlah sheet, dan rombel yang akan dibuat/ditautkan.
    - Tambahkan pengujian otomatis (Feature Test) untuk impor multi-sheet EMIS siswa (termasuk auto-kelas, enrollment, dan wali) serta EMIS GTK (`Guru` + `Tenaga Kependidikan`).

## Daftar Task

- [x] **Task 1:** Migrasi `teachers` (`nik`, `tempat_lahir`, `kategori_gtk`) + update Model, Request, Controller (dengan proteksi akses NIK), serta UI `teachers/index.tsx` & `teachers/show.tsx`.
- [x] **Task 2:** Upgrade `ExcelMasterService` (multi-sheet reader, sanitasi EMIS, deduplikasi GTK berbasis NIK/NUPTK/NIP, auto-create kelas + `class_enrollments`, auto-link `guardians`, update template & export).
- [x] **Task 3:** Update `MasterExcelController` dan komponen `excel-importer.tsx` untuk menampilkan ringkasan impor EMIS.
- [x] **Task 4:** Tambah & jalankan test (`MasterExcelTest`, `MasterDataTest`), validasi dry-run terhadap struktur EMIS, jalankan `npm run types:check`, `npm run build`, `php artisan test`, `vendor/bin/pint --test`.
- [x] **Task 5:** Update `docs/STATUS.md`, `docs/DECISIONS.md`, centang plan ini, dan buat commit rapi.
