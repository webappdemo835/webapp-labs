#!/bin/bash
# prepare-docker.sh [โฟลเดอร์ปลายทาง] — คัดลอก docker/ ไปโฟลเดอร์ทำงานของตน แล้วแตก app-release → src/ และ web-dist → dist/ (ตรวจ sha256 ก่อน)
# ผูกกับชื่อโปรเจกต์ Compose = ชื่อโฟลเดอร์ปลายทาง (แยกต่อสำเนา — ห้ามใช้โฟลเดอร์ร่วมกับคนอื่น)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; D="${1:-$HOME/lab18-docker}"
(cd "$HERE" && sha256sum -c SHA256SUMS) || { echo "prepare-docker: sha256 ไม่ตรง"; exit 1; }
[ -e "$D" ] && { echo "prepare-docker: $D มีอยู่แล้ว — เลือกชื่อใหม่หรือลบเองก่อน"; exit 1; }
mkdir -p "$D"; cp -a "$HERE/docker/." "$D/"; chmod -R go-w "$D"; mkdir -p "$D/src" "$D/dist" "$D/certs"
tar xzf "$HERE/app-release.tar.gz" -C "$D/src"; tar xzf "$HERE/web-dist.tar.gz" -C "$D/dist" --strip-components=1
echo "prepare-docker: พร้อมที่ $D (ต่อไป: เติมช่องว่างใน Dockerfile/compose.yaml (ขั้น B2, B4), แล้ว ./bootstrap.sh)"
