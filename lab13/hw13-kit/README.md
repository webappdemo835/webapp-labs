# hw13-kit — ชุดเสริมการบ้าน 13 (คัดลอก/merge เข้า repo โครงงานของกลุ่ม `project-api/`)

ทำบน API ของการบ้าน 12 ของกลุ่ม (operation แท็ก `implemented`) — ขอบเขตบังคับ: **CRUD ของ resource หลัก + `POST /api/v1/webhooks/notify`**
ตัวอย่างที่ทำครบทั้งชิ้น (โครงงานอ้างอิง tutor-api) อยู่ในเฉลยหลังกำหนดส่ง · ตัวอย่างเทสต์ใน kit เขียนกับ tutor-api และรันผ่านจริงแล้ว (แทน GROUP เป็น tutor)

**คำว่า `GROUP` ในทุกไฟล์ = ชื่อกลุ่ม** ตัวพิมพ์เล็ก a–z 0–9 `_` (เช่น `g07`) — ใช้ชื่อเดียวกับฐานของการบ้าน 12 (`<กลุ่ม>_api` / `<กลุ่ม>_api_app`)
แก้ด้วย Replace All ของ VS Code ทั้งไฟล์ (รวมคอมเมนต์) แล้วตรวจ: `findstr /s /n GROUP *.php *.xml *.sql` (PowerShell ในรากโปรเจกต์) ต้องไม่เหลือ
ตัวอย่างเทสต์ใช้ state `admin()`, `guest()`, `withPhone()` ของ `UserFactory` ในเฉลย — กลุ่มเพิ่ม state แบบเดียวกันใน factory ของตน (role ไม่อยู่ใน `$fillable` ก็ตั้งผ่าน factory ได้)

## ไฟล์ในชุด วางที่ไหน และต้องแก้อะไร

| ไฟล์ใน kit | วางที่ (ใน repo ของกลุ่ม) | วิธีวาง | ต้องแก้ |
|---|---|---|---|
| `database/sql/GROUP_api_test_db.sql` (+ `_reset.sql`) | `database/sql/<กลุ่ม>_api_test_db.sql` | คัดลอก + เปลี่ยนชื่อไฟล์ | แทน `GROUP` ทุกที่ (role/ฐาน 4 ชื่อ); รัน `psql -U postgres -d postgres -f ...` ครั้งเดียว — ท้ายผลต้องได้ `<กลุ่ม>_api_test_app` = t เฉพาะ `<กลุ่ม>_api_test` |
| `phpunit.xml` | รากโปรเจกต์ | ทับ หรือ merge บรรทัด `APP_ENV`, `DB_*`, `QUEUE_CONNECTION`, `PARTNER_*` | `DB_DATABASE`=`<กลุ่ม>_api_test`, `DB_USERNAME`=`<กลุ่ม>_api_test_app`; ถ้า config ของกลุ่มอ่าน secret ของ webhook จากตัวแปรชื่ออื่น ให้เปลี่ยนชื่อ `PARTNER_WEBHOOK_SECRET` ตาม (ค่าต้องเป็น `whsec_` + base64 ตามที่ตัวตรวจของกลุ่มรับ) |
| `tests/TestCase.php` | `tests/TestCase.php` | ทับ (ถ้ามีโค้ดของกลุ่มเอง merge เมธอด `setUpTraits`, `setUp`, `assertSafeTestDatabase` + ค่าคงที่) | `ALLOWED_DB`, `ALLOWED_ROLE` (แทน `GROUP`); ห้ามลบข้อตรวจ 7 ข้อ — ไม่มีด่าน = ส่วน C ได้ 0 ในการตรวจรอบแรก |
| `tests/Support/SignsWebhook.php` | `tests/Support/SignsWebhook.php` | คัดลอก | ปกติไม่ต้องแก้ (ใช้ `config('services.partner.webhook_secret')` — ถ้า config key ของกลุ่มต่าง แก้บรรทัดเดียวใน `webhookSignature()`; แก้ `webhookPayload()` ให้ตรง schema webhook ของกลุ่ม) |
| `tests/Feature/Api/ExampleWebhookTest.php` | `tests/Feature/Api/` | คัดลอกเป็นจุดเริ่ม | 4 กรณี: 400 ขาด header · 403 ลายมือชื่อผิด · 403 timestamp เก่า (`Carbon::setTestNow`) · 204 + ส่งซ้ำไม่เกิดแถวใหม่ — แก้ model/ตารางที่ webhook เปลี่ยนให้เป็นของกลุ่ม |
| `tests/Feature/Api/ExamplePartnerFakeTest.php` | `tests/Feature/Api/` | คัดลอก (ไม่บังคับ) | ตัวอย่าง `Http::fake()` ของ endpoint ที่เรียก partner (C2) — แก้ URL/endpoint/body; ใช้ได้เมื่อโค้ดเรียกด้วย `Http` facade |
| `config/spectator.php` | `config/spectator.php` | คัดลอก | ไม่ต้องแก้ถ้าสัญญาอยู่ที่ `public/docs/openapi.yaml` (ตามการบ้าน 12) |
| `tests/Feature/Api/ExampleContractTest.php` | `tests/Feature/Api/` | คัดลอกเป็นจุดเริ่ม | path / factory / status ของ resource หลักของกลุ่ม — ติดตั้งก่อน: `composer require --dev hotmeteor/spectator:3.0.4` (commit `composer.json` + `composer.lock`) |
| `tools/package.json` + `tools/package-lock.json` | `tools/` | ถ้า `tools/package.json` ของกลุ่มยังเป็นของวิชา (Redocly 2.84.0 + Prism 5.16.0 ไม่มีอย่างอื่น) → ทับทั้งสองไฟล์; ถ้าเพิ่มอะไรเอง → คัดลอกเฉพาะสคริปต์ `api-test`, `api-test:proxy` แล้ว `npm.cmd install --prefix tools --save-dev --save-exact newman@6.2.3` | ชื่อไฟล์ collection ในสคริปต์ = `../postman/project-api.postman_collection.json` → เปลี่ยนเป็นชื่อไฟล์ของกลุ่มถ้าไม่ใช่ชื่อนี้; แล้ว `npm.cmd ci --prefix tools` |
| `postman/direct.postman_environment.json`, `postman/proxy.postman_environment.json` | `postman/` | Import ใน Postman เป็นจุดเริ่ม แล้ว **Export ทับ** | ใส่อีเมลบัญชีสาธิตของกลุ่ม + ตัวแปรที่ใช้เพิ่ม; `password` ชนิด secret **ค่าว่าง** (ส่งตอนรัน `--env-var "password=..."`); `baseUrl` ต่างกันเท่านั้น (8000 / 4011) |
| `docs/test-plan.md` | `docs/test-plan.md` | คัดลอก | เติมทุกตาราง (รวมตาราง contract 2 แกน) |
| `KNOWN_TOOL_LIMITS.md` | ไม่ต้องคัดลอก (อ้างถึง) | — | ข้อจำกัดของ Spectator ที่ยืนยันแล้ว + หลักฐานทางเลือกที่ยอมรับ |
| — | `.gitignore` | เพิ่มบรรทัด | `/storage/newman` (JUnit XML ของ Newman ไม่ commit) |

## ลำดับแนะนำ

1. รัน SQL (แก้ `GROUP` แล้ว) → วาง `phpunit.xml` + `tests/TestCase.php` → `php artisan config:clear` → `php artisan test` (เทสต์เดิมของกลุ่มต้องยังผ่านบน `<กลุ่ม>_api_test`)
   - ถ้าเห็น `หยุดก่อน migrate: ...` = ด่านทำงาน อ่านเหตุในข้อความ (ลืมแก้ `GROUP`, เคยสั่ง `config:cache`, ชื่อฐาน/role ไม่ตรง)
2. factory ของ resource หลัก (`php artisan make:factory`) + โมเดลใช้ `HasFactory` → เขียน Feature Tests CRUD / Validation (`#[DataProvider]` ≥ 4 ชุด) / Authorization
   - provider เป็น `public static` คืนค่าธรรมดาเท่านั้น — ห้ามเรียก `Model::factory()`, `base_path()`, `config()` ใน provider
   - API ของวิชายืนยันตัวตนแบบ stateless → `withBasicAuth($user->email, 'password')` (ไม่ใช่ `actingAs`) และ 1 identity ต่อ test method
   - คำขอที่ส่งเนื้อหาดิบด้วย `$this->call(...)` (JSON พัง, text/plain) ไม่ได้ header ของ `withBasicAuth()` ให้เอง — ส่ง server vars ผ่าน
     `$this->transformHeadersToServerVars([...])` (ตัวอย่างใน `SignsWebhook::postRawWebhook`)
3. webhook ด้วย `SignsWebhook` → Spectator → Postman/Newman (`npm.cmd --prefix tools run api-test -- --env-var "password=..."` 2 รอบ; `api-test:proxy` กับโฟลเดอร์ positive เท่านั้น)
4. หลักฐานจับบั๊ก 1 กรณี (ตั้งใจทำให้พัง → ผลที่ตก → แก้กลับ) + README ส่วน "วิธีรันเทสต์" + `docs/contributions.md`

## ค่าสาธิตใน kit (ไม่ใช่ secret)

`api-test-demo-2026` (รหัสของ role ทดสอบ ใน SQL และ `phpunit.xml`), `PARTNER_WEBHOOK_SECRET` / `PARTNER_TOKEN` ค่าทดสอบใน `phpunit.xml` — ใช้บนเครื่องตัวเองเท่านั้น
ห้ามใส่ secret จริง (รหัสบัญชี Postman/GitHub/ฐานข้อมูลจริง, `APP_KEY` จริง, token ของบริการจริง) ในไฟล์ใด ๆ ที่ส่ง
