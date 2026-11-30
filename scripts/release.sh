#!/usr/bin/env bash
# Builds the release zip for cPanel (B20, DEC-122): `npm run release` (or `bash scripts/release.sh 1.0.0`).
#
# Result: build/masaki-green-realty-v<version>.zip (+ .sha256) containing
#   masaki-app.zip           the app: code, vendor (no dev tools), built website, database/sql, .env.example
#   sql/                     schema.sql, seed.sql and the one-time data files (real listings, content, Insights drafts)
#   uploads/properties, uploads/team   photos for the one-time data files
#   RELEASE_NOTES.md
# Never included: .env, keys, passwords, logs, tests, test data, development tools (checked at the end).
#
# Needs: PHP 8.3+, Composer, Node 22, zip, and a throw-away MariaDB database for the one-time data
# exports (settings from backend/.env or the environment; database name in $RELEASE_DB, default mgr_release).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSION="${1:-$(cat "$ROOT/VERSION")}"
NAME="masaki-green-realty-v${VERSION}"
BUILD="$ROOT/build"
STAGE="$BUILD/$NAME"
APP="$BUILD/app/masaki-app"
export DB_DATABASE="${RELEASE_DB:-mgr_release}"

echo "== Building $NAME"
rm -rf "$BUILD"
mkdir -p "$STAGE/sql" "$STAGE/uploads" "$APP"

echo "== 1. Website: build and pre-render"
(cd "$ROOT" && npm run build:release)

echo "== 2. App files (tracked files plus the built website; no tests or test data)"
cd "$ROOT"
git ls-files -z backend | while IFS= read -r -d '' f; do
  rel="${f#backend/}"
  case "$rel" in
    tests/*|phpunit.xml|database/seeders/EndToEndSeeder.php|.gitignore|*/.gitignore|.editorconfig|.gitattributes|README.md) continue ;;
  esac
  mkdir -p "$APP/$(dirname "$rel")" && cp -p "$f" "$APP/$rel"
done
# storage folders must exist (empty) on the server
for d in storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do mkdir -p "$APP/$d"; done
# the built website: page shell and pre-rendered pages, assets and icons copied in by build:release
cp -R backend/resources/spa "$APP/resources/spa"
(cd backend/public && find . -type f ! -path './uploads/*' -print0) | while IFS= read -r -d '' f; do
  mkdir -p "$APP/public/$(dirname "$f")" && cp -p "backend/public/$f" "$APP/public/$f"
done
mkdir -p "$APP/public/uploads" && cp -p backend/public/uploads/.htaccess "$APP/public/uploads/.htaccess"

echo "== 3. Packages without development tools"
(cd "$APP" && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist --no-scripts \
  && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction 2>&1 | tail -1)

echo "== 4. One-time data files, exported from a throw-away database ($DB_DATABASE)"
(cd "$ROOT/backend" \
  && php artisan migrate:fresh --force --seed -q \
  && php artisan listings:import-real --export="$BUILD/data" \
  && php artisan content:import-current --export="$BUILD/data" \
  && php artisan insights:import-drafts --export="$BUILD/data" >/dev/null)
cp "$ROOT/backend/database/sql/schema.sql" "$ROOT/backend/database/sql/seed.sql" "$BUILD/data/"*.sql "$STAGE/sql/"
cp "$ROOT/backend/database/sql/"upgrade-*.sql "$STAGE/sql/" # updates of an existing site (B21: from 1.1.0)
cp -R "$BUILD/data/uploads/." "$STAGE/uploads/"

echo "== 5. Release notes"
sed "s/{{VERSION}}/$VERSION/g; s/{{DATE}}/$(date +%Y-%m-%d)/g; s/{{COMMIT}}/$(git rev-parse --short HEAD)/g" "$ROOT/scripts/release-notes.template.md" > "$STAGE/RELEASE_NOTES.md"

echo "== 6. Safety check: nothing secret or development-only"
problems=()
# (vendor is skipped: some packages ship test fixtures with these names)
[ -n "$(find "$APP" -path "$APP/vendor" -prune -o -name '.env*' ! -name '.env.example' -print)" ] && problems+=(".env file")
grep -RIl --exclude-dir=vendor -E '^APP_KEY=base64:' "$APP" "$STAGE" >/dev/null 2>&1 && problems+=("an APP_KEY value")
grep -RIq -E '^(DB|MAIL)_PASSWORD=.+' "$APP/.env.example" && problems+=("a password in .env.example")
[ -d "$APP/tests" ] && problems+=("tests folder")
[ -e "$APP/database/seeders/EndToEndSeeder.php" ] && problems+=("browser-test data")
for dev in phpunit/phpunit mockery/mockery fakerphp/faker laravel/pint laravel/pail nunomaduro/collision; do
  [ -d "$APP/vendor/$dev" ] && problems+=("development package $dev")
done
[ -n "$(find "$APP" -path "$APP/vendor" -prune -o -name '*.log' -type f -print)" ] && problems+=("log files")
[ -n "$(find "$APP/public/uploads" -type f ! -name .htaccess)" ] && problems+=("local uploads")
grep -RIl --exclude-dir=vendor -E 'example\.test|local-test-pass' "$APP" "$STAGE/sql" >/dev/null 2>&1 && problems+=("test accounts")
[ -f "$APP/resources/spa/index.html" ] || problems+=("missing built website")
[ -f "$APP/vendor/autoload.php" ] || problems+=("missing vendor")
if [ ${#problems[@]} -gt 0 ]; then printf 'Release stopped. Found: %s\n' "${problems[@]}"; exit 1; fi
echo "Safety check passed."

echo "== 7. Zip"
(cd "$BUILD/app" && zip -qr -X "$STAGE/masaki-app.zip" masaki-app -x '*/.git/*' '*/.github/*')
(cd "$BUILD" && zip -qr -X "$NAME.zip" "$NAME" && sha256sum "$NAME.zip" > "$NAME.zip.sha256")
ls -lh "$BUILD/$NAME.zip"
cat "$BUILD/$NAME.zip.sha256"
