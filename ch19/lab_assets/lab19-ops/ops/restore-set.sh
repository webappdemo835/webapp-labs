#!/usr/bin/env bash
# restore-set.sh SETDIR NEW_DB NEW_APP_STORAGE_DIR — (ไม่มีโหมด in-place: กู้ลงฐานใหม่เท่านั้น แล้วค่อยสลับแอปไปใช้ฐานใหม่ — B21) กู้ recovery set ลงฐานใหม่ + โฟลเดอร์ไฟล์แนบใหม่ แล้วตรวจ checksum ทุกไฟล์
# ต้องตั้ง PGHOST PGPORT PGUSER ของบทบาทเจ้าของฐาน (PGDATABASE ใช้ NEW_DB) ; ฐาน NEW_DB ต้องอยู่ใน allowlist (preflight-db.sh) ก่อนกู้
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); set_=${1:?SETDIR}; db=${2:?NEW_DB}; dest=${3:?DEST}; PG_RESTORE="${PG_RESTORE:-pg_restore}"
(cd "$set_" && sha256sum -c recovery-set.sha256)
PGDATABASE=$db "$here/preflight-db.sh"
PGDATABASE=$db "$here/pg-version-check.sh" --restore "$(ls "$set_"/*.dump | head -1)"
# ด่านฐานปลายทางต้องว่าง: มีตารางใด ๆ อยู่แล้ว = ปฏิเสธก่อนเริ่มกู้ (ไม่มีโหมดกู้ทับ) ; ตรวจด้วยบทบาทเดียวกับที่จะกู้
ntab=$(PGDATABASE=$db "${PSQL:-psql}" -X -A -t -w -v ON_ERROR_STOP=1 -c "select count(*) from pg_class c join pg_namespace n on n.oid=c.relnamespace where c.relkind in ('r','p','v','m','S','f') and n.nspname not in ('pg_catalog','information_schema','pg_toast')" | tr -d '\r') || { echo "REFUSED: อ่านสถานะฐาน $db ไม่ได้ — ไม่กู้" >&2; exit 73; }
[ "$ntab" = 0 ] || { echo "REFUSED: ฐาน $db ไม่ว่าง (มีอ็อบเจกต์ $ntab รายการ) — กู้ลงฐานใหม่ที่ว่างเท่านั้น ไม่กู้ทับ" >&2; exit 73; }
$PG_RESTORE -w -h "$PGHOST" -p "$PGPORT" -U "$PGUSER" -d "$db" --single-transaction --no-owner "$set_"/*.dump
mkdir -p "$dest"; tar -xzf "$set_/attachments.tgz" -C "$dest"
(cd "$dest/private" && sha256sum -c "$set_/files.sha256" | sed 's/^/  /' | tail -4)
