# Test matrix ขั้นต่ำของ ai-service (ต้องทำให้ครบใน collection ของกลุ่ม; assertion 3 ชั้นทุกคำขอ: status / ชนิดเนื้อหา / ฟิลด์สำคัญ)

| # | คำขอ | status | Content-Type | ฟิลด์ที่ต้อง assert |
|---|---|---|---|---|
| 1 | GET /healthz | 200 | application/json | `ok` = true |
| 2–5 | POST /v1/suggestions ชื่องานของแต่ละหมวด | 200 | application/json | `category` ใน 4 ค่า, `scores` รวม 1±0.001, `confidence` = `scores[category]`, `model_version` ตรงรูปแบบ, `needs_review` เป็น boolean |
| 6 | ไม่มี header Authorization | 401 | application/problem+json | `WWW-Authenticate: Bearer`, `status` = 401 |
| 7 | คีย์ผิด | 401 | application/problem+json | เหมือนข้อ 6 |
| 8 | ชื่องานว่าง/ช่องว่างล้วน | 422 | application/problem+json | `errors.title` เป็นอาร์เรย์ |
| 9 | ชื่องาน 101 ตัวอักษร | 422 | application/problem+json | `errors.title` |
| 10 | ฟิลด์เกิน | 422 | application/problem+json | `errors.body`, ค่าที่ส่งไปไม่ถูกสะท้อนกลับ |
| 11 | ชื่องานเป็นตัวเลข | 422 | application/problem+json | `errors.title` |
| 12 | JSON ผิดรูป | 422 | application/problem+json | `errors.body` |
| 13 | GET /v1/suggestions | 405 | application/problem+json | header `Allow` มี POST |
| 14 | GET /openapi.json | 200 | application/json | `securitySchemes.HTTPBearer`, 401/422 เป็น problem+json |

Negative control: ทำให้ response ผิดจงใจหนึ่งจุด (เช่นเปิด `AI_CHAOS=bad_json`) แล้ว Newman ต้องล้ม (exit 1) — ผู้ตรวจรันซ้ำ
คีย์: ไฟล์ environment เก็บ `ai_key` เป็นค่าว่าง ใส่ตอนรันด้วย `--env-var "ai_key=..."` เท่านั้น
