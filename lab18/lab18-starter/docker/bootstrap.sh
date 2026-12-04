#!/bin/bash
# สร้าง .env/.env.db (ความลับสุ่ม ไม่เข้า Git/image) แล้ว bootstrap ครั้งแรก — รันซ้ำได้ ไม่สร้างความลับใหม่ทับของเดิม
# R3: วัด gateway ของเครือข่าย backend ตอนรัน (ไม่ตรึง subnet), ค่า IMAGE_* มาจาก release-manifest.env, ล้มแล้วหยุดพร้อมข้อความ (ไม่รายงานสำเร็จ ไม่ลบ volume)
set -euo pipefail
cd "$(dirname "$0")"
PROJECT="${COMPOSE_PROJECT_NAME:-$(basename "$PWD" | tr 'A-Z' 'a-z' | tr -c 'a-z0-9\n_-' '_')}"
export COMPOSE_PROJECT_NAME="$PROJECT"
rnd(){ openssl rand -hex 12; }
setenv(){ # setenv KEY VALUE  (แทนที่หรือต่อท้ายใน .env)
  if grep -q "^$1=" .env; then sed -i "s#^$1=.*#$1=$2#" .env; else echo "$1=$2" >> .env; fi; }
die(){ echo "bootstrap: หยุด — $*" >&2; exit 1; }
if [ ! -f .env ]; then
  umask 077
  cat > .env <<EOF
APP_NAME=taskboard
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=http://127.0.0.1:8080
LOG_LEVEL=info
DB_CONNECTION=pgsql
DB_PORT=5432
DB_DATABASE=ch18_app
DB_USERNAME=ch18_app
DB_PASSWORD=$(rnd)
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
SESSION_DOMAIN=null
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8080
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=log
RATE_LIMIT_IP=1000
RATE_LIMIT_API=1000
RATE_LIMIT_LOGIN=50
RATE_LIMIT_LOGIN_IP=200
DEMO_PASSWORD=$(rnd)
EOF
  cat > .env.db <<EOF
POSTGRES_USER=pgadmin
POSTGRES_PASSWORD=$(rnd)
APP_DB_NAME=ch18_app
APP_DB_USER=ch18_app
APP_DB_PASSWORD=$(grep '^DB_PASSWORD=' .env | cut -d= -f2)
EOF
fi
# ค่า IMAGE_* = สำเนาจาก release-manifest.env (แหล่งเดียว) + ชื่อโปรเจกต์ + ไฟล์ compose
sed -i '/^IMAGE_[A-Z]*=/d;/^COMPOSE_PROJECT_NAME=/d' .env
grep '^IMAGE_' release-manifest.env >> .env
setenv COMPOSE_PROJECT_NAME "$PROJECT"
# GitHub Codespaces: เบราว์เซอร์เข้าผ่าน https://<ชื่อ codespace>-8080.<โดเมน forward> ซึ่งต้องอยู่ใน origin ที่ Sanctum ยอมให้ล็อกอินด้วยคุกกี้ (ไม่ตั้งนอก Codespaces)
if [ -n "${CODESPACE_NAME:-}" ]; then
  CS_HOST="${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
  setenv SANCTUM_STATEFUL_DOMAINS "127.0.0.1:8080,$CS_HOST"
  echo "bootstrap: Codespaces — เพิ่ม $CS_HOST ใน SANCTUM_STATEFUL_DOMAINS (ให้ล็อกอินผ่าน URL ของพอร์ตที่ forward ได้)"
fi
# วัด gateway ของเครือข่าย backend: สร้างเครือข่ายก่อน (ยังไม่เริ่มตู้) แล้วอ่านที่อยู่จริงที่ Docker กำหนด
[ -n "$(grep -s '^TRUSTED_PEER=' .env)" ] || echo "TRUSTED_PEER=pending" >> .env
docker compose up --no-start db >/dev/null
GW=$(docker network inspect "${PROJECT}_backend" --format '{{(index .IPAM.Config 0).Gateway}}')
[ -n "$GW" ] || die "อ่าน gateway ของเครือข่าย ${PROJECT}_backend ไม่ได้"
setenv TRUSTED_PEER "$GW"; setenv TRUSTED_PROXIES "$GW"
echo "bootstrap: gateway ของเครือข่าย backend = $GW (วัดตอนรัน; ใช้เป็นเพียร์ที่ไว้ใจเพียงที่อยู่เดียว)"
docker compose up -d db
ok=0
for i in $(seq 1 30); do
  st=$(docker compose ps --all --format '{{.Health}}|{{.State}}' db)
  [ "$st" = "healthy|running" ] && { ok=1; break; }
  case "$st" in *"|exited"*) break;; esac
  sleep 2
done
if [ "$ok" != 1 ]; then
  echo "---- ท้าย log ของ db ----" >&2; docker compose logs --tail 15 db >&2 || true
  die "db ไม่ healthy (สถานะ: $st) — init script อาจล้ม ตรวจ log ด้านบน; ไม่ลบ volume ให้เอง. ถ้าเป็นสำเนาทดลอง: docker compose down -v แล้วรัน ./bootstrap.sh ใหม่ (image จะข้าม init เมื่อมีข้อมูลเดิมอยู่)"
fi
docker compose run --rm app php artisan migrate --force --no-interaction
docker compose run --rm app php artisan db:seed --class=BootstrapSeeder --force --no-interaction
docker compose up -d
echo "bootstrap: เสร็จ — docker compose ps ต้องเห็น 3 บริการ healthy"
