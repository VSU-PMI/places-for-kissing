# PHP-FPM для локальной разработки. Код сервиса монтируется из репозитория.
FROM php:8.4-fpm-alpine

RUN apk add --no-cache libpq-dev && docker-php-ext-install pdo_pgsql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Контейнер работает от пользователя хоста, у которого в образе нет домашнего каталога.
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /app
