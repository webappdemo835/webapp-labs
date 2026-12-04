#!/bin/bash
# postcreate Lab 18 — ทำให้เครื่องเหมือนที่สไลด์ขั้น A0 สมมติ: เครื่องมือครบ, ~/lab18-starter, ~/lab18-checkpoints, ฐาน+role ที่ "ผู้สอนให้", image ของส่วน B ดึงรอไว้
set -euo pipefail
LAB=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd); . "$LAB/codespace/cs-lib.sh"
bash "$LAB/codespace/setup-base.sh" "$LAB/setup"
step "kit links"; link_kit "$LAB/lab18-starter" lab18-starter; link_kit "$LAB/lab18-checkpoints" lab18-checkpoints
step "ฐานข้อมูลของแล็บ (lab18_me เป็นของเรา, lab18_other เป็นของ 'คนอื่น' สำหรับขั้น A6 [สาธิต])"
PW1=$(rnd); PW2=$(rnd)
create_lab_db lab18_me lab18_me_app "$PW1"; create_lab_db lab18_other lab18_other_app "$PW2"
umask 077; printf '# ฐานของ Lab 18 (ผู้สอนให้) — ห้ามคัดลอกรหัสผ่านไปรายงาน/ภาพ/Git\nDB_DATABASE=lab18_me\nDB_USERNAME=lab18_me_app\nDB_PASSWORD=%s\n# ฐานของ "คนอื่น" ใช้ในขั้น A6 [สาธิต]: lab18_other / lab18_other_app\n' "$PW1" > "$HOME/lab18-db.txt"
step "ดึง image ของส่วน B ตามที่ release-manifest.env ตรึง (ทำเบื้องหลัง — log: ~/lab18-prepull.log)"
( set +e; . "$LAB/lab18-starter/docker/release-manifest.env"
  for i in "$IMAGE_PHP" "$IMAGE_NGINX" "$IMAGE_POSTGRES" "$IMAGE_COMPOSER"; do echo "pull $i"; docker pull -q "$i"; done; echo "PREPULL DONE $(date +%T)" ) > "$HOME/lab18-prepull.log" 2>&1 &
step "ตรวจเครื่อง (check-lab.sh a)"; ( cd "$LAB/lab18-starter" && ./check-lab.sh a ) | tail -14 || true
step "POSTCREATE DONE lab18"
