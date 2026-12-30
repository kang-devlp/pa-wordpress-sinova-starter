# Changelog — Template Web PA WordPress | SINOVA Edition

Seluruh rilis **Template Web PA WordPress | SINOVA Edition** (`pa-sinova-starter`) dikelompokkan ke dalam empat generasi penamaan bintang agar admin satuan kerja maupun pengembang dapat memetakan evolusi sistem dengan jelas tanpa memutus kompatibilitas versi numerik WordPress, auto-updater GitHub, ataupun tag & aset rilis lama.

## Peta Generasi Bintang

| Versi Numerik | Codename Bintang | Generasi | Fokus Utama |
| :--- | :--- | :--- | :--- |
| **`v1.x`** | **Altair** | Generasi Fondasi | Kerangka awal portal standar SK Dirjen Badilag, halaman wajib & dasar kepatuhan satker |
| **`v2.0 – v2.6.5`** | **Baham** | Generasi Penyempurnaan | Editor Grid 12 Kolom, SIPP Push & Schedule Hub, Wizard Migrasi Joomla, CSP Strict/MFA, Skor 3D & Yurisdiksi |
| **`v3.0 – v3.3.8`** *(Aktif)* | **Canopus** | Generasi Sekarang | 7 Paket Tampilan (`Altair`, `Baham`, `Canopus`, `Elnath` Satu Baris Eksekutif, `Fomalhaut` Panorama HUD + Dock Mengambang + Rel Garis Ganda Bercahaya + Statistik 3D/Radial Hidup, `Sirius` Edisi Spesial Putih Adaptif Presisi Tengah, `Custom`; huruf **D = Dubhe** dicadangkan untuk `v4.0`), Unifikasi Modal Pratinjau Relaas & 23 Modul Dokumen + Guard CSP `frame-src`, Kustomisasi Judul Banner Modul & Semua Menu Tahan Update, Mega-Menu Zamrud Lebar Penuh & Hardening Transisi Preset/Menu, Kalender Kegiatan Satker (Manual + Google Calendar `.ics` & Proteksi Link Zoom), QR MFA TOTP Multi-Versi ISO V3–V10 + Rekomendasi 2FA Authenticator (Kobaltstack LLC), Mitigasi 5 Lapis Cloudflare Turnstile Anti-Lockout, Banner Update Ringkas & Tenang, Fix Space Kosong Block Shell Twenty Twenty-Five, Navbar Block Shell Bebas Search Ganda, Grid Pintasan Layanan Adaptif Simetris (`data-svc-count`), Tinggi Sematan Iframe Otomatis / Bebas 200–3.000 px (Instagram, Portal Subdomain), Modul Laporan Tahunan & Program Kerja (`laporan-tahunan`), Bar Pintasan Pengelola 1-Klik & Guard Privasi `[LENGKAPI]` Publik (Kartu PPID), Pemindai Shortcode Tombol Lama Anti-Spam, Panel Interaktif `#daftar-perkara` & Drill-Down Statistik LIPA 1 Multi-Bulan (Latest-Progress-Wins), Navbar Logo Tengah = Beranda Presisi 50% (`ma_centered`), Privasi Kolom Profil Pegawai (NIP/TTL/dll.), Zoom Foto Profil Lightbox, Live SIPP Web Statistik Perkara + Grafik SVG Strict-CSP Trusted Types, Explorer Dokumen & Zona Integritas, Sync SIMTEPA Struktur Organisasi & Statistik Pegawai + Pure-PHP Anti-DOMDocument Fallback, Panggilan Ghaib / Panggilan Relaas 8-Bidang + Filter PBT & Renameable Label, Ikon Sub-Menu Navbar Opsional (48 Ikon SVG Ringan + Kustom), Kanal CCTV ACO Opsional (Facade Click-to-Load), Slider 1-Baris Inovasi Layanan (>4 item, maks. 20), Playlist YouTube Adaptif (1/2–3/>3 Video Tanpa Thumbnail) & Coverflow Pimpinan Editable, Kartu RSS MA/Badilag Kontras Tinggi, 5 Tema Modern + Dark Mode SINOVA Hub, Upload Cepat Logo/Favicon, serta Penguatan Keamanan Ed25519 Fail-Closed, Strict CSP anti-304, Visual Builder Anti-XSS, HMAC Replay 300s, FIM & QR MFA Scan ISO/IEC 18004 |
| **`v4.0`** *(Rencana)* | **Dubhe** | Generasi Masa Depan | Interoperabilitas layanan terpadu lanjutan, audit otomasi penuh & analitik aksesibilitas publik |

---

## [3.3.8] — Canopus (`build 20261231-1`) · Opsi F · Fomalhaut (Panorama HUD, Rel Garis Ganda & Statistik 3D/Radial Hidup), Telemetri Tema Direktori & Fix GitHub Pages Node 24

*Rilis: 31 Desember 2026*

### Ditambahkan
- **Opsi F · Fomalhaut (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`, `site/`):**
  - Menambahkan **Banner Gambar Panorama + HUD Progres** (`hero_layout = 'panorama_dock'`) lengkap dengan gelombang Bezier halus, judul dwi-warna putih–emas, dan tombol aksi emas.
  - Menambahkan **Dock Kartu Layanan Mengambang** (`services_style = 'floating_dock'`) yang terangkat rapi di kaki Hero pada desktop dan responsif 2 kolom pada ponsel.
  - Menambahkan **Rel Garis Arsitektural Ganda Bercahaya** (`.pa-arch-rails`) dengan garis pembatas judul **double-dashed 6px**, kartu Survei zamrud gelap berkontras tinggi, serta **Panggung Statistik Perkara Hidup** (`stats_style = 'kinetic_deck'`): **Grafik 3D Isometrik 12 Bulan**, **Cincin Radial 5 Lapis dengan garis penunjuk**, *inspector* interaktif tanpa `.innerHTML` (Strict CSP), dan 2 kartu *insight* bergerak.
- **Pelaporan Paket Tampilan ke Direktori Komunitas (`00-pa-sinova-config.php`, `cloudflare-directory-worker/worker.js`):**
  - Payload Opt-In `/v1/ping` kini menyertakan `theme_preset` dan `navbar_style` (serta otomatis ping ringan saat admin mengganti preset), dan worker Cloudflare mendeteksi tema dari class `<body>` halaman depan satker eksisting untuk ditampilkan di `/dashboard` lengkap dengan grafik sebaran tema dan lencana di tabel.

### Diperbaiki
- **Workflow GitHub Pages Node 24 (`.github/workflows/deploy-pages.yml`, `ci.yml`, `release-plugin.yml`):**
  - Memperbarui seluruh action ke versi Node 24 native (`checkout@v6`, `configure-pages@v6` tanpa `enablement: true` berulang, `upload-pages-artifact@v5`, `deploy-pages@v5`) untuk mengatasi kegagalan deploy Pages `v3.3.7`.

---

## [3.3.7] — Canopus (`build 20261230-3`) · Perbaikan WAF Anti-Judol Upload Dokumen, Guard Cache `ErrorDocument 403/404` & Normalisasi URL Google Drive `/u/N/`

*Rilis: 30 Desember 2026*

### Diperbaiki
- **Parameter Upload Dokumen Ramah WAF Anti-Judol (`admin/pa-sinova-hub-admin.php`, `pa-sinova-hub.php`, `pa-survey-updater.php`):**
  - Mengganti seluruh parameter query keluar `view=slots`, `slot_slug`, dan `slot_year` menjadi `view=grid`, `mod_slug`, dan `mod_year` (sambil tetap mendukung pembacaan fallback `$_GET['slot_slug']` / `$_GET['slot_year']` pada server tanpa filter) serta menghapus kata `Slot` dari subtitle baku modul `mou`, sehingga request `POST`/`GET` Upload Dokumen tidak lagi diblokir aturan ModSecurity Anti-Judol hosting `.go.id` menjadi halaman 404 *"This page doesn't seem to exist."*.
- **Guard Anti-Cache-Poisoning `ErrorDocument 403/404` (`pa-home-page-cache.php`):**
  - Menambahkan `pa_home_page_cache_is_error_subrequest()` yang memeriksa `REDIRECT_STATUS`, `REDIRECT_REDIRECT_STATUS`, dan `http_response_code()` >= 400 agar subrequest error Apache/ModSecurity tidak pernah disajikan sebagai `HIT-EARLY` berheader `s-maxage=120` (mencegah NGINX reverse proxy menyimpan status `403 Forbidden` bagi pengunjung publik) maupun disimpan ke cache halaman.
  - Mengirim status HTTP `200` eksplisit saat menyajikan cache `HIT-EARLY` (non-304) dan `STALE-REVALIDATE`.
- **Normalisasi Tautan Google Drive / Docs Multi-Akun `/u/N/` (`00-pa-sinova-config.php`, `pa-sinova-hub.php`, `pa-official-feeds-and-data.php`, `pa-visual-builder.php`, `admin/pa-sinova-hub-admin.php`, `pa-survey-updater.php`):**
  - Menambahkan helper `pa_sinova_normalize_external_doc_url()` untuk membersihkan segmen `/u/<N>/` (contoh: `/file/u/2/d/<ID>/view` → `/file/d/<ID>/view`) saat penyimpanan dokumen, impor tautan, survei, dan relaas, serta memperbarui seluruh regex fallback pratinjau/iframe agar mengenali pola `(?:u/\d+/)?`.

---

## [3.3.6] — Canopus (`build 20261230-2`) · Sirius ★ Edisi Spesial (Setelah Elnath) & Perbaikan 5 Bug Hasil Audit

*Rilis: 30 Desember 2026*

### Ditambahkan & Diperbaiki
- **Pengembalian `Sirius ★ Edisi Spesial` Setelah `Elnath` (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`, `pa-ui-performance-a11y.php`, `site/*`):**
  - Menata urutan 6 Paket Tampilan menjadi **`Opsi A · Altair`**, **`Opsi B · Baham`**, **`Opsi C · Canopus`**, **`Opsi E · Elnath`**, **`Sirius ★ Edisi Spesial`**, dan **`Custom Satker`** sehingga huruf **D = Dubhe** tetap steril khusus untuk generasi mayor **`v4.0`**.
  - Mempertahankan kompatibilitas mundur 2 arah melalui `pa_sinova_normalize_theme_preset_key()` (`'deneb' → 'sirius'`, `'vega' → 'elnath'`), wrapper `pa_sinova_deneb_default_service_items()`, dan normalisasi `?preset=deneb` di Live Demo.
- **Perbaikan 5 Bug Hasil Audit:**
  1. **Palet Aksen Alur Cepat Beranda (`admin/pa-sinova-hub-admin.php`):** Mematikan `custom_color_mode` otomatis saat memilih salah satu palet standar di Alur Cepat Beranda dan menampilkan opsi *Warna Kustom Satker (Aktif)* saat mode kustom sedang menyala.
  2. **Blok Kustom Nonaktif Saat Pindah Preset (`00-pa-sinova-config.php`):** Mempertahankan blok tambahan satker (`custom`, `iframe_embed`, `image_banner`, `photo_slider`, `aco_cctv`, dll.) yang sedang berstatus `enabled = false` ketika berpindah preset agar tidak hilang permanen dari Editor Grid 12 Kolom.
  3. **Unifikasi Modal Pratinjau 23 Modul Dokumen & Guard CSP `frame-src` (`pa-sinova-hub.php`, `pa-ui-performance-a11y.php`, `00-pa-sinova-config.php`):** Mengarahkan `.pa-doc-preview-trigger` ke modal terpadu `#pa-relaas-modal`, menghapus `loading="lazy"` pada iframe dialog fallback, mengekstrak origin HTTPS dari atribut `data-preview-url`/`preview_url` untuk CSP `frame-src`, serta menambahkan `canEmbedInFrame()` di JS agar URL eksternal di luar allowlist otomatis menampilkan kartu fallback bersih.
  4. **Pos `panggilan-ghaib` & Dark Mode / Empty State Tabel Relaas (`pa-official-feeds-and-data.php`):** Menambahkan deteksi tautan/gambar relatif & fallback *Featured Image* pada `pa_portal_build_ghaib_post_modal_payload()`, mengganti inline style pill filter ke class CSS ramah Dark Mode, dan menampilkan pesan kosong dinamis saat hasil filter berjumlah 0 baris.
  5. **Live Demo `Elnath` & Kebersihan Transisi (`site/assets/demo.js`, `site/assets/demo.css`):** Memperbaiki badge/teks Hero Split `Opsi E · Elnath` (tanpa KPI strip `Baham`), menyinkronkan `aria-pressed` toolbar `#demo-custom-bar`, dan menghapus 3 deklarasi `transition: all` tersisa di `demo.css`.

---

## [3.3.5] — Canopus (`build 20261230-1`) · 6 Paket Tampilan A–F (Deneb & Elnath), Kustomisasi Judul Modul/Menu Tahan Update, Pop-Up Panggilan Ghaib & Hardening Transisi

*Rilis: 30 Desember 2026*

### Ditambahkan & Diperbaiki
- **Penyelarasan Abjad 6 Paket Tampilan Beranda A–F (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`, `site/*`):**
  - Menyelaraskan penamaan paket tampilan mengikuti urutan abjad bintang: **`Opsi A · Altair`**, **`Opsi B · Baham`**, **`Opsi C · Canopus`**, **`Opsi D · Deneb`** (menggantikan *Sirius*, **100% kompatibel mundur** melalui alias otomatis `'sirius' → 'deneb'` pada pengaturan database, riwayat cadangan, fungsi layanan, dan tautan demo `?preset=sirius`), **`Opsi E · Elnath`** (header satu baris eksekutif `inline_bar` dengan Mega-Menu zamrud gelap lebar penuh & deskripsi sub-menu otomatis), serta **`Opsi F · Custom Satker`**.
  - Memperbaiki garis emas header (`main-header-bar::after`) agar tidak memotong panel dropdown dan mengganti warna aksen hardcoded pada `inline_bar` dengan CSS variable tema (`--pa-gold`, `--pa-gold-light`, `--pa-green`).
- **Kustomisasi Judul Banner Modul Dokumen & Semua Menu 3 Lapis Tahan Update (`pa-sinova-hub.php`, `pa-menu-manager.php`, `admin/pa-sinova-hub-admin.php`, `pa-home-page-cache.php`):**
  - Menambahkan penyimpanan override judul banner modul di opsi terpisah `pa_sinova_module_overrides_v1` beserta editor langsung di SINOVA Hub agar perubahan judul (mis. *Laporan Penggunaan Biaya Perkara / LIPA 7*) aman saat pembaruan plugin.
  - Mengaktifkan sinkronisasi otomatis Menu Manager (`mm_sync_page_titles`) tanpa mengubah slug URL halaman maupun permalink, dilengkapi pembersihan cache HTML otomatis saat judul diubah.
- **Modal Pop-Up Pratinjau Terpadu Panggilan Ghaib / Relaas (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`, `pa-content-studio.php`):**
  - Menambahkan `<dialog id="pa-relaas-modal">` terpadu dan helper `pa_sinova_resolve_doc_preview_info()` untuk pratinjau langsung berkas Google Drive, Google Docs, gambar, dan PDF di Beranda, halaman Pengumuman, serta tabel Relaas tanpa langsung melempar pengunjung keluar situs.
- **Pentest & Penguatan Transisi Tampilan/Menu (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`, `pa-menu-manager.php`, `pa-ui-performance-a11y.php`, `pa-sinova-hub.php`, `pa-sipp-list-perkara.php`, `pa-joomla-migration-wizard.php`):**
  - Menambahkan penanda `auto_backup` agar potret resmi **Opsi F · Custom Satker** tidak tertimpa cadangan otomatis, carry-over blok `aco_cctv` & `kalender_kegiatan` kustom (tanpa membocorkan `blk_kalender` bawaan Elnath), serta reset penuh `hero_overlay_color` / `hero_overlay_opacity` saat berpindah ke preset bawaan.
  - Memperketat impor JSON profil tema (batas 256 KB, kedalaman 32, blokir `<script>`/`on*=` XSS dan URL protokol-relatif `//`), menghapus duplikat deteksi visual diverged dari `save_advanced`, dan memperbaiki pemulihan tautan relatif/anchor di `pa_sinova_mm_restore_snapshot()`.
  - Menghilangkan seluruh `transition: all` pada navigasi/admin demi transisi GPU spesifik yang halus serta menyempurnakan pembersihan tag `{module [...]}` & pencocokan halaman bertanggal pada Wizard Migrasi Joomla.

---

## [3.3.4] — Canopus (`build 20261229-1`) · QR MFA Multi-Versi, Mitigasi Cloudflare Turnstile Anti-Lockout, Banner Update Ringkas, Fix Space Kosong Block Shell Twenty Twenty-Five & Kalender Kegiatan Satker

### Ditambahkan & Diperbaiki
- **QR MFA TOTP Multi-Versi ISO/IEC 18004 (`V3–V10`) & Panduan 2FA Authenticator (`00-pa-sinova-config.php`, `pa-security-hardening.php`, `admin/pa-sinova-hub-admin.php`):**
  - Memperbaiki bug QR kosong pada nama satker panjang (seperti *Pengadilan Agama Jakarta Barat*, URI >106 byte) dengan upgrade generator QR lokal PHP ke Version 3-L s.d. 10-L (hingga 271 byte, multi-block Reed-Solomon interleaving, alignment pattern tanpa tertimpa timing pattern, dan BCH Version Information).
  - Merapikan singkatan otomatis `issuer` (`Pengadilan Agama ` → `PA `, `Pengadilan Tinggi Agama ` → `PTA `, `Mahkamah Syar'iyah ` → `MS `) dan menambahkan panduan 3 langkah lengkap dengan rekomendasi ekstensi browser **2FA Authenticator (Kobaltstack LLC)**, tombol Salin Kunci, Unduh QR SVG, Buat Ulang QR, Batal, input OTP ramah paste ber-spasi, serta Salin/Unduh/Buat Ulang 8 Kode Cadangan.
- **Mitigasi 5 Lapis Cloudflare Turnstile Anti-Lockout (`pa-security-hardening.php`, `admin/pa-sinova-hub-admin.php`):**
  - Validasi `siteverify` saat simpan di Pengaturan Lanjutan (IT), tombol **Muat & Uji Widget Turnstile** langsung di browser admin sebelum aktivasi (status `unverified` tertahan aman), deteksi plugin Turnstile pihak ketiga duplikat agar tidak bertumpuk ganda, tombol reload + **auto-fallback CAPTCHA Hitung HMAC** saat widget gagal/timeout, perlindungan kuota retry brute-force untuk error `pa_turnstile_missing`/`pa_captcha_expired`, serta pembersihan pemrosesan `turnstile_*` yang salah tempat di `save_settings`.
- **Banner Notifikasi Pembaruan Ringkas & Tenang (`pa-security-hardening.php`, `version.json`):**
  - Mengganti banner gradien besar dengan baris putih netral 1 baris (border halus, aksen kiri zamrud tipis, adaptif Dark Mode Hub), memperbaiki kontras judul yang sebelumnya kalah oleh CSS core WordPress (`color:#0f172a !important`), dan melipat daftar perubahan ke dalam `<details class="pa-upd-fold">` tertutup default.
- **Fix Space Putih Kosong di Bawah Menu Utama Block Shell (`pa-ui-performance-a11y.php`):**
  - Mereset inline `margin-top` / `padding-top: var(--wp--preset--spacing--60)` dari tema Block **Twenty Twenty-Five** pada `.wp-site-blocks > main` dan `.wp-site-blocks > main > .wp-block-group:first-child` di **seluruh halaman** (beranda maupun halaman dalam, mengatasi celah ~80–140px seperti pada `pa-luwuk.go.id`).
- **Fitur Kalender Kegiatan Satker Hybrid (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `pa-visual-builder.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menambahkan tipe data operasional `kegiatan`, parser iCal `.ics` RFC 5545 murni PHP (URL `.ics`, embed Google Calendar, maupun Calendar ID dengan anti-SSRF & konversi zona waktu `WIB`/`WITA`/`WIT`), shortcode `[pa_kalender_kegiatan]` 100% patuh Strict CSP + Trusted Types (tanpa `innerHTML`), proteksi visibilitas tautan Zoom internal agar tidak bocor ke publik umum, tombol 1-klik buat `/kalender-kegiatan/`, integrasi blok Beranda `kalender_kegiatan`, Visual Builder, Quick Search, serta Bar Pintasan Pengelola.

---

## [3.3.3] — Canopus (`build 20261224-4`) · Modul Laporan Tahunan, Pintasan Pengelola 1-Klik, Guard `[LENGKAPI]`, Fix Search Ganda Block Shell, Grid Layanan Adaptif, Tinggi Iframe Otomatis, Optimasi Performa, Fix Dark Mode, Hotfix Unggah PDF CaLK & Kompatibilitas Astra Full-Width

### Ditambahkan & Diperbaiki
- **Promosi Modul `laporan-tahunan` (Laporan Tahunan & Program Kerja) (`pa-sinova-hub.php`, `admin/pa-sinova-hub-admin.php`, `00-pa-sinova-config.php`):**
  - Menjadikan `laporan-tahunan` sebagai modul dokumen Explorer penuh dengan sub-grup `LAPORAN TAHUNAN` & `PROGRAM KERJA` (`TAHUNAN` / `REVISI`, tahun `2017–2027`) yang muncul langsung di **SINOVA Hub → Unggah Dokumen**, **Migrasi & Adopsi**, dan hak akses `pa_manage_kesekretariatan`.
  - Menghapus duplikasi dari `pa_sinova_static_seed_pages()` serta tabel statis dashboard, menjaga `docs/SINOVA-URL-MAP.csv` tetap identik, dan mempertahankan kompatibilitas penilaian `B1.2` untuk halaman manual yang sudah terisi.
  - Seeder otomatis menghubungkan `static:laporan-tahunan` lama ke `mod:laporan-tahunan` dan meng-upgrade placeholder `[LENGKAPI...]` menjadi `[pa_sinova_docs slug="laporan-tahunan"]`.
- **Bar Pintasan Kontekstual 1-Klik Khusus Admin/Operator (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`):**
  - Menambahkan `.pa-fe-admin-shortcut` di atas konten laman & tombol WP Admin Bar (`⚡ ...`) yang **hanya** dirender saat login sebagai pengelola portal (`pa_sinova_current_user_can_manage_portal()`), mengarah langsung ke tab pengisian yang relevan (`tab=upload&doc_slug=...`, `tab=data&rec_type=...`, `tab=struktur`, `tab=survey`, `tab=settings`, `post.php?action=edit`, atau Visual Builder).
  - Dikecualikan dari pembaca suara TTS dan cetak (`@media print`).
- **Filter Privasi `[LENGKAPI...]` & Kartu Pemutakhiran Berkala PPID (`00-pa-sinova-config.php`, `pa-sinova-hub.php`, `pa-ui-performance-a11y.php`):**
  - Bagi pengunjung umum, seluruh placeholder `[LENGKAPI...]` maupun modul dokumen 0-entri disembunyikan total dan diganti kartu pemberitahuan pemutakhiran data PPID yang resmi dan sopan beserta tautan Layanan Informasi & Kontak PTSP.
  - Bagi Admin/Operator login, placeholder `[LENGKAPI...]` tetap disorot kuning dengan label `"Panduan Admin (Tersembunyi dari Publik)"`, disertai banner info pengelola pada modul 0-dokumen.
- **Peningkatan Pemindai Tautan Halaman Lama (`00-pa-sinova-config.php`):**
  - Membuang span tersembunyi (`font-size:0` / `display:none`) sebelum ekstraksi tautan untuk mencegah impor link spam SEO.
  - Mengonversi shortcode tombol lama (`[maxbutton]`, `[su_button]`, `[button]`, `[vc_btn]`, `[et_pb_button]`) menjadi tag `<a href="...">` sebelum pemindaian serta memakai judul halaman sebagai fallback pencocokan sub-grup (mis. *Program Kerja Tahunan* → `PROGRAM KERJA`).
- **Pengayaan Template Awal & Auto-Upgrade (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`):**
  - Memperkaya isi default **Tugas Pokok & Fungsi** (UU Peradilan Agama) dan **Informasi e-Court** (PERMA 7/2022), serta menambahkan pengaman auto-upgrade `the_content` untuk `/laporan-tahunan/` dan `/alamat-dan-kontak/`.
- **Fix Search Ganda di Navbar Block Shell (`pa-ui-performance-a11y.php`):**
  - Tombol pencarian cepat seluler `.pa-mobile-quick-search-wrap` yang disisipkan `initPaMobileMenuUX()` ke dalam `.pa-shell-nav-row` kini disembunyikan di desktop (`>= 961px`) dan saat drawer mobile tertutup (`display: none !important`), serta hanya tampil saat menu mobile dibuka (`.is-menu-open` / `:has(> .pa-shell-menu.is-open)`), lengkap dengan kontras gaya `clean_flat`. Memperbaiki dua kotak pencarian yang muncul bersamaan pada situs berbasis Block Theme (mis. `twentytwentyfive`).
- **Grid Adaptif Simetris Pintasan Layanan Utama (`pa-ui-performance-a11y.php`):**
  - Menambahkan atribut `data-svc-count` pada gaya `cards`/`emerald_band` (`.pa-services-grid-8`) dan `clean_civic` Sirius (`.pa-scc-grid`) sehingga 2, 3, 4, 6, 8, 9, 12 kartu tampil penuh rata kanan–kiri (mis. 3 kartu otomatis 3 kolom 100%, tanpa kolom ke-4 kosong), sedangkan jumlah tanggung (1, 5, 7, 10, 11) dibuat rata tengah proporsional dengan lebar kartu seragam. Tooltip tepi diselaraskan (`3n+1` rata kiri, `3n` rata kanan) dan baris ganjil terakhir `civic_ledger` direntang penuh.
- **Optimasi Performa Navigasi SINOVA Hub (`00-pa-sinova-config.php`, `pa-sinova-hub.php`, `pa-security-hardening.php`, `admin/pa-sinova-hub-admin.php`, `pa-menu-manager.php`):**
  - Menunda eksekusi `pa_sinova_full_audit_report()` (audit 3 pilar + FIM SHA-256) agar hanya berjalan pada tab `compliance` dan handler ekspor; tab lain membaca transient skor ringan `pa_sinova_audit_badge_v1` (TTL 30 menit, di-invalidasi otomatis setiap `POST` Hub dan `pa_sinova_flush_caches_for_slug()`).
  - Menambahkan `pa_sinova_preload_pages_by_slugs()` untuk memuat sekaligus seluruh halaman target 35 kriteria & SK KMA dalam 1 kueri SQL + `update_post_caches()`.
  - Menambahkan mode `$cacheOnly` pada `pa_sinova_github_check_update()` (serta timeout pasif `3s`) agar perpindahan tab admin tidak pernah tertahan request HTTP GitHub.
  - Menerapkan *lazy `<select>` hydration* berbasis `<template>` tunggal pada tab **Menu & Sub-Menu** (`pa-menu-manager.php`) dan **Migrasi & Adopsi Bagian 4** sehingga ukuran DOM halaman turun drastis pada satker dengan ratusan laman.
- **Perbaikan Kontras & Spesifisitas Dark Mode SINOVA Hub (`admin/pa-sinova-hub-admin.php`):**
  - Mengunci aturan 5 tema modern terang dengan `:not([data-hub-mode="dark"])` agar tidak lagi mengalahkan aturan `[data-hub-mode="dark"]` pada `Alabaster Slate`, `Warm Paper`, `Nordic Ink`, `Monochrome Minimal`, dan `Midnight Obsidian`.
  - Melengkapi styling Dark Mode untuk badge navigasi, toolbar & tooltip sidebar terlipat, kartu KPI & tabel Upload Dokumen (`.pa-doc-src-pill.is-pdf/.is-url`, `.pa-doc-badge`, slot cards, bulk bar), dialog & Grid Builder, sub-tab **Menu Manager** (`.pa-mm-*`, `.pa-ifr-*`) dan **Survey Updater** (`.pa-sv-*`), serta safety-net inline style semantik tanpa menimpa swatch tema/dot kategori/predikat hero. Memperbaiki label sidebar statis menjadi dinamis `count($uploadCatalog) Modul`.
- **Sinkronisasi Domain Direktori & Deteksi Build Hotfix (`00-pa-sinova-config.php`, `pa-security-hardening.php`, `cloudflare-directory-worker/worker.js`):**
  - Ping telemetri opt-in kini mengirim `previous_domain` dan langsung menyinkronkan ulang (lock 10 menit) saat domain situs, versi, atau `build` berubah.
  - `pa_sinova_github_check_update()` kini juga mendeteksi `build` yang lebih baru pada versi numerik yang sama.
  - `cloudflare-directory-worker/worker.js` menambahkan indeks terbalik `sid:<sha256>` untuk deduplikasi/migrasi otomatis `site_id`, tombol **Cek & Sinkronkan Domain Aktif** (`POST /dashboard/sync-domains`, maks. 15 satker/klik, deteksi redirect & perpindahan subdomain `migrasi.*` → domain utama), serta aksi **Ubah Domain Manual** (`POST /dashboard/rename`).
- **Hotfix Keandalan Unggah PDF CaLK & Arsip Dokumen (`00-pa-sinova-config.php`, `pa-sinova-hub.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menambahkan `pa_sinova_pdf_has_active_script()` (pemindaian linear `strpos()` sadar-stream `stream`…`endstream`) dan `pa_sinova_validate_pdf_bytes()` untuk mencegah penolakan *false-positive* akibat urutan 3-byte `<?=` yang muncul secara acak di dalam stream biner terkompresi (`FlateDecode` / `DCTDecode` / JPEG / font), sekaligus tetap memblokir ketat payload `<?php`, `<?=`, dan `<script>` di luar stream maupun poliglot skrip di dalam stream.
  - Menormalisasi awalan aman BOM UTF-8 / whitespace sebelum `%PDF-[12].\d`, memperluas allowlist MIME `finfo` (`application/pdf`, `application/x-pdf`, `application/acrobat`, `application/vnd.pdf`, `text/pdf`, serta `application/octet-stream` jika struktur trailer PDF valid), dan menyatukan validasi PDF pada REST `/upsert`.
  - Mendeteksi overflow `post_max_size` senyap (`CONTENT_LENGTH > 0` dengan `$_POST` & `$_FILES` kosong), memperjelas pesan error kode `UPLOAD_ERR_*` PHP, memeriksa `$saved === false` saat insert/update DB (membersihkan berkas yatim bila gagal & menghapus PDF lama bila overwrite sukses), membatasi panjang `sub_group` (64) & `title` (255), serta menerima awalan `content_url()`.
  - Menampilkan banner error inline (`#pa-doc-composer-error`) di dalam form unggah, menghitung & menampilkan batas unggah efektif (`min(10 MB, upload_max_filesize, post_max_size, wp_max_upload_size)` + guard submit JS), memperbaiki prefiks `'Gagal:'` pada error kosong, dan memperbaiki typo autofill nama berkas semester `'SM1'`/`'SM2'` → `'SEM1'`/`'SEM2'`.
- **Kompatibilitas Astra Full-Width / Mode Adopsi Elementor & Poles Beranda (`pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`, `00-pa-sinova-config.php`):**
  - Mengunci spesifisitas `.pa-starter-showcase` (`max-width: 1180px !important`, `width: 100% !important`, `margin: 6px auto 28px !important`, `padding-inline: clamp(12px, 2.4vw, 24px)`, dan `padding-inline: 12px !important` di mobile `<= 640px`) terhadap aturan `body.ast-page-builder-template .entry-content[data-ast-blocks-layout] > *` Astra agar konten beranda tidak melar mentok tepi layar.
  - Membuat tinggi daftar putar YouTube samping (`.pa-yt-stage.is-side .pa-yt-list`) proporsional terhadap container query (`max-height: clamp(290px, calc(34.2cqi - 34px), 520px)` dengan fallback `360px`) sehingga item tidak terpotong dini maupun menyisakan ruang kosong besar.
  - Menambahkan `text-decoration: none !important` (dan `underline !important` saat hover/fokus) pada `.pa-gp-more`, `.pa-stats-panel-foot a`, serta `.pa-sipp-card-foot a`, dan mengunci warna/tebal `.pa-news-card h3` agar tidak tertimpa gaya global Astra Customizer (mode gelap tetap `#f0fdf4`).
  - Meningkatkan `pa_portal_extract_post_thumb()` untuk meng-upgrade otomatis URL fallback gambar `<img src>` berakhiran ukuran kecil (`< 500px`, mis. `-300x169.jpeg`) ke berkas asli atau `-scaled` lokal jika tersedia di `wp_upload_dir()['basedir']` (aman `realpath()`).
  - Mengizinkan Google Fonts (`https://fonts.googleapis.com` pada `style-src` dan `https://fonts.gstatic.com` pada `font-src`) **khusus** saat CSP mode `compat` (mis. Mode Adopsi dengan Elementor), sambil menjaga CSP mode `strict` tetap tanpa domain font eksternal.

---

## [3.3.2] — Canopus (`build 20261223-1`) · Drill-Down `#daftar-perkara` Statistik, LIPA 1 Multi-Bulan, Navbar Logo Tengah = Beranda Presisi 50% & Fix 5 Bug Kritis

### Diperbaiki & Ditambahkan
- **Drill-Down Interaktif `#daftar-perkara` pada Statistik Perkara (`pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`):**
  - Menambahkan panel `#daftar-perkara` terintegrasi di dalam `[pa_statistik_perkara]` lengkap dengan tooltip pratinjau hover (`.pa-st-hover-tip` berisi jumlah & 3 contoh perkara), drill-down klik/keyboard pada KPI, grafik batang/SVG, sel tabel bulanan, & jenis putusan, chip filter yang dapat dihapus, pencarian, filter klasifikasi, paginasi, serta deep-link URL (`?perkara_bucket=...`, `?perkara_q=...#daftar-perkara`) — 100% aman Strict CSP Trusted Types tanpa `.innerHTML` maupun `href="#"`.
  - Menghubungkan kartu KPI & CTA footer pada widget Statistik Beranda (Sirius 12-kolom & compact 5-kolom) serta `/wp-json/pa-portal/v1/case-lookup` langsung ke `#daftar-perkara`.
- **Parser LIPA 1 Multi-Bulan & Deduplikasi *Latest-Progress-Wins* (`pa-sipp-list-perkara.php`, `pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):**
  - Meningkatkan batas impor Daftar Perkara dari `300` menjadi `2.500` baris (maks. `5.000`), memperbaiki pemindaian banner tahun/periode hanya sebelum baris header agar nomor perkara carry-over tahun lalu tidak mencemari tahun laporan, dan memecah CSV datar multi-bulan menjadi rekap bulanan akurat.
  - Mengganti deduplikasi baris-pertama dengan skor progres terbaru (*Latest-Progress-Wins*) sehingga perkara yang diputus pada bulan berikutnya (mis. Januari → Februari) tercatat akurat, serta menambahkan sinkronisasi 2-arah LIPA 1 ke Daftar Perkara (`also_sync_perkara`) & opsi `prefer_imported_mode`.
- **Navbar `ma_centered` (Canopus): Logo Tengah = Tombol Beranda & Presisi Tengah 50% (`pa-ui-performance-a11y.php`):**
  - Menyembunyikan item menu `BERANDA` ganda di desktop `ma_centered` (Classic Shell `>= 922px` & Block Shell `>= 961px`) baik via CSS SSR maupun deteksi `.pa-ma-home-hidden`, sementara menu `Beranda` tetap tampil utuh pada drawer mobile dan gaya navbar lain (`classic` / `clean_flat`).
  - Menjadikan `.pa-nav-center-link` sebagai tombol `Beranda` eksplisit (`aria-label="Beranda — <Satker>"`, `data-pa-tip`, `aria-current="page"`, indikator garis emas `.is-home-active` saat di halaman utama) dan menambahkan `balanceMaCenteredWings()` untuk menyeimbangkan lebar sayap kiri-kanan agar logo berada tepat di tengah `50%` tanpa menambah wrapper `<div>`.
- **Perbaikan 5 Bug Kritis:**
  1. **Filter Direktori Putusan (`pa-official-feeds-and-data.php`):** Memperbaiki `pa_portal_render_dirput_widget()` agar tidak lagi memasukkan perkara berstatus `"Dalam Proses (Belum Putus)"` pada jalur fallback SIPP/LIPA 1 serta memprioritaskan label `Putus <tanggal>` aktual.
  2. **Hidrasi REST `[pa_sipp_list_perkara]` (`pa-sipp-list-perkara.php`):** Menggunakan `add_query_arg('limit', ...)` agar bebas error `404` tanda `?` ganda pada *Plain Permalinks*, menyesuaikan header kolom `'Majelis / Ket.'` & kolom tautan secara dinamis, serta menambahkan guard `!/\bbelum\b/i` agar perkara belum putus tidak mendapat badge hijau `.is-done`.
  3. **Kontras Menu Aktif Dark Mode `ma_centered` & `.current-menu-ancestor` (`pa-ui-performance-a11y.php`):** Memperbaiki warna menu aktif mode gelap `ma_centered` (`#E5C158` kontras tinggi + sticky Dark Mode), melengkapi `.current-menu-ancestor` / `.current-page-ancestor` pada `classic` & `ma_centered`, serta memanggil `_wp_menu_item_classes_by_context()` dan mencetak class `<li>` pada Block Shell.
  4. **Tombol Cari `🔍` Navbar & `/quick-search` (`pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`):** Mengikat `.pa-nav-ma-search-btn` langsung ke `openCmd()` (anti-gagal & bebas klik ganda), menambahkan pintasan `Statistik & Daftar Perkara` + pencarian nomor perkara LIPA 1 di `/wp-json/pa-portal/v1/quick-search`, serta menormalisasi/fallback URL dokumen relatif atau kosong.
  5. **CSP Nonce Redirect Survei Legacy (`pa-survey-updater.php`):** Menambahkan atribut `nonce` CSP dari `pa_starter_csp_nonce()` pada skrip pengalihan halaman `?page=pa-sv-update`.

---

## [3.3.1] — Canopus (`build 20261221-1`) · Privasi NIP/TTL Pegawai, Zoom Foto Profil Lightbox, Navbar Sirius Presisi Tengah & Audit 13 Bug

### Diperbaiki & Ditambahkan
- **Privasi Profil Pegawai & Konsistensi Coverflow (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):**
  - Merilis kontrol privasi kolom Profil Pegawai (`pegawai_hidden_fields`: NIP, Tempat & Tanggal Lahir, Pangkat/Golongan, TMT Jabatan, Pendidikan Terakhir, Kepatuhan LHKPN, Riwayat Pendidikan, Riwayat Jabatan) plus preset 1-klik *Sembunyikan Data Pribadi (NIP & TTL)* di **SINOVA Hub → Data Operasional → Profil Pegawai**. Data tetap utuh di database internal hasil sinkronisasi SIMTEPA namun tidak dicetak ke HTML publik maupun atribut `data-peg-detail`.
  - Memperbaiki `pa_sinova_render_pimpinan_coverflow()` agar menghormati `pegawai_visible_groups` serta label kustom `pegawai_ppnpn_label`.
- **Zoom Foto Profil Lebar di Modal (`pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`, `pa-content-studio.php`):**
  - Menjadikan avatar pada `<dialog id="pa-pegawai-dlg">` interaktif (`is-zoomable`, klik & keyboard `Enter`/`Space`) yang membuka `<dialog id="pa-kd-lightbox-dlg">` di `#top-layer` menggunakan foto resolusi penuh (`photo_full`), lengkap dengan guard `!lb.open` anti-`InvalidStateError`.
  - Memperbaiki delegasi lightbox Content Studio agar gambar di dalam `a[href]`, `dialog`, atau `button` tidak menampilkan kursor `zoom-in` palsu.
- **Navbar Preset Sirius Presisi Tengah (`pa-ui-performance-a11y.php`, `00-pa-sinova-config.php`):**
  - Menengahkan bar menu utama `clean_flat` (`justify-content: center`, `max-width: 1180px`, gap adaptif dense/ultra-dense) dan menambahkan sorotan aktif `.current-menu-ancestor` / `.current-page-ancestor` pada mode terang & gelap.
- **Audit & Perbaikan Bug Lanjutan (13 Bug Teratasi):**
  - Menambahkan `nonce` CSP Strict pada `<script>` Content Studio (`pa-content-studio.php`) dan HTML redirect fallback (`pa-security-hardening.php`).
  - Menyempurnakan deteksi HTTPS reverse-proxy/Cloudflare (`HTTP_X_FORWARDED_SSL`, `HTTP_CF_VISITOR`) di `pa_starter_is_https_request()` serta evaluasi `https://` pada audit CLI (`pa-sinova-hub.php`).
  - Menangani ejaan Inggris Joomla `uncategorised` dan `tak-berkategori` di `pa-joomla-migration-wizard.php` (`pa_sinova_joomla_is_uncategorized_only()`).
  - Memperbaiki pemisah query REST (`?` vs `&`) pada `Ctrl+K` quick-search dan pelacakan perkara SIPP (`pa-ui-performance-a11y.php`).
  - Menormalisasi path gambar relatif Joomla (`images/...` dan `//...`) di `pa_portal_extract_post_thumb()`.
  - Menghilangkan duplikasi DOM `<dialog id="pa-pegawai-dlg">` saat `[pa_pegawai_grid]` tampil bersama Coverflow.
  - Melengkapi daftar invalidasi cache `deleted_post_meta` (embed, Visual Builder, Elementor, `_thumbnail_id`).
  - Mengecualikan `/wp-json/*` dan slug login kustom dari prefetch `speculationrules`.
  - Menggabungkan filter pencarian teks + filter tahun di Explorer Zona Integritas menggunakan `dataset.qHide` & `dataset.yrHide`.
  - Memperbaiki regex inisial pegawai untuk gelar bertumpuk (`Dr. H.`, `Prof. Dr. H.`, `Dra. Hj.`).
  - Memperbarui pencocokan sidebar untuk custom link level-3, redirect `_pa_mm_mode`, dan halaman anak hierarkis (`pa-menu-manager.php`, `pa-ui-performance-a11y.php`).
- **Pembaruan Dokumentasi Migrasi Joomla → WordPress (`docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md`, `README.md`):**
  - Memisahkan Jalur A (Subdomain Staging cPanel) vs Jalur B (Lokal XAMPP/Laragon), memperingatkan bahaya global *Select PHP Version* (wajib isolasi per-subdomain), mengurutkan ulang *Mode Adopsi → Seeder → Wizard*, dan memperbaiki regex Redirect 301 ber-ID.

---

## [3.3.0] — Canopus (`build 20261216-1`) · Fix Scan Barcode MFA, Pure-PHP Sync Fallback, Panggilan Relaas/PBT 8-Bidang, Ikon Sub-Menu & Audit 8 Bug

### Diperbaiki & Ditambahkan
- **Perbaikan Kritis Scan Barcode QR MFA TOTP (`00-pa-sinova-config.php`, `pa-security-hardening.php`):**
  - Memperbaiki peta koordinat 15-bit format information (BCH + XOR mask `0x5412`) di `pa_sinova_totp_qr_svg()` sesuai spesifikasi **ISO/IEC 18004 Section 7.9** serta memperluas margin sunyi (*quiet zone*) dari 2 modul (`+4`) menjadi **4 modul standar (`+8`, `196×196`)** agar kode QR Authenticator langsung terbaca pemindai kamera Android/iOS & CoreImage.
  - Merapikan label issuer `otpauth://totp/` pada `pa_starter_totp_provisioning_uri()` hingga 20 karakter terbaca (termasuk spasi, mis. `PA Mimika`).
- **Fallback Parser HTML & RSS XML PHP Murni (`pa-official-feeds-and-data.php`):**
  - Menambahkan `pa_portal_extract_html_tables()` (stack tokenizer anti-nested-table & anti-backtracking) serta `pa_portal_parse_xml_feed_items_raw()` sebagai cadangan otomatis ketika server shared hosting cPanel tidak mengaktifkan ekstensi PHP `DOMDocument` atau `SimpleXML`.
  - Menghilangkan pesan error buntu `"Ekstensi PHP DOMDocument tidak aktif di server."` pada sinkronisasi Jadwal Sidang SIPP Web, Statistik Perkara SIPP Web, Profil & Struktur & Statistik SIMTEPA, Excel `.xls` HTML, RSS Pengumuman Resmi, dan Feed Media Sosial.
- **Upgrade Panggilan Ghaib → Dapat Dinamai Ulang "Panggilan Relaas" + 8 Kolom & Filter PBT (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menambahkan pengaturan **`ghaib_service_label`** (dapat diisi `Panggilan Ghaib`, `Panggilan Relaas`, atau label sesuai satker) yang otomatis menyelaraskan label tab admin, tombol pintasan, ticker, dan filter publik.
  - Menambahkan seluruh 8 kolom/bidang standar pada formulir Data Operasional & tabel publik `[pa_panggilan_ghaib]` / `[pa_panggilan_relaas]`: **Nomor Perkara**, **Jenis Relaas** (*Relaas Panggilan Ghoib* / *Relaas Pemberitahuan Putusan Ghoib*), **Status Pihak** (*Tergugat/Termohon/Turut Tergugat Ghoib/Tidak Diketahui Alamatnya*), **Jenis Perkara** (*Gugatan* / *Permohonan*), **Upload Relaas** (*Relaas Panggilan/Pemberitahuan Tergugat/Termohon Ghoib*), **Status Hukum** (*BHT* / *Kasasi* / *Banding* / *PK*), **Tanggal Relaas**, dan **Nomor Urut**.
  - Mendukung tampilan terpadu dengan filter pil *Panggilan Ghoib* vs *PBT Putusan* serta parameter split `[pa_panggilan_relaas jenis="panggilan"]` / `[pa_panggilan_relaas jenis="pbt"]`.
- **Ikon Sub-Menu Navbar Opsional Berarsitektur Nol-Bloat (`00-pa-sinova-config.php`, `pa-menu-manager.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menambahkan sakelar bebas pilih **`submenu_icons_enabled`** (default nonaktif `'0'`, dapat diaktifkan dari SINOVA Hub → Tampilan maupun Pengelola Menu).
  - Menyertakan **48 ikon SVG vektor ringan internal**, tebak otomatis kontekstual kata kunci pengadilan, pemilih ikon 48-katalog + unggah ikon kustom via Media Library (`<dialog id="pa-mm-icon-dlg">`), serta injeksi `#pa-nav-icons-map` JSON khusus ikon yang terpakai lewat Strict-CSP `createElementNS` (0 request eksternal).
- **Audit & Perbaikan Bug Tambahan (`pa-sinova-hub.php`, `pa-joomla-migration-wizard.php`, `pa-visual-builder.php`, `pa-menu-manager.php`, `pa-home-page-cache.php`, `pa-security-hardening.php`):**
  - Menolak link folder Google Drive pada pratinjau relaas, mendukung format `drive.google.com/uc?id=` & Google Docs/Sheets/Slides, dan menjaga `<dialog id="pa-ghaib-preview-dlg">` terbit 1 kali per halaman.
  - Membersihkan tag Joomla `{source attr}...{/source}`, `{gallery attr}...{/gallery}`, serta mengonversi `{pdf=url|label}` menjadi tautan HTML aman.
  - Menambahkan widget `pa_panggilan_relaas` di Visual Builder, mengizinkan `limit` YouTube mulai dari `1` video, membersihkan `?usp=sharing` pada blok PDF Drive, dan menjaga `<thead>` tabel saat baris pertama kosong.
  - Menyimpan & memulihkan `_pa_mm_mode`, `_pa_mm_url`, `_pa_mm_icon`, `_pa_mm_icon_url`, serta item `taxonomy` pada cadangan menu; menambalkan invalidasi cache HTML saat meta `_pa_mm_*` berubah; mencegah `unlink` PDF gagal akibat query string/`%20`; serta mencegah self-heal memuat berkas `admin/` saat konteks frontend.

---

## [3.2.9] — Canopus (`build 20261212-3`) · Tata Letak Adaptif Playlist YouTube & Polesan Kartu Pimpinan

### Diperbaiki & Ditingkatkan
- **Tata Letak Adaptif Kanal YouTube & Playlist Satker (`pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`):**
  - Menerapkan tata letak otomatis berdasarkan jumlah item dan lebar kolom blok (`narrow` / `@container`):
    - **1 Video (`is-single`):** Pemutar 16:9 otomatis mengisi penuh lebar kartu tanpa panel daftar playlist samping maupun bawah, serta batas minimal `$limit` diturunkan dari `2` ke `1`.
    - **2–3 Video (`is-bottom`):** Pemutar 16:9 penuh di bagian atas dengan daftar playlist grid horizontal (`auto-fit`) yang rapi di bawah pemutar.
    - **≥4 Video (`is-side` / `is-bottom`):** Pemutar + daftar tergulir di sisi kanan (`1.52fr : 0.98fr`) pada panel lebar (≥7 kolom), dan otomatis turun ke bawah jika diletakkan pada kolom sempit (`w <= 6` atau kontainer `<= 600px`).
  - Menghapus thumbnail kecil (`.pa-yt-ithumb`) pada daftar playlist dan Galeri Panduan Edukasi agar teks judul video tampil utuh dan lega, dengan penomoran `.pa-yt-num` bergaya kapsul + indikator panah aktif.
  - Memulihkan seluruh CSS `.pa-yt-item`, `.pa-yt-empty`, `.pa-yt-edu-stage`, dan mode gelap `html[data-pa-theme="dark"] .pa-yt-*` yang sempat terpotong pada rilis `v3.2.8`, serta meningkatkan poster default ke `maxresdefault.jpg` dengan fallback Strict-CSP ES5 ke `hqdefault.jpg`.
- **Polishing Kartu Pimpinan Tunggal & Penyejajaran Kolom (`pa-ui-performance-a11y.php`):**
  - Menambahkan mode `.pa-cf3d-section.is-single` ketika hanya tersedia 1 profil pimpinan (atau fallback pimpinan utama): kartu diposisikan secara proporsional tanpa ruang kosong melompong, gambar menggunakan latar radial lembut, dan tinggi panel sejajar otomatis dengan blok sebelahnya (`display: flex; flex-direction: column; height: 100%`).
  - Menaikkan tinggi trek mode kompak (`.pa-cf3d-section.is-compact .pa-cf3d-track`) menjadi `292px` agar garis tepi kartu tidak terpotong, mengizinkan jabatan terbungkus hingga 2 baris, dan mencegah duplikasi label jabatan bila nama & jabatan sama.

---

## [3.2.8] — Canopus (`build 20261212-2`) · Pengaturan Coverflow Pimpinan Editable, Audit Judul Blok & Perbaikan Gambar/Kontras RSS MA-Badilag

### Diperbaiki & Ditambahkan
- **Pengaturan & Judul Coverflow 3D Pimpinan + Audit Judul Seluruh Blok (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`, `pa-ui-performance-a11y.php`, `pa-sinova-hub.php`, `pa-official-feeds-and-data.php`):**
  - Menambahkan kontrol **Mode Tampilan Pimpinan**, **Maks. Kartu (3–25)**, **Judul Seksi Coverflow Pimpinan**, **Subjudul Coverflow Pimpinan**, dan **Label Kicker Kartu Sambutan** langsung di modal Ubah Blok **`Sambutan Pimpinan & Maklumat`** (`#pa-ed-sec-welcome`) maupun di **Pengaturan Identitas Satker** (`leader_coverflow_title`, `leader_coverflow_subtitle`), lengkap dengan badge indikator `+ Coverflow 3D` pada kartu Editor Grid agar admin langsung menemukan pengaturannya.
  - Mengaudit dan menambahkan parameter `title` / `subtitle` yang dapat diubah oleh masing-masing satker pada blok yang sebelumnya *hardcoded*: `[pa_sinova_zi_grid]` (*Zona Integritas*), `[pa_official_announcements]` (*Pengumuman 3 Kolom*), `[pa_statistik_pegawai]` (*Statistik Aparatur & Pegawai*), dan `[pa_sinova_welcome_section]`.
- **Perbaikan Unduhan Gambar RSS MA RI & Badilag (`pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`):**
  - Menaikkan batas waktu pengunduhan proxy WebP `pa_sinova_optimize_remote_official_image_url()` dari `8` detik menjadi `22` detik dan batas ukuran dari `6 MB` menjadi `10 MB` (dilengkapi guard dimensi piksel `getimagesizefromstring()` agar gambar PNG besar dari `kepaniteraan.mahkamahagung.go.id` beresolusi aman tetap terkonversi lokal ke WebP tanpa gagal muat di browser pengunjung).
  - Menurunkan jeda coba ulang gagal dari 6 jam menjadi 15 menit, menjaga kuota `maxItems` hanya terhitung untuk item ber-gambar, dan menjadwalkan refresh cron otomatis apabila item teratas RSS masih memakai URL eksternal mentah.
- **Desain Ulang Header RSS & Smart Cover Kontras Tinggi + Fallback Berlapis (`pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`):**
  - Membungkus foto utama RSS & daftar item dengan **Smart Cover berlapis** (`.pa-ann-spot-fb` + `.pa-ann-spot-img` + `referrerpolicy="no-referrer"` + deteksi `load`/`error` di `initPaImageFallbacks()` dan hidrasi AJAX `makeSmartCoverDom()`) sehingga jika server asal memblokir hotlink/lambat, kartu tetap langsung tampil utuh dan rapi.
  - Memperbarui desain header kartu pengumuman 3 kolom menjadi permukaan terang modern bertepi atas kode warna instansi (`is-satker` zamrud, `is-ma` biru MA, `is-badilag` emas Badilag, `is-pta` teal) dengan kunci spesifisitas `!important` pada judul & tautan sehingga tidak tenggelam hijau-di-atas-hijau oleh CSS tema WordPress, serta memberi jarak atas (`padding-top: 40px`) pada Smart Cover agar tidak tertimpa lencana `TERBARU`.

---

## [3.2.7] — Canopus (`build 20261212-1`) · Slider Inovasi (>4 Item), ResponsiveVoice Auto-Key, Form Picker & Anti-Blank MFA/Update

### Diperbaiki & Ditambahkan
- **Inovasi Layanan Unggulan: Batas 12–20 Item & Slider 1 Baris Otomatis (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menaikkan batas bawaan blok `blk_inovasi` dari `4` menjadi `12` (dan mendukung hingga `20` item di Editor Grid Beranda serta shortcode `[pa_inovasi_satker]`), disertai upgrade otomatis konfigurasi lama `count = 4` (tanpa pengaturan kustom eksplisit) agar inovasi ke-5 dst. langsung tampil di beranda.
  - Saat inovasi berjumlah `<= 4`, tampilan tetap grid 1 baris biasa; saat berjumlah `>= 5`, kartu otomatis berubah menjadi **slider/carousel horizontal 1 baris** (`scroll-snap-type: x mandatory`) dengan tombol panah kiri/kanan (`‹`/`›`), indikator halaman (dot), navigasi keyboard/sentuh, dan dukungan Dark Mode sehingga tidak menambah baris ke bawah.
- **Perbaikan Visibilitas Tombol Form Data Operasional & Picker Foto Ucapan (`admin/pa-sinova-hub-admin.php`):**
  - Menghapus `style="display:inline-flex"` inline pada `#pa-ghaib-attachment` dan `#pa-rec-img-picker` yang sebelumnya menimpa atribut HTML `[hidden]` (sehingga tombol *Pilih PDF / Cek Link / Pilih Gambar* sempat tampil nyasar pada kolom *Pengirim* milik *Ucapan & Belasungkawa* atau jenis data lain).
  - Menambahkan tombol **Pilih Gambar** (Media Library) pada kolom `rec_meta_1` (`#pa-rec-m1-img-picker`) khusus untuk **Ucapan & Belasungkawa** (*URL Foto / Poster*) serta **Slider Beranda** (*URL Gambar Slide*).
- **ResponsiveVoice API Key Auto-Extractor & Panduan Contoh (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):**
  - Menambahkan helper `pa_sinova_extract_responsivevoice_key()` yang mengekstrak kode kunci secara otomatis saat admin menempelkan kode key saja (`JPFQle2K`), URL penuh (`https://code.responsivevoice.org/responsivevoice.js?key=JPFQle2K`), maupun tag `<script>` lengkap (termasuk menolak URL/domain asing di luar `responsivevoice.org`), serta memperbarui placeholder dan tooltip `(i)` dengan contoh nyata.
- **Anti-Blank White Screen MFA & Pembaruan 1-Klik + Diagnostik `Headers Already Sent` (`pa-security-hardening.php`):**
  - Menambahkan `pa_starter_safe_redirect()` (mengirim redirect HTTP normal bila header belum terkirim, dan fallback halaman HTML `<meta http-equiv="refresh">` + tombol **Lanjutkan →** bila ada plugin/berkas pihak ketiga yang telanjur mencetak output ke browser) sehingga proses MFA maupun `admin-post.php?action=pa_sinova_quick_update` tidak pernah berhenti di layar putih kosong.
  - Memperkuat alur MFA TOTP: saat `headers_sent()` terjadi pada hook `wp_login`, layar verifikasi MFA tetap dirender langsung dengan penanda `pa_mfa_token` tersembunyi + sinkronisasi `wp_set_current_user(0)` sehingga tantangan TOTP tidak terlewati/hilang, dan menambahkan log event `headers-already-sent` (*nama file:baris*) di **SINOVA Hub → Keamanan & Login** untuk melacak plugin/berkas penyebab error *"Kuki diblok akibat kendala yang tak terduga"*.
  - Memperbaiki target redirect `admin_post_pa_sinova_quick_update` ke tab yang valid (`tab=compliance`) dengan penjaga output buffering (`ob_start()`).

---

## [3.2.6] — Canopus (`build 20261211-1`) · Kanal CCTV ACO Opsional (Click-to-Load), 5 Tema + Dark Mode SINOVA Hub & Hotfix Medsos/Block Theme/Inovasi

### Diperbaiki & Ditambahkan
- **Kanal CCTV ACO Badilag Opsional (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `pa-visual-builder.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan tipe blok beranda opsional `aco_cctv` (`[pa_aco_channel]` / widget Visual Builder) menggunakan pola **facade click-to-load** (tidak memuat `<iframe>` saat beranda dibuka, dilengkapi tombol *Muat Live CCTV ACO*, kontrol *Tutup Tayangan*, serta tautan cadangan *Buka di Tab Baru* bila server tujuan membatasi sematan), lengkap dengan sanitasi URL HTTPS, gambar sampul opsional, dan auto-whitelist CSP `frame-src`. Tidak dipasang ke tata letak bawaan maupun preset agar satker bebas menambahkan & mengatur posisinya sendiri di Editor Grid Beranda.
- **Opsi Navbar ke-3 `clean_flat` & Kolaborasi Tema Sirius (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`, `site/*`):** Menambahkan gaya bilah navigasi ke-3 (`clean_flat`: masthead putih + bar menu putih bergaris batas halus `#d8e2dd`, tautan rata kiri `justify-content: flex-start`, *hover* tint hijau lembut `#f0f7f4` tanpa kapsul 3D, serta otomatis gelap saat Dark Mode) dan memasangkannya langsung ke paket tampilan **Opsi D · Sirius** agar tampil bersih dan berbeda tegas dari **Canopus** (`ma_centered`).
- **Pemilih Mode Terang/Gelap & 5 Tema Modern SINOVA Hub (`admin/pa-sinova-hub-admin.php`):** Menambahkan kontrol tampilan bersandingan di pojok kanan atas panel admin (toggle **Terang / Gelap** dan pilihan **5 tema modern**: *Alabaster Slate*, *Warm Paper & Stone*, *Nordic Ink*, *Monochrome Minimal*, *Midnight Obsidian*, serta *Zamrud PA Klasik*) yang tersimpan per browser admin tanpa mengubah tampilan publik.
- **Hotfix Thumbnail YouTube di Sorotan Media Sosial (`pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`):** Memperbaiki `pa_portal_parse_social_feed_payload()` agar memprioritaskan `<media:thumbnail>` sebelum `<media:content>` dan menolak URL Flash `/v/VIDEO_ID` (`application/x-shockwave-flash`), sekaligus memperbaiki URL lama yang terlanjur masuk cache pada `[pa_social_feed]` dan menambahkan penangan gambar gagal muat bebas inline-event (aman untuk CSP `strict`).
- **Hotfix Spasi Kosong di Bawah Menu Utama Block Theme (`pa-ui-performance-a11y.php`):** Menghilangkan pembungkus kosong judul laman, spacer awal konten, dan margin atas `.wp-site-blocks > main` pada beranda WordPress Block Theme (`body.home.pa-sinova-block-shell`) maupun breadcrumb/spacer awal pada tema klasik.
- **Media Picker & Fallback Ikon Inovasi Layanan (`admin/pa-sinova-hub-admin.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`):** Menambahkan tombol **Pilih Gambar** (WordPress Media Library) pada formulir data *Inovasi Layanan* dan *Video*, serta fallback otomatis ke ikon bintang standar bila URL gambar ikon gagal dimuat di browser.
- **Lazy-Loader `[pa_youtube_playlist]` (`00-pa-sinova-config.php`):** Menambahkan entri `pa_youtube_playlist` dan `pa_aco_channel` pada peta pemuatan aman `pa_sinova_safe_shortcode()`.

---

## [3.2.5] — Canopus (`build 20261209-4`) · Mega Menu Split-Pane, Frontend Publik Bersih + Dummy Edukasi Netral & Cek Web Juru

### Diperbaiki & Ditambahkan
- **Mega Menu Split-Pane Desktop (`pa-ui-performance-a11y.php`):** Mengganti ekspansi akordeon di dalam grid mega menu saat memiliki banyak sub-menu bertingkat (Level 3–4, misalnya Kepaniteraan / Prosedur Berperkara) menjadi tata letak **Master-Detail Split-Pane**: kolom kiri menampilkan grid 2 kolom seragam dengan tinggi tetap agar tidak memanjang ke bawah dan tidak menyisakan ruang kosong antar baris, sedangkan kolom kanan menampilkan pill switcher & rincian sub-menu saat disorot/diklik (pada layar `< 960px` tetap memakai akordeon ringkas).
- **Frontend Publik Bersih Bebas Petunjuk Admin & Dummy Edukasi Netral (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `assets/*.svg`):**
  - Menambahkan helper `pa_sinova_frontend_admin_tip()` agar petunjuk konfigurasi backend hanya tampil sebagai ikon `(i)` saat Administrator login & menyorot/fokus elemen (0 byte bagi pengunjung publik).
  - Saat `[pa_youtube_playlist]` belum dihubungkan ke Channel/Video YouTube, blok beralih menampilkan **Galeri Panduan Edukasi Layanan Peradilan** (5 infografis SVG lokal bawaan yang dapat dipilih interaktif) dan membenahi atribut aksesibilitas daftar tombol playlist.
  - Saat `Inovasi Layanan` belum diisi, menampilkan 4 kartu layanan standar peradilan yang netral (`PTSP Terpadu`, `e-Court`, `Prodeo & Posbakum`, `Layanan Ramah Kelompok Rentan`); membersihkan teks instruksi backend pada `[pa_direktori_putusan]`, `Statistik Perkara`, `[pa_wilayah_yurisdiksi]`, `[pa_struktur_organisasi]`, `Pojok Edukasi`, serta 3 berkas SVG bawaan; dan menyembunyikan blok `iframe_embed`/`image_banner`/`photo_slider` yang masih kosong dari publik.
- **Tautan Alat Bantu Pemeriksaan Website (`README.md`, `site/index.html`, `site/demo.html`, `site/llms.txt`):** Menambahkan tautan langsung ke **https://website.juru.ai.id/** pada repositori GitHub dan halaman Demo agar admin maupun evaluator dapat memeriksa kelayakan halaman website dengan cepat.

---

## [3.2.4] — Canopus (`build 20261209-3`) · Penguatan Alur Migrasi WordPress Eksisting, Elementor, Menu Tema Lama & Mode Adopsi

### Diperbaiki & Ditambahkan
- **Deteksi Otomatis Mode Adopsi Idempoten (`00-pa-sinova-config.php`, `pa-sinova-starter.php`, `pa-security-hardening.php`):** `pa_sinova_maybe_auto_enable_adoption()` kini berjalan via `admin_init` (pemasangan MU-Plugin) maupun hook aktivasi plugin standar, dilindungi flag `pa_sinova_adoption_autochecked` sehingga hanya sekali dan tidak menimpa pilihan manual admin. Situs lama (konten eksisting atau Elementor/Divi/WPBakery/Beaver/Bricks) otomatis memakai `preserve_existing_design = '1'` + `csp_mode = 'compat'` dengan banner panduan migrasi.
- **`rebuild_6menu` & `mm_reset_default` Tidak Lagi Merusak Beranda (`admin/pa-sinova-hub-admin.php`, `pa-menu-manager.php`, `00-pa-sinova-config.php`):** `pa_sinova_run_starter_seeder()` mendapat parameter `$menuOnly` sehingga penataan ulang menu tidak menyentuh `show_on_front`, `page_on_front`, `page_for_posts`, maupun isi Beranda. Menu aktif beserta lokasi temanya otomatis dicadangkan ke `pa_sinova_menu_backup_v1` sebelum ditata ulang, dengan dialog konfirmasi yang diperjelas.
- **Deteksi Lokasi Menu Tema Lama (`pa-menu-manager.php`, `00-pa-sinova-config.php`):** Kandidat lokasi diperluas (`primary-menu`, `menu-1`, `top`, `header`, `main`, `navigation`, dst.) dengan fallback ke lokasi aktif non-footer/non-sosial; menu footer/sosial tidak ikut tertimpa, dan lokasi dipulihkan saat cadangan menu dikembalikan.
- **Cadangan & Pemulihan Beranda Lama (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`):** `pa_sinova_activate_dynamic_beranda()` mencadangkan `post_content`, template, meta builder, serta `show_on_front`/`page_on_front`; tersedia `pa_sinova_restore_previous_beranda()` dan tombol **↺ Pulihkan Beranda Lama**, plus peringatan bila masih ada halaman dalam yang memakai Elementor.
- **Diagnostik CSP & Plugin Pihak Ketiga (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`, `pa-content-studio.php`):** `pa_sinova_third_party_migration_diagnostics()` merekomendasikan CSP `compat` selama masa transisi (tanpa melemahkan default `strict` pada instalasi baru), dan Content Studio tidak lagi memodifikasi DOM/CSS saat Mode Adopsi aktif atau pada halaman Elementor/Divi/Beaver.
- **Pemindai Tautan & Tab Setup & Migrasi (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`):** Penomoran bagian `1–4` dirapikan, batas 300 laman/pos dihapus (query ringan + kolom pencarian), dan `pa_sinova_extract_elementor_links_html()` memindai widget Elementor bersarang (`icon_list`, `image_box`, `call_to_action`, `accordion`/`tabs`, `button`, `text-editor`) tanpa duplikasi.
- **Lingkungan Pengembangan Docker Portabel:** Menambahkan `docker-compose.yml`, `Makefile` (`make up`, `make setup`, `make lint`, `make test`, `make build-zip`), `.env.example`, dan `docker/` agar lingkungan uji identik di berbagai perangkat (tidak ikut dalam `pa-sinova-starter.zip`). Pengujian baru: `tests/MigrationAdoptionTest.php`.

---

## [3.2.3] — Canopus (`build 20261209-2`) · Hotfix Tab Pengaturan, Opsi PTA/Panggilan Ghaib, Upload Cepat & Pemulihan Custom Satker

### Diperbaiki & Ditambahkan
- **Hotfix Tab Identitas Satker & Footer Tidak Bisa Diklik (`admin/pa-sinova-hub-admin.php`, `00-pa-sinova-config.php`):** Memperbaiki fatal `TypeError` pada pemanggilan `pa_sinova_timezone_info($cfg)` di Tab 3 (*Integrasi & Medsos*) saat Feed Media Sosial memiliki konten aktif yang sebelumnya memotong HTML sebelum skrip pemindah tab dieksekusi, sekaligus memperkuat `pa_sinova_timezone_info()` agar menerima `string|array|null` secara defensif.
- **Opsi Hide/Remove Panggilan Ghaib (Mode PTA) & Toggle Pengumuman PTA (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `pa-sinova-hub.php`, `pa-security-hardening.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan pengaturan `enable_panggilan_ghaib` (menyembunyikan otomatis menu navigasi publik, pintasan layanan, tab/panel pengumuman, tautan jadwal/ticker, menu Kepaniteraan admin, pencarian cepat, serta menyesuaikan kriteria kepatuhan `B2.4` untuk PTA, plus opsi hapus permanen item menu) dan pengaturan `enable_pta_announcements` untuk menampilkan/menghilangkan Pengumuman PTA Wilayah tanpa menghapus URL RSS-nya.
- **Perbaikan Upload Logo & Favicon + Unggah Cepat + Tombol Pilih Poster Popup (`admin/pa-sinova-hub-admin.php`):** Memperbaiki `paOpenMediaPicker` agar me-reuse frame `wp.media`, menyetel `library: { type: 'image' }`, dan membatasi filter Plupload ke berkas gambar agar dialog Windows Explorer tidak hang pada `All Files`; menambahkan tombol **Unggah Cepat** native (`async-upload.php`) untuk Logo & Favicon serta tombol **Pilih Poster** pada Popup Pengumuman Beranda.
- **Pemulihan Potret `Opsi E · Custom Satker` & Opsi Gaya Statistik Perkara (`admin/pa-sinova-hub-admin.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `00-pa-sinova-config.php`):** Memperbaiki kartu **Opsi E · Custom Satker** agar mendeteksi perbedaan terhadap potret tersimpan dan tetap memunculkan tombol **↺ Pulihkan Potret** meski berstatus `custom` (+ konfirmasi sebelum menimpa potret), serta menambahkan opsi **`stats_style`** (*Otomatis*, *Kartu Ringkas Klasik v3.1*, atau *Grafik Batang & Garis Lebar v3.2*) pada blok Statistik Perkara.

---

## [3.2.2] — Canopus (`build 20261209-1`) · Penguatan Keamanan, Integritas & Live Demo 5 Tampilan

### Keamanan & Integritas (Prioritas Tinggi)
- **Visual Builder Anti-XSS, Sanitasi Server & Akses RBAC (`pa-visual-builder.php`):** Menambahkan `pa_kd_builder_sanitize_blocks()` untuk memvalidasi tipe blok, tag heading, URL aman, atribut gaya, dan menyaring HTML lewat `wp_kses_post()` sebelum disimpan; membatasi HTML mentah hanya pada kapabilitas `unfiltered_html` (tidak lagi otomatis lewat `manage_options`); memvalidasi tipe konten (`post`/`page`); mengubah kapabilitas menu builder menjadi `read` agar peran Kepaniteraan/Kesekretariatan tetap dapat mengedit laman yang diizinkan; serta mengisolasi pratinjau blok admin agar skrip tersimpan tidak dieksekusi di dashboard.
- **Strict CSP Anti-Nonce-Reuse & Cache Poisoning Guard (`pa-home-page-cache.php`):** Menonaktifkan `ETag`/`304 Not Modified` serta memaksa `Cache-Control: private, no-store, no-cache, must-revalidate` saat mode Strict CSP aktif agar browser tidak memakai ulang nonce kedaluwarsa; memvalidasi kecocokan `HTTP_HOST` & skema HTTPS (termasuk header proxy Cloudflare/SSL) terhadap `home_url('/')`; menolak URI cacat, halaman ber-password (`post_password_required()`), serta halaman yang mengandung formulir kata sandi atau token nonce (`post-password-form`, `name="_wpnonce"`, `wpApiSettings`).
- **Verifikasi Ed25519 Fail-Closed (`pa-security-hardening.php`, `pa-sinova-starter.php`):** Menjadikan `pa_sinova_verify_manifest_signature()`, `admin_init` self-heal, dan integrasi `pre_set_site_transient_update_plugins` bersikap **fail-closed** bila kunci publik/tanda tangan tidak valid atau versi manifes tidak identik, serta mewajibkan entri SHA-256 eksplisit pada `files_sha256` kecuali `PA_SINOVA_ALLOW_UNSIGNED_UPDATE === true`.
- **HMAC REST API 300s Replay Lock, Allowlist Slug & Full PDF Scan (`pa-sinova-hub.php`, `00-pa-sinova-config.php`):** Menaikkan masa kunci nonce replay REST dari `180s` ke `300s` (+ penguncian atomik `wp_cache_add` bila object cache aktif), menambahkan rate-limit & audit log kegagalan HMAC, memvalidasi slug terhadap katalog resmi `pa_sinova_module_catalog()`, memindai **seluruh byte berkas PDF** (bukan hanya 8 KB awal) terhadap sisipan `<?php`/`<script`, memvalidasi MIME via `finfo`, serta menambah entropi acak anti-tabrakan pada nama berkas PDF.
- **FIM Tahan Manipulasi, MFA Hardening, Layer 2 WAF & TLS (`00-pa-sinova-config.php`, `pa-security-hardening.php`, `pa-content-studio.php`, `pa-sipp-list-perkara.php`, `admin/pa-sinova-hub-admin.php`):** Menghapus reset diam-diam baseline FIM pada boot `init` dan memperluas cakupan hash ke `pa-sinova-starter.php` serta skrip baru di `mu-plugins/`; menambahkan rate-limit verifikasi MFA, verifikasi kata sandi saat menonaktifkan MFA, serta tombol **Reset MFA** khusus Administrator di profil pengguna WP; menyempurnakan Layer 2 Content Guard agar REST/Gutenberg menerima `WP_Error` bersih & host dokumen resmi diizinkan; mewajibkan `unfiltered_html` ketat di Content Studio; mengaktifkan `sslverify => true` pada `pa-sipp-list-perkara.php`; serta menambahkan garam kriptografis pada `ip_hash` log dan 5 `flyer-*.svg` pada endpoint aset.

---

## [3.2.1] — Canopus (`build 20261208-9`) · Hotfix Kritis Explorer 500, Strict CSP & Keamanan MFA/WAF

### Diperbaiki (Kritis & Tinggi)
- **Hotfix HTTP 500 Halaman Dokumen Explorer (`pa-sinova-hub.php`):** Mendefinisikan `pa_sinova_build_preview_url()` sehingga seluruh 13 modul Folder Explorer (`dipa`, `aset`, `pbj`, `lkjip`, `iku`, `pk`, `rkt`, `rencana-aksi`, `renstra`, `lhkpn`, `lhkasn`, `mou`, `zona-integritas`) dapat dirender normal lengkap dengan tombol Pratinjau PDF/Drive, mendukung periode non-standar hasil migrasi, mengoreksi pergeseran tanggal `+7 jam`, mengaktifkan filter tahun awal & tautan tab `#area-1..6` pada Zona Integritas, serta menghitung kepatuhan mode SIMTEPA, SIPP Web statistik, & dokumen Hub Zona Integritas.
- **Strict CSP Trusted Types, Timeout SIPP & Dark Mode (`pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `pa-sipp-list-perkara.php`):** Menghapus seluruh `.innerHTML` pada `[pa_statistik_perkara]` menjadi SVG DOM murni; menambahkan pengalihan aman pada `pa_portal_ssrf_safe_post()`, batas total 20 detik + penyegaran 2 bulan terakhir pada `pa_portal_sync_sipp_web_statistik()`, proteksi 1-jam pengecekan cron, nonce CSP pada `[pa_panggilan_ghaib]`, serta memperbaiki kontras Dark Mode pada statistik pegawai, kartu `.is-slate`, `clean_feed`, `#pa-promo-popup`, hover tabel SIPP, `#pa-a11y-dock`, dan penyimpanan tutup ESC popup.
- **Penguatan Kritis MFA, Anti-Brute-Force & WAF (`pa-security-hardening.php`, `pa-content-studio.php`):** Memblokir pengiriman cookie & langsung menghancurkan token sesi prematur melalui `send_auth_cookies` + `WP_Session_Tokens::destroy()` untuk akun ber-TOTP MFA; mencabut handler sandi prioritas 20 saat CAPTCHA/Turnstile/lockout gagal + mengikat token CAPTCHA matematika ke IP & pemakaian tunggal; menghapus `<`/`>` dan `expression`/`@import` pada `pa_sinova_cs_sanitize_css()`; meredaksi rahasia di `satker-options-snapshot.json`; mengamankan pengalihan `/?pa_mfa=1` ke beranda; serta memvalidasi path URI WAF terhadap `/wp-admin/` asli.
- **Seeder, RBAC, Preset & Pemeliharaan Data Edit (`00-pa-sinova-config.php`, `admin/pa-sinova-hub-admin.php`):** Menghilangkan duplikasi menu `/zona-integritas/` dan tabrakan kode `W3.1`/`B1.1`, menambahkan `zona-integritas` ke peran Kepaniteraan & Kesekretariatan, mendaftarkan `docs_display_style` + `schedule_style`/`fit_mode` + `yt_limit` + origin `statistik_iframe_url`, memulihkan unduhan backup Joomla di mode plugin, dan menggabungkan (`array_merge`) `meta_json` lama saat mengedit entri data operasional.

---

## [3.2.0] — Canopus (`build 20261208-8`) · Paket Sirius, Statistik SIPP Web, Folder Explorer ZI & Sync SIMTEPA Struktur/Statistik

### Ditambahkan & Disempurnakan
- **Perbaikan Pergeseran Layout Tema Blok & Batas Kolom Pegawai (`pa-ui-performance-a11y.php`):** Membatasi `.pa-inner-layout` halaman dalam pada Tema Blok agar tetap terpusat sempurna (`max-width: 1200px; margin-inline: auto`) sehingga sidebar kiri dan konten tidak bergeser ke tepi; serta membatasi `.pa-pegawai-grid` maksimal 3 kolom (lebar penuh) dan 2 kolom (bersama sidebar) agar tidak melebar menjadi 5 kolom rapat.
- **Statistik Perkara 4-Sumber & Visualisasi Keadaan/Perkembangan Perkara (`pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan scraper harian aman SIPP Web (`/statistik_perkara`), opsi pemilihan sumber (**Otomatis**, **Live SIPP Web**, **Excel LIPA 1/Manual**, **Iframe HTTPS**), ekstraksi & kolom templat `E-Court`, filter `Tahun` & `S.d. Bulan`, panel *Keadaan Perkara s.d. Bulan* (5 metrik + bilah rasio horizontal), dan grafik SVG murni *Perkembangan Perkara per Bulan* (batang berkelompok + garis `Sisa Perkara`) tanpa library JS berat.
- **Paket Tampilan ke-5 `Sirius`, Gaya Layanan `Clean Civic`, Feed Sidang & Header Putih Adaptif Dark Mode (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`):** Menambahkan gaya layanan `clean_civic` (ikon SVG dwitona zamrud-emas ringan + lencana EAC & SIWAS), mode jadwal `clean_feed` (lencana tanggal `08 DES`, pill ruang/jenis perkara, auto-gulir & tombol Jeda/Lanjut), serta opsi `header_top_style = white_auto_dark` (putih bersih di Mode Terang, otomatis kembali hijau zamrud saat Dark Mode aktif).
- **Folder Explorer Dokumen Laporan & Zona Integritas (`pa-sinova-hub.php`):** Menambahkan tata letak explorer ringkas berikon folder kuning (`[pa_sinova_docs]`) dengan pencarian cepat serta tab **Area I – Area VI** (`Pemenuhan` & `Reform`) pada halaman `/zona-integritas/`, sambil tetap mempertahankan kartu 6 area di Beranda dan menghapus tautan kosong.
- **Sinkronisasi SIMTEPA Struktur Organisasi & Statistik Pegawai + Atomic Snapshot Guard (`pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan parser DOM aman & shortcode `[pa_struktur_organisasi mode="simtepa"]` (bagan interaktif berlevel dengan zoom & cetak), `[pa_statistik_pegawai]` (grafik SVG demografi golongan/pendidikan/jabatan dengan fallback pegawai lokal), pencerminan foto pegawai ke WebP lokal, penjaga salah tempel URL SIMTEPA, serta *Atomic Snapshot Guard* agar data lokal & cache foto tetap aman apabila server pusat gangguan.

---

## [3.1.8] — Canopus (`build 20261208-7`) · Auto-Sync Feed Medsos & Penyederhanaan Panel Pengaturan

### Ditambahkan & Diperbaiki
- **Auto-Sync Feed Media Sosial RSS/JSON (`pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan pembantu `pa_portal_normalize_social_feed_url()` agar domain polos otomatis berawalan `https://`; memperbarui header `Accept` RSS/Atom/XML/JSON (`application/rss+xml`) serta pelaporan jelas jika feed terbaca tanpa gambar; memicu aktivasi perdana, sinkronisasi otomatis, penjadwalan WP-Cron cerdas, dan pembersihan cache HTML Beranda setiap kali admin menyimpan pengaturan maupun menekan `↻ Segarkan`; serta menambahkan fallback penarikan awal aman (berpenjaga transient) di shortcode `[pa_social_feed]` saat cache masih kosong.
- **Penyederhanaan Antarmuka Pengaturan SINOVA Hub (`admin/pa-sinova-hub-admin.php`):** Merapikan **Pengaturan Satker** menjadi 4 tab bernomor runtut (`1. Identitas & Pimpinan` hingga `4. Footer & Hak Cipta`) dengan memori sub-tab per sesi, membuang tombol ganda & tombol aksi minor yang ramai lewat gaya ringkas `.pa-btn-lite`, menyisakan 1 tombol simpan utama (**Simpan Pengaturan**), menambahkan atribut `novalidate` agar validasi URL di tab tersembunyi tidak menggagalkan penyimpanan, melengkapi input tersembunyi `home_show_ticker`, dan memusatkan seluruh teks deskripsi/petunjuk ke tombol ikon info `(i)` saat disorot atau diklik.

---

## [3.1.7] — Canopus (`build 20261208-6`) · Kelompok Fungsional/Pelaksana, Label Outsourcing, Perbaikan SIMTEPA & Impor `cetak_form.xls`

### Ditambahkan & Disempurnakan
- **Kelompok Fungsional, Pelaksana, Label `PPNPN` → `Outsourcing` & Kontrol Tampil/Sembunyikan (`00-pa-sinova-config.php`, `pa-official-feeds-and-data.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan kelompok `Fungsional` dan `Pelaksana` beserta klasifikasi cerdas dari URL maupun jabatan SIMTEPA; menyediakan pengaturan label kustom PPNPN (mis. `Outsourcing` / `Tenaga Pendukung`) serta centang tampil/sembunyikan per kelompok dan opsi otomatis sembunyikan tab kosong di **SINOVA Hub → Data Operasional → Pejabat & Pegawai** (berlaku pula di Bagan Struktur Organisasi).
- **Perbaikan Koneksi & Sinkronisasi Multi-Endpoint SIMTEPA (`pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan fallback CA bundle sistem (`sslverify` tetap `true`) untuk server WordPress yang CA-nya belum mengenal DigiCert G5 `*.mahkamahagung.go.id`, percobaan ulang saat timeout sementara, perlindungan data parsial agar tidak menghapus pegawai lama saat sebagian tautan gangguan, sinkronisasi kotak multi-URL SIMTEPA tanpa nilai `simtepa_url` tersembunyi yang tertinggal, serta tombol **✨ Lengkapi 6 Tautan SIMTEPA (Ketua s.d. Pelaksana)**.
- **Dukungan Penuh Ekspor Resmi SIPP `cetak_form.xls` Daftar Perkara (`pa-sipp-list-perkara.php`, `pa-official-feeds-and-data.php`, `admin/pa-sinova-hub-admin.php`):** Mendukung berkas 9 kolom `cetak_form.xls` hingga **12 MB** (6.800+ baris perkara multi-tahun), mengurai `Tanggal Register`, mengurutkan perkara terbaru dari tanggal & nomor perkara tertinggi, memisahkan `<br />` pada `Para Pihak` tanpa teks menempel, menggabungkan `Tahapan`–`Status Perkara` dengan rapi, menolak teks polos `detil` menjadi URL rusak, serta menyamarkan nama perseorangan para pihak menjadi inisial secara baku demi privasi sesuai SK KMA 2-144/2022.

---

## [3.1.6] — Canopus (`build 20261208-5`) · Editor Tulisan & Foto Slide Hero, Daftar Perkara LIPA 1 & Perbaikan Sidebar Laman/Berita

### Ditambahkan & Disempurnakan
- **Editor Tulisan & Foto Latar Slide Hero (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):** Admin kini dapat menyunting tulisan (eyebrow, judul, deskripsi, tombol CTA, tautan internal/eksternal) serta memilih atau mereset foto latar belakang per slide pada Slider Utama Hero baik melalui **Identitas Satker → 🎨 Tampilan & Hero** maupun dialog **Edit Hero** di **Tampilan Beranda**. Slide dengan foto kosong otomatis mewarisi Foto Gedung Utama agar tata letak tetap serasi.
- **Impor Daftar Perkara Format LIPA 1 CSV/Excel (`pa-sipp-list-perkara.php`, `admin/pa-sinova-hub-admin.php`):** Menambahkan panel **Kepaniteraan → Daftar Perkara (LIPA 1)** yang membaca berkas `.xls` Cetak Excel LIPA 1 dari SIPP maupun templat `.xlsx`/`.csv`, mendukung mode sumber hibrida (*Otomatis: Live SIPP + LIPA 1*, *Utamakan Impor LIPA 1*, *Hanya Live SIPP*), opsi sinkronisasi ganda 1-kali unggah ke **Statistik Perkara**, unduhan 3 templat siap pakai, dan penyajian kolom informasi majelis/lama proses tanpa membocorkan data pribadi para pihak.

### Diperbaiki
- **Opsi & Tata Letak Sidebar Laman / Post Berita (`00-pa-sinova-config.php`, `pa-ui-performance-a11y.php`, `admin/pa-sinova-hub-admin.php`):** Memperjelas kontrol **Aktif / Nonaktif** sidebar post berita dan laman di **Tampilan & Hero** (serta Meta Box per artikel/laman), mengatasi penyempitan lebar wadah tunggal tema Astra (`--wp--custom--ast-content-width-size: 750px`), menghilangkan terpotongnya kartu *Pintasan Layanan Utama* akibat `max-height` flex sidebar, memperbaiki 5 tautan relatif sidebar menjadi pemetaan halaman resmi (`pa_sinova_resolve_page_url()`), dan menyembunyikan kartu mini YouTube bila daftar video kosong.

---

## [3.1.5] — Canopus (`build 20261208-4`) · CSP `connect-src` SIMTEPA, Diagnosa SSL Pusat & Impor SIMTEPA CSV/Excel/JSON

### Ditambahkan & Disempurnakan
- **Directive CSP `connect-src` untuk SIMTEPA (`00-pa-sinova-config.php`):** Menambahkan `https://simtepa.mahkamahagung.go.id` pada `connect-src` di `pa_starter_security_headers_map()` untuk mendukung skrip `fetch()` kustom yang mengakses endpoint JSON SIMTEPA.
- **Diagnosa Ramah Kendala SSL Pusat (`pa-official-feeds-and-data.php` & `admin/pa-sinova-hub-admin.php`):** Mendeteksi galat `cURL error 60` / sertifikat SSL kedaluwarsa saat sinkronisasi SIMTEPA tanpa melonggarkan verifikasi TLS, dengan status `ssl_error` dan informasi jelas bagi admin satker bahwa data pegawai tersimpan tetap aman.
- **Peningkatan Impor Cepat SIMTEPA CSV / Excel / JSON (`pa-official-feeds-and-data.php` & `admin/pa-sinova-hub-admin.php`):** Menambahkan `pa_portal_parse_simtepa_spreadsheet()` serta `pa_portal_build_simtepa_template_xlsx()` (`pa_sinova_export=tpl_simtepa_xlsx`); panel impor kini menerima unggah berkas `.csv`, `.xlsx`, `.xls`, maupun `.json` (hingga 5 MB), tempel teks JSON SIMTEPA langsung (`simtepa_json_paste`), serta unduhan template `.csv` dan `.xlsx`.

---

## [3.1.4] — Canopus (`build 20261208-3`) · Normalisasi Skema HTTPS Cache WebP & Aset pada Konteks CLI/Cron

### Diperbaiki
- **Normalisasi Skema URL `https://` (`pa-ui-performance-a11y.php`):** Menambahkan pembantu `pa_sinova_preferred_url_scheme()` berbasis `home_url('/')` untuk memastikan URL aset CSS/JS dan gambar WebP lokal maupun salinan thumbnail feed resmi di `wp-content/cache/pa-img/` selalu mengikuti skema situs (`https://`) termasuk saat `pa_portal_refresh_official_feeds()` dijalankan lewat WP-CLI maupun WP-Cron.

---

## [3.1.3] — Canopus (`build 20261208-2`) · Optimasi Kecepatan Halaman Publik & Proteksi Crawler

### Ditingkatkan & Dioptimalkan
- **Pemisahan & Lazy-Load Kode Khusus Admin (`00-pa-sinova-config.php`, `pa-sinova-starter.php`, `pa-sinova-hub.php`, `admin/pa-sinova-hub-admin.php`):** Antarmuka panel admin SINOVA Hub (`admin/pa-sinova-hub-admin.php`) serta modul khusus admin (`pa-menu-manager.php`, `pa-survey-updater.php`, `pa-joomla-migration-wizard.php`) tidak lagi dimuat pada permintaan halaman publik pengunjung (~969 KB kode PHP dilewati, disertai dukungan penuh self-heal dan Baseline SHA-256).
- **Proxy & Konversi WebP Lokal Gambar Feed Resmi (`pa-ui-performance-a11y.php`, `pa-official-feeds-and-data.php`):** Thumbnail pengumuman eksternal dari domain resmi (`mahkamahagung.go.id`, `badilag.net`, `go.id`) otomatis diunduh secara aman saat pembaruan cron latar dan disimpan sebagai WebP lokal berukuran ringan (`wp-content/cache/pa-img/ext-*.webp`, lebar maks 640 px) untuk memangkas ukuran muatan hingga beberapa megabita.
- **Pemuatan Malas Ikon ACO & Prefetch Cerdas (`pa-ui-performance-a11y.php`):** Menambahkan atribut `loading="lazy"` pada ikon melayang ACO serta menonaktifkan `speculationrules` bagi admin yang sedang masuk (mode `conservative` untuk publik) agar tidak memicu lonjakan CPU pada hosting bersama.
- **Perluasan Proteksi Anti-Bot (`00-pa-sinova-config.php`, `pa-security-hardening.php`):** Menambahkan perlindungan terhadap crawler agresif (`Baiduspider`, `SERankingBacklinksBot`, `SpiceHarvester`, `ElevenlabsCrawler`) pada `robots.txt` dan templat aturan `.htaccess`.

---

## [3.1.2] — Canopus (`build 20261208-1`) · Impor Excel Jadwal & LIPA 1, Jam PTSP, Warna/Transparansi Slider & Perbaikan Tata Letak

### Ditambahkan
- **Impor Excel Jadwal Sidang (`SINOVA Hub → Data Operasional → Jadwal Sidang`):** Mendukung unggah `.xlsx`, `.xls`, maupun `.csv` dengan pemetaan kolom fleksibel (`Tanggal`, `Jam`, `Nomor Perkara`, `Agenda Sidang`, `Ruang`), pilihan mode simpan (*perbarui tanggal yang sama*, *tambahkan saja*, atau *ganti seluruh jadwal*), serta unduhan template `.xlsx` siap pakai.
- **Impor Excel Laporan Keadaan Perkara (LIPA 1) & Rekap Statistik (`SINOVA Hub → Data Operasional → Statistik Perkara`):** Membaca langsung ekspor `Cetak Excel` LIPA 1 SIPP (`.xls`) maupun rekap bulanan `.xlsx`/`.csv`, menghitung otomatis `Sisa Lalu`, `Diterima`, `Beban`, `Diputus` (berdasarkan tanggal putus pada periode laporan), `Sisa Akhir`, komposisi perkara (`Pdt.G`/`Pdt.P` & kode perkara), serta komposisi jenis putusan—tanpa mengubah fitur input manual lama—dilengkapi contoh format dummy dan template unduhan `.xls`/`.xlsx`.
- **Pengaturan Jam Layanan PTSP, Istirahat, Shalat Jumat & Zona Waktu (`SINOVA Hub → Identitas & Pengaturan → Identitas & Pimpinan`):** Mengatur jam buka/tutup Senin–Kamis & Jumat, jam istirahat, jam istirahat/Shalat Jumat beserta labelnya, serta zona waktu (`WIB`/`WITA`/`WIT`); status indikator Topbar menampilkan `PTSP Buka`, `Istirahat PTSP` / `Shalat Jumat`, dan `PTSP Tutup` secara real-time sekaligus memperbarui kartu Maklumat Pelayanan.
- **Pengaturan Warna Kustom & Transparansi Lapisan Slider Utama (`SINOVA Hub → Tampilan & Hero` & dialog Edit Hero):** Mengatur tingkat transparansi (0–95%) dan warna lapisan slider utama, serta opsi warna utama/aksen kustom satker dengan bawaan tetap sesuai palet standar Ditjen Badilag.

### Diperbaiki
- **Penataan Ulang Mega-Menu Formal & Sub-Menu Bertingkat Lipat-Buka (`pa-ui-performance-a11y.php`):** Sub-menu bertingkat (tingkat 3 hingga tingkat 4) kini terlipat rapi secara bawaan dan terbuka halus berbasis CSS saat disorot (*hover*), difokuskan (*Tab*), atau diklik tanpa peregangan kotak kosong; panel menu menyesuaikan lebar secara proporsional (`xs`/`sm`/`md`/`lg`) dan menambat ke pemicu untuk daftar ringkas (1–8 item).
- **Perbaikan Navbar Logo Tengah & Menu Padat (`ma_centered`):** Menghilangkan kebocoran logo bawaan Astra di Above Header/Branding saat mode logo tengah aktif, mendukung penempatan menu di kolom tengah Astra Header Builder, mengambil resolusi logo `srcset` yang tajam, menyesuaikan kerapatan otomatis untuk menu berisi 8–10+ tautan utama, serta memperbaiki pembacaan `--pa-mega-shift` agar panel tidak terpotong di tepi layar.
- **Penghapusan Ruang Kosong Jadwal Sidang Live SIPP & Statistik Perkara:** Penyesuaian tinggi proporsional iframe Live SIPP (`fitOneWrap`), penghapusan peregangan tinggi kosong pada slot grid Beranda (`align-self: start`), serta penambahan ringkasan kaki pada panel Statistik Perkara.
- **Pengurutan Bulan Numerik & Rincian Statistik:** Memperbaiki pengurutan bulan berbentuk angka polos (`10`, `11`) pada `pa_portal_statistik_period_info()` serta menyempurnakan tampilan rincian jenis perkara & putusan.
- **Tombol Panah Slider Editorial, Cache CSS & Mode Adopsi:** Mengunci dimensi lingkaran tombol panah dan titik slider agar tidak terdistorsi gaya tombol tema, mendasarkan hash cache CSS/JS pada isi terkompilasi, menyesuaikan cap waktu `WIB`/`WITA`/`WIT` di seluruh modul, serta mencegah duplikasi dock aksesibilitas/tautan sematan saat Mode Adopsi situs lama aktif.

---

## [3.1.1] — Canopus (`build 20261204-3`) · Fitur Kreatif Setara Elementor Pro, YouTube Playlist & Pembaruan UI

### Ditambahkan & Disempurnakan
- **Perbaikan Navbar Desktop & Mega-Menu Ringkas (`pa-ui-performance-a11y.php`):** Mengatasi pergeseran dan luapan horizontal navbar `ma_centered` pada layar `1024px–1220px`, memperbaiki tombol pencarian `#pa-cmdk-dialog` yang tertahan typo ID, memperketat lebar & jarak panel mega-menu (`sm`/`md`/`lg` maks `860px`) lengkap dengan *edge viewport clamp*, serta merapikan klik toggle pada tautan `#`.
- **Navbar Logo Tengah Eksklusif Opsi C (`Canopus`):** Memastikan opsi `navbar_style = 'ma_centered'` aktif secara eksklusif pada paket **Opsi C · Canopus** (sementara `Altair` dan `Baham` memakai bilah klasik), dilengkapi label jelas di SINOVA Hub.
- **Perbaikan Panah Emas Coverflow 3D & Kolom Seimbang Pimpinan + Kanal YouTube Playlist (`pa-official-feeds-and-data.php` & `00-pa-sinova-config.php`):** Memperbaiki SVG panah emas `.pa-cf3d-nav` yang tertekan aturan padding bawaan tema Astra, menambah mode `.pa-cf3d-section.is-compact`, menghadirkan shortcode/blok `[pa_youtube_playlist]` (*Lite Facade* 16:9 + playlist tergulir dari RSS Playlist/Channel atau entri manual tanpa API key), dan menyandingkan `pimpinan_coverflow` (`w: 5`) dengan `youtube_channel` (`w: 7`).
- **Sambutan Pimpinan & Maklumat PTSP di Atas Berita Secara Default:** Memindahkan blok `welcome` di atas seksi berita dan pengumuman pada paket `Altair`, `Baham`, dan `Canopus` (tetap bebas digeser via Grid 12 Kolom Hub) sambil mencegah duplikasi Coverflow inline saat blok Coverflow terpasang.
- **Fitur Setara Elementor Pro Gratis:**
  - **Sidebar Dinamis Setiap Post & Laman + Auto-TOC:** Sidebar kanan/kiri global atau per konten via Meta Box `_pa_sinova_sidebar_mode`, area widget `pa-sinova-post-sidebar`, Daftar Isi otomatis (`h2`/`h3`), pencarian cepat, pintasan layanan, daftar berita, dan mini YouTube.
  - **Upgrade `Edit with KangDevlp` Pro (`pa-visual-builder.php`):** 6 widget Pro baru (`tabs`, `counter`, `timeline`, `alert`, `gallery` lightbox `<dialog>`, `youtube`), dukungan `pa_youtube_playlist` di Widget Data PA, serta 4 Template Siap Pakai 1-Klik.
  - **Popup Pengumuman Beranda (`#pa-promo-popup`):** Modal opsional berbasis `<dialog>` dengan kontrol frekuensi (`daily`/`session`/`always`) dan cakupan (`home`/`all`).
- **Pembaca Suara Institusional Pro (`Institutional Voice Reader Pro`):** Pemutar mini melayang `#pa-tts-bar` (Putar/Jeda, Paragraf Sebelum/Berikutnya, Kecepatan `0.85×–1.45×`), sorot paragraf aktif, mode **👆 Klik-Baca**, pemilihan suara bahasa Indonesia otomatis via Web Speech API tanpa API key, serta dukungan **BYO ResponsiveVoice API Key** opsional di tab Keamanan (dengan pelonggaran CSP bersyarat).
- **Pratinjau Interaktif GitHub Pages (`site/`):** Menambahkan pemilih **Opsi A · Altair | Opsi B · Baham | Opsi C · Canopus** langsung pada pratinjau di `site/index.html`.

---

## [3.1] — Canopus (`build 20261204-2`) · Penyempurnaan Menyeluruh & Audit Produksi

### Ditambahkan
- **4 Paket Tampilan Beranda Non-Destruktif (`Altair`, `Baham`, `Canopus`, & `Custom Satker`):** Memilih paket gaya visual (`navbar_style`, `accent_palette`, `hero_layout`, `hero_pattern`, `services_style`, `leader_display_mode`, `home_scroll_fx`) dan susunan blok 12 kolom tanpa menyentuh `wp_nav_menu`, sub-menu, postingan, maupun dokumen. Profil Kustom Satker tersimpan permanen di `pa_sinova_custom_theme_snapshot` (tahan upgrade versi) lengkap dengan fitur ekspor/impor JSON.
- **Alur Gaya Cepat & Pintasan Layanan Institusional (`pa-ui-performance-a11y.php`):** Menambahkan **The Judicial Registry** (`Grand Registry × The Chancery`), **Ledger Pelayanan Publik 01–08**, **Band Zamrud Kontras (Canopus)**, serta **Hero Slider Penuh Editorial (Canopus)** beraksen hijau `#056e4f` & oranye `#ff9900`.
- **Kelola Menu Drag-and-Drop + Sematan Iframe Terpadu (`pa-menu-manager.php`):** Menggeser posisi induk maupun memindah sub-menu antar induk dengan pegangan seret (`⋮⋮`), tombol panah, & sub-tab terintegrasi *Sematan Iframe & Uji URL*.
- **Identitas Satker & Footer 4 Tab Berakordeon + Upload Dokumen 3-Langkah (`pa-sinova-hub.php`):** Pengaturan dikelompokkan dalam 4 tab (`Identitas & Pimpinan`, `Tampilan & Hero`, `Integrasi & Medsos`, `Footer & Hak Cipta`) dengan panel lipat & tombol simpan lengket; unggah dokumen disederhanakan lewat alur 3 langkah, pil tahun cepat, seret-lepas berkas PDF auto-isi judul/periode, serta slot 12 bulan berkelompok Triwulan I–IV.
- **Lipat Otomatis Konten Masa Mendatang (`2027`, Triwulan, Semester, & Bulan):** `pa_sinova_archive_time_context()` dan `pa_sinova_split_archive_years()` pada halaman dokumen `[pa_sinova_docs]` secara otomatis melipat slot kosong tahun `2027` (selama berjalan di `2026`), serta triwulan, semester, dan bulan yang belum tiba — dan **terbuka otomatis** saat kalender memasukinya atau ketika dokumen sudah diunggah.
- **Tab `Transparansi & 23 Modul` + Pintasan Sidebar Lengkap di SINOVA Hub:** Mengungkap seluruh 23 modul dokumen publik (termasuk `Neraca`, `CALK`, `PNBP`, `BMN/Aset`, `Prodeo`, `LHKASN`, `LIPA 17/18`, dan `MoU`) agar tidak ada modul yang tersembunyi di dashboard admin, lengkap dengan pintasan kategori berbasis RBAC.
- **Integrasi SIMTEPA Plug-and-Play (`/share/profil_ketua/json/...` & multi-URL):** Menempel tautan berbagi JSON atau HTML SIMTEPA langsung diuraikan otomatis (`nama_gelar`, `FotoFormal`/`FotoPegawai` -> `img.badilag.net/cache/foto_formal/300/...`, pembersihan tag `<ol><li>` riwayat pendidikan/jabatan, `LHKPN`, pangkat/golongan, TMT, serta sinkronisasi opsional profil Ketua PA).
- **Galeri Pimpinan & Pegawai Coverflow 3D (Gaya MA RI — Opsional):** Mode `leader_display_mode` (`single` bawaan, `coverflow_pimpinan`, `coverflow_pegawai`) dan shortcode `[pa_pimpinan_showcase]` / `[pa_pegawai_grid view="coverflow"]` dengan animasi hover halus, panah navigasi emas, keyboard, swipe, dan modal profil lengkap tanpa library eksternal.
- **Opsi Gaya Navbar Mahkamah Agung RI (`navbar_style = 'ma_centered'`):** Pilihan opsional bilah navigasi putih dengan logo di tengah dan tautan simetris kiri-kanan di desktop (mode klasik hijau-emas tetap bawaan).
- **9 Variasi Backdrop Hero Kantor Elegan (`pa_sinova_hero_pattern_catalog()`):** Memperluas pilihan latar hero di belakang foto gedung satker dari 4 menjadi 9 pola SVG/CSS berwibawa (`islamic`, `mihrab_gold`, `emerald_silk`, `judicial_marble`, `batik`, `nusantara_parang`, `songket`, `celestial_grid`, `none`).
- **Feed Media Sosial Ringan & Opsional (`[pa_social_feed]`):** Mendukung Instagram RSS / Behold JSON, YouTube RSS **tanpa API**, TikTok/Facebook/X RSS, dan entri foto+caption manual yang dicache tiap jam via WP-Cron (CSP Strict safe).
- **Tab Kategori Edukasi Hukum (`[pa_sinova_articles layout="tabs"]`) & Pengatur Tab Pengumuman:** Menempatkan Pojok Edukasi & Tab Artikel di Zona 3/halaman `/artikel-hukum/`, memisahkan tab khusus **Panggilan Ghaib**, serta memberi pengaturan `announcements_tab_order` dan `announcements_default_tab` (`Satker`, `Ghaib`, `MA RI`, `Badilag`, `PTA`, atau `Otomatis`).
- **Kartu Berita Satker Adaptif & Widget Pos per Kategori (`[pa_category_posts]`):** Menyesuaikan jumlah kartu, ukuran (`auto`, `compact`, `normal`, `large`), kolom (`auto`, `2`, `3`, `4`), serta tata letak (`grid`, `bento`, `magazine`, `list`) secara simetris—ditambah widget native WordPress **`PA SINOVA — Pos per Kategori`**, blok Grid Hub **`category_posts`**, integrasi `Edit with KangDevlp`, dan shortcode `[pa_category_posts]`.
- **Kredit Kolaborasi Resmi:** Menambahkan **PA Mimika** dan **PA Kuningan** dengan bahasa apresiasi resmi yang rendah hati pada footer portal dan panel Hub (`pa_sinova_community_credits_text()`).

### Diperbaiki & Dioptimalkan
- **Perbaikan Tuntas Target Sub-Menu, Pengalihan Laman & Kategori Pos (`pa-menu-manager.php` & `00-pa-sinova-config.php`):** Admin kini dapat mengalihkan sub-menu mana pun ke Laman WP lain (`switch_page`), mengarahkan langsung ke Arsip Kategori Pos WP (`switch_category`), membuka URL pada tab sama (`redirect_same`) maupun tab baru (`redirect`), menyematkan iframe/HTML secara terisolasi per `nav_menu_item` (tanpa menimpa laman WP bersama), menerima URL relatif/domain telanjang, serta membundel penyimpanan via JSON agar tidak terpotong `max_input_vars`.
- **Live PTSP 5 Perkara + Auto-Scroll Vertikal (`[pa_sipp_list_perkara]`):** Default diringkas menjadi **`5` perkara** yang tampil dengan animasi gulir ke atas bertahap (menelusuri hingga 25 perkara terkini layaknya layar informasi PTSP), lengkap dengan tombol jeda `⏸ Auto`, jeda otomatis saat disorot kursor/pencarian/filter, non-blocking public SSR, dan cron sinkronisasi 15 menit.
- **Kenyamanan Tata Letak, Gaya Pintasan Layanan & Anti-Ketutup Tooltip (`build 20261203-5`):**
  - Menormalkan kartu SKM (menghilangkan renggang tinggi kosong) dan menata Direktori Publik 3 kolom di desktop.
  - Ruang napas Pintasan Layanan Utama lebih lega dengan 4 variasi gaya (`cards`, `emerald_band`, `dock_strip`, `editorial_list`) sembari mempertahankan gaya kartu pada panel statistik/perkara/SKM.
  - Audit stacking context seluruh komponen (`transform: none` pasca animasi reveal, penghapusan `contain: style` pada pembungkus seksi, prioritas `z-index` saat sorot, serta tooltip ZI Area I–VI & subjudul membuka ke atas aman tepi) sehingga tidak ada lagi keterangan sorot tertutup kartu tetangga.
  - Tab filter multi-kategori otomatis pada `[pa_category_posts]` / blok beranda `category_posts` (`show_tabs`, termasuk perbaikan `.pa-news-card[hidden]`).
  - Pembersihan tulisan `Devlpr Community` dari baris hak cipta footer (otomatis menampilkan nama Satuan Kerja), sementara kredit komunitas tetap tersedia rapi di popover badge versi `v3.1`.
  - Buku panduan ringkas fitur v3.1 dalam format PDF: [`docs/PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf`](docs/PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf).
- **Audit Kepatuhan & Bug Dashboard Hub:** Perbaikan target slug `W1.3` (`yurisdiksi`), pemeriksaan `B4.4` berbasis kalender triwulan berjalan dan skor survei aktual, `wp_date('Y')`, typo migrasi `$curMap['custom_url']`, pengalihan tab `dashboard` -> `compliance`, tombol `Unggah` berdasarkan slug halaman, serta pencatatan widget baru pada Visual Builder.
- **Performa Wrapper, Cache HTML, Keamanan & UI:** Hapus duplikasi `.entry-title` pada halaman hub, sidebar bertingkat lengket desktop + laci `<details>` seluler, perbaikan nesting `<article>` ganda saat hidrasi JS pengumuman, non-blocking `check_iframe_blocked_by_target`, lewati beban `pa-joomla-migration-wizard.php` pada pengunjung publik, pengecualian parameter tracking (`utm_*`, `fbclid`, `gclid`) + kunci anti-stampede 300d + TTL LiteSpeed `1800`s di `pa-home-page-cache.php`, serta *negative cache* 30 menit untuk pembaruan GitHub gagal.
- **100% Aman untuk Upgrade Satker Eksisting:** Seluruh fitur baru visual (Navbar MA, Coverflow Pimpinan, Feed Medsos) bersifat opsional dengan default mempertahankan tata letak lama tanpa menimpa berita, menu, maupun blok beranda.

---

## [3.0] — Canopus (2026-12-02) · Generasi Sekarang

### Ditambahkan
- **Pemetaan Generasi Bintang Aman-Updater:** Konstanta `PA_SINOVA_STARTER_CODENAME = 'Canopus'` dan `PA_THEME_CODENAME = 'Canopus'` dipisahkan dari versi numerik `'3.0'`, dilengkapi fungsi `pa_sinova_version_codename()` dan `pa_sinova_format_version_label()` (`1.x -> Altair`, `2.x -> Baham`, `3.x -> Canopus`, `4.x -> Dubhe`) untuk footer admin, header SINOVA Hub, dan dokumentasi.
- **Sistem Tata Letak 4 Zona + Preset 1-Klik (`SINOVA Hub -> Tampilan Beranda`):**
  - Zona 1: Pintasan Layanan Cepat (2 kolom kompak pada layar ponsel).
  - Zona 2: Berita Lokal, Pengumuman Satker, & Agenda Kegiatan.
  - Zona 3: Kabar Pusat Terintegrasi (`[pa_central_feeds]` — MA RI, Badilag, dan opsional **PTA** via pengaturan `rss_pta_url` / `rss_pta_label`).
  - Zona 4: Pojok Edukasi & Artikel Hukum (`[pa_sinova_articles]` dengan mode `grid`/`editorial`/`guide`, plus seeder laman `artikel-hukum` untuk instalasi baru atau saat reset).
  - Tersedia 3 preset **v3.0 — Canopus** (`bento_v3`, `citizen_v3`, `magazine_v3`) dan opsi **`classic_v2`**, lengkap dengan **cadangan otomatis** tata letak satker sebelumnya dan tombol **Pulihkan Tata Letak Sebelumnya**.
- **Slider Media Hero Split (`hero_slider`) + Zoom Halus Foto Gedung, Pimpinan & Pegawai:** Dukungan `config.slides` dan `autoplay_sec` pada kartu Hero agar admin satker dapat memutar foto gedung, disertai efek zoom halus saat kursor menyorot foto gedung (`.pa-hero-media-frame`), foto pimpinan (`.pa-wc-photo`), maupun foto pegawai (`.pa-pegawai-avatar`).
- **Opsi Latar Logo Satker (`logo_bg_style`) & Penyesuaian PNG Transparan:** Logo PNG transparan kini menyatu mulus dan berwibawa dengan header/footer via `drop-shadow` optik halus (bisa diubah ke `glass` atau `white` di `Identitas Satker & Footer`).
- **Opsi Efek Scroll & Parallax Beranda (`home_scroll_fx`):** Tersedia 4 mode ringan berbasis GPU murni (`subtle` Rekomendasi, `parallax`, `reveal`, atau `off` untuk menonaktifkan penuh; otomatis menghormati preferensi aksesibilitas *Kurangi Gerakan*).
- **Optimasi Performa, Cache LiteSpeed, Auto-WebP & Discoverability SEO:** Header `X-LiteSpeed-Cache-Control` (aktif pada mode non-Strict CSP & otomatis nonaktif untuk sesi login), helper `.htaccess` `# BEGIN PA SINOVA SPEED` (`CacheLookup on`, `mod_expires`, `Cache-Control immutable`), konversi otomatis gambar lokal unggahan (Hero, Berita, Pengumuman, Foto Pimpinan, Logo) ke **WebP** tercache di `wp-content/cache/pa-img/`, ekstraksi CSS & JS publik (`pa-ui-*.min.css` & `pa-a11y-*.min.js` `defer`) ke berkas statis agar HTML jauh lebih ramping, fasad tunda (*deferred facade*) untuk iframe `Slide_sidang` (`data-pa-defer-src`), `<link rel="preload" as="image">` untuk gambar Hero LCP, serta endpoint `/llms.txt` dan pengalihan `/sitemap.xml` → `/wp-sitemap.xml`.
- **Verifikasi Kriptografis Rilis Ed25519 + SHA-256 (`build 20261203-1`):** Menambahkan penandatanganan *detached* Ed25519 (`scripts/sign-release.php`), berkas `dist/CHECKSUMS.sha256`, serta verifikasi tanda tangan & digest SHA-256 wajib di `pa_sinova_github_apply_update()` dan *self-heal* sebelum berkas di server ditimpa.
- **5 Infografis Edukasi Layanan SVG & Ekspor Peta URL (`SINOVA-URL-MAP.csv`):** Menyediakan 5 infografis vektor ringan bawaan (`flyer-alur-berperkara.svg`, `flyer-layanan-disabilitas.svg`, `flyer-prodeo-posbakum.svg`, `flyer-panjar-biaya.svg`, `flyer-pengaduan-siwas.svg`), shortcode **`[pa_sinova_flyer id="..."]`** dengan integrasi otomatis pada halaman seeder terkait, katalog pratinjau di SINOVA Hub, berkas standar `docs/SINOVA-URL-MAP.csv`, serta tombol ekspor **Peta URL (.csv)** aman dari injeksi formula spreadsheet (`pa_sinova_csv_safe_cell()`).
- **Suite Tes Otomatis, GitHub Actions CI & Dokumentasi Tata Kelola:** Menambahkan `tests/*Test.php`, runner CLI PHP mandiri `scripts/run-tests.php`, `composer.json` + `phpunit.xml.dist`, workflow `.github/workflows/ci.yml` (PHP 8.2 & 8.3), `SECURITY.md`, dan `CONTRIBUTING.md`.
- **Kontrol Ukuran & Layout Berita Satker + Skala Layar SIPP (`fit_mode`):** Pengaturan `size` (`compact` 16:9, `normal`, `large`) dan `layout` (`grid`, `bento`) pada blok Beranda `news` serta shortcode `[pa_sinova_latest_posts]`, plus opsi skala otomatis/manual (`auto`/`100`/`75`/`60`) pada modul **Jadwal Sidang**.
- **Pengingat Filosofi Desain Satu Kali (`#pa-v3-motto-toast`):** Toast pengingat prinsip portal layanan cepat dengan animasi ketik halus di SINOVA Hub (muncul satu kali, dapat ditutup atau otomatis menghilang, status disimpan via `wp_ajax_pa_sinova_dismiss_v3_motto`).

### Diperbaiki
- **Modularisasi Arsitektur Inti (`00-pa-sinova-config.php`, `pa-security-hardening.php`, `pa-sinova-hub.php`):** Memisahkan mesin pembaruan GitHub bertanda tangan Ed25519 ke `pa-security-hardening.php` serta mesin kepatuhan 35 kriteria, pengekspor CSV/URL Map, dan antarmuka SINOVA Hub ke `pa-sinova-hub.php` tanpa mengubah API fungsi atau kompatibilitas pembaruan.
- **Pemenuhan Aksesibilitas WCAG 2.2 AA Menuju Skor 100:** Menambahkan `aria-label` pada seluruh bilah progres `role="progressbar"` statistik perkara, menyelaraskan `aria-label` tombol pencarian `#pa-cmdk-open` dengan menyembunyikan `<kbd>Ctrl K</kbd>` via `aria-hidden="true"`, memperbesar target klik `.ast-header-navigation-arrow` menjadi minimal `24×24px`, dan mengecualikan `.pa-shell-footer` dari `content-visibility: auto` agar evaluasi kontras footer selalu akurat.
- **Footer Tengah Ringkas & Kustomisasi Penuh:** Posisi baris bawah footer dipusatkan agar bersih dari tombol **Aksesibilitas** kiri bawah, serta popover sorot versi dipersingkat (tanpa teks panjang lisensi/open-source) dan dapat dikustomisasi melalui bidang `footer_hover_text` & `footer_hover_subtext`.
- **Header Jadwal Sidang 1 Baris & Auto-Fit Layar SIPP:** Judul, badge tunggal `LIVE SIPP`/`LIVE PTSP` (tanpa duplikasi), tanggal hari ini, dan tombol **Layar Penuh ↗** tertata rapi 1 baris, dengan penskalaan `ResizeObserver` otomatis agar sematan `Slide_sidang` tidak terlalu besar atau terpotong.
- **Menu & Sub-Menu Mobile Astra / Block Theme:** Memperbaiki teks menu yang tidak terlihat (putih di atas latar `#FFFFFF` inline Astra) dengan panel *emerald* gelap solid berkontras tinggi (`#032d20`), memunculkan ikon tombol hamburger berwarna emas kontras, memperbaiki ketukan induk menu yang sebelumnya justru menutup drawer sebelum sub-menu dibuka, serta merapikan posisi `#pa-aco-float` dan `#pa-a11y-dock` agar tidak menumpuk di atas header/drawer.
- **Bug Tab Pengumuman MA RI & Badilag pada Mode CSP Strict / Trusted Types:** Mengganti seluruh penggunaan `innerHTML` di JavaScript frontend (`pa-ui-performance-a11y.php`) menjadi konstruksi DOM aman (`document.createElementNS` / `textContent`), mengisolasi inisialisasi modul dengan `safeInit()`, serta mendukung hidrasi multi-target `[data-pa-ann-hydrate="1"]` dan tab **PTA**.
- **Peringatan `manifest.webmanifest` & Header `Permissions-Policy`:** Menambahkan rute fallback `?pa_manifest=1` untuk situs ber-permalink `index.php` dan menghapus direktif usang `interest-cohort=()`.

### Keamanan & Kompatibilitas Upgrade (Non-Destruktif)
- **Tanpa Penimpaan Pengaturan Satker:** Fungsi `pa_sinova_get_home_blocks()` mempertahankan susunan `pa_sinova_home_blocks`, menu kustom, berita, dokumen, identitas satker, dan pengaturan yang sudah diubah pada versi `v1.x`/`v2.x` (`v2.6.5`). Tata letak 4 Zona hanya menjadi default bagi instalasi baru atau ketika admin satker menekan tombol preset secara eksplisit.

---

## [2.0 – 2.6.5] — Baham · Generasi Penyempurnaan

- **v2.6.5:** Peningkatan menu & sub-menu mobile (pencarian cepat), fitur Peta Wilayah Yurisdiksi (tautan Google Maps / My Maps / iframe / gambar), dan pengelompokan otomatis baris Kecamatan (*merge cell* `rowspan` + tampilan kartu mobile + filter Radius).
- **v2.6.4:** Dashboard Skor Gabungan & 35 Kriteria 3D interaktif, tombol cadangan & reset ke 6 Menu Default serta sub-menu Level 3 pada `Pengelola Menu & Sub-Menu`.
- **v2.6.3:** Piagam Anti-Phishing & verifikasi keaslian domain `.go.id`, RFC 9116 `/.well-known/security.txt`, Panduan Resmi CSP/API (`docs/PANDUAN-KEAMANAN-WEB-CSP-API.md`), dan Buku Panduan Admin (`docs/PANDUAN-ADMIN-PA-SINOVA.md` & `.pdf`).
- **v2.6.2 & v2.6.1:** Perbaikan validasi integritas berkas PHP dan self-heal pada fitur Update 1-Klik dari GitHub, serta penyederhanaan pill versi header SINOVA Hub.
- **v2.6.0:** Direktori Komunitas PA SINOVA (*Opt-In* sukarela, default nonaktif) + pengingat rilis baru dan auto-bootstrap 12 modul inti.
- **v2.5.6.1 & v2.5.6:** Slot visual Arsip Dokumen, pembaruan cepat Survei SKM/SPAK/SPKP (`pa-survey-updater.php`), Bagan Struktur kustom, proteksi anti-AI bot, dan izin CSP iframe `*.go.id`.
- **v2.5.4 & v2.5.5:** Drag-and-drop visual `Edit with KangDevlp` (`pa-visual-builder.php`), Smart Iframe Menu, Early HTML Page Cache (`pa-home-page-cache.php`), dan penjaga `WP_Query` CSP awal.
- **v2.5.0 – v2.5.3:** Wizard Migrasi Joomla 1-Klik (`pa-joomla-migration-wizard.php`), PA SINOVA Content Studio (`pa-content-studio.php`), Live SIPP List Perkara (`pa-sipp-list-perkara.php`), dan Menu Manager (`pa-menu-manager.php`).
- **v2.2.0 – v2.4.x:** Peluncuran Editor Grid Beranda 12 Kolom, Keamanan CSP/MFA TOTP (`pa-security-hardening.php`), Jadwal Sidang & Schedule Hub (`pa-official-feeds-and-data.php`), serta SINOVA Hub (`pa-sinova-hub.php`).

---

## [1.x] — Altair · Generasi Fondasi

- Fondasi awal starter kit portal resmi Pengadilan Agama berbasis WordPress mengacu pada pedoman transparansi informasi peradilan (SK Dirjen Badilag), seeder halaman publik standar (`Lengkapi Halaman & Menu 1-Klik`), struktur navigasi 6 menu utama, serta modul dasar berita dan dokumen kepatuhan satker.

---

## [4.0] — Dubhe · Roadmap Generasi Masa Depan

- Integrasi data perkara & statistik lintas-satker yang lebih terotomatisasi (sinkronisasi agenda & rekap kinerja terstandar).
- Telemetri performa Real User Monitoring (RUM) lokal & audit aksesibilitas WCAG 2.2 AA berkelanjutan langsung dari browser admin.
- Pengaya komponen blok native Gutenberg & dukungan penuh pola Full Site Editing (FSE) generasi berikutnya tanpa memutus skema data v3.0.
