#!/usr/bin/env bash
# pg-version-check.sh [--restore DUMPFILE] — ตรวจรุ่นเครื่องมือกับเซิร์ฟเวอร์ตามเอกสาร PostgreSQL 18 (SOURCES แถว 30, 62: pg_dump; แถว 31, 63: pg_restore)
#   (ก) โหมดสำรอง (ไม่ใส่ --restore): pg_dump "cannot dump from PostgreSQL servers newer than its own major version" -> รุ่นหลักของ $PG_DUMP ต้อง >= รุ่นเซิร์ฟเวอร์ต้นทาง
#       (pg_dump dump จากเซิร์ฟเวอร์เก่ากว่าตัวเองได้)
#   (ข) โหมดกู้ (--restore DUMPFILE): เอกสารไม่ได้กำหนดเงื่อนไขรุ่นของ pg_restore เอง; สิ่งที่เอกสารระบุคือ "output of pg_dump can be expected to load into server versions newer than pg_dump's version"
#       และ "not guaranteed ... loaded into a server of an older major version" -> อ่านรุ่น pg_dump ที่สร้างไฟล์จากหัวไฟล์ (pg_restore -l) แล้วปฏิเสธเมื่อเซิร์ฟเวอร์ปลายทางรุ่นหลักเก่ากว่า; รุ่นของ $PG_RESTORE แสดงไว้เพื่อข้อมูลเท่านั้น
# ใช้: PGHOST PGPORT PGUSER PGDATABASE ตั้งไว้ แล้ว ./pg-version-check.sh   (PG_DUMP / PG_RESTORE = คำสั่งที่จะใช้ ถ้าไม่ตั้งใช้จาก PATH); psql สำหรับ SQL ธรรมดาใช้รุ่นเก่ากว่าได้
set -u
PSQL="${PSQL:-psql}"; PG_DUMP="${PG_DUMP:-pg_dump}"; PG_RESTORE="${PG_RESTORE:-pg_restore}"
srv=$($PSQL -X -A -t -w -c "show server_version_num" | tr -d '\r'); srv=$((srv/10000))
if [ "${1:-}" = "--restore" ]; then
  f=${2:?DUMPFILE}
  made=$($PG_RESTORE -l "$f" | sed -n 's/^;[[:space:]]*Dumped by pg_dump version:[[:space:]]*\([0-9]*\).*/\1/p' | head -1)
  [ -n "$made" ] || { echo "REFUSED: อ่านรุ่น pg_dump จากหัวไฟล์ $f ไม่ได้" >&2; exit 78; }
  if [ "$srv" -lt "$made" ]; then echo "REFUSED: ไฟล์สำรองสร้างโดย pg_dump รุ่น $made แต่เซิร์ฟเวอร์ปลายทางรุ่น $srv เก่ากว่า — เอกสาร PostgreSQL ไม่รับประกันว่ากู้ได้" >&2; exit 78; fi
  echo "OK: ไฟล์สำรองจาก pg_dump รุ่น $made -> เซิร์ฟเวอร์ปลายทางรุ่น $srv (ไม่เก่ากว่า); pg_restore = $($PG_RESTORE --version | grep -oE '[0-9]+(\.[0-9]+)?' | head -1) (แสดงไว้เฉยๆ)"; exit 0
fi
cli=$($PG_DUMP --version | grep -oE '[0-9]+' | head -1)
if [ "$cli" -lt "$srv" ]; then echo "REFUSED: pg_dump รุ่น $cli เก่ากว่าเซิร์ฟเวอร์รุ่น $srv — pg_dump dump จากเซิร์ฟเวอร์ที่ใหม่กว่าตัวเองไม่ได้; ใช้ pg_dump รุ่น >= $srv (เช่นจากภาพ postgres:$srv)" >&2; exit 78; fi
echo "OK: pg_dump รุ่น $cli, เซิร์ฟเวอร์รุ่น $srv"
