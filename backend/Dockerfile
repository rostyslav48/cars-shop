# Production image for the demo deployment (Render). Local development does not use it.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev

FROM php:8.4-cli
RUN docker-php-ext-install pdo_mysql \
    && echo 'expose_php = Off' > /usr/local/etc/php/conf.d/hide-version.ini
WORKDIR /app
COPY --from=vendor /app /app
RUN rm -f .env && chmod +x docker/start.sh
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr PHP_CLI_SERVER_WORKERS=4
EXPOSE 10000
CMD ["docker/start.sh"]
