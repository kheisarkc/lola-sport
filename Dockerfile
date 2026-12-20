# Image untuk Vercel Container Runtime (lihat docs/DEPLOY-VERCEL.md).
# Deploy VPS tetap memakai deploy/vps/app.Dockerfile.
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN install-php-extensions pdo_pgsql intl zip opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=6M\npost_max_size=8M\nmemory_limit=256M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/lola.ini"
WORKDIR /app

FROM base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan view:cache
# config:cache sengaja tidak dijalankan: env Vercel baru tersedia saat container start.

FROM base AS runtime
COPY --from=dependencies --chown=www-data:www-data /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy
USER www-data
ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    TRUSTED_PROXIES=*
# Saat container menyala: migrasi + data awal (dijaga lock), cache config/route, lalu server.
CMD ["sh", "-c", "php artisan lola:siapkan-database || echo 'siapkan database gagal' >&2; php artisan optimize || echo 'optimize gagal, jalan tanpa cache' >&2; exec frankenphp run --config /etc/frankenphp/Caddyfile"]
