FROM composer:2 AS composer

FROM php:8.3-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libicu-dev \
 && docker-php-ext-install intl pdo_mysql \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/softevents.ini

WORKDIR /var/www/app
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.* ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize \
 && mkdir -p var/uploads && chown -R www-data:www-data var \
 && sed -i 's/\r$//' docker/entrypoint.sh
ENTRYPOINT ["sh", "docker/entrypoint.sh"]
