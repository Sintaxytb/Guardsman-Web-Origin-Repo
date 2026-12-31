#!/bin/sh
# Prepares the database, then runs the scheduled tasks next to the web server.
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is empty. See the README to generate it." >&2
    exit 1
fi

run() {
    su -s /bin/sh -p www-data -c "$1"
}

chown -R www-data:www-data storage
run "php artisan migrate --force"
run "php artisan config:cache"
run "php artisan schedule:work" &

exec apache2-foreground
