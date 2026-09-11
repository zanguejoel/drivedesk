# syntax=docker/dockerfile:1

# --- 1. Front-end assets -----------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# --- 2. Composer dependencies -------------------------------------------------
FROM composer:2 AS vendor
# The demo compose file sets this to "true" so Faker is available for db:seed.
ARG COMPOSER_DEV=false
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install $([ "$COMPOSER_DEV" = "true" ] || echo --no-dev) \
        --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize $([ "$COMPOSER_DEV" = "true" ] || echo --no-dev) --no-scripts

# --- 3. Runtime: PHP-FPM ------------------------------------------------------
FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache icu-libs libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath intl opcache zip \
    && apk del .build-deps

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

RUN php artisan package:discover --ansi \
    && chmod +x /usr/local/bin/entrypoint

USER www-data
EXPOSE 9000
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
