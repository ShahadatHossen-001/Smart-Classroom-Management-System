#!/usr/bin/env bash
set -e

# Render passes dynamic PORT (default 10000); fallback to 80 locally
PORT="${PORT:-80}"

sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Optional automatic idempotent DB initialization (only runs if users table is missing)
php /var/www/html/database/init_db.php || true

exec apache2-foreground
