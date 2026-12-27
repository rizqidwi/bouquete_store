#!/usr/bin/env sh
set -eu

CRON_SCHEDULE="${BACKUP_CRON:-0 2 * * *}"

if [ -z "${TELEGRAM_BOT_TOKEN:-}" ] || [ -z "${TELEGRAM_CHAT_ID:-}" ]; then
    echo "[WARN] TELEGRAM_BOT_TOKEN atau TELEGRAM_CHAT_ID belum diset di .env."
    echo "[WARN] Isi kedua variabel tersebut lalu restart container backup agar backup otomatis berjalan."
fi

echo "${CRON_SCHEDULE} /usr/local/bin/backup.sh >> /proc/1/fd/1 2>> /proc/1/fd/2" > /etc/crontabs/root
echo "[$(date '+%Y-%m-%d %H:%M:%S')] Service backup database aktif. Jadwal cron: '${CRON_SCHEDULE}' (TZ=${TZ:-UTC})."

if [ "${RUN_ON_STARTUP:-0}" = "1" ]; then
    /usr/local/bin/backup.sh || true
fi

exec crond -f -l 8
