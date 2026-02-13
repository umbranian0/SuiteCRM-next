FROM php:7.4-apache

# System deps for PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpng-dev \
        libfreetype6-dev \
        libonig-dev \
        libcurl4-openssl-dev \
        libjpeg-dev \
        libzip-dev \
        libicu-dev \
        libxml2-dev \
        libldap2-dev \
        libkrb5-dev \
        libc-client2007e-dev \
        libssl-dev \
    && rm -rf /var/lib/apt/lists/*

# Configure and install PHP extensions required by SuiteCRM 7
RUN docker-php-ext-configure imap --with-kerberos --with-imap-ssl \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j$(nproc) \
        mysqli \
        zip \
        gd \
        intl \
        mbstring \
        xml \
        soap \
        curl \
        imap

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Entry point to run composer install if needed
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Enable Apache modules
RUN a2enmod rewrite headers

# Raise PHP limits for SuiteCRM repair/build tasks and large metadata loads
RUN { \
      echo "memory_limit=1024M"; \
      echo "max_execution_time=300"; \
      echo "max_input_time=300"; \
    } > /usr/local/etc/php/conf.d/99-suitecrm-runtime.ini

WORKDIR /var/www/html

# Apache expects to run as www-data
RUN chown -R www-data:www-data /var/www/html

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
