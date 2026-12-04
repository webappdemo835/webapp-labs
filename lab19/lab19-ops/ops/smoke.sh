#!/usr/bin/env bash
# smoke.sh BASE_URL WEB_BASE_URL WEB_DIST_DIR API_DIR — ชุดเดียวกันใช้ก่อน deploy (ใน CI) หลัง deploy และหลัง rollback (5 ข้อ)
# 1 liveness  2 readiness  3 API ไม่มี token -> 401 (negative check ของ authentication)  4 API มี token ของผู้ใช้จริง -> 200 และมีข้อมูลอย่างน้อย 1 รายการ
# 5 หน้าเว็บผ่าน HTTP: index.html 200 + asset .js ที่อ้างถึง 200 (ไม่ใช่แค่ไฟล์มีอยู่)
# token ของข้อ 4 = Sanctum token ability tasks:read ที่สร้างชั่วคราวให้ผู้ใช้ admin คนแรก แล้วลบทิ้งทันที (ไม่พิมพ์ค่า token)
base=${1:?BASE_URL}; web=${2:?WEB_BASE_URL}; dist=${3:?WEB_DIST_DIR}; api=${4:?API_DIR}; fail=0
chk() { if [ "$2" = "$3" ]; then echo "  PASS $1 ($3)"; else echo "  FAIL $1 (คาด $2 ได้ $3)"; fail=1; fi; }
code() { curl -s -o /dev/null -m 5 -w '%{http_code}' "$@"; }
chk "1 liveness  /up" 200 "$(code "$base/up")"
chk "2 readiness /up?ready=1" 200 "$(code "$base/up?ready=1")"
chk "3 API ไม่มี token (negative authentication)" 401 "$(code -H 'Accept: application/json' "$base/api/v1/tasks")"
tok=$(cd "$api" && php artisan tinker --execute '$u = App\Models\User::where("role","admin")->first(); echo $u ? $u->createToken("smoke",["tasks:read"])->plainTextToken : "NOUSER";' 2>/dev/null | tail -1 | tr -d '\r')
if [ -z "$tok" ] || [ "$tok" = NOUSER ]; then echo "  FAIL 4 API มี token (ไม่มีผู้ใช้ admin ให้ตรวจ — ฐานว่าง/ไม่ได้ seed)"; fail=1
else
  body=$(curl -s -m 5 -H 'Accept: application/json' -H "Authorization: Bearer $tok" "$base/api/v1/tasks" -w '\n%{http_code}'); c=${body##*$'\n'}; n=$(printf '%s' "$body" | grep -o '"title"' | wc -l)
  chk "4 API มี token -> 200" 200 "$c"; if [ "$n" -ge 1 ]; then echo "  PASS 4 มีข้อมูลงานอย่างน้อย 1 รายการ (พบ $n)"; else echo "  FAIL 4 ไม่มีข้อมูลงาน"; fail=1; fi
  (cd "$api" && php artisan tinker --execute 'Laravel\Sanctum\PersonalAccessToken::where("name","smoke")->delete();' >/dev/null 2>&1)
fi
asset=$(grep -oE 'assets/[^"]+\.js' "$dist/index.html" 2>/dev/null | head -1)
chk "5 หน้าเว็บ / ผ่าน HTTP" 200 "$(code "$web/")"; chk "5 asset ($asset) ผ่าน HTTP" 200 "$([ -n "$asset" ] && code "$web/$asset" || echo none)"
[ $fail = 0 ] && echo "SMOKE PASS" || echo "SMOKE FAIL"; exit $fail
