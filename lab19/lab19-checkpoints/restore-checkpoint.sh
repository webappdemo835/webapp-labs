#!/usr/bin/env bash
# restore-checkpoint.sh cp-A6|cp-A9 — กู้ repo ที่จุดตรวจของ Lab 19 ลง ~/lab19 (LAB19_HOME เปลี่ยนที่ได้) แล้วติดตั้ง dependency + .env ให้พร้อมทำขั้นถัดไป
# ถ้า ~/lab19 มีอยู่แล้ว: ย้ายไป ~/lab19.old-<เวลา> (ไม่ลบงานของผู้เรียน) ; ใช้ใน WSL และ GitHub Codespaces เหมือนกัน
set -euo pipefail
cp=${1:?ใช้: restore-checkpoint.sh cp-A6|cp-A9}; H=$(cd "$(dirname "$0")" && pwd); LAB=${LAB19_HOME:-$HOME/lab19}
case "$cp" in cp-A6|cp-A9) ;; *) echo "ไม่รู้จัก $cp (มี cp-A6, cp-A9)" >&2; exit 2;; esac
case "$LAB" in "$HOME"/*) ;; *) echo "ปลายทาง $LAB ต้องอยู่ใต้ \$HOME" >&2; exit 1;; esac
[ -f "$H/$cp.tar.gz" ] || { echo "ไม่พบ $H/$cp.tar.gz" >&2; exit 1; }
if [ -e "$LAB" ]; then old="$LAB.old-$(date +%H%M%S)"; mv "$LAB" "$old"; echo "ย้ายของเดิมไป $old"; fi
tmp=$(mktemp -d "$HOME/.cpr.XXXXXX"); tar -xzf "$H/$cp.tar.gz" -C "$tmp"; mv "$tmp/lab19" "$LAB"; rmdir "$tmp"
cd "$LAB"; git switch -q work 2>/dev/null || true
[ -n "$(git config user.name)" ] || git config user.name "${LAB_GIT_NAME:-Lab19 Student}"; [ -n "$(git config user.email)" ] || git config user.email "${LAB_GIT_EMAIL:-student@example.invalid}"
[ -f api/.env ] || cp api/.env.example api/.env; [ -f web/.env ] || cp web/.env.example web/.env
(cd api && composer install --no-interaction --prefer-dist --no-progress 2>&1 | tail -1 && php artisan key:generate --force | tail -1)
(cd web && npm ci --no-audit --no-fund 2>&1 | tail -1 && npm ci --prefix lint --no-audit --no-fund 2>&1 | tail -1)
echo "กู้ $cp แล้วที่ $LAB (สาขา $(git branch --show-current), HEAD $(git rev-parse --short HEAD), tree: $(git status --porcelain | wc -l) ไฟล์ที่ยังไม่ commit)"
