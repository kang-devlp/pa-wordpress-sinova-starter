# Panduan Praktis Admin WordPress & PA SINOVA Starter Kit (v2.6.3)

**Versi Dokumen:** `v2.6.3` · **Acuan Standar:** SK Dirjen Badilag 2722/2026 & SK KMA 2-144/2022 · **Kebutuhan:** WordPress 6.2+ (PHP 8.1–8.4) & Tema Gratis Astra.  
📥 **Unduh Versi Cetak A4 (PDF):** [`PANDUAN-ADMIN-PA-SINOVA.pdf`](PANDUAN-ADMIN-PA-SINOVA.pdf) · 🛡️ **Panduan Khusus IT (CSP, HMAC API, Turnstile & Login Kustom):** [`PANDUAN-KEAMANAN-WEB-CSP-API.md`](PANDUAN-KEAMANAN-WEB-CSP-API.md)

Panduan ini disusun khusus untuk **Admin Website, Tim IT, Operator Humas, Kepaniteraan, dan Kesekretariatan** di satuan kerja Pengadilan Agama agar memahami dengan jelas mana pekerjaan yang dilakukan lewat menu standar WordPress dan mana yang dikelola di panel **SINOVA Hub**.

---

## Daftar Isi

1. [Bab 1: Mengenal Cara Kerja WordPress & PA SINOVA](#bab-1-mengenal-cara-kerja-wordpress--pa-sinova)
2. [Bab 2: Bedanya Pos (Post) vs Laman (Page)](#bab-2-bedanya-pos-post-vs-laman-page)
3. [Bab 3: Panduan Tambah & Edit Berita / Pengumuman (Pos)](#bab-3-panduan-tambah--edit-berita--pengumuman-pos)
4. [Bab 4: Panduan Tambah & Edit Halaman Tambahan (Laman) & KangDevlp Builder](#bab-4-panduan-tambah--edit-halaman-tambahan-laman--kangdevlp-builder)
5. [Bab 5: Kelola Menu Utama, Sub-Menu & Sematan Iframe Portal](#bab-5-kelola-menu-utama-sub-menu--sematan-iframe-portal)
6. [Bab 6: Mengoperasikan Panel SINOVA Hub Sehari-hari & Pembaruan v2.6.x](#bab-6-mengoperasikan-panel-sinova-hub-sehari-hari--pembaruan-v26x)
7. [Bab 7: Checklist Rutin Admin & Solusi Cepat Masalah Umum (FAQ)](#bab-7-checklist-rutin-admin--solusi-cepat-masalah-umum-faq)
8. [Bab 8: Pengaturan Keamanan Web (CSP, HMAC API, Turnstile, Login) & Piagam Anti-Phishing](#bab-8-pengaturan-keamanan-web-csp-hmac-api-turnstile-login--piagam-anti-phishing)

---

## Bab 1: Mengenal Cara Kerja WordPress & PA SINOVA

Bayangkan website Pengadilan Agama seperti sebuah **gedung kantor baru**:
- **WordPress** = **Bangunan utama gedung kantor** (pondasi, pintu, listrik, dan ruangannya).
- **Tema Astra** = **Cat gedung, jendela, dan kerangka tampilan luar** agar rapi di layar desktop maupun ponsel.
- **Plugin PA SINOVA** = **Paket sistem dan perlengkapan kantor lengkap**: lobi digital (Beranda), lemari arsip dokumen transparansi, layar jadwal sidang SIPP, penunjuk arah 6 menu utama, hingga pengamanan gedung berlapis.

### 1.1 Pembagian Menu di WP Admin

- **Menu Bawaan WordPress:** `Pos (Posts)` untuk Berita & Pengumuman; `Laman (Pages)` untuk halaman statis/tambahan; `Media` untuk galeri gambar/PDF; `Tampilan (Appearance)` untuk memilih tema `Astra`; `Pengguna (Users)` untuk mengelola akun admin & operator.
- **Menu Khusus `SINOVA Hub`:** `Dashboard SINOVA` (Audit 3 Pilar & 35 Kriteria), **Konten & Beranda** (`Tampilan Beranda`, `Kelola Menu & Sub-Menu`, `Sematan Iframe Menu`, `Identitas Satker & Footer`), **Publikasi** (`Survei SKM/SPAK/SPKP`, `Slider Beranda`, `Inovasi Layanan`, `Galeri Video`, `Ucapan & Belasungkawa`), **Dokumen** (`Arsip Dokumen`), **Kepaniteraan** (`Jadwal Sidang`, `Putusan Pilihan`, `Panggilan Ghaib`, `Statistik Perkara`), **Kesekretariatan** (`Pejabat & Pegawai`, `Wilayah Yurisdiksi`, `Bagan Struktur`), dan **Sistem & IT** (`Pengaturan Lanjutan (IT)`, `Desain Postingan & Builder`, `Setup & Migrasi`, `Keamanan & Akses`).

### 1.2 Pembagian Peran Operator Satker

| Peran (Role) | Tugas Utama Sehari-hari | Akses di SINOVA Hub |
| :--- | :--- | :--- |
| **`Administrator`** | Tim IT / Pengelola penuh (Beranda, Menu, Identitas Satker, User, CSP/API/Login, & Update Plugin). | Seluruh tab & fitur penuh |
| **`pa_humas`** | Berita & Pengumuman (*Pos*), Slider Beranda, Inovasi Layanan, Galeri Video, Ucapan. | Dashboard, Publikasi, Data Operasional, MFA akun sendiri |
| **`pa_kepaniteraan`** | Jadwal Sidang, Putusan Pilihan, Panggilan Ghaib, Statistik Perkara, & arsip dokumen kepaniteraan. | Dashboard, Publikasi/Data Kepaniteraan, Arsip Dokumen, MFA |
| **`pa_kesekretariatan`** | Profil Pejabat & Pegawai, Wilayah Yurisdiksi, Bagan Struktur, serta arsip LRA, DIPA, LKJiP, LHKPN, SAKIP, dll. | Dashboard, Data Kesekretariatan, Arsip Dokumen, MFA |

> [!TIP]
> Selalu akhiri perubahan tata letak Beranda atau Menu dengan tombol **Simpan** lalu klik **Bersihkan Cache** di pojok kanan atas SINOVA Hub, kemudian periksa hasil di jendela browser **Incognito**.

---

## Bab 2: Bedanya Pos (Post) vs Laman (Page)

| Aspek | Pos (Post) — Berita & Pengumuman | Laman (Page) — Halaman Tetap |
| :--- | :--- | :--- |
| **Sifat Informasi** | Berkala / terikat tanggal terbit (*timely*). | Menetap / jangka panjang (*evergreen*). |
| **Kategori & Tag** | **Ya** (wajib pilih *Berita* atau *Pengumuman*). | **Tidak** (memakai struktur induk/anak & menu). |
| **Masuk ke Beranda?** | **Otomatis** masuk blok Berita Terkini atau Pengumuman. | **Tidak otomatis** — perlu ditautkan di **Kelola Menu & Sub-Menu**. |
| **Contoh di PA** | Pelantikan, apel pagi, sosialisasi PTSP, lelang, info libur. | Visi Misi, Alur Berperkara, Biaya Panjar, Halaman Layanan Posbakum. |

**Kapan tidak perlu bikin Pos maupun Laman?** Untuk arsip **LRA/DIPA/LKJiP/LIPA 7/Survei**, **Jadwal Sidang/Putusan/Ghaib/Statistik**, **Profil Pegawai/Yurisdiksi**, dan **Slider/Video**, input langsung lewat sub-menu **SINOVA Hub** agar tabel dan kartu halaman otomatis terbentuk.

---

## Bab 3: Panduan Tambah & Edit Berita / Pengumuman (Pos)

1. Buka **Pos → Tambah Pos Baru** (atau `+ Baru → Pos`).
2. Isi judul informatif (hindari huruf kapital semua).
3. Ketik isi berita dan tambahkan gambar pendukung. Bila menyalin dari Microsoft Word/WhatsApp, gunakan **`Ctrl + Shift + V`** (`Cmd + Shift + V` di Mac) agar format HTML kotor tidak ikut terbawa.
4. Pada panel kanan tab **Pos → Kategori**, centang **Berita** atau **Pengumuman** sesuai jenis publikasinya.
5. Pasang **Gambar Unggulan (*Featured Image*)** disarankan rasio `16:9` di bawah `300 KB` *(jika terlewat, PA SINOVA otomatis mengekstrak gambar pertama di isi berita sebagai fallback thumbnail)*.
6. Klik **Terbitkan**. Untuk mengubah atau menarik ke konsep (*Draft*), buka **Pos → Semua Pos**.

---

## Bab 4: Panduan Tambah & Edit Halaman Tambahan (Laman) & KangDevlp Builder

1. Buka **Laman → Tambah Laman Baru** untuk halaman baru, atau **Laman → Semua Laman** untuk mengedit halaman lama.
2. > [!CAUTION]
   > Pada halaman otomatis SINOVA (seperti *Beranda* berisi `[pa_sinova_beranda]`, `[pa_sinova_docs slug="lra"]`, `[pa_jadwal_sidang]`, `[pa_pegawai_grid]`), **jangan menghapus shortcode bertanda kurung siku `[...]`**. Kelola datanya melalui panel **SINOVA Hub**.
3. Untuk menyusun halaman visual modern tanpa Elementor, klik **Edit with KangDevlp**: seret atau klik ganda widget dari panel kiri ke kanvas (*Heading, Teks, Gambar, Grid 2–3 Kolom, Accordion FAQ, Embed PDF/Drive, Google Maps, Smart Iframe, Tabel Responsif, Arsip Dokumen, Widget Data PA*), lalu klik **Simpan & Terbitkan**.

![Visual Builder Edit with KangDevlp](screenshots/kangdevlp-builder-v254.png)

---

## Bab 5: Kelola Menu Utama, Sub-Menu & Sematan Iframe Portal

1. Buka **SINOVA Hub → Kelola Menu & Sub-Menu** untuk menambah item menu utama/sub-menu, mengubah label, mengubah angka urutan, atau mengganti tujuan item menu (`Laman WP Bawaan`, `Iframe Penuh`, `Iframe + Konten`, `HTML Kustom`, atau `Link Tab Baru`). Akhiri dengan **Simpan Semua Perubahan Menu**.

![Halaman Kelola Menu dan Sub-Menu](screenshots/admin-kelola-menu.png)

2. Untuk menyematkan aplikasi eksternal (misalnya *SIPP Web*, *e-PTSP*, *Survelag*, *Capaian Kinerja*), gunakan **SINOVA Hub → Sematan Iframe Menu**. Klik **Cek Status Iframe** untuk menguji apakah server tujuan mengizinkan sematan; bila server asal memblokir iframe, **Smart Iframe** otomatis menampilkannya sebagai kartu portal rapi dengan tombol buka di tab baru.

![Sematan Iframe dan Tautan Menu](screenshots/admin-sematan-iframe.png)

---

## Bab 6: Mengoperasikan Panel SINOVA Hub Sehari-hari & Pembaruan v2.6.x

![Dashboard 3 Pilar SINOVA Hub](screenshots/admin-dashboard-v254.png)

1. **Dashboard SINOVA (3 Pilar & 35 Kriteria):** Memantau skor kepatuhan **Pilar 1 Konten (60%)**, **Pilar 2 UI/UX & WCAG 2.2 (20%)**, dan **Pilar 3 Performa & Keamanan (20%)**, dilengkapi ekspor bukti **CSV & JSON**.
2. **Tampilan Beranda (Grid 12 Kolom):** Seret kartu blok, ubah lebar (`2–12` kolom), atur *Pita Teks Berjalan*, kartu layanan, hingga blok HTML kustom tanpa Elementor.

![Editor Grid 12 Kolom Tampilan Beranda](screenshots/admin-beranda-grid.png)

3. **Identitas Satker & Footer:** Mengatur nama satker, zona waktu (`WIB/WITA/WIT`), logo, favicon, foto gedung & sambutan Ketua, motif watermark, tautan SIPP/e-Court/Putusan3, media sosial, serta editor **Footer 3 Kolom** (termasuk badge versi dan klausul legal saat footer credit disorot).
4. **Pembaruan Fitur Penting `v2.6.0–v2.6.3`:**
   - **Slot Visual Arsip & Smart Periode:** Arsip dokumen memiliki tampilan *Slot Visual per Modul* dengan tombol `+ Upload [Periode]` otomatis maju ke slot berikutnya, peringatan timpa slot, serta *Collapse All* & *Tabs Tahun* di halaman laporan publik.
   - **Survei SKM/SPAK/SPKP Gabungan & Survelag:** Mendukung unggah 1 PDF laporan survei gabungan maupun terpisah, plus menu khusus input cepat hasil rekap *Survelag* (konversi otomatis skala `0–4` ke `25–100`) dan grafik tren SVG.
   - **Bagan Struktur Organisasi Kustom (`[pa_struktur_organisasi]`):** Mendukung unggah bagan gambar, bagan otomatis dari data pegawai, atau HTML kustom.
   - **Pill Versi Tunggal (`v2.6.3`) & Auto-Update 1-Klik Aman:** Klik pill versi di pojok kanan atas SINOVA Hub untuk mengecek rilis GitHub dan memperbarui seluruh modul inti tanpa menghapus konten atau pengaturan satker.
   - **Proteksi Anti-AI Crawler Bot 3-Lapis** (`.htaccess`, Early PHP WAF, `robots.txt` + rate limit `/?s=`) dan **Direktori Komunitas (100% Opt-In Sukarela)**.

---

## Bab 7: Checklist Rutin Admin & Solusi Cepat Masalah Umum (FAQ)

### 7.1 Checklist Operasional
- **Setiap publikasi:** Berita sudah masuk kategori *Berita/Pengumuman* + Gambar Unggulan; Laman baru sudah ditautkan ke Menu; perubahan Beranda/Menu diakhiri klik **Simpan** dan **Bersihkan Cache** lalu cek di Incognito.
- **Berkala mingguan/bulanan:** Pantau skor **Dashboard SINOVA ≥ 90**, verifikasi sinkronisasi **Jadwal Sidang SIPP** & **Pegawai**, periksa pembaruan di pill versi kanan atas, lakukan backup database `.sql`, dan pastikan status **FIM SHA-256** pada tab **Keamanan & Akses** bersih.

### 7.2 Solusi Cepat Masalah Umum

| Masalah | Solusi Cepat |
| :--- | :--- |
| **Grid Beranda sudah disimpan tapi halaman depan tetap tidak berubah** | Buka **SINOVA Hub → Tampilan Beranda**; bila muncul banner merah Elementor atau kuning Pos Terbaru, klik tombol **Aktifkan Beranda Dinamis (1-Klik)** lalu klik **Bersihkan Cache**. |
| **Setelah pasang plugin/widget pihak ketiga, tombol frontend tidak bisa diklik** | Buka **SINOVA Hub → Pengaturan Lanjutan (IT)**, ubah **Mode Keamanan CSP** ke **`Compat`**, simpan, lalu klik **Bersihkan Cache**. |
| **Laman baru tidak muncul di menu atas** | Tambahkan lewat **SINOVA Hub → Kelola Menu & Sub-Menu** lalu klik **Simpan Semua Perubahan Menu**. |
| **Lupa slug login kustom atau perangkat TOTP MFA hilang** | Tambahkan sementara `define('PA_DISABLE_CUSTOM_LOGIN', true);` atau `define('PA_DISABLE_CUSTOM_MFA', true);` di `wp-config.php`, masuk ke WP Admin, perbaiki pengaturan, lalu segera hapus kembali baris darurat tersebut. |

---

## Bab 8: Pengaturan Keamanan Web (CSP, HMAC API, Turnstile, Login) & Piagam Anti-Phishing

> 📖 **Rujukan Teknis Lengkap untuk Tim IT:** Baca dokumen khusus [`PANDUAN-KEAMANAN-WEB-CSP-API.md`](PANDUAN-KEAMANAN-WEB-CSP-API.md) untuk contoh perintah `curl`, rumus canonical signature HMAC-SHA256, dan daftar payload semua 8 endpoint REST.

![Pengaturan Lanjutan IT](screenshots/admin-pengaturan-it-v254.png)

### 8.1 Pengaturan Keamanan pada Tab `Pengaturan Lanjutan (IT)`

Menu **SINOVA Hub → Pengaturan Lanjutan (IT)** (khusus hak `Administrator`) mengelola 4 komponen utama:

1. **Mode Keamanan CSP & Domain Iframe Tambahan:**
   - Pilih **`Strict`** *(rekomendasi utama — Nonce + Strict-Dynamic + Trusted Types)*, **`Compat`** *(jika memakai plugin/Elementor lawas yang butuh `'unsafe-inline'` tanpa Trusted Types)*, atau **`Off`** *(hanya header keamanan dasar saat diagnosa sementara)*.
   - Isi **Domain Iframe Tambahan** (1 origin `https://...` per baris) apabila menyematkan aplikasi eksternal non-`.go.id`.
2. **Otentikasi HMAC Secret (REST API Gateway & Push SIPP):**
   - Centang **Generate Secret Key 64-karakter baru secara acak (kriptografis CSPRNG)** lalu simpan untuk mengaktifkan autentikasi 8 endpoint `/wp-json/pa-sinova/v1/*` (`ping`, `catalog`, `sipp/push-hearings`, `sipp/push-decisions`, `simtepa/push-staff`, `documents`, `upsert`, `delete`).
3. **Cloudflare Turnstile (Anti-Bot & Perlindungan Login):**
   - Masukkan **Turnstile Site Key** dan **Turnstile Secret Key** (`Managed`). Jika salah satunya kosong, halaman login otomatis memakai **CAPTCHA aritmetika HMAC lokal + Honeypot**.
4. **Penyamaran Alamat Login Admin (Custom Login Slug):**
   - Isi slug khusus (4–40 karakter huruf kecil, angka, tanda hubung `-`), uji login di jendela **Incognito** sebelum keluar, dan pastikan akses ke `/wp-login.php` serta `/wp-admin/` anonim mengembalikan status 404.

### 8.2 Piagam Tata Kelola, Lisensi Gratis (MIT) & Anti-Penyalahgunaan (Anti-Phishing)

Di bagian bawah tab **SINOVA Hub → Keamanan & Akses** (serta ringkasan pada footer publik dan kolofon admin), PA SINOVA menegaskan 3 prinsip integritas portal:

1. **Gratis & Terbuka (Lisensi MIT):** Kode PA SINOVA gratis tanpa biaya lisensi maupun langganan komersial untuk satuan kerja peradilan, dengan kewajiban mempertahankan pemberitahuan hak cipta dan ketentuan [`LICENSE`](../LICENSE).
2. **Larangan Keras Phishing, Penipuan & Eksploitasi Ilegal:** Dilarang menyalahgunakan kode, identitas visual, maupun nama Pengadilan Agama untuk situs tiruan (*phishing*), pungutan/penipuan biaya perkara, malware, promosi judi daring, atau manipulasi informasi publik. Pelanggar tunduk pada ketentuan hukum nasional (UU ITE & KUHP) dan pencabutan otoritas domain/akses.
3. **Verifikasi Domain Resmi `.go.id` & Eskalasi Insiden:** Portal resmi satuan kerja Pengadilan Agama hanya beroperasi pada domain pemerintah terverifikasi **`.go.id`** (panel **Keamanan & Akses** menampilkan indikator verifikasi langsung domain aktif dan tautan `/.well-known/security.txt` sesuai RFC 9116). Jika menemukan domain tiruan atau indikasi penyalahgunaan, segera laporkan ke **Admin TI Satker**, **Gov-CSIRT / BSSN**, **PANDI / Registrar Domain**, **Komdigi (`aduankonten.id`)**, dan **Google Safe Browsing**.
