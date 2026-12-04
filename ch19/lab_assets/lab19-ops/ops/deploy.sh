#!/usr/bin/env bash
# deploy.sh RELEASE.tgz — ติดตั้งรุ่นลงเซิร์ฟเวอร์จำลองในเครื่อง ($DEPLOY_ROOT/releases/<version>) แล้วสลับ symlink current
# ต้องมี env: DEPLOY_ROOT, DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD, LAB_ENV, และ commit ที่ผ่านด่านทดสอบ: TESTED_SHA (หรือ GITHUB_SHA ใน CI) — ไม่มี = ปฏิเสธ (exit 64)
# ไม่บังคับ: PORT (8190; เว็บ = PORT+1), SEED_DEMO=1 (ใส่ข้อมูลตั้งต้นเดโมเมื่อฐานไม่มีผู้ใช้ เพื่อให้ smoke ข้อ 4 ตรวจข้อมูลจริง — ไม่ใช้กับ production จริง)
# ลำดับ: lock -> checksum -> commit == TESTED_SHA -> run ตรง (ถ้าอยู่ใน CI) -> แตกไฟล์ -> composer --no-dev -> .env/storage ร่วม -> config:clear -> preflight-laravel (ค่าที่ Laravel ใช้จริง) -> config:cache
#        -> migrate (จดชื่อ migration ที่รุ่นนี้เพิ่ม) -> สลับ current -> เริ่มเซิร์ฟเวอร์ -> smoke 5 ข้อ
# สถานะ (ไฟล์ STATE ในโฟลเดอร์รุ่น): DEPLOYING -> LIVE | FAILED_BEFORE_SWITCH (ล้มก่อนสลับ: current ยังเป็นรุ่นเก่า) | FAILED_SMOKE (สลับแล้ว smoke ล้ม: ใส่โหมดบำรุงรักษา API=503 ไม่ประกาศว่ากู้แล้ว; ใช้ rollback.sh)
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); tgz=$(readlink -f "${1:?RELEASE.tgz}"); root=${DEPLOY_ROOT:?}; port=${PORT:-8190}; wport=$((port+1))
refuse() { echo "REFUSED: $1"; exit "$2"; }
mkdir -p "$root/releases" "$root/shared/storage"/{app/private,app/public,framework/{cache,sessions,views},logs}
exec 9>"$root/.deploy.lock"; flock -n 9 || refuse "มีการ deploy/rollback อื่นกำลังทำงาน" 75
(cd "$(dirname "$tgz")" && sha256sum -c "$(basename "$tgz").sha256")
manifest=$(tar -xzOf "$tgz" manifest.json)
field() { php -r '$m=json_decode($argv[1],true); echo $m[$argv[2]] ?? "";' "$manifest" "$1"; }
ver=$(field version); commit=$(field commit); run=$(field run); want=${TESTED_SHA:-${GITHUB_SHA:-}}
[ -n "$want" ] || refuse "ไม่ได้ระบุ TESTED_SHA/GITHUB_SHA (commit ที่ผ่านด่านทดสอบ)" 64
[ "$commit" = "$want" ] || refuse "artifact มาจาก commit ${commit:0:7} แต่ด่านทดสอบผ่านที่ commit ${want:0:7}" 65
if [ -n "${GITHUB_RUN_ID:-}" ] && [ "$run" != "$GITHUB_RUN_ID-${GITHUB_RUN_ATTEMPT:-1}" ]; then refuse "artifact มาจาก workflow run '$run' ไม่ใช่ run ปัจจุบัน '$GITHUB_RUN_ID-${GITHUB_RUN_ATTEMPT:-1}'" 72; fi
rel="$root/releases/$ver"; [ ! -e "$rel" ] || refuse "รุ่น $ver มีแล้ว (ไม่เขียนทับ: ออกรุ่นใหม่)" 66
mkdir "$rel"; echo DEPLOYING > "$rel/STATE"; tar -xzf "$tgz" -C "$rel"
mstat() { { php artisan migrate:status --no-ansi 2>/dev/null || true; } | { grep -E '^\s+[0-9]{4}_' || true; } | awk '{print $1, $NF}' | sort; }
record_applied() { { comm -13 "$rel/.migrations_before" <(cd "$rel/api" && mstat) || true; } | awk '{print $1}' > "$rel/MIGRATIONS_APPLIED"; }
trap 'rc=$?; if [ $rc != 0 ] && [ "$(cat "$rel/STATE" 2>/dev/null)" = DEPLOYING ]; then echo FAILED_BEFORE_SWITCH > "$rel/STATE"; [ -f "$rel/.migrations_before" ] && record_applied 2>/dev/null; echo "สถานะ: FAILED_BEFORE_SWITCH — current ยังเป็น $(basename "$(readlink "$root/current" 2>/dev/null || echo ไม่มี)"); migration ที่รุ่นนี้ลงไปแล้ว $(cat "$rel/MIGRATIONS_APPLIED" 2>/dev/null | wc -l) รายการ (ดู $rel/MIGRATIONS_APPLIED) — ตรวจ migrate:status ก่อนทำอะไรต่อ"; fi' EXIT
(cd "$rel/api" && composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader 2>&1 | tail -2)
setenv() { if grep -q "^$1=" "$root/shared/.env"; then sed -i "s|^$1=.*|$1=$2|" "$root/shared/.env"; else echo "$1=$2" >> "$root/shared/.env"; fi; }
if [ ! -f "$root/shared/.env" ]; then cp "$rel/api/.env.example" "$root/shared/.env"; chmod 600 "$root/shared/.env"; first=1; fi
setenv APP_ENV production; setenv APP_DEBUG false; setenv APP_URL "http://127.0.0.1:$port"
for k in DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do setenv $k "${!k}"; done
sed -i '/^DB_URL=/d' "$root/shared/.env"
rm -rf "$rel/api/storage"; ln -sfn "$(realpath --relative-to="$rel/api" "$root/shared/storage")" "$rel/api/storage"; ln -sfn "$(realpath --relative-to="$rel/api" "$root/shared/.env")" "$rel/api/.env"  # symlink แบบสัมพัทธ์: ย้ายโฟลเดอร์ทั้งชุดได้
cd "$rel/api"; [ "${first:-0}" = 1 ] && php artisan key:generate --force >/dev/null
php artisan config:clear >/dev/null
PGPASSWORD=$DB_PASSWORD LAB_ENV=$LAB_ENV "$here/preflight-laravel.sh" "$rel/api"
php artisan config:cache >/dev/null
mstat > "$rel/.migrations_before"
php artisan migrate --force --no-ansi | tail -3
record_applied
echo "migration ที่รุ่นนี้เพิ่ม: $(wc -l < "$rel/MIGRATIONS_APPLIED") รายการ"
old=$(readlink "$root/current" 2>/dev/null || true); [ -n "$old" ] && ln -sfn "$old" "$root/previous"
ln -sfn "releases/$ver" "$root/current.new"; mv -Tf "$root/current.new" "$root/current"; echo SWITCHED > "$rel/STATE"
[ ! -f "$root/server.pid" ] || kill "$(cat "$root/server.pid")" 2>/dev/null || true; [ ! -f "$root/web.pid" ] || kill "$(cat "$root/web.pid")" 2>/dev/null || true; sleep 1
(cd "$root/current/api/public" && exec php -S "127.0.0.1:$port" > "$root/server.log" 2>&1 9>&-) & echo $! > "$root/server.pid"
(cd "$root/current/web-dist" && exec php -S "127.0.0.1:$wport" > "$root/web.log" 2>&1 9>&-) & echo $! > "$root/web.pid"; sleep 2
echo "current -> $(basename "$(readlink "$root/current")")"
if [ "${SEED_DEMO:-0}" = 1 ] && [ "$(php artisan tinker --execute 'echo App\Models\User::count();' 2>/dev/null | tail -1)" = 0 ]; then php artisan db:seed --force --no-ansi | tail -1; echo "ใส่ข้อมูลตั้งต้นเดโม (SEED_DEMO=1: ฐานไม่มีผู้ใช้)"; fi
if "$here/smoke.sh" "http://127.0.0.1:$port" "http://127.0.0.1:$wport" "$root/current/web-dist" "$root/current/api"; then echo LIVE > "$rel/STATE"; else
  echo FAILED_SMOKE > "$rel/STATE"; php artisan down --retry=60 >/dev/null 2>&1 || true
  echo "สถานะ: FAILED_SMOKE — รุ่น $ver ถูกสลับแล้วแต่ smoke ล้ม; ใส่โหมดบำรุงรักษา (API ตอบ 503) เพื่อหยุดรับงานใหม่; ยังไม่ประกาศว่ากู้คืนแล้ว — ใช้ rollback.sh"; exit 1; fi
