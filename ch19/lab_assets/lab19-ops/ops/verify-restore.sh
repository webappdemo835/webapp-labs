#!/usr/bin/env bash
# verify-restore.sh — ตรวจข้อมูลหลังกู้ (แยกจาก checksum ของไฟล์ dump): จำนวนแถวต่อตาราง + hash รวมต่อตารางโดยเรียงด้วย id คงที่ + ไฟล์แนบที่แถวอ้างถึงมีจริง
# ใช้กับ PGDATABASE ที่ต้องการตรวจ; พิมพ์บรรทัด "ตาราง แถว hash"; APP_DIR (ถ้ามี) ใช้ตรวจไฟล์แนบ
set -euo pipefail
PSQL="${PSQL:-psql}"
for t in users projects tasks attachments; do
  $PSQL -X -A -t -F' ' -w -c "select '$t', count(*), coalesce(md5(string_agg(x::text, '|' order by x.id)), '-') from $t x" | tr -d '\r'
done
if [ -n "${APP_DIR:-}" ]; then
  miss=0; while IFS= read -r p; do [ -f "$APP_DIR/storage/app/private/$p" ] || { echo "ไฟล์แนบหาย: $p"; miss=$((miss+1)); }; done < <($PSQL -X -A -t -w -c "select path from attachments" | tr -d '\r')
  echo "ไฟล์แนบที่แถวอ้างถึงแต่ไม่มีไฟล์: $miss"
fi
