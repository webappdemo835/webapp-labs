#!/bin/bash
# install-docker-wsl.sh — ติดตั้ง Docker Engine (แพ็กเกจ docker.io ของ Ubuntu) ลง WSL ของตนเอง และเพิ่มบัญชีของเราเข้ากลุ่ม docker
# ใช้: sudo bash ~/lab19-ops/install-docker-wsl.sh     (รันครั้งเดียวจากบัญชีผู้ใช้ปกติ ไม่ใช่ root) แล้วปิด-เปิด Ubuntu ใหม่ให้สิทธิ์กลุ่มมีผล
# แตะเฉพาะ Linux ใน WSL ถอนได้ด้วย apt remove; สิทธิ์กลุ่ม docker เทียบเท่า root บนเครื่องนั้น ใช้เฉพาะ WSL ที่ทิ้งได้
set -euo pipefail
TARGET_USER="${SUDO_USER:?รันด้วย sudo จากบัญชีผู้ใช้ของตัวเอง: sudo bash $0}"
[ "$TARGET_USER" != root ] || { echo "ห้ามรันจาก root โดยตรง: ใช้ sudo จากบัญชีผู้ใช้ปกติ" >&2; exit 2; }
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends docker.io uidmap
usermod -aG docker "$TARGET_USER"
systemctl enable --now docker
docker --version
