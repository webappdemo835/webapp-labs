#!/usr/bin/env bash
# pg18.sh TOOL args... — รัน pg_dump / pg_restore / psql รุ่น 18.7 จากภาพ postgres:18.7-alpine (ต่อ network host; ใช้ผู้ใช้ปัจจุบัน ไม่ใช่ root)
# ใช้เมื่อเครื่องไม่มี client รุ่น 18 (pg_dump ต้องรุ่น >= เซิร์ฟเวอร์ — pg-version-check.sh ตรวจให้); ตั้ง PG_DUMP=ops/pg18/pg_dump PG_RESTORE=ops/pg18/pg_restore PSQL=ops/pg18/psql
# รหัสผ่านใช้ PGPASSFILE (สิทธิ์ 600) ไม่ใช่ PGPASSWORD; ผูก $HOME ที่พาธเดิมเพื่อให้ไฟล์ .pgpass และโฟลเดอร์สำรองใช้พาธเดียวกับนอกคอนเทนเนอร์
set -eu
tool=${1:?TOOL}; shift
exec docker run --rm -i --network host --user "$(id -u):$(id -g)" -e HOME="$HOME" -e PGCLIENTENCODING=UTF8 \
  -e PGPASSFILE -e PGPASSWORD -e PGHOST -e PGPORT -e PGUSER -e PGDATABASE -v "$HOME:$HOME" -w "$PWD" ${PWD_MOUNT:+-v "$PWD:$PWD"} "${PG18_IMAGE:-postgres:18.7-alpine}" "$tool" "$@"
