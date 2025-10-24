FROM php:8.2-apache

WORKDIR /var/www/html

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    git curl libpng-dev libonig-dev libxml2-dev \
    zip unzip default-mysql-client netcat-openbsd \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configure Apache
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# Copy application files
COPY . /var/www/html

# Create necessary Laravel directories before composer install
RUN mkdir -p storage/framework/{sessions,views,cache} \
    && mkdir -p storage/logs \
    && mkdir -p bootstrap/cache

# Install dependencies (skip scripts, run them later in startup)
RUN composer install --no-interaction --optimize-autoloader --no-scripts

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Create startup script with TCP check instead of mysql client
RUN printf '#!/bin/bash\n\
set -e\n\
echo "========================================"\n\
echo "Restaurant Ordering API - Starting..."\n\
echo "========================================"\n\
echo "Waiting for MySQL on ${DB_HOST}:${DB_PORT}..."\n\
while ! nc -z ${DB_HOST} ${DB_PORT}; do\n\
  sleep 1\n\
done\n\
echo "MySQL is ready!"\n\
echo ""\n\
if [ ! -f .env ]; then\n\
  echo "Creating .env file..."\n\
  cp .env.example .env\n\
fi\n\
if ! grep -q "APP_KEY=base64:" .env; then\n\
  echo "Generating application key..."\n\
  php artisan key:generate --force\n\
fi\n\
echo "Running database migrations..."\n\
php artisan migrate --force\n\
echo "Seeding database..."\n\
php artisan db:seed --class=OrderSeeder --force 2>/dev/null || true\n\
echo "Caching configuration..."\n\
php artisan config:cache\n\
php artisan route:cache\n\
echo "Setting permissions..."\n\
chown -R www-data:www-data storage bootstrap/cache\n\
echo "========================================"\n\
echo "✓ API is ready!"\n\
echo "  http://localhost:8000/api/orders/active"\n\
echo "========================================"\n\
echo ""\n\
exec apache2-foreground\n' > /usr/local/bin/start.sh \
    && chmod +x /usr/local/bin/start.sh

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]

