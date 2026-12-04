#!/bin/bash
# apply-cp-A10.sh — วาง checkpoint cp-A10 (หน้าบ้าน + API origin เดียว ที่ HTTP) แล้วรีโหลด: LAB18_DIR=~/lab18 ./apply-cp-A10.sh
# ทำ: nginx.conf ← a10.conf (เฉลย), ตั้ง .env ตามตารางค่า คอลัมน์ A, ลำดับ optimize:clear → optimize → reload php-fpm → nginx
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; LAB="${LAB18_DIR:-$HOME/lab18}"; APP="$LAB/taskboard"; PORT="${NGINX_HTTP_PORT:-8080}"
ETC="${NGINX_ETC:-/etc/nginx}"
r(){ sed -e "s#@LAB@#$LAB#g" -e "s#@APP@#$APP#g" -e "s#@NGINX_ETC@#$ETC#g" -e "s#@HTTP_PORT@#$PORT#g" -e "s#@TLS_PORT@#${NGINX_TLS_PORT:-8443}#g" -e "s#@REDIRECT_PORT@#${NGINX_REDIRECT_PORT:-8081}#g" -e "s#@HSTS_PORT@#${NGINX_HSTS_PORT:-8444}#g" -e "s#@UPSTREAM_PORT@#${UPSTREAM_PORT:-3000}#g" "$1" > "$2"; }
r "$HERE/nginx/a10.conf" "$LAB/nginx/nginx.conf"; r "$HERE/nginx/routes.inc" "$LAB/nginx/routes.inc"; r "$HERE/nginx/laravel.inc" "$LAB/nginx/laravel.inc"
setenv(){ if grep -q "^$1=" "$APP/.env"; then sed -i "s#^$1=.*#$1=$2#" "$APP/.env"; else echo "$1=$2" >> "$APP/.env"; fi; }
setenv APP_URL "http://127.0.0.1:$PORT"; setenv SANCTUM_STATEFUL_DOMAINS "127.0.0.1:$PORT"; setenv SESSION_SECURE_COOKIE false; setenv SESSION_DOMAIN null; setenv TRUSTED_PROXIES 127.0.0.1
(cd "$APP" && php artisan optimize:clear >/dev/null && php artisan optimize >/dev/null)
[ -f "$LAB/run/php-fpm.pid" ] && kill -USR2 "$(cat "$LAB/run/php-fpm.pid")" || "$LAB/run-fpm.sh" start
N="nginx -p $LAB -c $LAB/nginx/nginx.conf -e $LAB/logs/error.log"; $N -t
if [ -f "$LAB/run/nginx.pid" ] && kill -0 "$(cat "$LAB/run/nginx.pid")" 2>/dev/null; then $N -s reload; else $N; fi
sleep 1; echo "cp-A10: ใช้งานที่ http://127.0.0.1:$PORT (APP_URL/SANCTUM_STATEFUL_DOMAINS ตามคอลัมน์ A)"
