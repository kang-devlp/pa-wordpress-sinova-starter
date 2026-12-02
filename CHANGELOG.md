# Changelog — Template Web PA WordPress | SINOVA Edition

Seluruh rilis **Template Web PA WordPress | SINOVA Edition** (`pa-sinova-starter`) dikelompokkan ke dalam empat generasi penamaan bintang agar admin satuan kerja maupun pengembang dapat memetakan evolusi sistem dengan jelas tanpa memutus kompatibilitas versi numerik WordPress, auto-updater GitHub, ataupun tag & aset rilis lama.

## Peta Generasi Bintang

| Versi Numerik | Codename Bintang | Generasi | Fokus Utama |
| :--- | :--- | :--- | :--- |
| **`v1.x`** | **Altair** | Generasi Fondasi | Kerangka awal portal standar SK Dirjen Badilag, halaman wajib & dasar kepatuhan satker |
| **`v2.0 – v2.6.5`** | **Baham** | Generasi Penyempurnaan | Editor Grid 12 Kolom, SIPP Push & Schedule Hub, Wizard Migrasi Joomla, CSP Strict/MFA, Skor 3D & Yurisdiksi |
| **`v3.0`** *(Aktif)* | **Canopus** | Generasi Sekarang | Rombak total pengalaman mobile & arsitektur Beranda **4 Zona** secara aman & non-destruktif |
| **`v4.0`** *(Rencana)* | **Dubhe** | Generasi Masa Depan | Interoperabilitas layanan terpadu lanjutan, audit otomasi penuh & analitik aksesibilitas publik |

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
- **Kontrol Ukuran & Layout Berita Satker + Skala Layar SIPP (`fit_mode`):** Pengaturan `size` (`compact` 16:9, `normal`, `large`) dan `layout` (`grid`, `bento`) pada blok Beranda `news` serta shortcode `[pa_sinova_latest_posts]`, plus opsi skala otomatis/manual (`auto`/`100`/`75`/`60`) pada modul **Jadwal Sidang**.
- **Pengingat Filosofi Desain Satu Kali (`#pa-v3-motto-toast`):** Toast pengingat prinsip portal layanan cepat dengan animasi ketik halus di SINOVA Hub (muncul satu kali, dapat ditutup atau otomatis menghilang, status disimpan via `wp_ajax_pa_sinova_dismiss_v3_motto`).

### Diperbaiki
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
