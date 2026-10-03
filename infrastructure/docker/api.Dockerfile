# Laravel API image.
# Only the `dev` target exists in Phase 1. The hardened production target
# (php-fpm + nginx, opcache, non-root, no dev dependencies) is added in the
# deployment phase together with the hosting decision (ADR-0009, Open Question Q1).

FROM php:8.4-cli-alpine AS base
RUN apk add --no-cache git unzip icu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip pcntl bcmath opcache \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

FROM base AS dev
EXPOSE 8000
# Dependencies are installed into the bind-mounted source on first start.
CMD ["sh", "-c", "composer install --no-interaction && php artisan serve --host=0.0.0.0 --port=8000"]
