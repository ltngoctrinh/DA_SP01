#!/bin/sh
set -eu
: "${ADMIN_PASSWORD:?Set ADMIN_PASSWORD for the shop administrator}"
url=${SHOP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:8081}}
cd /var/www/html
install -d -o mysql -g mysql /run/mysqld /var/lib/mysql
if [ ! -d /var/lib/mysql/mysql ]; then
    mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db >/dev/null
fi
mariadbd --user=mysql --bind-address=127.0.0.1 --innodb-buffer-pool-size=48M --max-connections=20 &
dbpid=$!
for attempt in $(seq 1 60); do
    if mariadb-admin ping --silent >/dev/null 2>&1; then break; fi
    sleep 1
done
mariadb-admin ping --silent >/dev/null
if [ ! -f system/config.php ] || ! grep -q DB_DATABASE system/config.php; then
    # Refuse to overwrite an existing store whose matching config was lost.
    tables=$(mariadb -Nse "SELECT count(*) FROM information_schema.tables WHERE table_schema='h2shop'")
    [ "$tables" = 0 ] || { echo 'Restore the matching store configuration before starting.' >&2; exit 1; }
    dbpass=$(php -r 'echo bin2hex(random_bytes(24));')
    mariadb -e "CREATE DATABASE IF NOT EXISTS h2shop CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'h2app'@'localhost'; ALTER USER 'h2app'@'localhost' IDENTIFIED BY '$dbpass'; GRANT ALL ON h2shop.* TO 'h2app'@'localhost';"
    touch system/config.php
    php install/cli_install.php install --db_host=localhost --db_user=h2app --db_password="$dbpass" --db_name=h2shop --db_port=3306 --db_driver=amysqli --db_prefix=ac_ --admin_path=quantri --username=admin --password="$ADMIN_PASSWORD" --email=admin@example.test --http_server="$url" --template=novator --extensions='' --with-sample-data=/var/www/html/install/abantecart_sample_data.sql >/dev/null
    mariadb -Nse 'SELECT COUNT(*) FROM h2shop.ac_products' | grep -Eq '^[1-9][0-9]*$'
fi
chown www-data:www-data system/config.php
chmod 640 system/config.php
apache2-foreground &
webpid=$!
trap 'kill -TERM "$webpid" "$dbpid" 2>/dev/null || true' TERM INT
wait "$webpid"
