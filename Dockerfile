FROM php:8.2-apache

# Install system dependencies and PHP MySQL extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Enable .htaccess overrides and set DirectoryIndex
RUN printf "<Directory /var/www/html>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n" > /etc/apache2/conf-available/scsms.conf \
    && a2enconf scsms

# Set working directory
WORKDIR /var/www/html

# Copy application source
COPY . /var/www/html/

# Copy and normalize entrypoint script (handles Windows CRLF safely)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Ensure upload directories exist and are writable by Apache
RUN mkdir -p /var/www/html/uploads/problems \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Production PHP recommendations (error display controlled by config.php)
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" || true

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
