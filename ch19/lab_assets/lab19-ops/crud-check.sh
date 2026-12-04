#!/usr/bin/env bash
# crud-check.sh API_DIR BASE_URL — ตรวจว่าแอปที่ชี้ฐานที่กู้ "ทำงานจริง": สร้าง แก้ ลบ งาน 1 แถวผ่าน API (token ชั่วคราว ability tasks:read/tasks:write ของ admin คนแรก)
# แล้วลบ token ทิ้ง ไม่พิมพ์ค่า token; งานที่สร้างถูกลบทิ้งในขั้นสุดท้าย (จำนวนแถวหลังตรวจเท่าก่อนตรวจ)
set -u
api=${1:?API_DIR}; base=${2:?BASE_URL}; fail=0
chk() { if [ "$2" = "$3" ]; then echo "  PASS $1 ($3)"; else echo "  FAIL $1 (คาด $2 ได้ $3)"; fail=1; fi; }
tok=$(cd "$api" && php artisan tinker --execute '$u = App\Models\User::where("role","admin")->first(); echo $u ? $u->createToken("crud-check",["tasks:read","tasks:write"])->plainTextToken : "NOUSER";' 2>/dev/null | tail -1 | tr -d '\r')
[ -n "$tok" ] && [ "$tok" != NOUSER ] || { echo "  FAIL ไม่มีผู้ใช้ admin หรือสร้าง token ไม่ได้"; exit 1; }
H=(-H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer $tok")
out=$(curl -s -m 8 "${H[@]}" -X POST "$base/api/v1/tasks" -d '{"project_id":1,"title":"ตรวจหลังกู้ (crud-check)"}' -w '\n%{http_code}'); c=${out##*$'\n'}
chk "สร้างงาน (POST)" 201 "$c"; id=$(printf '%s' "$out" | head -n -1 | grep -o '"id":[0-9]*' | head -1 | cut -d: -f2)
if [ -n "$id" ]; then
  chk "แก้ชื่อ (PATCH)" 200 "$(curl -s -o /dev/null -m 8 -w '%{http_code}' "${H[@]}" -X PATCH "$base/api/v1/tasks/$id" -d '{"title":"ตรวจหลังกู้ (แก้แล้ว)"}')"
  chk "อ่านกลับ (GET)" 200 "$(curl -s -o /dev/null -m 8 -w '%{http_code}' "${H[@]}" "$base/api/v1/tasks/$id")"
  chk "ลบ (DELETE)" 204 "$(curl -s -o /dev/null -m 8 -w '%{http_code}' "${H[@]}" -X DELETE "$base/api/v1/tasks/$id")"
  chk "อ่านงานที่ลบ -> 404" 404 "$(curl -s -o /dev/null -m 8 -w '%{http_code}' "${H[@]}" "$base/api/v1/tasks/$id")"
else fail=1; echo "  FAIL สร้างงานแล้วไม่ได้ id"; fi
(cd "$api" && php artisan tinker --execute 'Laravel\Sanctum\PersonalAccessToken::where("name","crud-check")->delete();' >/dev/null 2>&1)
[ $fail = 0 ] && echo "CRUD PASS" || echo "CRUD FAIL"; exit $fail
