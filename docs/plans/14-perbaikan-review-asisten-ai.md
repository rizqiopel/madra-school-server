# Plan 14: Perbaikan Hasil Review Asisten AI (Fase 5)

**Status:** Selesai  
**Target Fase:** Fase 5 — Hardening Asisten AI  
**Referensi:** Review commit `c688ba5` (Plan 13)

## Tujuan

Menutup celah RBAC & privasi pada Asisten AI dan mencegah request AI melampaui batas waktu eksekusi PHP/worker FrankenPHP.

## Ruang Lingkup

- **Termasuk:** `AiToolRegistry`, `AiAssistantService`, `AiPiiRedactor`, `AiConfigService`, tes `tests/Feature/Ai`.
- **Tidak Termasuk:** Streaming/queue respons AI, perubahan UI halaman asisten.

## Daftar Task

- [x] **Task 1:** Matriks izin tool AI disamakan dengan role middleware route modul (arsip hanya `super_admin/headmaster/operator`, kehadiran tanpa `treasurer`, statistik surat hanya role TU) + visibilitas agenda (`leaders_only`) mengikuti Dashboard. Memakai `hasAnyRole` sehingga user multi-role (guru + siswa) tidak salah diblokir.
    - Verifikasi: tes RBAC per tool.
- [x] **Task 2:** Batas waktu total (deadline) per pesan AI: setiap panggilan HTTP memakai sisa waktu, iterasi terakhir dikirim tanpa `tools` agar model wajib menjawab teks, dan `set_time_limit` dinaikkan hanya jika limit PHP aktif lebih kecil.
    - Verifikasi: tes loop tool berhenti dan tetap menghasilkan jawaban teks.
- [x] **Task 3:** Redaksi PII: riwayat pesan `assistant` ikut disamarkan, pola NIP/NISM 18 digit, NIK/NISN/NIS/NIP berlabel, dan nomor HP berpemisah spasi/titik/strip.
    - Verifikasi: tes redactor.
- [x] **Task 4:** `isLocalEndpoint` default aman (host kosong = bukan lokal) + dukungan `[::1]`.
    - Verifikasi: tes unit konfigurasi.
- [x] **Task 5:** Pesan assistant dengan `tool_calls` memakai `content: null`.
    - Verifikasi: `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`.

## Risiko & Catatan

- Nama siswa/GTK tetap tidak disamarkan (tidak bisa dideteksi andal dengan regex); jalur aman tetap provider lokal (Ollama/LM Studio).
- Pesan user tetap tersimpan bila provider gagal (agar pertanyaan tidak hilang di UI); provider OpenAI-compatible menerima pesan user berurutan.
