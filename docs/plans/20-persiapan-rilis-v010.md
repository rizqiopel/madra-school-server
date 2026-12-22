# Plan 20: Persiapan & Perapihan Rilis v0.1.0

**Status:** Selesai — 3/3 task  
**Target Fase:** Rilis Publik Perdana `v0.1.0` (Graduasi dari `v0.1.0-beta.4`)  
**Referensi:** `docs/STATUS.md`, `docs/TESTING-LAN-AND-BUILD.md`, `app/Services/AppUpdateService.php`, `config/nativephp.php`

---

## Tujuan

Merapikan proyek MADRA agar siap diterbitkan sebagai rilis publik perdana **`v0.1.0`** di GitHub Releases, termasuk pembaruan mekanisme pengecekan update (agar instalasi stabil tidak menawarkan prarilis/beta), sinkronisasi versi aplikasi, dan pembaruan dokumentasi publik (`README.md`, `CHANGELOG.md`, `docs/STATUS.md`).

---

## Ruang Lingkup

- **Termasuk:**
    - Pembaruan `AppUpdateService` (`DEFAULT_RELEASE_TAG` → `v0.1.0`, dan penyaringan rilis `prerelease` saat aplikasi berjalan pada versi stabil) beserta unit/feature test di `tests/Feature/AppUpdateAndExcelFallbackTest.php`.
    - Pembaruan versi aplikasi pada `config/nativephp.php` (`0.1.0` / `v0.1.0`).
    - Perapihan `README.md`, `CHANGELOG.md`, dan `docs/STATUS.md` (termasuk tautan ke situs resmi `https://madra.web.id` dan rilis `v0.1.0`).
    - Verifikasi penuh (`composer ci:check` & `npm run build`).
- **Tidak Termasuk:**
    - Penambahan fitur baru atau perubahan skema database (penegakan granular `permissions` dijadwalkan untuk `v0.2.0`).
    - Implementasi Landing Page & Interactive Guided Demo (dikerjakan di folder terpisah `00_MADRA_LANDING`).

---

## Daftar Task

- [x] **Task 1:** Perbarui `AppUpdateService`, versi `config/nativephp.php`, dan test update check
    - Naikkan `DEFAULT_RELEASE_TAG` menjadi `'v0.1.0'`.
    - Abaikan release dengan `prerelease === true` ketika versi berjalan saat ini adalah versi stabil (tidak mengandung `-`).
    - Tambahkan test di `tests/Feature/AppUpdateAndExcelFallbackTest.php` untuk memastikan rilis stabil mengabaikan prarilis dan `v0.1.0-beta.4` mendeteksi `v0.1.0`.
    - Set `config/nativephp.php` (`version => '0.1.0'`, `release_tag => 'v0.1.0'`).
- [x] **Task 2:** Rapikan `README.md`, `CHANGELOG.md`, dan `docs/STATUS.md`
    - Perbarui `README.md` agar bagian unduh `.exe` mengarah ke rilis `v0.1.0` dan mencantumkan situs `https://madra.web.id`.
    - Tambahkan entri `[0.1.0]` di `CHANGELOG.md`.
    - Perbarui `docs/STATUS.md` untuk mencerminkan kesiapan rilis `v0.1.0` dan pembatalan Plan 18.
- [x] **Task 3:** Verifikasi penuh (`composer ci:check` & `npm run build`)
    - Pastikan `vp check`, `tsc --noEmit`, `pint --test`, `phpstan`, `phpunit`, dan `vp build` lulus 100%.
