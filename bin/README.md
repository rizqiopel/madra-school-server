# Binary Sidecar (`bin/`)

Folder ini menyimpan binary sidecar untuk mode produksi & LAN Server (tidak di-commit ke Git karena ukuran file besar):

1. **FrankenPHP (Wajib untuk akses multi-user Wi-Fi LAN — Fase 1 Minggu 2)**
    - Nama file (Windows): `bin/frankenphp.exe`
    - Sumber resmi: https://frankenphp.dev/docs/
    - Fungsi: Melayani request paralel dari HP/laptop guru & siswa pada `0.0.0.0:3001`.

2. **Cloudflared (Opsional untuk akses internet — Fase 4)**
    - Nama file (Windows): `bin/cloudflared.exe`
    - Sumber resmi: https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/
