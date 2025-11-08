# Production-Ready Laravel Dockerfile مع Apache
FROM php:8.2-apache

# تحديث النظام وتثبيت المتطلبات
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    ca-certificates \
    openssl \
    && rm -rf /var/lib/apt/lists/*

# تثبيت PHP extensions المطلوبة
RUN docker-php-ext-install \
    pdo_mysql \
    mbstring \
    pcntl \
    bcmath \
    zip \
    opcache

# تفعيل Apache modules
RUN a2enmod rewrite headers deflate expires

# تثبيت Composer
COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

# إعداد Working Directory
WORKDIR /var/www/html

# نسخ composer files أولاً للاستفادة من Cache
COPY composer.json composer.lock ./

# تثبيت الـ dependencies للإنتاج
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# نسخ باقي ملفات المشروع (بدون .env - استخدم .dockerignore)
COPY . .

# Composer autoload optimization
RUN composer dump-autoload --optimize

# تحميل شهادة SSL لـ Azure MySQL
RUN curl -fsSL -o /usr/local/share/ca-certificates/DigiCertGlobalRootG2.crt.pem \
    https://cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem \
    && update-ca-certificates

# صلاحيات المجلدات
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Apache Virtual Host Configuration
RUN echo '<VirtualHost *:80>\n\
    ServerName localhost\n\
    DocumentRoot /var/www/html/public\n\
    \n\
    <Directory /var/www/html/public>\n\
        Options -Indexes +FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
        DirectoryIndex index.php\n\
        \n\
        RewriteEngine On\n\
        RewriteCond %{REQUEST_FILENAME} !-f\n\
        RewriteCond %{REQUEST_FILENAME} !-d\n\
        RewriteRule ^ index.php [L]\n\
        \n\
        # Security Headers\n\
        Header always set X-Content-Type-Options "nosniff"\n\
        Header always set X-Frame-Options "DENY"\n\
        Header always set X-XSS-Protection "1; mode=block"\n\
        Header always set Referrer-Policy "strict-origin-when-cross-origin"\n\
    </Directory>\n\
    \n\
    # منع الوصول لملفات حساسة\n\
    <FilesMatch "^\\.(env|htaccess|git).*$">\n\
        Require all denied\n\
    </FilesMatch>\n\
    \n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# PHP Production Settings
RUN echo 'opcache.enable=1\n\
opcache.enable_cli=1\n\
opcache.memory_consumption=256\n\
opcache.interned_strings_buffer=16\n\
opcache.max_accelerated_files=10000\n\
opcache.revalidate_freq=2\n\
opcache.fast_shutdown=1\n\
\n\
expose_php=Off\n\
display_errors=Off\n\
log_errors=On\n\
error_log=/var/log/apache2/php_errors.log\n\
\n\
memory_limit=512M\n\
upload_max_filesize=10M\n\
post_max_size=10M\n\
max_execution_time=60\n\
\n\
date.timezone=Africa/Cairo' > /usr/local/etc/php/conf.d/production.ini

# إنشاء مجلد اللوج
RUN mkdir -p /var/log/apache2 && \
    touch /var/log/apache2/php_errors.log && \
    chown www-data:www-data /var/log/apache2/php_errors.log

# متغيرات البيئة لـ Apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV APACHE_RUN_USER=www-data
ENV APACHE_RUN_GROUP=www-data
ENV APACHE_LOG_DIR=/var/log/apache2

# فتح Port 80
EXPOSE 80

# Startup Script
RUN echo '#!/bin/bash\n\
set -e\n\
\n\
echo "========================================"\n\
echo "    Laravel Application Starting"\n\
echo "========================================"\n\
echo ""\n\
\n\
# عرض معلومات البيئة\n\
echo "Environment: ${APP_ENV:-not set}"\n\
echo "URL: ${APP_URL:-not set}"\n\
echo ""\n\
\n\
# التحقق من متغيرات قاعدة البيانات\n\
if [ -z "$DB_HOST" ] || [ -z "$DB_DATABASE" ]; then\n\
    echo "⚠️  WARNING: Database environment variables not configured!"\n\
    echo "   DB_HOST: ${DB_HOST:-NOT SET}"\n\
    echo "   DB_DATABASE: ${DB_DATABASE:-NOT SET}"\n\
    echo "   DB_USERNAME: ${DB_USERNAME:-NOT SET}"\n\
    echo ""\n\
    echo "   Application will start but database operations will fail."\n\
    echo "   Please configure database settings in Azure App Service."\n\
    echo ""\n\
else\n\
    echo "Database Configuration:"\n\
    echo "  Host: $DB_HOST"\n\
    echo "  Database: $DB_DATABASE"\n\
    echo "  Username: $DB_USERNAME"\n\
    echo "  SSL Mode: ${DB_SSL_MODE:-not set}"\n\
    echo ""\n\
    \n\
    # اختبار الاتصال بقاعدة البيانات\n\
    echo "Testing database connection..."\n\
    if timeout 30 php artisan migrate:status > /dev/null 2>&1; then\n\
        echo "✓ Database connection successful!"\n\
        echo "✓ Database schema is ready"\n\
    else\n\
        echo "✗ Database connection failed!"\n\
        echo ""\n\
        echo "Possible reasons:"\n\
        echo "  1. Azure MySQL Firewall blocking connections"\n\
        echo "  2. Incorrect database credentials"\n\
        echo "  3. SSL certificate issues"\n\
        echo "  4. Database server not accessible"\n\
        echo ""\n\
        echo "To run migrations manually:"\n\
        echo "  az webapp ssh --resource-group sodfa_group --name sodfa-app"\n\
        echo "  php artisan migrate --force"\n\
    fi\n\
fi\n\
\n\
echo ""\n\
echo "Running Laravel optimizations..."\n\
\n\
# تنظيف cache القديم إذا طلب\n\
if [ "$CLEAR_CACHE" = "true" ]; then\n\
    echo "Clearing old caches..."\n\
    php artisan cache:clear 2>/dev/null || true\n\
    php artisan config:clear 2>/dev/null || true\n\
    php artisan route:clear 2>/dev/null || true\n\
    php artisan view:clear 2>/dev/null || true\n\
fi\n\
\n\
# Laravel cache optimization\n\
php artisan config:cache && echo "✓ Config cached" || echo "✗ Config cache failed"\n\
php artisan route:cache && echo "✓ Routes cached" || echo "✗ Route cache failed"\n\
php artisan view:cache && echo "✓ Views cached" || echo "✗ View cache failed"\n\
\n\
echo ""\n\
echo "========================================"\n\
echo "✓ Application Ready!"\n\
echo "========================================"\n\
echo "Starting Apache HTTP Server..."\n\
echo ""\n\
\n\
# تشغيل Apache\n\
exec apache2-foreground' > /usr/local/bin/start-app.sh \
&& chmod +x /usr/local/bin/start-app.sh

# Health Check
HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# تشغيل التطبيق
CMD ["/usr/local/bin/start-app.sh"]
