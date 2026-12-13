# Plan 13: Fase 5 — Asisten AI Opsional (Add-on Terintegrasi)

**Status:** Selesai  
**Target Fase:** Fase 5 — Asisten AI Opsional (Add-on Pluggable)  
**Referensi Blueprint & ADR:** `docs/DECISIONS.md` (`ADR-012`), `docs/STATUS.md` (Fase 5)

---

## Tujuan

Menambahkan modul **Asisten AI MADRA** sebagai _add-on opsional_ (default **nonaktif**, 0% memengaruhi fungsionalitas inti offline-first) yang membantu Pimpinan, Staf TU, Bendahara, dan Guru mempercepat pekerjaan administratif & akademik melalui:

1. **Pengaturan Provider AI Pluggable (`/system/ai`):**
    - Mendukung **Local LLM (Ollama / LM Studio / OpenAI-compatible di LAN)** maupun **Cloud BYOK** (OpenAI, Gemini OpenAI-compatible endpoint, OpenRouter, Groq, dll.) lewat satu protokol standar **OpenAI-compatible Chat Completions (`/chat/completions`)** menggunakan `Illuminate\Support\Facades\Http` (tanpa SDK berat pihak ketiga).
    - **API Key terenkripsi** di `system_settings` via Laravel `Crypt::encryptString()`.
    - Saklar aktif/nonaktif global (`ai_enabled`, default `false`), pengaturan batas token/timeout, saklar **Redaksi PII Otomatis** (NIK, nomor HP, rekening, email otomatis disamarkan sebelum dikirim ke provider cloud), dan tombol **Uji Koneksi Provider**.
2. **Asisten Data & Produktivitas RBAC-Aware (`/ai/assistant`):**
    - Antarmuka percakapan (_multi-session chat_) untuk pengguna staf (bukan siswa secara default, atau dapat dikonfigurasi) dengan riwayat tersimpan di SQLite (`ai_conversations`, `ai_messages`).
    - **Curated Read-Only Tools (Tool Calling yang mewarisi RBAC user — bukan SQL bebas):**
        - `get_school_overview` — ringkasan profil madrasah, periode aktif, jumlah siswa/GTK/rombel.
        - `get_attendance_summary` — ringkasan kehadiran siswa & GTK hari ini / bulan berjalan.
        - `get_correspondence_summary` — ringkasan surat masuk/keluar terbaru, disposisi tertunda, layanan surat menunggu.
        - `get_finance_summary` — saldo per sumber dana (BOS/Komite/Kas) & rekap piutang SPP _(hanya jika user punya role `super_admin`, `headmaster`, `treasurer`, atau `head_of_administration`)_.
        - `get_inventory_summary` — ringkasan aset sarpras, barang rusak, dan peminjaman aktif _(staf)_.
        - `search_documents` — pencarian metadata arsip digital _(staf)_.
    - **Aksi Produktivitas Cepat (_Quick Prompts_ + Human-in-the-Loop):**
        - Buat draf **Surat Keluar Dinas** (siap disalin / diteruskan ke form Surat Keluar — _tidak pernah langsung menyimpan/menerbitkan surat tanpa klik manusia_).
        - Ringkas **Disposisi & Agenda Minggu Ini**.
        - Buat draf **Soal CBT Pilihan Ganda / Esai** sesuai mata pelajaran & tingkat kelas (format terstruktur siap salin/impor).
        - Analisis cepat **Kehadiran / Keuangan** bulan berjalan.
    - Setiap penggunaan AI & tool call dicatat di `audit_logs` (`module: 'ai'`).

---

## Ruang Lingkup

- **Termasuk:**
    - Migrasi 2 tabel baru: `ai_conversations` dan `ai_messages` (ringan, SQLite-friendly).
    - 2 Model Eloquent: `AiConversation`, `AiMessage`.
    - Service Layer terpisah (`app/Services/`):
        - `AiConfigService` (baca/simpan konfigurasi AI di `system_settings`, enkripsi/dekripsi API key, deteksi mode lokal vs cloud).
        - `AiPiiRedactor` (redaksi otomatis NIK 16 digit, nomor HP Indonesia, email, dan label sensitif saat mode cloud aktif).
        - `AiToolRegistry` (kumpulan tool terkurasi yang memvalidasi RBAC user sebelum mengakses data madrasah).
        - `AiAssistantService` (orkestrasi chat completions OpenAI-compatible dengan loop tool-calling maksimal 3 iterasi, timeout aman, fallback pesan ramah jika offline/error, dan pencatatan `AuditService`).
    - Controller & Route:
        - `AiSettingsController` (`/system/ai` — khusus `super_admin` & `operator`, uji koneksi + simpan pengaturan).
        - `AiAssistantController` (`/ai/assistant` — chat, buat/hapus sesi percakapan, kirim pesan; hanya aktif jika `ai_enabled = true` atau menampilkan info aktivasi ke admin).
    - Halaman UI React + TypeScript:
        - `resources/js/pages/system/ai.tsx` (Pengaturan Provider AI, preset Ollama/OpenAI/OpenRouter/Groq/Gemini, saklar PII redaction, tombol Tes Koneksi).
        - `resources/js/pages/ai/assistant.tsx` (Halaman Chat Asisten AI dengan daftar sesi, _Quick Prompt Templates_, badge tool yang dipanggil, dan tombol salin draf).
    - Integrasi Sidebar (`app-sidebar.tsx`):
        - Link **Pengaturan AI** di grup **Sistem & Server** (khusus `super_admin`/`operator`).
        - Link **Asisten AI** di grup **Utama** (tampil untuk staf saat `ai_enabled = true`, atau untuk admin agar mudah mengaktifkan).
    - Feature & Unit Tests (`tests/Feature/Ai/AiAssistantTest.php`) menggunakan `Http::fake()` (100% offline & deterministik).
- **Tidak Termasuk:**
    - Eksekusi SQL bebas atau aksi tulis/hapus otomatis ke database oleh AI (melanggar prinsip Human-in-the-Loop di `ADR-012`).
    - Embedding vector database eksternal atau dependensi Python tambahan (tetap 100% PHP/Laravel + SQLite).

---

## Daftar Task

### Task 1: Migrasi, Model, `AiConfigService` & `AiPiiRedactor`

- [x] Buat migrasi `create_ai_tables.php` (`ai_conversations`, `ai_messages`).
- [x] Buat Model `AiConversation` dan `AiMessage`.
- [x] Buat `AiConfigService` (enkripsi API key, preset provider, status aktif default `false`).
- [x] Buat `AiPiiRedactor` (redaksi NIK 16 digit, nomor HP, email saat provider bukan lokal).

### Task 2: `AiToolRegistry` (RBAC-Aware) & `AiAssistantService`

- [x] Buat `AiToolRegistry` dengan 6 tool read-only terkurasi (`get_school_overview`, `get_attendance_summary`, `get_correspondence_summary`, `get_finance_summary`, `get_inventory_summary`, `search_documents`) yang memeriksa RBAC user.
- [x] Buat `AiAssistantService` (koneksi HTTP OpenAI-compatible `/chat/completions`, loop tool calling, uji koneksi `testConnection()`, dan audit logging).

### Task 3: Controller, Routes & Halaman UI (`/system/ai` & `/ai/assistant`)

- [x] Buat `AiSettingsController` & `AiAssistantController` + daftarkan route di `routes/web.php`.
- [x] Buat `resources/js/pages/system/ai.tsx` dan `resources/js/pages/ai/assistant.tsx`.
- [x] Bagikan flag `aiEnabled` ringan via `HandleInertiaRequests` dan integrasikan menu di `app-sidebar.tsx`.

### Task 4: Feature & Unit Tests + Verifikasi Penuh

- [x] Buat `tests/Feature/Ai/AiAssistantTest.php` (enkripsi API key, redaksi PII, RBAC tool blocking untuk role tanpa izin keuangan, simulasi tool calling dengan `Http::fake()`, uji koneksi, dan kondisi nonaktif default).
- [x] Jalankan `vp check --fix`, `npm run types:check`, `npm run build`, `vendor/bin/pint`, `vendor/bin/phpstan analyse --memory-limit=512M` (0 error), dan `php artisan test` (97/97 passed, 647 assertions).
- [x] Perbarui `docs/STATUS.md`, centang semua item di plan ini, dan buat commit bersih.
