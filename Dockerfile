FROM php:8.2-apache

ARG APP_GIT_COMMIT=""
ENV APP_GIT_COMMIT=${APP_GIT_COMMIT}

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        default-mysql-client \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/bouquetstore.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /opt/bouquetstore \
    && cp /var/www/html/public/uploads/.htaccess /opt/bouquetstore/uploads.htaccess \
    && cp /var/www/html/docker/entrypoint.sh /usr/local/bin/bouquetstore-entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/bouquetstore-entrypoint.sh \
    && chmod +x /usr/local/bin/bouquetstore-entrypoint.sh \
    && chown -R www-data:www-data \
        /var/www/html/app \
        /var/www/html/routes \
        /var/www/html/database \
        /var/www/html/docs \
        /var/www/html/public/assets \
        /var/www/html/public/index.php \
        /var/www/html/public/.htaccess \
        /var/www/html/.htaccess \
        /var/www/html/storage \
        /var/www/html/public/uploads \
        /var/www/html/config/database.php \
        /var/www/html/config/version.php

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/bouquetstore-entrypoint.sh"]
CMD ["apache2-foreground"]
