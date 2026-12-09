FROM wordpress:php8.3-apache

# Aktifkan modul Apache yang digunakan oleh .htaccess.hardened.example & SINOVA Starter Kit
RUN a2enmod rewrite headers expires deflate

# Pastikan direktori wp-content/cache & mu-plugins kompatibel dengan permission www-data
RUN mkdir -p /var/www/html/wp-content/cache/pa-pages \
    && chown -R www-data:www-data /var/www/html/wp-content
