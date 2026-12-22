#!/usr/bin/env bash

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

echo "Deploying ClassFlow from $APP_DIR"

git pull --ff-only

composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

npm ci
npm run build

php artisan storage:link --force
php artisan migrate --force
php artisan optimize

echo "Deployment complete"
