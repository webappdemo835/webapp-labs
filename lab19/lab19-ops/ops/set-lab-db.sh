#!/usr/bin/env bash
# set-lab-db.sh API_DIR DBNAME ROLE — ตั้ง DB_* ใน API_DIR/.env ให้ชี้ฐาน DBNAME ของบทบาท ROLE (host 127.0.0.1 พอร์ต 5432) รหัสผ่านอ่านจาก PGPASSFILE โดยไม่พิมพ์ออกหน้าจอ
# แล้วลบ DB_URL ใน .env (ถ้ามี) และ config:clear — ใช้ใน B15 (ครั้งแรก) และ B21 (สลับไปฐานที่กู้)
set -eu
here=$(cd "$(dirname "$0")" && pwd); api=${1:?API_DIR}; db=${2:?DBNAME}; role=${3:?ROLE}; pw=$("$here/db-password.sh" "$db" "$role")
env="$api/.env"; [ -f "$env" ] || { echo "ไม่พบ $env" >&2; exit 1; }
setv() { if grep -q "^$1=" "$env"; then sed -i "s|^$1=.*|$1=$2|" "$env"; else echo "$1=$2" >> "$env"; fi; }
setv DB_CONNECTION pgsql; setv DB_HOST 127.0.0.1; setv DB_PORT 5432; setv DB_DATABASE "$db"; setv DB_USERNAME "$role"; setv DB_PASSWORD "$pw"
sed -i '/^DB_URL=/d' "$env"; chmod 600 "$env"; (cd "$api" && php artisan config:clear >/dev/null)
echo "ตั้ง $env แล้ว: DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE=$db DB_USERNAME=$role (ไม่พิมพ์รหัสผ่าน) และ config:clear"
