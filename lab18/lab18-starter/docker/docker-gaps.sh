#!/bin/bash
# docker-gaps.sh [โฟลเดอร์ docker] — แสดงช่องว่าง <<เติม ...>> ที่ยังเหลือ (0 = เติมครบ); ใช้ได้ทั้ง Dockerfile/compose.yaml/nginx/*
D="${1:-.}"; n=$(grep -rn --exclude=docker-gaps.sh -e '<<เติม ' "$D" 2>/dev/null | tee /dev/stderr | wc -l); echo "ช่องว่างที่ยังเหลือ: $n"; [ "$n" = 0 ]
