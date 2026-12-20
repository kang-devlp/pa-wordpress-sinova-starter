# Panduan Lengkap Migrasi Website Satker dari Joomla ke WordPress + PA SINOVA Starter

> **Versi Panduan & Rilis:** `v3.3.0 — Canopus` (build `20261216-1`)  
> **Standar Rujukan:** SK Dirjen Badilag Mahkamah Agung RI Nomor 2722/DJA/SK.TI1/X/2026 & SK KMA 2-144/2022  
> **Kompatibilitas:** Joomla 1.5, 2.5, 3.x, 4.x, 5.x → WordPress 6.2+ (teruji hingga 7.0) + PHP 8.1 – 8.4  
> **Jaminan Keamanan Data:** Non-destruktif (seluruh arsip berita, foto, dan tanggal terbit lama tetap terjaga).

---

## Daftar Isi
1. [Mengapa Migrasi ke WordPress & PA SINOVA Starter?](#1-mengapa-migrasi-ke-wordpress--pa-sinova-starter)
2. [Alur Kerja Migrasi 5 Tahap](#2-alur-kerja-migrasi-5-tahap)
3. [Tahap 1: Persiapan, Backup Joomla & Menyiapkan Staging](#tahap-1-persiapan-backup-joomla--menyiapkan-staging)
4. [Tahap 2: Impor Konten Menggunakan Plugin FG Joomla to WordPress](#tahap-2-impor-konten-menggunakan-plugin-fg-joomla-to-wordpress)
5. [Tahap 3: Pemasangan PA SINOVA v3.3.0 & Urutan Aktivasi](#tahap-3-pemasangan-pa-sinova-v330--urutan-aktivasi)
6. [Tahap 4: Penanganan Tautan Lama (Redirect 301 & Permalinks)](#tahap-4-penanganan-tautan-lama-redirect-301--permalinks)
7. [Tahap 5: Migrasi dari Website WordPress Lama ke PA SINOVA v3.3.0](#tahap-5-migrasi-dari-website-wordpress-lama-ke-pa-sinova-v330)
8. [Matriks Troubleshooting & Solusi Error Umum](#8-matriks-troubleshooting--solusi-error-umum)
9. [Daftar Periksa Sebelum & Sesudah Go-Live (Cut-Over)](#9-daftar-periksa-sebelum--sesudah-go-live-cut-over)

---

## 1. Mengapa Migrasi ke WordPress & PA SINOVA Starter?

Banyak website satuan kerja Pengadilan Agama yang awalnya dibangun di atas CMS Joomla (khususnya versi 3.x yang telah mencapai status *End-of-Life*). Beralih ke WordPress dengan **PA SINOVA Starter** memberikan manfaat besar:

* **Kepatuhan Regulasi SK 2722/2026 & SINOVA:** Pengelolaan 23 modul dokumen publik terstruktur, 6 menu standar, kepatuhan WCAG 2.2 AA, dan fitur pencarian `Ctrl+K`.
* **Ekosistem Terawat & Keamanan Tinggi:** Dukungan PHP 8.2/8.3, WAF bawaan, MFA TOTP RFC 6238, dan penghapusan risiko kerentanan Joomla lawas.
* **Arsip Historis Terjaga:** Seluruh riwayat berita sejak tahun-tahun awal berdirinya website satker tetap dapat dicari dan dibaca oleh masyarakat.

---

## 2. Alur Kerja Migrasi 5 Tahap

```mermaid
flowchart TD
    A["1. Website Joomla / WP Lama"] -->|Backup SQL & Folder images/ atau Ekspor XML| B["2. Subdomain Staging cPanel (wp.pa-satker.go.id) atau Lokal"]
    B -->|Impor via FG Joomla / WP Importer + Media| C["3. WordPress Siap Konten (Pos, Laman & Foto Terbawa)"]
    C -->|Pasang pa-sinova-starter.zip v3.3.0 Canopus| D["4. Urutan: Mode Adopsi -> Seeder 1-Klik -> Wizard Joomla -> Preset"]
    D -->|Audit 35 Kriteria, Custom Login & Redirect 301| E["5. Cut-Over ke Domain Resmi .go.id"]
```

> [!IMPORTANT]
> **ATURAN EMAS:** Jangan pernah melakukan migrasi langsung pada server produksi yang sedang live! Selalu siapkan instalasi WordPress bersih di **subdomain staging terpisah** (misal: `wp.pa-satker.go.id` di luar folder Joomla live) atau server lokal (*Laragon/XAMPP*).

---

## Tahap 1: Persiapan & Pencadangan Data Joomla (Aman untuk Pemula)

> [!NOTE]
> **100% Aman (Hanya Baca & Unduh):** Seluruh langkah di Tahap 1 hanya menyalin/mengunduh data dari website Joomla lama. Website Joomla yang sedang online **tidak akan terganggu, berubah, atau terhapus**.  
> **Penting:** File `.sql` yang akan di-impor adalah **database Joomla milik satker Anda sendiri** (diambil dari hosting/cPanel lama), **bukan** dari paket GitHub PA SINOVA Starter.

### 1.1. Cek Nama Database & Prefix Tabel (`configuration.php`)
Jika di hosting Anda terdapat lebih dari satu database, cek terlebih dahulu nama database yang benar-benar dipakai Joomla:
1. Login ke **cPanel** hosting website Joomla satker Anda → buka **File Manager**.
2. Masuk ke folder utama website (biasanya `public_html/`).
3. Cari berkas bernama **`configuration.php`**, klik kanan → pilih **View** *(jangan Edit agar tidak sengaja mengubah isi)*.
4. Catat 2 baris penting ini:
   ```php
   public $db = 'nama_db_joomla';   // Contoh: pasatker_joomla3
   public $dbprefix = 'jos_';       // Catat prefix tabel ini (misal: jos_, j3_, k7x8_)
   ```

### 1.2. Backup & Download Database Joomla (`.sql`) dari phpMyAdmin Hosting
1. Kembali ke halaman utama **cPanel** → buka menu **phpMyAdmin** (di bagian *Databases*).
2. Di panel sebelah kiri, klik **nama database Joomla** sesuai catatan dari `configuration.php` tadi (pastikan di dalamnya terlihat tabel seperti `jos_content`, `jos_categories`, `jos_users`).
3. Klik tab **Export** di menu bagian atas.
4. Pilih metode ekspor:
   * **Quick** *(cukup untuk sebagian besar satker)* → Format: **SQL** → klik tombol **Go** / **Export**.
   * *(Jika database besar & sering gagal unduh, atau ingin sekalian dikompres)*: pilih **Custom** → pada bagian *Compression* pilih **`zipped`** atau **`gzipped`** → pastikan *Format* tetap **SQL** → gulir ke bawah lalu klik **Go** / **Export**.
5. Tunggu hingga berkas `.sql` (atau `.sql.zip`) selesai terunduh ke folder **Downloads** komputer Anda. Simpan salinannya sebagai backup aman.

### 1.3. Download Folder Foto & Lampiran (`images/`) Secara Aman
1. Kembali ke **cPanel → File Manager → `public_html/`**.
2. Klik kanan folder **`images`** → pilih **Compress** → pilih **Zip Archive** → klik **Compress File(s)**.
3. Unduh berkas `images.zip` ke komputer, lalu **segera hapus `images.zip` sementara di `public_html/`** agar tidak memenuhi kuota hosting *(jangan menghapus folder `images/` aslinya!)*.
4. **Tujuan ekstraksi `images.zip` (PENTING — Jangan Asal Ekstrak!):**
   * Folder `images/` Joomla lawas sering disusupi berkas berbahaya (`.php`, `.phtml`, `.phar`, `.htaccess` tersembunyi).
   * **Selama proses impor (Tahap 2):** cukup biarkan Joomla lama online agar `FG Joomla to WordPress` mengunduh foto otomatis ke `wp-content/uploads/`. Anda **belum perlu** mengekstrak `images.zip` jika impor media online berhasil 100%.
   * **Jika ada foto gagal terunduh (fallback manual):** ekstrak `images.zip` di komputer lokal terlebih dahulu, **hapus seluruh berkas skrip** (`.php`, `.php*`, `.phtml`, `.phar`, `.pht`, `.sh`, `.htaccess` asing), baru unggah subfolder foto yang bersih ke **`wp-content/uploads/images/`** (atau `images/` sementara pada root WP jika masih ada tag `<img src="/images/...">`), lalu **pasang `.htaccess` blokir eksekusi PHP** (lihat Tahap 9).

### 1.4. Pilih Lingkungan Staging WordPress (Setelah Backup Selesai)
> [!WARNING]
> **Jangan aktifkan `pa-sinova-starter.zip` dulu sebelum impor Joomla selesai** (lihat Tahap 3.2 & 3.3) agar deteksi konten & *Mode Adopsi* berjalan konsisten.

Pilih **salah satu** jalur berikut sesuai infrastruktur satker:

#### Jalur A — Subdomain Staging di cPanel yang Sama *(Paling Disarankan, contoh: `wp.pa-satker.go.id`)*
1. Di **cPanel → Domains / Subdomains**, buat subdomain baru (mis. `wp.pa-satker.go.id`) dengan *document root* terpisah (mis. `/home/user/wp.pa-satker.go.id`), **bukan** di dalam folder Joomla live.
2. **Isolasi versi PHP KHUSUS subdomain staging (WAJIB!):**
   * Gunakan **cPanel → MultiPHP Manager** → centang **hanya `wp.pa-satker.go.id`** → ubah ke **PHP 8.2 / 8.3**.
   * **JANGAN** mengubah menu global *Select PHP Version* apabila Joomla live masih memakai PHP 5.6/7.4!
   * Jika hosting tidak menyediakan MultiPHP Manager (LiteSpeed/CloudLinux), tambahkan handler **khusus di `wp.pa-satker.go.id/.htaccess`**:
     ```apache
     <FilesMatch "\.(php4|php5|php3|php2|php|phtml)$">
         SetHandler application/x-lsphp82
     </FilesMatch>
     ```
     *(Sesuaikan `lsphp82`/`lsphp83` dengan konfigurasi hosting Anda; tanyakan ke CS hosting bila ragu.)*
3. Di **cPanel → MySQL Databases**, buat **2 database terpisah**:
   * `user_wp_staging` → untuk WordPress baru (beri *All Privileges* user DB baru).
   * `user_joomla_temp` → database sementara khusus menampung backup `.sql` Joomla.
4. Pasang WordPress 6.2+ bersih + tema gratis **Astra** pada `wp.pa-satker.go.id` (belum perlu mengaktifkan `pa-sinova-starter.zip`). Pastikan **Settings → Reading → Search Engine Visibility** dicentang *sementara* hanya selama staging (wajib **dimatikan lagi** saat go-live!).
5. Buka **cPanel → phpMyAdmin** → pilih **`user_joomla_temp`** → tab **Import** → unggah berkas `.sql` / `.sql.zip` dari Tahap 1.2 → klik **Import / Go**.

#### Jalur B — Server Lokal XAMPP / Laragon *(Alternatif Uji Coba di Laptop)*
1. Pasang WordPress bersih + tema **Astra** di XAMPP/Laragon (PHP 8.2/8.3, ekstensi **OPcache** & **GD WebP** aktif) pada database mis. `db_webpa`.
2. Buka `http://localhost/phpmyadmin/` → **New** → buat database **`db_joomla_temp`** (`utf8mb4_general_ci`).
3. Pilih `db_joomla_temp` → tab **Import** → unggah berkas `.sql` / `.sql.zip` dari Tahap 1.2 → klik **Import / Go**.

---

## Tahap 2: Impor Konten Menggunakan Plugin FG Joomla to WordPress

Tool resmi dan paling stabil yang direkomendasikan adalah plugin **FG Joomla to WordPress** buatan Frédéric GILLES (telah teruji pada jutaan situs).

### 2.1. Pasang Plugin pada WordPress Baru
1. Masuk ke **WP Admin** WordPress baru Anda.
2. Buka menu **Plugins → Add New** (Tambah Baru).
3. Pada kolom pencarian, ketik: `FG Joomla to WordPress`.
4. Klik **Install Now**, lalu klik **Activate**.

### 2.2. Opsi Penanganan Koneksi Database Joomla
Pilih salah satu metode berikut:

* **Opsi A (Paling Direkomendasikan - Bebas Blokir Firewall):**
  Impor berkas `.sql` Joomla hasil backup tadi ke database lokal yang sama atau database baru di phpMyAdmin lokal WordPress Anda (misal diberi nama `db_joomla_temp`). Dengan cara ini, host database cukup diisi `localhost` tanpa kendala remote port.
* **Opsi B (Koneksi Remote Langsung):**
  Jika server Joomla mengizinkan remote MySQL, pastikan IP server WordPress Anda sudah dimasukkan ke whitelist menu *Remote MySQL* di cPanel hosting Joomla.

### 2.3. Konfigurasi Parameter Impor
Buka menu **Tools → Import → Joomla (FG)** di WP Admin, lalu isi data berikut:

1. **Joomla website URL:** Masukkan **alamat kanonik persis yang benar-benar melayani situs Joomla** — cek dulu di browser (atau `curl -I`) apakah situs aktif di **`www.`** atau **non-`www.`**, **`https://`** atau **`http://`**, atau di subfolder.
   * *Contoh kasus nyata:* `https://pa-tarutung.go.id` (tanpa `www.`) mengembalikan **404 Not Found**, sedangkan **`https://www.pa-tarutung.go.id`** adalah alamat aktif Joomla. Memasukkan varian yang salah akan membuat unduhan foto/media gagal massal (404)!
   * Pastikan juga sertifikat SSL valid dan situs Joomla lama masih online selama proses impor.
2. **Database connection:**
   * **Hostname:** `localhost` (bila pakai Opsi A) atau IP server Joomla (bila pakai Opsi B).
   * **Port:** `3306` (standar MySQL).
   * **Database:** Nama database Joomla (misal: `db_joomla_temp`).
   * **User:** User MySQL.
   * **Password:** Password user MySQL.
   * **Joomla table prefix:** Prefix yang dicatat dari `configuration.php` (misal: `jos_` atau `k7x8_`).
3. Klik tombol **"Test the database connection"** (Uji koneksi database).
   * Pastikan muncul notifikasi hijau: *"Connection successful to the Joomla database"*.

### 2.4. Atur Parameter Perilaku Impor (*Behavior*)
Gulir ke bawah pada bagian **Behavior**:
* **Import into WordPress:**
  * Centang **Posts** (Berita) dan **Categories** (Kategori).
  * *Tips:* Untuk **Pages** (Laman), jika ada halaman statis penting dari Joomla yang ingin dipertahankan, silakan centang **Pages**. Namun bila Anda ingin memakai struktur 23+ laman resmi bawaan SINOVA SK 2722/2026 tanpa duplikasi, Anda dapat membiarkannya tidak tercentang (atau merapikannya setelah impor).
* **Media & Foto Berita:**
  * Centang **Import images** / **Import media** agar seluruh file foto di artikel disalin ke Media Library (`wp-content/uploads/`).
  * Pada opsi **Featured image**, pilih **Intro image** atau **First image of the post** agar setiap berita langsung punya thumbnail *Featured Image* WordPress.
  * Centang **Keep original upload dates** (Pertahankan tanggal terbit asli).
  * *Catatan sinkronisasi otomatis PA SINOVA v3.3.0:* Seandainya ada berita hasil migrasi yang belum memiliki *Featured Image* (hanya berisi `<img src="...">` di isi artikel), fungsi `pa_portal_extract_post_thumb()` otomatis mengambil foto pertama di isi berita tersebut untuk kartu berita Beranda, pengumuman, dan widget portal (dan mengonversinya ke WebP). Path relatif **dengan garis miring depan** (`/images/...`) otomatis dilengkapi `home_url()`, **namun path tanpa garis miring depan (`images/...`) tidak otomatis diperbaiki** dan terdeteksi oleh Wizard sebagai *Info Gambar Relatif Joomla* — perbaiki via *Better Search Replace* (`src="images/` → `src="/wp-content/uploads/images/` sesuai lokasi media bersih Anda).
* **Time out limit:** Ubah ke `120` atau `300` detik bila server Anda memiliki spesifikasi standar.
* *Catatan Firewall:* Filter Anti-Judol PA SINOVA otomatis nonaktif selama proses impor (`WP_IMPORTING`), sehingga impor ribuan berita/halaman lama tidak akan terblokir *false-positive*.

### 2.5. Eksekusi Impor
1. Klik tombol biru: **"Import content from Joomla to WordPress"**.
2. Biarkan proses berjalan hingga progress bar mencapai **100%**.
3. Setelah selesai, klik tombol **"Modify internal links"** untuk menyesuaikan tautan antar artikel yang tadinya memakai format Joomla agar otomatis diarahkan ke URL WordPress baru.
4. **Verifikasi Konten:** Buka menu **Posts → All Posts** di WP Admin. Pastikan judul berita, kategori, tanggal terbit, dan gambar sampul sudah muncul dengan rapi.
5. **Bersihkan Plugin:** Buka menu **Plugins**, nonaktifkan (*Deactivate*) dan hapus plugin *FG Joomla to WordPress* agar tidak membebani sistem.

---

## Tahap 3: Pemasangan Starter Kit & Pengaktifan Mode Adopsi

Setelah konten Joomla berhasil menjadi postingan WordPress, saatnya menerapkan **PA SINOVA Starter Kit**.

### 3.1. Atur Struktur Permalink WordPress (Wajib)
1. Buka menu **Settings → Permalinks** (Pengaturan → Permalink).
2. Pilih opsi **Post name** (`/%postname%/`).
3. Klik **Save Changes**. Hal ini memastikan URL berita ramah mesin pencari (SEO) dan sesuai standar SINOVA.

### 3.2. Pasang PA SINOVA Starter Kit v3.3.0 (Canopus)
Pilih **salah satu** metode pemasangan berikut:

* **Metode A — Upload ZIP 1-Klik (Disarankan):**
  1. Buka **WP Admin → Plugins → Add New Plugin → Upload Plugin**.
  2. Pilih berkas `pa-sinova-starter.zip` (dari folder `dist/` repositori atau tautan rilis GitHub), lalu klik **Install Now → Activate Plugin**.
  3. Seluruh **12 modul inti PHP**, subfolder **`admin/`**, serta **14 berkas `assets/`** (`cctv-aco.gif`, `dummy-*.svg`, dan 5 `flyer-*.svg`) otomatis terpasang sekaligus mendukung pembaruan 1-klik bertanda tangan digital **Ed25519** dari GitHub.
* **Metode B — Salin Manual ke `wp-content/mu-plugins/`:**
  Salin seluruh **12 berkas PHP**, subfolder **`admin/`**, dan subfolder **`assets/`** dari folder `wordpress-mu-plugins/` paket rilis:
  ```text
  wp-content/mu-plugins/
  ├── 00-pa-sinova-config.php
  ├── pa-content-studio.php
  ├── pa-home-page-cache.php
  ├── pa-joomla-migration-wizard.php
  ├── pa-menu-manager.php
  ├── pa-official-feeds-and-data.php
  ├── pa-security-hardening.php
  ├── pa-sinova-hub.php
  ├── pa-sipp-list-perkara.php
  ├── pa-survey-updater.php
  ├── pa-ui-performance-a11y.php
  ├── pa-visual-builder.php
  ├── admin/                      <-- WAJIB (isi: pa-sinova-hub-admin.php)
  └── assets/                     <-- WAJIB (14 berkas: cctv-aco.gif, 6 dummy-*.svg, 5 flyer-*.svg)
  ```

---

### 3.3. ⚠️ Urutan Wajib Setelah Aktivasi (Jangan Terbalik!)

Saat Anda mengaktifkan `pa-sinova-starter.zip` pada WordPress yang sudah berisi konten (`> 2` postingan berita, `> 3` laman, atau terdeteksi Elementor/Divi/WPBakery/Beaver/Bricks), sistem otomatis menyalakan **Mode Adopsi Situs Lama** (`preserve_existing_design = 1` + CSP `compat`) demi keamanan agar menu dan beranda eksisting tidak tertimpa mendadak.

#### Skenario A — Dari Joomla (atau WP Baru) dan Ingin Tampilan Modern PA SINOVA v3.3.0
> [!IMPORTANT]
> **Ikuti urutan 1 → 6 secara persis!** Menjalankan *Wizard Migrasi Joomla* sebelum *Seeder* menyebabkan laman placeholder `[LENGKAPI]` belum tersedia sehingga sinkronisasi halaman menghasilkan **0 cocok**.

1. **Matikan Mode Adopsi (bila aktif otomatis):**
   * Buka **WP Admin → SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**.
   * Pada kartu **2. Mode Adopsi Situs Lama (Non-Destruktif)**, **hapus centang** `"Pertahankan header, menu navigasi, dan beranda situs lama"`.
   * Klik tombol **`Simpan Pengaturan Mode Adopsi`**. *(Jangan klik tombol "Simpan Mode & Jalankan Seeder Aman" pada langkah ini, karena tombol tersebut selalu memaksa `preserve=true` sehingga menu & beranda standar tidak dibangun!)*
2. **Jalankan Seeder Halaman & 6 Menu Baku:**
   * Pada kartu **1. Struktur Halaman Wajib & 6 Menu Baku (Seeder 1-Klik)**, klik **`Generate Halaman, Beranda & Menu (1-Klik)`** (atau **`Lengkapi Halaman & Menu (1-Klik)`** bila sudah ≥ 15 halaman terpetakan).
   * Berita & halaman impor Joomla tetap utuh; sistem hanya membuat halaman wajib SK 2722/2026 & KMA 2-144/2022 yang belum ada (termasuk placeholder `[LENGKAPI]`).
3. **Jalankan Wizard Migrasi Joomla → WordPress (1-Klik + Rollback):**
   * *(Catatan: Wizard ini adalah **penata & pembersih pasca-impor**, bukan pengimpor SQL Joomla.)*
   * Klik **`Pindai & Pratinjau Migrasi (Dry-Run)`** → tinjau pemetaan 7 kategori standar, laman placeholder `[LENGKAPI]` yang cocok, kandidat Draft (kosong/duplikat), tag `{source}`/`{loadposition}`/`{gallery}`/`{pdf=}`, dan peringatan `src="images/..."`.
   * Klik **`Terapkan Penataan Otomatis (Dengan Backup)`** (snapshot otomatis tersimpan & bisa di-Rollback kapan saja).
4. **Pilih Paket Tampilan Beranda (5 Opsi):**
   * Buka **SINOVA Hub → Konten & Tampilan → Tampilan Beranda**.
   * Pada panel **Pilih Paket Tampilan Beranda**, pilih salah satu: **`Opsi A · Altair`**, **`Opsi B · Baham`**, **`Opsi C · Canopus`** *(rekomendasi)*, **`Opsi D · Sirius`** *(putih bersih adaptif)*, atau **`Opsi E · Custom Satker`**. Seluruh berita, menu, & arsip tetap aman.
5. **Atur Identitas Satker & Menu:**
   * Lengkapi **Konten & Tampilan → Identitas Satker & Footer** serta sesuaikan item di **Menu, Sub-Menu & Sematan**.
6. **Amankan URL Login Kustom & MFA:**
   * Buka **Pengaturan Lanjutan (IT) → Keamanan Akun (MFA), FIM & Update** → atur **URL Login Kustom** → klik **`Simpan Slug`**, lalu aktifkan **MFA TOTP**. **Catat/bookmark URL login baru Anda!** *(Pemulihan darurat bila terkunci: tambahkan `define('PA_DISABLE_CUSTOM_LOGIN', true);` atau `define('PA_DISABLE_CUSTOM_MFA', true);` sementara di `wp-config.php`.)*

#### Skenario B — Website WordPress Lama (Elementor / Tema Eksisting) yang Tetap Mempertahankan Desain & Menu Lama
1. Pastikan di **WP Admin → SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**, pada kartu **2. Mode Adopsi Situs Lama (Non-Destruktif)** opsi:
   ☑ **"Pertahankan header, menu navigasi, dan beranda situs lama (Mode Non-Destruktif)"** tetap **tercentang**.
2. Klik tombol **"Simpan Mode & Jalankan Seeder Aman"**.
3. Hasilnya:
   * ✅ **Menu Navigasi Aman:** Menu utama dan header situs lama tidak akan dihapus atau diganti.
   * ✅ **Beranda Tidak Tertimpa:** Halaman depan Elementor / Astra / tema lama Anda tetap utuh.
   * ✅ **CSP Otomatis Kompatibel (`compat`):** Mencegah stylesheet atau script tema lama terblokir browser.
   * ✅ **Modul SINOVA Terpasang Rapi:** Sistem hanya menambahkan 23+ laman arsip dokumen (LRA, DIPA, Renstra, dll.) yang belum ada tanpa menyentuh postingan berita maupun halaman lama.

---

### 3.4. Memindahkan Tautan Dokumen Lama ke Modul SINOVA
Jika di artikel-artikel Joomla lama terdapat tautan PDF atau Google Drive (misal dokumen LRA atau DIPA tahun 2021-2025):
1. Masuk ke **WP Admin → SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**.
2. Pada bagian **"Ekstrak & Impor Tautan Dokumen"**, pilih halaman/artikel lama.
3. Klik **Pindai Tautan**. Sistem otomatis mendeteksi URL PDF/Drive beserta perkiraan tahun dokumen.
4. Tentukan modul target (misal: `lra`, `dipa`, atau `renstra`) lalu klik **Impor Terpilih**. Seluruh arsip lama Anda kini tersusun rapi dalam tabel publik terstandarisasi Badilag!

---

## Tahap 4: Penanganan Tautan Lama (Redirect 301 & Permalinks)

Joomla umumnya memiliki 3 pola URL lama:
* **SEF ber-ID + kategori:** `https://pa-satker.go.id/index.php/berita/123-judul-berita`
* **SEF tanpa kategori:** `https://pa-satker.go.id/index.php/123-judul-berita` atau `/index.php/judul-berita`
* **Query string lawas:** `https://pa-satker.go.id/index.php?option=com_content&view=article&id=123`

Sedangkan WordPress menggunakan:
* `https://pa-satker.go.id/judul-berita/`

> [!WARNING]
> Aturan lama `^/index.php/(.*)$` → `/$1` **TIDAK CUKUP** karena menyisakan segmen kategori & prefiks angka (`123-judul-berita` → 404) serta mengabaikan URL query string `?option=com_content&view=article&id=123`.

### 4.1. Redirect SEF Ber-ID dengan Plugin **Redirection**
1. Pasang plugin gratis **Redirection** dari menu *Plugins → Add New*, lalu buka **Tools → Redirection**.
2. Tambahkan aturan **berurutan dari paling spesifik ke paling umum** (centang kotak **Regex**):
   * **Aturan 1 — SEF ber-ID (dengan/tanpa kategori, mis. `/index.php/berita/123-judul-berita` → `/judul-berita/`):**
     * **Source URL:** `^/index\.php/(?:[^/]+/)*\d+-([^/?#]+)/?$`
     * **Target URL:** `/$1/`
   * **Aturan 2 — SEF tanpa ID (mis. `/index.php/profil/visi-misi` → `/visi-misi/`):**
     * **Source URL:** `^/index\.php/([^?#]+?)/?$`
     * **Target URL:** `/$1/`
   *(Pantau tab **404s** plugin Redirection setelah tayang untuk menangkap slug kategori yang berbeda antara Joomla dan WP.)*

### 4.2. Redirect Query String Lawas (`?option=com_content&view=article&id=123`)
Plugin *Redirection* biasa tidak memotong `id=123` otomatis ke slug. Gunakan salah satu:
* **Untuk artikel populer / tautan terindeks Google (paling akurat):** buat pemetaan eksak 1-per-1 di **Tools → Redirection** (atau impor CSV): cocokkan query `option=com_content&view=article&id=123` → `/judul-berita/` (HTTP 301).
* **Via `.htaccess` (letakkan sebelum `# BEGIN WordPress`):** contoh redirect untuk ID artikel tertentu:
  ```apache
  <IfModule mod_rewrite.c>
    RewriteEngine On
    # Contoh: /index.php?option=com_content&view=article&id=123 -> /judul-berita/
    RewriteCond %{QUERY_STRING} (^|&)option=com_content(&|$)
    RewriteCond %{QUERY_STRING} (^|&)view=article(&|$)
    RewriteCond %{QUERY_STRING} (^|&)id=123(&|$)
    RewriteRule ^index\.php$ https://pa-satker.go.id/judul-berita/? [R=301,L]
  </IfModule>
  ```

---

## Tahap 5: Migrasi dari Website WordPress Lama ke PA SINOVA v3.3.0 (Canopus)

Jika satker saat ini **sudah menggunakan WordPress**, terdapat dua jalur yang sama-sama menjaga seluruh **berita (Posts), laman (Pages), dan foto (Media Library)**:

### Jalur 1 — Pasang Langsung di Website WordPress Saat Ini (*In-Place*)
1. Backup penuh database & `wp-content/uploads/` sebelum memulai.
2. Upload dan aktifkan `dist/pa-sinova-starter.zip` melalui **Plugins → Add New Plugin → Upload Plugin**.
3. Karena sistem mendeteksi postingan/laman lama Anda, **Mode Adopsi Situs Lama** aktif otomatis agar menu dan beranda lama tidak berubah mendadak:
   * Jika ingin mempertahankan desain lama → cukup klik **Simpan Mode & Jalankan Seeder Aman** di **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**.
   * Jika ingin beralih ke tampilan Beranda modern `v3.3.0` + 6 Menu Standar → matikan centang **Mode Adopsi** → klik **`Simpan Pengaturan Mode Adopsi`** → lalu jalankan **Generate/Lengkapi Halaman & Menu (1-Klik)**. Seluruh berita, kategori, laman lama, dan foto Media Library tetap utuh.

### Jalur 2 — Pindah dari WordPress Lama ke Instalasi WordPress Baru (*Fresh Install*)
1. **Di WordPress Lama:** Buka **Tools → Export → All content** (atau ekspor terpisah *Posts* dan *Pages*) untuk mengunduh berkas `.xml` (*WXR*). **Pastikan website WordPress lama masih online/dapat diakses** selama proses impor berlangsung agar lampiran foto bisa diunduh otomatis.
2. **Di WordPress Baru:**
   * Buka **Tools → Import → WordPress → Run Importer**.
   * Unggah file `.xml` dari WP lama.
   * **WAJIB centang kotak `"Download and import file attachments"`** pada halaman *Assign Authors* sebelum klik **Submit**, agar seluruh foto berita & gambar di dalam laman disalin masuk ke `wp-content/uploads/` WordPress baru.
   * *(Alternatif bila situs WP lama offline / pakai banyak Custom Post Type & Elementor)*: gunakan plugin kloning utuh seperti **All-in-One WP Migration** atau **UpdraftPlus** agar database dan seluruh folder `uploads/` pindah 100% identik, baru kemudian aktifkan `pa-sinova-starter.zip`.
3. Pasang `pa-sinova-starter.zip`, sesuaikan **Settings → Permalinks (`/%postname%/`)**, lalu pilih **Skenario A** atau **Skenario B** pada **Tahap 3.3** di atas.
4. Untuk berita lama yang *Featured Image*-nya tidak ikut terset (hanya berupa gambar di dalam badan artikel), modul Beranda PA SINOVA otomatis menampilkan gambar pertama artikel via `pa_portal_extract_post_thumb()`.

---

## 8. Matriks Troubleshooting & Solusi Error Umum

Berikut daftar kendala yang paling sering dikeluhkan operator satker saat migrasi Joomla ke WordPress, beserta solusi teknisnya:

| No | Gejala / Pesan Error | Kemungkinan Penyebab | Langkah Solusi Konkret |
|---|---|---|---|
| **1** | *"Could not connect to the Joomla database"* atau *"Access denied for user"* | Port MySQL remote (`3306`) ditutup oleh firewall hosting, atau password/user database salah. | **Solusi Terbaik:** Jangan gunakan koneksi remote. Ekspor database Joomla ke file `.sql`, lalu impor file tersebut ke database MySQL lokal yang sama dengan WordPress. Gunakan host `localhost` di FG Joomla. |
| **2** | *"Fatal error: Maximum execution time of 30 seconds exceeded"* atau *"504 Gateway Timeout"* | Jumlah artikel dan foto Joomla sangat banyak sehingga batas waktu PHP habis sebelum selesai. | 1. Buka `php.ini` atau file `.htaccess` WordPress, naikkan limit: <br>`max_execution_time = 300`<br>`memory_limit = 512M`<br>2. Buka kembali FG Joomla, klik tombol **"Resume import"** (proses akan lanjut dari titik terakhir tanpa mengulang dari awal). |
| **3** | Foto dan Gambar Berita Tidak Muncul (*Broken Images*) / Tanda Silang Merah | 1. `Joomla website URL` salah varian (`www.` vs non-`www.` / `http` vs `https`).<br>2. Opsi *Import media* tidak dicentang.<br>3. Server Joomla memblokir hotlink/unduhan dari luar. | 1. Pastikan **`Joomla website URL`** memakai varian yang benar-benar mengembalikan HTTP 200 di browser.<br>2. Untuk foto yang masih terlewat, ekstrak `images.zip` di komputer lokal, **hapus semua file skrip (`.php*`, `.phtml`, `.phar`, `.htaccess` asing)**, lalu unggah folder bersih ke **`wp-content/uploads/images/`** + pasang `.htaccess` blokir eksekusi PHP (Tahap 9).<br>3. Jalankan plugin **Better Search Replace** (bukan *Velvet Blues Update URLs* yang lawas) untuk menyesuaikan `src="images/` atau `src="/images/` menjadi `src="/wp-content/uploads/images/`. |
| **4** | Tulisan Arab / Karakter Spesial Berubah Jadi Tanda Tanya (`???`) atau Aneh | Mismatch encoding database antara Joomla lama (biasanya `latin1_swedish_ci`) dengan WordPress (`utf8mb4`). | Buka berkas SQL dump Joomla sebelum diimpor, pastikan header ekspor menggunakan set karakter UTF-8: `SET NAMES utf8mb4;`. |
| **5** | Layar Putih Polos (*White Screen of Death*) / Error 500 Setelah Pasang Starter Kit, **atau** Menu *SINOVA Hub* Tidak Muncul | 1. Versi PHP **subdomain WordPress** masih `< 8.1` (mis. PHP 7.4).<br>2. Jika salin manual `mu-plugins`: folder `admin/` (`pa-sinova-hub-admin.php`) atau salah satu dari 12 berkas PHP belum ikut terunggah / korup. | 1. **JANGAN ubah global *Select PHP Version* bila Joomla live masih di PHP 5.6/7.4!** Gunakan **cPanel → MultiPHP Manager** khusus untuk domain/subdomain WordPress (set PHP `8.2` atau `8.3`), atau tambahkan `<FilesMatch "\.(php4|php5|php3|php2|php|phtml)$">SetHandler application/x-lsphp82</FilesMatch>` **hanya di `.htaccess` subdomain WordPress**.<br>2. Pastikan seluruh **12 modul PHP**, subfolder **`admin/pa-sinova-hub-admin.php`**, dan subfolder **`assets/`** (14 berkas) lengkap. |
| **6** | Menu Website Hilang atau Beranda Berubah Jadi Kosong Setelah Klik Seeder | Operator lupa mencentang **Mode Adopsi** sebelum menjalankan Seeder. | 1. Buka **Appearance → Menus**, pilih menu utama lama Anda, lalu centang lokasi *Primary Menu* dan simpan.<br>2. Buka **Settings → Reading**, pastikan *Your homepage displays* mengarah ke halaman Beranda Anda.<br>3. Buka **SINOVA Hub → Pengaturan Lanjutan (IT) → Setup Awal, Seeder & Migrasi**, pastikan Mode Adopsi kini sudah **dicentang**. |

---

## 9. Daftar Periksa Sebelum & Sesudah Go-Live (Cut-Over)

Lakukan verifikasi berikut sebelum & sesudah memindahkan domain resmi ke WordPress baru:

- [ ] **Konten & Media Lengkap:** Seluruh berita, kategori, laman penting, dan foto/lampiran tampil utuh (cek juga peringatan *Info Gambar Relatif Joomla* di Wizard).
- [ ] **Permalinks:** `Settings → Permalinks` = **`/%postname%/`** (*Post name*).
- [ ] **Mode & Paket Tampilan:** Dipastikan di **Setup Awal, Seeder & Migrasi** (Mode Adopsi OFF + Seeder + Wizard untuk tampilan baru `v3.3.0`, atau ON untuk situs lama) serta **Tampilan Beranda** (`Altair` / `Baham` / `Canopus` / `Sirius` / `Custom`).
- [ ] **Search Engine Visibility (`blog_public`):** **WAJIB tidak dicentang** di **Settings → Reading → Search Engine Visibility** agar `/wp-sitemap.xml` dan indeks Google aktif.
- [ ] **Ganti URL Staging ke Domain Resmi `.go.id`:** Saat cut-over dari `wp.pa-satker.go.id` ke `pa-satker.go.id`, sesuaikan `home`/`siteurl` + jalankan *Better Search Replace* (`https://wp.pa-satker.go.id` → `https://pa-satker.go.id`), aktifkan SSL/HTTPS, lalu bersihkan HTML Cache & LiteSpeed Cache.
- [ ] **Hapus Data & Plugin Sementara:**
  - [ ] Nonaktifkan & hapus plugin **`FG Joomla to WordPress`**.
  - [ ] **Hapus (DROP) database sementara `db_joomla_temp`** beserta user DB sementaranya dari cPanel/phpMyAdmin.
  - [ ] Pastikan tidak ada sisa file `.sql`, `.sql.zip`, atau `images.zip` di dalam `public_html/`.
- [ ] **Kunci Keamanan Folder `images/` Manual (bila dipakai):** Pastikan tidak ada file `.php`/`.phtml`/`.phar` di dalamnya dan pasang `.htaccess` di `wp-content/uploads/images/.htaccess` (dan/atau `images/.htaccess`):
  ```apache
  Options -Indexes
  <FilesMatch "\.(php[0-9]*|phtml|phar|pht|cgi|pl|py|sh|asp|aspx)$">
    <IfModule mod_authz_core.c>
      Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
      Order allow,deny
      Deny from all
    </IfModule>
  </FilesMatch>
  <IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
  </IfModule>
  ```
  *(PA SINOVA otomatis menulis aturan serupa hanya di `wp-content/uploads/sinova-docs/.htaccess`, bukan di `images/`.)*
- [ ] **Keamanan Akun, Custom Login Slug & Pemulihan Darurat:**
  - [ ] **Custom Login Slug** telah diatur dan URL login barunya disimpan aman di password manager.
  - [ ] **MFA TOTP** aktif untuk akun administrator/operator.
  - [ ] Catat prosedur darurat jika terkunci: tambahkan sementara `define('PA_DISABLE_CUSTOM_LOGIN', true);` (untuk login slug) atau `define('PA_DISABLE_CUSTOM_MFA', true);` (untuk MFA) di `wp-config.php`, lalu hapus kembali setelah akses pulih.
- [ ] **Redirect 301 Aktif:** Aturan SEF `/index.php/...` (termasuk pola ber-ID `123-judul-berita`) dan pemetaan query string `?option=com_content&view=article&id=...` sudah diuji.
- [ ] **Skor Kepatuhan & FIM:** Cek **Dashboard 3 Pilar & 35 Kriteria** (target ≥ 90) dan klik **`Perbarui Baseline SHA-256`** jika memasang lewat metode manual `mu-plugins`.

---
*Dokumen ini merupakan bagian dari repositori open source PA WordPress SINOVA Starter Kit.*
