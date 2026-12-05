// สคริปต์สถิติจำลอง — หน้าเว็บใส่แท็ก <script src="/stats.js"> เฉพาะเมื่อผู้ใช้กดยอมรับ (bootstrap.php)
fetch('/stats.php?page=' + encodeURIComponent(location.pathname), { credentials: 'same-origin' });
