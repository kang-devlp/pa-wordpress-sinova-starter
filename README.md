<div align="center">

# Template Web PA WordPress | SINOVA Edition

**Plugin & Templat Portal WordPress Kolaboratif untuk Website Resmi Pengadilan Agama**  
Diselaraskan dengan standar penilaian aplikasi **SINOVA Ditjen Badilag (`SK Dirjen Badilag 2722/2026`)** dan keterbukaan informasi publik (**`SK KMA 2-144/2022`**).

[![Versi Aktif](https://img.shields.io/badge/Rilis_Aktif-v3.3.8_Canopus-064e3b?style=flat-square&logo=wordpress&logoColor=white)](https://github.com/kang-devlp/pa-wordpress-sinova-starter/releases/latest)
[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-047857?style=flat-square)](https://wordpress.org/download/)
[![PHP](https://img.shields.io/badge/PHP-8.1_%E2%80%93_8.4-475569?style=flat-square&logo=php&logoColor=white)](https://github.com/kang-devlp/pa-wordpress-sinova-starter)
[![Lisensi](https://img.shields.io/badge/Lisensi-MIT_(Gratis)-b4892a?style=flat-square)](LICENSE)
[![Landing Page](https://img.shields.io/badge/Landing_Page-Live-022c22?style=flat-square&logo=githubpages&logoColor=white)](https://kang-devlp.github.io/pa-wordpress-sinova-starter/)
[![Cek Web SINOVA](https://img.shields.io/badge/Cek_Web_SINOVA-website.juru.ai.id-0d9488?style=flat-square)](https://website.juru.ai.id/)

**[🌐 Landing & Fitur](https://kang-devlp.github.io/pa-wordpress-sinova-starter/)** · **[🖥️ Live Demo 7 Template](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html)** ([Altair](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=altair) · [Baham](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=baham) · [Canopus](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=canopus) · [Elnath](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=elnath) · [Fomalhaut](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=fomalhaut) · [Sirius ★](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=sirius) · [Custom](https://kang-devlp.github.io/pa-wordpress-sinova-starter/demo.html?preset=custom)) · **[🔎 Cek Web SINOVA (juru.ai.id)](https://website.juru.ai.id/)** · **[⬇️ Unduh Plugin `v3.3.8` (.zip)](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)** · **[📘 Panduan Fitur Baru v3.1 (PDF)](docs/PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf)** · **[📘 Buku Panduan Admin (PDF)](docs/PANDUAN-ADMIN-PA-SINOVA.pdf)** · **[📜 Changelog](CHANGELOG.md)** · **[🚀 Catatan Rilis v3.1](docs/RELEASE-NOTES-V3.1-CANOPUS.md)**

</div>

---

> [!TIP]
> **Pratinjau Interaktif Tersedia Online — Tidak Perlu Menebak Tampilan!**  
> Lihat langsung tata letak **Beranda 4 Zona (Desktop & Ponsel)**, perbandingan **6 Paket Tampilan** (`Altair`, `Baham`, `Canopus`, `Elnath`, `Sirius` Edisi Spesial, `Custom Satker`), peta generasi bintang, dan checklist instalasi di **[kang-devlp.github.io/pa-wordpress-sinova-starter](https://kang-devlp.github.io/pa-wordpress-sinova-starter/)**.

---

## Mengapa Beralih ke Template Web PA WordPress | SINOVA Edition?

Dirancang khusus bersama pengelola TI satuan kerja untuk menggantikan situs lama yang lambat, berat oleh *page builder* komersial, atau belum terstruktur terhadap kriteria penilaian SINOVA Badilag:

| Aspek | Website Lama (Joomla / Tema Umum / Elementor Berat) | Template Web PA WordPress \| SINOVA Edition |
| :--- | :--- | :--- |
| **Kecepatan & Beban Hosting** | Query lambat, banyak CSS/JS pemblokir, gambar mentah megabita, iframe SIPP langsung membebani awal muat | **LiteSpeed Cache + Auto-WebP (GD) + Aset Statis `immutable` + Deferred Live SIPP Facade** *(teruji produksi pada situs satker: TTFB `0,171–0,186 d`, HTML terkompresi `48,9 KB`, seluruh foto lokal terkonversi WebP)* |
| **Penilaian Aplikasi SINOVA & KIP** | Dokumen tercecer di banyak posting manual; sulit memantau kelengkapan 35 kriteria | **Dasbor Skor 3 Pilar & 35 Kriteria**, 23 modul dokumen terstruktur (`LRA`, `DIPA`, `LKJiP`, `LIPA 7`, `Survei`, dll.), WCAG 2.2 AA, serta `/llms.txt` + `/wp-sitemap.xml` |
| **Desain Tanpa Plugin Berbayar** | Bergantung pada Elementor Pro atau tema berbayar berulang | **Setara Elementor Pro Gratis: Grid Beranda 12 Kolom + Visual Builder `Edit with KangDevlp` Pro (Tab, Counter, Timeline, Galeri Lightbox, YouTube Playlist, Template 1-Klik) + Sidebar Dinamis Artikel/Laman & Auto-TOC** |
| **Pengalaman Seluler (Mobile-First)** | Menu HP sering tumpang tindih atau terlalu padat di layar pertama | **Arsitektur Beranda 4 Zona opsional** (Layanan Cepat 2-kolom → Lokal Satker → Kabar Pusat MA/Badilag/PTA → Edukasi Hukum) dengan drawer emerald solid |
| **Keamanan & Tata Kelola `.go.id`** | Minim proteksi bot AI, XSS/iframe CSP, maupun penyamaran login | **CSP Strict/Compat + Nonce**, HMAC-SHA256 (8 endpoint SIPP), **MFA TOTP**, Cloudflare Turnstile, custom login slug, **Anti-AI Bot 3-Lapis**, & File Integrity Monitor (SHA-256) |
| **Pembaruan Kolaboratif** | Harus edit kode manual atau bongkar pasang file via FTP setiap revisi | **Update 1-Klik langsung dari GitHub + Rollback otomatis**, non-destruktif terhadap berita, halaman, dokumen, menu, maupun tata letak yang sudah ada |

---

## Panduan Mulai Cepat (Urut Sesuai Kondisi Situs Anda)

> [!NOTE]
> Repositori ini adalah **Plugin WordPress** (bukan pengganti inti WordPress). Seluruh jalur migrasi maupun upgrade **tidak menghapus** berita, dokumen (`LRA`/`DIPA`), gambar, atau menu yang sudah ada. Tetap disarankan mencadangkan database (`.sql`) sebelum perubahan besar.

### 1. Migrasi dari Website Joomla (`1.5 – 5.x`) ke WordPress
1. **Backup Joomla terlebih dahulu:** Ekspor `.sql` database Joomla, catat `public $dbprefix`, dan arsipkan folder `images/` secara aman. Jika staging di **subdomain cPanel yang sama** (mis. `wp.pa-satker.go.id`), ubah versi PHP **khusus subdomain** via *MultiPHP Manager* atau handler `.htaccess` (PHP `8.2`/`8.3`, **OPcache** & **GD WebP** aktif) — **jangan ubah global *Select PHP Version*** agar Joomla live tidak ikut tumbang.
2. **Impor konten:** Pasang WordPress baru + tema gratis **Astra**, lalu impor berita/kategori dari Joomla dengan plugin **`FG Joomla to WordPress`** (*centang Import media* & *Featured image: Intro/First image*; pastikan **`Joomla website URL`** memakai varian `www.`/`https://` yang benar-benar melayani situs Joomla, bukan yang 404).
3. **Pasang `pa-sinova-starter.zip` (`v3.3.7`):** Matikan *Mode Adopsi* → klik **`Simpan Pengaturan Mode Adopsi`** → jalankan **`Generate Halaman, Beranda & Menu (1-Klik)`**, **baru setelah itu** jalankan **Wizard Migrasi Joomla → WordPress (1-Klik + Rollback)** (*penata & pembersih pasca-impor, bukan pengimpor SQL Joomla*) untuk auto-kategori, isi laman `[LENGKAPI]`, dan bersih-bersih tag Joomla.
4. **Pasca-impor:** Nonaktifkan & hapus **`FG Joomla to WordPress`**, **DROP database sementara `db_joomla_temp`**, pastikan **`images/.htaccess`** memblokir eksekusi PHP (bila menyalin `images/` manual), pastikan **Search Engine Visibility** tidak dicentang, dan simpan **Custom Login Slug** (pemulihan darurat: `PA_DISABLE_CUSTOM_LOGIN`).
   📖 Panduan lengkap beserta Jalur Subdomain cPanel vs Lokal, Skenario A/B, & Redirect 301 ber-ID: **[docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md](docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md)**.

### 2. Beralih atau Mengadopsi Website WordPress Lama (Tema Lain / Elementor)
- **Dipasang langsung di WordPress eksisting:** Unggah & aktifkan **[`pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)**. Saat plugin mendeteksi situs sudah berisi konten (`> 2` pos / `> 3` laman / page builder), **Mode Adopsi Situs Lama** otomatis aktif agar tata letak, menu, dan konten tidak tertimpa.
- **Pindah server (WP → WP):** Ekspor dari situs lama lewat **Tools → Export**, lalu impor di situs baru lewat **Tools → Import → WordPress** dengan **wajib mencentang `"Download and import file attachments"`** selagi situs lama masih daring.
- **Pasca-migrasi:** Pastikan **Settings → Reading → Search Engine Visibility** tidak tercentang agar `/wp-sitemap.xml` dan indeks Google aktif, lalu klik **Bersihkan Cache** di SINOVA Hub.

### 3. Upgrade dari Versi Sebelumnya (`v1.x Altair` atau `v2.x Baham` → `v3.3.7 Canopus`)
- **Sudah di `v2.2.0 – v3.3.6` (Tercepat):** Buka **WP Admin → SINOVA Hub**, klik pill versi di pojok kanan atas → **`Cek Pembaruan` → `Perbarui ke v3.3.7`** (atau klik *Perbarui Sekarang* di halaman *Plugins*). Seluruh modul inti ter-update otomatis **tanpa menimpa berita, menu, footer, maupun susunan beranda custom** (fitur visual baru bersifat opsional).
- **Dari `v1.0` atau mode `mu-plugins` lama:** Hapus file `.php` lama di `wp-content/mu-plugins/` (kecuali tetap ingin di mode `mu-plugins`, timpa folder `wordpress-mu-plugins/` lalu klik **`Perbarui Baseline SHA-256`**), unggah **`pa-sinova-starter.zip`**, aktifkan **Beranda Dinamis (1-Klik)**, dan rapikan halaman bila masih bertanda `[LENGKAPI]`.

### 4. Instalasi Baru (WordPress Kosong — 3 Menit Siap Pakai)
1. Pasang WordPress terbaru lalu pasang & aktifkan tema gratis **Astra** (**Appearance → Themes → Add New → `Astra`**).
2. Unduh **[`pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)** → unggah melalui **Plugins → Add New → Upload Plugin → Install Now → Activate**.
3. Atur Permalink ke **`Post name`** (**Settings → Permalinks → Save Changes**).
4. Buka **SINOVA Hub → Identitas Satker & Footer** → lengkapi identitas & tautan footer → **Simpan**, lalu masuk ke **Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi** dan klik **`Lengkapi Halaman & Menu (1-Klik)`**.

---

## Peta Generasi Bintang & Kompatibilitas

| Versi Numerik | Codename | Generasi | Fokus & Status Kompatibilitas |
| :--- | :--- | :--- | :--- |
| **`v1.x`** | **Altair** | Generasi Fondasi | Kerangka awal standar SK Dirjen Badilag; versi numerik lama tetap terbaca akurat pada sistem updater |
| **`v2.0 – v2.6.5`** | **Baham** | Generasi Penyempurnaan | Editor Grid 12 Kolom, SIPP Push HMAC, Wizard Migrasi Joomla, CSP Strict, 3D Audit 35 Kriteria, Peta Yurisdiksi *(v2.0–v2.3.2 di [arsip awal `zhayyn`](https://github.com/zhayyn/pa-wordpress-sinova-starter); v2.4–v2.6.5 berlanjut di `kang-devlp`)* |
| **`v3.0 – v3.3.8`** *(Aktif)* | **Canopus** | Generasi Sekarang | 7 Paket Tampilan (`Altair`, `Baham`, `Canopus`, `Elnath` Satu Baris Eksekutif, `Fomalhaut` Panorama HUD + Rel Garis Ganda Bercahaya + Statistik 3D/Radial Hidup, `Sirius` Edisi Spesial Putih Adaptif, `Custom`; huruf **D = Dubhe** dicadangkan untuk `v4.0`), Unifikasi Modal Pratinjau Relaas & 23 Modul Dokumen + Guard CSP `frame-src`, Kustomisasi Judul Banner Modul & Menu Tahan Update, Mega-Menu Zamrud Lebar Penuh & Hardening Transisi, Kalender Kegiatan Satker, Modul Laporan Tahunan & Program Kerja, Bar Pintasan Pengelola 1-Klik, Guard `[LENGKAPI]` Publik, Navbar Block Shell Bebas Search Ganda, Grid Pintasan Layanan Adaptif Simetris, Tinggi Iframe Otomatis / Bebas 200–3.000 px, Live SIPP Statistik Perkara + Drill-Down `#daftar-perkara` & Grafik SVG Strict-CSP Trusted Types, Dedup LIPA 1 Multi-Bulan, Navbar Logo Tengah = Beranda Presisi 50% (`ma_centered`), Explorer Dokumen & Zona Integritas, Sync SIMTEPA Struktur & Statistik Pegawai + Pure-PHP Anti-DOMDocument Fallback, Opsi Mode PTA & Label Panggilan Relaas/PBT 8-Kolom, Ikon Sub-Menu Navbar Opsional (48 SVG + Kustom), Kanal CCTV ACO Opsional (Facade Click-to-Load), Slider 1-Baris Inovasi Layanan (>4 item, maks. 20), 5 Tema Modern + Dark Mode SINOVA Hub, Upload Cepat Logo/Favicon, Layanan `Clean Civic` & Header Putih Adaptif Dark Mode, Optimasi Kecepatan Publik & Proxy WebP, Daftar Perkara `cetak_form.xls` & LIPA 1, Auto-Sync Medsos, Penguatan Ed25519 Fail-Closed / Anti-XSS / FIM / QR MFA ISO 18004, Coverflow Pimpinan + Audit Judul Blok, & Playlist YouTube Adaptif |
| **`v4.0`** *(Rencana)* | **Dubhe** | Generasi Masa Depan | Interoperabilitas layanan peradilan terpadu lanjutan, telemetri RUM, dan audit aksesibilitas otomatis |

> Pemetaan generasi dikelola melalui `pa_sinova_version_codename()` dan `pa_sinova_format_version_label()` dengan mempertahankan kompatibilitas rilis (`Version: 3.3.7`, `PA_SINOVA_STARTER_CODENAME = 'Canopus'`), sehingga auto-updater WordPress dan tautan `.zip` rilis lama (`v2.2.0–v3.3.7`) tetap utuh.

---

## Development Roadmap & Continuous Improvement Plan

Pengembangan **Template Web PA WordPress | SINOVA Edition** dirancang berkelanjutan mengikuti kebutuhan nyata operator satuan kerja, standar keterbukaan informasi publik, serta perkembangan keamanan web modern.

### Tahap Aktif — `v3.3.7 — Canopus` *(Rilis Aktif & Terverifikasi CI)*
- [x] **Arsitektur Beranda 4 Zona Mobile-First & Opsi Gaya MA RI:** Preset 4 zona, opsi **Coverflow 3D Pimpinan** (`[pa_pimpinan_showcase]`), opsi **Navbar Logo Tengah bergaya MA RI**, serta **9 pilihan backdrop Hero** berwibawa tanpa menimpa pengaturan lama satker.
- [x] **Arsip Terstruktur (`Tahun → Triwulan / Bulan`) + Auto-Collapse `2027` & 23 Modul Hub:** Slot tahun mendatang (`2027`), triwulan, semester, dan bulan otomatis terlipat bila belum tiba waktunya dan terbuka otomatis saat kalender berjalan atau terisi dokumen; tab **Transparansi & 23 Modul** mengungkap seluruh modul kepatuhan di dashboard.
- [x] **SIMTEPA Plug-and-Play, Tab Artikel, & Pengaturan Pengumuman/Ghaib:** Dukungan langsung URL JSON/HTML `profil_ketua` SIMTEPA, pemisahan tab **Panggilan Ghaib** + pengatur urutan/tab default pengumuman, **Pojok Edukasi & Tab Artikel**, **Berita Adaptif**, **Live PTSP default 7 perkara**, dan **Feed Media Sosial opsional**.
- [x] **Optimasi Kecepatan, OPcache, & Keamanan Rantai Pasok Ed25519:** Cache HTML non-blocking (anti-stampede & tracking param safe), *negative cache* updater GitHub, tanda tangan digital **Ed25519 + SHA-256**, WCAG 2.2 AA, dan suite uji CI PHP 8.2/8.3.

### Tahap Berikutnya — `v3.3 – v3.x` *(Penguatan Operasional & Konten)*
- [ ] **Halaman Arsip Terstruktur (`Tahun → Bulan`):** Indeks arsip khusus untuk Berita, Pengumuman, dan Artikel Hukum agar riwayat publikasi tahunan tetap rapi dan mudah ditelusuri.
- [ ] **Editor Tempel Tabel Spreadsheet Instan:** Dukungan salin-tempel tabel langsung dari Excel/Google Sheets untuk data panjar biaya, radius panggilan, dan rekap keuangan dengan pemindai otomatis tautan PDF/Drive.
- [ ] **Cadangan Konfigurasi & Data Terjadwal di SINOVA Hub:** Fitur ekspor/cadangan otomatis pengaturan satker, blok beranda, dan arsip dokumen dengan pengingat penyimpanan *offsite*.
- [ ] **Profil Otomatis Tingkat Satker (`PA` & `PTA`):** Penyesuaian otomatis indikator kepatuhan 35 kriteria, nomenklatur menu, serta agregasi berita satker di tingkat banding.

### Generasi Masa Depan — `v4.0 — Dubhe` *(Next Major Phase)*

| Pilar Pengembangan `v4.0 — Dubhe` | Sasaran Arsitektur & Manfaat bagi Satker |
| :--- | :--- |
| **1. RBAC Granular Khusus Peradilan Agama** | Pemisahan hak akses terdedikasi di WP Admin (**Super Admin TI**, **Operator Kepaniteraan**, **Operator Kesekretariatan**, **Operator Humas/PPID**, dan **Auditor Internal**) sehingga staf bagian dapat mengelola konten tupoksinya dengan aman tanpa membuka akses pengaturan IT/CSP/keamanan sistem. |
| **2. Interoperabilitas Layanan Peradilan Terpadu** | Penyeragaman skema API tervalidasi (HMAC-SHA256 / konektor *read-only*) untuk sinkronisasi jadwal persidangan, capaian kinerja perkara, direktori aparatur, dan status survei kepuasan layanan secara otomatis serta aman. |
| **3. Modularisasi Lanjutan & Suite Pengujian Penuh** | Pemecahan lanjutan modul inti ke komponen yang ramping dan terisolasi, perluasan *automated test suite* (unit & integrasi lintas versi PHP `8.2–8.5` dan WordPress), serta dukungan pola blok (*Block Patterns*) modern tanpa memutus data `v3.0`. |
| **4. Continuous Quality, Aksesibilitas & Web Vitals Monitoring** | Pemeriksaan berkala *Core Web Vitals* nyata, audit otomatis kontras & semantik WCAG 2.2 AA pada tiap konten baru, pendeteksi tautan mati/placeholder terjadwal, serta verifikasi kesiapan produksi berbasis checklist keamanan pemerintah (`.go.id`). |

### Prinsip Continuous Improvement
1. **Non-Destructive Upgrade (`Zero Overwrite`):** Pembaruan versi tidak pernah menimpa berita, dokumen arsip, menu kustom, maupun tata letak beranda yang sudah disusun satker.
2. **Gratis, Ringan & Mandiri:** Seluruh komponen tetap berlisensi terbuka **MIT** tanpa ketergantungan pada plugin komersial ataupun CDN eksternal berisiko.
3. **Verification & Security First:** Setiap rilis melewati *linting*, suite tes otomatis CI, verifikasi checksum `SHA-256`, serta penandatanganan digital **Ed25519**.

---

## Ringkasan Fitur & Modul Utama

| Pilar Sistem | Kemampuan Kunci yang Tersedia |
| :--- | :--- |
| **Builder & Tampilan 4 Zona** | 6 Paket Tampilan (`Altair`, `Baham`, `Canopus`, `Elnath`, `Sirius` Edisi Spesial, `Custom Satker` + cadangan otomatis & tombol pulihkan), Editor Grid Beranda 12 Kolom (*drag & resize*), `Edit with KangDevlp` untuk Pages/Posts, 4 motif watermark daerah, Mode Terang/Gelap, Hero Split Slider + zoom foto gedung & pimpinan, logo PNG transparan menyatu, efek scroll ringan (*GPU-only*). |
| **Performa & SEO Modern** | Header `X-LiteSpeed-Cache-Control` + aturan `.htaccess` `# BEGIN PA SINOVA SPEED`, GD Auto-WebP (`wp-content/cache/pa-img/`), ekstraksi CSS & JS ter-minifikasi (`pa-ui-*.min.css`, `pa-a11y-*.min.js` `defer`), preload Hero LCP, deferred iframe Live SIPP, `/llms.txt`, & redirect `/sitemap.xml → /wp-sitemap.xml`. |
| **Audit 35 Kriteria & 23 Modul** | Dasbor Skor 3 Pilar (gauge 3D + ekspor CSV aman-formula, JSON, & **`SINOVA-URL-MAP.csv`** + deteksi `[LENGKAPI]` & Elementor), pengelolaan LRA/DIPA/LKJiP/LIPA 7/Sisa Panjar/LHKPN, 5 **Infografis Layanan SVG** (`[pa_sinova_flyer]`), Survei SKM/SPAK/SPKP + konverter **Survelag**, Panggilan Ghaib PDF/Drive, Direktori Putusan Hybrid, Wilayah Yurisdiksi (*merge* kecamatan + Google My Maps), & Profil Pegawai SIMTEPA/SIKEP. |
| **Kepatuhan Aksesibilitas** | Toolbar Aksesibilitas WCAG 2.2 AA (disleksia, kontras, teks, pembaca suara), Command Palette `Ctrl+K`, atribut ARIA & target sentuh penuh (`>= 24×24px`), footer tengah ringkas bebas tumpang tindih tombol aksesibilitas, serta header Jadwal Sidang + Live SIPP 1 baris dengan auto-fit `ResizeObserver`. |
| **Keamanan Tingkat Instansi** | **Update 1-Klik bertanda tangan kriptografis Ed25519 + SHA-256** (`dist/CHECKSUMS.sha256`), Content Security Policy (`Strict` Nonce / `Compat`), **Trusted Types-friendly** (`0` `innerHTML`), MFA TOTP lokal, Custom Login Slug (404 pada `/wp-login.php`), Rate Limiter, WAF Anti-Judol, Cloudflare Turnstile / CAPTCHA lokal, Anti-AI Crawler Bot 3-Lapis, HMAC-SHA256 REST API, dan File Integrity Monitor (SHA-256). |
| **Menu & Adopsi Fleksibel** | Kelola Menu & Sub-Menu hingga 3 tingkat (plus tombol *Cadangan*, *Pulihkan*, & *Kembalikan ke 6 Menu Default*), mode Link Luar / Iframe Portal / HTML Kustom Bebas per menu, serta Editor Footer 3 Kolom di **Identitas Satker & Footer**. |

<details>
<summary><strong>Lihat Detail Teknis: Struktur Repositori, Pemulihan Darurat MFA/Login & Panel Laravel</strong></summary>

```text
├── site/                                  # Landing Page Resmi GitHub Pages (otomatis terdeploy via Actions)
├── dist/
│   ├── pa-sinova-starter.zip              # Paket plugin WordPress siap upload (1-klik)
│   └── CHECKSUMS.sha256                   # Daftar checksum SHA-256 resmi berkas & arsip rilis
├── version.json                           # Manifest versi + tanda tangan Ed25519 untuk Update 1-Klik
├── SECURITY.md & CONTRIBUTING.md          # Kebijakan keamanan, verifikasi Ed25519 & panduan kontribusi
├── CHANGELOG.md                           # Riwayat rilis lintas generasi (Altair -> Baham -> Canopus -> Dubhe)
├── wordpress-mu-plugins/                  # 12 modul inti PHP + assets/ (CCTV ACO, 5 flyer layanan & aset awal SVG)
├── wordpress-plugin-wrapper/              # Pembungkus plugin standar WP + anti-bentrok mu-plugins
├── wordpress-templates/                   # Referensi template HTML Beranda
├── tests/                                 # Suite pengujian otomatis unit & integrasi (PHP 8.2 / 8.3)
├── scripts/
│   ├── build-plugin-zip.sh                # Skrip pembuat paket dist/pa-sinova-starter.zip
│   ├── run-tests.php                      # Runner suite tes otomatis tanpa dependensi eksternal
│   ├── sign-release.php                   # CLI penandatanganan Ed25519 & verifikasi --verify
│   └── sipp-push-example.php              # Contoh skrip push otomatis jadwal sidang dari SIPP lokal
├── docs/                                  # Panduan Admin (PDF & MD), Panduan CSP/API, Migrasi Joomla & SINOVA-URL-MAP.csv
├── cloudflare-directory-worker/           # Endpoint & dashboard Cloudflare Workers (Opt-In sukarela)
└── laravel-sinova-panel/                  # Opsional: integrasi panel internal Laravel + Inertia Vue 3
```

- **Pemulihan Darurat MFA / Custom Login Slug:** Jika admin lupa URL login kustom atau kehilangan perangkat authenticator, tambahkan `define('PA_DISABLE_CUSTOM_LOGIN', true);` atau `define('PA_DISABLE_CUSTOM_MFA', true);` sementara di `wp-config.php`.
- **Integrasi Panel Internal Laravel (Opsional):** Folder `laravel-sinova-panel/` dapat dihubungkan untuk unggah dokumen internal dengan menyamakan `SINOVA_WP_SECRET_KEY` pada `.env` Laravel dan Secret Key HMAC di **SINOVA Hub → Pengaturan Lanjutan (IT)**.

</details>

---

## Pratinjau Antarmuka

Untuk menjaga dokumentasi ini ringkas dan selalu mutakhir, **pratinjau interaktif Desktop & Mobile terbaru (`v3.3.7 — Canopus`)** tersedia langsung di:  
👉 **[https://kang-devlp.github.io/pa-wordpress-sinova-starter/](https://kang-devlp.github.io/pa-wordpress-sinova-starter/)**

<details>
<summary><strong>Lihat Arsip Tangkapan Layar Antarmuka (v2.5 – v2.6 · 16 Gambar)</strong></summary>

| Visual Builder `Edit with KangDevlp` | Dashboard SINOVA (Skor 3D & 35 Kriteria) |
|---|---|
| ![Edit with KangDevlp Builder](docs/screenshots/kangdevlp-builder-v254.png) | ![Dashboard SINOVA](docs/screenshots/admin-dashboard-v254.png) |

| Pengaturan Lanjutan (IT) Terpadu | Hero Split Modern & Strip KPI |
|---|---|
| ![Pengaturan Lanjutan IT](docs/screenshots/admin-pengaturan-it-v254.png) | ![Hero Split Modern & KPI](docs/screenshots/beranda-hero-kpi.png) |

| Jadwal Sidang, Statistik 12 Bulan & Berita | Beranda Lengkap Mode Terang |
|---|---|
| ![Statistik Perkara & Berita](docs/screenshots/beranda-fitur-v25.png) | ![Beranda Mode Terang](docs/screenshots/beranda-light.png) |

| Direktori Putusan Hybrid & Cari Perkara | Arsip Dokumen Publik (LRA, DIPA, dll.) |
|---|---|
| ![Direktori Putusan Hybrid](docs/screenshots/direktori-putusan.png) | ![Arsip Dokumen Publik](docs/screenshots/modul-sinova.png) |

| Kelola Menu & Sub-Menu Visual | Desain & Tata Letak Beranda 12-Kolom |
|---|---|
| ![Kelola Menu & Sub-Menu](docs/screenshots/admin-kelola-menu.png) | ![Desain Beranda 12-Kolom](docs/screenshots/admin-beranda-grid.png) |

| Editor Footer 3 Kolom di Identitas Satker | Keamanan Akun (MFA), FIM SHA-256 & Update |
|---|---|
| ![Editor Footer 3 Kolom](docs/screenshots/admin-identitas-footer.png) | ![Keamanan & Update](docs/screenshots/admin-keamanan-login.png) |

| Jadwal Sidang & Sinkronisasi SIPP | Setup Awal, Wizard Migrasi & Mode Adopsi |
|---|---|
| ![Jadwal Sidang & SIPP](docs/screenshots/admin-jadwal-sidang.png) | ![Migrasi & Adopsi Situs Lama](docs/screenshots/admin-migrasi-adopsi.png) |

| Direktori Profil Pejabat & Pegawai + SIMTEPA | Sematan Iframe & Tautan Menu Portal |
|---|---|
| ![Profil Pejabat & Pegawai](docs/screenshots/profil-pegawai.png) | ![Sematan Iframe Menu](docs/screenshots/admin-sematan-iframe.png) |

</details>

---

## Dokumentasi & Panduan Resmi

| Dokumen | Format | Sasaran Pembaca |
| :--- | :--- | :--- |
| **[Panduan Fitur Baru & Cara Penggunaan v3.1.1 — Canopus](docs/PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf)** | PDF Siap Cetak (A4, 3 Halaman) | Ringkasan fitur baru v3.1.1 (Opsi A/B/C, Coverflow + YouTube Playlist, Sidebar Artikel, Visual Builder Pro, Voice Reader Pro) |
| **[Buku Panduan Admin Template Web PA WordPress](docs/PANDUAN-ADMIN-PA-SINOVA.pdf)** | PDF Siap Cetak (A4, 15 Halaman) | Admin Website, Humas, Kepaniteraan, Kesekretariatan, & Tim IT |
| **[Panduan Admin & Operator Web](docs/PANDUAN-ADMIN-PA-SINOVA.md)** | Markdown (8 Bab Lengkap) | Dokumentasi cepat langsung di GitHub (dilengkapi tangkapan layar) |
| **[Panduan Resmi Keamanan Web, CSP, HMAC API & Turnstile](docs/PANDUAN-KEAMANAN-WEB-CSP-API.md)** | Markdown (Khusus IT) | Konfigurasi CSP Strict/Compat, daftar izin iframe, 8 endpoint API SIPP, & pemulihan darurat |
| **[Panduan Migrasi Joomla ke WordPress](docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md)** | Markdown | Satuan kerja yang bermigrasi dari CMS Joomla `1.5 – 5.x` |
| **[Templat Aturan Server `.htaccess` Hardened](.htaccess.hardened.example)** | Apache / LiteSpeed | Referensi kompresi, blokir file sensitif, Anti-AI Bot, & hardening produksi |
| **[Daftar Pemetaan URL Baku (`SINOVA-URL-MAP.csv`)](docs/SINOVA-URL-MAP.csv)** | CSV (UTF-8 BOM) | Daftar 35 kriteria & slug URL tetap siap isi untuk pelaporan aplikasi SINOVA |
| **[Kebijakan Keamanan & Verifikasi Rilis](SECURITY.md)** | Markdown | Pelaporan kerentanan privat, verifikasi Ed25519/SHA-256, & checklist server `.go.id` |
| **[Panduan Kontribusi & Pengujian (`CONTRIBUTING.md`)](CONTRIBUTING.md)** | Markdown | Peta 12 modul, standar tanpa `innerHTML`, serta perintah pengujian lokal |
| **[Catatan Rilis Resmi v3.1 — Canopus](docs/RELEASE-NOTES-V3.1-CANOPUS.md)** | Markdown | Sorotan pembaruan v3.1 (Coverflow MA, SIMTEPA JSON, Arsip 2027, Feed Medsos), jaminan kompatibilitas, & optimasi OPcache |

---

## Direktori Komunitas (Opt-In Sukarela — Default Nonaktif)

- **100% Opt-In:** Plugin tidak pernah mengirim ping atau metadata sebelum Administrator menekan **`Setuju & Daftarkan`** di SINOVA Hub (pengingat otomatis tampil 1x per rilis baru bagi satker yang belum terdaftar, dengan opsi *Tutup* atau *Jangan tampilkan lagi*).
- **Hanya 4 Metadata Publik:** Jika disetujui, situs mengirim `satker_name`, `domain`, `version`/`build`/`runtime_mode`, dan `php_version`/`wp_version` (host `localhost`/`*.local` dilewati). Tidak pernah mencatat IP, kredensial, ataupun isi database perkara.
- **Sumber Terbuka & Opt-Out 1-Klik:** Logika worker terbuka di [`cloudflare-directory-worker/worker.js`](cloudflare-directory-worker/worker.js) dan dapat dibatalkan kapan saja lewat tab **Keamanan**.

---

## Piagam Tata Kelola, Lisensi Gratis (MIT) & Anti-Phishing

| Pasal | Prinsip Tata Kelola | Ketentuan Operasional |
| :--- | :--- | :--- |
| **01** | **Gratis & Terbuka (Lisensi MIT)** | Proyek ini dirilis bebas biaya lisensi maupun langganan untuk mendukung keterbukaan informasi publik peradilan, dengan tetap menjaga pemberitahuan hak cipta dan [`LICENSE`](LICENSE). |
| **02** | **Larangan Phishing, Penipuan & Penyalahgunaan** | Dilarang keras memanfaatkan kode, desain antarmuka, logo, atau nama satuan kerja Pengadilan Agama untuk situs tiruan (*phishing*), pungutan biaya perkara palsu, muatan judi daring, atau keuntungan pribadi tidak sah. |
| **03** | **Keaslian Portal Pemerintah (`.go.id`)** | Website resmi Pengadilan Agama hanya beroperasi pada domain pemerintah terverifikasi **`.go.id`**. Tab **Keamanan & Akses** menyediakan pemeriksaan live status domain serta endpoint `/.well-known/security.txt`. |

> [!IMPORTANT]
> **Eskalasi Pelaporan Penyalahgunaan / Situs Tiruan:** Apabila ditemukan situs palsu mengatasnamakan Pengadilan Agama, dokumentasikan URL dan bukti tangkapan layar lalu laporkan melalui **Admin TI Satker** · **Gov-CSIRT / BSSN** · **PANDI / Registrar Domain** · **Komdigi ([aduankonten.id](https://aduankonten.id))** · **Google Safe Browsing**.

---

## Apresiasi & Kolaborasi Satker

Kemajuan **Template Web PA WordPress | SINOVA Edition (`v3.3.7 — Canopus`)** tumbuh dari ikhtiar bersama, uji coba lapangan, dan sumbangsih gagasan praktis para admin serta tim TI satuan kerja Pengadilan Agama:

- **PA Bintuhan** · **PA Sumedang** · **PA Mimika** · **PA Luwuk** · **PA Kuningan** · **PA Jakarta Barat** · **PA Painan** · **PA Talu** · **PA Muara Teweh** · **PA Mojokerto** · serta seluruh rekan pengelola web Peradilan Agama di bawah naungan **Mahkamah Agung RI** yang turut menyempurnakan portal layanan publik peradilan secara sukarela dan berkelanjutan.
