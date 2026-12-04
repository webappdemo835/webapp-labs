#!/bin/bash
# make-cp-A6.sh — ทำขั้น A6 (deploy Laravel ด้วย user-space) ให้ครบในคำสั่งเดียว: ใช้เตรียมก่อนคาบ (ผู้สอน/IT) หรือกู้เมื่อตามไม่ทัน
# ใช้: LAB18_DIR=~/lab18 PSQL_ADMIN='<คำสั่งที่อ่าน SQL จาก stdin ในฐาน postgres ด้วยสิทธิ์ผู้ดูแล>' DB_NAME=lab18_x DB_USER=lab18_x_app ./make-cp-A6.sh
#   ถ้าฐาน/role เตรียมแล้ว: SKIP_DB=1 DB_NAME=.. DB_USER=.. DB_PASSWORD=.. ./make-cp-A6.sh
# ผลที่ได้ = checkpoint cp-A6: $LAB/taskboard พร้อม vendor, .env production (0600), ฐานมีตาราง + ข้อมูลเริ่มต้น, รหัสสาธิตสุ่มใน $LAB/run/demo_password.txt (0600)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; LAB="${LAB18_DIR:-$HOME/lab18}"; ST="${STARTER:-$HERE/../../lab18-starter}"
APP="$LAB/taskboard"; : "${DB_NAME:?}" "${DB_USER:?}"
rnd(){ openssl rand -hex 12; }
[ -f "$ST/app-release.tar.gz" ] || { echo "ไม่พบ $ST/app-release.tar.gz (ตั้ง STARTER=โฟลเดอร์ lab18-starter)"; exit 1; }
(cd "$ST" && sha256sum -c SHA256SUMS --ignore-missing) >/dev/null || { echo "sha256 ของ app-release ไม่ตรง"; exit 1; }
DBPW="${DB_PASSWORD:-$(rnd)}"
if [ "${SKIP_DB:-0}" != 1 ]; then
  : "${PSQL_ADMIN:?ตั้ง PSQL_ADMIN หรือใช้ SKIP_DB=1}"
  echo "== ฐานข้อมูลแยกต่อรอบ + role ที่ไม่ใช่ superuser ($DB_NAME / $DB_USER)"
  cat <<SQL | eval "$PSQL_ADMIN" >/dev/null
SELECT format('CREATE ROLE %I LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD %L', '$DB_USER', '$DBPW') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '$DB_USER') \gexec
ALTER ROLE "$DB_USER" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD '$DBPW';
SELECT format('CREATE DATABASE %I OWNER %I', '$DB_NAME', '$DB_USER') WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = '$DB_NAME') \gexec
REVOKE ALL ON DATABASE "$DB_NAME" FROM PUBLIC;
SQL
fi
echo "== แตก app-release.tar.gz -> $APP"; mkdir -p "$APP" "$LAB/run"; [ -f "$APP/artisan" ] || tar xzf "$ST/app-release.tar.gz" -C "$APP"
cd "$APP"; mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
echo "== composer check-platform-reqs --no-dev"; composer check-platform-reqs --no-dev 2>&1 | tail -6
echo "== composer install --no-dev --optimize-autoloader"; composer install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -3
DEMO="$( [ -s "$LAB/run/demo_password.txt" ] && cat "$LAB/run/demo_password.txt" || rnd )"; ( umask 077; echo "$DEMO" > "$LAB/run/demo_password.txt" )
if [ ! -f .env ]; then ( umask 077; { grep -vE '^\s*#|^\s*$' "$ST/.env.production.example" | sed -e 's/[[:space:]]*#.*$//' \
  -e "s#^DB_DATABASE=.*#DB_DATABASE=$DB_NAME#" -e "s#^DB_USERNAME=.*#DB_USERNAME=$DB_USER#" -e "s#^DB_PASSWORD=.*#DB_PASSWORD=$DBPW#" \
  -e "s#^DB_HOST=.*#DB_HOST=${DB_HOST:-127.0.0.1}#" -e "s#^DEMO_PASSWORD=.*#DEMO_PASSWORD=$DEMO#" \
  -e "s#^APP_URL=.*#APP_URL=http://127.0.0.1:${NGINX_HTTP_PORT:-8080}#" -e "s#^SANCTUM_STATEFUL_DOMAINS=.*#SANCTUM_STATEFUL_DOMAINS=127.0.0.1:${NGINX_HTTP_PORT:-8080}#"; } > .env ); fi
chmod 600 .env; rm -f bootstrap/cache/*.php
echo "== key:generate / migrate --force / BootstrapSeeder (DEMO_PASSWORD สุ่ม)"
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction | tail -1
php artisan migrate --force --no-interaction | tail -3
DEMO_PASSWORD="$DEMO" php artisan db:seed --class=BootstrapSeeder --force --no-interaction | tail -2
php artisan optimize | tail -2
chmod -R u+rwX,g+rX,o-rwx storage bootstrap/cache
echo "cp-A6: เสร็จ — $APP (รหัสสาธิตอยู่ใน $LAB/run/demo_password.txt)"
