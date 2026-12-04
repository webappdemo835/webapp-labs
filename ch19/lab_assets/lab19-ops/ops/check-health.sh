#!/usr/bin/env bash
# check-health.sh — เฝ้าดู liveness + readiness ทุก INTERVAL วินาที เขียนบรรทัดละ 1 ผลลง log
# ใช้: ./check-health.sh --live URL --ready URL [--interval 5] [--timeout 3] [--fail-after 3] [--count N] [--log logs/health.log]
# สำเร็จ = HTTP 2xx เท่านั้น (3xx, 4xx, 5xx, timeout, ต่อไม่ได้ = ล้ม; ไม่ตาม redirect)
# ล้มติดกัน >= fail-after ของ probe ใด = พิมพ์ ALERT และจบด้วย exit 2; ผลสำเร็จคั่นกลางรีเซ็ตตัวนับ
# uptime% = probe ที่สำเร็จ / probe ทั้งหมดในไฟล์ log — เป็นค่าประมาณจากการสุ่มตรวจทุก interval ไม่ใช่ uptime จริง; ช่วงที่สคริปต์นี้ไม่ได้รันไม่ถูกนับ
interval=5; timeout=3; failafter=3; count=0; log=logs/health.log; live=""; ready=""
while [ $# -gt 0 ]; do case "$1" in --live) live=$2;; --ready) ready=$2;; --interval) interval=$2;; --timeout) timeout=$2;; --fail-after) failafter=$2;; --count) count=$2;; --log) log=$2;; *) echo "ตัวเลือกไม่รู้จัก: $1" >&2; exit 64;; esac; shift 2; done
[ -n "$live" ] || { echo "ต้องมี --live" >&2; exit 64; }
[ "$timeout" -lt "$interval" ] || { echo "timeout ($timeout) ต้องสั้นกว่า interval ($interval)" >&2; exit 64; }
mkdir -p "$(dirname "$log")"
declare -A streak=([live]=0 [ready]=0); alert=0; n=0
probe() { # $1=ชื่อ $2=url
  local out code ms
  out=$(curl -s -o /dev/null --max-time "$timeout" -w '%{http_code} %{time_total}' "$2" 2>/dev/null); code=${out%% *}; ms=$(awk -v t="${out##* }" 'BEGIN{printf "%d", t*1000}')
  [ -n "$code" ] || code=000
  if [[ "$code" =~ ^2[0-9][0-9]$ ]]; then streak[$1]=0; res=OK; else streak[$1]=$((streak[$1]+1)); res=FAIL; fi
  echo "$(date -Is) $1 $code ${ms}ms $res streak=${streak[$1]}" >> "$log"
  if [ "${streak[$1]}" -ge "$failafter" ]; then echo "ALERT: $1 ล้มติดกัน ${streak[$1]} ครั้ง (code=$code)" | tee -a "$log" >&2; alert=1; fi
}
while :; do
  probe live "$live"; [ -n "$ready" ] && probe ready "$ready"
  n=$((n+1)); [ "$count" -gt 0 ] && [ "$n" -ge "$count" ] && break
  [ "$alert" = 1 ] && break
  sleep "$interval"
done
ok=$(grep -c ' OK ' "$log"); tot=$(grep -Ec ' (OK|FAIL) ' "$log")
echo "สรุป: probe สำเร็จ $ok / $tot = $(awk -v a=$ok -v b=$tot 'BEGIN{printf "%.1f", (b? a*100/b : 0)}')% (ประมาณจากการสุ่มตรวจ)"
exit $((alert*2))
