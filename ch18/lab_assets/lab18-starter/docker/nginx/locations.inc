location ^~ /api/ { include /etc/nginx/laravel.inc; }
location ^~ /sanctum/ { include /etc/nginx/laravel.inc; }
location = /up { include /etc/nginx/laravel.inc; }
location ^~ /storage/ { return 404; }
location ^~ /api-docs { return 404; }
location ^~ /docs/ { return 404; }
location = /index.php { return 404; }
location ^~ /assets/ {
  location ~ /\. { return 404; }
  try_files $uri =404;
  add_header Cache-Control "public, max-age=31536000, immutable";
}
location / {
  location ~ /\. { return 404; }
  try_files $uri /index.html;
  add_header Cache-Control "no-cache";
}
