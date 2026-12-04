#!/bin/bash
# install-postgres18.sh — ติดตั้ง PostgreSQL 18 (เซิร์ฟเวอร์ + client) จาก apt.postgresql.org (PGDG) บน Ubuntu ที่ไม่มี PostgreSQL ให้ใช้
# ใช้ใน GitHub Codespaces และใน WSL (Ubuntu) ของ Lab 18 — PostgreSQL อยู่ในลีนุกซ์เอง ไม่ใช้ PostgreSQL ฝั่ง Windows; ถ้าไม่มี systemd เริ่มบริการด้วย `sudo service postgresql start`
# ใช้: sudo bash setup/install-postgres18.sh      รันซ้ำได้
# ผลที่ได้: postgresql-18 ฟังที่ 127.0.0.1:5432; ผู้ใช้ OS $SUDO_USER (ถ้ามี) เป็น superuser ผ่าน socket; role `postgres` ต่อจากเครื่องนี้ได้โดยไม่ต้องรหัสผ่าน
#   (เฉพาะ socket และ 127.0.0.1 ของเครื่องนี้ — role ของแอป/Lab ต่อทาง TCP ยังต้องใช้รหัสผ่านจริง scram-sha-256)
set -euo pipefail
[ "$(id -u)" = 0 ] || { echo "ต้องรันด้วย sudo: sudo bash setup/install-postgres18.sh" >&2; exit 1; }
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends postgresql-common ca-certificates curl gnupg
/usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y   # สคริปต์ทางการของ PGDG (postgresql.org/download/linux/ubuntu)
apt-get update
apt-get install -y --no-install-recommends postgresql-18 postgresql-client-18
HBA=/etc/postgresql/18/main/pg_hba.conf
if ! grep -q '^# lab: admin trust' "$HBA"; then
  OSU="${SUDO_USER:-}"
  { echo '# lab: admin trust (เครื่องนี้เท่านั้น; role อื่นต้องใช้รหัสผ่านตามปกติ)'
    echo 'local   all   postgres                      trust'
    echo 'host    all   postgres   127.0.0.1/32       trust'
    echo 'host    all   postgres   ::1/128            trust'
    [ -n "$OSU" ] && [ "$OSU" != root ] && echo "local   all   $OSU                      trust"
    cat "$HBA"; } > "$HBA.new" && mv "$HBA.new" "$HBA" && chown postgres:postgres "$HBA" && chmod 640 "$HBA"
fi
service postgresql start || pg_ctlcluster 18 main start
pg_ctlcluster 18 main reload 2>/dev/null || true   # โหลด pg_hba.conf ใหม่ ถ้า cluster ขึ้นอยู่ก่อนแก้ไฟล์
for i in $(seq 1 30); do pg_isready -q -h 127.0.0.1 && break; sleep 1; done
if [ -n "${SUDO_USER:-}" ] && [ "$SUDO_USER" != root ]; then
  runuser -u postgres -- psql -X -d postgres -tAc "select 1 from pg_roles where rolname='$SUDO_USER'" | grep -q 1 \
    || runuser -u postgres -- psql -X -d postgres -c "CREATE ROLE \"$SUDO_USER\" LOGIN SUPERUSER"
fi
pg_isready -h 127.0.0.1; psql --version
