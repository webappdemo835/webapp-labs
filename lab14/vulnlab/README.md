# vulnlab — แอปจำลองที่มีช่องโหว่ (Lab 14 ส่วน C)

"ระบบจัดการงานฉบับจำลอง" (Laravel 13) ที่ตั้งใจใส่ช่องโหว่ไว้ 3 จุดให้ฝึก **หา → พิสูจน์ผลกระทบ → แก้ → ทดสอบซ้ำ**
เป็นโปรเจกต์แยกจาก `taskboard14` (คนละโฟลเดอร์ คนละฐานข้อมูล คนละคุกกี้) ข้อมูลทั้งหมดเป็นข้อมูลสมมติ

> **กติกาก่อนเริ่ม (อ่านให้ครบ)**
> - ฝึกได้เฉพาะกับแอปนี้ บนเครื่องของตัวเอง ที่ `http://127.0.0.1:8002` เท่านั้น
> - ห้ามนำวิธีหรือ payload ในไฟล์นี้ไปลองกับเว็บหรือระบบของผู้อื่นที่ไม่ได้รับอนุญาต — การเข้าถึงระบบหรือข้อมูลของผู้อื่นโดยมิชอบ
>   อาจเป็นความผิดตามพระราชบัญญัติว่าด้วยการกระทำความผิดเกี่ยวกับคอมพิวเตอร์ (ดูองค์ประกอบของแต่ละมาตราในสไลด์ของคาบ)
> - ห้ามเปิดแอปนี้สู่เครือข่าย: รันด้วย `--host=127.0.0.1` เท่านั้น ห้าม `--host=0.0.0.0`, port forwarding, tunnel
>   (เช่น Dev Tunnels ของ VS Code, ngrok) — แอปมี middleware `LocalOnly` ตอบ 403 เมื่อคำขอไม่ได้มาจาก 127.0.0.1/::1
>   แต่ไม่ใช่การรับประกันเด็ดขาด
> - payload ของ Lab เปลี่ยนแค่ข้อความบนหน้าและอ่านแค่ตารางข้อมูลสมมติ ห้ามแก้ให้อ่านคุกกี้ (`document.cookie`) ข้อมูลเซสชัน
>   อีเมล รหัสผ่าน หรือ hash ของผู้ใช้ และห้ามส่งข้อมูลออกนอกเครื่อง
> - Repository ที่ส่งงานต้องเป็น private และเชิญผู้สอน (มีโค้ดก่อนแก้อยู่ในประวัติ)
> - **ปิดเซิร์ฟเวอร์ทุกครั้งที่หยุด** — จบ Lab, ไม่ผ่าน preflight แล้วเลิก, เกิดข้อผิดพลาดแล้วหยุด หรือออกก่อนจบ (ดู "ปิดงาน")

## ตั้งเครื่องก่อนเข้าคาบ (preflight ข้อ 3 — PowerShell ในโฟลเดอร์ `my-web\vulnlab`, ใช้เน็ต)

คัดลอกโฟลเดอร์นี้ไปเป็น `my-web\vulnlab` แล้วรันทีละบรรทัด

```text
psql -U postgres -h 127.0.0.1 -d postgres -f database\vulnlab_db.sql
composer install
copy .env.example .env
php artisan key:generate
composer reset-db
php artisan migrate:status
php artisan serve --host=127.0.0.1 --port=8002
```

- `vulnlab_db.sql` (รันด้วยบัญชีผู้ดูแลฐานบนเครื่องตัวเอง) สร้าง role `vulnlab_app` / `vulnlab_test_app` (ไม่ใช่ superuser
  สร้างฐาน/role ไม่ได้) และฐาน `taskboard_vuln` / `taskboard_vuln_test` แล้วปิดการเชื่อมต่อจาก PUBLIC ให้ทุกฐานใน
  "รายการฐานของวิชาที่ป้องกัน" — ตารางตรวจท้ายไฟล์: ช่อง `vulnlab_app` ต้องเป็น `t` เฉพาะแถว `taskboard_vuln`
  และช่อง `vulnlab_test_app` เป็น `t` เฉพาะแถว `taskboard_vuln_test` (แถวอื่นเป็น `f`)
  รันซ้ำได้ (สร้างเฉพาะสิ่งที่ยังไม่มี) — กลุ่มที่มีฐานโครงงานเพิ่มชื่อ `<กลุ่ม>_api`, `<กลุ่ม>_api_test` ในอาร์เรย์ของบล็อก `DO` แล้วรันซ้ำ
  ใช้ `psql -f` หรือ `\i` ใน SQL Shell เท่านั้น — ห้ามรันทั้งไฟล์ใน Query Tool ของ pgAdmin
- `php artisan key:generate` ต้องรันในโฟลเดอร์นี้ — **ห้ามคัดลอก `.env` หรือ `APP_KEY` มาจาก taskboard**
- `composer reset-db` = `php artisan config:clear` แล้ว `php artisan lab:reset-db` ซึ่งตรวจก่อนลบว่า config ไม่ถูก cache, `APP_ENV=local`,
  `pgsql`, host `127.0.0.1`, ฐาน `taskboard_vuln`, role `vulnlab_app` และฐานที่ต่อจริงไม่ใช่ superuser → ผ่านแล้วพิมพ์
  `ข้อมูลตั้งต้น: ผู้ใช้ 3 · โปรเจกต์ 2 · งาน 5 · ความเห็น 3 · บันทึกส่วนตัว 2` — **ห้ามพิมพ์ `migrate:fresh` เอง**
- `php artisan migrate:status` ต้องเห็น migration 4 รายการสถานะ `Ran` (= ต่อฐานได้)
- `php artisan serve ...` → เปิด `http://127.0.0.1:8002` เห็นแถบแดง "แอปจำลองที่มีช่องโหว่ — ใช้ฝึกบนเครื่องตัวเองเท่านั้น"
  → ล็อกอินเป็นสมหญิงได้ → กด Ctrl+C ปิดเซิร์ฟเวอร์

ตรวจการแยกจาก taskboard ก่อนเข้าคาบ:
- `.env` ของ vulnlab มี `APP_DEBUG=false`, `SESSION_COOKIE=vulnlab_session`, `APP_KEY` ที่สร้างในโฟลเดอร์นี้
- role ของแอปจำลองต่อฐานของ taskboard ไม่ได้: `psql -U vulnlab_app -h 127.0.0.1 -d taskboard14` ต้องได้
  `permission denied for database "taskboard14"` (รหัสสาธิต `taskboard-demo-2026`)
- เตรียมหน้าต่าง Guest หรือโปรไฟล์ Chrome แยกที่ไม่ได้ล็อกอิน Google และไม่มีคุกกี้ของ taskboard
  (คุกกี้ไม่แยกตามพอร์ต: `127.0.0.1:8000` กับ `127.0.0.1:8002` ใช้ที่เก็บคุกกี้ชุดเดียวกัน)

## พอร์ตและบัญชีสาธิต

| พอร์ต | ใช้กับ | ในส่วน C |
|---|---|---|
| 8000 | taskboard14 | **ปิดก่อนเริ่มส่วน C** |
| 8001 | หน้า `evil-frame.html` / `cors-test.html` (บรรยาย/การบ้าน) | ไม่ใช้ |
| 8002 | vulnlab (แอปนี้) | `php artisan serve --host=127.0.0.1 --port=8002` |

| ผู้ใช้ (สมมติ) | อีเมล | บทบาท | สมาชิกโปรเจกต์ |
|---|---|---|---|
| สมชาย | `somchai@example.com` | admin | 1 "ทีมสมชาย" (admin), 2 "โครงการลับของสมชาย" (admin) |
| สมหญิง | `somying@example.com` | member | 1 (member) |
| สมศรี | `somsri@example.com` | guest | 1 (guest) |

รหัสผ่านสาธิตทุกบัญชี `taskboard-demo-2026` · งาน id 1–3 อยู่โปรเจกต์ 1 · งาน id 4–5 อยู่โปรเจกต์ 2
นโยบายสิทธิ์ที่ตั้งใจ: admin ทำได้ทุกโปรเจกต์; member อ่าน/แก้/ลบได้เฉพาะโปรเจกต์ที่เป็นสมาชิก; guest อ่านได้เฉพาะโปรเจกต์ที่เป็นสมาชิก;
ไม่ใช่สมาชิก = รายการและค้นหาไม่แสดง ส่วนรายละเอียด/แก้/ลบได้ 403

## ปิดงาน (ทำทุกครั้งที่หยุด)

1. หน้าต่าง PowerShell ที่รัน `php artisan serve --port=8002` กด **Ctrl+C**
2. ตรวจ: `curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8002` ต้องต่อไม่ได้ (ได้ `000`) — เปิดในเบราว์เซอร์ก็ต้องเปิดไม่ได้
3. ปิด `php artisan serve` ของ taskboard (พอร์ต 8000) ด้วยถ้ายังเปิดอยู่ แล้วปิดหน้าต่าง Guest
4. ผู้สอนตรวจการเปิดพอร์ต 8002 ไม่ได้ก่อนออกจากห้อง

## คำใบ้: หน้าที่ให้ลอง (บันทึกในตาราง "จุดที่สงสัย / สิ่งที่ลอง / ผลที่เห็น")

ล็อกอินเป็นสมหญิงในหน้าต่าง Guest แล้วลองหน้าเหล่านี้ก่อนเปิดดูชุดทดสอบ

1. ความเห็นของงาน — `http://127.0.0.1:8002/tasks/1` ช่อง "เพิ่มความเห็น" (แล้วล็อกอินเป็นสมชายเปิดหน้าเดิม)
2. ช่องค้นหา — `http://127.0.0.1:8002/tasks/search` ลองคำค้นปกติ ลองชื่อที่มีเครื่องหมาย `'` และลอง payload ด้านล่าง
3. หน้ารายละเอียดงาน — เปลี่ยนเลขท้าย URL `http://127.0.0.1:8002/tasks/1` เป็นเลขอื่น ดูหน้ารายการงาน แล้วลองกด "บันทึก" / "ลบงานนี้"

## payload ที่ให้ใช้ (คัดลอกทั้งบรรทัด)

V1 — ช่องความเห็น (สร้างแถบข้อความสีเหลืองบนหน้า ไม่อ่านคุกกี้):

```text
<img src=x onerror="const d=document.createElement('div');d.className='attack-banner';d.textContent='สคริปต์ของผู้โจมตีทำงาน';document.body.prepend(d)">
```

V2 — ช่องค้นหา (ทีละบรรทัด):

```text
'
' UNION SELECT id, title, 'note' FROM private_notes --
```

V3 — ล็อกอินเป็นสมหญิงแล้วเปิด `http://127.0.0.1:8002/tasks/4` (งานของโปรเจกต์ 2 ที่สมหญิงไม่ได้เป็นสมาชิก)

## ชุดทดสอบ (แจกครบ — ไม่ต้องเขียนเทสต์เอง)

```text
php artisan test
php artisan test --group=v1
php artisan test --group=v2
php artisan test --group=v3
```

- `tests/Feature/SecurityRegressionTest.php` มี 3 กลุ่ม: `v1` (1 เทสต์), `v2` (3 เทสต์: a ค้นปกติยังใช้ได้ · b payload UNION เป็นคำค้นธรรมดา
  · c ค้นได้เฉพาะงานของโปรเจกต์ที่เป็นสมาชิก), `v3` (4 เทสต์: รายการ/อ่าน/แก้/ลบ พร้อมตรวจข้อมูลในฐานว่าไม่เปลี่ยน)
- **ก่อนแก้ (baseline)** ต้องตก 8 เทสต์ เป็น `⨯ … FAILED` พร้อมข้อความขึ้นต้น "ช่องโหว่ V…" และ `Failed asserting …` → แคปผลไว้
  เทสต์กลุ่ม `safety` (แถบเตือน, LocalOnly, CSP, ข้อความ error ของ SQL) ผ่านตั้งแต่ก่อนแก้
- ถ้าเห็น `RuntimeException` ข้อความขึ้นต้นด้วย **"หยุด"** (เช่น `หยุดก่อน migrate: database=…` หรือ `หยุด: ข้อมูลตั้งต้น (fixture) …`)
  หรือ `permission denied for database` = ปัญหาการติดตั้ง/ฐานข้อมูล **ไม่ใช่ช่องโหว่** — แก้การติดตั้งก่อน (exit code 2 ส่วนเทสต์ช่องโหว่ที่ตกได้ 1)
- เทสต์ใช้ฐาน `taskboard_vuln_test` เสมอ (`phpunit.xml` บังคับด้วย `force="true"` และ `tests/TestCase.php` ตรวจก่อน migrate)
  — ข้อมูลที่ลองด้วยมือในฐาน `taskboard_vuln` ไม่ถูกลบหรือแก้โดยการรันเทสต์
- เทสต์ V1 ตรวจว่า HTML ที่ตอบกลับถูก escape แต่ไม่ได้รัน JavaScript — ดูผลในเบราว์เซอร์เองด้วยทุกครั้ง
- แก้ `.env` เมื่อไรต้อง `php artisan config:clear` (หรือใช้ `composer test` ซึ่งสั่งให้ก่อน)

## สาธิต CSP เป็นชั้นที่สอง (ไม่บังคับ)

`.env` มี `VULNLAB_CSP=off` (ค่าตั้งต้น: ไม่ส่ง header จึงเห็น payload ทำงานก่อนแก้) เปลี่ยนเป็น `VULNLAB_CSP=on` → `php artisan config:clear`
→ เริ่มเซิร์ฟเวอร์ใหม่ → ทุกหน้าได้ header `Content-Security-Policy: default-src 'self'; frame-ancestors 'none'` ซึ่งบล็อกสคริปต์ inline
(ดูข้อความใน Console ของ DevTools) — ใช้ดูหลังแก้ V1 แล้วโดยใส่ `{!! !!}` กลับชั่วคราวใน commit ที่ไม่ส่ง จากนั้นย้อนกลับและตั้งกลับเป็น `off`
CSP เป็นชั้นป้องกันเสริม ไม่ใช่การแก้ที่ต้นเหตุ

## เก็บกวาด / เริ่มใหม่

- ล้างข้อมูลในแอปกลับเป็นค่าตั้งต้น: `composer reset-db`
- เลิกใช้แอปจำลอง: ปิดเซิร์ฟเวอร์ แล้ว `psql -U postgres -h 127.0.0.1 -d postgres -f database\vulnlab_db_reset.sql`
  (ลบฐาน `taskboard_vuln`, `taskboard_vuln_test` และ role ทั้งสอง — ข้อมูลทั้งหมดหาย ไม่แตะฐานอื่น)
- ลบไฟล์ session/log ของแอป: `storage\framework\sessions\*` และ `storage\logs\laravel.log` (ไม่อยู่ใน Git อยู่แล้ว)

## ก่อน commit / push

`git status` ต้องไม่มี `.env`, `vendor/`; `git check-ignore -v .env` ต้องบอกบรรทัดใน `.gitignore`;
สแกนหา secret หลายรูปแบบใน diff และไฟล์ที่จะส่ง (`APP_KEY=base64:`, `DB_PASSWORD=`, `client_secret`, `-----BEGIN`) — การสแกนรับประกันผลสมบูรณ์ไม่ได้
ค่าสาธิตของวิชา (`taskboard-demo-2026`, `*@example.com`) ไม่ใช่ secret; commit แยกต่อช่องโหว่ (ข้อความ commit บอกช่องโหว่และวิธีแก้)
