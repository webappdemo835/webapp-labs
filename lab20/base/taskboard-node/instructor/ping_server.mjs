// ping_server.mjs — เฉลยของขั้น 1–3 (node:http): /ping ตอบทันที, /block ลูปค้าง 2 วินาที (บล็อก event loop), /async รอ 2 วินาทีแบบไม่บล็อก
// ใช้: $env:PORT='3000'; node instructor/ping_server.mjs  แล้วรัน scripts/concurrent.ps1 (หรือ .cmd)
import http from 'node:http';
import { setTimeout as sleep } from 'node:timers/promises';
const send = (res, status, obj) => { res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8' }); res.end(JSON.stringify(obj)); };
const server = http.createServer(async (req, res) => {
  const { pathname } = new URL(req.url, 'http://x');
  if (pathname === '/ping') return send(res, 200, { ok: true });
  if (pathname === '/block') { const t = Date.now(); while (Date.now() - t < 2000); return send(res, 200, { blocked_ms: 2000 }); }
  if (pathname === '/async') { await sleep(2000); return send(res, 200, { waited_ms: 2000 }); }
  send(res, 404, { error: 'not found' });
});
server.listen(Number(process.env.PORT ?? 3000), '127.0.0.1', () => console.log(`ฟังที่ ${server.address().port}`));
