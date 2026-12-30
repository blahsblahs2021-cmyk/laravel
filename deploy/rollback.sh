#!/usr/bin/env bash
# deploy/rollback.sh <release-id>
set -Eeuo pipefail

APP=${APP:-/var/www/blog}
RELEASE_ID=${1:?usage: rollback.sh <release-id>}
TARGET="$APP/releases/$RELEASE_ID"

[ -d "$TARGET" ] || { echo "✗ No such release: $TARGET"; exit 1; }

ln -sfn "$TARGET" "$APP/current.tmp"
mv -Tf "$APP/current.tmp" "$APP/current"
sudo service php8.3-fpm reload
cd "$APP/current"
php artisan queue:restart

echo "✓ Now serving $RELEASE_ID"
