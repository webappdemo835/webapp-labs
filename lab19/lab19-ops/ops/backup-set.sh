#!/usr/bin/env bash
# backup-set.sh APP_DIR OUTDIR — จุดกู้คืนชุดเดียว (recovery set): ฐานข้อมูล + ไฟล์แนบ ที่สอดคล้องกัน
# ลำดับ: preflight-laravel (--export: เป้าหมายเดียวกับ Laravel) -> ใส่โหมดบำรุงรักษา (หยุดรับ/เขียนงานใหม่ระหว่างสำรอง) -> pg_dump -Fc -> tar ไฟล์แนบ + files.sha256 (hash ต่อไฟล์)
#   -> artisan up -> recovery-point.json (เวลาเริ่ม/จบของแต่ละส่วน + sha256 + จำนวนไฟล์)
# pg_dump เห็นข้อมูล "ณ เวลาที่เริ่ม dump" (snapshot ตอนเริ่ม ไม่ใช่ตอนเขียนไฟล์เสร็จ) — จุดกู้คืนที่ใช้คิด RPO = db_snapshot_started
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); app=$(cd "${1:?APP_DIR}" && pwd); out=${2:?OUTDIR}; mkdir -p "$out"; PG_DUMP="${PG_DUMP:-pg_dump}"
# แอปที่ deploy แล้วมี config cache: ล้างก่อน preflight (นโยบาย: ห้ามตรวจ/ทำลายข้อมูลขณะมีแคช) และแคชคืนเมื่อจบ
cached=0; [ -f "$app/bootstrap/cache/config.php" ] && cached=1; (cd "$app" && php artisan config:clear >/dev/null)
pgenv=$("$here/preflight-laravel.sh" --export "$app") || { echo "สำรองไม่ได้: preflight ไม่ผ่าน (ไม่เปิดโหมดบำรุงรักษา ไม่แตะฐาน)" >&2; exit 78; }
eval "$pgenv"; "$here/pg-version-check.sh" >/dev/null
now() { date -u +%Y-%m-%dT%H:%M:%S.%3NZ; }
(cd "$app" && php artisan down --retry=60 >/dev/null 2>&1); echo "โหมดบำรุงรักษา: เปิด (งานใหม่ถูกปฏิเสธระหว่างสำรอง)"
trap '(cd "$app" && php artisan up >/dev/null 2>&1; [ "$cached" = 1 ] && php artisan config:cache >/dev/null 2>&1) || true' EXIT
t_db0=$(now); f="$out/${PGDATABASE}.dump"; $PG_DUMP -Fc -w -h "$PGHOST" -p "$PGPORT" -U "$PGUSER" -d "$PGDATABASE" -f "$f"; chmod 600 "$f"; t_db1=$(now)
t_f0=$(now); priv="$app/storage/app/private"; mkdir -p "$priv"
(cd "$priv" && find . -type f | sort | xargs -r sha256sum) > "$out/files.sha256"
tar -czf "$out/attachments.tgz" -C "$app/storage/app" private; chmod 600 "$out/attachments.tgz"; t_f1=$(now)
(cd "$out" && sha256sum "${PGDATABASE}.dump" attachments.tgz files.sha256 > recovery-set.sha256)
printf '{"db_snapshot_started":"%s","db_dump_finished":"%s","files_started":"%s","files_finished":"%s","attachment_files":%s,"dump_sha256":"%s","files_tgz_sha256":"%s"}\n' \
  "$t_db0" "$t_db1" "$t_f0" "$t_f1" "$(wc -l < "$out/files.sha256")" "$(sha256sum "$f" | cut -d' ' -f1)" "$(sha256sum "$out/attachments.tgz" | cut -d' ' -f1)" | tee "$out/recovery-point.json"
