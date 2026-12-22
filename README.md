<p align="center">
  <img src="./docs/branding/madra-mark-color.svg" alt="Logo MADRA" width="120" />
</p>

<h1 align="center">MADRA — Madrasah Management System</h1>

<p align="center">
  <strong>All-in-One Local-First School Server (<code>.exe</code>) untuk Madrasah</strong><br />
  <em>Manage Smarter. Educate Better.</em>
</p>

<p align="center">
  <a href="https://github.com/rizqiopel/madra-school-server/actions/workflows/tests.yml"><img src="https://github.com/rizqiopel/madra-school-server/actions/workflows/tests.yml/badge.svg" alt="CI" /></a>
  <a href="./LICENSE"><img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License: MIT" /></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13-FF2D20.svg" alt="Laravel 13" /></a>
  <a href="https://react.dev"><img src="https://img.shields.io/badge/React-19-61DAFB.svg" alt="React 19" /></a>
  <a href="https://nativephp.com"><img src="https://img.shields.io/badge/NativePHP-Desktop-6366F1.svg" alt="NativePHP" /></a>
</p>

---

## Apa itu MADRA?

**MADRA** adalah sistem manajemen madrasah **local-first** yang dibungkus menjadi aplikasi desktop Windows (`.exe`) menggunakan **NativePHP (Electron)**. Operator cukup menginstal satu aplikasi di PC/laptop server sekolah — tanpa perlu setup XAMPP/Laragon atau menyewa VPS bulanan — lalu perangkat guru dan siswa (HP/laptop) bisa langsung mengaksesnya lewat **Wi-Fi LAN sekolah**.

- **100% Offline-First:** Seluruh fitur inti berjalan lokal tanpa internet, tanpa CDN, dan tanpa SMTP.
- **Multi-User Wi-Fi LAN:** Didukung sidecar **FrankenPHP** (`0.0.0.0:3001`) + **SQLite WAL Mode** agar presensi QR dan ujian CBT berjalan lancar secara paralel.
- **Siap Online Kapan Saja (Opsional):** Integrasi sidecar **Cloudflare Tunnel (`cloudflared`)** untuk akses jarak jauh tanpa IP publik.
- **Kompatibel EMIS 4.0:** Impor langsung file export multi-sheet `Daftar_GTK.xlsx` dan `Daftar_Siswa_*.xlsx` dari EMIS Kemenag.
- **White-Label Madrasah:** Mendukung jenjang `RA`, `MI`, `MTs`, `MA`, `MAK` dengan identitas, logo, dan kop surat dinamis (Negeri Kemenag & Swasta Yayasan).

---

## Tampilan Aplikasi

|                   Dashboard Madrasah                    |                   Panel Server LAN & QR Akses                   |
| :-----------------------------------------------------: | :-------------------------------------------------------------: |
| ![Dashboard MADRA](./docs/screenshots/01-dashboard.png) | ![Panel Server LAN](./docs/screenshots/02-panel-server-lan.png) |

|                  Scanner Presensi QR Hybrid                   |                      Surat Keluar Kemenag & PDF                       |
| :-----------------------------------------------------------: | :-------------------------------------------------------------------: |
| ![Scanner Presensi QR](./docs/screenshots/03-presensi-qr.png) | ![Surat Keluar Kemenag](./docs/screenshots/04-persuratan-kemenag.png) |

|           Ujian Berbasis Komputer (CBT)           |                  Buku Kas Umum BOS & Komite                  |
| :-----------------------------------------------: | :----------------------------------------------------------: |
| ![Ujian CBT](./docs/screenshots/05-ujian-cbt.png) | ![Buku Kas Umum BOS](./docs/screenshots/06-keuangan-bos.png) |

---

## Fitur Utama

| Modul                      | Ringkasan Fitur                                                                                                                                                                                                                                             |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Fondasi Server & LAN**   | First-Run Setup Wizard, System Tray (`MenuBar`), Panel Server LAN + QR Code akses offline, Backup & Restore `.zip` (`database.sqlite` + `uploads/`), dan opsional Cloudflare Tunnel.                                                                        |
| **Master Data & RBAC**     | Multi-Role 8 peran madrasah (`super_admin`, `headmaster`, `operator`, `head_of_administration`, `teacher`, `treasurer`, `staff`, `siswa`), manajemen Siswa/GTK/Orang Tua + soft delete, impor langsung Excel EMIS 4.0, Audit Log, dan Arsip Digital privat. |
| **Persuratan & TU**        | Surat Masuk, Disposisi Kepala Madrasah (cetak PDF), Surat Keluar (penomoran Kemenag, 6 template bawaan, Kop Surat Negeri/Swasta, PDF offline DomPDF + QR verifikasi), Layanan Surat mandiri via LAN, dan Agenda Madrasah.                                   |
| **Akademik & Presensi QR** | Pembagian JTM, Jadwal anti-bentrok + cetak, Cetak Kartu QR massal offline, Scanner Presensi hybrid (kamera HP `@zxing/browser` + USB Barcode/manual), Presensi Harian & Rekap Bulanan `.xlsx`.                                                              |
| **CBT, LMS & Rapor**       | Bank Soal (PG/Benar-Salah/Esai + impor Excel), Ujian CBT (token, acak soal/opsi, timer, auto-save, deteksi pindah tab), Materi & Tugas LMS ringan, Penilaian & Cetak Rapor PDF offline, Kenaikan Kelas Massal, dan Cuti/Izin GTK.                           |
| **Keuangan & Sarpras**     | Buku Kas Umum (BOS/Komite/Operasional), Tagihan & Pembayaran SPP (generate massal, cicilan/lunas, cetak Kuitansi PDF A5), serta Inventaris Sarpras (lokasi, kondisi, peminjaman, pemeliharaan).                                                             |
| **Asisten AI (Opsional)**  | Add-on nonaktif secara default; mendukung LLM lokal (Ollama/LM Studio) & Cloud BYOK dengan 6 read-only tools RBAC-aware dan redaksi PII otomatis.                                                                                                           |

---

## Cara Mencoba MADRA

### 1. Installer Windows `.exe` (Untuk Operator / Pengguna Non-Teknis)

Unduh installer Windows x64 (`MADRA-School-Server-0.1.0-setup.exe`) beserta berkas verifikasi `SHA256SUMS.txt` di halaman [**GitHub Releases**](https://github.com/rizqiopel/madra-school-server/releases) atau melalui situs resmi [**madra.web.id**](https://madra.web.id).

- **Syarat Minimum PC Server:** Windows 10/11 64-bit, RAM minimal 4 GB, dan ruang disk kosong ~500 MB.
- **Catatan Windows SmartScreen:** Karena installer belum menggunakan sertifikat _Code Signing_ berbayar, Windows mungkin menampilkan peringatan _"Windows protected your PC"_. Klik **More info → Run anyway** untuk melanjutkan instalasi.
- **Akses Wi-Fi LAN:** Izinkan akses jaringan lokal pada port `3001` saat diminta Windows Defender Firewall (atau jalankan perintah `netsh` yang tersedia di menu **Panel Server LAN**).

### 2. Menjalankan dari Source Code (Untuk Developer / Tester)

**Prasyarat:**

- PHP `>= 8.4` (dengan ekstensi `pdo_sqlite`, `zip`, `gd`, `mbstring`, `fileinfo`)
- Composer `2.x`
- Node.js `>= 22` & npm

**Langkah Cepat:**

```bash
git clone https://github.com/rizqiopel/madra-school-server.git
cd madra-school-server
composer setup
```

Menjalankan di **browser lokal**:

```bash
composer dev
```

Atau menjalankan sebagai **aplikasi desktop NativePHP**:

```bash
composer native:dev
```

> **Catatan Sidecar LAN & Tunnel:** Untuk mengaktifkan akses multi-user Wi-Fi LAN (`0.0.0.0:3001`) atau Cloudflare Tunnel, unduh binary resmi `frankenphp.exe` (dan opsional `cloudflared.exe`) lalu letakkan di folder `bin/`. Lihat panduan lengkap di [`bin/README.md`](./bin/README.md).

---

## Tech Stack

- **Desktop & LAN Server:** NativePHP Desktop v2.6 (Electron), FrankenPHP sidecar, `cloudflared` (opsional)
- **Backend:** Laravel 13, Laravel Fortify (offline auth via `username`), SQLite (WAL Mode), `openspout/openspout` v5, `dompdf/dompdf` v3.1, `chillerlan/php-qrcode` v6
- **Frontend:** Inertia.js v3, React 19, TypeScript, Tailwind CSS v4, shadcn/ui (Radix UI), TanStack Table v8, React Hook Form + Zod, `@zxing/browser`

---

## Verifikasi & Pengembangan

```bash
# Backend test
php artisan test

# Lint & static analysis PHP
vendor/bin/pint --test
vendor/bin/phpstan analyse

# Frontend check, typecheck & build
npm run check
npm run types:check
npm run build

# Build Windows desktop installer (.exe)
php artisan native:build win
```

Panduan uji LAN simultan & build installer tersedia di [`docs/TESTING-LAN-AND-BUILD.md`](./docs/TESTING-LAN-AND-BUILD.md), arsitektur lengkap di [`docs/blueprint-school-server-nativephp.md`](./docs/blueprint-school-server-nativephp.md), dan progres terkini di [`docs/STATUS.md`](./docs/STATUS.md).

---

## Masukan, Bug & Kontribusi

Proyek ini sedang aktif dikembangkan dan diuji untuk kebutuhan nyata madrasah di Indonesia. Masukan dari operator madrasah, guru, maupun developer sangat diterima:

- **Lapor Bug / Usul Fitur:** Buka [GitHub Issues](https://github.com/rizqiopel/madra-school-server/issues)
- **Diskusi & Pertanyaan:** Gunakan [GitHub Discussions](https://github.com/rizqiopel/madra-school-server/discussions)
- **Kontribusi Kode:** Baca panduan di [`CONTRIBUTING.md`](./CONTRIBUTING.md)

---

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](./LICENSE).

---

## Dukung Pengembangan

MADRA dikembangkan secara terbuka dan gratis agar dapat dimanfaatkan oleh madrasah di Indonesia. Jika proyek ini bermanfaat dan Anda ingin ikut mendukung pengembangannya, Anda dapat mentraktir melalui Trakteer:

[![Dukung via Trakteer](https://img.shields.io/badge/Dukung%20via-Trakteer.id-BE1E2D?style=for-the-badge&logo=buymeacoffee&logoColor=white)](https://trakteer.id/rizqiopel/tip)
