// problem.js — ตัวช่วยตอบ problem+json (RFC 9457) ที่ใช้ร่วมกันทั้งแอป (ผู้สอนเตรียมให้)
export const STATUS_TITLE = {
  400: 'Bad Request', 401: 'Unauthorized', 403: 'Forbidden', 404: 'Not Found', 405: 'Method Not Allowed',
  409: 'Conflict', 413: 'Content Too Large', 415: 'Unsupported Media Type', 422: 'Unprocessable Content',
  429: 'Too Many Requests', 500: 'Internal Server Error',
};

// ตอบ application/problem+json: { type, title, status, detail?, instance, ...extra }
export function problem(res, status, title, detail, extra = {}, headers = {}) {
  for (const [k, v] of Object.entries(headers)) res.set(k, v);
  return res.status(status).type('application/problem+json').json({
    type: 'about:blank', title, status, ...(detail ? { detail } : {}),
    instance: res.req.originalUrl.split('?')[0], ...extra,
  });
}

// สร้าง error ที่มี status เพื่อ next(fail(...)) ไปให้ตัวจัดการข้อผิดพลาดกลาง
export const fail = (status, detail, extra, headers) => Object.assign(new Error(detail), { status, detail, extra, headers });
