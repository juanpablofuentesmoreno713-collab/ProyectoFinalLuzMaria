#!/usr/bin/env bash
set -euo pipefail
umask 077

usage() {
    echo "Uso: $0 DIRECTORIO_RESPALDO ARCHIVO_CONFIG --confirm=RESTORE_SIGIMO" >&2
    exit 2
}

[[ $# -eq 3 ]] || usage
BACKUP_DIR="$1"
CONFIG_FILE="$2"
CONFIRMATION="$3"
[[ "$CONFIRMATION" == "--confirm=RESTORE_SIGIMO" ]] || usage
[[ -d "$BACKUP_DIR" ]] || { echo "No existe el respaldo: $BACKUP_DIR" >&2; exit 1; }
[[ -r "$CONFIG_FILE" ]] || { echo "No se puede leer: $CONFIG_FILE" >&2; exit 1; }

# shellcheck disable=SC1090
source "$CONFIG_FILE"
: "${SIGIMO_ROOT:?Falta SIGIMO_ROOT}"
: "${MYSQL_DEFAULTS_FILE:?Falta MYSQL_DEFAULTS_FILE}"
: "${DB_DATABASE:?Falta DB_DATABASE}"

[[ "$DB_DATABASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "DB_DATABASE no es válido" >&2; exit 1; }
[[ -r "$BACKUP_DIR/database.sql.gz" ]] || { echo "Falta database.sql.gz" >&2; exit 1; }

for command in mysql gzip sha256sum tar; do
    command -v "$command" >/dev/null 2>&1 || { echo "Falta $command" >&2; exit 1; }
done

if [[ -r "$BACKUP_DIR/SHA256SUMS" ]]; then
    (cd "$BACKUP_DIR" && sha256sum -c SHA256SUMS)
fi

maintenance_active=false
php "$SIGIMO_ROOT/bin/maintenance.php" on --message="Restauración de respaldo en curso"
maintenance_active=true

restore_failure_notice() {
    status=$?
    if [[ "$maintenance_active" == "true" ]]; then
        echo "La restauración falló. El modo mantenimiento permanece ACTIVO para evitar publicar un estado parcial." >&2
        echo "Corrige el problema y ejecuta: php $SIGIMO_ROOT/bin/maintenance.php off" >&2
    fi
    exit "$status"
}
trap restore_failure_notice ERR

gzip -dc "$BACKUP_DIR/database.sql.gz" | mysql \
    --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE"

if [[ -r "$BACKUP_DIR/evidences-local.tar.gz" ]]; then
    mkdir -p "$SIGIMO_ROOT/storage"
    tar -C "$SIGIMO_ROOT/storage" -xzf "$BACKUP_DIR/evidences-local.tar.gz"
fi

php "$SIGIMO_ROOT/bin/maintenance.php" off
maintenance_active=false
trap - ERR

echo "Restauración completada. Ejecuta las verificaciones posteriores al despliegue."
