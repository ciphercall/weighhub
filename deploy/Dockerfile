# syntax=docker/dockerfile:1
# =============================================================================
#  WeighHub — production images (Laravel 13 / PHP 8.5, Blade + static assets)
#
#  Build context is the REPOSITORY ROOT, not this directory:
#      docker build -f deploy/Dockerfile --target app -t weighhub/app:latest .
#      docker build -f deploy/Dockerfile --target web -t weighhub/web:latest .
#  (docker compose does this for you — see deploy/docker-compose.yml)
#
#  Stages
#    vendor  php:8.5-cli-bookworm -> composer install --no-dev --optimize-autoloader
#    app     php:8.5-fpm-bookworm -> runtime image (php-fpm on :9000)
#    web     nginx:1.27-alpine    -> nginx serving public/ and fastcgi to app:9000
#
#  There is no Node/Vite stage: every front-end asset is committed under
#  public/assets/ and no Blade view calls @vite().
# =============================================================================

ARG PHP_VERSION=8.5
ARG NGINX_IMAGE=nginx:1.27-alpine

# -----------------------------------------------------------------------------
# 1. PHP dependencies (no dev packages, optimised autoloader)
# -----------------------------------------------------------------------------
FROM php:${PHP_VERSION}-cli-bookworm AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Composer needs unzip (or the zip extension) to unpack dist archives.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# composer.lock only requires extensions that ship built into the official PHP
# image (ctype, dom, fileinfo, filter, hash, iconv, json, libxml, mbstring,
# openssl, pcre, session, sodium, tokenizer), so the vendor stage needs no
# compile step and no --ignore-platform-req.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --optimize-autoloader

# Full application source (respects the repository .dockerignore).
COPY . ./

# Re-dump the autoloader against the real sources so the PSR-4 classmap covers
# app/ and database/. bootstrap/cache is emptied: a stale packages.php or
# services.php baked into an image hides a renamed provider forever.
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && rm -rf bootstrap/cache/*.php

# -----------------------------------------------------------------------------
# 2. Runtime: PHP-FPM application image
# -----------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-bookworm AS app

ARG GIT_SHA=unknown
LABEL org.opencontainers.image.title="weighhub/app" \
      org.opencontainers.image.description="WeighHub weighbridge management (Laravel 13, PHP 8.5)" \
      org.opencontainers.image.revision="${GIT_SHA}"

# Runtime PHP extensions:
#   pdo_pgsql  shared fleet-postgres (PostgreSQL only: the dashboard SQL uses TO_CHAR)
#   gd         camera image ingest (intervention/image) + report logos
#   zip        spreadsheet / report exports and imports
#   intl       Laravel validation + number formatting
#   bcmath     framework + weighbridge arithmetic helpers
#   exif       image metadata
#   opcache    production opcode cache (built into the PHP 8.5 image; not compiled)
#   pcntl/posix  process signals for console/queue tooling
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libzip-dev libicu-dev libpq-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
        ca-certificates; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql gd zip intl bcmath exif pcntl posix; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/*

COPY deploy/php.ini /usr/local/etc/php/conf.d/99-weighhub.ini
COPY deploy/php-fpm.conf /usr/local/etc/php-fpm.d/zz-weighhub.conf

WORKDIR /var/www/html

# --chown avoids a second ~500 MB layer that a recursive chown would create.
COPY --from=vendor --chown=www-data:www-data /app /var/www/html

COPY deploy/docker-entrypoint.sh /usr/local/bin/weighhub-entrypoint.sh

# Laravel needs these at runtime; storage/app/public is also a shared volume so
# camera uploads survive container recreation (the fleet recreates on wake).
#   * public/storage -> storage/app/public is baked into the image (the
#     entrypoint re-runs storage:link best effort for the shared volume case);
#   * artisan runs before the chown so no root-owned cache file is left behind;
#   * bootstrap/cache/*.php is removed again: the manifest is rebuilt at runtime.
RUN set -eux; \
    mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs; \
    php artisan storage:link --no-interaction || true; \
    rm -rf bootstrap/cache/*.php; \
    chown -R www-data:www-data bootstrap storage; \
    printf '%s\n' "${GIT_SHA}" > .weighhub-image-sha; \
    chown www-data:www-data .weighhub-image-sha; \
    sed -i 's/\r$//' /usr/local/bin/weighhub-entrypoint.sh; \
    chmod 0755 /usr/local/bin/weighhub-entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

# Unprivileged runtime. php-fpm binds :9000 without root; the fpm master logs a
# harmless "user directive is ignored" notice.
USER www-data

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/weighhub-entrypoint.sh"]
CMD ["php-fpm", "-F"]

# -----------------------------------------------------------------------------
# 3. Runtime: nginx edge (static files + fastcgi to app:9000)
# -----------------------------------------------------------------------------
FROM ${NGINX_IMAGE} AS web

ARG GIT_SHA=unknown
LABEL org.opencontainers.image.title="weighhub/web" \
      org.opencontainers.image.description="nginx edge for WeighHub" \
      org.opencontainers.image.revision="${GIT_SHA}"

COPY deploy/nginx.conf /etc/nginx/conf.d/default.conf

# Same public/ tree as the app image: committed static assets, favicon, index.php.
# index.php is kept so `try_files` can resolve it, but nginx only ever hands
# *.php to php-fpm — it is never served as source text.
COPY --from=app /var/www/html/public /var/www/html/public

# public/storage -> the shared upload disk, so camera photos are served by nginx
# directly instead of through the Laravel fallback route. The directory is
# removed first: a dereferenced COPY would otherwise leave a real directory here.
RUN rm -rf /var/www/html/public/storage \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
