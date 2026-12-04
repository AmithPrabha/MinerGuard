FROM composer:2.9 AS composer
FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev unzip libfcgi-bin git && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install -j2 gd pdo_mysql pcntl && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/minerguard.ini /usr/local/etc/php/conf.d/minerguard.ini
WORKDIR /var/www/html
