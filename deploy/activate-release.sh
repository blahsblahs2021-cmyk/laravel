#!/usr/bin/env bash
# deploy/activate-release.sh <release-id>
set -Eeuo pipefail
umask 002

APP=${APP:-/var/www/blog}
HEALTH_URL=${HEALTH_URL:-https://127.0.0.1/up}
KEEP=5

RELEASE_ID=${1:?usage: activate-release.sh <release-id>}
RELEASE="$APP/releases/$RELEASE_ID"
PREVIOUS=$(readlink -f "$APP/current" 2>/dev/null || true)
SWITCHED=0

[ -d "$RELEASE" ] || { echo "✗ $RELEASE does not exist"; exit 1; }

on_error() {
    echo "✗ Deploy failed."
    if [ "$SWITCHED" = "0" ]; then
        echo "  The live site was not touched. Removing the unfinished release."
        rm -rf "$RELEASE"
    fi
}
trap on_error ERR

switch_to() {
    ln -sfn "$1" "$APP/current.tmp"
    mv -Tf "$APP/current.tmp" "$APP/current"
}

cd "$RELEASE"

echo "→ Linking shared files"
rm -rf storage
ln -s "$APP/shared/storage" storage
ln -sf "$APP/shared/.env" .env
php artisan storage:link --force

echo "→ Caching config, routes, views and events"
php artisan optimize

echo "→ Pre-flight checks"
php artisan app:preflight

echo "→ Migrating the database"
php artisan migrate --force

echo "→ Switching to the new release"
switch_to "$RELEASE"
SWITCHED=1
sudo service php8.3-fpm reload
php artisan queue:restart

echo "→ Health check"
if [ -f "$APP/shared/storage/framework/down" ]; then
    echo "  Maintenance mode is on: skipping."
elif curl --insecure --fail --silent --show-error --max-time 10 \
          --retry 5 --retry-delay 2 --retry-connrefused "$HEALTH_URL" > /dev/null; then
    echo "  OK"
else
    echo "✗ Health check failed."
    if [ -n "$PREVIOUS" ] && [ -d "$PREVIOUS" ]; then
        echo "→ Rolling back to $PREVIOUS"
        switch_to "$PREVIOUS"
        sudo service php8.3-fpm reload
        php artisan queue:restart
    fi
    exit 1
fi

echo "→ Removing old releases (keeping $KEEP)"
CURRENT_REAL=$(readlink -f "$APP/current")
ls -1d "$APP"/releases/*/ | sort -r | tail -n +$((KEEP + 1)) | while read -r old; do
    if [ "$(readlink -f "$old")" != "$CURRENT_REAL" ]; then
        rm -rf "$old"
    fi
done

echo "✓ Release $RELEASE_ID is live"
