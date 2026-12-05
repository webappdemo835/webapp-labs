# cp02 — หลังขั้น 7 (จบส่วน A)
มี: request-id + log, ตรวจ Bearer (401), controller/service/repository, GET /tasks, GET /tasks/:id (404), POST /tasks ตรวจด้วย zod (415/400/422)
ยังไม่มี: Location ของ 201, PATCH, DELETE, กติกาสถานะ 409, สิทธิ์ (policy.js เป็นตัวผ่านทุกอย่าง), 404/405/500 กลาง, helmet, CORS
