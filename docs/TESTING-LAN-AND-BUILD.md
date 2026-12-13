# Panduan Uji LAN Simultan & Build Installer Windows (`.exe`)

Dokumen ini menjadi checklist verifikasi lapangan untuk penutup **Fase 1 (MVP Core & Fondasi Server)** MADRA Local-First School Server.

---

## 1. Prasyarat Sebelum Uji LAN & Build

1. **Asset Frontend Produksi:**
    ```powershell
    npm run build
    ```
2. **Verifikasi Test & Kualitas Kode:**
    ```powershell
    php artisan test
    vendor\bin\pint --test
    npm run types:check
    ```
3. **Binary Sidecar FrankenPHP (untuk akses multi-user Wi-Fi LAN):**
    - Unduh binary resmi Windows `frankenphp.exe` dari https://frankenphp.dev/docs/.
    - Letakkan di `bin/frankenphp.exe`.

---

## 2. Checklist Uji Akses Simultan Wi-Fi LAN (Desktop + 5–10 HP)

1. Jalankan aplikasi desktop di PC Server:
    ```powershell
    php artisan native:run
    ```
2. Selesaikan **First-Run Setup Wizard** (`/setup`):
    - Isi Profil Sekolah & Zona Waktu (`WIB`/`WITA`/`WIT`).
    - Buat akun Super Admin pertama → pastikan otomatis masuk ke `/dashboard`.
3. Isi data uji:
    - Tambah 1 Periode Akademik aktif (`2026/2027 - Ganjil`).
    - Impor 10 siswa via Excel (`/master/students` → Unduh Template → Impor Excel).
    - Klik **Generate Akun Massal** di halaman Siswa.
4. Buka **Panel Server LAN** (`/system/server`):
    - Klik **Mulai Server LAN**.
    - Jika Windows Defender Firewall memblokir port `3001`, salin perintah `netsh advfirewall ...` dari halaman Panel Server dan jalankan di PowerShell _(Run as Administrator)_.
5. Uji dari **5–10 HP/Laptop** yang terhubung ke Wi-Fi sekolah yang sama:
    - Scan QR Code di Panel Server (atau buka `http://<IP-LAN>:3001`).
    - Login serentak menggunakan NISN siswa yang telah di-generate.
    - Pastikan tidak ada error `SQLite database is locked` dan respon tetap cepat.
6. Uji **System Tray (`MenuBar`)**:
    - Tutup jendela utama Electron → pastikan ikon MADRA tetap ada di System Tray dan HP di Wi-Fi masih bisa mengakses server.
    - Klik kanan ikon Tray → **Buka Dashboard Admin** → jendela muncul kembali.
7. Uji **Backup & Restore** (`/system/backups`):
    - Klik **Buat Backup Sekarang** (atau **Simpan ke Folder (Desktop)**).
    - Hapus 1 data uji, lalu klik **Restore** dari file `.zip` tersebut → pastikan data kembali utuh dan safety backup `pre-restore` tercatat otomatis.

---

## 3. Build Installer Windows (`.exe`) & Uji di PC Bersih

1. Pastikan `.env` produksi menggunakan `APP_ENV=production` dan `APP_DEBUG=false` (NativePHP otomatis menanganinya saat `native:build`).
2. Jalankan perintah build Windows:
    ```powershell
    php artisan native:build win
    ```
3. Hasil installer `.exe` akan berada di folder `dist/`.
4. Salin installer `.exe` ke PC Windows bersih (tanpa PHP/Node/XAMPP terpasang):
    - Jalankan installer dan buka aplikasi **MADRA School Server**.
    - Verifikasi First-Run Setup Wizard muncul dan database tersimpan di `%APPDATA%\MADRA School Server\` (`userData`), bukan di `Program Files`.
    - Uji update versi (install versi baru di atas versi lama) dan pastikan data sekolah tetap aman + auto-backup pre-migrate berjalan.
