FROM php:8.2-apache

# Install dependensi sistem & ekstensi PostgreSQL untuk PHP
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite jika aplikasi pakai routing/URL bersih
RUN a2enmod rewrite

# Composer untuk memasang dependensi (PHPMailer, phpdotenv) saat build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Pasang dependensi lebih dulu agar layer cache efisien.
# vendor/ tidak ikut ter-copy karena dikecualikan di .dockerignore.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader

# Salin kode project ke container
COPY . /var/www/html/

# Pastikan web server punya akses tulis ke folder uploads dan subfolder-nya
RUN mkdir -p /var/www/html/backend/uploads/laporan /var/www/html/backend/uploads/penanganan \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/backend/uploads
