#!/bin/bash
# postcreate Lab 19 — เครื่องมือ + act 0.2.99 + image ของ CI (สร้างเอง) + ฐาน ch19_lab* ที่ "ผู้สอนสร้างให้"
set -euo pipefail
LAB=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd); . "$LAB/codespace/cs-lib.sh"
bash "$LAB/codespace/setup-base.sh" "$LAB/setup"
step "act 0.2.99 (release ทางการของ nektos/act, ตรวจ sha256 จาก checksums.txt)"
D=$(mktemp -d); ( cd "$D" && curl -fsSLO https://github.com/nektos/act/releases/download/v0.2.99/act_Linux_x86_64.tar.gz \
  && curl -fsSL https://github.com/nektos/act/releases/download/v0.2.99/checksums.txt | grep act_Linux_x86_64.tar.gz | sha256sum -c - \
  && tar xzf act_Linux_x86_64.tar.gz act && sudo install -m 0755 act /usr/local/bin/act ); rm -rf "$D"; act --version
step "kit links"; for k in lab19-starter lab19-ops lab19-ai-review lab19-checkpoints; do link_kit "$LAB/$k" $k; done
step "image ของ CI (ch19b-ci → ch19-ci-e2e) และ postgres:18.7-alpine"
bash "$LAB/lab19-ops/build-ci-images.sh" 2>&1 | tail -8
step "ฐาน ch19_lab / ch19_lab_restore + ~/.pgpass-lab19"
LAB_ADMIN_PSQL="psql -h 127.0.0.1 -U postgres" bash "$LAB/lab19-ops/provision-lab-db.sh"
step "ตรวจ (init-lab19.sh --check)"; ( cd "$LAB/lab19-starter" && ./init-lab19.sh --check ) | tail -22 || true
step "POSTCREATE DONE lab19"
