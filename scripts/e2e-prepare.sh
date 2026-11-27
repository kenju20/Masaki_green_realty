#!/usr/bin/env bash
# Fills a throw-away database for the automated browser tests (B19, DEC-121).
# Uses the database settings from backend/.env (or the environment), with DB_DATABASE=$E2E_DB.
# Never point this at the live database: it starts by emptying the database.
set -euo pipefail
cd "$(dirname "$0")/../backend"
export DB_DATABASE="${E2E_DB:-mgr_e2e}"
if [ "${APP_ENV:-}" = "production" ]; then echo "Refusing to run with APP_ENV=production"; exit 1; fi
php artisan migrate:fresh --force --seed
php artisan listings:import-real
php artisan content:import-current
php artisan insights:import-drafts
php artisan db:seed --class=EndToEndSeeder --force
echo "Browser-test database ${DB_DATABASE} is ready."
