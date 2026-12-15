#!/bin/sh
# Runs once, when the MySQL data volume is first created.
# phpunit.xml forces DB_DATABASE=ign_map_testing, so tests never touch the dev DB.
set -e

mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`ign_map_testing\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`ign_map_testing\`.* TO '${MYSQL_USER}'@'%';
FLUSH PRIVILEGES;
SQL
