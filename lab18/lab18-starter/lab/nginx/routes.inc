  root @LAB@/web/dist;
  index index.html;
  # ส่งเข้า Laravel เฉพาะที่ต้องใช้ (พิสูจน์ด้วย php artisan route:list) — ที่เหลือเป็นไฟล์ของหน้าบ้าน
  location <<เติม a10loc: ส่วนต้นของ URL ที่เป็น API ทั้งหมด (ใช้ ^~ เพื่อไม่ให้ regex อื่นแย่งก่อน)>> { include @LAB@/nginx/laravel.inc; }
  location ^~ /sanctum/ { include @LAB@/nginx/laravel.inc; }
  location = /up { include @LAB@/nginx/laravel.inc; }
  # เส้นทางที่ Laravel มีอยู่จริงแต่ไม่เปิดผ่าน Nginx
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
