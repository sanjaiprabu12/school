FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libpq-dev \
    && docker-php-ext-install mysqli pdo_mysql pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY school_site.zip /tmp/school_site.zip
RUN unzip -oq /tmp/school_site.zip -d /var/www/html \
    && rm /tmp/school_site.zip \
    && chown -R www-data:www-data /var/www/html

# Keep the shared database connector available at the document root.
COPY db.php /var/www/html/db.php
COPY dp.php /var/www/html/dp.php
COPY test.php /var/www/html/test.php

ENV PORT=10000
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \\*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 10000
