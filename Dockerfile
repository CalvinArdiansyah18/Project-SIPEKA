FROM php:8.2-apache

# Install dependensi PostgreSQL (libpq-dev) & ekstensi PHP PDO/PGSQL
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite untuk routing/redirect bila diperlukan
RUN a2enmod rewrite

# DocumentRoot tetap di /var/www/html karena index.php ada di root
COPY . /var/www/html/

# Pastikan web server punya akses tulis ke folder uploads dan subfolder-nya
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/backend/uploads