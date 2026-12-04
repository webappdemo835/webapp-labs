# lab_final — Lab 14 ที่ทำครบทุกขั้น + ส่วนที่ผู้สอนเพิ่ม (ใช้ภายในทีมทำสื่อ ไม่ใช่ไฟล์แจก)

= `lab14-starter` + งานของนักศึกษา (ขั้น 2 route callback + `resolveUser()`, ขั้น 5a `HasApiTokens`, ขั้น 5b `auth:sanctum` + `abilities:`, ขั้น 6 `store()`)
+ ส่วนที่ไม่อยู่ใน Lab แต่ใช้ในบรรยาย/ส่งต่อบทถัดไป:
- `app/Http/Middleware/SecurityHeaders.php` (CSP, X-Frame-Options, nosniff, Referrer-Policy, HSTS เฉพาะ HTTPS) + `ApiDocsContentSecurityPolicy.php` (CSP เฉพาะ `/api-docs`)
- `config/security.php` (ตัวเลข limiter จาก `.env`, ค่า CSP/HSTS), `config/cors.php` (origin จาก `CORS_ALLOWED_ORIGINS`, exposed headers 4 ตัว, ไม่ใช้ credentials)
- limiter `ip` (global `append` หลัง `HandleCors`, นับเฉพาะ `api/*`), `api` (ต่อผู้ใช้), `login`, `tokens` ใน `AppServiceProvider`
- `bootstrap/app.php`: `$middleware->append([SecurityHeaders::class, ThrottleRequests::class.':ip'])`, 401 = `WWW-Authenticate: Bearer`, 429 problem+json คง `Retry-After`/`X-RateLimit-*`
- ลบ `AuthenticateOnceWithBasicAuth` แล้ว; `routes/api.php` มี `throttle:api` เพิ่ม
- `tests/Feature/Security/` (กลุ่ม `security`): `HstsTest`, `SecurityHeadersTest`, `RateLimitTest` (เคส 429 ทั้งหมด), `CorsTest`
- หน้า Blade ไม่มี inline style/script/event handler (ใช้ `public/js/confirm.js` และ `<progress>`) เพื่อให้ CSP `default-src 'self'` ไม่บล็อก

รันเหมือน README ของ starter; ผลรันจริง: `lab_assets/runs/build_*.txt` (บท 14)
