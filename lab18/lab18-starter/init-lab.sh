#!/bin/bash
# init-lab.sh — สร้างโฟลเดอร์ทำงาน ~/lab18 (หรือ LAB18_DIR) จากแม่แบบใน lab/ : ไม่ใช้ sudo, ไม่แตะ /etc
# ตัวแปร: LAB18_DIR (ค่าเริ่มต้น ~/lab18) NGINX_HTTP_PORT(8080) NGINX_TLS_PORT(8443) NGINX_REDIRECT_PORT(8081) NGINX_HSTS_PORT(8444) UPSTREAM_PORT(3000) NGINX_ETC(/etc/nginx)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
LAB="${LAB18_DIR:-$HOME/lab18}"; ETC="${NGINX_ETC:-/etc/nginx}"
[ -f "$ETC/mime.types" ] && [ -f "$ETC/fastcgi_params" ] || { echo "init-lab: ไม่พบ $ETC/mime.types หรือ fastcgi_params — ตั้ง NGINX_ETC ให้ชี้โฟลเดอร์ที่มีสองไฟล์นี้ (ติดตั้งด้วย setup/install-lab-tools.sh ก่อน)"; exit 1; }
(cd "$HERE" && sha256sum -c SHA256SUMS) || { echo "init-lab: sha256 ของแพ็กเกจแจกไม่ตรง — ไม่ใช้ชุดนี้"; exit 1; }
mkdir -p "$LAB"/{nginx/stages,php-fpm,logs,run,tmp/{cb,px,fc,uw,sc},site,ssl,caroot,web,node}
render(){ sed -e "s#@LAB@#$LAB#g" -e "s#@APP@#$LAB/taskboard#g" -e "s#@NGINX_ETC@#$ETC#g" \
  -e "s#@HTTP_PORT@#${NGINX_HTTP_PORT:-8080}#g" -e "s#@TLS_PORT@#${NGINX_TLS_PORT:-8443}#g" -e "s#@REDIRECT_PORT@#${NGINX_REDIRECT_PORT:-8081}#g" \
  -e "s#@HSTS_PORT@#${NGINX_HSTS_PORT:-8444}#g" -e "s#@UPSTREAM_PORT@#${UPSTREAM_PORT:-3000}#g" "$1" > "$2"; }
for f in nginx/stages/a4.conf nginx/stages/a5.conf nginx/stages/a7.conf nginx/stages/a9.conf nginx/stages/a10.conf nginx/stages/a11.conf nginx/routes.inc nginx/laravel.inc php-fpm/php-fpm.conf site/index.html site/info.php node/up.js; do render "$HERE/lab/$f" "$LAB/$f"; done
tar xzf "$HERE/web-dist.tar.gz" -C "$LAB/web"
[ -d "$HERE/docker/tools" ] && { rm -rf "$LAB/tools"; cp -a "$HERE/docker/tools" "$LAB/tools"; }   # security-gate.sh / check-deploy.sh / authz_gate.py ที่ใช้ตรวจ Lab
cat > "$LAB/run-nginx.sh" <<RUN
#!/bin/bash
# ใช้: ./run-nginx.sh start|test|reload|stop   (ใช้ไฟล์ nginx/nginx.conf ที่คุณคัดลอกจาก nginx/stages/)
N="nginx -p $LAB -c $LAB/nginx/nginx.conf -e $LAB/logs/error.log"
case "\${1:-test}" in start) \$N;; test) \$N -t;; reload) \$N -s reload;; stop) \$N -s quit;; *) echo "start|test|reload|stop"; exit 2;; esac
RUN
cat > "$LAB/run-fpm.sh" <<RUN
#!/bin/bash
# ใช้: ./run-fpm.sh start|reload|stop   (pool ของคุณเอง ผู้ใช้เดียวกับที่รัน; socket อยู่ run/php-fpm.sock)
case "\${1:-start}" in start) php-fpm8.4 -y $LAB/php-fpm/php-fpm.conf -R;; reload) kill -USR2 "\$(cat $LAB/run/php-fpm.pid)";; stop) kill "\$(cat $LAB/run/php-fpm.pid)";; *) echo "start|reload|stop"; exit 2;; esac
RUN
chmod +x "$LAB/run-nginx.sh" "$LAB/run-fpm.sh"; chmod -R go-w "$LAB"   # ไฟล์ที่คัดลอกจาก /mnt/d (DrvFs) มักเป็น 777: ตัดสิทธิ์เขียนของกลุ่ม/อื่น
echo "init-lab: สร้าง $LAB แล้ว (nginx/stages/, php-fpm/, site/, web/dist, run-nginx.sh, run-fpm.sh)"
