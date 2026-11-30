FROM dunglas/frankenphp:latest-php8.3

RUN install-php-extensions pdo_mysql mbstring gd zip redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

ENV SERVER_NAME=":8000"

EXPOSE 8000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
