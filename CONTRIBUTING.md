# Panduan Kontribusi MADRA

Terima kasih sudah tertarik ikut mengembangkan **MADRA — Madrasah Management System**!

## Prinsip Utama Proyek

Sebelum membuat perubahan, pastikan selaras dengan prinsip inti MADRA:

1. **Offline-First & LAN-First:** Fitur inti tidak boleh bergantung pada internet, CDN eksternal, atau SMTP.
2. **SQLite WAL Friendly:** Hindari transaksi panjang atau query tulis berat di dalam loop; jaga migrasi tetap portable.
3. **Ringan untuk HP Siswa:** UI klien (presensi QR, CBT, layanan surat) harus mobile-first dan minim animasi berat.
4. **Bahasa Indonesia:** Teks antarmuka default menggunakan Bahasa Indonesia yang jelas untuk operator, guru, dan siswa madrasah.

## Cara Berkontribusi

1. Fork repository ini dan buat branch baru dari `main` (misal: `feat/nama-fitur` atau `fix/perbaikan-bug`).
2. Jalankan setup lokal:
    ```bash
    composer setup
    ```
3. Pastikan seluruh pemeriksaan lulus sebelum membuat Pull Request:
    ```bash
    composer ci:check
    ```
    Perintah di atas menjalankan `npm run check`, `npm run types:check`, `pint --parallel --test`, `phpstan analyse`, dan `php artisan test`.
4. Gunakan format pesan commit konvensional (`feat:`, `fix:`, `docs:`, `chore:`).
5. Buka Pull Request dengan deskripsi singkat perubahan dan cara mengujinya.

## Melaporkan Bug atau Mengusulkan Fitur

Silakan buka [GitHub Issues](https://github.com/rizqiopel/madra-school-server/issues) menggunakan template Bug Report atau Feature Request yang tersedia.
