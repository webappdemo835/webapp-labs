// upstream ตัวอย่างสำหรับ A9 (ใช้ http ของ Node ล้วน ไม่ต้องติดตั้งแพ็กเกจ): node up.js  → ฟังที่ 127.0.0.1:3000
require('http').createServer((q, s) => {
  s.setHeader('content-type', 'application/json');
  s.end(JSON.stringify({ upstream: 'node', url: q.url, host: q.headers.host, xff: q.headers['x-forwarded-for'] || null, xfp: q.headers['x-forwarded-proto'] || null }));
}).listen(Number(process.env.UPSTREAM_PORT || 3000), '127.0.0.1');
