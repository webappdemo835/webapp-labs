#!/usr/bin/env bash
# preflight-laravel.sh [--export] [API_DIR] — ตรวจ "การเชื่อมต่อฐานข้อมูลที่ Laravel ใช้จริง" ก่อนคำสั่งทำลายข้อมูลทุกชนิด
#   (migrate:fresh, migrate:rollback, db:wipe, composer reset-db, pg_restore --clean, DELETE ...)
# 1) ปฏิเสธเมื่อมี DB_URL (ใน environment หรือ .env) — URL ทับ host/port/database ได้
# 1b) (R3) ปฏิเสธเมื่อ DB_CONNECTION/DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD ใน environment ของผู้เรียกต่างจาก .env
# 2) ปฏิเสธเมื่อมี config cache (bootstrap/cache/config.php) — ค่าที่แคชไว้อาจไม่ตรง .env/environment ปัจจุบัน; ต้อง `php artisan config:clear` ก่อน
# 3) ถาม Laravel เองด้วย `php artisan tinker --execute` ว่า config('database.connections.pgsql') host/port/database/username คืออะไร (นับ environment ภายนอก > .env)
# 4) ถ้าผู้เรียกตั้ง PGHOST/PGPORT/PGDATABASE/PGUSER ไว้ ต้องตรงกับที่ Laravel ใช้ (ไม่ตรง = ปฏิเสธ); ส่งค่าเดียวกันให้ preflight-db.sh (allowlist + ถามฐานที่ต่อจริง)
# --export: พิมพ์ export PG*=... ที่ตรวจแล้ว เพื่อให้ psql/pg_dump/pg_restore ใช้เป้าหมายเดียวกับ Laravel:  eval "$(ops/preflight-laravel.sh --export api)"
set -u
HERE="$(cd "$(dirname "$0")" && pwd)"
mode=check; [ "${1:-}" = "--export" ] && { mode=export; shift; }
api=$(cd "${1:-.}" && pwd)
refuse() { echo "PREFLIGHT-LARAVEL REFUSED: $1" >&2; exit 78; }
[ -z "${DB_URL:-}" ] || refuse "DB_URL ตั้งใน environment (URL ทับ host/port/database)"
if [ -f "$api/.env" ] && grep -Eq '^[[:space:]]*DB_URL=.+' "$api/.env"; then refuse "DB_URL อยู่ใน .env"; fi
# R3: ตัวแปร DB_* ใน environment ของผู้เรียกต้องตรงกับ .env (shared/.env) — ค่าที่ตั้งค้างใน shell ที่ต่างจาก .env = ปฏิเสธ (ไม่พิมพ์ค่า)
for v in DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
  if [ -n "${!v+x}" ]; then
    envval=""; [ -f "$api/.env" ] && envval=$(grep -E "^[[:space:]]*$v=" "$api/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")
    [ "${!v}" = "$envval" ] || refuse "$v ตั้งใน environment ของผู้เรียก และต่างจาก $(basename "$api")/.env (เทียบแล้วไม่ตรง; ไม่พิมพ์ค่า) — unset $v หรือแก้ .env ให้ตรง"
  fi
done
[ ! -f "$api/bootstrap/cache/config.php" ] || refuse "มี config cache ($api/bootstrap/cache/config.php) — รัน php artisan config:clear ก่อน"
eff=$(cd "$api" && php artisan tinker --execute 'echo implode("|", [config("database.default"), config("database.connections.pgsql.host"), config("database.connections.pgsql.port"), config("database.connections.pgsql.database"), config("database.connections.pgsql.username"), (string) config("database.connections.pgsql.url")]);' 2>/dev/null | tail -1 | tr -d '\r')
IFS='|' read -r conn lhost lport ldb luser lurl <<<"$eff"
[ "$conn" = pgsql ] || refuse "database.default = '$conn' (ต้องเป็น pgsql) [อ่านได้: $eff]"
[ -z "$lurl" ] || refuse "config('database.connections.pgsql.url') ไม่ว่าง"
for v in lhost lport ldb luser; do [ -n "${!v}" ] || refuse "Laravel ไม่มีค่า $v (อ่านได้: $eff)"; done
echo "Laravel ใช้จริง: host=$lhost port=$lport database=$ldb username=$luser (config cache: ไม่มี, DB_URL: ไม่มี)" >&2
for pair in "PGHOST:$lhost" "PGPORT:$lport" "PGDATABASE:$ldb" "PGUSER:$luser"; do
  n=${pair%%:*}; want=${pair#*:}; have="${!n:-}"
  [ -z "$have" ] || [ "$have" = "$want" ] || refuse "$n=$have แต่ Laravel ใช้ $want (เป้าหมายของ psql/pg_restore ต้องเป็นฐานเดียวกับ Laravel)"
done
PGHOST=$lhost PGPORT=$lport PGDATABASE=$ldb PGUSER=$luser "$HERE/preflight-db.sh" >&2 || exit $?
if [ "$mode" = export ]; then printf 'export PGHOST=%s PGPORT=%s PGDATABASE=%s PGUSER=%s\n' "$lhost" "$lport" "$ldb" "$luser"; fi
