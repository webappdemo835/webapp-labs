#!/bin/sh
# รันครั้งเดียวตอนสร้าง data directory ใหม่ (docker-entrypoint-initdb.d) — แยกผู้ดูแลฐานกับ role ของแอป (R2-B01)
# R3-M03: เขียนให้รันซ้ำได้ (สร้างเมื่อยังไม่มี, มีแล้วเพียงตั้งรหัสใหม่) และล้มแล้วหยุดทันที (ON_ERROR_STOP + set -e)
# หมายเหตุ: image จะ "ข้าม" สคริปต์นี้ทั้งหมดเมื่อ data directory ไม่ว่าง → ถ้า init ล้มกลางทาง อย่ารัน up ซ้ำแล้วหวังให้มันซ่อม:
#   ในสำเนาโฟลเดอร์ทดลองใช้ `docker compose down -v` แล้วเริ่มใหม่ (bootstrap.sh ไม่ลบ volume ให้เอง)
set -eu
: "${POSTGRES_USER:?}" "${APP_DB_NAME:?}" "${APP_DB_USER:?}" "${APP_DB_PASSWORD:?}"
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname postgres \
  -v app_user="$APP_DB_USER" -v app_pw="$APP_DB_PASSWORD" -v app_db="$APP_DB_NAME" <<'SQL'
SELECT format('CREATE ROLE %I LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD %L', :'app_user', :'app_pw')
 WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'app_user') \gexec
ALTER ROLE :"app_user" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'app_pw';
SELECT format('CREATE DATABASE %I OWNER %I', :'app_db', :'app_user')
 WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = :'app_db') \gexec
REVOKE ALL ON DATABASE :"app_db" FROM PUBLIC;
SQL
