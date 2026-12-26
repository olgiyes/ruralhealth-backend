#!/usr/bin/env bash
set -e

php artisan config:clear || true
php artisan config:cache || true
php artisan migrate --force

exec apache2-foreground
