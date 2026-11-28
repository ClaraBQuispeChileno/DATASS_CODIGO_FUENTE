#!/bin/sh
set -eu
umask 077
cd "$(dirname "$0")/.."
out="backups/$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p backups
mkdir "$out"
trap 'echo "Respaldo incompleto: $out" >&2' EXIT
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF "$MYSQL_DATABASE"' > "$out/database.sql"
docker compose exec -T web tar -czf - -C /var/www/html/uploads/fichas . > "$out/evidence.tar.gz"
test -s "$out/database.sql"
tar -tzf "$out/evidence.tar.gz" >/dev/null
trap - EXIT
printf 'Respaldo completo: %s\n' "$out"
