# ARK · one build, three images: "app" (PHP-FPM, also used by worker and scheduler), "web" (nginx)
# and "kiwix" (the archive server with ARK's start script).
# Source code, Composer packages and built assets live inside the images. Writable data stays outside.

FROM php:8.4-fpm-alpine AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# poppler-utils brings pdftotext, which reads the text of PDF documents for the search.
RUN install-php-extensions intl zip opcache pcntl \
    && apk add --no-cache poppler-utils \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/ark.ini /usr/local/etc/php/conf.d/zz-ark.ini
WORKDIR /var/www/html

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
# Runs package discovery and publishes Filament's own assets into public/.
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && rm -f bootstrap/cache/*.php

FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM base AS app
# Address of the source repository. Set by the automatic build, empty for local builds.
ARG ARK_SOURCE=""
LABEL org.opencontainers.image.source=$ARK_SOURCE
COPY --from=vendor /var/www/html /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/entrypoint.sh /usr/local/bin/ark-entrypoint
RUN chmod 755 /usr/local/bin/ark-entrypoint
# The containers run as an unprivileged user chosen at start (PUID:PGID). Everything Laravel
# writes at runtime, including its bootstrap caches, therefore goes to the mounted storage path.
ENV APP_ENV=production \
    APP_DEBUG=false \
    HOME=/tmp \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database/database.sqlite \
    ARK_BACKUP_DIR=/data/database/backups \
    ARK_ATTACHMENT_DIR=/data/database/attachments \
    ARK_DOCUMENT_INDEX=/data/database/documents.sqlite \
    APP_SERVICES_CACHE=/var/www/html/storage/framework/services.php \
    APP_PACKAGES_CACHE=/var/www/html/storage/framework/packages.php \
    APP_CONFIG_CACHE=/var/www/html/storage/framework/config.php \
    APP_ROUTES_CACHE=/var/www/html/storage/framework/routes.php \
    APP_EVENTS_CACHE=/var/www/html/storage/framework/events.php
# Shown in the administration. Set by the automatic build, empty for local builds.
ARG ARK_VERSION=""
ARG ARK_BUILD_DATE=""
ENV ARK_VERSION=$ARK_VERSION \
    ARK_BUILD_DATE=$ARK_BUILD_DATE
EXPOSE 9000
ENTRYPOINT ["ark-entrypoint"]
CMD ["app"]

FROM nginx:1.30-alpine AS web
# Address of the source repository. Set by the automatic build, empty for local builds.
ARG ARK_SOURCE=""
LABEL org.opencontainers.image.source=$ARK_SOURCE
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

# Archive server. The programs come unchanged from the official kiwix-tools image (tested with 3.8.2).
# They are copied into a plain Alpine image so that this image shares no layers with a foreign registry.
FROM alpine:3.22 AS kiwix
ARG ARK_SOURCE=""
LABEL org.opencontainers.image.source=$ARK_SOURCE
RUN apk add --no-cache dumb-init
COPY --from=ghcr.io/kiwix/kiwix-tools:3.8.2 /usr/local/bin/kiwix-serve /usr/local/bin/kiwix-manage /usr/local/bin/
COPY docker/kiwix/start.sh /usr/local/bin/ark-kiwix
# Overridden by PUID:PGID in the Compose project.
USER 1000:1000
EXPOSE 8080
ENTRYPOINT ["/usr/bin/dumb-init", "--", "/bin/sh", "/usr/local/bin/ark-kiwix"]
