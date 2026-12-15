#!/bin/sh
# Local development only (compose.yaml).
#
# vendor/ lives in a Docker volume instead of the shared project folder:
# reading its ~14,000 PHP files across Docker Desktop's file sharing made
# every request take seconds. The volume starts empty, so install the
# dependencies here, and again whenever composer.lock changes.
set -e

hash=$(md5sum composer.lock | cut -d' ' -f1)
if [ ! -f vendor/autoload.php ] || [ "$(cat vendor/.composer-lock-hash 2>/dev/null)" != "$hash" ]; then
    echo "Installing PHP dependencies into the vendor volume..."
    composer install --no-interaction --prefer-dist
    echo "$hash" > vendor/.composer-lock-hash
fi

exec "$@"
