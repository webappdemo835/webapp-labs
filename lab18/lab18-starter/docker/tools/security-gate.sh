#!/bin/bash
# ด่านความปลอดภัยก่อนเปิด Quick Tunnel — "ด่านเดียว" ใช้ทั้ง native และ Compose (R3-B01); ล้มข้อใดข้อหนึ่ง = ไม่เปิด (fail-closed)
# ใช้: security-gate.sh --profile compose|native --dir PROJECT_DIR --check-url http://127.0.0.1:8086 [--public-host HOST [--scheme https|http]] [--lecturer-attested "5432 ..."]
#        [--matrix authz.json] [--pwfile FILE] [--items 1,2,..9] [--web-dir DIR] [--tunnel-target URL] [--pidfile F] [--cloudflared 'C:\..\cloudflared.exe']
#        native: [--env-file taskboard/.env] [--psql 'cmd ที่อ่าน SQL จาก stdin'] [--src DIR]
# ข้อ 9: ฐานข้อมูล/FPM/พอร์ตตรวจ ต้องไม่ถึงได้จากที่อยู่ LAN ของเครื่อง — เครือข่าย backend ของ Compose ที่ไม่ publish ถือว่าอนุญาต (ไม่นับล้ม)
set -uo pipefail
PROFILE=compose; SCHEME=https; ATTEST=""; DIR=.; CHECK=http://127.0.0.1:8086; HOST=""; MATRIX=""; PWF=""; ITEMS=1,2,3,4,5,6,7,8,9; WEB=""; TARGET=http://127.0.0.1:8080; PIDF=""; CFD=""; ENVF=""; PSQL=""; SRC=""
while [ $# -gt 0 ]; do case "$1" in
  --profile) PROFILE=$2;; --dir) DIR=$2;; --check-url) CHECK=$2;; --public-host) HOST=$2;; --matrix) MATRIX=$2;; --pwfile) PWF=$2;; --items) ITEMS=$2;; --scheme) SCHEME=$2;; --lecturer-attested) ATTEST=$2;;
  --web-dir) WEB=$2;; --tunnel-target) TARGET=$2;; --pidfile) PIDF=$2;; --cloudflared) CFD=$2;; --env-file) ENVF=$2;; --psql) PSQL=$2;; --src) SRC=$2;;
  *) echo "ไม่รู้จัก $1"; exit 2;; esac; shift 2; done
cd "$DIR"; HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -z "$PWF" ] && [ "$PROFILE" = compose ] && [ -f .env ]; then PWF=$(mktemp); trap 'rm -f "$PWF"' EXIT; ( umask 077; grep '^DEMO_PASSWORD=' .env | cut -d= -f2 > "$PWF" ); fi
FAILED=""; has(){ [[ ",$ITEMS," == *",$1,"* ]]; }
res(){ if [ "$2" = ok ]; then echo "PASS  [$1] $3"; else echo "FAIL  [$1] $3"; FAILED="$FAILED $1"; fi; }
dc(){ docker compose "$@"; }
hh=(); [ -n "$HOST" ] && hh=(-H "Host: $HOST")
code(){ curl -s -o /dev/null -m 10 -w '%{http_code}' "${hh[@]}" "$CHECK$1"; }
echo "# security-gate profile=$PROFILE check=$CHECK host=${HOST:-<none>} items=$ITEMS"
envget(){ if [ "$PROFILE" = compose ]; then dc exec -T app printenv "$1" 2>/dev/null | tr -d '\r'; else grep -s "^$1=" "$ENVF" | cut -d= -f2-; fi; }
if has 1; then
  e=$(envget APP_ENV); d=$(envget APP_DEBUG)
  [ "$e" = production ] && [ "$d" = false ] && res 1 ok "APP_ENV=$e APP_DEBUG=$d" || res 1 no "APP_ENV=$e APP_DEBUG=$d (ต้อง production/false)"
fi
if has 2; then
  U=$(envget DB_USERNAME); H=$(envget DB_HOST); N=$(envget DB_DATABASE)
  SQLQ="select rolsuper::int::text||rolcreatedb::int::text||rolcreaterole::int::text||rolreplication::int::text from pg_roles where rolname=:'u'"
  if [ "$PROFILE" = compose ]; then flags=$(echo "$SQLQ" | dc exec -T db sh -c 'psql -U "$POSTGRES_USER" -d postgres -At -v u='"$U" 2>&1 | tr -d '\r ')
  else flags=$(echo "$SQLQ" | sed "s/:'u'/'$U'/" | $PSQL -At 2>&1 | tr -d '\r '); fi
  hostok=1; [ "$PROFILE" = compose ] && [ "$H" != db ] && hostok=0
  { [ "$flags" = 0000 ] && [ $hostok = 1 ]; } && res 2 ok "role=$U db=$N host=$H (super/createdb/createrole/replication = $flags); ฐานแยกต่อรอบ — กลุ่มต้องไม่ชี้ฐานโครงงานจริง" || res 2 no "role=$U flags=$flags host=$H (ต้อง 0000 และ host=db ใน Compose)"
fi
if has 3; then
  python3 - "$CHECK" "$MATRIX" "$HOST" "$SCHEME" <<'PY' && res 3 ok "รหัสเดิมของ seed (taskboard-demo-2026) เข้าสู่ระบบไม่ได้ (401)" || res 3 no "รหัสเดิมของ seed ยังใช้ได้หรือตอบผิดปกติ"
import sys, json, urllib.parse, requests
b, m, host, sch = sys.argv[1], json.load(open(sys.argv[2])), sys.argv[3] or None, sys.argv[4]
H = {'Accept': 'application/json'}
if host: H['Host'] = host
H.update({'Origin': (sch + '://' + host) if host else b, 'Referer': (((sch + '://' + host) if host else b) + '/')})
s = requests.Session(); s.get(b + m['csrf'], headers=H)
r = s.post(b + m['login'], json={'email': m['users']['admin'], 'password': 'taskboard-demo-2026'}, headers={**H, 'X-XSRF-TOKEN': urllib.parse.unquote(s.cookies.get('XSRF-TOKEN') or '')})
print('login ด้วยรหัสเดิม ->', r.status_code); sys.exit(0 if r.status_code == 401 else 1)
PY
fi
if has 4; then
  bad=""; for p in /.env /api-docs /docs/index.html /storage/logs/laravel.log /index.php /.git/config /assets/.hidden; do c=$(code $p); [ "$c" = 404 ] || bad="$bad $p=$c"; done
  [ -z "$bad" ] && res 4 ok "ทุกเส้นทางต้องห้าม = 404 (7 เส้นทาง)" || res 4 no "ไม่ใช่ 404:$bad"
  echo "      (ห้ามติดตั้งแพ็กเกจ debug/admin ในชุดที่เปิด tunnel — /telescope ฯลฯ ที่ได้ 200 คือ index.html ของ SPA)"
fi
if has 5; then
  if [ "$PROFILE" = compose ]; then
    pub=$(dc ps --format json 2>/dev/null | python3 -c "
import sys,json
for l in sys.stdin:
    l=l.strip()
    if not l: continue
    for p in (json.loads(l).get('Publishers') or []):
        if p.get('PublishedPort'): print(f\"{p['URL']}:{p['PublishedPort']}->{p['TargetPort']}\")")
    bad=$(echo "$pub" | grep -vE '^127\.0\.0\.1:' ; echo "$pub" | grep -E '[:>](5432|9000)$')
    [ -z "$(echo "$bad" | tr -d '\n ')" ] && res 5 ok "publish เฉพาะ loopback: $(echo $pub | tr '\n' ' ') ; ไม่ publish 5432/9000" || res 5 no "publish ผิด: $bad"
  else
    lis=$(ss -ltn | awk 'NR>1{print $4}' | grep -E ':(5432|9000)$' | grep -vE '^(127\.0\.0\.1|\[::1\]):' )
    [ -z "$lis" ] && res 5 ok "ไม่มี 5432/9000 ของ Lab ฟังนอก loopback ในโฮสต์ Linux (FPM ผ่าน unix socket)" || res 5 no "ฟังนอก loopback: $lis"
  fi
fi
if has 6; then
  want="http://127.0.0.1:${NGINX_HTTP_PORT:-8080}"
  [ "$TARGET" = "$want" ] && res 6 ok "ปลายทาง tunnel = $TARGET (nginx เท่านั้น ไม่ใช่ artisan serve/พอร์ตตรวจ)" || res 6 no "ปลายทาง tunnel = $TARGET (ต้อง $want)"
fi
if has 7; then
  alive=no; [ -n "$PIDF" ] && [ -s "$PIDF" ] && powershell.exe -NoProfile -Command "if(Get-Process -Id $(tr -d '\r\n ' < "$PIDF") -ErrorAction SilentlyContinue){'yes'}" 2>/dev/null | grep -q yes && alive=yes
  cf=ok; [ -n "$CFD" ] && { powershell.exe -NoProfile -Command "if(Test-Path -LiteralPath '$CFD'){'found'}" 2>/dev/null | grep -q found || cf=missing; }
  [ $alive = no ] && [ $cf = ok ] && res 7 ok "สวิตช์ปิด = Stop-Process -Id <PID>; ไม่มี tunnel ค้างจาก PID file; cloudflared พร้อม" || res 7 no "tunnel ค้าง=$alive cloudflared=$cf"
fi
if has 8; then
  out=$(python3 "$HERE/authz_gate.py" "$CHECK" "$MATRIX" "$PWF" "$HOST" "$SCHEME" 2>&1); echo "$out" | grep -E '^(FAIL|RESULT)'; echo "$out" | tail -1 | grep -q 'RESULT PASS' && a=ok || a=no
  if [ "$PROFILE" = compose ]; then
    . ./release-manifest.env; ca=$(docker run --rm -v "$PWD/src:/app:ro" -w /app "$IMAGE_COMPOSER" audit --no-dev --locked 2>&1 | tail -2 | tr '\n' ' ')
  else ca=$(cd "$SRC" && composer audit --no-dev 2>&1 | tail -2 | tr '\n' ' '); fi
  echo "      composer audit: $ca"; echo "$ca" | grep -q 'No security vulnerability advisories found' || a=no
  if [ -n "$WEB" ]; then na=$(cd "$WEB" && npm audit --omit=dev 2>&1 | tail -1); echo "      npm audit: $na"; echo "$na" | grep -q 'found 0 vulnerabilities' || a=no
  else echo "      npm audit: ไม่ได้ระบุ --web-dir (กลุ่มต้องระบุหน้าบ้านของตน — ถือว่ายังไม่ตรวจ = ล้ม)"; a=no; fi
  [ $a = ok ] && res 8 ok "ด่านสิทธิ์ (401 ทั้งสองแบบ, ข้ามผู้ใช้ 403/404, บทบาท, positive control) + composer/npm audit ผ่าน" || res 8 no "ด่านสิทธิ์หรือ audit ไม่ผ่าน (ดูบรรทัด FAIL ด้านบน)"
fi
if has 9; then
  ips=$( { powershell.exe -NoProfile -Command "Get-NetIPAddress -AddressFamily IPv4 | Where-Object { \$_.IPAddress -notmatch '^(127|169\.254)\.' } | ForEach-Object { \$_.IPAddress }" 2>/dev/null | tr -d '\r'; hostname -I | tr ' ' '\n'; } | grep -E '^[0-9.]+$' | sort -u)
  echo "      ที่อยู่ LAN ของเครื่อง (Windows ∪ WSL): $(echo $ips | tr '\n' ' ')"
  # (ก) listener ฝั่ง Windows ที่ผูกนอก loopback (ดูได้โดยผู้ใช้ปกติ)  (ข) ต่อจริงที่ที่อยู่ LAN จากฝั่ง Windows (การต่อจาก WSL ไปที่อยู่ LAN ของตัวเองไม่สะท้อนความจริงในโหมด mirrored)
  win=$(powershell.exe -NoProfile -Command "Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue | Where-Object { \$_.LocalPort -in 5432,9000,8086 -and \$_.LocalAddress -notin '127.0.0.1','::1' } | ForEach-Object { \"\$(\$_.LocalAddress):\$(\$_.LocalPort)\" }" 2>/dev/null | tr -d '\r' | sort -u | tr '\n' ' ')
  echo "      listener ฝั่ง Windows ที่ผูกนอก loopback (5432/9000/8086): ${win:-<ไม่มี>}"
  reach=""; for ip in $ips; do for p in 5432 9000 8086; do
    powershell.exe -NoProfile -Command "\$c=New-Object Net.Sockets.TcpClient; \$t=\$c.ConnectAsync('$ip',$p); if(\$t.Wait(2000) -and \$c.Connected){'open'}" 2>/dev/null | grep -q open && reach="$reach $ip:$p"; done; done
  echo "      ต่อ TCP ติดที่ที่อยู่ LAN (วัดจากฝั่ง Windows):${reach:- <ไม่มี>}"
  bad=""; for pp in $win; do port=${pp##*:}; echo " $ATTEST " | grep -q " $port " || bad="$bad $pp"; done
  [ -z "$reach" ] && [ -z "$bad" ] && res 9 ok "ไม่มี 5432/9000/8086 ที่ผูกหรือต่อถึงได้จากที่อยู่ LAN (พอร์ตที่ผู้สอนรับรองว่าไฟร์วอลล์บล็อกขาเข้า: ${ATTEST:-ไม่มี})" || res 9 no "ผูกนอก loopback:${bad:- -} / ต่อติดจาก LAN:${reach:- -} — เจ้าของเครื่องต้องตั้ง listen_addresses='localhost' หรือไฟร์วอลล์บล็อกขาเข้า 5432 (แล้วส่ง --lecturer-attested จากการทดสอบเครื่องอื่น); สคริปต์ไม่แก้ค่าของ Windows/PostgreSQL ให้"
fi
if [ -z "$FAILED" ]; then echo "GATE RESULT: PASS (items $ITEMS)"; exit 0; else echo "GATE RESULT: FAIL (ล้มข้อ:$FAILED) — ไม่เปิด tunnel"; exit 1; fi
