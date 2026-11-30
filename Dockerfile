# ============================================================================
# Multi-stage Laravel production Dockerfile — FrankenPHP + Docker best practice
# Ref: https://frankenphp.dev/docs/laravel/ + blog.thms.uk multi-stage pattern
# ============================================================================

# ----- Stage 1: base (shared deps) ------------------------------------------
FROM dunglas/frankenphp:1-php8.3 AS base
WORKDIR /app

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    gd \
    zip \
    redis \
    opcache \
    intl \
    pcntl \
    bcmath

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ----- Stage 2: composer vendor (prod-only, cached by lockfiles) ------------
FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

# ----- Stage 3: frontend assets (Node, di dalam Docker — bukan di host) ------
FROM node:22-alpine AS assets
WORKDIR /app
RUN corepack enable
COPY package.json pnpm-lock.yaml* package-lock.json* yarn.lock* ./
RUN if [ -f pnpm-lock.yaml ]; then pnpm install --frozen-lockfile; \
    elif [ -f yarn.lock ]; then yarn --frozen-lockfile; \
    else npm ci; fi
COPY vite.config.* tailwind.config.* postcss.config.* tsconfig.json* ./
COPY resources ./resources
COPY public ./public
RUN if [ -f pnpm-lock.yaml ]; then pnpm build; \
    elif [ -f yarn.lock ]; then yarn build; \
    else npm run build; fi

# ----- Stage 4: runtime final ------------------------------------------------
FROM base AS final

# Hapus dir default image, ambil source + hasil build dari stage sebelumnya
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY . .

RUN composer dump-autoload --no-dev --optimize \
    && php artisan config:cache || true \
    && php artisan route:cache || true \
    && php artisan view:cache || true

# Permission & storage skeleton (prod-safe)
RUN mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV SERVER_NAME=":8000"
EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/') === false ? 1 : 0);"

# FrankenPHP (Caddy) — BUKAN `php artisan serve`
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
