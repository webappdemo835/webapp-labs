#!/usr/bin/env bash
# package.sh OUTDIR — สร้าง release-<version>.tgz จาก commit ปัจจุบัน (git archive ไม่ใช่ working tree) + web/dist + manifest.json + .sha256
# ข้อกำหนด (ChatGPT R2 B3, M6, M8): (1) working tree สะอาด (ไม่สะอาด = exit 67) (2) OUTDIR ว่าง — โฟลเดอร์เฉพาะรอบ ไม่ใช้ซ้ำ (ไม่ว่าง = exit 68)
#   (3) ถ้ามี GITHUB_SHA ต้องเท่า HEAD (exit 69) (4) แท็ก v* ที่ชี้ HEAD ต้องเป็น SemVer (exit 70; แท็กที่ไม่ขึ้นต้นด้วย v ถูกมองข้าม); ไม่มีแท็ก v* = รุ่น snapshot-<sha7> (kind=snapshot)
#   manifest บันทึก: version, kind, commit (SHA เต็ม), run (GITHUB_RUN_ID-ATTEMPT หรือ local-1), ref, created ; deploy.sh ตรวจ commit และ run
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
OUT=${1:?ต้องระบุโฟลเดอร์ปลายทาง}; mkdir -p "$OUT"
[ -z "$(ls -A "$OUT")" ] || { echo "REFUSED: $OUT ไม่ว่าง (artifact ค้างจากรอบก่อน — ใช้โฟลเดอร์เฉพาะรอบ)" >&2; exit 68; }
"$here/require-clean.sh" >/dev/null
sha=$(git rev-parse HEAD)
[ -z "${GITHUB_SHA:-}" ] || [ "$GITHUB_SHA" = "$sha" ] || { echo "REFUSED: HEAD ${sha:0:7} ไม่ตรง GITHUB_SHA ${GITHUB_SHA:0:7}" >&2; exit 69; }
semver='^v?(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(-[0-9A-Za-z-]+(\.[0-9A-Za-z-]+)*)?(\+[0-9A-Za-z-]+(\.[0-9A-Za-z-]+)*)?$'
# พิจารณาเฉพาะแท็ก v* ที่ชี้ HEAD (แท็กอื่นของ Lab เช่น lab19-start, cp-A9 ไม่ใช่แท็กรุ่น — ไม่นับ)
vtags=$(git tag --points-at HEAD | grep -E '^v' || true)
if [ -n "$vtags" ]; then
  [ "$(printf '%s\n' "$vtags" | wc -l)" = 1 ] || { echo "REFUSED: มีแท็ก v* มากกว่าหนึ่งแท็กที่ HEAD: $(echo $vtags)" >&2; exit 70; }
  tag=$vtags
  [[ $tag =~ $semver ]] || { echo "REFUSED: แท็ก '$tag' ไม่ใช่ SemVer (เช่น v1.2.3)" >&2; exit 70; }
  ver=$tag; kind=release
else ver="snapshot-${sha:0:7}"; kind=snapshot; fi
run="${GITHUB_RUN_ID:-local}-${GITHUB_RUN_ATTEMPT:-1}"
[ -f web/dist/index.html ] || { echo "ไม่พบ web/dist/index.html (ต้อง npm run build ก่อน)" >&2; exit 1; }
tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
git archive "$sha" api | tar -x -C "$tmp"
mkdir "$tmp/web-dist"; cp -a web/dist/. "$tmp/web-dist/"
printf '{"version":"%s","kind":"%s","commit":"%s","run":"%s","ref":"%s","created":"%s"}\n' "$ver" "$kind" "$sha" "$run" "${GITHUB_REF:-local}" "$(date -u +%FT%TZ)" > "$tmp/manifest.json"
tar -czf "$OUT/release-$ver.tgz" -C "$tmp" api web-dist manifest.json
(cd "$OUT" && sha256sum "release-$ver.tgz" > "release-$ver.tgz.sha256" && cat "release-$ver.tgz.sha256")
echo "manifest: $(cat "$tmp/manifest.json")"
