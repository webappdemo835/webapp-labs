# ทางสำรองเมื่อสมัครหรือ sign in Postman ไม่ได้ (Lab 14)

ใช้ collection และ environment ชุดเดียวกับผู้ใช้ Postman แต่รันด้วย Newman จาก Terminal — **ไม่เสียคะแนน**
บทนี้ API ยืนยันตัวตนด้วย **Bearer token** (เดิม HTTP Basic) จึงไม่มีรหัสผ่านใน environment อีกแล้ว มีแต่ตัวแปร token

## ในโฟลเดอร์นี้มีอะไร

| ไฟล์ | ใช้ทำอะไร |
|---|---|
| `taskboard-api-v1.postman_collection.json` | สำเนา collection ฉบับ Bearer (assertion, chaining `taskId`, เคสลบ เหมือนใน `postman/`) |
| `direct.postman_environment.json`, `proxy.postman_environment.json` | สำเนาแม่แบบ environment — **ค่า token ว่างทั้งหมด** (ชนิด secret) |

## ตัวแปร token (ใน environment)

| ตัวแปร | ผู้ใช้ seed | ability | ใช้ในเคส |
|---|---|---|---|
| `token` | สมชาย (admin) | อ่าน+เขียน | Bearer ระดับ collection (P1–P5 และคำขอที่ไม่ตั้ง auth เอง) |
| `tokenAdmin` | สมชาย (admin) | อ่าน+เขียน | สำรองสำหรับลองเองใน Swagger UI/curl |
| `tokenMember` | สมหญิง (member) | อ่าน+เขียน | สำรองสำหรับลองเอง (member เจ้าของงาน) |
| `tokenOtherMember` | สมศักดิ์ (member) | อ่าน+เขียน | N2 แก้งานที่คนอื่นรับผิดชอบ → 403 จาก Policy |
| `tokenGuest` | สมศรี (guest) | อ่านอย่างเดียว | P6 guest อ่านงาน → 200 |
| `tokenReadOnly` | สมชาย (admin) | อ่านอย่างเดียว | N14 POST → 403 จาก ability |
| `tokenGuestWrite` | สมศรี (guest) | อ่าน+เขียน (ออกด้วยโค้ด ฟอร์มไม่ให้) | N5 guest ลบงาน → 403 จาก Policy |
| `tokenExpired` | สมชาย | หมดอายุแล้ว | N12 → 401 |
| `tokenRevoked` | สมชาย | ถูกเพิกถอนแล้ว | N13 → 401 |

ไม่ต้องกรอกเอง: `php artisan demo:tokens issue` ออก token ทั้งหมดและเขียนไฟล์ `postman/direct.local.postman_environment.json`
กับ `postman/proxy.local.postman_environment.json` (อยู่ใน `.gitignore`)

## ขั้นตอน (PowerShell ที่รากโปรเจกต์)

```text
composer reset-db
php artisan demo:tokens issue
php artisan serve --host=127.0.0.1 --port=8000          (หน้าต่างที่ 1 เปิดค้างไว้)
npm.cmd --prefix tools run api-test                      (หน้าต่างที่ 2: direct ทั้ง collection)
npm.cmd --prefix tools run proxy                         (หน้าต่างที่ 3: Prism proxy พอร์ต 4011)
npm.cmd --prefix tools run api-test:proxy                (หน้าต่างที่ 2: ผ่าน proxy เฉพาะ positive)
php artisan demo:tokens revoke                           (ทุกครั้งที่จบ — รวมถึงตอนรันถูกขัดจังหวะ)
Test-Path postman\*.local.postman_environment.json      (ต้องได้ False)
```
- ห้ามพิมพ์ token ลงในบรรทัดคำสั่งหรือส่งด้วย `--env-var` — ไฟล์ `*.local.*` ถูกลบเมื่อ revoke และ token เดิมใช้ไม่ได้ (401)
- ไฟล์ที่ `.gitignore` ไม่ปรากฏใน `git status` จึงใช้ `git status` ยืนยันว่าลบแล้วไม่ได้ — ใช้ `Test-Path` แทน
