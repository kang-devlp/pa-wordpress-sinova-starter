# Panduan Kontribusi — PA SINOVA Starter Kit

Terima kasih telah membantu menyempurnakan portal resmi Pengadilan Agama berbasis WordPress ini. Berikut arsitektur singkat dan alur kerja standar agar setiap kontribusi tetap aman, ringan, dan kompatibel lintas versi.

---

## Struktur Modul Utama (`wordpress-mu-plugins/`)

- `00-pa-sinova-config.php` — Konstanta versi & public key, helper pengaturan satker, katalog 5 infografis layanan `[pa_sinova_flyer]`, parser peta/sematan HTTPS, seeder 1-klik, File Integrity Monitor (FIM), dan definisi tata letak 4 zona.
- `pa-sinova-hub.php` — Panel **SINOVA Hub**, mesin evaluasi **35 Kriteria & 3 Pilar**, pengekspor CSV/JSON/`SINOVA-URL-MAP.csv`, serta manajemen arsip dokumen publik.
- `pa-security-hardening.php` — Header keamanan web, MFA TOTP, hidden login URL, anti-scraper, serta *Signed GitHub 1-Click Updater* (verifikasi Ed25519 + SHA-256).
- `pa-ui-performance-a11y.php` — UI publik 4 zona, panel aksesibilitas WCAG 2.2 AA, optimasi aset eksternal statis, serta konversi gambar lokal ke WebP via GD.
- `pa-home-page-cache.php` — *Early Page Cache* + integrasi `X-LiteSpeed-Cache-Control`.
- `pa-official-feeds-and-data.php` — Umpan resmi MA RI / Badilag / PTA, Direktori Putusan, data perkara, profil pegawai, & peta yurisdiksi.
- `pa-menu-manager.php`, `pa-content-studio.php`, `pa-visual-builder.php`, `pa-survey-updater.php`, `pa-sipp-list-perkara.php`, `pa-joomla-migration-wizard.php` — Modul fungsional pendukung.

---

## Standar Kode & Keamanan

1. **Backward Compatibility Lintas Satker:** Jangan menghapus opsi database lama maupun menimpa susunan blok/menu kustom satker yang sudah aktif. Selalu beri nilai default aman saat membaca array bersarang (`($arr['key'] ?? 'default')`).
2. **Tanpa `innerHTML` di Frontend:** Seluruh manipulasi DOM sisi pengunjung harus memakai API DOM murni (`createElement`, `textContent`, `replaceChildren`) agar tetap berjalan mulus di mode **CSP Strict / Trusted Types**.
3. **Kompatibilitas Updater:** Kode runtime inti berada pada 12 berkas di `wordpress-mu-plugins/` agar situs yang memperbarui lewat **Update 1-Klik** tetap tersinkron penuh.
4. **Aksesibilitas WCAG 2.2 AA:** Pertahankan kontras warna yang memadai, `aria-label` akurat, ukuran target sentuh minimal `24×24px`, dan pastikan `console.error` bernilai nol.

---

## Menjalankan Pengujian & Build Lokal

```bash
# 1. Uji sintaks seluruh berkas PHP
for f in wordpress-plugin-wrapper/*.php wordpress-mu-plugins/*.php scripts/*.php tests/*.php; do php -l "$f" || exit 1; done

# 2. Jalankan suite tes otomatis
php scripts/run-tests.php

# 3. Verifikasi integritas rilis & checksum
php scripts/sign-release.php --verify
```

Jika mengirim *Pull Request*:
- Jelaskan perubahan serta dampak terhadap satker yang melakukan upgrade dari versi sebelumnya.
- Jangan menyertakan berkas privat (`.env`, `*.key`), hasil cache sementara, atau file konfigurasi lokal ke dalam commit.
- Pastikan seluruh tes dan pemeriksaan linting di GitHub Actions CI lulus.
