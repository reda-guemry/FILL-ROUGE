FROM composer:2@sha256:50ea4d33fdcde1adb0f045547295faa1548b33872e5f789dae5b02ce2fb5de93 AS composer

FROM php:8.4-apache-trixie@sha256:3550aedd1c7bdfe26283c7b1550ef76509e6c2b1284aef814e6f2e325b7c9688 AS php-base
WORKDIR /var/www/html

FROM php-base AS extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql zip pcntl \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS runtime
RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends libpq5 libzip5 \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && a2dissite 000-default \
    && sed -i 's/^Listen 80$/Listen 8000/' /etc/apache2/ports.conf \
    && install -d -o www-data -g www-data /var/run/apache2 /var/lock/apache2
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY docker/apache.conf /etc/apache2/sites-enabled/maintora.conf
COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
EXPOSE 8000

FROM runtime AS dependencies
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && chown www-data:www-data /var/www/html
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/install-dependencies.sh /usr/local/bin/install-dependencies
ENV COMPOSER_HOME=/tmp/composer
ENV COMPOSER_CACHE_DIR=/tmp/composer-cache
ENV COMPOSER_MAX_PARALLEL_HTTP=6
COPY --chown=www-data:www-data composer.json composer.lock ./
USER www-data

FROM dependencies AS production-dependencies
RUN --mount=type=cache,id=maintora-composer,target=/tmp/composer-cache,uid=33,gid=33,sharing=locked \
    sh /usr/local/bin/install-dependencies --no-dev

FROM dependencies AS development
RUN --mount=type=cache,id=maintora-composer,target=/tmp/composer-cache,uid=33,gid=33,sharing=locked \
    sh /usr/local/bin/install-dependencies
COPY --chown=www-data:www-data . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && touch .env.testing \
    && composer dump-autoload --no-interaction
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

FROM production-dependencies AS application
COPY --chown=www-data:www-data . .
RUN mkdir -p bootstrap/cache storage/framework/views \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM runtime AS production
COPY --chown=root:root --from=application /var/www/html /var/www/html
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'opcache.validate_timestamps=0\n' > "$PHP_INI_DIR/conf.d/production.ini" \
    && install -d -o www-data -g www-data bootstrap/cache \
        storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data bootstrap/cache storage
USER www-data
CMD ["apache2-foreground"]
