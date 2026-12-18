# Tasklane API: Laravel + Filament on FrankenPHP.
#   dev   – used by ../../compose.yaml for local development (code is mounted)
#   prod  – the final stage; what Vercel builds and runs (see vercel.json)
# Based on Vercel's "Laravel with Docker" guide.

FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN install-php-extensions pdo_pgsql intl zip gd opcache pcntl
# Task attachments are up to 4 MB (TaskAttachment::MAX_KB); PHP's default is 2 MB.
# Vercel caps a request at about 4.5 MB, so there's no point going higher.
RUN printf 'upload_max_filesize = 5M\npost_max_size = 6M\n' > "$PHP_INI_DIR/conf.d/zz-uploads.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

# ---------------------------------------------------------------------------
FROM base AS dev
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
    # `php artisan serve` is PHP's command-line server, where OPcache is off by
    # default: turn it on so files aren't recompiled on every request. It still
    # checks for edits, at most every 2 seconds.
    && printf '%s\n' 'opcache.enable_cli=1' 'opcache.validate_timestamps=1' 'opcache.revalidate_freq=2' \
        'opcache.memory_consumption=256' 'opcache.max_accelerated_files=50000' \
        > "$PHP_INI_DIR/conf.d/zz-dev-opcache.ini"
COPY docker/dev-entrypoint.sh /usr/local/bin/dev-entrypoint
RUN chmod +x /usr/local/bin/dev-entrypoint
EXPOSE 8000
ENTRYPOINT ["dev-entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# ---------------------------------------------------------------------------
FROM base AS dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan package:discover --ansi \
    && php artisan filament:assets \
    # Safe to cache at build time. Config is NOT cached: it would freeze env values.
    && php artisan route:cache \
    && php artisan view:cache \
    && php artisan event:cache

# ---------------------------------------------------------------------------
FROM base AS prod
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync
COPY --from=dependencies --chown=www-data:www-data /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy
USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
