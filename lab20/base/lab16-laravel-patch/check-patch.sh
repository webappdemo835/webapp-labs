#!/bin/bash
# check-patch.sh — ตรวจแพตช์ Sanctum SPA ด้วยคำขอ HTTP จริง (WSL/Linux; ใช้ curl)
# ใช้: DEMO_PW=<รหัสสาธิต> ./check-patch.sh [API_URL] [ORIGIN]   (ค่าเริ่มต้น http://127.0.0.1:8000 และ http://127.0.0.1:5173)
# ต้องเริ่ม php artisan serve ก่อนและยังไม่มีเซสชันเดิม; ออกด้วย 0 เมื่อผ่านทุกข้อ
A=${1:-http://127.0.0.1:8000}; O=${2:-http://127.0.0.1:5173}; PW=${DEMO_PW:?ตั้ง DEMO_PW ก่อน}
JAR=$(mktemp); trap 'rm -f "$JAR"' EXIT; FAIL=0
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
xsrf() { grep XSRF-TOKEN "$JAR" | tail -1 | awk '{print $7}' | python3 -c 'import sys,urllib.parse;print(urllib.parse.unquote(sys.stdin.read().strip()))'; }
ck() { # ck <ชื่อ> <ได้> <ต้องได้>
  if [ "$2" = "$3" ]; then echo "PASS  $1 = $2"; else echo "FAIL  $1 = $2 (ต้องได้ $3)"; FAIL=1; fi; }
echo "readiness /up: $(code "$A/up")"
pre=$(curl -s -D - -o /dev/null -X OPTIONS -H "Origin: $O" -H 'Access-Control-Request-Method: GET' "$A/sanctum/csrf-cookie" | tr -d '\r')
ck "preflight csrf-cookie" "$(echo "$pre" | head -1 | awk '{print $2}')" 204
ck "preflight Allow-Credentials" "$(echo "$pre" | grep -i '^access-control-allow-credentials' | awk '{print tolower($2)}')" true
ck "GET /api/v1/tasks ยังไม่ล็อกอิน" "$(code -H 'Accept: application/json' "$A/api/v1/tasks")" 401
ck "login ไม่มี Origin (negative control)" "$(code -X POST -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"email":"somying@example.com","password":"x"}' "$A/api/v1/auth/login")" 403
ck "login จาก Origin ที่ไม่อนุญาต (negative control)" "$(code -X POST -H 'Origin: http://127.0.0.1:5999' -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"email":"somying@example.com","password":"x"}' "$A/api/v1/auth/login")" 403
ck "csrf-cookie" "$(code -b "$JAR" -c "$JAR" -H "Origin: $O" -H 'Accept: application/json' "$A/sanctum/csrf-cookie")" 204
ck "login ไม่ใส่ X-XSRF-TOKEN (negative control)" "$(code -b "$JAR" -c "$JAR" -X POST -H "Origin: $O" -H 'Accept: application/json' -H 'Content-Type: application/json' -d "{\"email\":\"somying@example.com\",\"password\":\"$PW\"}" "$A/api/v1/auth/login")" 419
ck "login รหัสผ่านผิด" "$(code -b "$JAR" -c "$JAR" -X POST -H "Origin: $O" -H 'Accept: application/json' -H 'Content-Type: application/json' -H "X-XSRF-TOKEN: $(xsrf)" -d '{"email":"somying@example.com","password":"wrong-password"}' "$A/api/v1/auth/login")" 401
ck "login ถูก" "$(code -b "$JAR" -c "$JAR" -X POST -H "Origin: $O" -H 'Accept: application/json' -H 'Content-Type: application/json' -H "X-XSRF-TOKEN: $(xsrf)" -d "{\"email\":\"somying@example.com\",\"password\":\"$PW\"}" "$A/api/v1/auth/login")" 200
ck "GET /auth/me (คุกกี้เซสชัน)" "$(code -b "$JAR" -c "$JAR" -H "Origin: $O" -H 'Accept: application/json' "$A/api/v1/auth/me")" 200
ck "GET /tasks หลังล็อกอิน (คุกกี้เซสชัน)" "$(code -b "$JAR" -c "$JAR" -H "Origin: $O" -H 'Accept: application/json' "$A/api/v1/tasks")" 200
ck "PATCH ไม่ใส่ X-XSRF-TOKEN (negative control)" "$(code -b "$JAR" -c "$JAR" -X PATCH -H "Origin: $O" -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"status":"doing"}' "$A/api/v1/tasks/2")" 419
ck "PATCH งานของคนอื่น (Policy)" "$(code -b "$JAR" -c "$JAR" -X PATCH -H "Origin: $O" -H 'Accept: application/json' -H 'Content-Type: application/json' -H "X-XSRF-TOKEN: $(xsrf)" -d '{"status":"doing"}' "$A/api/v1/tasks/2")" 403
ck "logout" "$(code -b "$JAR" -c "$JAR" -X POST -H "Origin: $O" -H 'Accept: application/json' -H "X-XSRF-TOKEN: $(xsrf)" "$A/api/v1/auth/logout")" 204
ck "GET /auth/me หลัง logout" "$(code -b "$JAR" -c "$JAR" -H "Origin: $O" -H 'Accept: application/json' "$A/api/v1/auth/me")" 401
ck "logout ตอนยังไม่ล็อกอิน" "$(code -b "$JAR" -c "$JAR" -X POST -H "Origin: $O" -H 'Accept: application/json' -H "X-XSRF-TOKEN: $(xsrf)" "$A/api/v1/auth/logout")" 204
[ $FAIL = 0 ] && echo "CHECK-PATCH OK" || echo "CHECK-PATCH FAILED"; exit $FAIL
