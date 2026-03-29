# OSTSC Library Management System
# PHP 8.2 + Apache + XAMPP Migration Ready

FROM php:8.2-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libcurl4-openssl-dev \
    libxml2-dev \
    libonig-dev \
    libmcrypt-dev \
    cron \
    msmtp \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    gd \
    curl \
    mbstring \
    xml \
    opcache \
    intl

# Enable Apache mod_rewrite
RUN a2enmod rewrite headers

# Configure PHP
RUN echo "memory_limit=256M" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "upload_max_filesize=50M" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "post_max_size=50M" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "max_execution_time=120" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "display_errors=Off" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "opcache.enable=1" >> /usr/local/etc/php/conf.d/custom.ini

# Configure Apache
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && echo "AllowOverride All" >> /etc/apache2/apache2.conf

# Copy application files
COPY . /var/www/html/

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/uploads \
    && chmod -R 777 /var/www/html/assets \
    && chmod -R 777 /var/www/html/temp \
    2>/dev/null || true

# Configure cron
RUN echo "* * * * * www-data /usr/local/bin/php /var/www/html/cron.php > /dev/null 2>&1" >> /etc/cron.d/ostsc-cron \
    && chmod 0644 /etc/cron.d/ostsc-cron

# Expose port 80
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
