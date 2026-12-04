#!/bin/bash
# ตรวจเจ้าของพอร์ตก่อนเริ่ม stack ใหม่/ก่อนเปิด tunnel: preflight_ports.sh <คาดหวัง: nginx|docker-proxy|-> [พอร์ต...]
#   คาดหวัง "-" = ต้องว่างเท่านั้น; ไม่ใส่พอร์ต = 8080 8443
want=${1:--}; shift || true; rc=0
ports=("$@"); [ ${#ports[@]} -gt 0 ] || ports=(${NGINX_HTTP_PORT:-8080} ${NGINX_TLS_PORT:-8443})
for p in "${ports[@]}"; do
  o=$(ss -ltnp "sport = :$p" 2>/dev/null | awk 'NR>1' | sed -E 's/.*users:\(\("([^"]+)",pid=([0-9]+).*/\1 pid=\2/')
  l=$(ss -ltn "sport = :$p" 2>/dev/null | awk 'NR>1{print $4}' | head -1)
  if [ -z "$l" ]; then echo "พอร์ต $p ว่าง"
  elif [ "$want" = "-" ]; then echo "พอร์ต $p ไม่ว่าง (${o:-ไม่เห็นชื่อโปรเซส — อาจเป็น docker-proxy ของ root}) -> หยุด: ปิด stack เดิมก่อน"; rc=1
  elif echo "$o" | grep -q "^$want"; then echo "พอร์ต $p ถือโดย $o (ตรงกับ stack ที่คาดหวัง: $want)"
  elif [ -z "$o" ] && [ "$want" = docker-proxy ]; then echo "พอร์ต $p มีตัวฟัง (ผู้ใช้ปกติมองไม่เห็นชื่อโปรเซส docker-proxy ของ root — ตรวจผ่าน docker compose ps) "
  else echo "พอร์ต $p ถือโดย ${o:-?} ไม่ใช่ $want -> หยุด: ปิด stack เดิมก่อน (nginx -s quit / docker compose down)"; rc=1; fi
done; exit $rc
