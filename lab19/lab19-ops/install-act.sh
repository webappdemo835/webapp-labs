#!/bin/bash
# install-act.sh — ติดตั้ง act 0.2.99 (ไบนารีเดียวจาก release ทางการของ nektos/act) ลง /usr/local/bin
# ใช้: sudo bash ~/lab19-ops/install-act.sh      รันซ้ำได้ ตรวจ sha256 กับ checksums.txt ของ release เดียวกันก่อนติดตั้ง
# ตั้ง ACT_INSTALL_DIR เพื่อติดตั้งลงโฟลเดอร์อื่นโดยไม่ใช้ sudo (เช่น ACT_INSTALL_DIR=$HOME/.local/bin)
set -euo pipefail
V=0.2.99; DEST=${ACT_INSTALL_DIR:-/usr/local/bin}; mkdir -p "$DEST" 2>/dev/null || true
[ -w "$DEST" ] || { echo "เขียน $DEST ไม่ได้ — รันด้วย sudo: sudo bash $0" >&2; exit 1; }
D=$(mktemp -d); trap 'rm -rf "$D"' EXIT; cd "$D"
curl -fsSLO "https://github.com/nektos/act/releases/download/v$V/act_Linux_x86_64.tar.gz"
curl -fsSL "https://github.com/nektos/act/releases/download/v$V/checksums.txt" | grep act_Linux_x86_64.tar.gz | sha256sum -c -
tar xzf act_Linux_x86_64.tar.gz act
install -m 0755 act "$DEST/act"
"$DEST/act" --version
