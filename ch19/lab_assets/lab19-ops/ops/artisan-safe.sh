#!/usr/bin/env bash
# artisan-safe.sh API_DIR artisan-args... — ครอบคำสั่ง artisan ที่ทำลายข้อมูล (migrate:fresh, migrate:rollback, db:wipe, migrate --force ...)
# ด้วย preflight-laravel.sh ทุกครั้ง; ไม่ผ่าน = ไม่รันคำสั่ง
set -u
HERE="$(cd "$(dirname "$0")" && pwd)"; api=${1:?API_DIR}; shift
"$HERE/preflight-laravel.sh" "$api" >&2 || exit $?
cd "$api" && exec php artisan "$@"
