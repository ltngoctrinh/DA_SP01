FROM alpine/git AS source
WORKDIR /src
RUN git clone --depth 1 --branch 1.4.4 https://github.com/abantecart/abantecart-src.git . && test "$(git rev-parse HEAD)" = "051a50f373fad8c8955800f881e08f2f7620600e"

FROM php:8.3-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server mariadb-client libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev libicu-dev && docker-php-ext-configure gd --with-jpeg --with-freetype && docker-php-ext-install -j2 gd mysqli pdo_mysql mbstring zip intl && a2enmod rewrite headers expires && rm -rf /var/lib/apt/lists/*
COPY --from=source --chown=www-data:www-data /src/public_html/ /var/www/html/
COPY --from=source /src/ /opt/upstream/
RUN rm -rf /opt/upstream/.git /opt/upstream/public_html && printf '%s\n' '<Directory /var/www/html>' 'AllowOverride All' '</Directory>' '<Directory /var/www/html/install>' 'Require all denied' '</Directory>' > /etc/apache2/conf-available/shop.conf && a2enconf shop
RUN printf '%s\n' 'mysqli.default_socket=/run/mysqld/mysqld.sock' 'pdo_mysql.default_socket=/run/mysqld/mysqld.sock' 'memory_limit=256M' 'display_errors=Off' > /usr/local/etc/php/conf.d/shop.ini
COPY h2.css /var/www/html/h2.css
RUN for file in storefront/view/default/template/common/head.tpl extensions/novator/storefront/view/novator/template/common/head.tpl; do printf '\n<link rel="stylesheet" href="/h2.css">\n' >> "/var/www/html/$file"; done
COPY start.sh /usr/local/bin/start-shop
CMD ["sh","/usr/local/bin/start-shop"]
