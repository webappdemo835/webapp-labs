# cs-lib.sh — ฟังก์ชันร่วมของสคริปต์ Codespaces (source ไฟล์นี้; ไม่รันตรง ๆ)
T0=$(date +%s)
step() { echo; echo "### $(date +%T) [+$(( $(date +%s) - T0 ))s] $*"; }
psql_admin() { psql -X -h 127.0.0.1 -U postgres -v ON_ERROR_STOP=1 -d postgres "$@"; }
rnd() { openssl rand -hex 12; }
# create_lab_db DB ROLE PASSWORD — role ไม่ใช่ superuser เจ้าของฐาน, ถอนสิทธิ์ PUBLIC (เหมือนที่ผู้สอนทำ)
create_lab_db() {
  local db=$1 role=$2 pw=$3
  psql_admin >/dev/null <<SQL
SELECT format('CREATE ROLE %I LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD %L', '$role', '$pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '$role') \gexec
ALTER ROLE "$role" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD '$pw';
SELECT format('CREATE DATABASE %I OWNER %I', '$db', '$role') WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = '$db') \gexec
REVOKE ALL ON DATABASE "$db" FROM PUBLIC;
SQL
}
# link_kit SRC NAME — ให้ ~/NAME ชี้โฟลเดอร์ชุดแจกใน repo (สไลด์เรียก ~/lab18-starter ฯลฯ)
link_kit() { ln -sfn "$1" "$HOME/$2"; }
