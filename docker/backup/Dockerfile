FROM alpine:3.20

RUN apk add --no-cache \
    mariadb-client \
    curl \
    gzip \
    tzdata \
    ca-certificates

COPY docker/backup/backup.sh /usr/local/bin/backup.sh
COPY docker/backup/entrypoint.sh /usr/local/bin/backup-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/backup.sh /usr/local/bin/backup-entrypoint.sh \
    && chmod +x /usr/local/bin/backup.sh /usr/local/bin/backup-entrypoint.sh \
    && mkdir -p /backups

ENTRYPOINT ["/usr/local/bin/backup-entrypoint.sh"]
