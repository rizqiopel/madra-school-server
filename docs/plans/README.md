# Panduan Rencana Implementasi (`docs/plans/`)

Setiap fase atau fitur baru wajib memiliki file rencana di folder ini sebelum kode ditulis.

## Konvensi Penamaan

`NN-nama-fitur-singkat.md` — contoh:

- `01-fase1-minggu1-init-nativephp.md`
- `02-fase1-minggu2-setup-wizard-auth-lan.md`

## Template Plan

```markdown
# Plan NN: [Nama Fitur / Milestone]

**Status:** Draft | Disetujui | Sedang Dikerjakan | Selesai  
**Target Fase:** Fase X — Minggu Y  
**Referensi Blueprint:** Bagian ...

## Tujuan

Ringkasan hasil akhir yang bisa diverifikasi setelah plan ini selesai.

## Ruang Lingkup

- **Termasuk:** ...
- **Tidak Termasuk:** ...

## Daftar Task

- [ ] **Task 1:** [Deskripsi singkat + file yang dibuat/diubah]
    - Verifikasi: [perintah test/build atau langkah pengecekan]
- [ ] **Task 2:** [Deskripsi singkat]
    - Verifikasi: [...]

## Risiko & Catatan

- ...
```
