FROM php:8.2-apache

# Enable required Apache modules (.htaccess security, rewrites, caching, compression)
RUN a2enmod rewrite headers expires deflate

# Install PHP MySQL PDO extension
RUN docker-php-ext-install pdo_mysql

# Production PHP settings (hide errors from HTTP output, log internally)
RUN { \
    echo 'display_errors = Off'; \
    echo 'display_startup_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'upload_max_filesize = 10M'; \
    echo 'post_max_size = 12M'; \
} > /usr/local/etc/php/conf.d/merchant-brothers.ini

# Allow .htaccess overrides and map /merchant-brothers alias to /var/www/html
RUN { \
    echo 'ServerName localhost'; \
    echo 'Alias /merchant-brothers /var/www/html'; \
    echo '<Directory /var/www/html>'; \
    echo '    Options -Indexes +FollowSymLinks'; \
    echo '    AllowOverride All'; \
    echo '    Require all granted'; \
    echo '</Directory>'; \
} > /etc/apache2/conf-available/merchant-brothers.conf \
    && a2enconf merchant-brothers

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure runtime directories exist and are writable by Apache
RUN mkdir -p /var/www/html/logs /var/www/html/storage/cache/rate_limit /var/www/html/uploads/inquiries \
    && chown -R www-data:www-data /var/www/html/logs /var/www/html/storage /var/www/html/uploads \
    && chmod -R 755 /var/www/html/logs /var/www/html/storage /var/www/html/uploads

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
