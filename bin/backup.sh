#!/usr/bin/env bash
# PSDA backup: database dump + uploaded documents, with rotation.
#   Crontab (every night at 02:30):  30 2 * * * /var/www/psda/bin/backup.sh >> /var/www/psda/storage/logs/backup.log 2>&1
# Environment: BACKUP_DIR (default /var/backups/psda), BACKUP_KEEP_DAYS (default 30).
# Credentials are read from .env and passed to mysqldump through a temporary option file (never on the command line).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE="${PSDA_ENV_FILE:-$ROOT/.env}"
get() { grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- | sed -E 's/[[:space:]]+#.*$//; s/^"(.*)"$/\1/; s/^'"'"'(.*)'"'"'$/\1/'; }
DEST="${BACKUP_DIR:-/var/backups/psda}"
KEEP="${BACKUP_KEEP_DAYS:-30}"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
mkdir -p "$DEST" && chmod 700 "$DEST"
umask 077
CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n' "$(get DB_HOST)" "$(get DB_PORT)" "$(get DB_USERNAME)" "$(get DB_PASSWORD)" > "$CNF"
mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --triggers --default-character-set=utf8mb4 "$(get DB_DATABASE)" | gzip -9 > "$DEST/psda-db-$STAMP.sql.gz"
tar -C "$ROOT/storage" -czf "$DEST/psda-uploads-$STAMP.tar.gz" uploads
find "$DEST" -name 'psda-*' -type f -mtime +"$KEEP" -delete
echo "$(date -u +%FT%TZ) backup ok: $DEST/psda-db-$STAMP.sql.gz"
