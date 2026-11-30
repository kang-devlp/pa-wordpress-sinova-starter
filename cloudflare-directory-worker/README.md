# PA SINOVA Community Directory Worker

Kode sumber terbuka untuk endpoint telemetri **Opt-In Sukarela (Default OFF)** pada PA WordPress SINOVA Starter Kit, berjalan gratis di **Cloudflare Workers + Workers KV**.

## Data yang Diterima (Hanya Jika Admin Satker Klik *Setuju & Daftarkan*)
- `satker_name` — Nama Satuan Kerja
- `domain` — Domain portal resmi (lingkungan lokal `localhost`/`*.local` otomatis dilewati)
- `version`, `build`, `runtime_mode` — Versi PA SINOVA & mode pemasangan (`plugin` / `mu-plugin`)
- `php_version`, `wp_version` — Versi PHP & WordPress

**Tidak pernah menyimpan:** alamat IP pengunjung/admin, kredensial/password, isi database perkara, daftar user, maupun akses balik ke server satker. Entri kedaluwarsa otomatis setelah 180 hari tidak aktif atau dapat dihapus langsung lewat tombol **Opt-Out** di WP Admin.

## Endpoint
- `GET /health` — Status & ringkasan kebijakan privasi terbuka
- `POST /v1/ping` — Menerima pembaruan status berkala (1x/minggu) dari satker Opt-In
- `POST /v1/unregister` — Menghapus entri satker saat Opt-Out (verifikasi `site_id`)
- `GET /dashboard` — Dashboard pemantauan pribadi (terkunci oleh Cloudflare Secret `DASHBOARD_KEY`)
- `GET /api/stats` — Ringkasan JSON terautentikasi (`Authorization: Bearer <DASHBOARD_KEY>`)
