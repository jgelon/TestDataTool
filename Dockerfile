FROM node:22-alpine AS assets

WORKDIR /app

COPY package*.json ./
RUN --mount=type=secret,id=zscaler-ca,required=false \
    if [ -f /run/secrets/zscaler-ca ]; then \
        export NODE_EXTRA_CA_CERTS=/run/secrets/zscaler-ca; \
    fi \
    && npm ci --no-audit --no-fund --fetch-retries=5

COPY . .
RUN npm run build

FROM php:8.5-apache

# The version is set by the build (see .github/workflows/ci.yml); a local build is "dev".
ARG APP_VERSION=dev
ENV APP_VERSION=${APP_VERSION}

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libonig-dev libsqlite3-dev unzip \
    && for extension in mbstring pdo_mysql pdo_sqlite; do \
        if ! php -m | grep -qi "^${extension}$"; then \
            docker-php-ext-install -j"$(nproc)" "$extension"; \
        fi; \
    done \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    APP_ENV=production \
    APP_DEBUG=false \
    RUN_SEEDERS=false

RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" \
        /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' \
        /etc/apache2/apache2.conf \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY . .

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint

RUN --mount=type=secret,id=zscaler-ca,required=false \
    if [ -f /run/secrets/zscaler-ca ]; then \
        cat /etc/ssl/certs/ca-certificates.crt /run/secrets/zscaler-ca > /tmp/ca-certificates.crt; \
        export SSL_CERT_FILE=/tmp/ca-certificates.crt; \
    fi \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && rm -f /tmp/ca-certificates.crt \
    && mkdir -p storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && touch database/database.sqlite \
    && chmod +x /usr/local/bin/docker-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache database

COPY --from=assets --chown=www-data:www-data /app/public/build/ public/build/

EXPOSE 80

ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]
