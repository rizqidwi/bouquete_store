#!/usr/bin/env sh
set -eu

mkdir -p \
    /var/www/html/storage/sessions \
    /var/www/html/storage/ratelimit \
    /var/www/html/public/uploads/products \
    /var/www/html/public/uploads/proofs

if [ ! -f /var/www/html/public/uploads/.htaccess ] && [ -f /opt/bouquetstore/uploads.htaccess ]; then
    cp /opt/bouquetstore/uploads.htaccess /var/www/html/public/uploads/.htaccess
fi

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/public/uploads \
    /var/www/html/config/database.php

chmod -R 775 /var/www/html/storage /var/www/html/public/uploads
chmod 664 /var/www/html/config/database.php

exec "$@"
