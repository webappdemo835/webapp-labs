#!/usr/bin/env bash
# rollback.sh — ย้อนรุ่นล่าสุดกลับ `previous` (สถานการณ์ของ Lab: รุ่นใหม่มี migration ย้อนได้; ไม่ใช่กฎสากล — ถ้า schema เข้ากับโค้ดเก่าได้ ให้พิจารณา application-only rollback / roll forward ก่อน)
# R3: preflight เห็น environment เดียวกับ artisan (ไม่มี env -u) — DB_*/DB_URL/PG* ของผู้เรียกที่ต่างจาก shared/.env = ปฏิเสธ
# ลำดับ: lock -> ใส่โหมดบำรุงรักษาที่รุ่นปัจจุบัน (หยุดรับ/เขียนงานใหม่) -> config:clear -> preflight-laravel -> เทียบชื่อ migration ใน MIGRATIONS_APPLIED กับ N รายการล่าสุดในตาราง migrations
#        (ไม่ตรง = ปฏิเสธ exit 71 ไม่ย้อนอัตโนมัติ) -> migrate:rollback --step=N -> สลับ current -> เริ่มเซิร์ฟเวอร์ -> artisan up -> smoke 5 ข้อ
#        smoke ผ่านจึงประกาศ ROLLED_BACK ; ล้ม = ROLLBACK_FAILED + กลับเข้าโหมดบำรุงรักษา exit 3 (ไม่ประกาศว่ากู้แล้ว)
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); root=${DEPLOY_ROOT:?}; port=${PORT:-8190}; wport=$((port+1))
exec 9>"$root/.deploy.lock"; flock -n 9 || { echo "REFUSED: มีการ deploy/rollback อื่นกำลังทำงาน"; exit 75; }
cur=$(readlink -f "$root/current"); prev=$(readlink -f "$root/previous") || { echo "ไม่มีรุ่นก่อนหน้า"; exit 1; }
n=$(wc -l < "$cur/MIGRATIONS_APPLIED"); echo "ย้อนจาก $(basename "$cur") ไป $(basename "$prev"); migration ที่รุ่นนี้เพิ่ม $n รายการ"
cd "$cur/api"; echo ROLLING_BACK > "$cur/STATE"
php artisan down --retry=60 >/dev/null 2>&1 || true; echo "  1) ใส่โหมดบำรุงรักษา (หยุดรับงานใหม่) ที่รุ่นปัจจุบัน"
php artisan config:clear >/dev/null
PGPASSWORD=$DB_PASSWORD LAB_ENV=$LAB_ENV "$here/preflight-laravel.sh" "$cur/api" 2>&1 | sed 's/^/  2) /' || { echo ROLLBACK_REFUSED > "$cur/STATE"; echo "สถานะ: ROLLBACK_REFUSED (preflight) — ระบบยังอยู่ในโหมดบำรุงรักษา"; exit 78; }
if [ "$n" -gt 0 ]; then
  # preflight ผ่านแล้วข้างบน (เหตุผลที่ปฏิเสธพิมพ์ไว้แล้ว) — ที่นี่ตรวจ exit status ของ --export ก่อน eval เสมอ
  pgenv=$(PGPASSWORD=$DB_PASSWORD LAB_ENV=$LAB_ENV "$here/preflight-laravel.sh" --export "$cur/api" 2>/dev/null) || { echo ROLLBACK_REFUSED > "$cur/STATE"; echo "สถานะ: ROLLBACK_REFUSED (preflight --export) — ระบบยังอยู่ในโหมดบำรุงรักษา"; exit 78; }
  eval "$pgenv"
  want=$(sort "$cur/MIGRATIONS_APPLIED"); have=$(PGPASSWORD=$DB_PASSWORD ${PSQL:-psql} -X -A -t -w -c "select migration from migrations order by id desc limit $n" | tr -d '\r' | sort)
  if [ "$want" != "$have" ]; then
    echo ROLLBACK_REFUSED > "$cur/STATE"; echo "REFUSED: ชื่อ migration ของรุ่นนี้ไม่ตรงกับ $n รายการล่าสุดในฐาน (มีการเปลี่ยนหลัง deploy) — ไม่ย้อนอัตโนมัติ"
    echo "  คาด: $(echo $want | tr '\n' ' ')"; echo "  ในฐาน: $(echo $have | tr '\n' ' ')"; echo "สถานะ: ROLLBACK_REFUSED — ระบบยังอยู่ในโหมดบำรุงรักษา; ตรวจ migrate:status แล้วตัดสินใจเอง"; exit 71
  fi
  echo "  3) ชื่อ migration ตรงกับ $n รายการล่าสุดในฐาน"
  php artisan migrate:status --no-ansi | tail -3 | sed 's/^/  ก่อน: /'
  "$here/artisan-safe.sh" "$cur/api" migrate:rollback --step="$n" --force --no-ansi | tail -3   # ผ่านด่านอีกครั้งด้วย environment เดียวกับ artisan (ไม่ซ่อน DB_* ของผู้เรียก)
  php artisan migrate:status --no-ansi | tail -3 | sed 's/^/  หลัง: /'
fi
ln -sfn "releases/$(basename "$prev")" "$root/current.new"; mv -Tf "$root/current.new" "$root/current"
kill "$(cat "$root/server.pid")" 2>/dev/null || true; kill "$(cat "$root/web.pid")" 2>/dev/null || true; sleep 1
(cd "$root/current/api/public" && exec php -S "127.0.0.1:$port" > "$root/server.log" 2>&1 9>&-) & echo $! > "$root/server.pid"
(cd "$root/current/web-dist" && exec php -S "127.0.0.1:$wport" > "$root/web.log" 2>&1 9>&-) & echo $! > "$root/web.pid"; sleep 2
echo "current -> $(basename "$(readlink "$root/current")")"
(cd "$root/current/api" && php artisan up >/dev/null 2>&1)
if "$here/smoke.sh" "http://127.0.0.1:$port" "http://127.0.0.1:$wport" "$root/current/web-dist" "$root/current/api"; then echo ROLLED_BACK > "$cur/STATE"; echo "สถานะ: ROLLED_BACK — smoke ผ่าน ประกาศกู้คืนได้"; else
  echo ROLLBACK_FAILED > "$cur/STATE"; (cd "$root/current/api" && php artisan down --retry=60 >/dev/null 2>&1) || true
  echo "สถานะ: ROLLBACK_FAILED — smoke หลังย้อนล้ม; กลับเข้าโหมดบำรุงรักษา ไม่ประกาศว่ากู้คืนแล้ว (ต้องตรวจเอง/กู้จาก backup)"; exit 3; fi
