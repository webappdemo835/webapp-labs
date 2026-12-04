#!/bin/bash
# check-lab20.sh — preflight ของ Lab 20 (WSL/Linux): เครื่องมือ, ส่วนขยาย PHP, พอร์ตทั้ง 8, เทสต์เดิมก่อนแพตช์
# ใช้: ./check-lab20.sh [โฟลเดอร์ Laravel]    ตัวแปร: PHP (ค่าเริ่มต้น php; WSL ของผู้สอนอาจเป็น php84)
PHP=${PHP:-php}; LARAVEL=${1:-}; FAIL=0
ok()  { echo "PASS  $*"; }
bad() { echo "FAIL  $*"; FAIL=1; }
ver_ge() { [ "$(printf '%s\n%s\n' "$2" "$1" | sort -V | head -1)" = "$2" ]; }
if command -v "$PHP" >/dev/null; then v=$($PHP -r 'echo PHP_VERSION;'); ver_ge "$v" 8.3 && ok "php $v (Laravel 13 ต้อง >= 8.3)" || bad "php $v ต่ำกว่า 8.3"
  for ext in pdo_pgsql mbstring openssl; do $PHP -m | grep -qix "$ext" && ok "php ส่วนขยาย $ext" || bad "php ไม่มีส่วนขยาย $ext"; done
  # sockets ไม่บังคับ: Reverb รันได้โดยไม่มี (วัดบน WSL php84 ไม่มี sockets: reverb:start /up = 200) — แจ้งเตือนเฉยๆ
  $PHP -m | grep -qix sockets && ok "php ส่วนขยาย sockets" || echo "WARN  php ไม่มีส่วนขยาย sockets (ไม่บังคับ — Reverb ทำงานได้; ถ้า reverb:start ล้มจึงใช้ PHP ของผู้สอน)"
else bad "ไม่พบ $PHP"; fi
command -v composer >/dev/null || command -v composer84 >/dev/null && ok "composer" || bad "ไม่พบ composer"
if command -v node >/dev/null; then n=$(node -v | tr -d v); ver_ge "$n" 22.12 && ok "node $n (laravel-echo ต้อง >= 22.12 หรือ ^20.19)" || bad "node $n ต่ำเกินไป"; else bad "ไม่พบ node"; fi
command -v npm >/dev/null && ok "npm $(npm -v)" || bad "ไม่พบ npm"
PY=${PYTHON:-python3}; command -v "$PY" >/dev/null && ok "python $($PY -V 2>&1 | cut -d' ' -f2) (FastAPI ต้อง 3.11–3.15)" || bad "ไม่พบ python"
echo "--- พอร์ตของ Lab (8000 Laravel, 8090 Reverb, 5173 Vite, 8030 FastAPI, 3000 Express, 4173, 8097, 8095)"
for p in 8000 8090 5173 8030 3000 4173 8097 8095; do
  line=$(ss -ltnp 2>/dev/null | awk -v p=":$p" '$4 ~ p"$" {print $NF}' | head -1)
  if [ -z "$line" ]; then ok "พอร์ต $p ว่าง"; else bad "พอร์ต $p ไม่ว่าง ($line) — โปรเซสค้างจากคาบก่อน? หยุดด้วย node lab20-ctl.mjs stop <บริการ> หรือหยุด PID นั้นเอง (ห้ามใช้ pkill กว้าง ๆ)"; fi
done
if [ -n "$LARAVEL" ]; then
  echo "--- php artisan test (ก่อนแพตช์ ต้องผ่านทั้งหมด)"
  (cd "$LARAVEL" && $PHP artisan test 2>&1 | sed 's/\x1b\[[0-9;]*m//g' | grep -E "Tests:|FAIL") ; [ "${PIPESTATUS[0]}" = 0 ] && ok "php artisan test" || bad "php artisan test ไม่ผ่าน"
fi
[ $FAIL = 0 ] && { echo "CHECK-LAB20 OK"; exit 0; } || { echo "CHECK-LAB20 FAILED"; exit 1; }
