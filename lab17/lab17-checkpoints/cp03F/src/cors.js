// cors.js — CORS แบบ allowlist (ผู้สอนเตรียมให้): ไม่ใช้ '*' ; preflight (OPTIONS) ตอบ 204 โดยไม่ต้องมี Bearer
// ต้องลงทะเบียนก่อน helmet / ตรวจ method / auth เพื่อให้ preflight ไม่ถูก 401
const ALLOWED = new Set((process.env.CORS_ORIGINS ?? 'http://127.0.0.1:5173').split(',').map((s) => s.trim()).filter(Boolean));

export function cors(req, res, next) {
  const origin = req.get('origin');
  res.vary('Origin');
  const ok = origin && ALLOWED.has(origin);
  if (ok) {
    res.set('Access-Control-Allow-Origin', origin);
    res.set('Access-Control-Expose-Headers', 'Location, Retry-After');
  }
  if (req.method === 'OPTIONS' && req.get('access-control-request-method')) {
    if (ok) {
      res.set('Access-Control-Allow-Methods', 'GET, POST, PATCH, DELETE, OPTIONS');
      res.set('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept');
      res.set('Access-Control-Max-Age', '600');
    }
    return res.status(204).end();
  }
  next();
}
