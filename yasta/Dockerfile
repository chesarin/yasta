# One image: Caddy (inside FrankenPHP) serves the built counter and runs the PHP API on the same origin.

FROM node:22-slim AS frontend
WORKDIR /build
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
# Baked in at build time. Empty is valid: the counter then works without live updates.
ARG VITE_SUPABASE_URL
ARG VITE_SUPABASE_ANON_KEY
RUN npm run build

FROM composer:2 AS backend
WORKDIR /build
COPY backend/composer.json backend/composer.lock ./
COPY backend/src ./src
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions pdo_pgsql opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app
COPY backend/bin ./backend/bin
COPY backend/db ./backend/db
COPY backend/public ./backend/public
COPY backend/src ./backend/src
COPY --from=backend /build/vendor ./backend/vendor
COPY --from=frontend /build/dist ./frontend/dist
COPY deploy/release.php ./deploy/release.php
COPY deploy/Caddyfile /etc/frankenphp/Caddyfile

RUN frankenphp validate --config /etc/frankenphp/Caddyfile \
    && useradd --system --no-create-home app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /config/caddy /data/caddy
USER app
