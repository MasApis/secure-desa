
# ==========================================================
# STAGE 1 - BUILD FRONTEND
# ==========================================================
FROM node:22-alpine AS frontend

WORKDIR /var/www/html

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build


# ==========================================================
# STAGE 2 - INSTALL COMPOSER DEPENDENCIES
# ==========================================================
FROM composer:2 AS composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


# ==========================================================
# STAGE 3 - PHP-FPM / LARAVEL
# ==========================================================
FROM php:8.2-fpm-alpine

WORKDIR /var/www/html

RUN apk add --no-cache \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS

RUN docker-php-ext-install \
    pdo_mysql \
    mbstring \
    bcmath \
    intl \
    opcache

RUN mv "$PHP_INI_DIR/php.ini-production" \
    "$PHP_INI_DIR/php.ini"

# Copy Laravel application
COPY . .

# Copy Composer dependencies
COPY --from=composer \
    /var/www/html/vendor \
    ./vendor

# Copy Vite production build into Laravel container
COPY --from=frontend \
    /var/www/html/public/build \
    ./public/build

# Prepare writable directories
RUN rm -f bootstrap/cache/*.php

RUN mkdir -p \
    storage/app/private \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

RUN ln -s /var/www/html/storage/app/public /var/www/html/public/storage || true

RUN chown -R www-data:www-data \
    storage \
    bootstrap/cache

# OPcache configuration
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.validate_timestamps=0'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.max_accelerated_files=10000'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

USER www-data

EXPOSE 9000

CMD ["php-fpm", "-F"]
