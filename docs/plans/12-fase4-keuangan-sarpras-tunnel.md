# Plan 12: Fase 4 — Keuangan BOS/SPP, Inventaris Sarpras & Cloudflare Tunnel

**Status:** Selesai  
**Target Fase:** Fase 4 — Keuangan, Inventaris Sarpras & Akses Internet Opsional  
**Referensi Blueprint & ADR:** `docs/STATUS.md` (Fase 4), `docs/blueprint-school-server-nativephp.md` (Bagian 3, 7), `docs/DECISIONS.md` (`ADR-003`, `ADR-007`, `ADR-010`)

---

## Tujuan

Melengkapi operasional manajemen madrasah secara menyeluruh dengan 3 modul utama Fase 4:

1. **Keuangan Madrasah (BOS/Komite/SPP):**
    - Buku Kas Umum multi sumber dana (BOS Kemenag, Komite/SPP, Kas Operasional) dengan transaksi pemasukan/pengeluaran, unggah bukti kuitansi privat, dan ekspor Laporan Kas `.xlsx`.
    - Tagihan & Pembayaran SPP/Iuran Siswa dengan generate tagihan massal per kelas, keringanan/diskon, pencatatan cicilan/lunas, dan cetak **Kuitansi Pembayaran PDF** berkop madrasah.
2. **Inventaris Sarana & Prasarana (Sarpras):**
    - Pencatatan ruangan/lokasi, daftar aset/barang inventaris (kode, kondisi, nilai perolehan), peminjaman & pengembalian barang, serta log pemeliharaan/perbaikan.
3. **Akses Internet Opsional (`cloudflared` / Cloudflare Tunnel):**
    - Kontrol sidecar `bin/cloudflared.exe` langsung dari **Panel Server (`/system/server`)** untuk membuka akses internet sementara (_Quick Tunnel_ `trycloudflare.com`) maupun permanen (_Named Tunnel Token_) tanpa IP publik atau setting router.

---

## Ruang Lingkup

- **Termasuk:**
    - Migrasi 9 tabel (`finance_funds`, `finance_transactions`, `student_fee_types`, `student_bills`, `student_payments`, `inventory_locations`, `inventory_items`, `inventory_loans`, `inventory_maintenances`) dengan soft delete pada data inti keuangan/aset & audit log.
    - Seeder idempotent `FinanceDefaultsSeeder` (3 sumber dana madrasah + 3 jenis tagihan umum + 4 lokasi sarpras default).
    - Service Layer terpisah (`app/Services/`):
        - `FinanceService` (saldo per sumber dana, generate tagihan massal, pencatatan pembayaran + auto-catat kas, cetak kuitansi PDF via `dompdf/dompdf`, ekspor Buku Kas `.xlsx` via `openspout/openspout`)
        - `CloudflareTunnelService` (deteksi binary `bin/cloudflared.exe`, start/stop Quick Tunnel atau Named Tunnel Token, deteksi URL publik, status aktif)
    - Halaman UI:
        - `/finance/cashbook` (Ringkasan saldo BOS/Komite/Kas, transaksi pemasukan/pengeluaran + bukti kuitansi, ekspor `.xlsx`)
        - `/finance/bills` (Jenis tagihan, generate tagihan massal per kelas, bayar/cicil + cetak Kuitansi PDF; tampilan tagihan pribadi untuk Siswa)
        - `/inventory/items` (Tab Barang & Lokasi, Tab Peminjaman, Tab Pemeliharaan)
        - Pembaruan `/system/server` dengan panel **Cloudflare Tunnel (Akses Internet Opsional)**.
    - Grup Sidebar collapsible baru: **Keuangan & Sarpras** + ringkasan kas di `/dashboard` untuk Bendahara/Pimpinan.
    - Test otomatis Feature & Unit (`php artisan test`), PHPStan, Pint, `vp check`, `npm run types:check`, dan `npm run build`.
- **Tidak Termasuk:**
    - Payment gateway online (Midtrans/Xendit) — tetap offline-first & pembayaran tunai/transfer manual di bendahara.
    - Modul AI Asisten (Fase 5 / `ADR-012`).

---

## Rancangan RBAC Fase 4

| Fitur                                      | `super_admin` / `treasurer`  | `headmaster`  | `operator` / `head_of_administration` |            `staff` / `teacher`             |        `siswa`        |
| ------------------------------------------ | :--------------------------: | :-----------: | :-----------------------------------: | :----------------------------------------: | :-------------------: |
| Buku Kas & Transaksi (BOS/Komite)          |            Penuh             | Baca & Ekspor |                 Baca                  |                     -                      |           -           |
| Tagihan & Pembayaran SPP                   |            Penuh             |     Baca      |                 Baca                  |                     -                      | Lihat Tagihan Sendiri |
| Inventaris Sarpras & Peminjaman            | Penuh (`super_admin`) / Baca |     Baca      |                 Penuh                 | Kelola/Pinjam (`staff`) / Baca (`teacher`) |           -           |
| Panel Cloudflare Tunnel (`/system/server`) |    Penuh (`super_admin`)     |       -       |          Penuh (`operator`)           |                     -                      |           -           |

---

## Daftar Task

### Task 1: Skema Database, 9 Model Eloquent, Seeder & Service Keuangan/Tunnel

- [x] Buat migrasi `create_finance_and_inventory_tables.php` untuk 9 tabel (`finance_funds`, `finance_transactions`, `student_fee_types`, `student_bills`, `student_payments`, `inventory_locations`, `inventory_items`, `inventory_loans`, `inventory_maintenances`).
- [x] Buat 9 Model Eloquent lengkap dengan relasi, casts, `#[Fillable]`, dan PHPDoc PHPStan.
- [x] Buat `FinanceDefaultsSeeder` (idempotent, didaftarkan di `DatabaseSeeder`) untuk sumber dana BOS/Komite/Kas, jenis tagihan SPP, dan lokasi ruangan default.
- [x] Buat `FinanceService` (saldo per sumber dana, generate tagihan massal atomik, catat pembayaran + auto-sinkron ke kas, render Kuitansi PDF via `dompdf/dompdf`, dan ekspor Buku Kas `.xlsx`).
- [x] Buat `CloudflareTunnelService` (manajemen sidecar `bin/cloudflared.exe` untuk Quick Tunnel & Named Tunnel Token).
- **Verifikasi:** PHPStan 0 error pada seluruh model & service Fase 4.

### Task 2: Modul Keuangan Madrasah (Kas BOS/Komite + Tagihan & Kuitansi SPP)

- [x] Buat `CashbookController` (`/finance/cashbook`, CRUD transaksi + bukti privat, tambah sumber dana, ekspor `.xlsx`) dan `StudentBillController` (`/finance/bills`, jenis tagihan, generate massal per kelas, catat pembayaran, cetak Kuitansi PDF `/finance/payments/{payment}/receipt`).
- [x] Buat Blade Kuitansi PDF (`resources/views/pdf/payment-receipt.blade.php`) dan halaman UI `resources/js/pages/finance/cashbook/index.tsx` & `resources/js/pages/finance/bills/index.tsx`.
- **Verifikasi:** Feature test `FinanceInventoryTunnelTest` (transaksi kas, generate tagihan massal, bayar cicilan → lunas + auto-kas, kuitansi `%PDF-`, ekspor `.xlsx`).

### Task 3: Modul Inventaris Sarpras (Barang, Lokasi, Peminjaman & Pemeliharaan)

- [x] Buat `InventoryController` (`/inventory/items`, CRUD lokasi & barang, catat peminjaman & pengembalian, catat pemeliharaan & update kondisi barang).
- [x] Buat halaman UI `resources/js/pages/inventory/items/index.tsx`.
- **Verifikasi:** Feature test `FinanceInventoryTunnelTest` (CRUD aset, peminjaman → pengembalian, pemeliharaan).

### Task 4: Integrasi Cloudflare Tunnel di Panel Server (`/system/server`)

- [x] Perbarui `ServerPanelController` (`startTunnel`, `stopTunnel`, `updateTunnelConfig`) dan halaman `resources/js/pages/system/server.tsx` untuk kontrol sidecar `cloudflared` (mode Quick Tunnel & Named Tunnel Token, status binary, tombol Start/Stop, dan salin URL publik).
- **Verifikasi:** Feature test `FinanceInventoryTunnelTest`.

### Task 5: Integrasi Sidebar, Dashboard & Verifikasi Akhir Fase 4

- [x] Tambahkan grup menu collapsible **Keuangan & Sarpras** di `resources/js/components/app-sidebar.tsx` (`Kas & Anggaran`, `Tagihan & SPP`, `Inventaris Sarpras`).
- [x] Tambahkan ringkasan saldo kas madrasah di `DashboardController` & `resources/js/pages/dashboard.tsx` khusus untuk `super_admin`, `headmaster`, `treasurer`, dan `head_of_administration`.
- [x] Jalankan verifikasi menyeluruh: `php artisan test` (92/92 passed, 618 assertions), `vendor/bin/pint`, `vendor/bin/phpstan analyse --memory-limit=512M` (0 errors pada seluruh file Fase 4), `vp check`, `npm run types:check`, dan `npm run build`.
- [x] Perbarui `docs/STATUS.md`, centang semua item di plan ini, dan buat commit bersih.
