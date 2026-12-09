# syntax=docker/dockerfile:1
# Production image: PHP 8.4 served by FrankenPHP on :8080 (plain HTTP; the server's reverse proxy terminates HTTPS).
# Built and run by deploy/compose.yaml; see deploy/README.md.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-alpine
WORKDIR /app
ENV SERVER_NAME=:8080 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/miranda-entrypoint
RUN install-php-extensions pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php = Off\nopcache.validate_timestamps = 0\n' > "$PHP_INI_DIR/conf.d/zz-miranda.ini" \
    && adduser -D -u 1000 miranda \
    && mkdir -p /data/caddy /config/caddy \
    && php artisan package:discover --ansi \
    && chown -R miranda:miranda storage bootstrap/cache /data/caddy /config/caddy \
    && chmod +x /usr/local/bin/miranda-entrypoint
USER miranda
EXPOSE 8080
ENTRYPOINT ["miranda-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
