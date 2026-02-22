FROM php:7.4-apache

RUN apt-get update && apt-get install -y libpq-dev unzip git \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && a2enmod rewrite

WORKDIR /var/www/html