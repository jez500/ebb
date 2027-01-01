# syntax=docker/dockerfile:1

# Ebb production image: PHP dependencies, front-end assets, then a small runtime.

# Keep the PHP minor version the same here, in .lando.yml and in .github/workflows/tests.yml.
ARG FRANKENPHP_VERSION=1-php8.5.14-alpine

# --------------------------------------------------------------------------
# Stage 1: PHP dependencies
# --------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

COPY . .

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# --------------------------------------------------------------------------
# Stage 2: front-end assets
# --------------------------------------------------------------------------
FROM node:26-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN npm run build

# --------------------------------------------------------------------------
# Stage 3: runtime
# --------------------------------------------------------------------------
FROM dunglas/frankenphp:${FRANKENPHP_VERSION} AS runtime

# The entrypoint uses su-exec to drop privileges after it fixes volume ownership.
RUN apk add --no-cache su-exec \
    && install-php-extensions opcache pdo_mysql \
    && addgroup -g 1000 -S app \
    && adduser -u 1000 -S -G app app

WORKDIR /app

ENV SERVER_NAME=:8080 \
    SERVER_ROOT=public/ \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/data/database.sqlite

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

# Caddy writes to /data/caddy and /config/caddy at boot, as the unprivileged user.
RUN rm -rf docker \
    && chmod +x /usr/local/bin/entrypoint \
    && mkdir -p \
        database/data \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && chown -R app:app storage bootstrap/cache database/data /data/caddy /config/caddy

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);'

ENTRYPOINT ["entrypoint"]
CMD ["--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
