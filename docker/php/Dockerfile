# syntax=docker/dockerfile:1.7

ARG PHP_VERSION=8.4

FROM composer:2 AS composer-bin

FROM node:24-alpine AS assets
WORKDIR /app
COPY src/package.json src/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY src/ ./
RUN npm run build

FROM php:${PHP_VERSION}-fpm-alpine AS php-base

ARG PUID=1000
ARG PGID=1000

RUN apk add --no-cache \
        postgresql-libs postgresql-client libzip icu-libs libpng libjpeg-turbo freetype oniguruma libxml2 curl tzdata \
        poppler-utils \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS postgresql-dev libzip-dev icu-dev libpng-dev libjpeg-turbo-dev freetype-dev oniguruma-dev libxml2-dev sqlite-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pdo_sqlite intl zip bcmath gd opcache pcntl \
    && printf "\n" | pecl install redis pcov \
    && docker-php-ext-enable redis pcov \
    && apk del .build-deps \
    && rm -rf /tmp/pear

RUN addgroup -g ${PGID} -S app \
    && adduser -u ${PUID} -G app -S -h /var/www/html app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-gmtj.ini

FROM php-base AS app

ARG INSTALL_DEV=false

COPY --from=composer-bin /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY src/composer.json src/composer.lock ./
RUN if [ "${INSTALL_DEV}" = "true" ]; then \
        composer install --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress; \
    else \
        composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress; \
    fi

COPY src/ ./
COPY resources/ /var/www/resources/
COPY --from=assets /app/public/build ./public/build

RUN rm -f bootstrap/cache/*.php \
    && if [ "${INSTALL_DEV}" = "true" ]; then \
        composer dump-autoload --optimize --no-scripts; \
    else \
        composer dump-autoload --no-dev --optimize --no-scripts; \
    fi \
    && export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')" \
    && php artisan package:discover --ansi \
    && php artisan filament:assets --ansi

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R app:app /var/www/html \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

USER app

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

FROM nginx:stable-alpine AS web

RUN apk add --no-cache curl

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

EXPOSE 80
