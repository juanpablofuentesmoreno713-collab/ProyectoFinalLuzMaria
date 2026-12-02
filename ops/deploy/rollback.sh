#!/usr/bin/env bash
set -euo pipefail
umask 027

: "${DEPLOY_ROOT:=/var/www/sigimo}"
: "${PHP_BIN:=/usr/bin/php}"
TARGET_RELEASE="${1:-}"
[[ -n "$TARGET_RELEASE" ]] || { echo "Uso: $0 ID_DE_RELEASE" >&2; exit 2; }

target="$DEPLOY_ROOT/releases/$TARGET_RELEASE"
current="$DEPLOY_ROOT/current"
previous="$(readlink -f "$current" 2>/dev/null || true)"
[[ -d "$target" ]] || { echo "No existe: $target" >&2; exit 1; }
[[ -r "$target/public/index.php" ]] || { echo "La release no parece válida" >&2; exit 1; }

restore_previous() {
    status=$?
    trap - ERR
    if [[ -n "$previous" && -d "$previous" ]]; then
        echo "La verificación del rollback falló; restaurando: $previous" >&2
        ln -sfn "$previous" "$DEPLOY_ROOT/current.rollback-failed"
        mv -Tf "$DEPLOY_ROOT/current.rollback-failed" "$current"
        if command -v systemctl >/dev/null 2>&1; then
            systemctl reload apache2 || true
        fi
    fi
    exit "$status"
}
trap restore_previous ERR

ln -sfn "$target" "$DEPLOY_ROOT/current.next"
mv -Tf "$DEPLOY_ROOT/current.next" "$current"

if command -v systemctl >/dev/null 2>&1; then
    systemctl reload apache2
fi

"$PHP_BIN" "$current/bin/post-deploy-check.php"
trap - ERR

echo "Rollback aplicado a: $TARGET_RELEASE"
