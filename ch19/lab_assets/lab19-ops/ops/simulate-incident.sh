#!/usr/bin/env bash
# simulate-incident.sh API_DIR BACKUP_ROOT — เหตุการณ์จำลองของ Lab B20 (ใช้ใน Lab เท่านั้น ห้ามใช้กับระบบจริง)
# ลบงานทั้งหมดในตาราง tasks ของฐานที่ Laravel ใช้จริง แล้วลบไฟล์แนบจริงหนึ่งไฟล์ (attachments/1/report.txt)
# ลำดับและด่าน: (1) preflight --export ผ่านจึงผูก PGHOST/PGPORT/PGDATABASE/PGUSER ตามที่ Laravel ใช้ (ไม่ผ่าน = หยุดก่อนแตะอะไร)
#   (2) ตรวจว่าค่าที่ผูกไม่ว่างและตรงรายการอนุญาตของ Lab (3) จดเวลาเหตุการณ์ UTC (4) psql ด้วย ON_ERROR_STOP — ล้ม = หยุด ไม่ลบไฟล์
#   (5) ลบไฟล์หลัง SQL สำเร็จเท่านั้น (6) จด t_declare = เวลาเริ่มของ "เวลากู้บริการ" ลงไฟล์ในโฟลเดอร์สำรอง
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); api=${1:?API_DIR}; bk=${2:?BACKUP_ROOT}; PSQL="${PSQL:-psql}"
[ -d "$api/storage/app/private/attachments" ] || { echo "ไม่พบ $api/storage/app/private/attachments — หยุด ไม่ทำอะไร" >&2; exit 1; }
pgenv=$("$here/preflight-laravel.sh" --export "$api") || { echo "เหตุการณ์จำลองไม่ทำงาน: preflight ไม่ผ่าน (ไม่แตะฐาน ไม่แตะไฟล์)" >&2; exit 78; }
eval "$pgenv"
for v in PGHOST PGPORT PGDATABASE PGUSER; do [ -n "${!v:-}" ] || { echo "ค่า $v ว่าง หลัง preflight — หยุด" >&2; exit 78; }; done
echo "เป้าหมายที่ผูกแล้ว: host=$PGHOST port=$PGPORT database=$PGDATABASE role=$PGUSER"
mkdir -p "$bk"; date -u +%Y-%m-%dT%H:%M:%S.%3NZ | tee "$bk/incident-time.txt"
printf 'delete from tasks;\n' | $PSQL -X -w -q -v ON_ERROR_STOP=1 || { echo "ลบแถวไม่สำเร็จ — ไม่ลบไฟล์แนบ หยุด" >&2; exit 1; }
rm -f "$api/storage/app/private/attachments/1/report.txt"
date +%s.%N > "$bk/t_declare"
echo "เหตุการณ์จำลองเสร็จ: ลบ tasks ทั้งหมดและไฟล์ attachments/1/report.txt แล้ว (ประกาศเหตุการณ์ = เริ่มจับเวลากู้บริการ)"
