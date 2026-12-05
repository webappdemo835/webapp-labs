# แผนทดสอบ API — <ชื่อโครงงาน> (การบ้าน 13 ส่วน A)

> แม่แบบจาก hw13-kit — ลบบรรทัดที่ขึ้นต้นด้วย `>` และตัวอย่างในวงเล็บเหลี่ยมก่อนส่ง · ตัวอย่างที่ทำครบดูเฉลย `HW13_code/docs/test-plan.md`

สัญญาที่ทดสอบ: `public/docs/openapi.yaml` (OpenAPI 3.1.2) · ข้อมูลตั้งต้นของ Postman: [`php artisan migrate:fresh --seed` บนฐาน `<กลุ่ม>_api`] ·
Feature/Contract test: ฐาน `<กลุ่ม>_api_test` + `RefreshDatabase` + [factory/seeder/ไฟล์ JSON ที่ใช้]

## 1. ขอบเขต

> ขอบเขตบังคับ = CRUD ของ resource หลัก (C1 ของการบ้าน 12) ทุก operation ที่สัญญาประกาศ + `POST /api/v1/webhooks/notify` · ทดสอบเฉพาะ operation แท็ก `implemented`

| operation (operationId) | แท็ก | security ในสัญญา | อยู่ในขอบเขตบังคับ | status ที่สัญญาประกาศ |
|---|---|---|---|---|
| [`GET /api/v1/<resource>` (list...)] | implemented | [Basic / `security: []` + เหตุผล] | ใช่ | [200, 401, 422] |
| `POST /api/v1/webhooks/notify` | implemented | `security: []` + ลายมือชื่อ | ใช่ | [204, 400, 403] |

**ไม่ครอบคลุมในรอบนี้ (พร้อมเหตุผล):** [เช่น 500 ทำให้เกิดจากภายนอกไม่ได้ · operation `mock-only` · operation อื่นที่ไม่บังคับ — "ไม่ครอบคลุมในรอบนี้"]

> สัญญาประกาศ negative ของ operation ใดน้อยกว่า 2 กรณี → เขียนเหตุผลที่นี่ (ไม่หักคะแนน)

## 2. บัญชีและ fixture

| ใช้ที่ | ผู้ใช้ / ข้อมูล | ที่มา |
|---|---|---|
| Postman/Newman | [บัญชีสาธิตแต่ละ role] | seeder (รหัสผ่านส่งตอนรัน `--env-var "password=..."` — ห้ามเก็บในไฟล์) |
| Feature/Contract | [`User::factory()` + state ของ role, factory ของ resource หลัก] | สร้างใหม่ในแต่ละ test method — ไม่เดา id |
| Feature (webhook) | [ตาราง/แถวที่ webhook เปลี่ยน] | `tests/Support/SignsWebhook.php` + `PARTNER_WEBHOOK_SECRET` ค่าทดสอบใน `phpunit.xml` |

## 3. ตารางกรณีทดสอบ (หนึ่งตารางต่อ operation)

> ชนิด: + positive · − negative · ขอบ = ค่าขอบ · **แกน ก** = คำขอตรงสัญญาหรือไม่ (ตรง/ผิด) · **แกน ข** = ผลทางธุรกิจที่คาด ·
> ทุก status ที่สัญญาประกาศต้องมีอย่างน้อย 1 แถว (หรือเหตุผลในหัวข้อ 1) · ความปลอดภัยตามตารางของโจทย์: operation ที่ป้องกันด้วย Basic → 401 + `WWW-Authenticate`
> และ 403 เฉพาะช่อง role × operation ที่ policy ห้ามจริง; operation public ไม่ต้องมี 401/403; webhook → 400/403 ลายมือชื่อ/403 timestamp/204/204 ส่งซ้ำไม่เกิดแถวใหม่

### 3.1 [METHOD /api/v1/... (US-xx)]

| รหัส | คำขอ | ข้อมูล/fixture | ผลที่คาด (status + สิ่งที่ตรวจใน body/header/ฐาน) | ชนิด | แกน ก | แกน ข | Postman | Feature | Contract |
|---|---|---|---|---|---|---|---|---|---|
| [X-1] | [member สร้าง ...] | [factory ...] | [201; `Location`; `data.title`; แถวในฐาน] | + | ตรง | 201 | [P2] | [F-C1] | [K4] |
| [X-2] | [ไม่ส่ง Basic] | — | [401 + `WWW-Authenticate`; ไม่มีแถวใหม่] | − | ผิด | 401 | [N3] | [A2] | [K6] |

## 4. ตารางครอบคลุม Contract (ส่วน D)

> Spectator: `assertValidResponse(status)` ทุกแถว · `assertValidRequest()` เฉพาะแกน ก = ตรง · กรณีที่อยู่ใน `KNOWN_TOOL_LIMITS.md` ใช้เส้นทางทางเลือก (ระบุและแนบผล)

| operation | status | กรณี | แกน ก | แกน ข | assertValidRequest | assertValidResponse | หลักฐาน |
|---|---|---|---|---|---|---|---|
| [createX] | 201 | [K4] | ตรง | 201 | เรียก | 201 | Spectator (body) + Feature `assertHeader('Location')` — L2 |
| [createX] | 401 | [K6] | ผิด | 401 | ไม่เรียก | 401 | Spectator (body) + Feature `assertHeader('WWW-Authenticate')` — L2 |
| [(ไม่มีในสัญญา) PUT] | 405 | [H7] | ผิด | 405 | — | — | L1: Feature status + `Allow` + problem+json (ไม่ใช่การตรวจด้วย validator) |

ชั้น 2: Newman ผ่าน Prism proxy เฉพาะโฟลเดอร์ `สำเร็จ (positive)` ไม่มี `sl-violations` — [ผลที่แนบ]

## 5. จุดที่สัญญากับโค้ดไม่ตรง (ส่วน D(3))

| พบที่ | จุด | ตัดสิน (สัญญาผิด / โค้ดผิด / ข้อจำกัดของเครื่องมือ) | แก้ (ไฟล์, commit; แก้สัญญา → `docs/api-changelog.md`) |
|---|---|---|---|
| [K12] | [...] | [...] | [...] |
