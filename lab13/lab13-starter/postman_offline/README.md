# ทางสำรองเมื่อสมัครหรือ sign in Postman ไม่ได้ (Lab 13 ส่วน A)

ใช้เฉพาะผู้ที่สมัครบัญชี Postman หรือ sign in ไม่ได้ งานที่ต้องทำ**ชุดเดียวกับผู้ใช้ Postman** และใช้โครง collection เดียวกัน
ต่างกันแค่เขียน test script ใน VS Code แทนหน้าจอ Postman แล้วรันด้วย Newman — **ไม่เสียคะแนน**

## ในโฟลเดอร์นี้มีอะไร

| ไฟล์ | ใช้ทำอะไร |
|---|---|
| `README.md` | ขั้นตอนนี้ |
| `example-assertion.json` | ตัวอย่างคำขอ P1 ที่เพิ่ม test script แล้ว **1 assertion** เพื่อดูรูปแบบ `event[].script.exec` ใน JSON |
| `direct.postman_environment.json`, `proxy.postman_environment.json` | สำเนาแม่แบบ environment (ชุดเดียวกับใน `postman/`) ค่า `password` ว่าง |

ไม่มี collection ที่ทำครบในโฟลเดอร์นี้ — เขียนเองทั้งหมด

## ขั้นตอน

1. คัดลอกโครง `postman_skeleton/taskboard-api-v1.postman_collection.json` ไปเป็น `postman/taskboard-api-v1.postman_collection.json`
   (ชื่อไฟล์ตรงตัว — สคริปต์ Newman อ่านไฟล์นี้) แล้วเปิดใน VS Code
2. ทุกคำขอในโครงมี method, URL, body และ auth ครบแล้ว — เพิ่มคีย์ `"event"` ให้แต่ละคำขอตามรูปแบบใน `example-assertion.json`
   - `"listen": "test"` = test script (ทำงานหลังได้คำตอบ) · `"listen": "prerequest"` = pre-request script (ทำงานก่อนส่ง)
   - `"exec"` เป็นอาร์เรย์ของสตริง 1 สตริงต่อ 1 บรรทัด JavaScript (เครื่องหมาย `"` ในโค้ดต้องเขียนเป็น `\"`)
3. เขียนงานชุดเดียวกับผู้ใช้ Postman ตามตารางงานในสไลด์ Lab:
   - โฟลเดอร์ `สำเร็จ (positive)` P1–P5: assertion ตามชนิดคำตอบ (status + header + ฟิลด์ใน body; **204 ตรวจ status และไม่มี body** ไม่เรียก `pm.response.json()`)
   - P2 POST: pre-request ตั้งชื่องานไม่ซ้ำ (`Date.now()`), test script เก็บ id ด้วย `pm.collectionVariables.set('taskId', ...)` และล้างค่าเมื่อ POST ล้ม
   - P3–P5: ตรวจ prerequisite ว่ามี `taskId` ก่อนส่ง
   - โฟลเดอร์ `ถูกปฏิเสธ (negative)`: ในคาบ N1–N4 / หลังคาบ N5–N10 ตรวจ status + `Content-Type: application/problem+json` + ค่าที่เกี่ยวข้อง (`errors`, `WWW-Authenticate`, `Allow` ...)
4. ตรวจว่า JSON ยังถูกรูป: เปิดไฟล์ใน VS Code แล้วดูว่าไม่มีเส้นหยักสีแดง (หรือ `node -e "JSON.parse(require('fs').readFileSync('postman/taskboard-api-v1.postman_collection.json','utf8'))"` ไม่มี error)
5. คัดลอก environment ทั้งสองจากโฟลเดอร์นี้ไปที่ `postman/` (ถ้ายังไม่มี) — **ไม่ใส่รหัสผ่านในไฟล์** ส่งตอนรันด้วย `--env-var`
6. เปิด `php artisan serve --host=127.0.0.1 --port=8000` ไว้ แล้วรันจากรากโปรเจกต์ใน Terminal อีกหน้าต่าง:

   ```text
   npm.cmd --prefix tools run api-test:inclass -- --env-var "password=taskboard-demo-2026"
   ```
   ในคาบรัน P1–P5 + N1–N4 ให้ผ่าน 2 รอบติด (เก็บผลแยกทีละรอบ); หลังคาบเมื่อเขียน N5–N10 ครบแล้วรัน `api-test` (ทั้ง collection) 2 รอบติด

## หลักฐานที่ส่งแทนภาพหน้าจอ Postman

ภาพ Collection Runner, ภาพ environment editor และภาพ Test Results ใน Postman ใช้ผล Newman แทน:
ข้อความ CLI ของแต่ละรอบ (ตารางสรุปที่มีจำนวน assertion ที่ executed และรายชื่อคำขอ) + `storage/newman/junit.xml` ของแต่ละรอบ
ทุกไฟล์ที่ส่งต้องผ่านรายการตรวจ secret เดียวกับผู้ใช้ Postman (ค้น `password`, `Authorization`, `Bearer`, `token` แล้วดูค่าด้วยตา)
