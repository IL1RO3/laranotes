# syntax=docker/dockerfile:1.7

# ---- shared PHP runtime: extensions compiled once, reused by both stages ----
FROM php:8.4-fpm-alpine AS php-base

# apk is the slowest part of the build on some networks; point it at a closer
# mirror with --build-arg ALPINE_MIRROR=... (compose passes it through).
ARG ALPINE_MIRROR=https://cdn.alpinelinux.org

RUN sed -i \
        -e "s|https://dl-cdn.alpinelinux.org/alpine|${ALPINE_MIRROR}|g" \
        -e "s|https://cdn.alpinelinux.org|${ALPINE_MIRROR}|g" \
        /etc/apk/repositories \
    && apk add --no-cache tzdata \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/pear

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /app

# ---- build: dependencies only, so code edits never refetch them ----
FROM php-base AS build

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    COMPOSER_CACHE_DIR=/tmp/composer-cache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-dev --no-scripts --no-autoloader \
        --prefer-dist --no-progress --no-interaction

# ---- runtime ----
FROM php-base AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=build /app/vendor /app/vendor
COPY . .
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

# The image is immutable: autoload classmap and Laravel caches are baked here.
# A throwaway APP_KEY lets artisan boot without secrets at build time.
RUN APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
        composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
        php artisan package:discover --ansi \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
        php artisan route:cache \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
        php artisan view:cache \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
        php artisan event:cache \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data /app \
    && chmod -R a+rX /app \
    && chmod +x /usr/local/bin/entrypoint \
    && rm -f /usr/bin/composer

# php-fpm master runs as root to bind 9000, then drops to www-data per pool.
USER root

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm"]