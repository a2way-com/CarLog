#!/usr/bin/env bash
# Sync vendor from the image, prepare the SQLite database in DATA_ROOT, apply
# migrations, then serve the Laravel app through PHP's built-in web server.
set -euo pipefail

VENDOR_DIR=/app/vendor
IMAGE_VENDOR=/opt/carlog-vendor
DATA_DIR="${CARLOG_DATA:-/data}"
DB_FILE="${DB_DATABASE:-${DATA_DIR}/carlog.sqlite}"

# The whole Laravel source is bind-mounted at /app in Compose, which hides the
# image's vendor directory. Seed or refresh it from the image copy whenever the
# image was built with a different composer.lock.
if [ -d "$IMAGE_VENDOR" ]; then
    image_vendor_id="$(cat "$IMAGE_VENDOR/.vendor-id" 2>/dev/null || true)"
    current_vendor_id="$(cat "$VENDOR_DIR/.vendor-id" 2>/dev/null || true)"
    if [ ! -f "$VENDOR_DIR/autoload.php" ] || [ "$image_vendor_id" != "$current_vendor_id" ]; then
        rm -rf "$VENDOR_DIR"
        mkdir -p "$VENDOR_DIR"
        cp -a "$IMAGE_VENDOR"/. "$VENDOR_DIR"/
    fi
fi

# The live-mounted bootstrap/cache is shared with local development, where the
# cache may have been built against dev dependencies. Clear the generated
# manifests so Laravel rebuilds them from this image's production vendor.
rm -f bootstrap/cache/*.php

mkdir -p "$DATA_DIR" "$(dirname "$DB_FILE")"
touch "$DB_FILE"

php artisan migrate --force --no-interaction

exec php artisan serve --host=0.0.0.0 --port="${CARLOG_PORT:-8080}" --no-reload
