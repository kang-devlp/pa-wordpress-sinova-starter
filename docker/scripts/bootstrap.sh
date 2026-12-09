#!/bin/sh
set -eu

WP_URL="${WP_URL:-http://localhost:8080}"
WP_TITLE="${WP_TITLE:-Pengadilan Agama SINOVA (Dev Lokal)}"
WP_LOCALE="${WP_LOCALE:-id_ID}"
WP_ADMIN_USER="${WP_ADMIN_USER:-admin}"
WP_ADMIN_PASSWORD="${WP_ADMIN_PASSWORD:-SinovaDev!2026}"
WP_ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@pa-sinova.local}"

echo "==> Menunggu wp-config.php siap dari container WordPress..."
i=0
while [ ! -f /var/www/html/wp-config.php ]; do
  i=$((i + 1))
  if [ "$i" -gt 30 ]; then
    echo "ERROR: /var/www/html/wp-config.php tidak ditemukan setelah 30 detik." >&2
    exit 1
  fi
  sleep 1
done

echo "==> Cek status instalasi WordPress..."
if ! wp core is-installed >/dev/null 2>&1; then
  echo "==> Menjalankan instalasi WordPress awal..."
  wp core install \
    --url="$WP_URL" \
    --title="$WP_TITLE" \
    --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASSWORD" \
    --admin_email="$WP_ADMIN_EMAIL" \
    --skip-email
else
  echo "==> WordPress sudah terpasang, melewati wp core install."
fi

echo "==> Mengatur bahasa Indonesia ($WP_LOCALE) dan zona waktu Asia/Jakarta..."
wp language core install "$WP_LOCALE" --activate || true
wp option update timezone_string "Asia/Jakarta"
wp option update date_format "j F Y"
wp option update time_format "H:i"
wp option update blog_public "1"

echo "==> Memasang & mengaktifkan tema Astra (prasyarat SINOVA Starter Kit)..."
if ! wp theme is-installed astra >/dev/null 2>&1; then
  wp theme install astra --activate
else
  wp theme activate astra
fi

echo "==> Mengatur struktur Permalink ke Post name (/%postname%/)..."
wp rewrite structure '/%postname%/' --hard
wp rewrite flush --hard

# Pastikan .htaccess berisi blok standar WordPress
if [ ! -f /var/www/html/.htaccess ] || ! grep -q "BEGIN WordPress" /var/www/html/.htaccess; then
  cat <<'EOF' > /var/www/html/.htaccess
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
EOF
fi

echo "==> Inisialisasi tabel database SINOVA, data sampel, & Seeder 1-Klik..."
wp eval '
  if (function_exists("pa_sinova_ensure_table")) {
      pa_sinova_ensure_table();
  }
  if (function_exists("pa_portal_records_ensure_table")) {
      pa_portal_records_ensure_table();
  }
  if (function_exists("pa_sinova_register_roles")) {
      pa_sinova_register_roles();
  }
  update_option("pa_sinova_adoption_autochecked", "bootstrap", false);
  $res = pa_sinova_run_starter_seeder(false, true);
  echo "Seeder result: " . wp_json_encode($res) . PHP_EOL;

  // Pastikan baseline FIM tercatat bersih untuk instalasi lokal awal
  if (function_exists("pa_starter_fim_current_hashes")) {
      update_option("pa_starter_fim_baseline", array(
          "recorded_at" => gmdate("Y-m-d H:i:s") . " UTC",
          "hashes"      => pa_starter_fim_current_hashes(),
      ), false);
  }
'

# Hapus cache HTML lama jika ada agar halaman pertama dirender fresh
rm -rf /var/www/html/wp-content/cache/pa-homepage.html /var/www/html/wp-content/cache/pa-pages/*.html 2>/dev/null || true

echo "==> Verifikasi daftar MU-Plugins aktif:"
wp plugin list --status=must-use

echo "==> Setup PA SINOVA lokal selesai!"
