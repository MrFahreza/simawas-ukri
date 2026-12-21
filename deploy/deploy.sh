#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/simawas-ukri}"
BRANCH="${1:?Gunakan: deploy.sh <staging|main>}"

cd "$APP_DIR"
php artisan down --retry=30
git fetch origin
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
