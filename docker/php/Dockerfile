FROM composer:2.9@sha256:b09bccd91a78fe8a9ab4b33d707b862e8fe54fec17782e32683ad2a69c46867d AS composer
FROM php:8.4-fpm-bookworm@sha256:54ce0ded7582385bf6b522aff920d2eff5ec60da9476d8c52ce6aa69c9c5c7cb
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev unzip libfcgi-bin git && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install -j2 gd pdo_mysql pcntl && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/minerguard.ini /usr/local/etc/php/conf.d/minerguard.ini
RUN echo "ping.path = /ping" >> /usr/local/etc/php-fpm.d/www.conf && install -d -o www-data -g www-data -m 0700 /var/www/html/storage/app/avatars
WORKDIR /var/www/html
