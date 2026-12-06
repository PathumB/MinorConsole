#!/usr/bin/env bash
# Run as the non-root "deploy" user on the server.  Usage: ./deploy.sh [branch]
set -euo pipefail
APP=/var/www/miners
BRANCH=${1:-main}

cd "$APP"
git fetch --prune origin
git checkout "$BRANCH"
git reset --hard "origin/$BRANCH"

composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build

php artisan down --retry=10 || true
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
sudo systemctl reload php8.3-fpm
