#!/usr/bin/env bash
# db-password.sh DBNAME ROLE — พิมพ์รหัสผ่านของ (DBNAME, ROLE) จากไฟล์ PGPASSFILE (สิทธิ์ 600) สำหรับใช้ใน $(...) เท่านั้น: DB_PASSWORD=$(ops/db-password.sh ch19_lab ch19_lab_app)
# ห้ามเรียกโดยไม่ครอบด้วย $(...) หรือ ไปป์เข้า sed/ไฟล์ — จะพิมพ์รหัสผ่านลงหน้าจอ/ประวัติ
set -eu
f=${PGPASSFILE:?ต้องตั้ง PGPASSFILE}; [ "$(stat -c %a "$f")" = 600 ] || { echo "REFUSED: $f ต้องมีสิทธิ์ 600" >&2; exit 78; }
awk -F: -v d="${1:?DBNAME}" -v u="${2:?ROLE}" '$3==d && $4==u {print $5; found=1; exit} END{exit found?0:1}' "$f" || { echo "ไม่พบแถว db=$1 user=$2 ใน PGPASSFILE" >&2; exit 1; }
