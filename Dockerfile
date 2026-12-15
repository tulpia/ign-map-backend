# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# base: PHP-FPM + extensions + Composer + MySQL client
# ---------------------------------------------------------------------------
FROM php:8.2-fpm-alpine AS base

WORKDIR /var/www/html

# The mysql client is required: `php artisan migrate` loads
# database/schema/mysql-schema.sql by shelling out to it.
RUN apk add --no-cache git unzip mysql-client mariadb-connector-c

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql bcmath pcntl zip exif gd opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/mysql/client.cnf /etc/my.cnf.d/zz-client.cnf

# ---------------------------------------------------------------------------
# dev: source is bind-mounted by docker-compose.yml, bootstrapped at start
# ---------------------------------------------------------------------------
FROM base AS dev

ENV COMPOSER_HOME=/tmp/composer

COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# prod: self-contained image (APP_KEY and DB settings come from the runtime env)
# ---------------------------------------------------------------------------
FROM base AS prod

ENV APP_ENV=production APP_DEBUG=false

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

EXPOSE 9000
CMD ["php-fpm"]
