# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Build PHP dependencies & Vite/Svelte frontend assets (with Wayfinder)
# Multi-arch compatible: linux/arm64 (Oracle Ampere A1) & linux/amd64
# ==============================================================================
FROM dunglas/frankenphp:1-php8.5-bookworm AS builder

WORKDIR /app

# Install required PHP extensions (PostgreSQL + DomPDF GD/Intl + Zip) & Node.js 22
RUN install-php-extensions pdo_pgsql pgsql gd intl zip bcmath opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends curl ca-certificates gnupg git unzip \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install Composer dependencies (production only)
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

# Install Node dependencies
COPY package.json package-lock.json ./
RUN npm ci

# Copy application source
COPY . .

# Discover Laravel packages and build production Vite + Wayfinder + Svelte bundle
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= npm run build \
    && rm -rf node_modules

# ==============================================================================
# Stage 2: Lean Production Runtime (FrankenPHP + Render $PORT)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.5-bookworm AS runtime

WORKDIR /app

RUN install-php-extensions pdo_pgsql pgsql gd intl zip bcmath opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "memory_limit=192M"; \
        echo "upload_max_filesize=20M"; \
        echo "post_max_size=25M"; \
        echo "max_execution_time=60"; \
        echo "opcache.enable=1"; \
        echo "opcache.validate_timestamps=0"; \
        echo "opcache.max_accelerated_files=20000"; \
        echo "opcache.memory_consumption=96"; \
    } > "$PHP_INI_DIR/conf.d/99-threatradar.ini"

COPY --from=builder /app /app
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/threatradar-entrypoint

RUN cp /usr/local/bin/frankenphp /usr/local/bin/frankenphp.nocap \
    && mv /usr/local/bin/frankenphp.nocap /usr/local/bin/frankenphp \
    && chmod 0755 /usr/local/bin/frankenphp \
    && sed -i 's/\r$//' /usr/local/bin/threatradar-entrypoint \
    && chmod +x /usr/local/bin/threatradar-entrypoint \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

ENTRYPOINT ["threatradar-entrypoint"]
