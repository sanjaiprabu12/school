FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install mysqli pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY school_site.zip /tmp/school_site.zip
RUN unzip -oq /tmp/school_site.zip -d /var/www/html \
    && rm /tmp/school_site.zip \
    && chown -R www-data:www-data /var/www/html

# Render routes traffic to the port specified by PORT.
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \\*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 10000
