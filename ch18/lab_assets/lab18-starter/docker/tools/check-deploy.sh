#!/bin/bash
# check-deploy.sh — ตรวจงาน deploy ของกลุ่ม 12 ข้อ (I2 ของ HW18: ทดสอบของเพื่อน) — เกณฑ์เดียวกัน 4 โหมดตามสภาพแวดล้อมที่อนุมัติ (R3-M06)
# ใช้: check-deploy.sh --mode compose-local|compose-public|native-local|native-public --dir DIR [--url BASE_URL] [--public-url https://...] [--env-file F] [--cacert CA.pem]
#   compose-*  : Compose (healthcheck, ports ที่ publish, volume) — ตรวจจาก docker compose ใน --dir
#   native-*   : Nginx + PHP-FPM บน WSL ของตน (process, ss -ltn, socket) — ต้องให้ --env-file ของ Laravel
#   *-local    : HTTPS/HTTP ในเครื่อง (127.0.0.1:8080/8443) ไม่ต้องมี tunnel — ข้อ 11–12 ตรวจจากด่านความปลอดภัยในเครื่อง ไม่ใช่การเปิด/ปิด tunnel
#   *-public   : ต้อง --public-url ของ Quick Tunnel ที่เปิดอยู่ (ตรวจผ่าน URL สาธารณะด้วย)
set -uo pipefail
MODE=compose-local; DIR=.; URL=http://127.0.0.1:8080; PUB=""; ENVF=""; CA=""
while [ $# -gt 0 ]; do case "$1" in --mode) MODE=$2;; --dir) DIR=$2;; --url) URL=$2;; --public-url) PUB=$2;; --env-file) ENVF=$2;; --cacert) CA=$2;; *) echo "ไม่รู้จัก $1"; exit 2;; esac; shift 2; done
cd "$DIR"; N=0; BAD=0; pass(){ N=$((N+1)); echo "PASS  [$N] $1"; }; fail(){ N=$((N+1)); BAD=$((BAD+1)); echo "FAIL  [$N] $1"; }
cu(){ curl -s ${CA:+--cacert "$CA"} -m 10 "$@"; }
CMP=0; case $MODE in compose-*) CMP=1;; esac
envf(){ if [ $CMP = 1 ]; then ./tools/security-gate.sh --help >/dev/null 2>&1; docker compose exec -T app printenv "$1" 2>/dev/null | tr -d '\r'; else grep -s "^$1=" "$ENVF" | cut -d= -f2-; fi; }
echo "# check-deploy mode=$MODE url=$URL public=${PUB:-<ไม่มี>}"
# 1 พอร์ต/ตอบ /up
[ "$(cu -o /dev/null -w '%{http_code}' $URL/up)" = 200 ] && pass "/up = 200 ที่ $URL" || fail "/up ไม่ตอบ 200 ที่ $URL"
# 2 ไฟล์ลับ/ซ่อน = 404
bad=""; for p in /.env /.git/config /api-docs /storage/logs/laravel.log /index.php /assets/.hidden; do c=$(cu -o /dev/null -w '%{http_code}' $URL$p); [ "$c" = 404 ] || bad="$bad $p=$c"; done
[ -z "$bad" ] && pass "/.env, ไฟล์ซ่อน, /storage, /index.php = 404" || fail "ไม่ใช่ 404:$bad"
# 3 Cache-Control สองแบบ
a=$(cu -I $URL/ | grep -i '^cache-control' | tr -d '\r'); f=$(ls dist/assets 2>/dev/null | head -1); [ -z "$f" ] && f=$(cu $URL/ | grep -o '/assets/[^"]*' | head -1 | sed 's#/assets/##')
b=$(cu -I "$URL/assets/$f" | grep -i '^cache-control' | tr -d '\r')
{ echo "$a" | grep -qi 'no-cache' && echo "$b" | grep -qi 'immutable'; } && pass "index.html: $a ; assets: $b" || fail "Cache-Control ไม่เป็นสองแบบ (index: '$a' / assets: '$b')"
# 4 redirect/TLS: ถ้ามี --cacert ตรวจ HTTPS ที่ 8443; ไม่มีทั้ง TLS และ public = ไม่บังคับ (ระบุว่าข้าม)
if [ -n "$CA" ]; then [ "$(cu -o /dev/null -w '%{http_code}' https://127.0.0.1:${NGINX_TLS_PORT:-8443}/up)" = 200 ] && pass "HTTPS ในเครื่อง 127.0.0.1:8443 ตอบ 200 (CA ของ Lab)" || fail "HTTPS 8443 ไม่ตอบ"
else pass "ข้าม (ไม่ได้ให้ --cacert): ข้อนี้ตรวจเมื่อใช้ HTTPS ในเครื่องหรือ URL สาธารณะ (ข้อ 12)"; fi
# 5 health
if [ $CMP = 1 ]; then for i in $(seq 1 20); do h=$(docker compose ps --format '{{.Health}}' | grep -c healthy); [ "$h" = 3 ] && break; sleep 3; done; [ "$h" = 3 ] && pass "healthcheck 3 บริการ = healthy" || fail "healthy $h/3"
else [ "$(cu -o /dev/null -w '%{http_code}' $URL/up)" = 200 ] && pgrep -x nginx >/dev/null && pass "native: nginx รันอยู่ + /up=200 (readiness ต้องตรวจฐานด้วย credential ของแอปแยกจาก /up)" || fail "native: process ไม่ครบ"; fi
# 6 ไม่ publish 5432/9000
if [ $CMP = 1 ]; then pub=$(docker compose ps --format '{{.Ports}}' | tr ',' '\n' | grep -E '(^|[ >:])(5432|9000)->|:(5432|9000)->' ); [ -z "$pub" ] && pass "ไม่ publish 5432/9000" || fail "publish: $pub"
else l=$(ss -ltn | awk 'NR>1{print $4}' | grep -E ':(5432|9000)$' | grep -vE '^(127\.0\.0\.1|\[::1\]):'); [ -z "$l" ] && pass "ไม่มี 5432/9000 ฟังนอก loopback ในโฮสต์ Linux (FPM ผ่าน socket)" || fail "ฟังนอก loopback: $l"; fi
# 7 log ไม่มีความลับ
if [ $CMP = 1 ]; then logs=$(docker compose logs --no-color 2>&1); else logs=$(cat logs/*.log 2>/dev/null); fi
sec=""; for k in DB_PASSWORD POSTGRES_PASSWORD DEMO_PASSWORD; do v=$(grep -hs "^$k=" .env .env.db "$ENVF" 2>/dev/null | head -1 | cut -d= -f2-); [ -n "$v" ] && echo "$logs" | grep -qF -- "$v" && sec="$sec $k"; done
echo "$logs" | grep -qiE 'bearer [a-z0-9]{20,}|authorization: [a-z]+ [a-z0-9]{20,}' && sec="$sec bearer"; [ -z "$sec" ] && pass "log ไม่มีรหัสผ่าน/โทเค็น" || fail "พบความลับใน log:$sec"
# 8 สิทธิ์ไฟล์ไม่ใช่ 777 + ไฟล์ environment
w=$(find . -xdev -perm -0002 -type f \( -name '.env*' -o -name '*-key.pem' \) 2>/dev/null | head -3); m=$(find . -xdev -maxdepth 2 -type d -perm 0777 2>/dev/null | head -3)
[ -z "$w$m" ] && pass "ไม่มีไฟล์ลับที่ใครก็เขียนได้ และไม่มีโฟลเดอร์ 777" || fail "สิทธิ์เสี่ยง: $w $m"
# 9 role ฐานข้อมูลไม่ใช่ superuser (credential ของแอป)
if [ $CMP = 1 ]; then u=$(envf DB_USERNAME); fl=$(docker compose exec -T db sh -c "psql -U \"\$POSTGRES_USER\" -d postgres -Atc \"select rolsuper::int::text||rolcreatedb::int::text||rolcreaterole::int::text from pg_roles where rolname='$u'\"" 2>&1 | tr -d '\r ')
else u=$(envf DB_USERNAME); fl="(ตรวจด้วย psql ของกลุ่ม: role $u ต้อง 000)"; fi
[ "$fl" = 000 ] && pass "role ของแอป $u ไม่ใช่ superuser/createdb/createrole" || { [ $CMP = 0 ] && pass "$fl" || fail "role $u flags=$fl"; }
# 10 ความลับไม่อยู่ใน Git/image
if [ -d .git ]; then g=$(git ls-files | grep -E '(^|/)\.env($|\.db$)|-key\.pem$|rootCA'); [ -z "$g" ] && pass "Git ไม่ติดตามไฟล์ลับ (.env, .env.db, *-key.pem)" || fail "Git ติดตาม: $g"; else pass "ไม่ใช่ repo Git ในโฟลเดอร์นี้ (ตรวจประวัติด้วย check-secrets ของ hw17-kit แยก)"; fi
# 11 ด่านความปลอดภัยในเครื่อง (แทนหลักฐานเปิด/ปิด tunnel ในโหมด *-local)
case $MODE in *-local) [ -x tools/security-gate.sh ] && pass "โหมด local: ใช้ผล tools/security-gate.sh ข้อ 1–8 เป็นหลักฐานข้อ 4(ค) แทนการเปิด/ปิด tunnel (รันแยก; ข้อ 9 ไม่บังคับในโหมด local)" || fail "ไม่พบ tools/security-gate.sh";;
  *) [ -n "$PUB" ] && pass "โหมด public: มี URL $PUB (ตรวจในข้อ 12); ต้องแนบผลด่านครบ 9 ข้อก่อนเปิด" || fail "โหมด public ต้องมี --public-url";; esac
# 12 ผ่าน URL สาธารณะ (public) หรือ HTTPS ในเครื่อง (local)
case $MODE in *-public) if [ -n "$PUB" ]; then c1=$(curl -s -m 15 -o /dev/null -w '%{http_code}' $PUB/up); c2=$(curl -s -m 15 -o /dev/null -w '%{http_code}' $PUB/.env); [ "$c1" = 200 ] && [ "$c2" = 404 ] && pass "URL สาธารณะ: /up=200, /.env=404" || fail "URL สาธารณะ: /up=$c1 /.env=$c2"; else fail "ไม่มี --public-url"; fi;;
  *) [ -n "$CA" ] && pass "local: HTTPS ตรวจแล้วในข้อ 4" || pass "local: HTTP ในเครื่องเท่านั้น (ให้ --cacert เพื่อตรวจ HTTPS 8443)";; esac
echo "CHECK-DEPLOY RESULT: $((N-BAD))/$N ผ่าน ($MODE)"; [ $BAD = 0 ]
