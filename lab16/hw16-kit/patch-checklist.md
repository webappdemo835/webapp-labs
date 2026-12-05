# รายการตรวจแพตช์ Laravel สำหรับ API ของกลุ่ม (Sanctum SPA)

ทำบนสำเนา/branch แล้วตรวจทีละข้อ (แพตช์ taskboard ติดตั้งด้วย `php patch.php install <โฟลเดอร์ API>` และถอยได้ด้วย `rollback`)

- [ ] `bootstrap/app.php`: เปิด `statefulApi()` + middleware ตรวจ Origin ของคำขอที่มีคุกกี้เซสชัน
- [ ] `config/cors.php`: `supports_credentials = true`, origin = `http://127.0.0.1:5173` เท่านั้น (ห้าม `*` เมื่อใช้คุกกี้), allow headers มี `x-xsrf-token`
- [ ] `.env`: `SESSION_DRIVER=database`, `SESSION_DOMAIN=null`, `SESSION_SAME_SITE=lax`, `SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173`, `CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173`
- [ ] เส้นทาง: `POST /api/v1/auth/login` (มี throttle), `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`
- [ ] เปลี่ยนชื่อ guard/model ให้ตรงกับโครงงาน (taskboard ใช้ `User`)
- [ ] Bearer token เดิมยังใช้ได้ (คำขอไม่มี Origin = ทางเดิม)
- [ ] ตรวจด้วย `check-patch.ps1` (419 ไม่มี X-XSRF-TOKEN, 403 Origin ผิด, 401 ไม่ล็อกอิน, 429 ล็อกอินถี่เกิน)
- [ ] เทสต์ PHPUnit เดิมทั้งชุดยังผ่าน (CORS test ที่ตรวจ credentials ต้องปรับตามนโยบายใหม่)
