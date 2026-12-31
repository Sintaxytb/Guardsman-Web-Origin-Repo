FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY . .
RUN npm ci
# These are public: they end up in the JavaScript of the login page.
ARG VITE_ROBLOX_OAUTH_CLIENT_ID=""
ARG VITE_DISCORD_OAUTH_CLIENT_ID=""
RUN npm run build

FROM composer:2 AS backend
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --no-scripts --optimize-autoloader --ignore-platform-reqs

FROM php:8.3-apache-bookworm
# The MySQL client loads the database schema on the first start.
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql opcache pcntl
WORKDIR /var/www/html
COPY --from=backend /app .
COPY --from=frontend /app/public/build public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN php artisan package:discover \
    && mkdir -p storage/app/public \
    && ln -s ../storage/app/statistics.json public/statistics.json \
    && ln -s ../storage/app/shout.json public/shout.json \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["docker/start.sh"]
