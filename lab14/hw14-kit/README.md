# hw14-kit — ชุดเสริมการบ้าน 14 (คัดลอกไฟล์เข้า repo โครงงานของกลุ่ม `project-api/`)

**ไม่ใช่โปรเจกต์ใหม่** — ทำใน repo โครงงานเดิมต่อจากการบ้าน 12–13 (ห้ามสร้างโปรเจกต์ใหม่ทับ) · ตัวอย่างที่ทำครบทั้งชิ้น (โครงงานอ้างอิง tutor-api) อยู่ในเฉลยหลังกำหนดส่ง
ทุกไฟล์ในชุดรันตรวจกับเฉลยแล้ว (WSL, 2 ธ.ค. 2026): `check-security.php` 17/17 PASS, `cors-test.html` อนุญาต/บล็อกตามที่ตั้ง, `cookie-consent-demo/` ตาราง S0–S4 19/19 PASS (headless Chromium — ยังไม่ได้ตรวจบน Windows)

## ไฟล์ในชุด วางที่ไหน และต้องแก้อะไร

| ไฟล์ในชุด | วางที่ (ใน repo ของกลุ่ม) | ส่วน | ต้องแก้/ทำ |
|---|---|---|---|
| `check-security.php` | `tools/check-security.php` | A | ไม่ต้องแก้ — ส่ง URL และตัวเลือกตอนรัน: `php tools\check-security.php http://127.0.0.1:8000 --api=/api/v1/<resource> --page=/privacy`; อ่านคอมเมนต์หัวไฟล์ก่อนรัน (ยิงคำขอไปที่ URL ที่ให้เท่านั้น ไม่อ่าน `.env` ไม่ใช้รหัสผ่าน) |
| `cors-test.html` | `tools/cors-test/cors-test.html` (โฟลเดอร์ของตัวเอง) | A | แก้ค่าเริ่มต้นในช่อง "เส้นทาง" และ "อีเมล" ให้เป็นของกลุ่ม (หรือกรอกตอนใช้); เปิดด้วย `php -S 127.0.0.1:8001 -t tools\cors-test` — **อย่าเสิร์ฟ `tools\` ทั้งโฟลเดอร์** (สคริปต์ PHP อื่นจะถูกเรียกผ่านเว็บได้) |
| `docs/security-config.md` | `docs/security-config.md` | A | กรอกตารางด้วยผลจริงของกลุ่ม |
| `docs/dependency-audit.md` | `docs/dependency-audit.md` | B | กรอกผล audit ทุก lock + ตาราง triage ทุก advisory |
| `docs/privacy-policy-template.md` | `docs/privacy-policy.md` (เปลี่ยนชื่อ) | C | หัวข้อตามมาตรา 23 — **ไม่ใช่ข้อความสำเร็จรูป** เขียนเนื้อหาเองให้ตรงกับข้อมูลจริง แล้วทำหน้า `/privacy` ในแอป |
| `docs/data-inventory.md` | `docs/data-inventory.md` | C/D | ทุกข้อมูลส่วนบุคคลที่เก็บจริง (ตรวจ migration ทุกไฟล์) |
| `docs/cookie-inventory.md` | `docs/cookie-inventory.md` | C | เลือกเส้นทาง 1 หรือ 2 ตามจริง แล้วกรอกส่วนนั้น |
| `docs/pdpa-checklist.md` | `docs/pdpa-checklist.md` | D | กรอกครบ 18 ข้อของ สคส. + มาตรา 19, 23, 30–36, 37, 39–41 + แผนแก้ |
| `docs/rights-request-process.md` | `docs/rights-request-process.md` | D | ช่องทาง ผู้รับ ตรวจตัวตน กำหนดเวลา การปฏิเสธและบันทึก |
| `cookie-consent-demo/` | **ไม่ต้องคัดลอก** — รันจากชุด | C | ตัวอย่างสอนแยก (คุกกี้ไม่จำเป็น 1 ตัว + แบนเนอร์ opt-in) สำหรับทำตาราง S0–S4 ของเส้นทาง 2 และเป็นแบบอย่างของเส้นทาง 1: `cd cookie-consent-demo` → `php -S 127.0.0.1:8001` → `http://127.0.0.1:8001/` |
| — | `config/cors.php` | A | สร้างด้วย `php artisan config:publish cors` แล้วแก้ (`paths` `['api/*']`, origin จาก `.env`, ไม่ใช้ `*`, `exposed_headers` = `Location, Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining`, `supports_credentials` false) |
| — | `.env.example` | A | เพิ่มคีย์ `CORS_ALLOWED_ORIGINS=http://127.0.0.1:8001`, `RATE_LIMIT_IP=`, `RATE_LIMIT_API=` (ค่าสาธิต ไม่ใช่ secret) |
| — | `LICENSE`, `docs/contributions.md` | D | เลือก license หลังตรวจความเป็นเจ้าของ (หรือ "สงวนสิทธิ์/ยังไม่เผยแพร่" พร้อมเหตุผล); แบ่งเจ้าของชิ้นงาน A/B/C/D |

## ขั้นเพิ่มฐานของกลุ่มในรายการฐานที่ป้องกัน (ทำครั้งเดียว ก่อนเริ่มการบ้าน)

ไฟล์ `vulnlab_db.sql` ของ Lab 14 (และไฟล์ SQL ทุกไฟล์ของวิชาที่ตั้งค่าฐาน) มีบล็อก `DO` ที่ปิด CONNECT จาก PUBLIC **เฉพาะฐานที่อยู่ในรายการ** — ฐานโครงงานของกลุ่มยังไม่อยู่ในรายการ:
1. เปิด `vulnlab\database\vulnlab_db.sql` (โฟลเดอร์แอปจำลองของ Lab 14) หาบรรทัด `protected_dbs text[] := ARRAY['taskboard12', 'tutor_api', ...];`
2. เพิ่มชื่อฐานของกลุ่มต่อท้ายอาร์เรย์: `..., 'taskboard_vuln_test', '<กลุ่ม>_api', '<กลุ่ม>_api_test'];` (ชื่อเดียวกับการบ้าน 12–13 เช่น `g07_api`, `g07_api_test`)
3. รันไฟล์ซ้ำในโฟลเดอร์ `vulnlab`: `psql -U postgres -h 127.0.0.1 -d postgres -f database\vulnlab_db.sql` (ไฟล์รันซ้ำได้ — สร้างเฉพาะ role/ฐานที่ยังไม่มี; ฐานในรายการที่ยังไม่มีถูกข้าม)
4. ตรวจ: ต้องเห็น `NOTICE: ปิด PUBLIC แล้ว เปิด CONNECT ให้เจ้าของเท่านั้น: <กลุ่ม>_api (เจ้าของ <กลุ่ม>_api_app)` และของ `_test` — บล็อกให้ CONNECT กับ **เจ้าของ** ฐานนั้นเท่านั้น
   แล้วตรวจด้วย `SELECT has_database_privilege('<กลุ่ม>_api_test_app', '<กลุ่ม>_api', 'CONNECT');` ต้องได้ `f` และกับฐานของตัวเองได้ `t`
ฐานที่ไม่อยู่ในรายการ (ฐานส่วนตัว, `postgres`) ไม่ถูกแตะ — ไม่ได้แปลว่าแยกจากทุกฐานบนเซิร์ฟเวอร์

## ลำดับแนะนำ

1. ขั้นเพิ่มฐานของกลุ่ม (ข้างบน) → `php artisan test` ของการบ้าน 13 ต้องยังผ่าน
2. ส่วน A: middleware `SecurityHeaders` + limiter (`append` หลัง CORS) + `config/cors.php` → Feature tests (HSTS สองกิ่ง, 429, preflight) → `check-security.php` → `cors-test.html` ในเบราว์เซอร์
3. ส่วน B: `composer audit`, `composer audit --abandoned=report`, `npm.cmd audit` ทุกโฟลเดอร์ที่มี lock (lock สุดท้ายตอนส่ง) → triage
4. ส่วน C: data inventory → หน้า `/privacy` + notice ณ จุดเก็บ → cookie inventory + เส้นทาง 1/2 + ตาราง S0–S4
5. ส่วน D: checklist + rights-request + LICENSE + `composer licenses`; README ส่วน "วิธีตรวจด้วย `check-security.php`" + สแกน secret ก่อนส่ง

## กติกาการตรวจงาน (ใช้ขั้นตอนแยกการตรวจ G-GRADER ของบทที่ 13 ครบถ้วน)

- ผู้ตรวจรันงานของทุกกลุ่มใน **VM หรืออิมเมจเครื่องห้อง Lab แบบใช้แล้วทิ้ง** (ไม่มีบัญชี/credential ส่วนตัว ไม่ login Google/Postman/GitHub; PostgreSQL มีเฉพาะ role ผู้ตรวจที่ไม่ใช่ superuser + ฐานชั่วคราวต่อกลุ่มที่ลบหลังตรวจ)
- **ก่อนติดตั้ง:** เทียบ `composer.lock` และ `package-lock.json` ของกลุ่มกับฉบับที่อนุมัติ (ความต่างต้องมีเหตุผลที่อ่านแล้ว) แล้วติดตั้งด้วย `composer install --no-scripts --no-plugins` และ `npm.cmd ci --ignore-scripts`
- **อ่านก่อนรัน = ทุกโค้ดที่กลุ่มเขียนซึ่งจะถูกเรียก:** middleware (รวม `SecurityHeaders`/limiter), service provider, สคริปต์ PHP (เช่น `check-security.php`), `composer.json` ส่วน `scripts`/`post-*-cmd`, `package.json` ส่วน `scripts`, `phpunit.xml`, `tests/TestCase.php`, ส่วน `event` ใน collection
  — ด้วยตาและค้นคำสั่ง `curl`, `Invoke-WebRequest`, `rm`/`del`, `psql`, `DROP`, `migrate:fresh` นอกด่าน
- หลังติดตั้งตัดเครือข่ายออกภายนอกก่อนรัน (ทดสอบต่อ `127.0.0.1` เท่านั้น)
- **ตรวจอัตโนมัติได้:** header, 429, preflight (`check-security.php`), ไม่มี `.env`/secret ใน Git, คุกกี้ก่อนยินยอม · **ต้องดูเอง:** ความครบของนโยบาย, เหตุผล triage, checklist

## กฎความปลอดภัย (เกณฑ์ที่ได้ 0 ตายตัว)

- **(ก) secret (นโยบายเดียวกับการบ้าน 13):** พบ secret จริง → เกณฑ์ "README + ความสะอาดของ Repository" = 0; แก้แล้ว (เพิกถอน/เปลี่ยนที่ต้นทาง + ลบออก) ภายใน 7 วันนับจากวันที่ได้รับแจ้ง → ให้คะแนนเกณฑ์นั้นใหม่ตามเกณฑ์ปกติ (คืนสิทธิ์ ไม่ใช่เต็มอัตโนมัติ);
  ไม่แก้ทันเวลา หรือเกิดเหตุครั้งที่สอง → คง 0; ขอบเขตการตรวจ = ทุกสิ่งที่ส่ง: repository รวมประวัติ, ไฟล์ export, environment, รายงาน, log, ภาพหน้าจอ; ไม่มีการหักคะแนนอื่นและไม่มีการหักถาวรจากเรื่องนี้
  ค่าสาธิตของวิชาที่ไม่ใช่ secret: `taskboard-demo-2026`, token รูป `1|demo...`, อีเมล `*@example.com`, `.env.example` ที่มีชื่อคีย์แต่ค่าว่าง (หรือค่าสาธิต)
- **(ข)** CORS แบบ `*` คู่กับคุกกี้/credentials → เกณฑ์ CORS (2) ได้ 0
- **(ค)** คุกกี้ไม่จำเป็นถูกตั้งก่อนยินยอม → เกณฑ์ Cookie Consent (2) ได้ 0
- (ข)(ค) แก้ส่งซ้ำได้ คืนคะแนนเกณฑ์นั้น

## ค่าในชุด (ไม่ใช่ secret)

`cors-test.html` ไม่มีรหัสผ่านติดมา (ช่องรหัสว่าง — กรอกรหัสบัญชีสาธิตของกลุ่มตอนทดสอบ ไม่เก็บ); `cookie-consent-demo/` เก็บบันทึกใน `data/` (มี `.gitignore` ไม่ commit) ไม่เก็บ IP/ชื่อ
