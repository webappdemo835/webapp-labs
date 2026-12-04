#!/usr/bin/env bash
# require-clean.sh — ปฏิเสธเมื่อ working tree ไม่สะอาด (ไฟล์ที่ติดตามแก้ไว้ หรือไฟล์ใหม่ที่ยังไม่ commit) เพื่อให้ "commit ที่ทดสอบ" = "สิ่งที่ถูกแพ็กเกจ"
# act คัดลอก working tree (รวมการแก้ที่ยังไม่ commit) เข้า checkout ของ job — จึงต้องตรวจเอง; แสดง commit SHA ที่ใช้
set -u
st=$(git status --porcelain)
if [ -n "$st" ]; then echo "REFUSED: working tree ไม่สะอาด — commit หรือ stash ก่อนรัน CI:" >&2; echo "$st" | head -5 >&2; exit 67; fi
echo "working tree สะอาด; HEAD=$(git rev-parse HEAD)"
