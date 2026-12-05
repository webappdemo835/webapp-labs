// ratelimit.js — จำกัดจำนวนคำขอแบบหน้าต่างคงที่ ต่อ token (ผู้สอนเตรียมให้)
// เกินกำหนด = 429 problem+json + Retry-After (วินาที) ; ปรับด้วย env RATE_LIMIT_MAX / RATE_LIMIT_WINDOW_MS ; 0 = ปิด
import { problem, STATUS_TITLE } from './problem.js';

export function createRateLimiter({ max, windowMs = 60000 }) {
  const hits = new Map();
  const middleware = (req, res, next) => {
    const key = req.get('authorization');
    const now = Date.now();
    const recent = (hits.get(key) ?? []).filter((t) => now - t < windowMs);
    if (recent.length >= max) {
      const wait = Math.ceil((windowMs - (now - recent[0])) / 1000);
      return problem(res, 429, STATUS_TITLE[429], 'ส่งคำขอถี่เกินกำหนด รอตามจำนวนวินาทีใน Retry-After แล้วลองใหม่', {}, { 'Retry-After': String(wait) });
    }
    recent.push(now); hits.set(key, recent); next();
  };
  middleware.reset = () => hits.clear(); // ใช้ในเทสต์
  return middleware;
}
