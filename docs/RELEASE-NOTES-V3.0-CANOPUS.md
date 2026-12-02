# Panduan & Naskah GitHub Releases — PA SINOVA (`Altair`, `Baham`, `Canopus`)

Dokumen ini berisi naskah resmi siap salin untuk **mengedit judul & catatan rilis lama** (`v1.0 — Altair` dan `v2.6.5 — Baham`) serta **menerbitkan rilis baru** (`v3.0 — Canopus`) di halaman **GitHub Releases**.

> [!CAUTION]
> **Aturan Mutlak Kompatibilitas Situs Lama (`v1.x` dan `v2.6.5`):**
> 1. **JANGAN mengubah nama Git Tag** lama saat mengedit rilis di GitHub UI (biarkan tag lama tetap `v1.0`, `v2.6.5`, dst.).
> 2. **JANGAN menghapus atau mengganti nama file `.zip`** pada aset rilis lama agar tautan unduhan langsung dan hitungan statistik download tetap utuh.
> 3. **Hanya ubah kolom *Release title* dan *Release notes*** pada rilis lama. Situs satker tetap membaca nomor versi numerik asli (`Version:` di `style.css` / `pa-sinova-starter.php`) secara akurat tanpa merusak deteksi update maupun cache-busting.

---

## Bagian 1 — Panduan & Teks Edit Rilis Lama (Judul & Catatan Saja)

### A. Rilis Lama `v1.0` (Altair — Generasi Fondasi)
- **Git Tag (JANGAN DIUBAH):** biarkan tag asli (misal `v1.0`) tetap sama.
- **Asset `.zip` (JANGAN DIUBAH):** biarkan nama file `.zip` asli tanpa unggah ulang/hapus.
- **Release Title:**
```text
v1.0 — Altair
```
- **Release Notes (salin tempel ke bagian atas catatan rilis `v1.0`):**
```markdown
## Generasi Fondasi (`v1.0 — Altair`)

Rilis fondasi awal **PA SINOVA Starter Kit** untuk portal resmi Pengadilan Agama (kerangka standar halaman wajib satker, struktur 6 menu utama, serta seeder awal konten publik).

> **Catatan Riwayat & Kompatibilitas:** Pembaruan judul rilis ini hanya untuk penandaan generasi pada dokumentasi GitHub. **Tag Git, nomor versi numerik tema/plugin (`1.0`), serta berkas `.zip` asli tidak diubah** sehingga deteksi versi situs lama tetap berjalan normal.
>
> Untuk pengalaman mobile terbaru dan arsitektur **4 Zona** tanpa menghapus data lama, disarankan melakukan upgrade ke **`v3.0 — Canopus`**.
```

---

### B. Rilis Lama `v2.6.5` (Baham — Generasi Penyempurnaan)
- **Git Tag (JANGAN DIUBAH):** `v2.6.5`
- **Asset `.zip` (JANGAN DIUBAH):** biarkan berkas `.zip` aset rilis `v2.6.5` apa adanya.
- **Release Title:**
```text
v2.6.5 — Baham
```
- **Release Notes (salin tempel ke bagian atas catatan rilis `v2.6.5`):**
```markdown
## Generasi Penyempurnaan (`v2.6.5 — Baham`)

Puncak generasi **Baham** (`v2.x – v2.6.5`) yang menghadirkan menu mobile lebih rapi, fitur Peta Wilayah Yurisdiksi, pengelompokan otomatis Kecamatan pada tabel Yurisdiksi (*merge cell* `rowspan`), Dashboard Skor 3D, Piagam Anti-Phishing, Panduan Resmi CSP/API, serta sistem Update 1-Klik & Self-Heal dari GitHub.

> **Catatan Riwayat & Kompatibilitas:** Penambahan nama generasi **`Baham`** hanya bersifat informatif pada judul/catatan rilis GitHub. **Tag Git `v2.6.5`, versi numerik plugin/tema `2.6.5`, dan aset `.zip` tidak diubah**, sehingga pembaruan maupun cache-busting pada situs `v2.6.5` yang sedang berjalan tetap 100% utuh dan konsisten.
>
> Situs pada versi **`v2.6.5`** dapat langsung meningkatkan versi ke **`v3.0 — Canopus`** secara aman melalui **Update 1-Klik di SINOVA Hub** tanpa kehilangan tata letak maupun pengaturan satker yang sudah ada.
```

---

## Bagian 2 — Naskah Rilis Baru `v3.0 — Canopus`

- **Git Tag Baru:** `v3.0`
- **Release Title:**
```text
v3.0 — Canopus
```
- **Release Body Lengkap (siap salin langsung ke GitHub Release `v3.0`):**

```markdown
## Ringkasan Generasi (`v3.0 — Canopus` · Generasi Sekarang)

**PA SINOVA v3.0 — Canopus** menandai dimulainya generasi baru arsitektur portal resmi Pengadilan Agama yang berfokus pada **rombak total kenyamanan akses perangkat seluler (mobile)** dan penyederhanaan informasi melalui pendekatan **4 Zona Layanan**: mengantar masyarakat menemukan layanan utama dan pengumuman lokal secepat mungkin di layar pertama, sambil tetap menata berita satker, artikel edukasi hukum, serta informasi terpusat MA RI / Badilag / PTA secara tertib, seragam, dan ringan diakses.

---

## Sorotan Utama

### 1. Perbaikan Total Menu & Sub-Menu Mobile (Astra & Block Theme)
- Mengatasi bug teks menu mobile yang tidak terlihat (teks putih di atas latar `#FFFFFF` inline Astra) dengan panel drawer **emerald gelap solid (`#032d20`)** ber-kontras tinggi serta tombol menu hamburger berwarna emas yang jelas terbaca.
- Mengetuk menu induk yang memiliki sub-menu kini memperluas sub-menu dengan mulus (tidak lagi menutup drawer), serta merapikan posisi widget apung aksesibilitas (`#pa-a11y-dock`) dan asisten (`#pa-aco-float`) agar tidak menutupi header atau menu yang terbuka.

### 2. Perbaikan Klik Tab Pengumuman MA RI & Badilag pada CSP Strict
- Memperbaiki bug di beberapa satker (seperti mode *CSP Strict* / *Trusted Types*) di mana tab pengumuman **MA RI** dan **Badilag** tidak merespons klik akibat galat `TrustedHTML` pada penggunaan `innerHTML`.
- Seluruh manipulasi DOM frontend kini ditulis ulang menggunakan API DOM murni bebas `innerHTML` disertai isolasi kesalahan (`safeInit`) per komponen agar satu modul tidak pernah menghentikan fitur interaktif lain.

### 3. Harmoni Tata Letak 4 Zona & Preset 1-Klik (`SINOVA Hub -> Tampilan Beranda`)
- Mendukung pola **4 Zona Terstruktur**:
  - **Zona 1:** Pintasan Layanan Cepat (2 kolom rapi di layar HP).
  - **Zona 2:** Berita Lokal, Pengumuman Satker, & Agenda.
  - **Zona 3:** Kabar Pusat Terintegrasi (**MA RI**, **Badilag**, plus opsi baru **PTA / Pengadilan Tinggi Agama** melalui pengaturan `rss_pta_url`).
  - **Zona 4:** Pojok Edukasi & Artikel Hukum via shortcode baru **`[pa_sinova_articles]`** dan **`[pa_central_feeds]`**.
- Disediakan **3 Preset 4 Zona v3.0** (`bento_v3`, `citizen_v3`, `magazine_v3`) plus opsi **`classic_v2`**, lengkap dengan **cadangan otomatis** sebelum reset/terapkan preset serta tombol **Pulihkan Tata Letak Sebelumnya**.

### 4. Slider Media Hero Split, Zoom Foto, Logo Transparan, Jadwal 1 Baris & Footer Ringkas
- **Hero Split Slider (`hero_slider`) & Zoom Halus:** Mendukung beberapa slide foto gedung/layanan dengan pergantian otomatis (`autoplay_sec`), ditambah efek zoom halus saat kursor menyorot foto gedung, foto pimpinan, maupun foto pegawai.
- **Logo PNG Menyatu Transparan (`logo_bg_style`):** Logo resmi berlatar transparan otomatis tampil menyatu berwibawa dengan latar header/footer (opsional pilih mode Transparan, Kaca Halus, atau Kotak Putih Klasik).
- **Jadwal Sidang 1 Baris + Auto-Fit Layar SIPP (`fit_mode`):** Label **LIVE SIPP / LIVE PTSP** tampil 1 kali saja dalam 1 baris sejajar tanggal dan tombol **Layar Penuh ↗**, dilengkapi skala otomatis agar layar SIPP tidak terlalu besar atau terpotong.
- **Footer Tengah Ringkas & Kontrol Efek Scroll (`home_scroll_fx`):** Keterangan sorot versi di footer dibuat singkat dan dapat dikustomisasi penuh serta ditempatkan di tengah agar tidak tertutup tombol **Aksesibilitas**, ditambah 4 mode efek scroll/parallax GPU ringan (`subtle`, `parallax`, `reveal`, `off`).
- **Kontrol Ukuran Berita Satker (`news` & `[pa_sinova_latest_posts]`):** Tersedia pilihan ukuran kartu (`compact` 16:9, `normal`, `large`) dan gaya tata letak (`grid` maupun `bento`).

### 5. Performa Web Modern, Cache LiteSpeed, Auto-WebP & `/llms.txt`
- **Cache Server & Browser:** Dukungan header `X-LiteSpeed-Cache-Control` otomatis untuk halaman publik anonim, aturan `.htaccess` `# BEGIN PA SINOVA SPEED` (`CacheLookup on` & caching aset 1 tahun), serta pemisahan CSS/JS publik ter-minifikasi ke berkas statis (`wp-content/cache/pa-assets/`).
- **Auto-WebP & Preload LCP:** Pengoptimal gambar lokal otomatis via GD (`pa_sinova_optimize_local_image_url()`) untuk foto Hero, Berita, Pengumuman, Pimpinan, dan Logo satker + dimensi `width`/`height` eksplisit dan `<link rel="preload" as="image">`.
- **Fasad Tunda Live SIPP & Standar Discoverability:** Iframe `Slide_sidang` ditunda pemuatannya lewat fasad interaktif hingga pengunjung menggulir/berinteraksi, plus endpoint `/llms.txt` dan pengalihan `/sitemap.xml` → `/wp-sitemap.xml`.

### 6. Sistem Generasi Bintang Aman-Updater & Pengingat Prinsip Portal
- Penamaan codename bintang (`Altair` -> `1.x`, `Baham` -> `2.x`, `Canopus` -> `3.x`, `Dubhe` -> `4.x`) dipetakan langsung melalui `pa_sinova_version_codename()` dan `pa_sinova_format_version_label()` dengan versi numerik tetap `'3.0'`.
- Menambahkan pengingat filosofi portal satu kali bergaya ketik halus pada header SINOVA Hub serta perbaikan fallback `manifest.webmanifest` (`?pa_manifest=1`) untuk server dengan permalink `index.php`.

### 7. Keamanan Rantai Pasok Ed25519, Infografis Layanan Bawaan, Peta URL & Aksesibilitas 100
- **Signed Update 1-Klik (`Ed25519` + `SHA-256`):** Manifes rilis `version.json` ditandatangani secara kriptografis di luar repositori dan diverifikasi bersama digest `files_sha256` tiap berkas sebelum menimpa instalasi satker, dilengkapi berkas `dist/CHECKSUMS.sha256` serta panduan keamanan [`SECURITY.md`](../SECURITY.md).
- **5 Infografis Edukasi SVG & Ekspor `SINOVA-URL-MAP.csv`:** Paket rilis kini membawa 5 infografis layanan publik lokal (*Alur Berperkara*, *Layanan Disabilitas*, *Prodeo & Posbakum*, *Panjar Biaya*, *Pengaduan SIWAS*) melalui shortcode `[pa_sinova_flyer]` plus tombol **Peta URL (.csv)** di Dasbor SINOVA Hub untuk mempercepat input penilaian 35 kriteria.
- **Peningkatan Aksesibilitas WCAG 2.2 AA & Pengujian Otomatis:** Melengkapi `aria-label` progres perkara, target sentuh panah menu `24×24px`, label pencarian `Ctrl+K`, serta menambahkan suite pengujian otomatis PHP (`scripts/run-tests.php` & GitHub Actions CI) guna mencegah regresi lintas versi PHP.

---

## Catatan Kompatibilitas & Migrasi dari `v2.6.5` (Baham)

- **100% Aman & Non-Destruktif (Zero Overwrite):** Satker yang sudah menyesuaikan tata letak `Tampilan Beranda`, menu kustom, berita, dokumen kepatuhan, maupun identitas satker pada `v1.x` atau `v2.6.5` **tidak akan ditimpa** saat memperbarui ke `v3.0`. Susunan blok kustom yang sudah tersimpan tetap dipertahankan secara utuh.
- **Cara Upgrade dari `v2.6.5` (atau `v2.2.0+`):**
  1. Buka **Dashboard WordPress -> SINOVA Hub**.
  2. Klik pill versi di pojok kanan atas atau banner pembaruan **`Update 1-Klik ke v3.0`**.
  3. Apabila ingin mencoba tata letak 4 Zona baru di kemudian hari, buka **`SINOVA Hub -> Tampilan Beranda`** dan pilih salah satu preset (tata letak lama otomatis dicadangkan 1 klik sebelum diterapkan).
- **Sub-Menu Publikasi & SK Dirjen Badilag:** Tiga sub-menu bawaan **Berita & Publikasi** (*Pengumuman MA RI & Badilag*, *MoU*, *Berita & Artikel*) tetap dipertahankan selaras dengan standar ringkas navigasi, sementara laman **Artikel & Edukasi Hukum** (`artikel-hukum`) bersifat opsional pada Zona 4 agar menu tetap ringkas dan tidak membludak.

---

## Roadmap Singkat ke `v4.0 — Dubhe` (Generasi Masa Depan)

1. **Interoperabilitas Layanan Lintas-Satker:** Penyeragaman skema API agenda persidangan, capaian kinerja, dan direktori informasi publik tervalidasi.
2. **Audit Aksesibilitas & Performa Berkelanjutan:** Pemantauan Web Vitals nyata (*Core Web Vitals*) dan pemeriksaan kontras WCAG 2.2 AA otomatis per pembaruan konten.
3. **Arsitektur Blok Generasi Berikutnya:** Ekspansi dukungan pola blok WordPress modern secara penuh tanpa memutus kompatibilitas data dari `v3.0 — Canopus`.
```
