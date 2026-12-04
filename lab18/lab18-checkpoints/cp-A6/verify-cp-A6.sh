#!/bin/bash
# verify-cp-A6.sh — ตรวจ checkpoint cp-A6 (อ่านอย่างเดียว): LAB18_DIR=~/lab18 ./verify-cp-A6.sh
LAB="${LAB18_DIR:-$HOME/lab18}"; APP="$LAB/taskboard"; F=0
ok(){ echo "PASS  $*"; }; no(){ echo "FAIL  $*"; F=$((F+1)); }
cd "$APP" 2>/dev/null || { echo "FAIL  ไม่พบ $APP"; exit 1; }
g(){ grep -s "^$1=" .env | cut -d= -f2-; }
[ "$(g APP_ENV)" = production ] && [ "$(g APP_DEBUG)" = false ] && ok "APP_ENV=production APP_DEBUG=false" || no "APP_ENV/APP_DEBUG ผิด"
[ "$(stat -c %a .env)" = 600 ] && ok ".env สิทธิ์ 600" || no ".env สิทธิ์ $(stat -c %a .env) (ต้อง 600)"
g APP_KEY | grep -q '^base64:' && ok "มี APP_KEY (สร้างครั้งเดียว)" || no "ไม่มี APP_KEY"
[ -f vendor/autoload.php ] && ok "vendor/ พร้อม (composer install --no-dev)" || no "ไม่มี vendor/"
[ ! -e vendor/phpunit ] && ok "ไม่มีแพ็กเกจ dev (phpunit) ใน vendor" || no "พบ phpunit ใน vendor — ต้อง --no-dev"
[ -f bootstrap/cache/config.php ] && ok "optimize แล้ว (config cache มีอยู่ — แก้ .env แล้วต้อง optimize:clear + optimize)" || no "ยังไม่ optimize"
p=$(php artisan migrate:status --no-interaction 2>&1); echo "$p" | grep -q 'Pending' && no "มี migration ค้าง" || ok "migrate:status ไม่มีค้าง"
n=$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tr -d '\r\n '); [ "$n" = 5 ] && ok "ผู้ใช้เริ่มต้น 5 คน" || no "จำนวนผู้ใช้ = '$n' (ต้อง 5)"
w=$(find storage bootstrap/cache -perm -0002 2>/dev/null | head -2); [ -z "$w" ] && ok "storage/bootstrap/cache ไม่มีไฟล์ที่ใครก็เขียนได้ (ไม่ใช่ 777)" || no "สิทธิ์เปิดเกิน: $w"
echo "VERIFY cp-A6: FAIL=$F"; [ $F = 0 ]
