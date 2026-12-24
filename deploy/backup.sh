#!/usr/bin/env bash
# Sauvegarde quotidienne de la base. Cron (tous les jours à 2 h) :
#   0 2 * * * /var/www/agroconnect/deploy/backup.sh >> /var/log/agroconnect-backup.log 2>&1
# Les identifiants MySQL sont lus dans ~/.my.cnf (chmod 600), jamais dans ce script.
set -euo pipefail

DB_NAME="${DB_NAME:-agroconnect}"
DEST="${BACKUP_DIR:-/var/backups/agroconnect}"
KEEP_DAYS=14

mkdir -p "$DEST"
FILE="$DEST/${DB_NAME}_$(date +%Y%m%d_%H%M%S).sql.gz"

mysqldump --single-transaction --routines --default-character-set=utf8mb4 "$DB_NAME" | gzip > "$FILE"
chmod 600 "$FILE"
find "$DEST" -name "${DB_NAME}_*.sql.gz" -mtime +"$KEEP_DAYS" -delete
echo "$(date -Is) sauvegarde OK : $FILE"
