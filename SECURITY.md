# Kebijakan Keamanan — PA SINOVA Starter Kit

Website Pengadilan Agama adalah infrastruktur layanan informasi publik resmi pemerintah (`.go.id`). Keamanan, integritas pembaruan, dan keandalan operasional menjadi prioritas utama proyek ini.

---

## Melaporkan Celah Keamanan

Mohon **jangan** mempublikasikan celah keamanan atau bukti eksploitasi secara terbuka melalui *GitHub Issues* atau *Pull Request*.

1. Gunakan fitur **Security → Advisories → Report a vulnerability** (*Private Vulnerability Reporting*) pada repositori ini.
2. Sertakan versi plugin (`PA_SINOVA_STARTER_VERSION` & `PA_SINOVA_STARTER_BUILD`), konfigurasi singkat (*CSP mode*, *WordPress version*, *PHP version*), serta langkah reproduksi dan dampak yang diamati.

---

## Verifikasi Integritas Rilis & Rantai Pasok (*Supply-Chain Security*)

Sejak **v3.0 — Canopus (build `20261203-1`)**, seluruh pembaruan resmi PA SINOVA dilindungi verifikasi kriptografis dua lapis:

1. **Tanda Tangan Manifes Ed25519 (`version.json`):**
   - `version.json` ditandatangani secara *detached* menggunakan kunci privat Ed25519 milik pengelola utama (*disimpan terpisah di luar repositori*).
   - Kunci publik resmi tertanam pada konstanta `PA_SINOVA_RELEASE_PUBKEYS_B64` di `wordpress-mu-plugins/00-pa-sinova-config.php`:
     `iV74S3wreeYKEnG7ae7b7CepOEARZH0CsRBc8qLr9Zg=` (SHA-256: `98c102c5d53eda8d2b4282d7ffbc7c7ab9ba729d335b5f525a49bbe48bf03503`).
2. **Validasi Digest SHA-256 per Berkas (`files_sha256` & `CHECKSUMS.sha256`):**
   - Sebelum menimpa satu berkas pun pada proses **Update 1-Klik**, plugin memverifikasi tanda tangan Ed25519 manifes terlebih dahulu lalu mencocokkan hash SHA-256 mentah setiap berkas yang diunduh.
   - Paket ZIP rilis (`dist/pa-sinova-starter.zip`) disertai berkas verifikasi `dist/CHECKSUMS.sha256`.

Verifikasi lokal secara manual menggunakan PHP CLI atau `sha256sum`:

```bash
php scripts/sign-release.php --verify
sha256sum -c dist/CHECKSUMS.sha256
```

---

## Fitur Pertahanan Bawaan & Tanggung Jawab Tim TI Satker

### Ditangani oleh Plugin
- **Header Keamanan Modern Web:** `Content-Security-Policy` (mode *Compat* maupun *Strict Nonce + Trusted Types*), `Strict-Transport-Security` (HSTS Preload), `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `COOP`, dan `CORP`.
- **Autentikasi & Akses Admin:** MFA TOTP RFC 6238 lokal, pembatasan percobaan login (*rate limit*), Cloudflare Turnstile, slug login tersembunyi, serta *idle logout* 60 menit.
- **Integritas & Perlindungan Server:** File Integrity Monitor (`FIM SHA-256`), proteksi `.htaccess` unggahan PDF & pemblokir scraper AI agresif, sanitasi ketat URL sematan HTTPS, serta perlindungan *formula injection* pada ekspor CSV.

### Kewajiban Pengelola Server Satker (SK Dirjen Badilag 2722/2026)
- Gunakan **HTTPS aktif** (TLS ≥ 1.2) dan hanya gunakan pada domain resmi **`.go.id`** saat tayang produksi.
- Pastikan versi **PHP ≥ 8.1** (disarankan **PHP 8.2 / 8.3** dengan OPcache & GD WebP aktif) serta nonaktifkan `display_errors` di produksi.
- Gunakan akun database khusus satker dengan hak akses minimal (*least privilege*) dan lakukan cadangan (*backup offsite*) database + `wp-content/` secara berkala.
- Gunakan panduan lengkap konfigurasi CSP & HMAC API di [docs/PANDUAN-KEAMANAN-WEB-CSP-API.md](docs/PANDUAN-KEAMANAN-WEB-CSP-API.md).
