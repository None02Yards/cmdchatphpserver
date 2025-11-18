#!/usr/bin/env bash
set -euo pipefail
DB="${CMDCHAT_DB:-cmdchat}"
HOST="${CMDCHAT_DBHOST:-127.0.0.1}"
USER="${CMDCHAT_DBUSER:-cmdchat}"
PASS="${CMDCHAT_DBPASS:-cmdchat}"

mysql -u "$USER" -p"$PASS" -h "$HOST" "$DB" < "$(dirname "$0")/../migrations/001_init.sql"
echo "Migration applied to $DB@$HOST"
