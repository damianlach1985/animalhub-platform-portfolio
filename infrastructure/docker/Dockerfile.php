FROM php:8.5-fpm-trixie

ARG APP_UID=1000
ARG APP_GID=1000

RUN apt-get update \
&& apt-get install -y --no-install-recommends \
libicu-dev \
libpq-dev \
libzip-dev \
unzip \
git \
&& docker-php-ext-install -j"$(nproc)" \
intl \
pcntl \
pdo_pgsql \
zip \
&& rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN groupadd --gid "${APP_GID}" app \
&& useradd \
--uid "${APP_UID}" \
--gid "${APP_GID}" \
--create-home app \
&& mkdir -p /home/app/.composer \
&& chown -R app:app /home/app/.composer

ENV COMPOSER_HOME=/home/app/.composer

WORKDIR /var/www/html

USER app
