FROM node:24-bookworm@sha256:9d266751ca3d7fdbe651c878ffd5ad0a42fed49a18c283509267c97f025b7496 AS frontend

WORKDIR /app

COPY package*.json ./
RUN npm ci --ignore-scripts

COPY resources ./resources
COPY vite.config.ts tsconfig.json ./
RUN NODE_OPTIONS=--max-old-space-size=3072 npm run build

# Composer's PHP stage lacks runtime GD and sockets extensions; the final image installs both before application execution.
FROM composer:2@sha256:ca11f643d7791ebdd90a34fc20caf11380d434007ae539a9ea75cd9212e13dca AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
# Keep require-dev in the application image for local Pest/Pint/PHPStan gates.
RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-sockets

FROM php:8.4-cli-bookworm@sha256:b3e907a1108629c562c4bb313ce3449e34d49991f6bb2487913f6146f47200fe

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl postgresql-client libpq-dev libsqlite3-dev libzip-dev procps unzip \
       libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pcntl pdo_pgsql pdo_sqlite sockets zip gd exif \
    && apt-get install -y --no-install-recommends \
        libreoffice-writer-nogui poppler-utils fontconfig \
        fonts-dejavu-core fonts-crosextra-carlito fonts-crosextra-caladea fonts-liberation2 \
    && mkdir -p /etc/fonts/conf.avail /etc/fonts/conf.d \
    && printf '%s\n' \
        '<?xml version="1.0"?>' \
        '<!DOCTYPE fontconfig SYSTEM "fonts.dtd">' \
        '<fontconfig>' \
        '  <alias><family>Calibri</family><prefer><family>Carlito</family></prefer></alias>' \
        '  <alias><family>Cambria</family><prefer><family>Caladea</family></prefer></alias>' \
        '</fontconfig>' \
        > /etc/fonts/conf.avail/99-nexiam-word-fonts.conf \
    && ln -sf /etc/fonts/conf.avail/99-nexiam-word-fonts.conf /etc/fonts/conf.d/99-nexiam-word-fonts.conf \
    && fc-cache -f \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY --from=vendor /usr/bin/composer /usr/bin/composer
COPY --from=frontend /app/public/build ./public/build
COPY . .

# Runtime secrets are supplied at runtime, never as image build arguments or layers.
RUN cp .env.example .env \
    && composer dump-autoload --optimize \
    && rm .env \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

# Scan uploads: raise PHP upload/post limits (defaults reject >2M files).
COPY docker/php/conf.d/uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
