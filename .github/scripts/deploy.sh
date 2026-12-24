#!/usr/bin/env bash
#
# Runs ON the Hostinger server (piped over SSH by .github/workflows/deploy.yml).
# Updates the live checkout to the given commit of main and rebuilds caches.
#
# Usage: bash -s -- <commit-sha> < deploy.sh

set -euo pipefail

TARGET_SHA="${1:?commit sha required}"
APP_DIR="${APP_DIR:-$HOME/domains/jobsrightaway.com/public_html/release}"
PHP="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
COMPOSER_PHAR="$HOME/bin/composer.phar"

cd "$APP_DIR"
echo "==> Deploying $TARGET_SHA into $APP_DIR"
"$PHP" -v | head -n 1

# Composer: use a private phar run with PHP 8.3, so the server's default PHP (8.2) never runs it.
if [ ! -f "$COMPOSER_PHAR" ]; then
    echo "==> Installing composer.phar into ~/bin"
    mkdir -p "$HOME/bin"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    "$PHP" /tmp/composer-setup.php --quiet --install-dir="$HOME/bin" --filename=composer.phar
    rm -f /tmp/composer-setup.php
fi

# Refuse to deploy over files edited on the server, instead of silently overwriting them.
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo "!! The server checkout has local changes to tracked files. Deploy stopped; nothing changed."
    git status --short --untracked-files=no
    exit 1
fi

git fetch --quiet origin main

PREVIOUS_SHA="$(git rev-parse HEAD)"

# Maintenance mode from here on; the trap brings the site back up even if a step fails.
"$PHP" artisan down --retry=15 || true
trap '"$PHP" artisan up || true' EXIT

git merge --ff-only "$TARGET_SHA"

"$PHP" "$COMPOSER_PHAR" install --no-dev --optimize-autoloader --no-interaction --no-progress
"$PHP" artisan migrate --force
"$PHP" artisan optimize
"$PHP" artisan jobs:warm-counts || echo "!! jobs:warm-counts failed (the first visitors wait a little longer)"

"$PHP" artisan up
trap - EXIT

echo "==> Live: $PREVIOUS_SHA -> $(git rev-parse HEAD)"

# Tell search engines what changed. A failure here must not fail the deploy.
"$PHP" artisan seo:indexnow || echo "!! seo:indexnow failed (site is deployed; check later)"
