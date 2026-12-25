#!/bin/sh
set -e

php artisan optimize

exec frankenphp run --config /app/server/Caddyfile --adapter caddyfile
