#!/usr/bin/env bash
# provision-lab-db.sh — (สคริปต์ของผู้สอน: รันครั้งเดียวก่อนส่วน B; ใน GitHub Codespaces รันอัตโนมัติตอนสร้าง codespace) สร้างบทบาทธรรมดา (ไม่ใช่ superuser) + ฐาน 2 ฐานของ Lab ส่วน B และไฟล์ ~/.pgpass-lab19 (สิทธิ์ 600) ด้วยรหัสผ่านสุ่มต่อเครื่อง
# ใช้:  LAB_ADMIN_PSQL="psql -h 127.0.0.1 -U postgres" ~/lab19-ops/provision-lab-db.sh   (ตั้งรหัสผ่านผู้ดูแลผ่าน PGPASSFILE ของผู้สอน ไม่ใส่บนบรรทัดคำสั่ง)
# ตั้ง LAB_PREFIX ได้ (ค่าเริ่มต้น ch19_lab) — ต้องมีบรรทัดตรงกันใน ops/lab-db-allow.txt (หรือไฟล์ที่ชี้ด้วย LAB_ALLOW_FILE)
set -euo pipefail
p=${LAB_PREFIX:-ch19_lab}; admin=${LAB_ADMIN_PSQL:?ต้องตั้ง LAB_ADMIN_PSQL เช่น "psql -h 127.0.0.1 -U postgres"}
pw=$(head -c 18 /dev/urandom | base64 | tr -d '/+=' | head -c 24)
# SQL ส่งทาง stdin (ไม่ผ่านอาร์กิวเมนต์: เลี่ยงรหัสผ่านบนบรรทัดคำสั่ง/ประวัติ shell และปัญหา quote ของ wrapper)
printf "create role %s_app login password '%s';\ncreate database %s owner %s_app;\ncreate database %s_restore owner %s_app;\n" "$p" "$pw" "$p" "$p" "$p" "$p" | $admin -X -v ON_ERROR_STOP=1 -d postgres >/dev/null
f=${LAB_PGPASS:-$HOME/.pgpass-lab19}; umask 077
printf '127.0.0.1:5432:%s:%s_app:%s\n127.0.0.1:5432:%s_restore:%s_app:%s\n' "$p" "$p" "$pw" "$p" "$p" "$pw" > "$f"; chmod 600 "$f"
echo "สร้างบทบาท ${p}_app และฐาน $p, ${p}_restore แล้ว; รหัสผ่านสุ่มอยู่ใน $f (สิทธิ์ 600) — ใช้ด้วย export PGPASSFILE=$f ; บทบาทไม่ใช่ superuser"
