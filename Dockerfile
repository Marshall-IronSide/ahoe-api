# Recipe Render uses to build and run the Laravel API
FROM php:8.3-cli

# PHP extensions: pdo_pgsql = PostgreSQL, zip = needed by Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

EXPOSE 10000

# On every start: create/update the database tables, then run the API.
# Render gives the port in the PORT variable.
CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --no-reload --host=0.0.0.0 --port=${PORT:-10000}"]
