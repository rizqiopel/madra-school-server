# Plan 08: Fase 2 — Administrasi & Persuratan Tata Usaha (TU)

**Status:** Selesai  
**Target Fase:** Fase 2 — Administrasi & Persuratan TU  
**Referensi Blueprint & ADR:** `docs/STATUS.md` (Fase 2), `docs/DECISIONS.md` (`ADR-010`, `ADR-012`), `docs/blueprint-school-server-nativephp.md` (Bagian 2.2 & 4)

---

## Tujuan

Membangun modul **Administrasi & Persuratan Tata Usaha (TU)** yang lengkap, offline-first, dan sesuai praktik madrasah (tata naskah dinas Kemenag):

1. **Surat Masuk** dengan buku agenda, nomor agenda otomatis, lampiran scan privat, dan pencarian cepat.
2. **Disposisi Kepala Madrasah** berjenjang ke pegawai/guru dengan tracking status tindak lanjut dan cetak lembar disposisi.
3. **Surat Keluar** dengan **penomoran otomatis** berbasis kode klasifikasi, **template dinamis** ber-placeholder (terintegrasi dengan Profil Madrasah, Siswa, dan GTK), **cetak PDF** berkop madrasah + QR verifikasi offline, serta sinkronisasi ke Arsip Digital.
4. **Layanan Surat** (Surat Keterangan Aktif Siswa, Surat Keterangan, Surat Tugas) baik pembuatan cepat oleh TU maupun pengajuan mandiri oleh Siswa/Guru via LAN.
5. **Agenda Kegiatan Madrasah** yang terhubung dengan persuratan dan tampil ringkas di Dashboard sesuai role.

---

## Ruang Lingkup

- **Termasuk:**
    - Skema database & model Eloquent (SQLite WAL + portable PostgreSQL, soft delete pada data inti surat, audit log pada semua mutasi):
        - `letter_classifications` (kode klasifikasi surat Kemenag & format penomoran)
        - `letter_templates` (template surat dinamis + seeder 6 template bawaan madrasah)
        - `incoming_letters` (buku agenda surat masuk + lampiran privat)
        - `letter_dispositions` (disposisi Kepala Madrasah ke user/pegawai + tindak lanjut)
        - `outgoing_letters` (surat keluar + nomor otomatis + isi terstruktur + PDF)
        - `letter_requests` (layanan pengajuan & penerbitan cepat surat keterangan/tugas)
        - `school_agendas` (agenda kegiatan madrasah + relasi opsional ke surat)
    - Service Layer terpisah (`app/Services/`): `LetterNumberingService`, `LetterTemplateService`, `LetterPdfService`, `CorrespondenceService` (siap diekspos sebagai _AI Tools_ pada Fase 5 sesuai `ADR-012`).
    - Halaman Inertia React + TypeScript + TanStack Table + RHF/Zod untuk seluruh sub-modul di bawah prefix `/administration/...`.
    - Integrasi Sidebar (grup **Administrasi TU**), Dashboard widget (**Disposisi Menunggu**, **Pengajuan Surat**, **Agenda Mendatang**), dan RBAC 8 role madrasah.
    - Test otomatis Feature & Unit (`php artisan test`), PHPStan, Pint, `npm run types:check`, dan `npm run build`.
- **Tidak Termasuk:**
    - Integrasi AI / auto-draft LLM (dicadangkan untuk Fase 5 sesuai `ADR-012`).
    - Tanda tangan elektronik tersertifikasi (BSrE/TTE online) — versi ini menggunakan blok TTD konvensional + QR verifikasi lokal offline.
    - Pengiriman surat via email/WhatsApp gateway (tetap offline-first).

---

## Rancangan RBAC Modul Administrasi TU

| Fitur                            | `super_admin` |   `headmaster`    | `operator` / `head_of_administration` / `staff` |        `teacher` / `treasurer`         |         `siswa`         |
| -------------------------------- | :-----------: | :---------------: | :---------------------------------------------: | :------------------------------------: | :---------------------: |
| Surat Masuk (CRUD & Download)    |     Penuh     | Baca & Disposisi  |                      Penuh                      |                   -                    |            -            |
| Disposisi (Buat & Kelola)        |     Penuh     |   Buat & Pantau   |           Buat/Bantu & Tindak Lanjut            | Terima & Tindak Lanjut (milik sendiri) |            -            |
| Surat Keluar & Cetak PDF         |     Penuh     |   Baca & Cetak    |                      Penuh                      |                   -                    |            -            |
| Klasifikasi & Template Surat     |     Penuh     |       Baca        |                      Penuh                      |                   -                    |            -            |
| Layanan Surat (Ajukan)           |     Penuh     |         -         |               Buat Cepat & Proses               |        Ajukan Surat Tugas/Ket.         | Ajukan Surat Aktif/Ket. |
| Layanan Surat (Proses/Terbitkan) |     Penuh     | Setujui/Terbitkan |               Proses & Terbitkan                |                   -                    |            -            |
| Agenda Kegiatan                  |     Penuh     |       Penuh       |                      Penuh                      |       Baca (`all`/`staff_only`)        |      Baca (`all`)       |

---

## Daftar Task

### Task 1: Fondasi Skema Database, Model, Seeder & Service Penomoran/Template

- [x] Buat migrasi untuk:
    - `letter_classifications` (`code`, `name`, `description`, `is_active`)
    - `letter_templates` (`code`, `name`, `category`, `classification_id`, `subject_template`, `body_template`, `variables_json`, `is_service_available`, `target_role`, `is_active`)
    - `incoming_letters` (`agenda_number`, `letter_number`, `letter_date`, `received_date`, `sender`, `subject`, `summary`, `urgency`, `classification_id`, `status`, `file_path`, `file_name`, `mime_type`, `file_size`, `created_by`, `softDeletes`)
    - `letter_dispositions` (`incoming_letter_id`, `from_user_id`, `to_user_id`, `instruction`, `urgency`, `due_date`, `status`, `completion_note`, `completed_at`)
    - `outgoing_letters` (`sequence_number`, `sequence_year`, `letter_number`, `letter_date`, `classification_id`, `template_id`, `recipient`, `subject`, `body_html`, `metadata_json`, `status`, `signed_by_name`, `signed_by_nip`, `signed_by_title`, `verification_token`, `attachment_path`, `archive_document_id`, `created_by`, `softDeletes`)
    - `letter_requests` (`request_number`, `template_id`, `requester_user_id`, `student_id`, `teacher_id`, `purpose`, `payload_json`, `status`, `rejection_reason`, `processed_by`, `processed_at`, `outgoing_letter_id`)
    - `school_agendas` (`title`, `category`, `start_at`, `end_at`, `location`, `pic_user_id`, `description`, `visibility`, `incoming_letter_id`, `outgoing_letter_id`, `created_by`, `softDeletes`)
- [x] Buat Model Eloquent lengkap dengan relasi, casts, `#[Fillable]`, dan PHPDoc untuk PHPStan.
- [x] Buat `LetterDefaultsSeeder` (idempotent) berisi:
    - Klasifikasi umum Kemenag (`PP.00`, `KP.00`, `KU.00`, `HM.00`, `OT.00`, `UM.00`).
    - 6 Template bawaan madrasah: Surat Keterangan Aktif Siswa, Surat Keterangan Berkelakuan Baik, Surat Keterangan Mutasi/Pindah, Surat Tugas Guru/Pegawai, Surat Undangan Rapat, dan Surat Edaran/Pemberitahuan.
    - Pengaturan default format nomor surat di `system_settings` (mis. `{seq}/{instansi}/{klasifikasi}/{bulan_romawi}/{tahun}`).
- [x] Buat `LetterNumberingService` (generate nomor agenda masuk & nomor surat keluar atomik per tahun dalam transaksi singkat SQLite WAL) dan `LetterTemplateService` (render placeholder dari `SchoolProfile`, `Student`, `Teacher`, dan payload kustom dengan sanitasi HTML aman).
- **Verifikasi:** `php artisan migrate:fresh --seed`, Unit test `LetterNumberingServiceTest` & `LetterTemplateServiceTest`, `vendor/bin/phpstan analyse`.

### Task 2: Modul Surat Masuk & Disposisi Kepala Madrasah

- [x] Buat `IncomingLetterController`, `LetterDispositionController`, dan FormRequest validasi (`StoreIncomingLetterRequest`, `UpdateIncomingLetterRequest`, `StoreDispositionRequest`, `UpdateDispositionStatusRequest`).
- [x] Penyimpanan lampiran surat masuk secara privat di `uploads/letters/incoming/` dengan download terproteksi RBAC.
- [x] Catat seluruh mutasi ke `AuditService` (`incoming_letter.created/updated/deleted`, `disposition.created/updated`).
- [x] Buat halaman UI:
    - `/administration/incoming-letters` (DataTable, filter status/sifat/tahun, form tambah/edit, unggah scan, modal detail & daftar disposisi).
    - `/administration/dispositions` (Inbox Disposisi untuk penerima & daftar monitoring untuk Kepala Madrasah/TU, aksi "Mulai Proses" / "Selesai" + catatan tindak lanjut).
    - Halaman/endpoint cetak **Lembar Disposisi** (`@media print` bersih dengan Kop Madrasah).
- **Verifikasi:** Feature test `IncomingLetterTest` & `LetterDispositionTest` (termasuk uji RBAC & isolasi disposisi milik sendiri), `npm run types:check`.

### Task 3: Modul Klasifikasi, Template Surat & Surat Keluar + Cetak PDF

- [x] Pasang engine PDF offline (`barryvdh/laravel-dompdf` atau `dompdf/dompdf` — pilih yang paling bersih di Laravel 13 + PHP 8.5 dan catat di `docs/DECISIONS.md`).
- [x] Buat `LetterPdfService` + Blade template cetak resmi madrasah (`resources/views/pdf/outgoing-letter.blade.php` & `disposition-sheet.blade.php`):
    - **Pengaturan Kop Surat Dinamis** (disimpan di `system_settings` key `letterhead_config` + upload opsional logo kanan/kiri & gambar kop jadi) dengan auto-preset dari `SchoolProfile->status_madrasah`:
        - **Preset Negeri:** Baris 1 `KEMENTERIAN AGAMA REPUBLIK INDONESIA`, Baris 2 `KANTOR KEMENTERIAN AGAMA ...`, Baris 3 Utama `[Nama Madrasah]`, Alamat/Kontak, 1 logo kiri (default).
        - **Preset Swasta:** Baris 1 `[Nama Yayasan / Lembaga Penyelenggara]`, Baris 2 Utama `[Nama Madrasah]`, Baris 3 opsional `[Sub-lembaga / SK Kemenkumham / Akta Notaris]`, Baris Identitas (`NSM | NPSN | Terakreditasi`), Alamat/Kontak, mendukung 1 logo (kiri) atau 2 logo (kiri & kanan).
        - Mendukung **Mode Kop Teks Otomatis** (editable + Live Preview + garis ganda) maupun **Mode Upload Gambar Kop Jadi** (`PNG`/`JPG`).
    - Isi surat terstruktur (`body_html`), blok tanggal & tanda tangan Kepala Madrasah otomatis, serta QR Code verifikasi offline (`chillerlan/php-qrcode`).
- [x] Buat `LetterTemplateController` (CRUD klasifikasi, template, pengaturan format nomor surat & Kop Surat + Live Preview, serta tombol muat preset bawaan) dan `OutgoingLetterController`:
    - Buat surat dari template atau bebas, simpan sebagai `draft` atau langsung `final` (terbitkan nomor otomatis).
    - Unduh PDF, cetak langsung, unggah arsip scan bertanda tangan basah, dan tombol 1-klik **Arsipkan ke Arsip Digital** (`documents`).
- [x] Buat halaman UI:
    - `/administration/templates` (Tab Klasifikasi & Format Nomor, Tab Kop Surat + Live Preview, dan Tab Template Surat dengan daftar placeholder klik-untuk-sisipkan).
    - `/administration/outgoing-letters` (DataTable, filter status/klasifikasi/tahun, editor surat dengan pratinjau langsung, tombol Terbitkan Nomor, Unduh PDF, dan Arsipkan).
- **Verifikasi:** Feature test `OutgoingLetterTest` (penomoran urut, generate PDF valid `%PDF-`, arsipkan ke `documents`, RBAC), `vendor/bin/phpstan analyse`, `npm run types:check`.

### Task 4: Modul Layanan Surat (Pengajuan Siswa/Guru & Penerbitan Cepat TU)

- [x] Buat `LetterRequestController` dan FormRequest validasi.
- [x] Dukung dua alur kerja:
    1. **Penerbitan Cepat oleh TU/Operator:** Pilih template layanan → pilih Siswa/Guru → isi keperluan → langsung terbitkan `outgoing_letter` + PDF siap cetak.
    2. **Pengajuan Mandiri oleh Siswa/Guru (LAN):** Siswa/Guru memilih template yang diizinkan untuk rolenya → kirim pengajuan (`pending`) → TU/Kepala Madrasah meninjau lalu **Setujui & Terbitkan Surat** (otomatis membuat `outgoing_letter`) atau **Tolak** dengan alasan → pemohon bisa mengunduh PDF setelah terbit.
- [x] Buat halaman UI `/administration/letter-requests` (tampilan adaptif: panel kelola & penerbitan cepat untuk TU/Admin, dan panel ajukan + riwayat status untuk Siswa/Guru).
- **Verifikasi:** Feature test `LetterRequestTest` (alur pengajuan siswa → approval TU → terbit surat keluar + PDF, serta isolasi data pemohon).

### Task 5: Modul Agenda Kegiatan Madrasah

- [x] Buat `SchoolAgendaController` + FormRequest validasi.
- [x] Dukung visibilitas berbasis role (`all`, `staff_only`, `leaders_only`) dan tautan opsional ke Surat Masuk / Surat Keluar terkait.
- [x] Buat halaman UI `/administration/agendas` dengan tampilan daftar terjadwal (filter bulan/kategori/visibilitas), tampilan kalender bulanan ringan (tanpa library berat), dan dialog tambah/edit kegiatan.
- **Verifikasi:** Feature test `SchoolAgendaTest` (CRUD + filter visibilitas role `siswa` vs `teacher` vs `headmaster`).

### Task 6: Integrasi Sidebar, Dashboard Ringkasan & Verifikasi Akhir Fase 2

- [x] Tambahkan grup menu **Administrasi TU** di `resources/js/components/app-sidebar.tsx` sesuai RBAC masing-masing role.
- [x] Perbarui `DashboardController` dan `resources/js/pages/dashboard.tsx` untuk menampilkan ringkasan nyata Fase 2:
    - KPI jumlah surat masuk/keluar bulan berjalan & disposisi belum selesai.
    - Daftar **Agenda Mendatang** (sesuai visibilitas role) dan **Disposisi / Pengajuan Surat Menunggu**.
- [x] Jalankan verifikasi menyeluruh:
    - `php artisan test`
    - `vendor/bin/pint --test`
    - `vendor/bin/phpstan analyse`
    - `npm run check`
    - `npm run types:check`
    - `npm run build`
- [x] Perbarui `docs/STATUS.md` dan `docs/DECISIONS.md` (ADR pemilihan PDF engine & format nomor surat Kemenag), lalu buat commit bersih per milestone.

---

## Risiko & Mitigasi

- **Kompatibilitas PDF Engine di PHP 8.5 + Windows NativePHP:**
    - _Mitigasi:_ Bungkus proses render PDF di `LetterPdfService` dan gunakan font bawaan DomPDF (`Times-Roman` / `DejaVu Sans`) serta embed logo sebagai base64 data URI agar 100% offline dan tidak pernah gagal karena path/izin file Windows.
- **Duplikasi Nomor Surat saat Akses Bersamaan di LAN:**
    - _Mitigasi:_ Generate `sequence_number` di dalam `DB::transaction()` singkat pada SQLite WAL + unique index pada `(sequence_year, sequence_number)` dan `letter_number`.
- **Keamanan HTML Isi Surat & Lampiran:**
    - _Mitigasi:_ Sanitasi tag berbahaya (`<script>`, event handler) pada `body_html` sebelum disimpan/dirender, dan simpan seluruh file upload di disk privat yang hanya bisa diunduh lewat controller ber-RBAC.
