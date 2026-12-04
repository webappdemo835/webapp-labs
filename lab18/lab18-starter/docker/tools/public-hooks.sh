#!/bin/bash
# ฟังก์ชันที่ start-public.ps1 เรียกใน WSL (Compose): public-hooks.sh DIR close|open|probe-open|enable-check|set-host HOST|restore|status
# ประตู = gate/gate.conf ($gate_closed) ที่ nginx อ่าน: 1 = พอร์ตสาธารณะ (80 ใน container → 127.0.0.1:8080) ตอบ 503 ทุกคำขอ; พอร์ตตรวจ 8086 ไม่ผ่านประตู
# probe-open = ประตูยังปิดต่อคนทั่วไป (503) แต่ผ่านคำขอที่มีหัว X-Gate-Probe ตรงโทเค็นสุ่ม 128 บิตของรอบนี้ (เก็บใน DIR/.gate_probe สิทธิ์ 600 ลบทิ้งเมื่อ close/open/restore) — ให้ด่านตรวจสิทธิ์ผ่าน URL https จริงของ tunnel ได้โดยไม่เปิดแอปให้คนอื่น
set -euo pipefail
DIR=$1; CMD=$2; ARG=${3:-}; cd "$DIR"
dc(){ docker compose "$@"; }
reload(){ dc exec -T web nginx -t >/dev/null 2>&1 && dc exec -T web nginx -s reload >/dev/null 2>&1 || return 1; sleep 1.5; }  # reload ทำงานแบบอะซิงก์ — รอ worker ชุดใหม่ก่อนตรวจ
setenv(){ if grep -q "^$1=" .env; then sed -i "s#^$1=.*#$1=$2#" .env; else echo "$1=$2" >> .env; fi; }
waith(){ for i in $(seq 1 40); do [ "$(dc ps --format '{{.Health}}' | grep -c healthy)" = 3 ] && return 0; sleep 3; done; return 1; }
case $CMD in
  close) rm -f .gate_probe; echo 'geo $gate_closed { default 1; }' > gate/gate.conf; reload; c=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:${NGINX_HTTP_PORT:-8080}/up); echo "ประตูปิด: $c (ต้อง 503)"; [ "$c" = 503 ] || exit 1;;
  open) rm -f .gate_probe; echo 'geo $gate_closed { default 0; }' > gate/gate.conf; reload; c=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:${NGINX_HTTP_PORT:-8080}/up); echo "ประตูเปิด: $c (ต้อง 200)"; [ "$c" = 200 ] || { echo 'geo $gate_closed { default 1; }' > gate/gate.conf; reload; exit 1; };;
  probe-open)
    # ทุกขั้นต้องสำเร็จ: ล้มขั้นใด (openssl/สร้างไฟล์/chmod/เขียน config/reload/curl) = ถอนโทเค็น ปิดประตู แล้วออกด้วย 1
    rollback(){ rm -f .gate_probe; echo 'geo $gate_closed { default 1; }' > gate/gate.conf; reload || dc stop web >/dev/null 2>&1 || true; }   # ถอนไม่ได้ผล (reload ล้ม) -> หยุด web แบบแข็ง
    trap 'rollback; echo "probe-open ล้ม — ปิดประตูแล้ว"; exit 1' ERR
    tok=$(openssl rand -hex 16); [[ "$tok" =~ ^[0-9a-f]{32}$ ]]
    p=${NGINX_HTTP_PORT:-8080}; rm -f .gate_probe; ( umask 077; echo "$tok" > .gate_probe ); chmod 600 .gate_probe
    # ประตูปิดต่อทุกคน ยกเว้นคำขอที่หัว X-Gate-Probe ตรงโทเค็นนี้ทุกตัวอักษร (regex ผูกหัวท้าย ตัวพิมพ์ใหญ่/เล็กต้องตรง — map แบบสตริงไม่สนตัวพิมพ์); gate.conf เก็บโทเค็นจึงสิทธิ์ 600
    ( umask 077; printf 'map $http_x_gate_probe $gate_closed { default 1; "~^%s$" 0; }\n' "$tok" > gate/gate.conf ); chmod 600 gate/gate.conf; reload
    last=${tok: -1}; alt=0; [ "$last" = 0 ] && alt=1; wrong="${tok:0:31}$alt"; upper=$(echo "$tok" | tr 'a-f' 'A-F')
    hit(){ curl -s -o /dev/null -m 10 -w '%{http_code}' -H @- "http://127.0.0.1:$p/up"; }   # หัวส่งทาง stdin ไม่ขึ้นในรายการโปรเซส
    a=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "http://127.0.0.1:$p/up")
    b=$(printf 'X-Gate-Probe: %s\n' "$tok" | hit); c=$(printf 'X-Gate-Probe: %s\n' "$wrong" | hit); u=$(printf 'X-Gate-Probe: %s\n' "$upper" | hit)
    e=$(printf 'X-Gate-Probe:\n' | hit); sp=$(printf 'X-Gate-Probe: %s\nX-Gate-Probe: %s\n' "$tok" "$wrong" | hit)
    echo "ประตูตรวจ: ไม่มีโทเค็น=$a โทเค็นผิด=$c ตัวพิมพ์ใหญ่=$u หัวว่าง=$e หัวซ้ำ(ถูก+ผิด)=$sp (ทั้งหมดต้อง 503) โทเค็นถูก=$b (ต้อง 200)"
    okp=0; { [ "$a" = 503 ] && [ "$c" = 503 ] && [ "$e" = 503 ] && [ "$b" = 200 ] && { [ "$u" = 503 ] || [ "$upper" = "$tok" ]; } && [ "$sp" = 503 ]; } && okp=1
    [ $okp = 1 ]; trap - ERR;;
  emergency-stop) dc stop web >/dev/null 2>&1; echo "หยุดคอนเทนเนอร์ web แล้ว (ประตูปิดแบบแข็ง)";;
  enable-check) # publish พอร์ตตรวจ 8086 (ประตูต้องปิดอยู่ก่อนเรียก)
    grep -q '^COMPOSE_FILE=' .env || { cp .env .env.pre_public; echo 'COMPOSE_FILE=compose.yaml:compose.public.yaml' >> .env; }
    dc up -d web >/dev/null; waith; echo "พอร์ตตรวจ 8086: $(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8086/up)";;
  set-host) # ตั้งค่าตามชื่อ tunnel (D2b คอลัมน์ C): APP_URL / SANCTUM_STATEFUL_DOMAINS / SESSION_SECURE_COOKIE แล้วสร้าง app ใหม่
    [ -f .env.pre_public ] || cp .env .env.pre_public
    setenv APP_URL "https://$ARG"; setenv SANCTUM_STATEFUL_DOMAINS "$ARG"; setenv SESSION_SECURE_COOKIE true
    dc up -d --force-recreate app >/dev/null; waith && echo "ตั้ง hostname=$ARG และสร้าง app ใหม่แล้ว";;
  restore) # คืนค่า local + ปิดประตู + เลิก publish 8086
    rm -f .gate_probe; echo 'geo $gate_closed { default 1; }' > gate/gate.conf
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
