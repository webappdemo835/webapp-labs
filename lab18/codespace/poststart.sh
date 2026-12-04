#!/bin/bash
# poststart.sh — ทุกครั้งที่ codespace เริ่มใหม่: เปิด PostgreSQL (ไม่มี systemd) ถ้าติดตั้งไว้
if [ -d /etc/postgresql/18/main ]; then sudo service postgresql start >/dev/null 2>&1 || true; fi
exit 0
