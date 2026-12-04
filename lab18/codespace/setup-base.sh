#!/bin/bash
# setup-base.sh <โฟลเดอร์ setup/ ของชุดแจก> — เครื่องมือพื้นฐานของทุก Lab ใน Codespaces: PHP 8.4 + nginx + Composer + mkcert (install-lab-tools.sh) และ PostgreSQL 18 (install-postgres18.sh)
set -euo pipefail
SETUP=${1:?โฟลเดอร์ setup}; . "$(dirname "${BASH_SOURCE[0]}")/cs-lib.sh"
step "install-lab-tools.sh (PHP 8.4 sury, nginx, composer, mkcert)"
sudo env LAB_USE_SYSTEM_NODE=1 bash "$SETUP/install-lab-tools.sh" 2>&1 | tail -15
step "install-postgres18.sh (PGDG)"
sudo bash "$SETUP/install-postgres18.sh" 2>&1 | tail -6
php -v | head -1; psql --version; node -v
