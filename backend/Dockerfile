# ==============================================================================
# Stage 1: Install dependensi PHP dengan Composer (terpisah dari runtime image)
# ==============================================================================
FROM composer:2.8.8 AS vendor-builder

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-autoloader \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --ignore-platform-reqs

COPY app ./app
COPY bootstrap ./bootstrap
COPY database ./database

RUN composer dump-autoload --optimize --no-dev --no-scripts --no-interaction

# ==============================================================================
# Stage 2: Runtime image FrankenPHP (versi dikunci, varian Alpine, USER non-root)
# ==============================================================================
FROM dunglas/frankenphp:1.14.0-php8.3-alpine

# 1. Perbarui paket OS (patch CVE Alpine), pasang ekstensi runtime sebagai root, hapus capability net_bind_service, lalu bersihkan build-deps & cache
RUN apk upgrade --no-cache \
    && apk add --no-cache --virtual .build-deps \
        libzip-dev \
        sqlite-dev \
        libcap \
    && apk add --no-cache \
        libzip \
        sqlite-libs \
        curl \
    && docker-php-ext-install -j$(nproc) pdo pdo_sqlite pdo_mysql zip bcmath \
    && setcap -r /usr/local/bin/frankenphp \
    && echo "expose_php = Off" > /usr/local/etc/php/conf.d/security.ini \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/*

WORKDIR /app

# 2. Siapkan direktori writable untuk Laravel & Caddy dengan kepemilikan www-data
RUN mkdir -p \
        /app/storage/app/public \
        /app/storage/framework/cache/data \
        /app/storage/framework/cache/locks \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && chown -R www-data:www-data /app /data/caddy /config/caddy

# 3. Salin kode aplikasi & vendor langsung dengan kepemilikan www-data (--chown)
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor-builder /app/vendor ./vendor

# Arahkan direktori state Caddy ke /tmp agar kompatibel dengan read_only: true
ENV XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data

# 4. Turunkan hak akses ke pengguna non-root (UID 82: www-data)
USER www-data

# 5. Discover package Laravel sebagai www-data (memastikan bootstrap/cache writable)
RUN php artisan package:discover --ansi

EXPOSE 8000

# 6. Healthcheck bawaan Docker
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/health || exit 1

CMD ["frankenphp", "php-server", "--listen", ":8000", "--root", "public/"]
