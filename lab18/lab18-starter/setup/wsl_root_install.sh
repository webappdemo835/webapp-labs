#!/bin/bash
# ch18 — ติดตั้งเครื่องมือ deploy ลง Ubuntu ของนักศึกษาเอง (รันครั้งเดียวจากบัญชีของตัวเอง: sudo bash setup/wsl_root_install.sh)
# แตะเฉพาะ Linux ใน WSL — ไม่แตะ Windows / Smart App Control / Defender; ถอนได้ด้วย apt remove
set -euo pipefail
# ใช้ชื่อผู้ใช้ที่เรียก sudo (ไม่ใช่ root) เพื่อเพิ่มเข้ากลุ่ม docker
TARGET_USER="${SUDO_USER:?รันด้วย sudo จากบัญชีผู้ใช้ของตัวเอง: sudo bash setup/wsl_root_install.sh}"
[ "$TARGET_USER" != "root" ] || { echo "ห้ามรันจาก root โดยตรง: ใช้ sudo จากบัญชีผู้ใช้ปกติ" >&2; exit 2; }
id "$TARGET_USER" >/dev/null
apt-get update
apt-get install -y --no-install-recommends nginx docker.io docker-compose-v2 uidmap
systemctl disable --now nginx || true      # ไม่ให้ nginx ระบบยึดพอร์ต 80 ตอนบูต (Lab เปิดเองเมื่อใช้)
usermod -aG docker "$TARGET_USER"                   # ให้บัญชีผู้ใช้ WSL ใช้ docker ได้โดยไม่ต้อง sudo
systemctl enable --now docker
docker --version; docker compose version; nginx -v
