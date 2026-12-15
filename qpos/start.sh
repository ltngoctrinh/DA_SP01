#!/bin/sh
set -eu
cd /opt/qpos
: "${ADMIN_PASSWORD:?Cần đặt biến ADMIN_PASSWORD}"
export APP_NAME='Cửa hàng H2 (dùng thử)' WEBSITE_NAME='Cửa hàng H2 (dùng thử)' APP_ENV=production APP_DEBUG=false DEBUGBAR_ENABLED=false
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost:8080}}"
export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=h2pos DB_USERNAME=h2pos LOG_CHANNEL=stderr
install -d -m 700 /var/lib/h2-config
umask 077
if [ ! -s /var/lib/h2-config/app-key ]; then php -r 'echo "base64:".base64_encode(random_bytes(32));' > /var/lib/h2-config/app-key; fi
if [ ! -s /var/lib/h2-config/db-pass ]; then php -r 'echo bin2hex(random_bytes(32));' > /var/lib/h2-config/db-pass; fi
export APP_KEY="$(cat /var/lib/h2-config/app-key)" DB_PASSWORD="$(cat /var/lib/h2-config/db-pass)"
umask 022
install -d -o mysql -g mysql /run/mysqld /var/lib/mysql
if [ ! -d /var/lib/mysql/mysql ]; then mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db >/dev/null; fi
mariadbd --user=mysql --bind-address=127.0.0.1 --innodb-buffer-pool-size=48M --max-connections=24 &
dbpid=$!
for attempt in $(seq 1 60); do mariadb-admin ping --silent >/dev/null 2>&1 && break; sleep 1; done
mariadb -e "CREATE DATABASE IF NOT EXISTS h2pos CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'h2pos'@'127.0.0.1' IDENTIFIED BY '$DB_PASSWORD'; GRANT ALL ON h2pos.* TO 'h2pos'@'127.0.0.1';"
php artisan migrate --force
if [ "$(mariadb -Nse 'SELECT COUNT(*) FROM h2pos.users')" = 0 ]; then
    php artisan db:seed --force
else
    php artisan db:seed --class=SampleProductImageSeeder --force
fi
php artisan storage:link
chown -R www-data:www-data storage bootstrap/cache
unset ADMIN_PASSWORD
# Render đặt cổng HTTP qua biến PORT. Docker Compose dùng cổng 80.
port=${PORT:-80}
case "$port" in ''|*[!0-9]*) echo 'Cổng HTTP không hợp lệ' >&2; exit 1;; esac
[ "$port" -ge 1 ] && [ "$port" -le 65535 ] || exit 1
sed -i "s/^Listen [0-9][0-9]*$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \\*:[0-9][0-9]*>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
apache2ctl configtest
apache2-foreground &
webpid=$!
trap 'kill -TERM "$webpid" "$dbpid" 2>/dev/null || true' TERM INT
wait "$webpid"
