#!/usr/bin/env bash
# Installs a release zip the way DEPLOYMENT.md §2 does on cPanel, then checks it (B20, DEC-122).
#   bash scripts/release-install-test.sh build/masaki-green-realty-v1.0.0.zip
# Uses only what is in the zip: the app outside public_html, index.php paths changed, the
# database built from the zip's .sql files, live settings (APP_ENV=production, debug off,
# database queue, no cron). Needs PHP, curl, unzip and a throw-away MariaDB database
# ($INSTALL_DB, default mgr_install; connection from DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD).
set -euo pipefail

ZIP="$(cd "$(dirname "$1")" && pwd)/$(basename "$1")"
PORT="${INSTALL_PORT:-8099}"
DB="${INSTALL_DB:-mgr_install}"
T="$(mktemp -d)"
HOME_DIR="$T/home"
APP="$HOME_DIR/masaki-app"
WEB="$HOME_DIR/public_html"
B="http://127.0.0.1:$PORT"
MYSQL=(mysql -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "${DB_USERNAME:-root}")
[ -n "${DB_PASSWORD:-}" ] && MYSQL+=("-p${DB_PASSWORD}")
fails=0
check() { if eval "$2"; then echo "PASS | $1"; else echo "FAIL | $1"; fails=$((fails + 1)); fi; }
cleanup() { [ -n "${SERVER:-}" ] && kill "$SERVER" 2>/dev/null || true; [ -n "${KEEP:-}" ] && echo "Kept: $T" || rm -rf "$T"; }
trap cleanup EXIT

echo "== Unpack (§2.2)"
mkdir -p "$HOME_DIR" && cd "$T" && unzip -q "$ZIP"
REL="$(ls -d "$T"/masaki-green-realty-v*)"
(cd "$HOME_DIR" && unzip -q "$REL/masaki-app.zip")
mkdir -p "$WEB" && cp -a "$APP/public/." "$WEB/"
sed -i "s#__DIR__.'/../storage/framework/maintenance.php'#__DIR__.'/../masaki-app/storage/framework/maintenance.php'#; s#__DIR__.'/../vendor/autoload.php'#__DIR__.'/../masaki-app/vendor/autoload.php'#; s#__DIR__.'/../bootstrap/app.php'#__DIR__.'/../masaki-app/bootstrap/app.php'#" "$WEB/index.php"
check "index.php points at masaki-app (3 paths)" '[ "$(grep -c "masaki-app" "$WEB/index.php")" = 3 ]'

echo "== Database from the zip's .sql files (§2.5)"
"${MYSQL[@]}" -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
for f in schema seed real-listings insights-drafts content; do "${MYSQL[@]}" "$DB" < "$REL/sql/$f.sql"; done
q() { "${MYSQL[@]}" -N "$DB" -e "$1"; }
check "34 tables" '[ "$(q "select count(*) from information_schema.tables where table_schema=database()")" = 34 ]'
check "one user: the Super admin, no password" '[ "$(q "select concat(count(*),max(role),sum(password is null)) from users")" = "1super_admin1" ]'
check "8 published listings, 28 FAQ questions, 6 draft articles" '[ "$(q "select concat((select count(*) from properties where publication=\"published\"),\"/\",(select count(*) from faqs),\"/\",(select count(*) from blog_posts where status=\"draft\"))")" = "8/28/6" ]'
cp -a "$REL/uploads/." "$WEB/uploads/"
check "uploads rule file kept" '[ -f "$WEB/uploads/.htaccess" ]'

echo "== Settings file (§2.6), live values except https"
KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
sed -e "s|^APP_KEY=.*|APP_KEY=$KEY|" -e "s|^APP_URL=.*|APP_URL=$B|" -e "s|^DB_HOST=.*|DB_HOST=${DB_HOST:-127.0.0.1}|" -e "s|^DB_PORT=.*|DB_PORT=${DB_PORT:-3306}|" \
    -e "s|^DB_DATABASE=.*|DB_DATABASE=$DB|" -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USERNAME:-root}|" -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASSWORD:-}|" \
    -e "s|^UPLOADS_PATH=.*|UPLOADS_PATH=$WEB/uploads|" -e "s|^MAIL_MAILER=.*|MAIL_MAILER=log|" \
    -e "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=false|" -e "s|^SANCTUM_STATEFUL_DOMAINS=.*|SANCTUM_STATEFUL_DOMAINS=127.0.0.1:$PORT|" \
    "$APP/.env.example" > "$APP/.env"
check ".env has APP_ENV=production and APP_DEBUG=false" 'grep -q "^APP_ENV=production" "$APP/.env" && grep -q "^APP_DEBUG=false" "$APP/.env"'

echo "== Start the site from public_html"
(cd "$WEB" && exec php -S "127.0.0.1:$PORT" -t . "$APP/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" >"$T/server.log" 2>&1) &
SERVER=$!
for _ in $(seq 1 30); do curl -sf "$B/up" >/dev/null && break; sleep 0.5; done

echo "== Checks (DEPLOYMENT §2.9)"
code() { curl -s -o /dev/null -w '%{http_code}' "$B$1"; }
get() { curl -s "$@" > "$T/body"; cat "$T/body"; }   # whole answer first, so early-stopping checks can't break the pipe
for p in / /properties /property/furnished-5-bedroom-house-with-pool-madale-mgr-0001 /insights /contact /faq /privacy /terms /cookies /about /services /become-an-agent /admin/login /agent/login; do
  check "page $p" '[ "$(code "$p")" = 200 ]'
done
check "unknown page answers 404" '[ "$(code /property/no-such-listing)" = 404 ]'
check "property page source has its title, price and structured data" 'get "$B/property/furnished-5-bedroom-house-with-pool-madale-mgr-0001" >/dev/null; grep -q "application/ld+json" "$T/body" && grep -q "USD 2,000" "$T/body" && grep -q "<title>Furnished 5-Bedroom House" "$T/body"'
check "API lists the 8 listings" 'get "$B/api/properties" >/dev/null; grep -q "\"total\":8" "$T/body"'
check "a listing photo is served" '[ "$(code /uploads/properties/mgr-0001/mgr-0001-1-800.webp)" = 200 ]'
check "PDF brochure" 'get "$B/property/furnished-5-bedroom-house-with-pool-madale-mgr-0001/brochure.pdf" >/dev/null; [ "$(head -c 5 "$T/body")" = "%PDF-" ]'
check "robots.txt allows search engines and names the sitemap" 'get "$B/robots.txt" >/dev/null; grep -q "^Sitemap: " "$T/body" && ! grep -qx "Disallow: /" "$T/body"'
check "sitemap lists listings" 'get "$B/sitemap.xml" >/dev/null; grep -q "/property/" "$T/body"'
check "content security policy on pages" 'get -I "$B/" >/dev/null; grep -qi "^content-security-policy:" "$T/body"'
check "API errors show no code details" '[ "$(curl -s "$B/api/nope")" = "{\"message\":\"This address doesn'"'"'t exist.\"}" ]'

echo "== Super admin sign-in (password set the way the one-time hash route does, §2.9)"
HASH="$(php -r 'echo password_hash("Install-test-pass-1", PASSWORD_BCRYPT);')"
q "update users set password='$HASH' where email='admin@masakigreenrealty.co.tz'"
J="$T/cookies"
TOKEN="$(curl -s -c "$J" "$B/admin/login" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')"
LOC="$(curl -s -b "$J" -c "$J" -o /dev/null -w '%{redirect_url}' -X POST "$B/admin/login" --data-urlencode "_token=$TOKEN" --data-urlencode "email=admin@masakigreenrealty.co.tz" --data-urlencode "password=Install-test-pass-1")"
check "Super admin signs in" '[ "$LOC" = "$B/admin" ]'
check "admin home shows Site health" 'get -b "$J" "$B/admin" >/dev/null; grep -q "Site health" "$T/body"'
check "no PHP errors in the log" '! grep -qiE "PHP (Fatal|Warning|Parse)|Stack trace" "$T/server.log" && ! grep -rqs "production.ERROR" "$APP/storage/logs/"'

"${MYSQL[@]}" -e "DROP DATABASE IF EXISTS \`$DB\`"
echo "== $(php -r 'echo PHP_VERSION;'): $fails failed"
[ "$fails" = 0 ]
