// config.js — อ่านและตรวจตัวแปรสภาพแวดล้อม (ขั้น 2) ถ้าไม่ถูกต้อง = หยุดทันทีพร้อมข้อความไทย (fail fast)
// process.env: ไม่ตั้ง = undefined และทุกค่าเป็นสตริง จึงต้องแปลงและตรวจเอง
export function loadConfig(env = process.env) {
  const raw = env.PORT ?? '3000';
  if (!/^\d+$/.test(raw) || Number(raw) < 1 || Number(raw) > 65535) {
    throw new Error(`PORT ต้องเป็นจำนวนเต็ม 1–65535 แต่ได้ "${raw}"`);
  }
  const appEnv = env.APP_ENV ?? 'local';
  if (!['local', 'production'].includes(appEnv)) throw new Error(`APP_ENV ต้องเป็น local หรือ production แต่ได้ "${appEnv}"`);
  const rateMax = env.RATE_LIMIT_MAX ?? '0';
  if (!/^\d+$/.test(rateMax)) throw new Error(`RATE_LIMIT_MAX ต้องเป็นจำนวนเต็มไม่ติดลบ แต่ได้ "${rateMax}"`);
  return {
    port: Number(raw), appEnv, host: '127.0.0.1',
    rateLimit: Number(rateMax) > 0 ? { max: Number(rateMax), windowMs: Number(env.RATE_LIMIT_WINDOW_MS ?? 60000) } : null,
    logRequests: env.LOG_REQUESTS !== '0',
    // เส้นทางทดสอบ error 500 ใช้ได้เฉพาะ APP_ENV=local
    exposeTestRoutes: appEnv === 'local' && env.EXPOSE_TEST_ROUTES === '1',
  };
}
