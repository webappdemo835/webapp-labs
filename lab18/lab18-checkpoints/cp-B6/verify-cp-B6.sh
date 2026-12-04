#!/bin/bash
# verify-cp-B6.sh DIR_DOCKER — ตรวจ cp-B6 (รอจน healthy ครบ 3 ก่อน): 3 บริการ healthy + ล็อกอินที่ 127.0.0.1:8080 สำเร็จ (ต้องรัน ./bootstrap.sh แล้ว)
D="${1:?ระบุโฟลเดอร์ docker}"; cd "$D"; F=0
ok(){ echo "PASS  $*"; }; no(){ echo "FAIL  $*"; F=$((F+1)); }
grep -rq '<<เติม ' Dockerfile compose.yaml && no "ยังมีช่องว่างที่ไม่ได้เติม" || ok "ไม่เหลือช่องว่าง <<เติม ...>>"
docker compose up -d --wait --wait-timeout 120 >/dev/null 2>&1   # รอจน healthy ครบ 3 ก่อนตรวจ (healthcheck ของ web ใช้เวลาราว 25 วินาทีหลัง bootstrap)
h=$(docker compose ps --format '{{.Health}}' | grep -c healthy); [ "$h" = 3 ] && ok "3 บริการ healthy" || no "healthy $h/3"
PWFILE=$(mktemp); trap 'rm -f "$PWFILE"' EXIT; grep '^DEMO_PASSWORD=' .env | cut -d= -f2 > "$PWFILE"; export PWFILE
out=$(python3 tools/crud_flow.py "http://127.0.0.1:${NGINX_HTTP_PORT:-8080}" cpB6 - 2>&1 | grep -E 'auth/login with token|auth/me after logout'); echo "$out"
echo "$out" | grep -q 'with token *200' && ok "ล็อกอินสำเร็จ" || no "ล็อกอินไม่สำเร็จ"
echo "VERIFY cp-B6: FAIL=$F"; [ $F = 0 ]
