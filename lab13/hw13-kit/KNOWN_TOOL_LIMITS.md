# ข้อจำกัดของ Spectator ที่ Lead ยืนยันแล้ว (การบ้าน 13 ส่วน D)

ตรวจด้วย **hotmeteor/spectator 3.0.4** (cebe/php-openapi 1.8.0, opis/json-schema 2.6.3), Laravel 13.44.1, PHPUnit 12.5.45, PHP 8.4.28
กับสัญญาเฉลย `tutor-api` (`openapi: 3.1.2`) ครบทุกชนิดคำตอบที่โจทย์บังคับ — 2 ธ.ค. 2026 (ด่าน G-CONTRACT)
หลักฐานเต็ม: `ch13/lab_assets/runs/build_G-CONTRACT.txt` (ผลรันจริง + mutant ที่ทำให้คำตอบผิดสัญญาแล้วดูว่า Spectator จับได้หรือไม่)

## สรุป

| ชนิดคำตอบ | Spectator ตรวจได้ | หมายเหตุ |
|---|---|---|
| 200, 201, 204, 400, 401, 403, 404, 409, 415, 422, webhook 204/400/403 | **ได้** (body ตาม schema; 204 = body ต้องว่าง) | ตัด `title` ออกจาก problem+json → ทุกกรณี 4xx ตก; เปลี่ยนชื่อฟิลด์ใน Resource → 200/201 ตก |
| **405** | **ไม่ได้** → ใช้เส้นทางทางเลือก (L1) | |
| header ของคำตอบ (`Location` ของ 201, `WWW-Authenticate` ของ 401) | **ไม่ได้** (L2) — body ของ 201/401 ยังตรวจได้ตามปกติ | |
| ฝั่งคำขอ: security (ไม่ส่ง Basic) | `assertValidRequest()` **ไม่จับ** (L3) | ไม่กระทบคะแนน: คำขอนี้ผิดสัญญาอยู่แล้ว จึงไม่เรียก `assertValidRequest()` |

กรณีที่อยู่ในไฟล์นี้ใช้ **เส้นทางทางเลือก** ได้คะแนนเต็มของกรณีนั้น (ตารางเส้นทางประเมินในโจทย์): Feature Test ตรวจ status + header + โครง body
ตามฟิลด์ที่สัญญาระบุ (อ้างชื่อฟิลด์/schema ใน `docs/test-plan.md`) **ติดป้ายว่า "ไม่ใช่การตรวจด้วย validator"** + Newman ผ่าน Prism proxy (โฟลเดอร์ `สำเร็จ (positive)`)
เมื่อเกี่ยวข้อง — และแนบข้อความ/ผลของ Spectator ตามที่ระบุในแต่ละข้อ

---

## L1 — 405 Method Not Allowed: Spectator ไม่ได้ตรวจ (ผ่านแบบว่างเปล่า)

- **กรณี:** `PUT /api/v1/bookings/{id}` (method ที่สัญญาไม่ประกาศ) → API ตอบ 405 problem+json + header `Allow`
- **เหตุ:** router ของ Laravel ตอบ 405 ตอนจับคู่เส้นทาง **ก่อน** middleware ของกลุ่ม `api` — middleware ของ Spectator จึงไม่ทำงาน ไม่มีผลตรวจเก็บไว้
  และสัญญาเองก็ไม่มี operation `PUT` ให้เทียบ (OpenAPI ประกาศ response ได้เฉพาะ method ที่มี)
- **ข้อความ error:** **ไม่มี** — นี่คือปัญหา: `assertValidResponse(405)`, `assertValidResponse()`, `assertValidRequest()` และ `assertPathExists()` **ผ่านทั้งหมดโดยไม่ได้ตรวจอะไร**
  ผลจริง:
  ```text
  PUT status=405 body={"type":"about:blank","title":"Method Not Allowed","status":405,"instance":"/api/v1/bookings/23"}
  spectator requestException=NULL responseException=NULL
  assertValidResponse(405), assertValidResponse(), assertValidRequest() and assertPathExists() all returned without error
  ```
  พิสูจน์ว่าว่างเปล่า: ตัด `title` (required) ออกจากคำตอบ problem+json ทุกตัว → กรณี 4xx อื่น 25 กรณีตก แต่ 405 **ยังผ่าน**
  (`body={"type":"about:blank","status":405,...}` ไม่มี `title` แล้วก็ยังผ่าน)
- **หลักฐานที่ยอมรับ:** Feature Test ตรวจ `assertMethodNotAllowed()` + `Allow` มี method ที่ใช้ได้ + `Content-Type: application/problem+json` + `type`/`title`/`status`
  (เฉลย: `BookingRequestFormatTest::test_put_is_not_allowed`) — ติดป้าย "ไม่ใช่การตรวจด้วย validator"; **เทสต์ Spectator ที่ขึ้นเขียวกับ 405 ไม่นับเป็นหลักฐาน**
- ถ้าสัญญาของกลุ่มไม่ประกาศ 405 ที่ operation ใดเลย ให้เขียนใน test plan ว่า 405 ไม่ใช่ status ของ operation ในสัญญา (ทดสอบใน Feature เท่านั้น)

## L2 — header ของคำตอบที่สัญญาบังคับ: Spectator ไม่ตรวจ

- **กรณี:** `Location` ของ 201 (`headers.Location.required: true`) และ `WWW-Authenticate` ของ 401 (`components.responses.Unauthorized.headers`)
- **เหตุ:** `Spectator\Validation\ResponseValidator::handle()` ของรุ่น 3.0.4 ตรวจเฉพาะ content type + body ตาม schema (หรือ body ว่างเมื่อสัญญาไม่มี content) — ไม่อ่าน `headers` ของ response object
- **ข้อความ error:** **ไม่มี** — ผลจริงเมื่อตั้งใจลบ header:
  ```text
  # MUTANT M4: 401 WITHOUT the WWW-Authenticate header
  ✓ list 401  ✓ create 401  ✓ get 401  ✓ update 401  ✓ delete 401        (Spectator ผ่านทั้ง 5)
  ⨯ wrong password gets 401   (Feature test assertHeader จับได้)
  # MUTANT M5: 201 WITHOUT the Location header
  ✓ create 201                                                          (Spectator ผ่าน)
  ⨯ store creates booking and returns location   (Feature test assertHeader จับได้)
  ```
- **หลักฐานที่ยอมรับ:** กรณี 201/401 ยังนับว่า Spectator ครอบคลุม (body ตรวจได้จริง) **และ**ต้องมี Feature Test `assertHeader('Location', ...)` / `assertHeader('WWW-Authenticate', ...)`
  ในกรณีเดียวกัน (เฉลย: `BookingCrudTest::test_store_creates_booking_and_returns_location`, `BookingAuthorizationTest` A1–A6) ระบุในตาราง contract ว่า "header ตรวจด้วย Feature Test"

## L3 — ฝั่งคำขอ: ไม่ส่ง credential ที่สัญญาบังคับ `assertValidRequest()` ไม่จับ

- **กรณี:** คำขอไม่มี `Authorization` กับ operation ที่สัญญาบังคับ `basicAuth`
- **ผลจริง:** `K2 GET list, no Basic -> status 401 | assertValidRequest PASSED (request NOT flagged)` (คำขอผิดสัญญาแบบอื่นถูกจับครบ: per_page=0, JSON พัง
  `Request body required!`, text/plain `Request did not match any specified media type for request body.`, title ว่าง, enum ผิด, ขาด header `Missing required header [webhook-id].`)
- **ผลต่อการให้คะแนน:** ไม่มี — ตามกติกา 2 แกน คำขอนี้ "ผิดสัญญา" จึง**ไม่เรียก** `assertValidRequest()` อยู่แล้ว; ฝั่งคำตอบ 401 ตรวจด้วย `assertValidResponse(401)` ได้ตามปกติ
  ข้อควรรู้: อย่าใช้ `assertValidRequest()` ที่ผ่าน เป็นหลักฐานว่าคำขอส่ง credential ถูกต้อง

## ไม่ใช่ข้อจำกัดของ Spectator (ตรวจแล้ว)

- **204 + body:** Spectator ตรวจ "body ต้องว่าง" (`Response body is expected to be empty.`) แต่ Laravel/Symfony ตัด body ของ 204 ทิ้งเองใน `Response::prepare()`
  (ตั้งใจให้ DELETE ตอบ `response('deleted', 204)` แล้ว ทั้ง Spectator และ Feature Test เห็น body ว่าง) — API ส่ง body กับ 204 ไม่ได้จริง
- `$ref`, `allOf` (409 `OverlapProblem`, 422 `ValidationProblem`), ชนิด `[string, 'null']` ของ 3.1, `application/problem+json`, header ของคำขอ webhook — ตรวจได้

## ถ้ากลุ่มพบข้อจำกัดใหม่กับสัญญาของกลุ่ม

ส่งข้อความ error ของ Spectator + ขั้นทำซ้ำ (คำสั่ง, ไฟล์เทสต์, ส่วนของสัญญา) ให้ Lead — Lead ทำซ้ำบนเครื่องผู้ตรวจ ถ้าทำซ้ำได้จะเพิ่มในไฟล์นี้ (มีผลกับทุกกลุ่ม)
แล้วกลุ่มใช้เส้นทางทางเลือกข้างบนได้คะแนนเต็มของกรณีนั้น; ข้อผิดพลาดจากการติดตั้ง/ตั้งค่าของกลุ่มเอง หรือสัญญาของกลุ่มผิดรูป ไม่นับเป็นข้อจำกัด
