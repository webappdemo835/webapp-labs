#!/bin/bash
# ด่านความปลอดภัยก่อนเปิด Quick Tunnel — "ด่านเดียว" ใช้ทั้ง native และ Compose (R3-B01); ล้มข้อใดข้อหนึ่ง = ไม่เปิด (fail-closed)
# ใช้: security-gate.sh --profile compose|native --dir PROJECT_DIR --check-url http://127.0.0.1:8086 [--public-host HOST [--scheme https|http]] [--lecturer-attested "5432 ..."]
#        [--matrix authz.json] [--pwfile FILE] [--items 1,2,..9] [--web-dir DIR] [--tunnel-target URL] [--pidfile F] [--cloudflared 'C:\..\cloudflared.exe']
#        native: [--env-file taskboard/.env] [--psql 'cmd ที่อ่าน SQL จาก stdin'] [--src DIR]
#        โหมดขั้น (6) ของ start-public.ps1 (มี tunnel รันอยู่แล้ว) มี 2 ชุดแฟลก ชุดละ "ครบคู่หรือไม่มี" (ขาดอย่างใด = exit 2); start-public.ps1 ส่งทั้งสองชุด:
#          --own-tunnel-pid N --own-tunnel-start YYYYMMDDHHMMSS(UTC) --public-url https://<ชื่อสุ่ม>.trycloudflare.com --probe-file FILE
#          ข้อ 7: ยอมรับ cloudflared "ตัวเดียว" = PID+เวลาเริ่มนี้ ไฟล์ตรง --cloudflared และคำสั่งตรง <cloudflared> tunnel --url <ปลายทาง> --no-autoupdate [--logfile F ค่าเดียว]; โปรเซส tunnel อื่นใด = ล้ม
#          ข้อ 3, 4 และ 8: ยิงผ่าน URL https จริงของ tunnel (คุกกี้ Secure ใช้ได้จริง ไม่ปลอม X-Forwarded-Proto ไม่ปิด SESSION_SECURE_COOKIE) ด้วยหัว X-Gate-Probe (โทเค็นสุ่มต่อรอบ จาก public-hooks.sh probe-open)
#          ประตูต้องยังปิดต่อคนทั่วไป (ไม่มีโทเค็น = 503) ถ้าเห็น 200 ที่ไม่ควรมี = ล้มทันที ไม่ลองซ้ำ; ลองซ้ำเฉพาะตอนต่อไม่ติด/Cloudflare ตอบ 502/530 (tunnel ยังไม่พร้อม)
# ข้อ 9: ฐานข้อมูล/FPM/พอร์ตตรวจ ต้องไม่ถึงได้จากที่อยู่ LAN ของเครื่อง — เครือข่าย backend ของ Compose ที่ไม่ publish ถือว่าอนุญาต (ไม่นับล้ม)
set -uo pipefail
PROFILE=compose; SCHEME=https; ATTEST=""; DIR=.; CHECK=http://127.0.0.1:8086; HOST=""; MATRIX=""; PWF=""; ITEMS=1,2,3,4,5,6,7,8,9; WEB=""; TARGET=http://127.0.0.1:8080; PIDF=""; CFD=""; OWNPID=""; OWNSTART=""; PUBURL=""; PROBEF=""; ENVF=""; PSQL=""; SRC=""
while [ $# -gt 0 ]; do case "$1" in
  --profile) PROFILE=$2;; --dir) DIR=$2;; --check-url) CHECK=$2;; --public-host) HOST=$2;; --matrix) MATRIX=$2;; --pwfile) PWF=$2;; --items) ITEMS=$2;; --scheme) SCHEME=$2;; --lecturer-attested) ATTEST=$2;;
  --web-dir) WEB=$2;; --tunnel-target) TARGET=$2;; --pidfile) PIDF=$2;; --cloudflared) CFD=$2;; --own-tunnel-pid) OWNPID=$2;; --own-tunnel-start) OWNSTART=$2;; --public-url) PUBURL=$2;; --probe-file) PROBEF=$2;; --env-file) ENVF=$2;; --psql) PSQL=$2;; --src) SRC=$2;;
  *) echo "ไม่รู้จัก $1"; exit 2;; esac; shift 2; done
# แฟลกมี 2 ชุด ต้องครบชุดหรือไม่มีเลย (กันเรียกครึ่ง ๆ กลาง ๆ): ชุดข้อ 7 = --own-tunnel-pid + --own-tunnel-start ; ชุดข้อ 3/4/8 = --public-url + --probe-file (+ --public-host ตรงกัน). start-public.ps1 ขั้น (6) ส่งทั้งสองชุด
if { [ -n "$OWNPID" ] || [ -n "$OWNSTART" ]; } && { [ -z "$OWNPID" ] || [ -z "$OWNSTART" ]; }; then echo "--own-tunnel-pid และ --own-tunnel-start ต้องส่งคู่กัน"; exit 2; fi
if { [ -n "$PUBURL" ] || [ -n "$PROBEF" ]; } && { [ -z "$PUBURL" ] || [ -z "$PROBEF" ]; }; then echo "--public-url และ --probe-file ต้องส่งคู่กัน"; exit 2; fi
if [ -n "$OWNPID" ]; then
  [[ "$OWNPID" =~ ^[1-9][0-9]*$ ]] || { echo "--own-tunnel-pid ต้องเป็นเลข PID บวก"; exit 2; }
  [[ "$OWNSTART" =~ ^[0-9]{14}$ ]] || { echo "--own-tunnel-start ต้องเป็น yyyyMMddHHmmss (UTC)"; exit 2; }
fi
if [ -n "$PUBURL" ]; then
  [[ "$PUBURL" =~ ^https://[a-z0-9-]+\.trycloudflare\.com$ ]] || { echo "--public-url ต้องเป็น https://<ชื่อ>.trycloudflare.com เท่านั้น"; exit 2; }
  [ "$PROFILE" = compose ] || { echo "โหมดสาธารณะใช้กับ --profile compose เท่านั้น"; exit 2; }
  [ -n "$HOST" ] && [ "https://$HOST" = "$PUBURL" ] || { echo "--public-url ต้องตรงกับ --public-host (https://$HOST)"; exit 2; }
fi
cd "$DIR"; HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TMPS=(); trap 'rm -f "${TMPS[@]}"' EXIT
if [ -z "$PWF" ] && [ "$PROFILE" = compose ] && [ -f .env ]; then PWF=$(mktemp); TMPS+=("$PWF"); ( umask 077; grep '^DEMO_PASSWORD=' .env | cut -d= -f2 > "$PWF" ); fi
FAILED=""; has(){ [[ ",$ITEMS," == *",$1,"* ]]; }
res(){ if [ "$2" = ok ]; then echo "PASS  [$1] $3"; else echo "FAIL  [$1] $3"; FAILED="$FAILED $1"; fi; }
dc(){ docker compose "$@"; }
hh=(); [ -n "$HOST" ] && hh=(-H "Host: $HOST")
code(){ curl -s -o /dev/null -m 10 -w '%{http_code}' "${hh[@]}" "$CHECK$1"; }
# ---- โหมดผ่าน tunnel จริง (ขั้น 6): ข้อ 3, 4 และ 8 ยิงที่ URL https ของ tunnel ด้วยหัว X-Gate-Probe (โทเค็นสุ่มต่อรอบ) — ประตูยังปิดต่อคนทั่วไป
AZBASE=$CHECK; AZHOST=$HOST; AZSCHEME=$SCHEME; PUBOK=ok; PUBMSG=""; PUBHDR=""; PROBETOK=""
# ดึงไฟล์เดียวต่อคำขอ: เก็บตัวตอบลงไฟล์ + รหัส HTTP จากคำขอเดียวกัน; ลองใหม่เฉพาะเมื่อ curl ล้ม (ยังไม่ได้คำตอบครบ; GET เท่านั้น) — ได้ HTTP status แล้วห้ามลองซ้ำ
fetch(){ local out=$1 url=$2 i rc c; shift 2; for i in 1 2 3 4 5; do c=$(curl -s -m 15 -o "$out" -w '%{http_code}' "$@" "$url"); rc=$?; { [ $rc -eq 0 ] || [ "$c" != 000 ]; } && { echo "$c"; return; }; sleep 2; done; echo 000; }   # ได้ status แล้วใช้ค่านั้นเลย (ตัวตอบไม่ครบ = cmp ล้มเอง); ลองใหม่เฉพาะเมื่อไม่ได้ status เลย
if [ -n "$PUBURL" ]; then
  AZBASE=$PUBURL; AZHOST=""; AZSCHEME=https
  tok=$(tr -d '\r\n ' < "$PROBEF" 2>/dev/null || true)
  if [[ "$tok" =~ ^[0-9a-f]{32}$ ]]; then
    PROBETOK=$tok; PUBHDR=$(mktemp); TMPS+=("$PUBHDR"); ( umask 077; echo "X-Gate-Probe: $tok" > "$PUBHDR" )
    transient(){ [[ "$2" =~ ^(000|502|530)$ ]]; }   # ตัดสินจากรหัส HTTP เท่านั้น: ได้ status จริงแล้ว (แม้ curl ล้มตอนรับตัวตอบ) ไม่ใช่ "ยังไม่พร้อม" ($1 = rc ของ curl ไม่ใช้)   # ยังไม่ได้คำตอบจากแอป: ต่อไม่ติด หรือ Cloudflare ตอบ 502/530 (tunnel ยังไม่พร้อม)
    good=0; deadline=$((SECONDS+180)); c=000; d=000
    while [ $SECONDS -lt $deadline ]; do
      c=$(curl -s -o /dev/null -m 10 -w '%{http_code}' -H @"$PUBHDR" "$PUBURL/up"); rc1=$?
      d=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "$PUBURL/up"); rc2=$?
      # ตัดสินแต่ละคำขอแยกกัน: คำตอบที่ได้จากแอปจริงแล้วแต่ผิด = ล้มทันที (แม้อีกคำขอจะยังไม่พร้อม); ที่เหลือคือรอ
      unsafe=""; wait1=0
      if transient $rc1 "$c"; then wait1=1; elif [ "$c" != 200 ]; then unsafe=1; fi
      if transient $rc2 "$d"; then wait1=1; elif [ "$d" != 503 ]; then unsafe=1; fi
      if [ -n "$unsafe" ]; then PUBOK=no; PUBMSG="แอปตอบผิดจากที่ประตูควรเป็น: มีโทเค็น /up=$c (ต้อง 200), ไม่มีโทเค็น /up=$d (ต้อง 503 = ประตูปิดต่อคนทั่วไป) — ล้มทันที ไม่ลองซ้ำ"; break; fi
      if [ $wait1 = 1 ]; then good=0; sleep 3; continue; fi
      good=$((good+1)); [ $good -ge 4 ] && break; sleep 1
    done
    if [ "$PUBOK" = ok ] && [ $good -lt 4 ]; then PUBOK=no; PUBMSG="tunnel ยังไม่พร้อมภายใน 180 วินาที (ล่าสุด: มีโทเค็น /up=$c, ไม่มีโทเค็น /up=$d)"; fi
  else PUBOK=no; PUBMSG="อ่านโทเค็นตรวจจาก $PROBEF ไม่ได้ (ต้องเป็น hex 32 ตัว)"; fi
  echo "      ตรวจผ่าน $PUBURL (HTTPS จริง คุกกี้ Secure; ไม่ปลอม X-Forwarded-Proto): ${PUBMSG:-ประตูปิดต่อคนทั่วไป = 503, ผ่านด้วยโทเค็นตรวจ = 200 (4 ครั้งติดกัน)}"
fi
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
  if [ $PUBOK = ok ]; then GATE_PROBE=$PROBETOK python3 - "$AZBASE" "$MATRIX" "$AZHOST" "$AZSCHEME" <<'PY' && res 3 ok "รหัสเดิมของ seed (taskboard-demo-2026) เข้าสู่ระบบไม่ได้ (401)" || res 3 no "รหัสเดิมของ seed ยังใช้ได้หรือตอบผิดปกติ"
import sys, json, urllib.parse, requests
b, m, host, sch = sys.argv[1], json.load(open(sys.argv[2])), sys.argv[3] or None, sys.argv[4]
H = {'Accept': 'application/json'}
if host: H['Host'] = host
import os
if os.environ.get('GATE_PROBE'): H['X-Gate-Probe'] = os.environ['GATE_PROBE']
H.update({'Origin': (sch + '://' + host) if host else b, 'Referer': (((sch + '://' + host) if host else b) + '/')})
from requests.adapters import HTTPAdapter
from urllib3.util.retry import Retry
s = requests.Session(); s.max_redirects = 0; a = HTTPAdapter(max_retries=Retry(total=6, connect=6, read=0, status=0, other=0, redirect=0, backoff_factor=1, allowed_methods=None)); s.mount('https://', a); s.mount('http://', a); s.get(b + m['csrf'], headers=H, timeout=(10, 30))
r = s.post(b + m['login'], json={'email': m['users']['admin'], 'password': 'taskboard-demo-2026'}, headers={**H, 'X-XSRF-TOKEN': urllib.parse.unquote(s.cookies.get('XSRF-TOKEN') or '')}, timeout=(10, 30))
print('login ด้วยรหัสเดิม ->', r.status_code); sys.exit(0 if r.status_code == 401 else 1)
PY
  else res 3 no "$PUBMSG"; fi
fi
if has 4; then
  bad=""; n4=0; f4=$(mktemp); spa=$(mktemp); TMPS+=("$f4" "$spa")
  # check4 BASE [curl args...]: / ต้อง 200 (index.html ของ SPA = ตัวเทียบ); 7 เส้นทางต้องห้ามต้อง 404 เสมอ; เส้นทาง debug/ข้อมูลระบบต้อง 404 หรือ 200 ที่ตัวตอบตรง index.html ทุกไบต์ (cmp)
  check4(){ local B=$1 L=$2 p c; shift 2
    c=$(fetch "$spa" "$B/" "$@"); [ "$c" = 200 ] || bad="$bad [$L] /=$c(ต้อง 200 = index.html)"
    for p in /.env /api-docs /docs/index.html /storage/logs/laravel.log /index.php /.git/config /assets/.hidden; do c=$(fetch "$f4" "$B$p" "$@"); [ "$c" = 404 ] || bad="$bad [$L] $p=$c"; done
    for p in /phpinfo.php /info.php /_ignition/health-check /_debugbar/open /telescope /horizon /pulse /adminer.php /.env.backup /.env.production /vendor/composer/installed.json /composer.json /artisan; do
      n4=$((n4+1)); c=$(fetch "$f4" "$B$p" "$@"); { [ "$c" = 404 ] || { [ "$c" = 200 ] && cmp -s "$f4" "$spa"; }; } || bad="$bad [$L] $p=$c(ไม่ใช่ 404/SPA)"
    done; }
  check4 "$CHECK" พอร์ตตรวจ "${hh[@]}"     # ที่พอร์ตตรวจ 8086 (ทั้งก่อนและหลังมี tunnel — ไม่ให้ผลของ listener อื่นบังกัน)
  if [ -n "$PUBURL" ]; then
    if [ $PUBOK = ok ]; then check4 "$PUBURL" tunnel -H @"$PUBHDR"; else bad="$bad [tunnel] ตรวจผ่าน tunnel ไม่ได้: $PUBMSG"; fi
  fi
  [ -z "$bad" ] && res 4 ok "เส้นทางต้องห้าม 7 = 404 และเส้นทาง debug/ข้อมูลระบบ $((n4/$([ -n "$PUBURL" ] && echo 2 || echo 1))) เส้นทาง = 404 หรือ index.html ทุกไบต์ (ตรวจที่ $CHECK${PUBURL:+ และ $PUBURL})" || res 4 no "เปิดเผย/ไม่ใช่ 404:$bad"
  echo "      (ห้ามติดตั้งแพ็กเกจ debug/admin ในชุดที่เปิด tunnel — /telescope ฯลฯ ที่ได้ 200 ต้องเป็น index.html ของ SPA ทุกไบต์)"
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
  # ข้อ 7 "ไม่มี tunnel แปลกปลอม": โปรเซส tunnel ทั้งเครื่อง (Windows ผ่าน CIM + Linux ผ่าน ps) ต้องไม่มีเลย — ยกเว้นเมื่อสคริปต์ส่ง --own-tunnel-pid/--own-tunnel-start
  # มาเท่านั้น: ยอมรับ cloudflared ตัวเดียว = PID + เวลาเริ่มนั้น; ไฟล์ตรง --cloudflared; คำสั่งตรงทุกตัวอักษร (ยกเว้นตัวพิมพ์ของพาธไฟล์). รายชื่อโปรเซสอ่านไม่สำเร็จ/ไม่ครบ = ล้ม
  # ขอบเขต (บอกตรง ๆ): ตรวจจากชื่อโปรเซสของ tunnel ที่รู้จัก (cloudflared ngrok frpc ...) ทั้ง Windows และ WSL ที่เห็นได้; ไม่ได้ตรวจ ssh -R/VPN หรือไฟล์ที่เปลี่ยนชื่อ
  alive=no; [ -n "$PIDF" ] && [ -s "$PIDF" ] && powershell.exe -NoProfile -Command "if(Get-Process -Id $(tr -d '\r\n ' < "$PIDF") -ErrorAction SilentlyContinue){'yes'}" 2>/dev/null | grep -q yes && alive=yes
  cf=ok; [ -n "$CFD" ] && { powershell.exe -NoProfile -Command "if(Test-Path -LiteralPath '$CFD'){'found'}" 2>/dev/null | grep -q found || cf=missing; }
  PSLIST="\$ErrorActionPreference='Stop'; Get-CimInstance Win32_Process | ForEach-Object { \$cd = if (\$_.CreationDate) { \$_.CreationDate.ToUniversalTime().ToString('yyyyMMddHHmmss') } else { '-' }; '{0}|{1}|{2}|{3}|{4}' -f \$_.ProcessId,\$_.Name,\$_.ExecutablePath,\$cd,((\$_.CommandLine -replace '[\r\n]+',' <NL> ')) }; 'END-OF-LIST'"
  plf=$(mktemp); TMPS+=("$plf"); powershell.exe -NoProfile -Command "$PSLIST" > "$plf" 2>/dev/null; wrc=$?; plist=$(tr -d '\r' < "$plf")
  lps=$(ps -eo pid=,comm= 2>/dev/null); lrc=$?
  why=""
  [ "$wrc" = 0 ] && [ "$(printf '%s\n' "$plist" | tail -1)" = END-OF-LIST ] && [ "$(printf '%s\n' "$plist" | grep -c '^[0-9]\+|')" -ge 20 ] || why="$why อ่านรายการโปรเซส Windows ไม่สำเร็จหรือไม่ครบ (CIM) — ล้มไว้ก่อน;"
  { [ "$lrc" = 0 ] && [ -n "$lps" ]; } || why="$why อ่านรายการโปรเซส Linux (ps) ไม่สำเร็จ — ล้มไว้ก่อน;"
  tun=$(printf '%s\n' "$plist" | grep -iE '^[0-9]+\|(cloudflared|ngrok|frpc|localtunnel|lt|zrok|pinggy|bore|telebit|loophole)(\.exe)?\|' || true)
  ltun=$(printf '%s\n' "$lps" | grep -iE '^ *[0-9]+ +(cloudflared|ngrok|frpc|localtunnel|lt|zrok|pinggy|bore|telebit|loophole)$' || true)
  [ -z "$ltun" ] || why="$why พบโปรเซส tunnel ฝั่ง Linux: $(echo $ltun | tr '\n' ' ');"
  if [ -z "$OWNPID" ]; then
    [ -z "$tun" ] || why="$why พบโปรเซส tunnel ค้าง: $(printf '%s\n' "$tun" | cut -d'|' -f1,2 | tr '\n' ' ');"
    [ $alive = no ] || why="$why PID file ชี้ถึงโปรเซสที่ยังรัน;"
  else
    n=0; [ -z "$tun" ] || n=$(printf '%s\n' "$tun" | grep -c .)
    [ "$n" = 1 ] || why="$why ต้องมี tunnel ตัวเดียว (ของเราเอง) แต่พบ $n: $(printf '%s\n' "$tun" | cut -d'|' -f1,2 | tr '\n' ' ');"
    if [ "$n" = 1 ]; then
      IFS='|' read -r tp tn te tcd tc <<<"$tun"
      tc=${tc%"${tc##*[![:space:]]}"}   # ตัดช่องว่างท้าย (Windows ต่อท้ายให้เมื่อเริ่มด้วย Start-Process)
      [ "$tp" = "$OWNPID" ] || why="$why tunnel ที่พบ PID=$tp ไม่ใช่ PID ของเรา ($OWNPID);"
      [ "$tcd" = "$OWNSTART" ] || why="$why เวลาเริ่มโปรเซส ($tcd) ไม่ตรงที่สคริปต์บันทึกไว้ตอนเริ่ม ($OWNSTART) — PID อาจถูกนำไปใช้ซ้ำ;"
      [ "${tn,,}" = cloudflared.exe ] || why="$why ชื่อโปรเซสไม่ใช่ cloudflared.exe ($tn);"
      [ -n "$CFD" ] && [ "${te,,}" = "${CFD,,}" ] || why="$why ไฟล์โปรเซส ($te) ไม่ตรง --cloudflared ($CFD);"
      # คำสั่งต้องเป็น  [ "]<cloudflared>[ "] tunnel --url <ปลายทาง> --no-autoupdate [--logfile <ค่าเดียว>]  (พาธไฟล์ไม่สนตัวพิมพ์ ส่วนที่เหลือตรงทุกตัวอักษร)
      rest=""; for q in '"' ''; do pp="$q$CFD$q"; if [ "$(printf '%s' "${tc:0:${#pp}}" | tr 'A-Z' 'a-z')" = "$(printf '%s' "$pp" | tr 'A-Z' 'a-z')" ]; then rest=${tc:${#pp}}; break; fi; done
      want=" tunnel --url $TARGET --no-autoupdate"; cmdok=no
      if [ "${rest:0:${#want}}" = "$want" ]; then tl=${rest:${#want}}; if [ -z "$tl" ]; then cmdok=yes; elif [[ "$tl" == " --logfile "* ]]; then lf=${tl# --logfile }; [[ "$lf" =~ ^[^[:space:]]+$ ]] && cmdok=yes; fi; fi
      [ $cmdok = yes ] || why="$why คำสั่งของ tunnel ไม่ตรงรูปแบบที่ต้องการ ($tc) — ต้อง: $CFD$want [--logfile F];"
    fi
    pidc=""; [ -n "$PIDF" ] && [ -s "$PIDF" ] && pidc=$(tr -d '\r\n ' < "$PIDF"); [ "$pidc" = "$OWNPID" ] || why="$why PID file ($pidc) ไม่ตรง PID ของเรา ($OWNPID);"
  fi
  [ "$cf" = ok ] || why="$why cloudflared ไม่พร้อม ($cf);"
  [ -z "$why" ] && res 7 ok "สวิตช์ปิด = Stop-Process -Id <PID>; $([ -n "$OWNPID" ] && echo "มี tunnel ตัวเดียวคือของเรา PID=$OWNPID (เวลาเริ่ม/ไฟล์/คำสั่ง/ปลายทางตรง)" || echo "ไม่มี tunnel ค้างในเครื่อง"); cloudflared พร้อม" || res 7 no "$why"
fi
if has 8; then
  if [ $PUBOK = ok ]; then out=$(GATE_PROBE=$PROBETOK python3 "$HERE/authz_gate.py" "$AZBASE" "$MATRIX" "$PWF" "$AZHOST" "$AZSCHEME" 2>&1); arc=$?; echo "$out" | grep -E '^(FAIL|RESULT)'; [ $arc = 0 ] && [ "$(echo "$out" | tail -1)" = 'RESULT PASS' ] && a=ok || a=no
  else echo "FAIL  $PUBMSG"; a=no; fi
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
# ตรวจผ่าน tunnel ไม่พร้อม/ประตูผิด = ล้มทั้งด่านไม่ว่าเลือกข้อใด (กันขั้น 6b ที่เลือกแค่ข้อ 7 ผ่านทั้งที่ประตูผิด)
[ "$PUBOK" = ok ] || { echo "FAIL  [ประตู/tunnel] $PUBMSG"; FAILED="$FAILED public"; }
if [ -z "$FAILED" ]; then echo "GATE RESULT: PASS (items $ITEMS)"; exit 0; else echo "GATE RESULT: FAIL (ล้มข้อ:$FAILED) — ไม่เปิด tunnel"; exit 1; fi
