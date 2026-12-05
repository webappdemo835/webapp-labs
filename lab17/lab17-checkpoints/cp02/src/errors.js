// errors.js — ตัวจัดการข้อผิดพลาดกลาง (ผู้สอนเตรียมให้ส่วนแปลง error ของ parser)
// ตอบ problem+json เสมอ และไม่รั่วข้อความภายใน (500 ตอบข้อความกลาง ๆ แล้ว log ฝั่งเซิร์ฟเวอร์)
import { problem, STATUS_TITLE } from './problem.js';

export function errorHandler(err, req, res, next) {
  if (res.headersSent) return next(err);
  // error ของ express.json(): JSON พัง = 400, ใหญ่เกิน = 413, charset/encoding ไม่รองรับ = 415
  if (err.type === 'entity.parse.failed') return problem(res, 400, STATUS_TITLE[400], 'เนื้อหาของคำขอต้องเป็น JSON object ที่ถูกรูปแบบ');
  if (err.type === 'entity.too.large') return problem(res, 413, STATUS_TITLE[413], 'เนื้อหาของคำขอใหญ่เกินกำหนด');
  if (err.type === 'charset.unsupported' || err.type === 'encoding.unsupported') return problem(res, 415, STATUS_TITLE[415], 'รองรับเฉพาะ UTF-8');
  const status = err.status ?? err.statusCode;
  if (status === 409) return problem(res, 409, 'เปลี่ยนสถานะข้ามขั้นไม่ได้', err.detail, err.extra ?? {}, err.headers ?? {});
  if (status === 422) return problem(res, 422, 'ข้อมูลไม่ผ่านการตรวจสอบ', err.detail, { type: 'https://example.com/problems/validation-error', ...(err.extra ?? {}) }, err.headers ?? {});
  if (status && status < 500) return problem(res, status, STATUS_TITLE[status] ?? 'Error', err.detail, err.extra ?? {}, err.headers ?? {});
  console.error('ERR', err.message); // ฝั่งเซิร์ฟเวอร์เท่านั้น ไม่ส่งให้ผู้ใช้
  return problem(res, 500, STATUS_TITLE[500], 'เกิดข้อผิดพลาดภายในระบบ');
}
