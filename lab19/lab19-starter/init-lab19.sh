#!/usr/bin/env bash
# init-lab19.sh [--check] — ขั้น A1: ตรวจเครื่องมือ/ภาพ/พอร์ต แล้วแตก lab19-starter.tar.gz ลง ~/lab19 (LAB19_HOME เปลี่ยนที่ได้) และตั้งค่าเริ่มต้นให้ครบ
# ต้องรันใน WSL (Linux) ใต้ $HOME เท่านั้น — ไม่ใช้ /mnt/c หรือ /mnt/d (ช้า, CRLF, สิทธิ์ execute, symlink)
set -u
HERE=$(cd "$(dirname "$0")" && pwd); LAB=${LAB19_HOME:-$HOME/lab19}; fail=0; check_only=0; [ "${1:-}" = "--check" ] && check_only=1
ok() { echo "  OK   $*"; }; no() { echo "  FAIL $*"; fail=$((fail+1)); }
have() { command -v "$1" >/dev/null 2>&1; }
echo "== A1 ตรวจเครื่องมือ =="
case "$LAB" in /mnt/*) no "ปลายทาง $LAB อยู่ใต้ /mnt (ใช้ ~/lab19)";; "$HOME"/*) ok "ปลายทาง $LAB อยู่ใต้ \$HOME";; *) no "ปลายทาง $LAB ต้องอยู่ใต้ \$HOME";; esac
docker ps >/dev/null 2>&1 && ok "docker ps ใช้ได้" || no "docker ps ใช้ไม่ได้ (ไม่อยู่ในกลุ่ม docker หรือ daemon ไม่ทำงาน)"
v=$(act --version 2>/dev/null | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' | head -1); [ "$v" = "0.2.99" ] && ok "act $v" || no "act ต้องเป็น 0.2.99 (พบ '${v:-ไม่มี}')"
v=$(php -r 'echo PHP_VERSION;' 2>/dev/null); case "$v" in 8.4.*) ok "php $v";; *) no "php ต้องเป็น 8.4.x (พบ '${v:-ไม่มี}')";; esac
php -m 2>/dev/null | grep -qi '^pdo_pgsql$' && ok "php มี pdo_pgsql" || no "php ไม่มี pdo_pgsql"
v=$(composer --version 2>/dev/null | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' | head -1); [ -n "$v" ] && ok "composer $v" || no "ไม่พบ composer"
v=$(node -v 2>/dev/null); case "$v" in v24.*) ok "node $v";; *) no "node ต้องเป็น 24.x (พบ '${v:-ไม่มี}')";; esac
have git && ok "git $(git --version | cut -d' ' -f3)" || no "ไม่พบ git"
for img in ch19-ci-e2e:php84-node24 postgres:18.7-alpine; do docker image inspect "$img" >/dev/null 2>&1 && ok "ภาพ $img พร้อม" || no "ไม่มีภาพ $img (สร้างล่วงหน้าด้วย ~/lab19-ops/build-ci-images.sh — ไม่สร้างในคาบ)"; done
for p in 5433 5434 5435 8190 8191; do ss -ltn 2>/dev/null | awk '{print $4}' | grep -qE "[:.]$p\$" && no "พอร์ต $p ถูกใช้อยู่" || ok "พอร์ต $p ว่าง"; done
(cd "$HERE" && sha256sum -c SHA256SUMS >/dev/null 2>&1) && ok "SHA256SUMS ตรง" || no "SHA256SUMS ไม่ตรง (ไฟล์ชุดแจกเสียหาย)"
[ $fail -eq 0 ] || echo "พบ $fail รายการที่ไม่ผ่าน — แก้ก่อน (ตั้งค่าเครื่องมือและภาพตามสไลด์เตรียมเครื่อง หรือแจ้งผู้สอน)"
[ $check_only = 1 ] && exit $((fail>0)); [ $fail -eq 0 ] || exit 1
[ ! -e "$LAB" ] || { echo "REFUSED: $LAB มีอยู่แล้ว (ไม่เขียนทับงานของผู้เรียน)"; exit 2; }
echo "== bootstrap ใน $LAB =="
mkdir -p "$(dirname "$LAB")" && tar -xzf "$HERE/lab19-starter.tar.gz" -C "$(dirname "$LAB")" && mv "$(dirname "$LAB")/lab19" "$LAB" 2>/dev/null || [ -d "$LAB" ] || { echo "แตกไฟล์ไม่สำเร็จ"; exit 1; }
cd "$LAB" && git switch -c work lab19-start 2>&1 | tail -1
[ -n "$(git config user.name)" ] || git config user.name "${LAB_GIT_NAME:-Lab19 Student}"; [ -n "$(git config user.email)" ] || git config user.email "${LAB_GIT_EMAIL:-student@example.invalid}"
git config core.fileMode true; echo "git identity (ระดับ repository): $(git config user.name) <$(git config user.email)>"
[ -f api/.env ] || cp api/.env.example api/.env; [ -f web/.env ] || cp web/.env.example web/.env
(cd api && composer install --no-interaction --prefer-dist --no-progress 2>&1 | tail -2 && php artisan key:generate --force | tail -1)
(cd web && npm ci --no-audit --no-fund 2>&1 | tail -1 && npm ci --prefix lint --no-audit --no-fund 2>&1 | tail -1)
echo "SHA เริ่มต้น (จดลงตารางบันทึกผล): $(git rev-parse HEAD)"; git status --short | head -3; echo "สาขา: $(git branch --show-current)"; echo "พร้อมทำขั้น A2"
