#!/usr/bin/env bash

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

on_exit() {
    local status=$?

    if [ "$status" -ne 0 ]; then
        echo
        echo "Deployment failed (exit code $status). The site has been left in maintenance mode."
        echo "Fix the error, then bring the site back with:"
        echo "  php artisan up"
        echo "Or rerun ./scripts/deploy.sh once the error is fixed."
    fi
}

echo "Deploying ClassFlow from $APP_DIR"
php artisan down
trap on_exit EXIT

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

# Queue workers are not used yet. When queued jobs are added and Supervisor
# manages classflow-worker (see docs/deployment/vps.md), restart the workers
# so they load the new code.
if [ -f /etc/supervisor/conf.d/classflow.conf ]; then
    php artisan queue:restart
fi

php artisan up

echo "Deployment complete"
