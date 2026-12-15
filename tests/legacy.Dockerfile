FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev && docker-php-ext-install pdo_mysql pdo_sqlite && rm -rf /var/lib/apt/lists/* && install -d -o www-data -g www-data /var/lib/h2
COPY public/ /var/www/html/
ENV APP_VERSION=1.1
EXPOSE 80
