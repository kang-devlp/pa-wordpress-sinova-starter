# PA WordPress SINOVA Starter Kit (SK Dirjen Badilag 2722/2026)

Paket *starter* **gratis & open source** (Lisensi MIT) untuk membangun dan menata website resmi **Pengadilan Agama** berbasis **WordPress** (PHP 8.1+ hingga 8.4, disarankan 8.3/8.4) sesuai standar **SK Dirjen Badilag 2722/2026** dan **SK KMA 2-144/2022**.

- **✨ Visual Page & Post Builder — `Edit with KangDevlp` (Drag & Drop + Double-Click, Tanpa Elementor)** — desain tata letak setiap **Laman (Pages)** dan **Postingan (Posts)** secara visual 2-panel layar penuh: seret (*drag & drop*) widget ke posisi kanvas yang diinginkan atau klik ganda (*double-click*) untuk langsung masuk (**HTML Custom**, Grid 2–3 Kolom, Kartu Info, Accordion FAQ, Embed PDF/Drive, Google Maps, Smart Iframe, Tabel Responsif, Arsip Dokumen SINOVA, hingga Widget Live SIPP), lalu dikompilasi ke HTML bersih ringan di frontend!
- **Editor Grid Beranda 12 Kolom (*Drag & Resize*), Statistik Perkara 12 Bulan & Daftar Perkara Live SIPP** — seret kotak, tarik sudut atur lebar (`2–12` kolom), edit isi langsung lewat popup modal (Slider Foto, Jadwal Sidang & Live SIPP, **Daftar Perkara Terbaru Live SIPP otomatis dari `sipp_url` tiap satker**, **Statistik Perkara kronologis terbaru–terlama hingga 12 bulan + filter tahun**, **Direktori Putusan Hybrid** RSS MA RI + Putusan Pilihan + *fallback* Live SIPP, **Kustomisasi Kartu Layanan & Direktori Dokumen + HTML Kustom Bebas**, **Pembaruan Cepat Survei Survelag**, **4 Berita Terkini**, Galeri Video, Ucapan & Belasungkawa, hingga **Smart Iframe anti-blocked**).
- **Kelola Menu & Sub-Menu + Editor Footer Terpadu di Identitas Satker** — ubah nama menu utama, tambah/edit/urutkan sub-menu langsung dari SINOVA Hub, dukung **HTML Kustom Bebas** maupun Iframe per menu, serta atur judul kolom & seluruh tautan footer di satu tempat (**Identitas Satker & Footer**).
- **Auto-Sync Jadwal Sidang SIPP Web (`list_jadwal_sidang`), Panggilan Ghaib PDF/Drive & Sinkronisasi Pegawai SIMTEPA/SIKEP** — jadwal sidang ditarik otomatis tiap 30 menit lewat WP-Cron (+ Push API HMAC & *fallback* manual), **Panggilan Ghaib** mendukung unggah PDF Media Library maupun tautan Google Drive + modal pratinjau relaas, **Auto-Increment `Urutan` +10** di Data Operasional, serta direktori **Profil Pejabat & Pegawai** & **Bagan Struktur Organisasi (`[pa_struktur_organisasi]`)** terintegrasi **SIMTEPA/SIKEP**.
- **Cek Pembaruan & Update 1-Klik Langsung dari Header Dashboard SINOVA** — sorot pill versi **`v3.0`** (*Canopus*) di pojok kanan atas untuk melihat ringkasan singkat pembaruan, atau klik untuk cek rilis terbaru dan terapkan pembaruan seluruh 12 modul inti dari GitHub **tanpa mengubah berita, dokumen, identitas satker, menu, maupun pengaturan**.
- 👉 **Unduh Plugin Siap Pakai (v3.0 — Canopus):** **[Download `pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)** · 🌐 **[Landing Page Resmi](https://kang-devlp.github.io/pa-wordpress-sinova-starter/)** · 📜 **[`CHANGELOG.md`](CHANGELOG.md)** · 🚀 **[Panduan GitHub Releases](docs/RELEASE-NOTES-V3.0-CANOPUS.md)**

---

## Dokumentasi & Panduan Resmi

| Dokumen | Format | Sasaran Pembaca |
| :--- | :--- | :--- |
| **[Buku Panduan Admin PA SINOVA](docs/PANDUAN-ADMIN-PA-SINOVA.pdf)** | PDF Siap Cetak (A4, 15 Halaman) | Admin Website, Humas, Kepaniteraan, Kesekretariatan, & Tim IT |
| **[Panduan Admin & Operator PA SINOVA (Markdown)](docs/PANDUAN-ADMIN-PA-SINOVA.md)** | Markdown (8 Bab Lengkap) | Dokumentasi cepat langsung di GitHub (termasuk screenshot) |
| **[Panduan Resmi Keamanan Web, CSP, HMAC API, Turnstile & Login](docs/PANDUAN-KEAMANAN-WEB-CSP-API.md)** | Markdown (Khusus IT) | Pengaturan Lanjutan (IT), header CSP, 8 endpoint API SIPP, & pemulihan darurat |
| **[Panduan Migrasi Joomla ke WordPress](docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md)** | Markdown | Website satker yang bermigrasi dari Joomla 1.5–5.x |

---

## Panduan Cepat (Pilih Sesuai Kondisi Website Anda)

> **Catatan Penting:** Repositori ini adalah **Plugin / Starter Kit untuk WordPress** (bukan menggantikan file inti WordPress). Jangan langsung mengekstrak repositori GitHub ke `htdocs/` tanpa menginstal WordPress terlebih dahulu.  
> **Catatan Keamanan Data:** Semua cara upgrade di bawah **tidak menghapus** berita, halaman, dokumen (`LRA/DIPA/dll.`), maupun pengaturan lama. Tetap disarankan backup database (`.sql`) sebelum upgrade.

### 1. Baru Pertama Kali Install (WordPress Baru / Hosting / XAMPP)
*(Paling mudah lewat Upload Plugin `.zip` — tidak perlu buka cPanel/FTP)*
1. **Install WordPress terlebih dahulu:** Unduh WordPress resmi dari [wordpress.org/download](https://wordpress.org/download/), ekstrak ke `htdocs/web_pa/` (XAMPP) atau `public_html/` (hosting), buat 1 database kosong di **phpMyAdmin**, lalu selesaikan instalasi WordPress sampai bisa masuk ke **WP Admin** (`localhost/web_pa/wp-admin`).
2. Pasang & aktifkan tema gratis **Astra** (**WP Admin → Appearance → Themes → Add New → `Astra`**).
3. Unduh **[`pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)**, lalu upload lewat **WP Admin → Plugins → Add New → Upload Plugin → Install Now → Activate**.
4. Atur Permalink: **Settings → Permalinks → pilih `Post name` → Save Changes**.
5. Buka **SINOVA Hub → Identitas Satker & Footer**, lengkapi identitas satker dan tautan footer → **Simpan Identitas & Pengaturan**, lalu buka **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi** dan klik **`Lengkapi Halaman & Menu (1-Klik)`**.
6. *(Alternatif mode `mu-plugins`)* Jika ingin memakai folder `mu-plugins`, salin seluruh isi `wordpress-mu-plugins/` (**12 file `.php` + folder `assets/`**) ke `wp-content/mu-plugins/` lalu lakukan langkah 1, 2, 4, dan 5.

### 2. Sudah Install Versi 1.0 (Altair) → Upgrade ke v3.0 (Canopus)
*(Cukup 1 kali pindah ke paket Plugin `.zip`, selanjutnya update v2.5 dst. cukup 1 klik dari WP Admin)*
1. Hapus **5 file `.php` lama** di `wp-content/mu-plugins/` dan hapus isi `wp-content/cache/` (jika ada).
2. Unduh **[`pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)** → upload lewat **WP Admin → Plugins → Add New → Upload Plugin → Install Now → Activate**.
3. Buka **SINOVA Hub → Tampilan Beranda → klik `Aktifkan Beranda Dinamis (1-Klik)`**.
4. Buka **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi → klik `Rapikan 6 Menu Resmi`** *(lewati bila memakai Mode Adopsi situs lama)*.
5. *(Opsional khusus v1.0)* Jika 5 halaman ini (`profil-pegawai`, `agenda-jadwal-persidangan`, `statistik-perkara`, `panggilan-ghaib`, `wilayah-yurisdiksi`) isinya masih teks `[LENGKAPI]`, hapus permanen (*Trash → Empty Trash*) 5 halaman itu saja lalu klik **`Lengkapi Halaman & Menu (1-Klik)`** agar otomatis terisi tabel/kartu dinamis v3.0 (tata letak atau menu kustom lain yang sudah diubah tetap aman dan tidak ditimpa).

### 3. Sudah Install Versi 2.0 – 2.6.5 (Baham) → Upgrade ke v3.0 (Canopus)
*(6 menu & halaman operasional sudah ada — upgrade hanya 4 langkah singkat)*
1. Hapus **file `.php` + folder `assets/` lama** di `wp-content/mu-plugins/` dan hapus isi `wp-content/cache/` (jika ada).
2. Unduh **[`pa-sinova-starter.zip`](https://github.com/kang-devlp/pa-wordpress-sinova-starter/raw/main/dist/pa-sinova-starter.zip)** → upload lewat **WP Admin → Plugins → Add New → Upload Plugin → Activate**.
3. Buka **SINOVA Hub → Tampilan Beranda → klik `Aktifkan Beranda Dinamis (1-Klik)`**.
4. *(Opsional)* Klik ikon **✎** pada blok **Jadwal Sidang & Live SIPP** → tempel URL `https://sipp.pa-satker.go.id/Slide_sidang` → **Terapkan** → **Simpan Tampilan Beranda**.

> *Tetap ingin di mode `mu-plugins`?* Cukup timpa isi `wp-content/mu-plugins/` dengan `wordpress-mu-plugins/` terbaru (**12 file `.php` + folder `assets/`**) dari GitHub, hapus `wp-content/cache/`, aktifkan Beranda Dinamis, lalu klik **`Perbarui Baseline SHA-256`** di **SINOVA Hub → Pengaturan Lanjutan (IT) → Keamanan Akun (MFA), FIM & Update**.

### 4. Sudah Install Versi 2.2.0 ke Atas → Update 1-Klik dari Header Dashboard SINOVA
- **Cara Tercepat (v2.5.4+):** Klik **`Perbarui Sekarang`** pada notifikasi pembaruan di WP Admin, atau klik pill versi **`v2.x.x`** di pojok kanan atas **Dashboard SINOVA → `Cek Pembaruan` → `Perbarui ke v3.0`**. Seluruh 12 modul inti diperbarui otomatis dari GitHub **tanpa mengubah berita, dokumen, identitas satker, menu, tata letak Beranda kustom, maupun footer**.
- **Mode Plugin `.zip`:** Bisa juga klik **`Perbarui sekarang`** di **WP Admin → Plugins**, atau lewat **SINOVA Hub → Pengaturan Lanjutan (IT) → Keamanan Akun (MFA), FIM & Update**.
- **Mode `mu-plugins`:** Klik **`Cek Pembaruan`** → **`Update ke v3.0`** dari pill versi di header Dashboard SINOVA. Cache HTML, OPcache, dan baseline SHA-256 disegarkan otomatis.

---

## Peta Generasi Bintang & Kompatibilitas Versi

| Versi Numerik | Codename | Generasi | Catatan Kompatibilitas |
| :--- | :--- | :--- | :--- |
| **`v1.x`** | **Altair** | Generasi Fondasi | Versi numerik `1.x` tetap terbaca akurat pada updater tanpa perubahan tag/aset lama |
| **`v2.0 – v2.6.5`** | **Baham** | Generasi Penyempurnaan | Tag lama (`v2.2.0`–`v2.6.5`) dan `.zip` rilis tetap utuh; upgrade 1-klik ke v3.0 non-destruktif |
| **`v3.0`** *(Sekarang)* | **Canopus** | Generasi Sekarang | Rombak total 4 Zona & perbaikan penuh mobile, hero slider, ukuran berita, CSP Strict & PTA feed |
| **`v4.0`** *(Mendatang)* | **Dubhe** | Generasi Masa Depan | Interoperabilitas perkara lanjutan, telemetri RUM & audit aksesibilitas otomatis |

> Pemetaan otomatis dilakukan lewat `pa_sinova_version_codename()` dan `pa_sinova_format_version_label()` (`PA_SINOVA_STARTER_CODENAME = 'Canopus'`, `PA_THEME_CODENAME = 'Canopus'`), sehingga situs `v1.x`/`v2.x` otomatis mengenali generasinya tanpa mengubah `Version:` numerik WordPress.

---

## Fitur Unggulan (`v3.0 — Canopus` & Generasi `Baham`): Menu Mobile Kontras, Arsitektur 4 Zona, Peta Yurisdiksi & `Edit with KangDevlp`

Kini setiap **Laman (Pages)** maupun **Postingan (Posts)** dapat didesain secara visual layaknya *page builder* modern tanpa perlu memasang Elementor yang berat:

1. Buka menu **Laman (Pages)** atau **Pos (Posts)** di sidebar kiri WordPress.
2. **Sorot (*hover*) judul laman/postingan** yang ingin didesain, lalu klik **`Edit with KangDevlp`** *(tersedia juga tombol emas di dalam editor WordPress & di Admin Bar atas)*.
3. **Drag & Drop** widget dari panel kiri tepat ke posisi kanvas yang diinginkan (garis indikator hijau-emas akan muncul), atau **Klik Ganda (*Double-Click*)** / klik ikon **`+`** pada widget agar langsung masuk otomatis ke halaman!
4. Bebas menambahkan **HTML Custom**, **Grid 2–3 Kolom**, **Kartu Info**, **Accordion FAQ**, **Embed PDF/Google Drive**, **Google Maps**, **Smart Iframe**, **Tabel Responsif**, serta **Arsip Dokumen SINOVA** (`[pa_sinova_docs]`) dan **Widget Data PA** (`[pa_sipp_list_perkara]`, `[pa_panggilan_ghaib]`, dll.).
5. Klik **Simpan & Terbitkan** — seluruh blok dikompilasi menjadi HTML bersih tanpa beban JavaScript tambahan di halaman publik.

> **Pembaruan Penting Lainnya pada v2.6.5:**
> - **Menu & Sub-Menu Mobile Elegan + Pencarian Cepat (`v2.6.5`):** Tampilan laci & dropdown menu seluler pada Astra maupun Block Theme dirapikan dengan kontras hijau zamrud–emas yang tenang, tinggi tombol sentuh optimal (`44px+`), indentasi *accordion* bertingkat Lv.2/Lv.3 bebas ikon panah ganda, serta tombol pencarian cepat *Command Palette* langsung di menu seluler.
> - **Peta Wilayah Yurisdiksi & Pengelompokan Kecamatan Otomatis (`v2.6.5`):** Admin satker cukup menempelkan tautan **Google Maps**, **Google My Maps** (batas poligon wilayah hukum), tautan pendek `maps.app.goo.gl`, kode `<iframe>`, atau mengunggah gambar peta administrasi di **SINOVA Hub → Wilayah Yurisdiksi** (otomatis *fallback* ke URL Maps Identitas Satker bila dikosongkan). Entri desa/kelurahan yang memiliki **Nama Kecamatan** sama otomatis dikelompokkan rapi layaknya sel gabungan (*merge cell* `rowspan`) tanpa pengulangan kecamatan yang mengganggu, lengkap dengan filter pill **Radius**, pencarian langsung, dan tampilan kartu per kecamatan di seluler.
> - **Dashboard Skor 3 Pilar & 4 Kartu KPI 3D Interaktif (`v2.6.4`):** Ringkasan skor hadir dengan gauge cincin 3D, 3 pilar kaca 3D ber-klik ke tab terkait, bilah komposisi 35 kriteria, 4 kartu *micro-tilt* yang bisa diklik untuk menyaring tabel (*Lengkap*, *Perlu Dilengkapi*, *Kosong*), serta perbaikan kontras tombol **Ekspor Bukti CSV** & **Ekspor Laporan JSON** agar terbaca tajam.
> - **Pengelola Menu Aman & Dukungan Penuh 3 Tingkat:** Dilengkapi toolbar **`Simpan Cadangan`**, **`Kembalikan ke 6 Menu Default`** (mencadangkan susunan lama otomatis sebelumnya), **`Pulihkan Cadangan Menu`**, pemilih cepat Menu Utama WP, tautan **`Modif Manual WP`**, serta dukungan penataan & rendering **Mega Menu 3 Tingkat** (*Kategori + Sub-Item Lv.3* berindentasi emas di mode Terang & Gelap).
> - **Pengingat Direktori Komunitas per Rilis (Belum Terdaftar):** Satker yang belum mendaftar otomatis mendapat ajakan 1x setiap kenaikan versi baru (dengan tombol *Tutup (Nanti)*, *Jangan tampilkan lagi*, serta diagnostik bila ping keluar hosting gagal), sementara satker terdaftar tidak terganggu.
> - **Piagam Tata Kelola, Lisensi Gratis (MIT) & Anti-Penyalahgunaan (Anti-Phishing) (`v2.6.3`):** Kartu tata kelola resmi di tab **Keamanan & Akses** (verifikasi live domain **`.go.id`**, status HTTPS, `/.well-known/security.txt`, jalur eskalasi), kolofon admin, klausul legal footer publik, serta panduan resmi [`docs/PANDUAN-KEAMANAN-WEB-CSP-API.md`](docs/PANDUAN-KEAMANAN-WEB-CSP-API.md) & [`docs/PANDUAN-ADMIN-PA-SINOVA.pdf`](docs/PANDUAN-ADMIN-PA-SINOVA.pdf).
> - **Pill Versi Tunggal (`v3.0`) + Codename Generasi (`v3.0 — Canopus`) + Cek Pembaruan:** Sorot pill versi di pojok kanan atas SINOVA Hub untuk melihat daftar singkat pembaruan, atau klik untuk cek pembaruan dari GitHub (tanpa tulisan versi ganda).
> - **Arsitektur 4 Zona + 3 Preset 1-Klik & Cadangan Otomatis:** Atur Beranda lewat preset **`bento_v3`**, **`citizen_v3`**, **`magazine_v3`**, atau **`classic_v2`** di **SINOVA Hub → Tampilan Beranda** dengan pencadangan otomatis sebelum menerapkan preset, **Hero Split Slider** (`hero_slider`), kontrol ukuran & layout **Berita Satker** (`compact`/`normal`/`large`, `grid`/`bento`), feed pusat `[pa_central_feeds]` (MA RI, Badilag, opsional **PTA**), serta Pojok Edukasi `[pa_sinova_articles]`.
> - **Menu Mobile Solid Kontras Tinggi & Bebas Tumpang Tindih:** Panel drawer *emerald* solid (`#032d20`), tombol hamburger emas kontras tinggi, perluasan sub-menu tanpa menutup drawer, serta perbaikan klik tab MA RI/Badilag pada mode **CSP Strict / Trusted Types** (bebas `innerHTML`).
> - **Arsip Dokumen Dual-View (*Slot Visual per Modul* & *Daftar Tabel*) + Smart Periode:** Kelola arsip per bidang/modul/tahun layaknya folder dengan tombol **`+ Upload [Periode]`**, pilihan Modul/Tahun/Sub-Kelompok tetap tersimpan saat upload bertahap (`Periode` otomatis maju ke slot berikutnya), peringatan timpa slot, deteksi modul/arsip lama saat *Edit*, serta tombol *Collapse All* & *Tabs Tahun* di halaman laporan publik agar tetap ringkas meskipun sudah ada arsip tahun sebelumnya maupun jadwal 2027.
> - **Survei SKM, SPAK & SPKP Gabungan + Pembaruan Cepat Survei (`Survelag`):** Mendukung unggah 1 PDF **Laporan Survei Gabungan (SKM, SPAK & SPKP)** maupun file terpisah (kotak SPAK/SPKP kosong otomatis disembunyikan), plus menu **Survei SKM/SPAK/SPKP** di SINOVA Hub yang bisa langsung menempel hasil rekap *Survelag*, konversi skala `0–4` ke `25–100`, menampilkan grafik tren SVG, dan memperbarui kartu survei Beranda sekaligus.
> - **Bagan Struktur Organisasi (`[pa_struktur_organisasi]`) & Kustomisasi Bebas Beranda/Menu:** Atur bagan struktur (upload gambar dengan *fallback* ilustrasi dummy SVG resmi, otomatis dari data pegawai, atau HTML kustom), edit langsung kartu *Pintasan Layanan* & *Direktori Dokumen* beserta ikon/gambarnya, tempel HTML kustom bebas di blok Beranda & **Sematan Iframe / HTML Menu** tanpa tertimpa saat update GitHub, serta fitur **Auto-Increment `Urutan` (+10)** dan *sticky Jenis* pada Data Operasional.
> - **Proteksi Anti-AI Crawler Bot 3-Lapis (Khusus IT) & Kompatibilitas PHP 8.1–8.4:** Tersedia di **Keamanan & Akses Admin** untuk memblokir bot scraper AI/SEO agresif (*Bytespider, GPTBot, ClaudeBot, CCBot, SemrushBot*, dll.) di level **`.htaccess`**, **Early PHP Cache**, **`robots.txt`**, dan pembatasan flooding `/?s=` agar CPU & *Entry Processes* hosting tetap rendah—tanpa memblokir *Googlebot, Bingbot, Lighthouse, JuruWebsite*, maupun pratinjau WhatsApp/Telegram. Kompatibel penuh mulai **PHP 8.1 hingga PHP 8.4**.
> - **Menu `Sematan Iframe Menu` + Mode Link / Iframe di `Kelola Menu & Sub-Menu`:** Admin dapat mengubah menu atau sub-menu mana pun (termasuk *Statistik Perkara*, *Direktori Putusan*, dll.) menjadi **Link Luar (Tab Baru)**, **Iframe Portal (Anti-Block)**, maupun **HTML Kustom Bebas**.
> - **Anti-Blokir CSP `frame-src` (`*.go.id` + Elementor/Gutenberg/Uncached):** Domain resmi (`https://*.go.id`, `https://*.mahkamahagung.go.id`, `https://*.badilag.net`) serta seluruh URL iframe HTTPS dari konten halaman, `[pa_iframe]`, `_elementor_data`, *synced block*, *widget*, dan blok Beranda otomatis diizinkan **bahkan saat admin login/tanpa cache**.
> - **Statistik Perkara Kronologis & 12 Bulan Penuh:** Urutan periode otomatis terbaru→terlama (Januari–Desember, Triwulan, Semester) dengan filter tahun di halaman `[pa_statistik_perkara]`, **Sisa Perkara Terkini** selalu membaca bulan terbaru, panel Beranda menampilkan hingga **12 bulan terakhir**, serta tombol *Hapus Data Contoh* hanya menghapus entri contoh asli agar data yang sudah diubah operator tetap aman.
> - **Identitas Satker & Editor Footer 3 Kolom + Kelola Menu Visual:** Admin dapat mengubah judul kolom, menambah, menggeser, atau menghapus tautan footer langsung di **Identitas Satker & Footer**, serta mengatur menu utama & sub-menu dari **Kelola Menu & Sub-Menu**.
> - **Pengaturan Lanjutan (IT) Terpadu:** Menu **Desain Postingan & KangDevlp Builder**, **Setup Awal, Seeder & Migrasi**, serta **Keamanan Akun (MFA), FIM & Update** terpusat rapi dalam 1 panel IT.

---

## Pratinjau Tampilan

| Visual Builder `Edit with KangDevlp` (Drag & Drop + Double-Click) | Dashboard SINOVA v2.6.5 (Skor 3D + KPI Micro-Tilt) |
|---|---|
| ![Edit with KangDevlp Builder](docs/screenshots/kangdevlp-builder-v254.png) | ![Dashboard SINOVA v2.6.5](docs/screenshots/admin-dashboard-v254.png) |

| Pengaturan Lanjutan (IT) Terpadu & Panduan KangDevlp | Hero Split Modern, Foto Gedung & Strip KPI |
|---|---|
| ![Pengaturan Lanjutan IT](docs/screenshots/admin-pengaturan-it-v254.png) | ![Hero Split Modern & KPI](docs/screenshots/beranda-hero-kpi.png) |

| Jadwal Sidang, Statistik Perkara 12 Bulan & 4 Berita | Beranda Lengkap Mode Terang |
|---|---|
| ![Statistik Perkara 12 Bulan & Berita](docs/screenshots/beranda-fitur-v25.png) | ![Beranda Mode Terang](docs/screenshots/beranda-light.png) |

| Direktori Putusan Hybrid & Cari Perkara | Arsip Dokumen Publik (LRA, DIPA, dll.) |
|---|---|
| ![Direktori Putusan Hybrid](docs/screenshots/direktori-putusan.png) | ![Arsip Dokumen Publik](docs/screenshots/modul-sinova.png) |

| Kelola Menu & Sub-Menu Visual (v2.5.6) | Desain & Tata Letak Beranda 12-Kolom (v2.5.6) |
|---|---|
| ![Kelola Menu & Sub-Menu](docs/screenshots/admin-kelola-menu.png) | ![Desain Beranda 12-Kolom](docs/screenshots/admin-beranda-grid.png) |

| Editor Footer 3 Kolom di Identitas Satker & Footer (v2.5.6) | Keamanan Akun (MFA), FIM SHA-256 & Update (v2.5.6) |
|---|---|
| ![Editor Footer 3 Kolom](docs/screenshots/admin-identitas-footer.png) | ![Keamanan & Update](docs/screenshots/admin-keamanan-login.png) |

| Jadwal Sidang & Sinkronisasi SIPP | Setup Awal, Wizard Migrasi Joomla & Mode Adopsi (v2.5.6) |
|---|---|
| ![Jadwal Sidang & SIPP](docs/screenshots/admin-jadwal-sidang.png) | ![Migrasi & Adopsi Situs Lama](docs/screenshots/admin-migrasi-adopsi.png) |

| Direktori Profil Pejabat & Pegawai + SIMTEPA | Sematan Iframe & Tautan Menu Portal (v2.5.6) |
|---|---|
| ![Profil Pejabat & Pegawai](docs/screenshots/profil-pegawai.png) | ![Sematan Iframe Menu](docs/screenshots/admin-sematan-iframe.png) |

---

## Fitur Utama

1. **Tampilan Publik Modern, Elegan & Berkarakter Satker (WCAG 2.2):** Pilihan **Hero Split Modern + Foto Gedung**, 4 motif watermark daerah ringan (*Geometris Islami, Batik Kawung, Songket, Polos*), 3 palet aksen kontras teruji, Header 2 baris + Logo & **Favicon kustom**, 6 Menu Utama standar, Pencarian Kilat `Ctrl+K`, Mode Terang/Gelap, Pita Info Layanan bergerak halus, Dock CCTV ACO fleksibel/dapat digeser, Kredit Footer ber-hover versi, **Ikon Media Sosial & Peta Kantor**, **Bagan Struktur Organisasi**, serta 6 aset dummy SVG bawaan siap pakai.
2. **Editor Grid Beranda 12 Kolom, Live SIPP, Penelusuran Perkara & Direktori Putusan:** Atur 20 jenis blok lewat **SINOVA Hub → Tampilan Beranda** (seret posisi & tarik ukuran), termasuk **Strip KPI 4 Indikator**, **Kustomisasi Kartu Layanan & Direktori Dokumen + HTML Kustom Bebas**, **Penelusuran Perkara Cepat (SIPP)**, **Inovasi Layanan Satker**, **Sematan Iframe**, **Gambar/Banner**, **Slider Infografis**, dan **Direktori Putusan Hybrid** (RSS MA RI + **Putusan Pilihan / Push SIPP** `POST /wp-json/pa-sinova/v1/sipp/push-decisions`).
3. **23 Modul Arsip Dokumen & Publikasi Lengkap:** Kelola LRA, DIPA, LKJiP, LIPA 7, Sisa Panjar, LHKPN, Survei Gabungan/Terpisah (PDF maks. 10 MB / Google Drive) dengan **Slot Visual per Modul + Daftar Tabel + Tabs Tahun & Accordion**, **Pembaruan Cepat Survei (Survelag)**, **Berita & Pengumuman Satker dengan foto otomatis**, **Pengumuman 3 Kolom** (Satker, RSS MA RI, Badilag), **Slider Foto**, **Galeri Video**, **Ucapan & Belasungkawa**, **Wilayah Yurisdiksi**, serta **Profil Pegawai lengkap dengan modal detail**.
4. **Dashboard Audit 3 Pilar Ber-Tab & 35 Kriteria:** Panel admin bersih dengan ikon `(i)` ringkas, tab Pilar 1/2/3 + lencana hijau saat 100%, dukungan deteksi **Elementor** + kutipan persis penanda `[LENGKAPI]` yang tersisa, ekspor bukti **CSV & JSON**, serta pembagian peran operator (`pa_kepaniteraan`, `pa_kesekretariatan`, `pa_humas`).
5. **Keamanan Berlapis Bawaan:** **Proteksi Anti-AI Crawler Bot 3-Lapis** (`.htaccess` + Early PHP + `robots.txt` + rate limit `/?s=`), CSP Nonce + Trusted Types, **MFA TOTP** (Google Authenticator/Aegis, QR dibuat lokal), **Sembunyikan URL Login Admin** (404 untuk `/wp-login.php`), Rate Limiter, WAF Anti-Judol, CAPTCHA offline / Turnstile, Rollback Update, dan *File Integrity Monitor (SHA-256)*.

---

## Memasang di Website Lama / Migrasi dari Joomla & WordPress (Tanpa Hapus Berita & Foto)

- **WordPress Lama (In-Place / Elementor / desain eksisting):** Saat mengaktifkan `dist/pa-sinova-starter.zip` di situs yang sudah berisi konten (> 2 pos / > 3 laman / page builder), **Mode Adopsi Situs Lama** otomatis aktif agar menu dan beranda tidak tertimpa. Klik **`Simpan Mode & Jalankan Seeder Aman`** di **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi** bila ingin mempertahankan desain lama, atau matikan Mode Adopsi lalu jalankan Seeder 1-Klik bila ingin beralih ke Beranda v2.5.6.
- **Pindah ke WordPress Baru (WP → WP):** Ekspor dari WP lama lewat **Tools → Export**, lalu di WP baru impor lewat **Tools → Import → WordPress** dengan **wajib mencentang `"Download and import file attachments"`** (pastikan situs lama masih online saat impor, atau pakai kloning penuh seperti *All-in-One WP Migration*).
- **Migrasi dari Joomla (1.5 s.d. 5.x):** Gunakan **`FG Joomla to WordPress`** (*Import media* + *Featured image: Intro/First image* aktif) atau **Wizard Migrasi Joomla → WordPress (1-Klik + Rollback)** di **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**. Apabila ada pos migrasi yang belum punya *Featured Image*, portal otomatis mengambil foto pertama di isi berita via `pa_portal_extract_post_thumb()`.  
  📖 Panduan lengkap beserta Skenario A/B dan solusi error umum: **[docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md](docs/PANDUAN-MIGRASI-JOOMLA-KE-WORDPRESS.md)**.

---

## Keamanan Penting & Integrasi Opsional

- **Panduan Resmi Pengaturan Lanjutan (IT):** Langkah lengkap konfigurasi **Content Security Policy (`Strict`/`Compat`/`Off`)**, **Domain Iframe Tambahan**, **HMAC-SHA256 REST API (8 Endpoint)**, **Cloudflare Turnstile**, serta **Slug Login Kustom** terdokumentasi pada **[docs/PANDUAN-KEAMANAN-WEB-CSP-API.md](docs/PANDUAN-KEAMANAN-WEB-CSP-API.md)**.
- **MFA TOTP & Sembunyikan Login Admin:** Aktifkan di **SINOVA Hub → Keamanan & Akses** / **Pengaturan Lanjutan (IT)**.  
  *Pemulihan darurat bila lupa URL login / kehilangan perangkat MFA:* tambahkan `define('PA_DISABLE_CUSTOM_LOGIN', true);` atau `define('PA_DISABLE_CUSTOM_MFA', true);` di `wp-config.php`.
- **Hardening Apache (`.htaccess`):** Contoh aturan kompresi, Anti-AI Crawler Bot, & keamanan produksi tersedia di [.htaccess.hardened.example](.htaccess.hardened.example).
- **Integrasi Aplikasi Internal Laravel (Opsional):** Folder `laravel-sinova-panel/` menyediakan modul Laravel + Inertia Vue 3 untuk unggah dokumen dari jaringan internal kantor (samakan `SINOVA_WP_SECRET_KEY` di `.env` Laravel dengan Secret Key HMAC di **SINOVA Hub**).
- **Daftar Periksa Sebelum Online:** Pastikan domain `.go.id` sudah memakai **HTTPS/SSL**, **Settings → Reading → Search Engine Visibility** tidak dicentang, dan skor **Dashboard 3 Pilar ≥ 90**.

---

## Struktur Repositori

```text
├── dist/pa-sinova-starter.zip             # Paket plugin WordPress siap upload (1-klik)
├── version.json                           # Manifest versi untuk Update 1-Klik dari GitHub
├── CHANGELOG.md                           # Riwayat rilis lintas generasi (Altair -> Baham -> Canopus -> Dubhe)
├── wordpress-mu-plugins/                  # 12 file inti PHP + assets/ (CCTV ACO & 6 aset dummy SVG)
├── wordpress-plugin-wrapper/              # Pembungkus plugin standar WP + anti-bentrok
├── wordpress-templates/                   # Referensi template HTML Beranda
├── scripts/build-plugin-zip.sh            # Skrip pembuat ulang dist/pa-sinova-starter.zip
├── scripts/sipp-push-example.php          # Contoh skrip push otomatis jadwal sidang dari SIPP lokal
├── docs/                                  # Buku Panduan Admin (PDF & MD), Panduan CSP & API, Migrasi Joomla, & Screenshot
├── cloudflare-directory-worker/           # Endpoint & dashboard Cloudflare Workers (Opt-In sukarela)
└── laravel-sinova-panel/                  # Opsional: integrasi panel internal Laravel
```

---

## Direktori Komunitas PA SINOVA (Opt-In Sukarela — Default Nonaktif)

Untuk membantu pengembang memantau sebaran versi secara sehat dan transparan tanpa membebani situs satker:
- **100% Opt-In (Default OFF) + Pengingat Rilis Baru:** Plugin **tidak pernah** mengirim ping atau data situs sebelum Administrator mengklik **`Setuju & Daftarkan`** di SINOVA Hub (atau tab **Keamanan**). Bagi satker yang belum mendaftar dan sempat menutup ajakan pada versi sebelumnya, pengingat otomatis muncul 1x kembali setiap kali naik versi rilis baru (tersedia pilihan **Tutup (Nanti)** atau **Jangan tampilkan lagi**).
- **Hanya 4 Metadata Publik:** Jika diaktifkan, situs mengirim pembaruan 1x seminggu & saat upgrade berisi `satker_name`, `domain`, `version`/`build`/`runtime_mode`, serta `php_version`/`wp_version` (host `localhost`/`*.local` otomatis dilewati). **Tidak pernah** mencatat alamat IP, kredensial, isi database perkara, maupun akses kendali jarak jauh.
- **Kode Sumber Terbuka & Opt-Out 1-Klik:** Seluruh logika penerima di Cloudflare Workers tersedia terbuka di [`cloudflare-directory-worker/worker.js`](cloudflare-directory-worker/worker.js), dan admin satker dapat membatalkan serta menghapus entri satker kapan saja dengan 1 klik di tab **Keamanan**.

---

## Piagam Tata Kelola, Lisensi Gratis (MIT) & Anti-Penyalahgunaan (Anti-Phishing)

| Pasal | Prinsip Tata Kelola | Ketentuan Operasional |
| :--- | :--- | :--- |
| **01** | **Gratis & Terbuka (Lisensi MIT)** | Starter Kit PA SINOVA dirilis gratis tanpa biaya lisensi atau langganan komersial untuk satuan kerja peradilan, dengan kewajiban mempertahankan pemberitahuan hak cipta dan isi [`LICENSE`](LICENSE). |
| **02** | **Larangan Phishing, Penipuan & Eksploitasi Ilegal** | Dilarang keras memakai kode, desain antarmuka, logo, atau nama satuan kerja Pengadilan Agama untuk situs tiruan (*phishing*), pungutan/penipuan biaya perkara, penyebaran malware, muatan judi daring, atau keuntungan pribadi ilegal atas nama instansi/pengembang. |
| **03** | **Keaslian Portal Resmi (`.go.id`)** | Website resmi Pengadilan Agama hanya beroperasi pada domain terverifikasi pemerintah **`.go.id`**. Tab **Keamanan & Akses** menyediakan verifikasi status domain aktif secara langsung serta endpoint RFC 9116 `/.well-known/security.txt`. |

> [!IMPORTANT]
> **Eskalasi Pelaporan Penyalahgunaan / Situs Tiruan:** Apabila ditemukan situs tiruan atau indikasi *phishing* yang mengatasnamakan Pengadilan Agama atau PA SINOVA, segera dokumentasikan URL serta bukti tangkapan layar lalu eskalasikan melalui:
> **Admin TI Satker** · **Gov-CSIRT / BSSN** · **PANDI / Registrar Domain** · **Komdigi ([aduankonten.id](https://aduankonten.id))** · **Google Safe Browsing**.

---

## Apresiasi & Kontribusi Satker

Pengembangan dan penyempurnaan pada **PA SINOVA v3.0 — Canopus** merupakan hasil masukan berharga, pelaporan kasus lapangan, serta kolaborasi pengujian dari admin dan pengelola IT berbagai satuan kerja Pengadilan Agama, khususnya:

- **PA Jakarta Barat** · **PA Painan** · **PA Mimika** · **PA Talu** · **PA Muara Teweh** · **PA Bintuhan** · **PA Mojokerto** · **PA Sumedang** · serta **seluruh satuan kerja Pengadilan Agama lainnya** di lingkungan Peradilan Agama Mahkamah Agung RI.

Setiap masukan membantu menjaga PA SINOVA tetap aman untuk pembaruan berulang, ringan di server hosting, dan relevan dengan kebutuhan nyata di lapangan.
