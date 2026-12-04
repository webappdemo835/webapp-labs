#!/usr/bin/env bash
# act-run.sh [act args...] — รัน workflow ด้วย act โดยจำลอง "push เข้า main" ที่ระบุ ref/SHA ตรง ๆ + โฟลเดอร์ artifact ใหม่ว่างเฉพาะรอบ + บันทึกบริบท
# บน GitHub จริง workflow ทำงานเมื่อ push เข้า main หรือแท็ก v*, pull_request หรือสั่งเอง — push สาขา `work` ไม่เรียก workflow (act ไม่กรองสาขาให้เหมือนกัน
# จึงส่ง payload เอง); คำสั่งนี้ไม่พิสูจน์พฤติกรรม trigger ของ GitHub — ใช้เทียบ SHA ในตารางบันทึกผลกับ logs/act-context.txt เท่านั้น
set -eu
"$(cd "$(dirname "$0")" && pwd)/require-clean.sh" >&2   # R3: working tree ต้องสะอาดก่อนจดบริบทและก่อน act (act คัดลอก working tree เข้า job)
sha=$(git rev-parse HEAD); ref="refs/heads/main"; ev=$(mktemp); art=${ACT_ART_DIR:-$(mktemp -d "${ACT_ART_ROOT:-${TMPDIR:-/tmp}}/act-art.XXXXXX")}; chmod 777 "$art"
trap 'rm -f "$ev"' EXIT
printf '{"ref":"%s","after":"%s","repository":{"default_branch":"main"}}\n' "$ref" "$sha" > "$ev"
mkdir -p logs; printf 'event=push ref=%s sha=%s local_branch=%s artifacts=%s time=%s\n' "$ref" "$sha" "$(git branch --show-current)" "$art" "$(date -u +%FT%TZ)" | tee -a logs/act-context.txt
act push -e "$ev" -P ubuntu-latest="${ACT_IMAGE:-ch19-ci-e2e:php84-node24}" --pull=false --concurrent-jobs 1 --no-cache-server --rm \
  --container-options "-v $art:/artifacts" ${TEST_DB_PASSWORD:+-s TEST_DB_PASSWORD} "$@"   # -s เฉพาะเมื่อมีค่าใน environment (ไม่ใช่ prompt); หรือใส่ TEST_DB_PASSWORD ใน .secrets แล้วใช้ --secret-file
