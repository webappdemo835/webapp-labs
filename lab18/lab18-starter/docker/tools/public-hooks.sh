#!/bin/bash
# ฟังก์ชันที่ start-public.ps1 เรียกใน WSL (Compose): public-hooks.sh DIR close|open|enable-check|set-host HOST|restore|status
# ประตู = gate/gate.conf ($gate_closed) ที่ nginx อ่าน: 1 = พอร์ตสาธารณะ (80 ใน container → 127.0.0.1:8080) ตอบ 503 ทุกคำขอ; พอร์ตตรวจ 8086 ไม่ผ่านประตู
set -euo pipefail
DIR=$1; CMD=$2; ARG=${3:-}; cd "$DIR"
dc(){ docker compose "$@"; }
reload(){ dc exec -T web nginx -t >/dev/null 2>&1 && dc exec -T web nginx -s reload >/dev/null 2>&1; sleep 1.5; }  # reload ทำงานแบบอะซิงก์ — รอ worker ชุดใหม่ก่อนตรวจ
setenv(){ if grep -q "^$1=" .env; then sed -i "s#^$1=.*#$1=$2#" .env; else echo "$1=$2" >> .env; fi; }
waith(){ for i in $(seq 1 40); do [ "$(dc ps --format '{{.Health}}' | grep -c healthy)" = 3 ] && return 0; sleep 3; done; return 1; }
case $CMD in
  close) echo 'geo $gate_closed { default 1; }' > gate/gate.conf; reload; echo "ประตูปิด: $(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:${NGINX_HTTP_PORT:-8080}/up) (ต้อง 503)";;
  open) echo 'geo $gate_closed { default 0; }' > gate/gate.conf; reload; echo "ประตูเปิด: $(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:${NGINX_HTTP_PORT:-8080}/up) (ต้อง 200)";;
  enable-check) # publish พอร์ตตรวจ 8086 (ประตูต้องปิดอยู่ก่อนเรียก)
    grep -q '^COMPOSE_FILE=' .env || { cp .env .env.pre_public; echo 'COMPOSE_FILE=compose.yaml:compose.public.yaml' >> .env; }
    dc up -d web >/dev/null; waith; echo "พอร์ตตรวจ 8086: $(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8086/up)";;
  set-host) # ตั้งค่าตามชื่อ tunnel (D2b คอลัมน์ C): APP_URL / SANCTUM_STATEFUL_DOMAINS / SESSION_SECURE_COOKIE แล้วสร้าง app ใหม่
    [ -f .env.pre_public ] || cp .env .env.pre_public
    setenv APP_URL "https://$ARG"; setenv SANCTUM_STATEFUL_DOMAINS "$ARG"; setenv SESSION_SECURE_COOKIE true
    dc up -d --force-recreate app >/dev/null; waith && echo "ตั้ง hostname=$ARG และสร้าง app ใหม่แล้ว";;
  restore) # คืนค่า local + ปิดประตู + เลิก publish 8086
    echo 'geo $gate_closed { default 1; }' > gate/gate.conf
    [ -f .env.pre_public ] && mv .env.pre_public .env
    dc up -d --force-recreate app web >/dev/null; waith || true; echo 'geo $gate_closed { default 0; }' > gate/gate.conf; reload; echo "คืนค่า local แล้ว";;
  ports) # เจ้าของพอร์ต 8080/8086 = คอนเทนเนอร์ web ของโปรเจกต์นี้ (ผู้ใช้ปกติมองไม่เห็นชื่อโปรเซส docker-proxy ของ root จึงตรวจผ่านรายการ publish ของ Compose) และมีตัวฟังที่ 127.0.0.1 จริง
    rc=0; pub=$(dc ps web --format '{{.Ports}}')
    for p in ${NGINX_HTTP_PORT:-8080} 8086; do
      echo "$pub" | grep -q "127.0.0.1:$p->" && ss -ltn | awk '{print $4}' | grep -qx "127.0.0.1:$p" && echo "พอร์ต $p: เป็นของ $(dc ps web --format '{{.Name}}') (publish 127.0.0.1:$p) และมีตัวฟังจริง" || { echo "พอร์ต $p: ไม่ใช่ของโปรเจกต์นี้หรือไม่ผูก 127.0.0.1"; rc=1; }
    done; exit $rc;;
  status) curl -s -o /dev/null -w "8080 /up -> %{http_code}\n" http://127.0.0.1:${NGINX_HTTP_PORT:-8080}/up || true;;
  *) echo "คำสั่งไม่ถูกต้อง"; exit 2;;
esac
