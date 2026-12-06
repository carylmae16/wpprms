FROM php:8.4-apache

# Install system packages, CA certificates (for TiDB Cloud TLS), and PHP extensions required by Laravel 13
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libsqlite3-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && a2enmod rewrite headers \
    && update-ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Point Apache DocumentRoot strictly to Laravel's public/ directory
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/wpprms.conf \
    && a2enconf wpprms

# Configure PHP upload and memory limits (supports up to 10 MB catalog supporting PDFs/images)
RUN printf 'upload_max_filesize=12M\npost_max_size=16M\nmemory_limit=256M\nmax_execution_time=60\n' > /usr/local/etc/php/conf.d/wpprms.ini

WORKDIR /var/www/html

# Copy Composer manifests first for faster Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

# Copy application source
COPY . .

# Ensure Laravel writable directories exist BEFORE running package:discover
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Finish Composer autoload optimization and package discovery without dev packages
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && chown -R www-data:www-data storage bootstrap/cache

# Install container startup script
COPY docker/entrypoint.sh /usr/local/bin/wpprms-entrypoint.sh
RUN chmod +x /usr/local/bin/wpprms-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/wpprms-entrypoint.sh"]
