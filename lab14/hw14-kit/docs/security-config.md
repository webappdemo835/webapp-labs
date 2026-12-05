# การตั้งค่าความปลอดภัยของ <ชื่อโครงงาน> (การบ้าน 14 ส่วน A) — ตารางผลจริง

วันที่รัน: <วันที่> · เครื่อง: <Windows/PHP/Laravel รุ่น — จาก `php -v`, `php artisan --version`> · URL ที่ตรวจ: `http://127.0.0.1:8000`
ทุกช่อง "ผลจริง" คัดลอกจากผลรันของกลุ่มเอง (ห้ามคัดลอกจากเฉลย) — แนบไฟล์ผลรันหรือภาพไว้ใน `docs/evidence/`

## 1. Security Headers (middleware `SecurityHeaders`)

| header | ค่าที่ตั้ง | ใส่ที่ไหน | เหตุผล |
|---|---|---|---|
| `Content-Security-Policy` | | | |
| `Content-Security-Policy` ของหน้า Swagger UI / หน้าอื่นที่ต้องใช้ค่าต่าง (ถ้ามี) | | | วิธีหาค่า: รายงาน CSP ใน Console ก่อน/หลัง |
| `X-Frame-Options` | | | |
| `X-Content-Type-Options` | | | |
| `Referrer-Policy` | | | |
| `Strict-Transport-Security` | | เฉพาะคำขอ HTTPS (`$request->isSecure()`) | |

| เส้นทางที่ตรวจ (`curl.exe -I`) | Laravel ตอบ / ไฟล์ static | status | header ที่ได้จริง |
|---|---|---|---|
| `<หน้าเว็บของกลุ่ม เช่น /privacy>` | Laravel | | |
| `<หน้าเอกสาร API เช่น /api-docs>` | Laravel | | |
| `<ไฟล์ static เช่น /docs/swagger-ui.css>` | static (ไม่ผ่าน middleware — อธิบาย) | | |
| `<API ไม่ส่ง credential>` | Laravel | 401 | |

HSTS สองกิ่ง (`php artisan test --filter HstsTest`): ผลจริง <...> — เขียนประโยค "เป็นการทดสอบ middleware ไม่ใช่การพิสูจน์ว่าเบราว์เซอร์บังคับ HSTS บน HTTPS จริง"
หน้าเว็บ/Swagger UI ไม่พังหลังใส่ CSP: <ภาพ Console ไม่มีรายงาน CSP + หน้าทำงาน (Try it out)>

## 2. Rate Limiting (ตามกลไกยืนยันตัวตนที่โครงงานใช้: <Basic / Sanctum>)

| limiter | ลงทะเบียนที่ | นับอะไร / คีย์ | ค่า (`.env`) | เหตุผลของตัวเลข |
|---|---|---|---|---|
| `ip` | global `append` (หลัง CORS) | `api/*` ต่อ IP ก่อนยืนยันตัวตน; พาธอื่น `Limit::none()` | `RATE_LIMIT_IP=` | |
| `<api / login / tokens>` | | | | |

- ที่เก็บตัวนับ: <cache store ใน .env + ผลดูตาราง/คีย์จริง>
- วิธีรีเซ็ต / เงื่อนไขทดสอบที่ทำซ้ำได้: <cache:clear, RateLimiter::clear ในเทสต์, โปรไฟล์ Newman>
- ผลกระทบเมื่อหลายคนใช้ IP เดียว (NAT ของมหาวิทยาลัย): <...>
- ผลจริง 429 (`curl.exe -i` หรือ `check-security.php`): `Retry-After` = <...>, `X-RateLimit-Limit` = <...>, CORS header = <...>

## 3. CORS (`config/cors.php`) — หรือ deny-all/same-origin พร้อมเหตุผล

| ค่า | ตั้งเป็น | เหตุผล |
|---|---|---|
| `paths` | | |
| `allowed_origins` (จาก `.env`) | | ไม่ใช้ `*` (นโยบายของวิชา) |
| `allowed_methods` / `allowed_headers` | | |
| `exposed_headers` | `Location, Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining` | |
| `supports_credentials` | | |

| กรณี | ผลจริง |
|---|---|
| preflight จาก origin ที่อนุญาต | |
| preflight จาก origin ที่ไม่อนุญาต (ดูว่า `Access-Control-Allow-Origin` **ไม่ใช่ origin ของผู้ขอ** — ถ้ารายการมี origin เดียว Laravel ตอบ origin นั้นเสมอ) | |
| `cors-test.html` จาก origin ที่อนุญาต (ปุ่ม 1–4, ค่า header ที่ JavaScript อ่านได้) | |
| `cors-test.html` จาก origin อื่น (`http://localhost:8001`) — ข้อความใน Console | |

## 4. ผล `check-security.php`

<วางผลเต็ม + exit code>
