#!/bin/bash
# postcreate Lab 20 — taskboard14 (Lab 14 เสร็จ + แพตช์บท 16), taskboard-web (Lab 16 เสร็จ), taskboard-node (Lab 17 เสร็จ), ฐาน taskboard14, ชุดแจก Lab 20
set -euo pipefail
LAB=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd); . "$LAB/codespace/cs-lib.sh"
bash "$LAB/codespace/setup-base.sh" "$LAB/setup"
step "kit links"; link_kit "$LAB/lab20-starter" lab20-starter; link_kit "$LAB/lab20-checkpoints" lab20-checkpoints
step "ฐาน taskboard14 / taskboard14_test (database/taskboard14_db.sql ของ Lab 14)"
rm -rf "$HOME/taskboard14"; cp -a "$LAB/base/taskboard14" "$HOME/taskboard14"; cd "$HOME/taskboard14"
psql -X -h 127.0.0.1 -U postgres -d postgres -v ON_ERROR_STOP=1 -q -f database/taskboard14_db.sql >/dev/null
step "taskboard14: composer install, .env, key, แพตช์ Sanctum SPA ของบท 16"
cp .env.example .env; composer install --no-interaction --no-progress 2>&1 | tail -2; php artisan key:generate --force | tail -1
php "$LAB/base/lab16-laravel-patch/patch.php" install "$HOME/taskboard14" 2>&1 | tail -3
composer reset-db 2>&1 | tail -3
step "taskboard-web (Lab 16 เสร็จ) npm ci"; rm -rf "$HOME/taskboard-web"; cp -a "$LAB/base/taskboard-web" "$HOME/taskboard-web"; ( cd "$HOME/taskboard-web" && cp -n .env.example .env 2>/dev/null; npm ci --no-audit --no-fund 2>&1 | tail -1 )
step "taskboard-node (Lab 17 เสร็จ) npm ci"; rm -rf "$HOME/taskboard-node"; cp -a "$LAB/base/taskboard-node" "$HOME/taskboard-node"; ( cd "$HOME/taskboard-node" && cp -n .env.example .env 2>/dev/null; npm ci --no-audit --no-fund 2>&1 | tail -1 )
step "ตัวแปรของ lab20-ctl.mjs (ชี้โฟลเดอร์ทำงานในโฟลเดอร์บ้าน) ใน ~/.bashrc"
grep -q LAB20_LARAVEL "$HOME/.bashrc" || cat >> "$HOME/.bashrc" <<'RC'
# Lab 20 (Codespaces): lab20-ctl.mjs หาโฟลเดอร์ทำงานจากตัวแปรเหล่านี้ (ค่าเริ่มต้นของสคริปต์ = โฟลเดอร์พี่น้องของ scripts/)
export LAB20_LARAVEL=$HOME/taskboard14 LAB20_WEB=$HOME/taskboard-web LAB20_EXPRESS=$HOME/taskboard-node LAB20_STATE=$HOME/.lab20
RC
step "ตรวจ (check-lab20.sh ก่อนแพตช์ของบท 20)"; "$LAB/lab20-starter/scripts/check-lab20.sh" "$HOME/taskboard14" 2>&1 | tail -22 || true
step "POSTCREATE DONE lab20"
