#!/bin/bash
# check-lab.sh — preflight ฝั่ง WSL/Linux ก่อนคาบ (A0/B0): ไม่แก้ค่าใดของเครื่อง อ่านอย่างเดียว; ใช้คู่กับ check-lab.ps1 (ฝั่ง Windows)
# ใช้: ./check-lab.sh [a|b|all]   (a = ส่วน A nginx/php-fpm, b = ส่วน B docker, ค่าเริ่มต้น all)
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; W=${1:-all}; F=0; WARN=0
ok(){ echo "PASS  $*"; }; no(){ echo "FAIL  $*"; F=$((F+1)); }; wn(){ echo "WARN  $*"; WARN=$((WARN+1)); }
echo "# check-lab.sh ($W) — $(date +%F)"
[ "$(id -u)" != 0 ] && ok "ผู้ใช้ปกติ: $(id -un) (ไม่ใช่ root)" || no "รันเป็น root — Lab นี้ใช้ผู้ใช้ปกติ"
. /etc/os-release 2>/dev/null; echo "      ระบบ: ${PRETTY_NAME:-?}; PID 1 = $(ps -p 1 -o comm= 2>/dev/null)"
case "$(ps -p 1 -o comm= 2>/dev/null)" in systemd) ok "systemd เปิดอยู่ (ใช้ใน [สาธิต] เท่านั้น; Lab ไม่ใช้ systemctl)";; *) wn "ไม่มี systemd — ไม่เป็นไร เส้นทาง user-space ไม่ใช้ systemctl";; esac
ports=(${NGINX_HTTP_PORT:-8080} ${NGINX_TLS_PORT:-8443} ${NGINX_REDIRECT_PORT:-8081} 3000)
for p in "${ports[@]}"; do ss -ltn "sport = :$p" 2>/dev/null | awk 'NR>1' | grep -q . && no "พอร์ต $p ถูกใช้อยู่ — ใช้ preflight_ports.sh ดูเจ้าของ แล้วปิดหรือเปลี่ยนด้วย NGINX_HTTP_PORT/NGINX_TLS_PORT" || ok "พอร์ต $p ว่าง"; done
if [ "$W" != b ]; then
  for c in "nginx -v" "php-fpm8.4 -v" "composer --version" "php -v" "node --version" "mkcert -version" "python3 --version"; do o=$($c 2>&1 | head -1); [ -n "$o" ] && ! echo "$o" | grep -qi "not found" && ok "$c -> $o" || no "$c ไม่พบ (ติดตั้งเองครั้งเดียว: sudo bash setup/install-lab-tools.sh)"; done
  (pg_isready -q -h 127.0.0.1 -p 5432 2>/dev/null || (exec 3<>/dev/tcp/127.0.0.1/5432) 2>/dev/null) && ok "PostgreSQL ที่ 127.0.0.1:5432 ต่อได้" || no "ต่อ 127.0.0.1:5432 ไม่ได้ — ติดตั้งครั้งเดียว: sudo bash setup/install-postgres18.sh (ถ้าติดตั้งแล้วแต่ WSL ไม่มี systemd: sudo service postgresql start)"
  if [ -s "$HOME/lab18-db.txt" ]; then
    PW=$(sed -n 's/^DB_PASSWORD=//p' "$HOME/lab18-db.txt"); DBN=$(sed -n 's/^DB_DATABASE=//p' "$HOME/lab18-db.txt"); DBU=$(sed -n 's/^DB_USERNAME=//p' "$HOME/lab18-db.txt")
    PGPASSWORD=$PW psql -X -h 127.0.0.1 -U "$DBU" -d "$DBN" -tAc "select 1" 2>/dev/null | grep -q 1 && ok "ล็อกอินฐาน $DBN ด้วย role $DBU ได้ (ค่าจาก ~/lab18-db.txt)" || no "ล็อกอินฐานของ Lab ด้วยค่าใน ~/lab18-db.txt ไม่ได้ — รัน bash setup/create-lab-db.sh ใหม่ แล้วแก้ DB_PASSWORD ใน .env ให้ตรง"
  else wn "ยังไม่มี ~/lab18-db.txt — สร้างฐานของ Lab ด้วย bash setup/create-lab-db.sh (Codespaces สร้างให้อัตโนมัติ)"; fi
  [ -f "$HERE/app-release.tar.gz" ] && [ -f "$HERE/web-dist.tar.gz" ] && (cd "$HERE" && sha256sum -c SHA256SUMS >/dev/null 2>&1) && ok "แพ็กเกจแจก (app-release/web-dist) sha256 ตรงตาม SHA256SUMS" || wn "ไม่พบหรือไม่ตรง SHA256SUMS ของ app-release.tar.gz และ web-dist.tar.gz"
fi
if [ "$W" != a ]; then
  v=$(docker version --format '{{.Server.Version}}' 2>&1 | head -1); echo "$v" | grep -qE '^[0-9]+\.' && ok "docker server $v" || no "docker ใช้ไม่ได้: $v (ผู้ใช้ต้องอยู่ในกลุ่ม docker — กลุ่มนี้ให้สิทธิ์ระดับ root ของโฮสต์นั้น: ห้ามแชร์ daemon ระหว่างคนที่ไม่ไว้ใจกัน)"
  docker compose version 2>&1 | head -1 | grep -q 'version' && ok "$(docker compose version 2>&1 | head -1)" || no "ไม่มี docker compose v2"
  id -nG | tr ' ' '\n' | grep -qx docker && ok "ผู้ใช้อยู่ในกลุ่ม docker" || wn "ผู้ใช้ไม่อยู่ในกลุ่ม docker (ถ้าใช้ rootless/Desktop อาจไม่จำเป็น)"
  . "$HERE/docker/release-manifest.env" 2>/dev/null && for v in IMAGE_PHP IMAGE_NGINX IMAGE_POSTGRES IMAGE_COMPOSER; do img=${!v}; docker image inspect "$img" >/dev/null 2>&1 && ok "image พร้อม: ${img%%@*}" || wn "ยังไม่มี image ${img%%@*} (pull ล่วงหน้าหรือ docker load — Docker Hub จำกัด 100 ครั้ง/6 ชม./IP)"; done
  (exec 3<>/dev/tcp/region1.v2.argotunnel.com/7844) 2>/dev/null && ok "ขาออก 7844/TCP ถึง Cloudflare ได้ (ทางหนึ่งที่ cloudflared ใช้ อีกทางคือ UDP/QUIC)" || wn "ขาออก 7844/TCP ไม่ได้ (UDP/QUIC อาจยังได้ ลอง tunnel จริงก่อน) — ถ้า tunnel ไม่ขึ้น ใช้หลักฐานเทียบเท่า HTTPS ในเครื่องแทน tunnel"
fi
echo "CHECK-LAB: FAIL=$F WARN=$WARN"; [ $F = 0 ]
