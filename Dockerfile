# syntax=docker/dockerfile:1

FROM php:8.4-cli AS php-base

# Laravel needs mbstring, and the SQLite driver needs pdo_sqlite + sqlite3 on
# top of what the official image already carries.
RUN set -eux; \
    missing=""; \
    for ext in pdo_sqlite sqlite3 mbstring; do \
        php -m | grep -qi "^${ext}$" || missing="$missing $ext"; \
    done; \
    if [ -n "$missing" ]; then \
        apt-get update; \
        apt-get install -y --no-install-recommends $PHPIZE_DEPS libsqlite3-dev libonig-dev; \
        docker-php-ext-install -j"$(nproc)" $missing; \
        apt-get purge -y --auto-remove $PHPIZE_DEPS libsqlite3-dev libonig-dev; \
        rm -rf /var/lib/apt/lists/*; \
    fi

FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Composer needs either the PHP zip extension or an unzip binary to unpack
# dist archives; php-base has neither, so install unzip for this stage only.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY src/ /app/

RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --optimize-autoloader \
    && printf '%s' "$(sha256sum composer.lock | cut -d' ' -f1)" > vendor/.vendor-id

FROM php-base AS runtime

WORKDIR /app

COPY --from=vendor /app /app
COPY --from=vendor /app/vendor /opt/carlog-vendor
# Keep the entrypoint outside /app: the whole directory is replaced by the
# ./src bind mount at runtime, which would otherwise hide the script.
COPY docker-entrypoint.sh /usr/local/bin/carlog-entrypoint

RUN rm -rf /app/vendor \
    && mkdir -p /app/vendor \
    && chmod +x /usr/local/bin/carlog-entrypoint \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R 1000:1000 storage bootstrap/cache /app/vendor

ENV CARLOG_DATA=/data
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr
ENV DB_CONNECTION=sqlite
ENV DB_DATABASE=/data/carlog.sqlite
ENV CACHE_STORE=file
ENV SESSION_DRIVER=file
ENV QUEUE_CONNECTION=sync

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8080/up') === false ? 1 : 0);"

ENTRYPOINT ["/usr/local/bin/carlog-entrypoint"]
