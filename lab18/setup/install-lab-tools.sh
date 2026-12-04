#!/bin/bash
# install-lab-tools.sh — ติดตั้งเครื่องมือที่ Lab 18 ต้องใช้ลง Ubuntu 26.04 ของนักศึกษาเอง (รันครั้งเดียว ใช้ sudo)
# ใช้: sudo bash setup/install-lab-tools.sh
# ติดตั้ง: PHP 8.4 (FPM + CLI + ส่วนขยาย) จาก packages.sury.org, Composer (ตรวจ SHA-384 ก่อนติดตั้ง), Node.js + npm, mkcert, python3
# ไม่รัน "curl ... | bash": ขั้นตอนของ README ทางการของ packages.sury.org เขียนออกมาทีละบรรทัดให้อ่านได้ (deb.sury.org)
# แตะเฉพาะ Linux ใน WSL; ถอนได้ด้วย apt remove; ไม่แก้ /etc/nginx และไม่เปิดบริการใดค้างไว้
# ใช้ใน GitHub Codespaces ได้เหมือนกัน: ตั้ง LAB_USE_SYSTEM_NODE=1 เมื่อ Node 24 มีอยู่แล้ว (ไม่ติดตั้ง nodejs/npm ของ Ubuntu ซ้ำ)
set -euo pipefail
[ "$(id -u)" = 0 ] || { echo "ต้องรันด้วย sudo: sudo bash setup/install-lab-tools.sh" >&2; exit 1; }
export DEBIAN_FRONTEND=noninteractive
. /etc/os-release

apt-get update
apt-get install -y --no-install-recommends ca-certificates curl gnupg

# 1) แหล่งแพ็กเกจ PHP 8.4 (Ubuntu 26.04 ให้ PHP 8.5 เอง ซึ่งไม่ตรงกับ composer.lock ของ taskboard)
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
dpkg -i /tmp/debsuryorg-archive-keyring.deb
rm -f /etc/apt/sources.list.d/php.list /tmp/debsuryorg-archive-keyring.deb
cat > /etc/apt/sources.list.d/php.sources <<SRC
Types: deb
URIs: https://packages.sury.org/php/
Suites: ${VERSION_CODENAME}
Components: main
Signed-By: /usr/share/keyrings/debsuryorg-archive-keyring.gpg
SRC
apt-get update

# 2) PHP 8.4 + ส่วนขยายที่ taskboard ใช้ (pdo_pgsql และ gd ไม่อยู่ใน composer.lock จึงต้องเลือกเอง)
NODE_PKGS="nodejs npm"; [ "${LAB_USE_SYSTEM_NODE:-0}" = 1 ] && NODE_PKGS=""
apt-get install -y --no-install-recommends nginx \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-gd php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath php8.4-sqlite3 \
  unzip $NODE_PKGS mkcert libnss3-tools python3 python3-venv python3-requests bind9-dnsutils
systemctl disable --now nginx 2>/dev/null || true   # ไม่ให้ nginx ระบบยึดพอร์ต 80 (Lab เปิดเองที่พอร์ต 8080)
systemctl disable --now php8.4-fpm 2>/dev/null || true

# 2b) ให้คำสั่ง `php` ชี้ PHP 8.4 (ถ้าเครื่องมี PHP รุ่นอื่นติดมาด้วย เช่น 8.3 ใน image บางแบบ)
update-alternatives --set php /usr/bin/php8.4 2>/dev/null || true

# 3) Composer ตามวิธีทางการ (getcomposer.org/download): เทียบ SHA-384 ของตัวติดตั้งก่อนรัน
EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
php8.4 -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
ACTUAL="$(php8.4 -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
[ "$EXPECTED" = "$ACTUAL" ] || { echo "ตัวติดตั้ง Composer ไม่ตรง SHA-384 — หยุด" >&2; rm -f /tmp/composer-setup.php; exit 1; }
php8.4 /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm -f /tmp/composer-setup.php

# 4) ตรวจ
nginx -v; php-fpm8.4 -v | head -1; php8.4 -v | head -1; composer --version --no-ansi | head -1
# ถ้า LAB_USE_SYSTEM_NODE=1 Node มาจากที่อื่น (nvm/feature) ซึ่ง root อาจมองไม่เห็นใน PATH ของ sudo: ข้ามการพิมพ์เลขรุ่นของ node/npm
if [ "${LAB_USE_SYSTEM_NODE:-0}" = 1 ]; then echo "node/npm: ใช้ตัวที่เครื่องมีอยู่แล้ว (ตรวจด้วย check-lab.sh)"; else node --version; npm --version; fi
mkcert -version; python3 --version
