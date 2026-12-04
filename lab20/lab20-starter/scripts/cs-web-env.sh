#!/bin/bash
# cs-web-env.sh — เฉพาะ GitHub Codespaces: ตั้งให้หน้า React ล็อกอินและรับเหตุการณ์ผ่าน URL ของพอร์ต 5173 (origin เดียว)
#   1) taskboard-web/.env.local: VITE_API_URL ว่าง (เรียก /api ที่ origin เดิม — Vite ส่งต่อไป Laravel), Reverb ผ่าน wss ที่พอร์ต 443 ของ URL เดียวกัน
#   2) taskboard14/.env: เพิ่ม host ของ URL นี้ใน SANCTUM_STATEFUL_DOMAINS (Sanctum ยอมให้ล็อกอินด้วยคุกกี้เฉพาะ origin ที่อยู่ในรายการ)
# ใช้: bash ~/lab20-starter/scripts/cs-web-env.sh   แล้ว node scripts/lab20-ctl.mjs restart laravel และ restart vite  (รันซ้ำได้)
set -euo pipefail
[ -n "${CODESPACE_NAME:-}" ] || { echo "cs-web-env: ไม่ใช่ Codespaces (ไม่มี CODESPACE_NAME) — ตั้ง .env.local ตามสไลด์ ขั้น 7" >&2; exit 1; }
L=${LAB20_LARAVEL:-$HOME/taskboard14}; W=${LAB20_WEB:-$HOME/taskboard-web}
[ -f "$L/.env" ] && [ -d "$W" ] || { echo "cs-web-env: ไม่พบ $L/.env หรือ $W — ทำขั้น 1–6 ก่อน" >&2; exit 1; }
HOST="${CODESPACE_NAME}-5173.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
KEY=$(grep '^REVERB_APP_KEY=' "$L/.env" | cut -d= -f2); [ -n "$KEY" ] || { echo "cs-web-env: ไม่พบ REVERB_APP_KEY ใน $L/.env (ทำขั้น 3 ก่อน)" >&2; exit 1; }
cat > "$W/.env.local" <<ENV
VITE_API_URL=
VITE_REVERB_APP_KEY=$KEY
VITE_REVERB_HOST=$HOST
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
ENV
if grep -q '^SANCTUM_STATEFUL_DOMAINS=' "$L/.env"; then sed -i "s#^SANCTUM_STATEFUL_DOMAINS=.*#SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,$HOST#" "$L/.env"; else echo "SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,$HOST" >> "$L/.env"; fi
echo "cs-web-env: เขียน $W/.env.local และ SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,$HOST แล้ว"
echo "cs-web-env: ต่อไป: node scripts/lab20-ctl.mjs restart laravel; node scripts/lab20-ctl.mjs restart vite  แล้วเปิด https://$HOST"
