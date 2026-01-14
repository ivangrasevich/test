FROM php:8.3-cli-alpine AS vendor

RUN apk add --no-cache git unzip curl

COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts


FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    bash git curl icu-dev libzip-dev oniguruma-dev \
    libpng-dev libjpeg-turbo-dev freetype-dev mysql-client \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install pdo pdo_mysql intl zip gd opcache

ENV TZ=Asia/Tashkent
RUN apk add --no-cache tzdata \
 && cp /usr/share/zoneinfo/$TZ /etc/localtime \
 && echo $TZ > /etc/timezone

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor /var/www/html/vendor

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

RUN chown -R www-data:www-data storage bootstrap/cache \
 && chmod -R 775 storage bootstrap/cache

HEALTHCHECK CMD php -v || exit 1

CMD ["php-fpm", "-F"]
