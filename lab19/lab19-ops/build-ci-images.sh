#!/usr/bin/env bash
# build-ci-images.sh — (รันครั้งเดียวก่อนคาบ; ใน GitHub Codespaces รันอัตโนมัติตอนสร้าง codespace) สร้างภาพรันเนอร์ของ act ที่ init-lab19.sh ตรวจ
#   ch19b-ci:php84-node24  (PHP 8.4 + Composer + Node 24 + git)  →  ch19-ci-e2e:php84-node24 (+ Chromium ของ Playwright)  และดึง postgres:18.7-alpine
# ใช้: ./build-ci-images.sh      ต้องมี docker และเครือข่าย; รันซ้ำได้ (ภาพที่มีแล้วข้าม; FORCE=1 สร้างใหม่)
set -euo pipefail
H=$(cd "$(dirname "$0")" && pwd)
have() { docker image inspect "$1" >/dev/null 2>&1; }
t() { echo "$(date +%T) $*"; }
have postgres:18.7-alpine && [ "${FORCE:-0}" != 1 ] || { t "pull postgres:18.7-alpine"; docker pull -q postgres:18.7-alpine; }
have ch19b-ci:php84-node24 && [ "${FORCE:-0}" != 1 ] || { t "build ch19b-ci:php84-node24"; docker build -q -t ch19b-ci:php84-node24 -f "$H/images/Dockerfile.base" "$H/images"; }
have ch19-ci-e2e:php84-node24 && [ "${FORCE:-0}" != 1 ] || { t "build ch19-ci-e2e:php84-node24"; docker build -q -t ch19-ci-e2e:php84-node24 -f "$H/images/Dockerfile.e2e" "$H/images"; }
t "พร้อม:"; docker image ls --format '  {{.Repository}}:{{.Tag}}  {{.Size}}' | grep -E 'ch19|postgres'
