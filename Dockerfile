FROM php:8.1-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libzip-dev \
    oniguruma-dev \
    libxml2-dev \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    icu-dev \
    postgresql-dev \
    mysql-dev \
    sqlite-dev \
    autoconf \
    g++ \
    make \
    bash \
    supervisor \
    nginx \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        pdo_sqlite \
        zip \
        mbstring \
        xml \
        gd \
        intl \
        opcache

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Create app user
RUN addgroup -g 1000 app && \
    adduser -u 1000 -G app -s /bin/bash -D app

# Set working directory
WORKDIR /var/www/html

# Copy Nextcloud source (will be mounted in development)
RUN mkdir -p /var/www/html/apps/nextcloud-api-ext

# Copy app files
COPY --chown=app:app . /var/www/html/apps/nextcloud-api-ext/

# Install app dependencies
WORKDIR /var/www/html/apps/nextcloud-api-ext
RUN composer install --no-dev --optimize-autoloader

# Set proper permissions
RUN chown -R app:app /var/www/html && \
    chmod -R 755 /var/www/html

# Copy configuration files
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Create data directory
RUN mkdir -p /var/www/html/data && \
    chown -R app:app /var/www/html/data

# Expose port
EXPOSE 80

# Switch to app user
USER app

# Start supervisor
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
