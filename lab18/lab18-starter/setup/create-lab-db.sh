#!/bin/bash
# create-lab-db.sh — สร้างฐานข้อมูลและ role ของ Lab 18 ใน PostgreSQL ของ WSL (Codespaces สร้างให้อัตโนมัติด้วยขั้นตอนเดียวกัน)
# ใช้: bash setup/create-lab-db.sh      (ผู้ใช้ปกติ ไม่ใช้ sudo; ต้องติดตั้ง PostgreSQL ด้วย install-postgres18.sh ก่อน) รันซ้ำได้ รหัสผ่านถูกสุ่มใหม่ทุกครั้ง
# ผลที่ได้: ฐาน lab18_me (role lab18_me_app) เป็นของเรา และฐาน lab18_other (role lab18_other_app) เป็นของ "คนอื่น" สำหรับขั้น A6 [สาธิต]
#   ค่าของเราเก็บใน ~/lab18-db.txt สิทธิ์ 600 — ห้ามคัดลอกรหัสผ่านไปรายงาน ภาพ หรือ Git
set -euo pipefail
[ "$(id -u)" != 0 ] || { echo "ไม่ต้องใช้ sudo และห้ามรันเป็น root: bash setup/create-lab-db.sh" >&2; exit 1; }
pg_isready -q -h 127.0.0.1 || { echo "ต่อ PostgreSQL ที่ 127.0.0.1:5432 ไม่ได้ — ติดตั้งด้วย sudo bash setup/install-postgres18.sh (ไม่มี systemd: sudo service postgresql start)" >&2; exit 1; }
psql_admin() { psql -X -h 127.0.0.1 -U postgres -v ON_ERROR_STOP=1 -d postgres "$@"; }
rnd() { openssl rand -hex 12; }
create_lab_db() {  # role ไม่ใช่ superuser เป็นเจ้าของฐาน และถอนสิทธิ์ PUBLIC ของฐาน
  local db=$1 role=$2 pw=$3
  psql_admin >/dev/null <<SQL
SELECT format('CREATE ROLE %I LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD %L', '$role', '$pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '$role') \gexec
ALTER ROLE "$role" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD '$pw';
SELECT format('CREATE DATABASE %I OWNER %I', '$db', '$role') WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = '$db') \gexec
REVOKE ALL ON DATABASE "$db" FROM PUBLIC;
SQL
}
PW1=$(rnd); PW2=$(rnd)
create_lab_db lab18_me lab18_me_app "$PW1"; create_lab_db lab18_other lab18_other_app "$PW2"
umask 077
printf '# ฐานของ Lab 18 — ห้ามคัดลอกรหัสผ่านไปรายงาน/ภาพ/Git\nDB_DATABASE=lab18_me\nDB_USERNAME=lab18_me_app\nDB_PASSWORD=%s\n# ฐานของ "คนอื่น" ใช้ในขั้น A6 [สาธิต]: lab18_other / lab18_other_app\n' "$PW1" > "$HOME/lab18-db.txt"
chmod 600 "$HOME/lab18-db.txt"
echo "สร้างฐาน lab18_me และ lab18_other แล้ว ค่าอยู่ที่ ~/lab18-db.txt"
