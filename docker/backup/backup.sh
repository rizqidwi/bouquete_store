#!/usr/bin/env sh
set -eu

DB_HOST="${DB_HOST:-bouquetstore-db}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_DATABASE:-bouquetstore_db}"
DB_USER="${DB_USERNAME:-bouquetstore}"
DB_PASS="${DB_PASSWORD:-}"
BOT_TOKEN="${TELEGRAM_BOT_TOKEN:-}"
CHAT_ID="${TELEGRAM_CHAT_ID:-}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"
BACKUP_DIR="/backups"

if [ -z "$BOT_TOKEN" ] || [ -z "$CHAT_ID" ]; then
    echo "[ERROR] TELEGRAM_BOT_TOKEN atau TELEGRAM_CHAT_ID belum diisi di .env." >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"

TIMESTAMP="$(date '+%Y-%m-%d_%H-%M-%S')"
DISPLAY_TIME="$(date '+%d/%m/%Y %H:%M:%S %Z')"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"
TMP_SQL="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql"

send_error_alert() {
    MSG="$1"
    curl -fsS -X POST "https://api.telegram.org/bot${BOT_TOKEN}/sendMessage" \
        -d "chat_id=${CHAT_ID}" \
        --data-urlencode "text=${MSG}" >/dev/null 2>&1 || true
}

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Memulai backup database '${DB_NAME}' dari ${DB_HOST}:${DB_PORT}..."

if ! MYSQL_PWD="$DB_PASS" mariadb-dump \
    -h "$DB_HOST" \
    -P "$DB_PORT" \
    -u "$DB_USER" \
    --single-transaction \
    --quick \
    --no-tablespaces \
    "$DB_NAME" > "$TMP_SQL"; then
    rm -f "$TMP_SQL"
    echo "[ERROR] mariadb-dump gagal dijalankan." >&2
    send_error_alert "[BouquetStore Backup GAGAL] mariadb-dump gagal untuk database '${DB_NAME}' pada ${DISPLAY_TIME}."
    exit 1
fi

if ! gzip -9 -c "$TMP_SQL" > "$OUT_FILE"; then
    rm -f "$TMP_SQL" "$OUT_FILE"
    echo "[ERROR] Gagal mengompresi file backup." >&2
    send_error_alert "[BouquetStore Backup GAGAL] Kompresi gzip gagal pada ${DISPLAY_TIME}."
    exit 1
fi
rm -f "$TMP_SQL"

FILE_SIZE_BYTES="$(wc -c < "$OUT_FILE" | tr -d ' ')"
FILE_SIZE_HUMAN="$(du -h "$OUT_FILE" | awk '{print $1}')"

# Telegram Bot API sendDocument max upload size is 50 MB (52428800 bytes)
if [ "$FILE_SIZE_BYTES" -gt 52428800 ]; then
    echo "[ERROR] Ukuran file backup (${FILE_SIZE_HUMAN}) melebihi batas 50 MB Telegram Bot API." >&2
    send_error_alert "[BouquetStore Backup GAGAL] Ukuran backup ${FILE_SIZE_HUMAN} melebihi batas 50 MB Telegram pada ${DISPLAY_TIME}."
    exit 1
fi

CAPTION="Backup Database Otomatis - BouquetStore
Database : ${DB_NAME}
Waktu    : ${DISPLAY_TIME}
Ukuran   : ${FILE_SIZE_HUMAN}
File     : $(basename "$OUT_FILE")"

RESPONSE="$(curl -sS -w "\n%{http_code}" \
    -F "chat_id=${CHAT_ID}" \
    -F "document=@${OUT_FILE}" \
    -F "caption=${CAPTION}" \
    "https://api.telegram.org/bot${BOT_TOKEN}/sendDocument" || true)"

HTTP_CODE="$(printf '%s\n' "$RESPONSE" | tail -n 1)"
BODY="$(printf '%s\n' "$RESPONSE" | sed '$d')"

if [ "$HTTP_CODE" != "200" ] || ! printf '%s' "$BODY" | grep -q '"ok":true'; then
    echo "[ERROR] Upload ke Telegram gagal (HTTP ${HTTP_CODE}): ${BODY}" >&2
    exit 1
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Backup berhasil dikirim ke Telegram: $(basename "$OUT_FILE") (${FILE_SIZE_HUMAN})."

# Bersihkan file backup lokal yang lebih lama dari RETENTION_DAYS
if [ "$RETENTION_DAYS" -gt 0 ] 2>/dev/null; then
    find "$BACKUP_DIR" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"$RETENTION_DAYS" -delete || true
fi
