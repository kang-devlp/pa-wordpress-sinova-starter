# Catatan Rilis Resmi `v3.1 — Canopus`

**Tanggal Rilis:** 3 Desember 2026  
**Versi & Kode Generasi:** `v3.1 — Canopus` (`build 20261203-5`)  
**Kompatibilitas Minimum:** WordPress `6.2+` · PHP `8.1 – 8.4` · Tema **Astra Free** / Block Theme

---

## Ringkasan Pembaruan Utama (`v3.1`)

1. **Lipat Otomatis Konten Tahun Mendatang (`2027`), Triwulan, Semester, & Bulan (`pa-sinova-hub.php`):**
   - Tahun berjalan (mis. `2026`) terbuka penuh secara default, sedangkan slot tahun mendatang yang masih kosong (mis. `2027`), serta triwulan, semester, dan bulan yang belum tiba otomatis diringkas agar halaman tidak memanjang ke bawah.
   - Begitu kalender memasuki periode tersebut (atau saat dokumen mulai diunggah), kartu otomatis terbuka sendiri tanpa campur tangan admin.
2. **Transparansi & 23 Modul di Dashboard SINOVA Hub (`pa-sinova-hub.php`):**
   - Menambahkan tab khusus **Transparansi & 23 Modul** serta pintasan kategori di sidebar admin (mengikuti RBAC peran) agar seluruh modul dokumen termasuk **Neraca**, **CALK**, **PNBP**, **BMN/Aset**, **Prodeo**, **LHKASN**, **LIPA 17/18**, dan **MoU** langsung terlihat dan dapat diakses dari SINOVA Hub, sementara skor kepatuhan tetap akurat menjaga 35 kriteria wajib (`docs/SINOVA-URL-MAP.csv`).
   - Memperbaiki pemeriksaan `W1.3` (`yurisdiksi`), pemeriksaan `B4.4` berbasis kalender, tombol unggah berdasarkan slug laman aktual, typo migrasi, dan pengalihan tab `dashboard`.
3. **SIMTEPA Plug-and-Play (`/share/profil_ketua/json/...` & Multi-URL):**
   - Cukup tempelkan tautan berbagi JSON maupun HTML dari SIMTEPA MA RI (`https://simtepa.mahkamahagung.go.id/share/profil_ketua/json/...`): parser otomatis mendeteksi JSON objek tunggal maupun daftar pegawai, memetakan `nama_gelar`, foto formal `img.badilag.net/cache/foto_formal/300/...`, pangkat/golongan, TMT, riwayat pendidikan/jabatan bersih dari tag HTML, dan kepatuhan LHKPN.
   - Mendukung **banyak tautan JSON/HTML SIMTEPA** sekaligus serta opsi sinkronisasi otomatis nama/jabatan/foto Ketua PA ke profil Sambutan Beranda.
4. **Coverflow 3D Pimpinan & Opsi Navbar Bergaya Mahkamah Agung RI (Opsional):**
   - Tambahan opsi **Coverflow 3D Jajaran Pimpinan / Profil Pegawai** (hover halus, klik kartu samping, panah emas, keyboard, swipe, plus modal detail) via pengaturan `leader_display_mode` atau shortcode `[pa_pimpinan_showcase]`.
   - Opsi `navbar_style = 'ma_centered'` untuk menampilkan bilah navigasi putih bersih dengan logo satker tepat di tengah (menu klasik hijau-emas tetap menjadi bawaan aman).
5. **9 Variasi Backdrop Hero Kantor Elegan (`pa_sinova_hero_pattern_catalog()`):**
   - Menambah pilihan corak latar di belakang foto gedung satker menjadi 9 opsi berwibawa (`islamic`, `mihrab_gold`, `emerald_silk`, `judicial_marble`, `batik`, `nusantara_parang`, `songket`, `celestial_grid`, `none`).
6. **Live PTSP 5 Perkara + Auto-Scroll ke Atas, Gaya Pintasan Layanan, SKM Rapi, Tooltip Anti-Ketutup, & Kategori Pos:**
   - **Live PTSP (`[pa_sipp_list_perkara]`):** Default diringkas menjadi **`5` perkara** yang tampil dengan animasi gulir ke atas bertahap (*auto-scroll ticker* menelusuri hingga 25 perkara terkini layaknya layar jadwal sidang/PTSP), tombol jeda `⏸ Auto`, jeda otomatis saat kursor/filter aktif, serta non-blocking public SSR.
   - **Pintasan Layanan Utama 4 Gaya + Keseimbangan SKM & Direktori Publik:** Tersedia 4 variasi (`cards`, `emerald_band`, `dock_strip`, `editorial_list`) dengan ruang napas lebih lega; kartu SKM tidak lagi tertarik memanjang kosong dan Direktori Publik desktop ditata 3 kolom.
   - **Audit Tooltip & Hover Stacking:** Tooltip Area I–VI Zona Integritas dan subjudul kartu kini membuka ke atas tanpa tertutup kartu tetangga (`transform: none` setelah reveal + penyesuaian `z-index`).
   - **Pengumuman & Panggilan Ghaib:** Tab **Panggilan Ghaib** dipisahkan sebagai tab tersendiri; operator dapat mengatur urutan tab dan tab aktif pertama (`satker`, `ghaib`, `ma`, `badilag`, `pta`, atau otomatis).
   - **Pojok Edukasi & Tab Artikel Hukum:** Shortcode `[pa_sinova_articles layout="tabs"]` ditempatkan di Zona 3 dan halaman `/artikel-hukum/`.
   - **Berita Satker Adaptif, Widget Pos per Kategori & Sub-Menu Kategori (`[pa_category_posts]`):** Dukungan `size`, `columns`, `layout`, tab filter multi-kategori otomatis (`show_tabs`), widget WordPress **`PA SINOVA — Pos per Kategori`**, blok beranda `category_posts`, `Edit with KangDevlp`, serta target sub-menu **`Arahkan ke Kategori Pos WP`** (`switch_category`).
   - **Footer Bersih & Panduan Fitur v3.1 (PDF):** Baris hak cipta footer bersih tanpa `Devlpr Community` (otomatis nama Satuan Kerja), dan ringkasan penggunaan fitur tersedia di [`docs/PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf`](PANDUAN-FITUR-BARU-V3.1-CANOPUS.pdf).
   - **Feed Media Sosial Opsional (`[pa_social_feed]`):** Menampilkan foto & caption singkat dari Instagram RSS/Behold JSON, YouTube RSS **tanpa API**, TikTok/FB/X RSS, atau input manual.
7. **Perbaikan Target Sub-Menu, Kehalusan Animasi, Cache & Kredit Komunitas:**
   - **Target Sub-Menu & Pengalihan Laman (`pa-menu-manager.php`):** Mendukung ganti Laman WP tujuan (`switch_page`), arahkan URL tab sama (`redirect_same`) / tab baru (`redirect`), penyematan terisolasi per `nav_menu_item`, URL relatif/domain telanjang, serta penyimpanan JSON bulk tahan batas `max_input_vars`.
   - **Kehalusan UI & Perbaikan Audit:** Perbaikan Coverflow `source="all"` -> `pegawai`, `scroll-behavior: smooth`, pemangkasan `will-change` idle di hero/ticker, `contain: layout style`, serta jeda otomatis marquee ticker di luar layar (`IntersectionObserver`).
   - **PA Mimika** dan **PA Kuningan** resmi tercantum bersama **PA Bintuhan** dan **PA Sumedang** pada kredit kolaborasi pengembang.
   - Pengecualian parameter tracking (`utm_*`, `fbclid`, `gclid`) + kunci anti-stampede `300` detik di `pa-home-page-cache.php`, *negative cache* updater GitHub 30 menit, serta penghindaran pemuatan wizard migrasi pada pengunjung publik.

---

## Jaminan Upgrade Aman Tanpa Merusak Data & Catatan Performa Shared Hosting

- **Non-Destruktif 100%:** Satuan kerja yang melakukan *upgrade* dari `v2.x` atau `v3.0` ke `v3.1` tetap mempertahankan susunan beranda eksisting, berita, dokumen transparansi, data SIPP/SIMTEPA, menu, dan pengaturan identitasnya. Opsi visual baru (Navbar MA, Coverflow Pimpinan, Feed Medsos) bernilai *off*/klasik secara bawaan dan dapat diaktifkan kapan saja melalui **SINOVA Hub → Pengaturan**.
- **Catatan Optimasi Server Produksi (Khusus Hosting cPanel/LiteSpeed dengan PHP Lambat >10 detik):**
  - Pada pengujian server shared hosting dengan ratusan file PHP aktif per request (mis. saat menonaktifkan atau belum mengaktifkan OPcache), kompilasi ulang skrip PHP bisa menambah *Time to First Byte* hingga ~15 detik saat *cache* miss.
  - **Rekomendasi cPanel:** Aktifkan ekstensi **`opcache`** pada menu **Select PHP Version** di cPanel, pastikan **LiteSpeed Cache** aktif (non-konflik dengan aturan `.htaccess`), dan tekan tombol **Bersihkan Cache** di SINOVA Hub setelah memperbarui ke `v3.1`.
