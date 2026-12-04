#!/bin/bash
# apply-cp-B6.sh DIR_DOCKER — วางเฉลย Dockerfile + compose.yaml (ช่องว่างขั้น B2, B4 เติมครบ) ทับในโฟลเดอร์ docker ของตน แล้วรัน docker compose config
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; D="${1:?ระบุโฟลเดอร์ docker ของตน (ที่ prepare-docker.sh สร้าง)}"
cp "$HERE/Dockerfile" "$D/Dockerfile"; cp "$HERE/compose.yaml" "$D/compose.yaml"
grep -rq "<<เติม " "$D/Dockerfile" "$D/compose.yaml" && { echo "ยังมีช่องว่างเหลือ"; exit 1; }
(cd "$D" && docker compose config -q && echo "docker compose config: ผ่าน") || true
echo "cp-B6: วาง Dockerfile + compose.yaml เฉลยแล้วที่ $D — ต่อไป ./bootstrap.sh"
