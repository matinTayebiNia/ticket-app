#!/usr/bin/env bash
set -e

# Shared bootstrap for every PHP-based container (web, queue, scheduler, migrate).
# Cheap and idempotent — safe to run on every container start. bootstrap/cache is
# NOT on a shared volume (each container gets its own image-local copy), so
# re-caching per container start never races with another container.

[ -L public/storage ] || php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
