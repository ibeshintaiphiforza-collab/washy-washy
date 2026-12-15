# ============================================================
#  Washy Washy — image produksi
#
#  Tahap 1 (assets)  : build aset frontend lewat Vite (npm run build)
#  Tahap 2 (runtime) : nginx + php-fpm dalam satu container
#
#  Hasil akhir tidak memuat node_modules maupun tool build.
# ============================================================

# ------------------------------------------------------------
# Tahap 1 — build aset frontend
# ------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /build

# Manfaatkan cache layer: dependensi jarang berubah.
COPY package.json package-lock.json ./
RUN npm ci

# Konfigurasi build + sumber daya yang dibutuhkan Vite.
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources

RUN npm run build


# ------------------------------------------------------------
# Tahap 2 — runtime nginx + php-fpm
# ------------------------------------------------------------
FROM php:8.2-fpm-alpine AS runtime

# Paket sistem: nginx, supervisor, dan pustaka yang dibutuhkan
# ekstensi PHP (gd butuh libpng/libjpeg/freetype).
RUN apk add --no-cache \
        nginx \
        supervisor \
        curl \
        bash \
        libpng \
        libjpeg-turbo \
        freetype \
        icu-libs \
        oniguruma \
        libzip \
    && apk add --no-cache --virtual .build-deps \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        icu-dev \
        oniguruma-dev \
        libzip-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        gd \
        intl \
        zip \
        opcache \
    && apk del .build-deps

# Composer diambil dari image resminya — tidak ikut menambah PHP kedua.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# --- Dependensi PHP (layer terpisah supaya cache-nya awet) ---
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress

# --- Kode aplikasi ---
COPY . .

# Aset hasil build dari tahap 1.
COPY --from=assets /build/public/build ./public/build

# Autoloader dioptimalkan setelah seluruh kelas tersedia.
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# --- Konfigurasi nginx, supervisor, dan PHP ---
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-washy.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Port default; platform seperti Railway/Render menyuntikkan $PORT sendiri.
ENV PORT=8080
EXPOSE 8080

# Health check sederhana — dipakai Railway/Render untuk menilai kesiapan.
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${PORT}/up" || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
