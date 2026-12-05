// auth.js — request id + log หนึ่งบรรทัดต่อคำขอ (ขั้น 5) และตรวจ Bearer token (401)
import { randomUUID } from 'node:crypto';
import { problem, STATUS_TITLE } from './problem.js';

export function requestLog(enabled = true) {
  return (req, res, next) => {
    const id = randomUUID(); const t0 = process.hrtime.bigint();
    req.id = id; res.set('X-Request-Id', id);
    // 'close' เกิดครั้งเดียวทั้งตอนส่งคำตอบจบและตอนที่การเชื่อมต่อขาดกลางทาง (completed บอกว่าส่งจบหรือไม่)
    // log เส้นทางแบบแม่แบบ (/api/v1/tasks/:id) ไม่ใช่ path จริง เพราะ path จริงอาจมีข้อมูลส่วนตัวหรือ token
    if (enabled) res.once('close', () => console.log(JSON.stringify({
      request_id: id, method: req.method,
      route: req.route ? `${req.baseUrl}${req.route.path}` : 'unmatched',
      status: res.statusCode, completed: res.writableFinished,
      ms: Number((process.hrtime.bigint() - t0) / 1000000n),
    })));
    next();
  };
}

// ตรวจ Authorization: Bearer <token> กับ tokens.json ; ไม่ส่ง/รูปผิด/ไม่รู้จัก/หมดอายุ/ถูกเพิกถอน = 401 เหมือนกันหมด
export function authenticate(tokens, findUser) {
  return (req, res, next) => {
    const m = /^bearer +(\S+)$/i.exec(req.get('authorization') ?? '');
    const t = m && tokens[m[1]];
    if (!t || t.state !== 'active') {
      return problem(res, 401, STATUS_TITLE[401], 'ต้องส่ง API token ที่ถูกต้องใน header Authorization: Bearer', {}, { 'WWW-Authenticate': 'Bearer' });
    }
    req.user = findUser(t.user_id);
    req.abilities = t.abilities;
    next();
  };
}
