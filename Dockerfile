FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install mysqli mbstring \
    && apt-get purge -y --auto-remove libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod headers

COPY index.html github-pages.css github-pages.js api.php db.php .htaccess /var/www/html/

RUN chown -R www-data:www-data /var/www/html
