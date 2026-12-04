#!/usr/bin/env bash
# backup.sh OUTDIR — สำรองฐานข้อมูล (logical backup เท่านั้น) ด้วยบทบาทเจ้าของฐาน (ไม่ใช่ superuser)
# ต้องตั้ง: LAB_ENV PGHOST PGPORT PGDATABASE PGUSER และรหัสผ่านผ่าน PGPASSFILE (สิทธิ์ 600) ; PG_DUMP/PSQL ถ้าไม่ใช่ค่าใน PATH
# ไม่ครอบคลุม: ไฟล์แนบ (storage/app/private), .env/APP_KEY, roles/grants ของคลัสเตอร์ — สำรองแยก (ดู backup-files.sh)
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); out=${1:?OUTDIR}; mkdir -p "$out"; PG_DUMP="${PG_DUMP:-pg_dump}"
"$here/preflight-db.sh" >/dev/null; "$here/pg-version-check.sh"
f="$out/${PGDATABASE}_$(date -u +%Y%m%dT%H%M%SZ).dump"
$PG_DUMP -Fc -w -h "$PGHOST" -p "$PGPORT" -U "$PGUSER" -d "$PGDATABASE" -f "$f"; chmod 600 "$f"
(cd "$out" && sha256sum "$(basename "$f")" | tee "$(basename "$f").sha256")
echo "BACKUP_FILE=$f"
