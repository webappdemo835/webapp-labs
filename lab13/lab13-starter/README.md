# lab13-starter — ไฟล์แจกของ Lab 13 ทดสอบ API

ต่อจาก Lab 12 ฉบับทำครบ: API `/api/v1/tasks` 5 operation ของระบบจัดการงานของสมชาย (Laravel 13, Basic แบบ stateless,
ข้อผิดพลาดแบบ `application/problem+json`, สัญญา `public/docs/openapi.yaml`) + ของใหม่สำหรับทดสอบ API
บทนี้ไม่ติดตั้ง PHP, Composer, PostgreSQL หรือ Node.js เพิ่ม — ติดตั้งใหม่แค่ Postman desktop และ Newman (ในโฟลเดอร์ `tools/`)

## ของใหม่ในโฟลเดอร์นี้

| ไฟล์ / โฟลเดอร์ | สภาพที่แจก | สิ่งที่ต้องทำเอง |
|---|---|---|
| `database/taskboard13_db.sql` (+ `taskboard13_db_reset.sql`) | สร้าง 2 role + 2 ฐาน + สิทธิ์ CONNECT เฉพาะเจ้าของ + ปิด CONNECT จาก PUBLIC ให้ฐานของบทก่อน (ชื่อขึ้นต้น `taskboard`/`tutor`) | รัน 1 ครั้งที่บ้าน |
| `app/Console/Commands/ResetLabDatabase.php` + สคริปต์ `reset-db` ใน `composer.json` | ทำงานครบ | ใช้เท่านั้น ไม่แก้ |
| `phpunit.xml` | pgsql + `taskboard13_test` + `force="true"` | อ่าน; ลองแก้ `DB_DATABASE` เพื่อดูด่านหยุดแล้วแก้กลับ (ขั้น 7) |
| `tests/TestCase.php` | ด่านกันลบฐานผิดครบ | อ่าน ไม่แก้ |
| `database/factories/ProjectFactory.php`, `TaskFactory.php` | `definition()` ใช้งานได้ | เขียน state `doing()`, `done()`, `assignedTo(User $user)` (ขั้น 8) |
| `tests/Feature/Api/ExampleShowTaskTest.php` | ผ่าน 1 เทสต์ | เพิ่ม assertion ของตนเองอย่างน้อย 1 รายการ (ขั้น 8, F1) |
| `tests/Feature/Api/TaskCrudTest.php` | โครง F2–F5 + `markTestIncomplete()` | เขียนเนื้อ method ทั้งหมด (ขั้น 9) |
| `tests/Feature/Api/TaskValidationTest.php` | โครง + provider ชุดตัวแทน 1 ชุด + `markTestIncomplete()` | แทนด้วย 5 ชุด V1–V5, เขียน assertion, ลบ `markTestIncomplete()` (ขั้น 10) |
| `tests/Feature/Api/TaskAuthorizationTest.php` | โครง A1–A8 + C1 | เขียนเนื้อ method (ขั้น 11; A4/A5/A7/C1 หลังคาบ) |
| `postman_skeleton/taskboard-api-v1.postman_collection.json` | โครง collection v2.1: P1–P5, N1–N10 มี method/URL/body/auth ไม่มี script | เขียน test scripts, chaining `taskId`, pre-request ชื่อไม่ซ้ำ (ขั้น 3–4) |
| `postman/direct.postman_environment.json`, `postman/proxy.postman_environment.json` | แม่แบบ environment (`password` ว่าง) | Export ทับจาก Postman พร้อม collection (ขั้น 6) |
| `postman_offline/` | README + ตัวอย่าง 1 assertion + แม่แบบ env | เฉพาะผู้ที่ใช้บัญชี Postman ไม่ได้ |
| `tools/package.json` (+ `package-lock.json`) | เพิ่ม newman 6.2.3 + สคริปต์ `api-test`, `api-test:inclass`, `api-test:proxy` | รัน |

## ตั้งเครื่องก่อนเข้าคาบ (PowerShell ในโฟลเดอร์ `my-web\taskboard13` — ทำที่บ้าน ใช้เน็ต)

```text
psql -U postgres -d postgres -f database\taskboard13_db.sql
composer install
copy .env.example .env
php artisan key:generate
php artisan config:clear
composer reset-db
npm.cmd ci --prefix tools
npm.cmd --prefix tools exec -- newman --version
php artisan test
```

- `taskboard13_db.sql` ต้องได้ฐาน `taskboard13` (เจ้าของ `taskboard13_app`) และ `taskboard13_test` (เจ้าของ `taskboard13_test_app`)
  และแถวตรวจสิทธิ์ `t | f | t | f` — ห้ามรันทั้งไฟล์ใน Query Tool ของ pgAdmin (CREATE DATABASE รันในกลุ่มคำสั่งเดียวไม่ได้)
- `composer reset-db` = `php artisan config:clear` แล้ว `php artisan lab:reset-db` ซึ่งตรวจ config ไม่ถูก cache, `APP_ENV=local`, `pgsql`,
  host `127.0.0.1`, ฐาน `taskboard13`, role `taskboard13_app` และฐานที่ต่อจริงก่อนลบ → ผ่านแล้วได้ผู้ใช้ 5 คน งาน 10 งาน
  **ห้ามพิมพ์ `migrate:fresh` เอง**
- `npm.cmd ci` มีคำเตือน `npm warn deprecated` ของแพ็กเกจลูก — เป็นคำเตือน ไม่ใช่ error; `newman --version` ต้องได้ `6.2.3`
- `php artisan test` ครั้งแรกสร้างตารางใน `taskboard13_test` เอง: เทสต์เดิม (Unit) และ `ExampleShowTaskTest` ผ่าน
  เทสต์ในโครงที่ยังไม่เขียนแสดงเป็น incomplete (ไม่ใช่ตก)

## กติกาสถานะข้อมูล

- Postman/Newman ทดสอบกับฐาน `taskboard13` ผ่าน `php artisan serve --host=127.0.0.1 --port=8000`
- เทสต์ของ Laravel (`php artisan test`, `composer test`) ใช้ฐาน `taskboard13_test` เสมอ — role ของเทสต์ต่อฐาน `taskboard13` ไม่ได้
- ล้างข้อมูลกลับเป็นค่าตั้งต้น: `composer reset-db` เท่านั้น; แก้ `.env` เมื่อไรต้อง `php artisan config:clear`
- บัญชีของ seeder ใช้รหัสสาธิต `taskboard-demo-2026` (ค่าสาธิตของห้องเรียน) ส่วนผู้ใช้ที่เทสต์สร้างด้วย `UserFactory` ใช้รหัส `password`

## รัน Newman (จากรากโปรเจกต์ ขณะ `php artisan serve` เปิดอยู่)

```text
npm.cmd --prefix tools run api-test:inclass -- --env-var "password=taskboard-demo-2026"
npm.cmd --prefix tools run api-test -- --env-var "password=taskboard-demo-2026"
npm.cmd --prefix tools run proxy
npm.cmd --prefix tools run api-test:proxy -- --env-var "password=taskboard-demo-2026"
```
- `api-test:inclass` = โฟลเดอร์ `สำเร็จ (positive)` + `ในคาบ (N1–N4)` · `api-test` = ทั้ง collection (หลังเขียน N5–N10 ครบ)
- `api-test:proxy` รันเฉพาะโฟลเดอร์ `สำเร็จ (positive)` ผ่าน Prism proxy ที่ `127.0.0.1:4011` (เปิด `proxy` ไว้ในอีก Terminal)
- รายงาน JUnit อยู่ที่ `storage/newman/junit.xml` (และ `junit-proxy.xml`) — ไม่ commit
- Newman ไม่มีรุ่นแก้แล้วและมีรายงานช่องโหว่ในแพ็กเกจลูก: รันด้วยบัญชี Windows ปกติ (ไม่ใช้ Run as administrator),
  ต่อเฉพาะ `http://127.0.0.1`, รันเฉพาะ collection ที่เขียนเองหรืออาจารย์แจก, ใช้แต่รหัสสาธิต, ไม่ใช้ `npm audit fix --force`

## ก่อน commit

`git status` ต้องไม่มี `.env`, `vendor/`, `tools/node_modules/`, `storage/newman/`;
เปิด `postman/*.json` ใน VS Code ค้น `taskboard-demo-2026`, `Authorization`, `password` (ค่าต้องว่าง), `Bearer`, `token` ก่อน commit ทุกครั้ง
