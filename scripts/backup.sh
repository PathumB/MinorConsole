#!/usr/bin/env bash
# Encrypts on the server with a PUBLIC key (age), then uploads to an append-only / Object Lock bucket.
# The server holds: the age PUBLIC key + an upload-only credential. It can neither read nor delete backups.
# The age PRIVATE key and the privileged (delete/read) credentials stay offline.
set -euo pipefail

STAMP=$(date -u +%Y%m%dT%H%M%SZ)
WORK=$(mktemp -d); trap 'rm -rf "$WORK"' EXIT
APP=/var/www/miners
RECIPIENT_FILE=/etc/miners-backup/age-recipient.txt   # public key only

# 1. consistent DB dump (MySQL) + secrets + user data
mysqldump --single-transaction --quick --routines miners > "$WORK/db.sql"
tar -C "$APP" -czf "$WORK/files.tar.gz" .env storage/app/private

# 2. encrypt: only the offline private key can decrypt
tar -C "$WORK" -cf - db.sql files.tar.gz | age -R "$RECIPIENT_FILE" > "$WORK/backup-$STAMP.tar.age"

# 3. upload with an upload-only credential (bucket has Object Lock, 30-day retention)
aws s3 cp "$WORK/backup-$STAMP.tar.age" "s3://miners-backups-offsite/$STAMP/" --only-show-errors

# 4. dead-man's switch: alerts if this ping stops arriving
curl -fsS -m 10 --retry 3 "$HEALTHCHECK_URL" > /dev/null
