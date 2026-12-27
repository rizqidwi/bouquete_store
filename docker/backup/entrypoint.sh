#!/usr/bin/env sh
set -eu

echo "* * * * * php83 /usr/local/bin/scheduler.php >> /proc/1/fd/1 2>> /proc/1/fd/2" > /etc/crontabs/root
echo "[$(date '+%Y-%m-%d %H:%M:%S')] Service Scheduler & Backup Telegram aktif (TZ=${TZ:-UTC})."
echo "[$(date '+%Y-%m-%d %H:%M:%S')] Mengecek jadwal bot dari tabel telegram_bots setiap menit."

if [ "${RUN_ON_STARTUP:-0}" = "1" ]; then
    /usr/local/bin/backup.sh || true
fi

exec crond -f -l 8
