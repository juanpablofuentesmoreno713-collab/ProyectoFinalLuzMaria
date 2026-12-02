#!/usr/bin/env bash
set -euo pipefail
umask 077

CONFIG_FILE="${1:-/etc/sigimo/backup.env}"
if [[ ! -r "$CONFIG_FILE" ]]; then
    echo "No se puede leer la configuración de respaldo: $CONFIG_FILE" >&2
    exit 1
fi

# El archivo debe pertenecer a root y no ser modificable por usuarios no autorizados.
# shellcheck disable=SC1090
source "$CONFIG_FILE"

: "${SIGIMO_ROOT:?Falta SIGIMO_ROOT}"
: "${BACKUP_ROOT:?Falta BACKUP_ROOT}"
: "${MYSQL_DEFAULTS_FILE:?Falta MYSQL_DEFAULTS_FILE}"
: "${DB_DATABASE:?Falta DB_DATABASE}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
INCLUDE_LOCAL_EVIDENCE="${INCLUDE_LOCAL_EVIDENCE:-true}"
INCLUDE_ENV="${INCLUDE_ENV:-false}"
ENV_FILE="${ENV_FILE:-$SIGIMO_ROOT/.env}"

for command in mysqldump gzip tar sha256sum find date mktemp; do
    command -v "$command" >/dev/null 2>&1 || {
        echo "Falta el comando requerido: $command" >&2
        exit 1
    }
done

[[ -d "$SIGIMO_ROOT" ]] || { echo "No existe SIGIMO_ROOT: $SIGIMO_ROOT" >&2; exit 1; }
[[ -r "$MYSQL_DEFAULTS_FILE" ]] || { echo "No se puede leer MYSQL_DEFAULTS_FILE" >&2; exit 1; }
[[ "$DB_DATABASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "DB_DATABASE contiene caracteres no permitidos" >&2; exit 1; }
[[ "$RETENTION_DAYS" =~ ^[0-9]+$ ]] || { echo "RETENTION_DAYS debe ser entero" >&2; exit 1; }

mkdir -p "$BACKUP_ROOT"
if command -v flock >/dev/null 2>&1; then
    exec 9>"$BACKUP_ROOT/.backup.lock"
    flock -n 9 || { echo "Ya existe otro respaldo en ejecución" >&2; exit 1; }
fi

timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
final_dir="$BACKUP_ROOT/$timestamp"
tmp_dir="$(mktemp -d "$BACKUP_ROOT/.${timestamp}.XXXXXX")"
trap 'rm -rf -- "$tmp_dir"' EXIT

mysqldump \
    --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
    --single-transaction \
    --quick \
    --routines \
    --triggers \
    --events \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE" | gzip -9 > "$tmp_dir/database.sql.gz"

if [[ "$INCLUDE_LOCAL_EVIDENCE" == "true" && -d "$SIGIMO_ROOT/storage/remote" ]]; then
    tar -C "$SIGIMO_ROOT/storage" -czf "$tmp_dir/evidences-local.tar.gz" remote
fi

if [[ -r "$SIGIMO_ROOT/VERSION" ]]; then
    cp "$SIGIMO_ROOT/VERSION" "$tmp_dir/VERSION"
fi
if [[ -r "$SIGIMO_ROOT/composer.lock" ]]; then
    cp "$SIGIMO_ROOT/composer.lock" "$tmp_dir/composer.lock"
fi

if [[ "$INCLUDE_ENV" == "true" ]]; then
    [[ -r "$ENV_FILE" ]] || { echo "INCLUDE_ENV=true pero no se puede leer ENV_FILE" >&2; exit 1; }
    cp "$ENV_FILE" "$tmp_dir/environment.env"
    chmod 600 "$tmp_dir/environment.env"
fi

(
    cd "$tmp_dir"
    sha256sum database.sql.gz > SHA256SUMS
    for optional_file in evidences-local.tar.gz VERSION composer.lock environment.env; do
        if [[ -f "$optional_file" ]]; then
            sha256sum "$optional_file" >> SHA256SUMS
        fi
    done
    true
)

cat > "$tmp_dir/manifest.txt" <<EOF
created_at_utc=$timestamp
database=$DB_DATABASE
application_root=$SIGIMO_ROOT
local_evidence_included=$INCLUDE_LOCAL_EVIDENCE
environment_included=$INCLUDE_ENV
EOF

mv "$tmp_dir" "$final_dir"
trap - EXIT

find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d -mtime "+$RETENTION_DAYS" -exec rm -rf -- {} +

echo "Respaldo completado: $final_dir"
