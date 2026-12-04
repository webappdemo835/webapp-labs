fastcgi_pass unix:@LAB@/run/php-fpm.sock;
include @NGINX_ETC@/fastcgi_params;
fastcgi_param SCRIPT_FILENAME @APP@/public/index.php;
fastcgi_param DOCUMENT_ROOT @APP@/public;
fastcgi_param SCRIPT_NAME /index.php;
# Laravel เห็นเพียร์ TCP จริง + ค่า forwarded ที่ nginx กำหนดเอง (header ที่ไคลเอนต์ปลอมถูกเขียนทับ)
fastcgi_param REMOTE_ADDR $realip_remote_addr;
fastcgi_param HTTP_X_FORWARDED_FOR $remote_addr;
fastcgi_param HTTP_X_FORWARDED_PROTO $fwd_proto;
fastcgi_param HTTP_X_FORWARDED_HOST $http_host;
