# สัญญา API ของงาน — `/api/v1/tasks` (Lab 12)

สัญญานี้เป็นตัวตั้ง: `public/docs/openapi.yaml` และ `php tools/check-api.php --suite=lab` ต้องตรงกับตารางนี้ทุกช่อง
ผลไม่ตรง = แก้โค้ดให้ตรงสัญญา แก้สัญญาได้เฉพาะเมื่อพบว่าสัญญาผิดจริง และต้องจดเหตุผลในตารางบันทึกผล

- ที่อยู่: `http://127.0.0.1:8000` (`php artisan serve` ผูก 127.0.0.1 เท่านั้น ห้ามใช้ `--host=0.0.0.0`)
- ยืนยันตัวตน: HTTP Basic ทุกคำขอ (อีเมล + รหัสสาธิต `taskboard-demo-2026` ของผู้ใช้ใน seeder) ไม่มี session
- เนื้อหาที่ส่ง (POST/PATCH): `Content-Type: application/json` เป็น JSON object เท่านั้น
- ข้อผิดพลาดทุกแถวเป็น `application/problem+json` (RFC 9457: `type`, `title`, `status`, `detail`, `instance` + `errors` สำหรับ 422)
- ทุก operation มี **401** (ไม่ส่ง/ผิด Basic + `WWW-Authenticate: Basic realm="taskboard"` ต้องมีเสมอ) และ **500** ร่วมกัน (ไม่เขียนซ้ำในตาราง)

| Method + URI | ใช้ทำอะไร | สำเร็จ | ผิดพลาดเฉพาะ operation |
|---|---|---|---|
| `GET /api/v1/tasks?status=&page=&per_page=` | รายการงาน กรองสถานะ แบ่งหน้า (เรียง `id`) | 200 `data`/`links`/`meta` | 422 `status` นอก todo/doing/done, `page` < 1, `per_page` นอก 1–50 |
| `POST /api/v1/tasks` | สร้างงาน | 201 + `Location` + งานที่สร้าง | 400 JSON ผิดรูป/ไม่ใช่ object · 403 guest · 415 ไม่ใช่ JSON · 422 ชื่อว่าง/ยาวเกิน 100/โปรเจกต์ไม่มี/ชื่อซ้ำในโปรเจกต์/มีฟิลด์นอกสัญญา (รวม `status`) · 409 ชื่อชนกันตอนบันทึก |
| `GET /api/v1/tasks/{id}` | ดูงาน 1 ชิ้น | 200 | 404 |
| `PATCH /api/v1/tasks/{id}` | แก้บางฟิลด์ (`title`, `status`, `assignee_id`, `due_date`) | 200 งานหลังแก้ | 400 · 403 (guest / member ที่ไม่ใช่ผู้รับผิดชอบ) · 404 · 415 · 422 (ค่าผิด, ชื่อซ้ำกับงานอื่นในโปรเจกต์, ฟิลด์นอกสัญญา) · 409 สถานะข้ามขั้น (todo → doing → done ทีละขั้น) หรือชื่อชนกันตอนบันทึก |
| `DELETE /api/v1/tasks/{id}` | ลบงาน (ไฟล์แนบบนดิสก์ถูกลบตามหลัง commit) | 204 ไม่มีเนื้อหา | 403 (member/guest) · 404 |

นอกตาราง (พฤติกรรมของทั้งเซิร์ฟเวอร์ ไม่อยู่ใน `paths` ของ `openapi.yaml`):
- method ที่ไม่มีใน path นั้น เช่น `PUT /api/v1/tasks/1` → 405 + header `Allow` (method ที่ URI นั้นรองรับ)
- path ที่ไม่มี เช่น `/api/v1/nothing` → 404

ลำดับการตรวจเมื่อผิดหลายอย่างพร้อมกัน: ยืนยันตัวตน (401) → หางาน (404) → ชนิดเนื้อหา/JSON (415/400) → สิทธิ์ (403) → ข้อมูล (422) → กฎธุรกิจ (409)

ฟิลด์ของงานที่ตอบกลับ (`data`): `id`, `project_id`, `title`, `status`, `assignee_id` (null ได้), `due_date` (`YYYY-MM-DD` หรือ null),
`created_at`, `updated_at` (ISO 8601 พร้อมเขตเวลา)

PATCH: ไม่ส่งฟิลด์ = ไม่แก้ฟิลด์นั้น · ส่ง `null` กับ `assignee_id`/`due_date` = ล้างค่า · ส่งชื่อเดิมของตัวเองไม่นับว่าซ้ำ ·
สถานะข้ามขั้นได้ 409 และไม่บันทึกฟิลด์อื่นที่ส่งมาพร้อมกัน

POST และ PATCH: ฟิลด์อ่านจากเนื้อหา JSON เท่านั้น (ค่าใน query string ไม่ถูกนำมาตรวจหรือบันทึก) · `due_date` ต้องเป็นปี 2000–2099 (สัญญา: `pattern` ของ `DueDate`; Laravel: `after_or_equal`/`before_or_equal`) ·
สตริงว่าง `""` ของ `assignee_id`/`due_date` ผิดสัญญา แต่ Laravel แปลง `""` เป็น `null` ก่อนตรวจ คำขอที่ถึง Laravel ตรงจึงได้ผลเท่ากับส่ง `null`
