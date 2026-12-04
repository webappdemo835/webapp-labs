#!/usr/bin/env bash
# backup-files.sh APP_DIR OUTDIR — สำรองสิ่งที่ pg_dump ไม่ครอบคลุม: ไฟล์แนบ (storage/app/private) ; .env เก็บแยกในที่ปลอดภัย ไม่รวมในไฟล์นี้
set -euo pipefail
app=${1:?APP_DIR}; out=${2:?OUTDIR}; mkdir -p "$out"; f="$out/attachments_$(date -u +%Y%m%dT%H%M%SZ).tgz"
tar -czf "$f" -C "$app/storage/app" private; chmod 600 "$f"; (cd "$out" && sha256sum "$(basename "$f")" | tee "$(basename "$f").sha256")
