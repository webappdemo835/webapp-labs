#!/usr/bin/env bash
# preflight-db.sh — ด่านก่อนคำสั่งที่ลบ/เขียนทับข้อมูล (migrate:fresh, DELETE, pg_restore --clean, drop)
# ใช้:  PGHOST=.. PGPORT=.. PGDATABASE=.. PGUSER=.. PGPASSWORD=.. LAB_ENV=ci ./preflight-db.sh && php artisan migrate:fresh
# ผ่าน = exit 0; ไม่ผ่าน = exit 78 พร้อมเหตุผล (ไม่มีคำสั่ง SQL ที่แก้ข้อมูลถูกส่งเลย)
# รหัสผ่าน: ใช้ PGPASSFILE (~/.pgpass สิทธิ์ 600) เป็นหลัก; PGPASSWORD ใช้เฉพาะค่าเดโมในหลักฐานนี้
set -u
HERE="$(cd "$(dirname "$0")" && pwd)"
ALLOW="${LAB_ALLOW_FILE:-$HERE/lab-db-allow.txt}"
PSQL="${PSQL:-psql}"
refuse() { echo "PREFLIGHT REFUSED: $1" >&2; exit 78; }
env_name="${LAB_ENV:-}"; host="${PGHOST:-}"; port="${PGPORT:-}"; db="${PGDATABASE:-}"; role="${PGUSER:-}"
[ -n "$env_name" ] || refuse "ไม่ได้ตั้ง LAB_ENV (ci|local)"
[ "$env_name" != production ] && [ "${APP_ENV:-}" != production ] || refuse "environment = production"
for v in host port db role; do [ -n "${!v}" ] || refuse "ไม่ได้ตั้ง $v (ห้ามใช้ค่าเริ่มต้นของ psql)"; done
case "$host" in 127.0.0.1|localhost) ;; *) refuse "host=$host (อนุญาตเฉพาะเครื่องนี้)";; esac
grep -Eqs "^${env_name}[[:space:]]+${host}[[:space:]]+${port}[[:space:]]+${db}[[:space:]]+${role}([[:space:]]|$)" "$ALLOW" \
  || refuse "ชุด env=$env_name host=$host port=$port db=$db role=$role ไม่อยู่ใน $(basename "$ALLOW")"
# ถามฐานที่ต่อจริง ไม่เชื่อค่าที่ตั้งไว้อย่างเดียว
row=$("$PSQL" -X -A -t -F'|' -h "$host" -p "$port" -U "$role" -d "$db" -w -v ON_ERROR_STOP=1 \
  -c "select current_database(), current_user, (select rolsuper from pg_roles where rolname=current_user), current_setting('server_version_num')::int/10000" 2>&1 | tr -d '\r') \
  || refuse "ต่อฐานไม่ได้: $row"
IFS='|' read -r rdb rusr rsuper rmajor <<<"$row"
[ "$rdb" = "$db" ] && [ "$rusr" = "$role" ] || refuse "ต่อจริงได้ db=$rdb user=$rusr ไม่ตรงที่ตั้ง"
[ "$rsuper" = f ] || refuse "role $rusr เป็น superuser"
echo "PREFLIGHT OK: env=$env_name host=$host port=$port db=$rdb role=$rusr superuser=no server_major=$rmajor"
