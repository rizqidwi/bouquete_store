FROM alpine:3.20

RUN apk add --no-cache \
    mariadb-client \
    php83 \
    php83-pdo \
    php83-pdo_mysql \
    php83-curl \
    php83-mbstring \
    curl \
    gzip \
    tzdata \
    ca-certificates

WORKDIR /opt/bouquetstore-worker

COPY app/Core/Database.php /opt/bouquetstore-worker/app/Core/Database.php
COPY app/Core/Model.php /opt/bouquetstore-worker/app/Core/Model.php
COPY app/Models/TelegramBotModel.php /opt/bouquetstore-worker/app/Models/TelegramBotModel.php
COPY app/Services/SchemaMigrator.php /opt/bouquetstore-worker/app/Services/SchemaMigrator.php
COPY app/Services/OrderRecapService.php /opt/bouquetstore-worker/app/Services/OrderRecapService.php
COPY app/Services/TelegramBotService.php /opt/bouquetstore-worker/app/Services/TelegramBotService.php
COPY config/database.php /opt/bouquetstore-worker/config/database.php

COPY docker/backup/backup.sh /usr/local/bin/backup.sh
COPY docker/backup/scheduler.php /usr/local/bin/scheduler.php
COPY docker/backup/entrypoint.sh /usr/local/bin/backup-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/backup.sh /usr/local/bin/backup-entrypoint.sh \
    && chmod +x /usr/local/bin/backup.sh /usr/local/bin/backup-entrypoint.sh \
    && mkdir -p /backups

ENTRYPOINT ["/usr/local/bin/backup-entrypoint.sh"]
