#!/usr/bin/env bash
# lab-migration-row.sh insert|delete API_DIR MIGRATION_NAME — Lab B23: แทรก/ลบแถวสังเคราะห์ batch=99 ในตาราง migrations (เฉพาะการทดลองของ Lab)
# ด่าน: ชื่อต้องขึ้นต้น 2099_ (ไม่ใช่ migration จริง); preflight --export ผ่านจึงผูก PG* ตามที่ Laravel ใช้ ; psql ใช้ ON_ERROR_STOP ;
#   delete ลบเฉพาะ migration = ชื่อเต็ม และ batch = 99 และต้องลบได้ 1 แถวพอดี — ไม่งั้นล้ม ห้ามใช้วิธีนี้ลบ migration จริงของระบบ
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); act=${1:?insert|delete}; api=${2:?API_DIR}; m=${3:?MIGRATION_NAME}; PSQL="${PSQL:-psql}"
case "$act" in insert|delete) ;; *) echo "ใช้: insert|delete" >&2; exit 64;; esac
[[ "$m" =~ ^2099_[0-9a-z_]+$ ]] || { echo "REFUSED: ชื่อ $m ไม่ใช่แถวสังเคราะห์ของ Lab (ต้องขึ้นต้น 2099_ และเป็น a-z 0-9 _)" >&2; exit 64; }
pgenv=$("$here/preflight-laravel.sh" --export "$api") || { echo "REFUSED: preflight ไม่ผ่าน ไม่แตะฐาน" >&2; exit 78; }
eval "$pgenv"
for v in PGHOST PGPORT PGDATABASE PGUSER; do [ -n "${!v:-}" ] || { echo "ค่า $v ว่าง หลัง preflight — หยุด" >&2; exit 78; }; done
q() { printf '%s\n' "$1" | $PSQL -X -A -t -w -q -v ON_ERROR_STOP=1; }
before=$(q "select count(*) from migrations;")
if [ "$act" = insert ]; then q "insert into migrations(migration,batch) values ('$m',99);" >/dev/null
else n=$(q "with d as (delete from migrations where migration = '$m' and batch = 99 returning 1) select count(*) from d;" | tail -1)
  [ "$n" = 1 ] || { echo "ลบได้ $n แถว (ต้องเป็น 1) — ไม่ใช่แถวสังเคราะห์ของ Lab หรือไม่มีแถวนี้" >&2; exit 1; }; fi
echo "$act ที่ database=$PGDATABASE: แถวใน migrations $before -> $(q 'select count(*) from migrations;')"
