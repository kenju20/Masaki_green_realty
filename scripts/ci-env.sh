#!/usr/bin/env bash
# Makes backend/.env for the automatic checks (B19): the example file with live-site values
# swapped for test ones. Never used on the server.
set -euo pipefail
cd "$(dirname "$0")/../backend"
sed -e 's/^APP_ENV=.*/APP_ENV=local/' \
    -e 's/^APP_DEBUG=.*/APP_DEBUG=false/' \
    -e 's|^APP_URL=.*|APP_URL=http://127.0.0.1:8095|' \
    -e 's/^SESSION_SECURE_COOKIE=.*/SESSION_SECURE_COOKIE=false/' \
    -e 's|^UPLOADS_PATH=.*|UPLOADS_PATH=|' \
    -e 's/^MAIL_MAILER=.*/MAIL_MAILER=log/' \
    -e 's/^SANCTUM_STATEFUL_DOMAINS=.*/SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8095,localhost/' \
    .env.example > .env
php artisan key:generate --force
