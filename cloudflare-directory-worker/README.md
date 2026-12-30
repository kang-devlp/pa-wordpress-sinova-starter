# PA SINOVA Community Directory Worker

Kode sumber terbuka untuk endpoint telemetri **Opt-In Sukarela (Default OFF)** pada PA WordPress SINOVA Starter Kit, berjalan gratis di **Cloudflare Workers + Workers KV**.

## Data yang Diterima (Hanya Jika Admin Satker Klik *Setuju & Daftarkan*)
- `satker_name` — Nama Satuan Kerja
- `domain` — Domain portal resmi (lingkungan lokal `localhost`/`*.local` otomatis dilewati)
- `version`, `build`, `runtime_mode`, `theme_preset`, `navbar_style` — Versi PA SINOVA, mode pemasangan (`plugin` / `mu-plugin`), dan paket tampilan aktif (`altair` / `baham` / `canopus` / `elnath` / `fomalhaut` / `sirius` / `custom` / `adoption`)
- `php_version`, `wp_version` — Versi PHP & WordPress

**Tidak pernah menyimpan:** alamat IP pengunjung/admin, kredensial/password, isi database perkara, daftar user, maupun akses balik ke server satker. Entri kedaluwarsa otomatis setelah 180 hari tidak aktif atau dapat dihapus langsung lewat tombol **Opt-Out** di WP Admin.

## Endpoint
- `GET /health` — Status & ringkasan kebijakan privasi terbuka
- `POST /v1/ping` — Menerima pembaruan status berkala (1x/minggu atau segera saat domain/versi berubah), mendukung `previous_domain` & deduplikasi otomatis berdasarkan `site_id` (`sid:<sha256>`)
- `POST /v1/unregister` — Menghapus entri satker saat Opt-Out (verifikasi `site_id`) + indeks `sid:`
- `GET /dashboard` — Dashboard pemantauan pribadi (terkunci oleh Cloudflare Secret `DASHBOARD_KEY`)
- `POST /dashboard/sync-domains` — Tombol **Cek & Sinkronkan Domain Aktif**: deduplikasi `site_id`, probe HTTP langsung (maks. 15 satker/klik untuk batas subrequest gratis), deteksi redirect & perpindahan subdomain staging (`migrasi.*`, `staging.*`, dll.) ke domain utama
- `POST /dashboard/rename` — Ubah/gabung domain satker secara manual dari dashboard
- `GET /api/stats` — Ringkasan JSON terautentikasi (`Authorization: Bearer <DASHBOARD_KEY>`)
