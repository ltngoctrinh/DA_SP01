FROM node:22-bookworm AS frontend
RUN apt-get update && apt-get install -y --no-install-recommends python3 && rm -rf /var/lib/apt/lists/*
RUN git clone https://github.com/qtecsolution/qpos.git /app && cd /app && git checkout --detach e2830f0e0d3fe5ff9a3813f3fa6e6a9354971044 && rm -rf .git
WORKDIR /app
COPY qpos/vi.json qpos/localize.py /opt/h2/
RUN python3 /opt/h2/localize.py && npm ci && npm run build && rm -rf node_modules

FROM php:8.2-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server mariadb-client libpng-dev libjpeg-dev libfreetype6-dev libzip-dev libonig-dev unzip git && docker-php-ext-configure gd --with-freetype --with-jpeg && docker-php-ext-install -j2 gd zip pdo_mysql mbstring bcmath && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /opt/qpos
COPY --from=frontend /app/ ./
COPY qpos/seeders/ database/seeders/
COPY qpos/lang/ lang/
COPY qpos/logo.svg public/h2-logo.svg
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --prefer-dist --optimize-autoloader && rm -f public/hot && chown -R www-data:www-data storage bootstrap/cache config/system.php && sed -i 's@/var/www/html@/opt/qpos/public@g' /etc/apache2/sites-available/000-default.conf && printf '%s\n' '<Directory /opt/qpos/public>' 'Options -Indexes +FollowSymLinks' 'AllowOverride All' 'Require all granted' '</Directory>' '<LocationMatch "^/(clear-all|storage-link|test)/?$">' 'Require all denied' '</LocationMatch>' > /etc/apache2/conf-available/qpos.conf && a2enconf qpos
RUN find app config database/seeders lang routes -name '*.php' -print0 | xargs -0 -n 1 php -l >/dev/null
RUN php artisan view:cache && php artisan view:clear && grep -q 'Đăng nhập' resources/views/frontend/authentication/login.blade.php && test -s public/build/manifest.json
COPY qpos/product-images/ resources/sample-product-images/
COPY qpos/start.sh /usr/local/bin/start-qpos
CMD ["sh","/usr/local/bin/start-qpos"]
