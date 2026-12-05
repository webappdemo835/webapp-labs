# บันทึกการเปลี่ยนสัญญา API — Taskboard API (`/api/v1`)

## 2.0.0 — 2 ธ.ค. 2026 (Lab 14)
- **breaking:** เปลี่ยนการยืนยันตัวตนจาก HTTP Basic (อีเมล + รหัสผ่านทุกคำขอ) เป็น **Bearer token ของ Laravel Sanctum**
  - `securitySchemes`: `basicAuth` → `bearerAuth` (`type: http`, `scheme: bearer`)
  - 401 ตอบ `WWW-Authenticate: Bearer` (เดิม `Basic realm="taskboard"`)
  - ผู้เรียกเดิมที่ส่ง Basic ได้ 401 ทุกคำขอ — ต้องออก token ที่หน้า `/settings/tokens` แล้วส่ง `Authorization: Bearer <token>`
- ใหม่: ability ของ token — GET ต้องมี `tasks:read`, POST/PATCH/DELETE ต้องมี `tasks:write`; ไม่มี → 403 (Policy ตามบทบาทยังตัดสินอีกชั้น)
- ใหม่: 429 Too Many Requests (+ `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`) จาก limiter ต่อ IP และต่อผู้ใช้
- ใหม่: GET รายการ/รายละเอียดอาจได้ 403 เมื่อ token ไม่มี `tasks:read`
- ยอมเปลี่ยนแบบ breaking ได้เพราะเป็นโปรเจกต์เรียนในเครื่อง — ระบบที่มีผู้เรียกจริงต้องวางแผนย้ายและเปิดสองวิธีคู่กันช่วงหนึ่ง

## 1.0.0 — Lab 12
- สัญญาแรก: CRUD ของ `/api/v1/tasks`, HTTP Basic, ข้อผิดพลาดเป็น `application/problem+json`
