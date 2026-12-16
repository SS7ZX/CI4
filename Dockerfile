FROM php:8.2-apache AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        curl \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        curl \
        dom \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_pgsql \
        pgsql \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

RUN a2enmod deflate expires headers rewrite

COPY docker/apache-ports.conf /etc/apache2/ports.conf
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/production-php.ini /usr/local/etc/php/conf.d/zz-production.ini

FROM php-base AS composer-dependencies

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
COPY app ./app
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

FROM node:20-alpine AS frontend-assets

WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci
COPY app/Views ./app/Views
COPY resources ./resources
COPY scripts ./scripts
COPY public ./public
RUN npm run build

FROM php-base AS runtime

WORKDIR /var/www/html
ENV CI_ENVIRONMENT=production \
    PORT=8080 \
    CV_PAYMENT_STORAGE_DIR=/var/www/html/writable/uploads/cv-payments

COPY --chown=www-data:www-data . .
COPY --from=composer-dependencies --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=frontend-assets --chown=www-data:www-data /var/www/html/public/assets ./public/assets
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/cv-maker-entrypoint

RUN mkdir -p \
        writable/cache \
        writable/logs \
        writable/session \
        writable/uploads/cv-payments \
        writable/uploads/cv-photos \
    && chown -R www-data:www-data writable \
    && chmod -R u+rwX,g+rwX writable

VOLUME ["/var/www/html/writable"]
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD-SHELL curl --fail --silent "http://127.0.0.1:${PORT}/healthz" >/dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/cv-maker-entrypoint"]
