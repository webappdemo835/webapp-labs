fastcgi_pass app:9000;
include /etc/nginx/fastcgi_params;
fastcgi_param SCRIPT_FILENAME /var/www/html/public/index.php;
fastcgi_param DOCUMENT_ROOT /var/www/html/public;
fastcgi_param SCRIPT_NAME /index.php;
fastcgi_param REMOTE_ADDR $realip_remote_addr;
fastcgi_param HTTP_X_FORWARDED_FOR $remote_addr;
fastcgi_param HTTP_X_FORWARDED_PROTO $fwd_proto;
fastcgi_param HTTP_X_FORWARDED_HOST $http_host;
# หัวตรวจของประตู (public-hooks.sh probe-open) ใช้ที่ nginx เท่านั้น — ไม่ส่งต่อให้ Laravel
fastcgi_param HTTP_X_GATE_PROBE "";
