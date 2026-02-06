FROM php:8.1-apache
ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip wget gnupg \
    libpng-dev libjpeg-dev libfreetype6-dev \
    libxml2-dev libzip-dev zlib1g-dev \
    libicu-dev libcurl4-openssl-dev pkg-config \
    libonig-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j"$(nproc)" gd mysqli pdo pdo_mysql soap mbstring zip xml intl opcache curl \
 && a2enmod rewrite headers expires \
 && apt-get clean && rm -rf /var/lib/apt/lists/*

# PHP ini sesuai rekomendasi
RUN { \
    echo 'memory_limit=512M'; \
    echo 'upload_max_filesize=64M'; \
    echo 'post_max_size=64M'; \
    echo 'max_execution_time=500'; \
    echo 'allow_url_fopen=On'; \
} >> /usr/local/etc/php/php.ini

# izinkan .htaccess
RUN sed -ri 's/AllowOverride\s+None/AllowOverride All/i' /etc/apache2/apache2.conf

WORKDIR /var/www/html

