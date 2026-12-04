#!/bin/bash
# verify-cp-A10.sh — ตรวจ cp-A10 ด้วยคำขอ HTTP จริง: LAB18_DIR=~/lab18 ./verify-cp-A10.sh   (ต้อง python3 + requests)
LAB="${LAB18_DIR:-$HOME/lab18}"; B="http://127.0.0.1:${NGINX_HTTP_PORT:-8080}"; F=0
ok(){ echo "PASS  $*"; }; no(){ echo "FAIL  $*"; F=$((F+1)); }
c(){ curl -s -o /dev/null -m 10 -w '%{http_code}' "$@"; }
[ "$(c $B/up)" = 200 ] && ok "/up = 200" || no "/up"
[ "$(c -H 'Accept: application/json' $B/api/v1/tasks)" = 401 ] && ok "/api/v1/tasks ไม่ล็อกอิน = 401" || no "/api/v1/tasks ไม่ใช่ 401"
for p in /.env /.git/config /api-docs /storage/logs/laravel.log /index.php /assets/.hidden; do [ "$(c $B$p)" = 404 ] && ok "$p = 404" || no "$p ไม่ใช่ 404"; done
[ "$(c $B/login)" = 200 ] && ok "/login (เส้นทางฝั่ง React) = 200 index.html" || no "/login"
[ "$(c -X POST $B/login)" = 405 ] && ok "POST /login ที่ nginx = 405 (ไม่เข้า Laravel)" || no "POST /login"
if python3 -c 'import requests' 2>/dev/null; then PWFILE="$LAB/run/demo_password.txt" python3 "${CRUD_FLOW:-$(dirname "${BASH_SOURCE[0]}")/../../lab18-starter/docker/tools/crud_flow.py}" "$B" cpA10 - 2>&1 | grep -E 'auth/login with token|auth/me after logout' | tee "$LAB/run/cpA10_flow.txt"; grep -q 'with token *200' "$LAB/run/cpA10_flow.txt" && ok "ล็อกอินที่ origin เดียวสำเร็จ" || no "ล็อกอินไม่สำเร็จ"; fi
echo "VERIFY cp-A10: FAIL=$F"; [ $F = 0 ]
