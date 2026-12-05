// handlers.js — 404 ของเส้นทางที่ไม่มี, 405 + Allow, เส้นทางทดสอบ 500 (ขั้น 11)
import { problem, STATUS_TITLE } from './problem.js';

// Express ไม่ตอบ 405 เอง: .all() ก่อน auth (Laravel ตัดสินเส้นทางก่อน middleware) ; HEAD อยู่ใน Allow เพราะ Express ตอบ HEAD ด้วยตัวจัดการของ GET
const ALLOW = { '/api/v1/tasks': ['GET', 'HEAD', 'POST'], '/api/v1/tasks/:id': ['GET', 'HEAD', 'PATCH', 'DELETE'] };
export function methodGuard(app) {
  for (const [path, methods] of Object.entries(ALLOW)) {
    app.all(path, (req, res, next) => (methods.includes(req.method)
      ? next() : problem(res, 405, STATUS_TITLE[405], null, {}, { Allow: methods.join(', ') })));
  }
}
// ท้ายสุด: middleware ที่ไม่ระบุ path (Express 5 ไม่รับ app.all('*'))
export const notFound = (req, res) => problem(res, 404, STATUS_TITLE[404], null);
// เส้นทางทดสอบ: throw ใน async handler ต้องถึงตัวจัดการข้อผิดพลาดเอง และไม่รั่วข้อความ (เปิดด้วย EXPOSE_TEST_ROUTES=1 เฉพาะ APP_ENV=local)
export function testRoutes(app) {
  app.get('/api/v1/_boom', async () => { throw new Error('secret internal detail'); });
}
