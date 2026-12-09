# Panduan Resmi Keamanan Web, CSP, HMAC API, Cloudflare Turnstile & URL Login Kustom (PA SINOVA v2.6.3)

Panduan teknis ini ditujukan bagi **Administrator TI Satuan Kerja (Administrator WordPress)** untuk mengonfigurasi menu **SINOVA Hub → Pengaturan Lanjutan (IT)** (`wp-admin/admin.php?page=pa-sinova-starter&tab=advanced`) serta memahami arsitektur keamanan berlapis PA SINOVA.

> [!NOTE]
> Seluruh pengaturan pada tab **Pengaturan Lanjutan (IT)** juga mendukung penimpaan (*override*) melalui konstanta di `wp-config.php` bila satker mengelola konfigurasi secara terpusat atau membutuhkan pemulihan darurat.

---

## Daftar Isi

1. [Content Security Policy (CSP) & Header Keamanan Web](#1-content-security-policy-csp--header-keamanan-web)
2. [Otentikasi HMAC-SHA256 (REST API Gateway & Push SIPP)](#2-otentikasi-hmac-sha256-rest-api-gateway--push-sipp)
3. [Cloudflare Turnstile (Anti-Bot & Perlindungan Login)](#3-cloudflare-turnstile-anti-bot--perlindungan-login)
4. [Penyamaran Alamat Login Admin (Custom Login Slug)](#4-penyamaran-alamat-login-admin-custom-login-slug)
5. [Proteksi Bawaan Lainnya, RFC 9116 `security.txt`, & Anti-Phishing](#5-proteksi-bawaan-lainnya-rfc-9116-securitytxt--anti-phishing)

---

## 1. Content Security Policy (CSP) & Header Keamanan Web

PA SINOVA mengirimkan header keamanan HTTP secara konsisten melalui hook WordPress (`wp_headers` + re-emit `template_redirect`) maupun pada jalur **Early Page Cache** (`pa_starter_security_headers_map`), termasuk menyuntikkan atribut `nonce` pada tag `<script>` HTML publik.

### 1.1 Pilihan Mode Keamanan CSP

Buka **SINOVA Hub → Pengaturan Lanjutan (IT)** lalu pilih salah satu mode pada **Mode Keamanan CSP**:

| Mode | Perilaku Teknis | Kapan Digunakan |
| :--- | :--- | :--- |
| **`strict`** *(Default / Rekomendasi)* | Mengirim `script-src 'self' 'nonce-{nonce}' 'strict-dynamic' 'inline-speculation-rules' https://challenges.cloudflare.com` dan `require-trusted-types-for 'script'`. | Website satker standar PA SINOVA atau yang memakai plugin modern kompatibel nonce. |
| **`compat`** *(Kompatibilitas Plugin/Elementor Lawas)* | Mengirim `script-src 'self' 'unsafe-inline' 'inline-speculation-rules' https://challenges.cloudflare.com` tanpa `require-trusted-types-for 'script'`. Seluruh direktif lain (`default-src`, `object-src 'none'`, `frame-ancestors 'self'`, `frame-src`, HSTS, COOP/CORP, XFO, XCTO) **tetap aktif**. | Website hasil adopsi/migrasi atau yang memakai widget Elementor/plugin pihak ketiga lawas yang memicu error inline script atau Trusted Types di Console. |
| **`off`** | Tidak mengirim header `Content-Security-Policy` di frontend publik. Header keamanan dasar (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `CORP`, dan `HSTS` saat HTTPS) tetap aktif. | Sementara saja saat isolasi/troubleshooting konflik skrip plugin pihak ketiga, sebelum kembali ke `compat` atau `strict`. |

### 1.2 Header Keamanan Dasar yang Selalu Dikirim

Pada permintaan halaman publik dan admin, `pa_starter_security_headers_map()` menerapkan:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), interest-cohort=()`
- `Cross-Origin-Opener-Policy: same-origin`
- `Cross-Origin-Resource-Policy: same-origin`
- `X-Permitted-Cross-Domain-Policies: none`
- `Strict-Transport-Security: max-age=63072000; includeSubDomains; preload` *(otomatis saat koneksi HTTPS aktif)*

Pada mode `strict` maupun `compat`, CSP juga menerapkan `default-src 'self'`, `base-uri 'self'`, `object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self' https://putusan3.mahkamahagung.go.id`, `img-src 'self' data: blob: https:`, `font-src 'self' data:`, `style-src 'self' 'unsafe-inline'`, `connect-src 'self' https://challenges.cloudflare.com`, serta `upgrade-insecure-requests;` ketika HTTPS aktif.

### 1.3 Mengisi "Domain Iframe Tambahan"

Pada direktif `frame-src`, PA SINOVA secara otomatis mengizinkan origin resmi pemerintah dan sistem peradilan (`'self'`, `https://*.go.id`, `https://*.mahkamahagung.go.id`, `https://*.badilag.net`, serta host eksternal yang memang disematkan melalui fitur sematan modul).

Jika satker ingin menyematkan aplikasi eksternal lain melalui iframe (misalnya subdomain khusus, layanan survei eksternal tepercaya, atau dashboard non-`.go.id`), masukkan **satu origin HTTPS per baris** pada kolom **Domain Iframe Tambahan**:

```text
https://aplikasi.pa-satker.go.id
https://survei.contoh-layanan.id
```

> [!IMPORTANT]
> Mengisi daftar ini hanya membuka izin dari sisi browser pada website satker Anda (`frame-src`). Apabila server aplikasi tujuan sendiri mengirim header `X-Frame-Options: DENY` / `SAMEORIGIN` atau `Content-Security-Policy: frame-ancestors 'self'`, browser tetap akan menolak sematan sampai pihak pengelola aplikasi tujuan mengizinkannya.

### 1.4 Cara Uji & Verifikasi CSP Setelah Mengubah Pengaturan

1. Setelah klik **Simpan Pengaturan Lanjutan**, klik tombol **Bersihkan Cache** di bilah atas SINOVA Hub.
2. Buka halaman publik situs menggunakan jendela **Incognito** agar terbebas dari cache browser admin.
3. Tekan `F12` → tab **Console**: pastikan tidak ada galat berwarna merah bertuliskan `Refused to execute inline script`, `Refused to load the frame`, atau `This document requires 'TrustedScript' assignment`. Jika muncul akibat plugin lawas, turunkan sementara ke mode `compat`, bersihkan cache, lalu uji ulang.
4. Dari terminal, periksa header HTTP respons:

```bash
curl -sI https://domain-satker.go.id/ | grep -iE 'content-security-policy|strict-transport-security|x-frame-options|x-content-type-options'
```

*(Opsional)* Penimpaan via `wp-config.php`:

```php
define('PA_CSP_MODE', 'strict'); // atau 'compat' / 'off'
```

---

## 2. Otentikasi HMAC-SHA256 (REST API Gateway & Push SIPP)

PA SINOVA menyediakan namespace REST API `/wp-json/pa-sinova/v1/*` untuk mendorong data dari **server SIPP lokal**, **SIMTEPA**, maupun portal Laravel/internal satker tanpa perlu menyimpan kata sandi admin WordPress di skrip luar. Seluruh endpoint diamankan menggunakan tanda tangan kriptografi **HMAC-SHA256 + Timestamp + Anti-Replay Nonce**.

### 2.1 Mengaktifkan & Membuat Secret Key

1. Buka **SINOVA Hub → Pengaturan Lanjutan (IT)**.
2. Pada bagian **Otentikasi HMAC Secret (REST API Gateway & Push SIPP)**:
   - Centang **Generate Secret Key 64-karakter baru secara acak (kriptografis CSPRNG)** agar sistem membuatkan kunci acak yang kuat secara otomatis saat disimpan; **atau**
   - Masukkan kunci rahasia manual minimal **32 karakter** hex/alfanumerik.
3. Klik **Simpan Pengaturan Lanjutan**, lalu salin nilai **Secret Key HMAC API** ke konfigurasi server SIPP/aplikasi pengirim secara aman (jangan di-commit ke repositori publik).

*(Opsional)* Penimpaan via `wp-config.php`:

```php
define('PA_SINOVA_HMAC_SECRET', 'isi-kunci-rahasia-minimal-32-karakter');
```

### 2.2 Spesifikasi Header & Rumus Canonical Signature

Setiap permintaan HTTP ke `/wp-json/pa-sinova/v1/*` wajib menyertakan tiga header berikut (`pa_sinova_verify_hmac()` di `wordpress-mu-plugins/pa-sinova-hub.php`):

| Header HTTP | Format & Aturan Validasi |
| :--- | :--- |
| `X-PA-Sinova-Timestamp` | Angka Unix timestamp UTC (detik), toleransi selisih waktu maksimal **±120 detik** terhadap jam server WordPress (`abs(time() - ts) <= 120`). |
| `X-PA-Sinova-Nonce` | String acak unik per permintaan sepanjang **16–64 karakter** dengan pola `[A-Za-z0-9_-]`. Setiap nonce hanya berlaku **satu kali** (disimpan di transient server selama **180 detik** untuk menolak replay attack). |
| `X-PA-Sinova-Signature` | Hash `HMAC-SHA256` format hex lowercase (64 karakter) dari **canonical string** dengan secret key satker. |

Rumus **canonical string** (pemisah baris wajib `\n` / LF, bukan CRLF):

```text
{METHOD}\n{ROUTE}\n{TIMESTAMP}\n{NONCE}\n{SHA256_HEX_RAW_BODY}
```

Keterangan komponen:
- `{METHOD}`: Metode HTTP huruf kapital (`GET` atau `POST`).
- `{ROUTE}`: Rute REST WordPress diawali `/` **tanpa** prefix `/wp-json` dan **tanpa** query string (contoh: `/pa-sinova/v1/ping` atau `/pa-sinova/v1/documents`).
- `{TIMESTAMP}`: Nilai yang sama persis dengan header `X-PA-Sinova-Timestamp`.
- `{NONCE}`: Nilai yang sama persis dengan header `X-PA-Sinova-Nonce`.
- `{SHA256_HEX_RAW_BODY}`: `hash('sha256', $rawBody)` lowercase hex. Untuk metode **`GET`**, server WordPress memaksa `$rawBody = ''` (string kosong, SHA-256 = `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855`). Untuk **`POST`**, gunakan byte JSON persis seperti yang dikirim di body HTTP.

### 2.3 Uji Koneksi Cepat `/ping` via CLI (`curl` + `openssl`)

Jalankan perintah berikut dari terminal Linux/macOS (ganti `HOST` dan `SECRET`):

```bash
HOST="https://domain-satker.go.id"
SECRET="TEMPATKAN_SECRET_KEY_MIN_32_KARAKTER"
ROUTE="/pa-sinova/v1/ping"
TS="$(date -u +%s)"
NONCE="$(openssl rand -hex 16)"
BODY_HASH="e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
CANONICAL=$(printf "GET\n%s\n%s\n%s\n%s" "$ROUTE" "$TS" "$NONCE" "$BODY_HASH")
SIG=$(printf "%s" "$CANONICAL" | openssl dgst -sha256 -hmac "$SECRET" -hex | awk '{print $NF}')

curl -sS "${HOST}/wp-json${ROUTE}" \
  -H "X-PA-Sinova-Timestamp: ${TS}" \
  -H "X-PA-Sinova-Nonce: ${NONCE}" \
  -H "X-PA-Sinova-Signature: ${SIG}"
```

Respons sukses (`HTTP 200`):

```json
{
  "ok": true,
  "site": "https://domain-satker.go.id/",
  "server_time": "2026-12-01T04:00:00+00:00",
  "module_count": 35,
  "counts": []
}
```

### 2.4 Daftar 8 Endpoint Resmi `/wp-json/pa-sinova/v1`

| Metode & Endpoint | Fungsi | Parameter / Struktur Body JSON Utama |
| :--- | :--- | :--- |
| `GET /wp-json/pa-sinova/v1/ping` | Uji koneksi API, jam server, jumlah modul, dan statistik arsip | Tanpa body |
| `GET /wp-json/pa-sinova/v1/catalog` | Mengambil definisi katalog modul arsip & periode aktif | Tanpa body |
| `POST /wp-json/pa-sinova/v1/sipp/push-hearings` | Mendorong jadwal sidang harian dari server SIPP lokal (maks. 300 baris per request) | `{"date":"YYYY-MM-DD","replace_date":true,"items":[{"nomor":"...","agenda":"...","ruang":"...","jam":"09.00 WIB"}]}` |
| `POST /wp-json/pa-sinova/v1/sipp/push-decisions` | Mendorong daftar putusan pilihan dari SIPP | `{"replace_all":false,"items":[{"nomor":"...","amar":"...","jenis":"...","tanggal":"YYYY-MM-DD","doc_url":"https://...","majelis":"...","status":"Berkekuatan Hukum Tetap"}]}` |
| `POST /wp-json/pa-sinova/v1/simtepa/push-staff` | Sinkronisasi daftar pegawai/pejabat dari SIMTEPA atau gateway lokal | `{"replace_all":false,"items":[{...}]}` *(atau key `data`)* |
| `GET /wp-json/pa-sinova/v1/documents` | Mengambil daftar dokumen arsip terbit | Query opsional `?slug=lra` (tetap **tidak** dimasukkan ke `{ROUTE}` signature) |
| `POST /wp-json/pa-sinova/v1/upsert` | Menambah atau memperbarui 1 dokumen arsip modul | `page_slug`, `year` (2017–2035), `sub_group`, `period_key`, `title`, `source_type` (`wp_pdf` / `gdrive` / `external`), `doc_url` atau `pdf_base64` (maks. 10 MB, harus `%PDF-`), `updated_by` |
| `POST /wp-json/pa-sinova/v1/delete` | Menghapus dokumen arsip (beserta file lokal bila `wp_pdf`) | `{"page_slug":"...","year":2026,"sub_group":"...","period_key":"..."}` |

### 2.5 Otomatisasi Push SIPP Lokal via Cron

Repositori ini telah menyertakan contoh skrip siap pakai untuk server lokal SIPP pada [`scripts/sipp-push-example.php`](../scripts/sipp-push-example.php). Skrip tersebut membaca jadwal sidang hari berjalan dari database MySQL SIPP (`perkara_jadwal_sidang`), menyusun signature HMAC-SHA256 secara otomatis, lalu melakukan `POST` ke `/wp-json/pa-sinova/v1/sipp/push-hearings`.

Contoh penjadwalan cron setiap 30 menit di server SIPP lokal (jam kerja 07.00–17.00):

```cron
*/30 7-17 * * 1-5 PA_WP_URL="https://domain-satker.go.id" PA_HMAC_SECRET="SECRET_64_CHAR" SIPP_DB_HOST="127.0.0.1" SIPP_DB_NAME="sipp" SIPP_DB_USER="sipp_ro" SIPP_DB_PASS="PASSWORD" php /opt/sinova/sipp-push-example.php >> /var/log/sinova-sipp-push.log 2>&1
```

### 2.6 Kode Status Error API & Troubleshooting

| Status HTTP | Kode Error | Penyebab & Solusi |
| :--- | :--- | :--- |
| **`400`** | `sinova_bad_json` | Payload JSON tidak valid atau `Content-Type` / body terpotong. |
| **`401`** | `sinova_ts_invalid` | Jam server pengirim selisih lebih dari 120 detik dengan server web; sinkronkan NTP (`chrony` / `systemd-timesyncd`). |
| **`401`** | `sinova_nonce_invalid` / `sinova_nonce_replay` | Panjang nonce di luar 16–64 karakter, memakai karakter terlarang, atau nonce dipakai ulang dalam 180 detik. |
| **`401`** | `sinova_sig_invalid` | Header `X-PA-Sinova-Signature` bukan string hex 64 karakter. |
| **`403`** | `sinova_sig_mismatch` | Canonical string atau secret key tidak cocok. Periksa urutan `\n`, pemakaian `GET` body kosong `""`, dan jangan sertakan `/wp-json` atau query `?slug=...` di dalam `{ROUTE}`. |
| **`422`** | `sinova_bad_slug` / `sinova_pdf_*` / `pa_empty_staff` | Field payload tidak lolos validasi (ukuran PDF > 10 MB, bukan `%PDF-`, tahun di luar 2017–2035, atau daftar items kosong). |
| **`503`** | `sinova_key_missing` | Secret Key HMAC belum disimpan pada **Pengaturan Lanjutan (IT)** atau panjangnya kurang dari 32 karakter. |

---

## 3. Cloudflare Turnstile (Anti-Bot & Perlindungan Login)

Cloudflare Turnstile melindungi formulir login WordPress dari bot otomatis tanpa mengharuskan admin memecahkan puzzle gambar.

### 3.1 Langkah Aktivasi

1. Masuk ke dashboard **Cloudflare → Turnstile → Add widget**.
2. Isi nama widget (misalnya `Login Admin PA`), masukkan hostname resmi satker (misalnya `pa-satker.go.id` atau subdomain terkait), lalu pilih Widget Mode **Managed**.
3. Salin **Site Key** dan **Secret Key** yang dihasilkan (`0x4AAAAAA...`).
4. Tempel keduanya pada **SINOVA Hub → Pengaturan Lanjutan (IT) → Cloudflare Turnstile**, lalu klik **Simpan Pengaturan Lanjutan**.

*(Opsional)* Penimpaan via `wp-config.php`:

```php
define('PA_TURNSTILE_SITE_KEY', '0x4AAAAAA...');
define('PA_TURNSTILE_SECRET_KEY', '0x4AAAAAA...');
```

### 3.2 Perilaku Fallback Offline / Lokal & Pemulihan Darurat

- Jika **Turnstile Site Key** atau **Turnstile Secret Key** dikosongkan — atau jika format kunci yang tersimpan tidak valid (misalnya terisi otomatis oleh *password manager* browser, salah salin, atau kedua kunci bernilai sama) — halaman login secara otomatis menggunakan **CAPTCHA aritmetika bertanda tangan HMAC-SHA256 + field Honeypot tersembunyi** yang berjalan 100% di server sendiri tanpa koneksi ke `challenges.cloudflare.com`, sehingga admin tidak terkunci.
- Mode CSP `strict` dan `compat` bawaan PA SINOVA sudah menyertakan `https://challenges.cloudflare.com` dalam direktif `script-src`, `connect-src`, dan `frame-src`, sehingga Turnstile bekerja lancar tanpa perlu melonggarkan CSP secara global.
- Jika format kunci `0x4...` valid namun hostname belum didaftarkan di dashboard Cloudflare atau widget dihapus, admin dapat menonaktifkan Turnstile sementara melalui `wp-config.php`:

```php
define('PA_DISABLE_TURNSTILE', true); // Nonaktifkan sementara Cloudflare Turnstile (kembali ke CAPTCHA offline)
```

---

## 4. Penyamaran Alamat Login Admin (Custom Login Slug)

Fitur ini memindahkan akses masuk administrator dari alamat standar `/wp-login.php` dan `/wp-admin/` ke jalur khusus satker guna meredam serangan brute-force dan pemindai bot otomatis.

### 4.1 Aturan Slug & Cara Kerja

Aturan validasi (`pa_sinova_sanitize_login_slug()`):
- Panjang **4–40 karakter**, hanya huruf kecil (`a–z`), angka (`0–9`), dan tanda hubung (`-`).
- Tidak boleh memakai kata tercadang sistem (`wp-admin`, `wp-login`, `wp-login-php`, `wp-content`, `wp-includes`, `wp-json`, `wp-cron`, `xmlrpc`, `admin`, `login`, `dashboard`, `beranda`, `feed`, `author`, `search`, `robots`, `sitemap`, `lra`, `dipa`).
- Tidak boleh bertabrakan dengan slug halaman publik yang sudah berstatus `publish`.

Ketika aktif (misal diisi `gerbang-ti-pa`):
1. Halaman login aktif hanya pada `https://domain-satker.go.id/gerbang-ti-pa/`.
2. Permintaan langsung ke `/wp-login.php` atau `/wp-admin/` oleh pengunjung belum login akan ditolak dengan **Stealth 404 (Not Found)** dan dicatat ke **Log Kejadian Keamanan** (`hidden-login-probe` / `hidden-admin-probe`).

### 4.2 Verifikasi Wajib & Pemulihan Darurat (`wp-config.php`)

Sebelum menutup sesi admin setelah mengubah **Slug URL Login Kustom**:
1. Buka tab baru mode **Incognito / Private**.
2. Kunjungi `https://domain-satker.go.id/wp-login.php` → pastikan mengembalikan halaman 404.
3. Kunjungi `https://domain-satker.go.id/<slug-baru>/` → pastikan formulir login tampil normal dan dapat dipakai masuk.
4. Catat alamat login baru di pengelola sandi (*password manager*) tim TI satker.

Jika admin lupa slug atau terkunci dari TOTP MFA, pulihkan sementara melalui SFTP / File Manager hosting pada file `wp-config.php` (sebelum baris `/* That's all, stop editing! */`):

```php
define('PA_DISABLE_CUSTOM_LOGIN', true); // Nonaktifkan sementara Custom Login Slug
define('PA_DISABLE_CUSTOM_MFA', true);   // Nonaktifkan sementara TOTP MFA jika perangkat hilang
define('PA_DISABLE_TURNSTILE', true);    // Nonaktifkan sementara Cloudflare Turnstile jika domain/sitekey bermasalah
```

> [!WARNING]
> Segera hapus konstanta pemulihan darurat tersebut dari `wp-config.php` begitu admin berhasil masuk kembali dan memperbarui slug, Turnstile, atau mengatur ulang MFA.

---

## 5. Proteksi Bawaan Lainnya, RFC 9116 `security.txt`, & Anti-Phishing

Selain 4 pengaturan pada tab **Pengaturan Lanjutan (IT)**, PA SINOVA mengaktifkan beberapa lapisan pengamanan pada modul `pa-security-hardening.php` yang dapat dipantau pada tab **Keamanan & Akses**:

1. **Anti-AI Crawler Bot & Search Flood (3 Lapis)**:
   - Pemblokiran bot AI & scraper komersial agresif (`GPTBot`, `ClaudeBot`, `Bytespider`, `CCBot`, `PerplexityBot`, `AhrefsBot`, `SemrushBot`, dll.) melalui aturan `.htaccess`, Early PHP WAF HTTP 403, dan direktif `robots.txt` sambil tetap membuka whitelist untuk mesin pencari resmi (`Googlebot`, `Bingbot`) dan audit kinerja (`Lighthouse`).
   - Pembatasan laju (*rate-limiter*) kueri pencarian publik `/?s=` maksimal 20 permintaan per 60 detik per hash IP (`HTTP 429`).
2. **TOTP MFA (RFC 6238) & Kebijakan Sesi**:
   - Autentikasi dua faktor aplikasi authenticator (Google/Microsoft Authenticator) dengan 8 kode pemulihan (*recovery codes*), kebijakan kata sandi minimal 10 karakter untuk akun berhak istimewa, dan batas sesi diam (*idle timeout*) 60 menit.
3. **File Integrity Monitor (FIM SHA-256) & `uploads/sinova-docs/.htaccess`**:
   - Memantau integritas SHA-256 seluruh berkas inti PA SINOVA beserta `.htaccess`, serta menonaktifkan eksekusi PHP di direktori unggahan arsip PDF `wp-content/uploads/sinova-docs/`.
4. **RFC 9116 `security.txt`**:
   - Diterbitkan otomatis pada `https://domain-satker.go.id/.well-known/security.txt` menggunakan alamat email resmi yang tercatat di Identitas Satker.
5. **Anti-Phishing & Eskalasi Penyalahgunaan**:
   - Portal resmi satuan kerja Peradilan Agama wajib menggunakan domain terverifikasi pemerintah **`.go.id`** (kartu status verifikasi domain tersedia langsung di bagian bawah tab **Keamanan & Akses**).
   - Jika menemukan situs tiruan (*phishing*) atau penyalahgunaan kode/identitas satker, segera dokumentasikan URL, tangkapan layar, dan header WHOIS/DNS lalu eskalasikan ke **Admin TI Satker**, **Gov-CSIRT / BSSN**, **PANDI / Registrar Domain**, **Aduan Konten Komdigi (`aduankonten.id`)**, dan **Google Safe Browsing**.

---

*Dokumen pelengkap untuk administrasi umum & pengelolaan konten satker tersedia pada [Buku Panduan Admin PA SINOVA (`PANDUAN-ADMIN-PA-SINOVA.md`)](PANDUAN-ADMIN-PA-SINOVA.md) dan versi PDF [`PANDUAN-ADMIN-PA-SINOVA.pdf`](PANDUAN-ADMIN-PA-SINOVA.pdf).*
