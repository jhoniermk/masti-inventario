FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
        libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
        libonig-dev libicu-dev libxml2-dev libcurl4-openssl-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring gd zip xml curl intl fileinfo \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && cp apache.conf /etc/apache2/sites-enabled/000-default.conf \
    && mkdir -p storage/docs/generados storage/lo_profile temp \
    && chmod -R 777 storage temp

EXPOSE 80
CMD ["apache2-foreground"]
