# source lab-env.sh — ตั้งตัวแปรของ Lab ส่วน B (LAB_ENV=local, รหัสผ่านฐานผ่าน PGPASSFILE, client PostgreSQL รุ่น 18 ผ่านภาพ postgres:18.7-alpine)
# ใช้:  cd ~/lab19 && source ~/lab19-ops/lab-env.sh     (ตั้ง LAB19_REPO ถ้า repo ไม่ได้อยู่ที่ ~/lab19)
export LAB19_REPO=${LAB19_REPO:-$HOME/lab19}
set -o pipefail   # pipeline ที่ต่อด้วย tail/tee ไม่ซ่อนรหัสออกที่ล้ม
export LAB_ENV=local
export PGPASSFILE=${PGPASSFILE:-$HOME/.pgpass-lab19}
export PSQL=$LAB19_REPO/ops/pg18/psql PG_DUMP=$LAB19_REPO/ops/pg18/pg_dump PG_RESTORE=$LAB19_REPO/ops/pg18/pg_restore
echo "LAB_ENV=$LAB_ENV PGPASSFILE=$PGPASSFILE (สิทธิ์ $(stat -c %a "$PGPASSFILE" 2>/dev/null || echo ไม่พบไฟล์)); client = postgres:18.7-alpine"
