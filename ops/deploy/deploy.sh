#!/usr/bin/env bash
set -euo pipefail
umask 027

: "${DEPLOY_ROOT:=/var/www/sigimo}"
: "${REPOSITORY:?Define REPOSITORY con la URL Git}"
: "${REVISION:=main}"
: "${PHP_BIN:=/usr/bin/php}"
: "${COMPOSER_BIN:=/usr/local/bin/composer}"
: "${KEEP_RELEASES:=5}"

shared="$DEPLOY_ROOT/shared"
releases="$DEPLOY_ROOT/releases"
current="$DEPLOY_ROOT/current"
release_id="$(date -u +%Y%m%dT%H%M%SZ)-$(printf '%s' "$REVISION" | tr '/ ' '--')"
release="$releases/$release_id"
previous_release="$(readlink -f "$current" 2>/dev/null || true)"
switched=false
maintenance_was_active=false

[[ -r "$shared/.env" ]] || { echo "Falta $shared/.env" >&2; exit 1; }
mkdir -p "$releases" "$shared/storage"

for directory in logs cache temp exports mail remote; do
    mkdir -p "$shared/storage/$directory"
    touch "$shared/storage/$directory/.gitkeep"
done

rollback_on_error() {
    status=$?
    trap - ERR

    if [[ "$switched" == "true" ]]; then
        if [[ -n "$previous_release" && -d "$previous_release" ]]; then
            echo "La verificación falló; restaurando la release anterior: $previous_release" >&2
            ln -sfn "$previous_release" "$DEPLOY_ROOT/current.rollback"
            mv -Tf "$DEPLOY_ROOT/current.rollback" "$current"
        else
            echo "La primera publicación falló; retirando el enlace current." >&2
            rm -f -- "$current"
        fi

        if command -v systemctl >/dev/null 2>&1; then
            systemctl reload apache2 || true
        fi
    fi

    active="$(readlink -f "$current" 2>/dev/null || true)"
    if [[ -d "$release" && "$active" != "$release" ]]; then
        rm -rf -- "$release"
    fi

    exit "$status"
}
trap rollback_on_error ERR

git clone --filter=blob:none --no-checkout "$REPOSITORY" "$release"
git -C "$release" fetch --depth=1 origin "$REVISION"
git -C "$release" checkout --detach FETCH_HEAD
rm -rf "$release/.git"

ln -s "$shared/.env" "$release/.env"
rm -rf "$release/storage"
ln -s "$shared/storage" "$release/storage"

cd "$release"
"$COMPOSER_BIN" validate --strict --no-check-publish
"$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
"$PHP_BIN" bin/lint-php.php
"$PHP_BIN" bin/lint-js.php --required
"$PHP_BIN" bin/security-audit.php
"$PHP_BIN" bin/deployment-test.php
"$PHP_BIN" bin/check-production.php --env="$shared/.env" --db --storage
if "$PHP_BIN" bin/maintenance.php status | grep -q 'ACTIVO'; then
    maintenance_was_active=true
fi

# Las migraciones de base de datos se ejecutan manualmente después del respaldo
# y antes de este script, siguiendo el runbook de la versión. El despliegue no
# aplica SQL de manera implícita para evitar cambios destructivos no revisados.
ln -sfn "$release" "$DEPLOY_ROOT/current.next"
mv -Tf "$DEPLOY_ROOT/current.next" "$current"
switched=true

if command -v systemctl >/dev/null 2>&1; then
    systemctl reload apache2
fi

# Para comprobar la aplicación real, el mantenimiento existente se retira solo
# después del cambio atómico. Si el post-check falla, el trap restaura la release
# anterior, que era la versión pública conocida antes de iniciar el despliegue.
if [[ "$maintenance_was_active" == "true" ]]; then
    "$PHP_BIN" "$current/bin/maintenance.php" off
fi

app_url="$(awk -F= '$1=="APP_URL" {sub(/^[^=]*=/, ""); gsub(/^\"|\"$/, ""); print; exit}' "$shared/.env")"
"$PHP_BIN" "$current/bin/post-deploy-check.php" --url="$app_url"

switched=false
trap - ERR

find "$releases" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' \
    | sort -nr \
    | awk -v keep="$KEEP_RELEASES" 'NR > keep {sub(/^[^ ]+ /, ""); print}' \
    | xargs -r rm -rf --

echo "Despliegue activo: $release_id"
