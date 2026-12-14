#!/bin/sh
set -eu

DATA_DIR="${DATA_DIR:-/data}"
PUID="${PUID:-1000}"
PGID="${PGID:-1000}"

mkdir -p \
    "$DATA_DIR/postgres" \
    "$DATA_DIR/redis" \
    "$DATA_DIR/storage/public" \
    "$DATA_DIR/storage/evidence" \
    "$DATA_DIR/storage/exports" \
    "$DATA_DIR/logs/nginx" \
    "$DATA_DIR/question-sources" \
    "$DATA_DIR/backups" \
    "$DATA_DIR/srs"

# PostgreSQL (Debian-based pgvector image): uid/gid 999.
# initdb refuses a non-empty directory, and .gitkeep counts as non-empty.
rm -f "$DATA_DIR/postgres/.gitkeep"

if [ "$(stat -c %u "$DATA_DIR/postgres")" != "999" ]; then
    chown -R 999:999 "$DATA_DIR/postgres"
fi
chmod 700 "$DATA_DIR/postgres"

# Redis (alpine image): uid 999, gid 1000.
if [ "$(stat -c %u "$DATA_DIR/redis")" != "999" ]; then
    chown -R 999:1000 "$DATA_DIR/redis"
fi

# Application-owned directories. Chown recursively every boot so that
# subdirectories created by the daemon (as root) never stay root-owned.
for dir in storage logs backups question-sources srs; do
    chown -R "$PUID:$PGID" "$DATA_DIR/$dir"
done

echo "Data directories ready in $DATA_DIR (app $PUID:$PGID)."
