// redirect-fixture.mjs — fixture จริงสำหรับพิสูจน์ว่า Laravel ไม่ตาม redirect ของ upstream
// ใช้: node redirect-fixture.mjs 8201 8202 302     (8201 = "ai-service ปลอม" ตอบ 3xx ไป 8202; 8202 = ปลายทางของ Location นับจำนวนที่โดนเรียก)
// แล้วเริ่ม Laravel ด้วย AI_SERVICE_URL=http://127.0.0.1:8201 และรัน: node ai-integration.mjs redirect
// ผลที่ถูก: Laravel ตอบ 502, fixture 8201 ถูกเรียก 1 ครั้ง, ปลายทาง 8202 = 0 ครั้ง  (กด Ctrl+C เพื่อปิด)
import http from 'node:http';
const [a = 8201, b = 8202, code = 302] = process.argv.slice(2).map(Number);
const hits = { fixture: 0, target: 0 };
http.createServer((req, res) => { hits.fixture++; res.writeHead(code, { Location: `http://127.0.0.1:${b}/v1/suggestions` }); res.end(); }).listen(a, '127.0.0.1');
http.createServer((req, res) => { hits.target++; res.writeHead(200, { 'Content-Type': 'application/json' }); res.end('{}'); }).listen(b, '127.0.0.1');
http.createServer((req, res) => { res.setHeader('Content-Type', 'application/json'); res.end(JSON.stringify(hits)); }).listen(b + 1, '127.0.0.1');
console.log(`fixture ${a} -> ${code} -> ${b}; counters at http://127.0.0.1:${b + 1}/`);
