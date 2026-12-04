#!/usr/bin/env bash
# switch-to-restore.sh API_DIR RESTORE_DB ROLE SETDIR RESTORED_DIR — Lab B21: สลับแอปไปฐานที่กู้ + โฟลเดอร์ไฟล์ที่กู้ แล้วเปิดแอปก็ต่อเมื่อทุกอย่างตรวจผ่าน
# (ตรวจก่อนแตะอะไร) โฟลเดอร์ที่กู้มี private/attachments และ hash ทุกไฟล์ตรง files.sha256 ของชุดสำรอง; ฐาน RESTORE_DB อยู่ในรายการอนุญาต
# (ลงมือ) down -> set-lab-db -> preflight ว่า Laravel ต่อ RESTORE_DB จริง -> mv private private.broken -> cp -a restored/private -> ตรวจ hash ไฟล์ใน app + ตรวจว่าแถวไฟล์แนบทุกแถวมีไฟล์
# -> ถึงตรงนี้เท่านั้นจึง artisan up ; ขั้นใดล้ม = คงโหมดบำรุงรักษา ไม่เปิดแอป (exit 1 หรือ 78) ฐานเดิมและ private.broken ยังอยู่ให้ย้อนกลับ
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd); api=$(cd "${1:?API_DIR}" && pwd); db=${2:?RESTORE_DB}; role=${3:?ROLE}; set_=${4:?SETDIR}; res=${5:?RESTORED_DIR}; PSQL="${PSQL:-psql}"
priv="$api/storage/app/private"
fail() { echo "สถานะ: SWITCH_FAILED — $1" >&2; echo "  แอปอยู่ในโหมดบำรุงรักษา (ถ้าเปิดไปแล้ว) ไม่เปิดจนกว่าฐานกับโฟลเดอร์จะตรงชุดเดียวกัน; ฐานเดิมและ private.broken ยังอยู่" >&2; exit "${2:-1}"; }
# --- ตรวจก่อนแตะอะไร ---
[ -d "$res/private/attachments" ] || { echo "REFUSED: ไม่พบ $res/private/attachments — ยังไม่ได้สลับอะไร ไม่แตะโหมดบำรุงรักษา" >&2; exit 1; }
[ -f "$set_/files.sha256" ] || { echo "REFUSED: ไม่พบ $set_/files.sha256 — ยังไม่ได้สลับอะไร" >&2; exit 1; }
(cd "$res/private" && sha256sum -c "$set_/files.sha256" >/dev/null) || { echo "REFUSED: ไฟล์ในโฟลเดอร์ที่กู้ไม่ตรง files.sha256 — ยังไม่ได้สลับอะไร" >&2; exit 1; }
[ ! -e "$priv.broken" ] || { echo "REFUSED: มี $priv.broken อยู่แล้ว (ย้ายออกก่อน กันทับหลักฐานเดิม) — ยังไม่ได้สลับอะไร" >&2; exit 1; }
# --- ลงมือ: ถึงตรงนี้ทุกคำสั่งต้องสำเร็จ (set -e) ---
(cd "$api" && php artisan down --retry=60 >/dev/null) || fail "เปิดโหมดบำรุงรักษาไม่สำเร็จ"
"$here/set-lab-db.sh" "$api" "$db" "$role" || fail "ตั้ง .env ไม่สำเร็จ"
pgenv=$(env -u PGHOST -u PGPORT -u PGUSER -u PGDATABASE "$here/preflight-laravel.sh" --export "$api") || fail "preflight ไม่ผ่านหลังสลับ .env" 78
eval "$pgenv"; [ "$PGDATABASE" = "$db" ] || fail "Laravel ต่อ $PGDATABASE ไม่ใช่ $db" 78
mv "$priv" "$priv.broken" || fail "ย้ายโฟลเดอร์ไฟล์แนบเก่าไม่สำเร็จ"
cp -a "$res/private" "$priv" || fail "คัดลอกโฟลเดอร์ที่กู้ไม่สำเร็จ"
(cd "$priv" && sha256sum -c "$set_/files.sha256" >/dev/null) || fail "hash ไฟล์ในแอปไม่ตรงชุดสำรองหลังคัดลอก"
miss=$($PSQL -X -A -t -w -v ON_ERROR_STOP=1 -c "select path from attachments" | tr -d '\r' | while IFS= read -r p; do [ -f "$priv/$p" ] || echo "$p"; done | wc -l) || fail "อ่านรายการไฟล์แนบจากฐานไม่สำเร็จ"
[ "$miss" = 0 ] || fail "มีแถวไฟล์แนบ $miss แถวที่ไม่มีไฟล์"
(cd "$api" && php artisan up >/dev/null) || fail "เปิดแอปไม่สำเร็จ"
echo "สลับสำเร็จ: Laravel ต่อ database=$PGDATABASE; โฟลเดอร์ไฟล์แนบตรง files.sha256 ทุกไฟล์; แถวไฟล์แนบมีไฟล์ครบ; เปิดแอปแล้ว (php artisan up)"
