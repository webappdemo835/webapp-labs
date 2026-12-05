# lab14-starter — ไฟล์แจกของ Lab 14 OAuth และ OWASP (ส่วน A–B: ระบบจัดการงาน taskboard14)

ต่อจากโค้ด Lab 13 (ระบบจัดการงานของสมชาย: `/api/v1/tasks`, OpenAPI, Swagger UI, ชุด PHPUnit, Postman collection, Newman)
ส่วน C (ค้นหาและแก้ช่องโหว่) ใช้โปรเจกต์แยก `vulnlab/` — ไม่ใส่ช่องโหว่ลงในโค้ดชุดนี้

## ของในโฟลเดอร์นี้ — แจกครบแล้ว หรือเป็นงานของคุณ

| ไฟล์ / ส่วน | สภาพที่แจก | งานของคุณ |
|---|---|---|
| `database/taskboard14_db.sql` (+ `_reset.sql`) | 2 role + 2 ฐาน (`taskboard14`, `taskboard14_test`) + ปิด PUBLIC ทุกฐานใน "รายการฐานของวิชาที่ป้องกัน" แล้วเปิด CONNECT ให้เจ้าของเท่านั้น | รัน 1 ครั้งก่อนคาบ |
| `tests/TestCase.php`, `phpunit.xml`, `lab:reset-db` / `composer reset-db` | ด่านกันลบฐานผิดชุดเดียวกับ Lab 13 (ค่าคงที่ `taskboard14_test` / `taskboard14`) | ใช้เท่านั้น |
| migration `2026_12_02_000000_add_google_id_to_users_table.php` | `google_id` (ว่างได้ ห้ามซ้ำ) + `password` ว่างได้ | ใช้เท่านั้น |
| `config/services.php` key `google` + `.env.example` (`GOOGLE_*`) | อ่านค่าจาก `.env` | ใส่ Client ID/Secret ของ project ของคุณเองใน `.env` เท่านั้น |
| `GET /auth/google/redirect` → `GoogleLoginController@redirect` | ทำงานแล้ว (PKCE S256 + state; `?prompt=consent` หลังเคยอนุญาตแล้วขึ้นหน้า "You're signing back in" ที่มี Cancel/Continue ไม่ใช่รายการข้อมูลเต็ม) | ใช้ใน preflight |
| `GoogleLoginController@callback`, `createGuestFromGoogle()` | แจกครบ (จัดการ error ทุกกรณี + จับ SQLSTATE 23505) | — |
| route `auth.google.callback` + `resolveUser()` | ยังไม่มี route / เมธอดคืน `null` | **ขั้น 2** |
| `User` trait `HasApiTokens` | ยังไม่มี | **ขั้น 5a** |
| `routes/api.php` | ยังเป็น `AuthenticateOnceWithBasicAuth` (alias `abilities` ลงทะเบียนให้แล้วใน `bootstrap/app.php`) | **ขั้น 5b** |
| หน้า `/settings/tokens` (Blade + `StoreTokenRequest` + index/destroy) | ใช้ได้เมื่อมี `HasApiTokens` | **ขั้น 6** เขียน `ApiTokenController@store` |
| `/api-docs` (Swagger UI ผ่าน Laravel) และ `/docs/index.html` → 301 `/api-docs` | ทำงานแล้ว | ใช้ในขั้น 7 |
| `php artisan demo:tokens issue` / `revoke` | ออก/เพิกถอน token สาธิต + เขียน/ลบไฟล์ `postman/*.local.postman_environment.json` | ใช้เท่านั้น (ใช้ได้หลังขั้น 5a) |
| `tests/` | ครบทุกกลุ่ม (ฉบับ Bearer) | อ่าน + รันทีละกลุ่ม |
| Postman collection/environment, `openapi.yaml` (`bearerAuth`, 2.0.0), `docs/api-changelog.md` | ฉบับ Bearer แล้ว — Newman ยังไม่ผ่านจนกว่าเซิร์ฟเวอร์เป็น Bearer | — |
| `postman_offline/` | ทางสำรองสำหรับผู้ที่ใช้บัญชี Postman ไม่ได้ | — |

## ตั้งเครื่องก่อนเข้าคาบ (PowerShell ในโฟลเดอร์ `my-web\taskboard14` — ใช้เน็ต)

```text
psql -U postgres -d postgres -f database\taskboard14_db.sql
composer install
copy .env.example .env
php artisan key:generate
composer reset-db
php artisan test
npm.cmd ci --prefix tools
```
- `composer install` ต้องใช้เน็ต (Socialite อยู่ใน lock แล้ว ไม่ต้อง `composer require`) — ในคาบไม่ใช้ Composer ออนไลน์อีก
- `composer reset-db` = รีเซ็ตฐาน `taskboard14` แบบมีด่านตรวจ **ห้ามพิมพ์ `migrate:fresh` เอง** — ได้ผู้ใช้ 5 / งาน 10
- `php artisan test` ตอนนี้ **ไม่ผ่านทั้งชุดเป็นเรื่องปกติ** — ดูตารางถัดไป ถ้าเห็น error ของฐานข้อมูล/ด่าน (`หยุดก่อน migrate: ...`) ให้แก้การติดตั้งก่อน
- ใบรับรอง CA ของ PHP (`cacert.pem` + `php.ini` 2 บรรทัด) ทำตามเช็กลิสต์ในสไลด์ก่อนคาบ — ไม่ทำแล้ว Socialite แลก code กับ Google ไม่ได้ (cURL error 60)
- Google Cloud project + OAuth client (Web application, redirect URI `http://127.0.0.1:8000/auth/google/callback`) สร้างก่อนคาบด้วยบัญชีของคุณ
  แล้วเปิด `http://127.0.0.1:8000/auth/google/redirect` ต้องเห็นหน้า consent — ผู้ที่สร้างไม่ได้ใช้เส้นทางจำลอง (`php artisan test --group=google`) ได้โดยไม่เสียคะแนน
- ใช้ `http://127.0.0.1:8000` เสมอ (ไม่ใช่ `localhost`) — คุกกี้เซสชันผูกกับ host ที่เปิด สลับแล้วได้ข้อความล็อกอินไม่สำเร็จ (state ไม่ตรง)

## ผลเทสต์ที่คาดแต่ละจุดตรวจ (รันทีละกลุ่ม: `php artisan test --group=<กลุ่ม>`)

| จุดตรวจ | `other` | `google` | `api` · `auth-chain` · `policy` | `token-lifecycle` | `token-page` | ทั้งชุด |
|---|---|---|---|---|---|---|
| ตอนแจก | ผ่าน | assertion ไม่ผ่าน (callback 404) | assertion ไม่ผ่าน (401 — เซิร์ฟเวอร์ยังเป็น Basic) | **error** (`createToken()` ไม่มี) | **error** (`tokens()` ไม่มี) | ไม่ผ่าน |
| จบขั้น 2 | ผ่าน | **ผ่าน** | เหมือนเดิม | เหมือนเดิม | เหมือนเดิม | ไม่ผ่าน |
| จบขั้น 5a | ผ่าน | ผ่าน | assertion ไม่ผ่าน (401) | assertion ไม่ผ่าน (401) | `store` assertion ไม่ผ่าน | ไม่ผ่าน |
| จบขั้น 5b | ผ่าน | ผ่าน | **ผ่าน** | **ผ่าน** | `store` ยังไม่ผ่าน | ไม่ผ่าน (เหลือ `token-page`) |
| จบขั้น 6 | ผ่าน | ผ่าน | ผ่าน | ผ่าน | **ผ่าน** | **ผ่านทั้งหมด** |

assertion ไม่ผ่าน (คาดไว้) ≠ error ของแอป/ฐานข้อมูล — ถ้าเห็น error ในช่องที่ตารางบอกว่า assertion ไม่ผ่าน ให้ตรวจการติดตั้ง

## รัน Newman (หลังขั้น 6 ขณะ `php artisan serve --host=127.0.0.1 --port=8000` เปิดอยู่)

```text
php artisan demo:tokens issue
npm.cmd --prefix tools run api-test
npm.cmd --prefix tools run proxy              (อีกหน้าต่าง: Prism proxy พอร์ต 4011)
npm.cmd --prefix tools run api-test:proxy
php artisan demo:tokens revoke
Test-Path postman\*.local.postman_environment.json
```
- token อยู่ในไฟล์ `*.local.*` (อยู่ใน `.gitignore`) ไม่อยู่ในบรรทัดคำสั่ง; จบงาน/ถูกขัดจังหวะ → `demo:tokens revoke` เสมอ แล้ว `Test-Path` ต้องได้ `False`
- collection ไม่มีเคส 429 (ทดสอบ 429 ใน Feature Test ของฉบับเฉลย)

## ปิดงาน
ปิด `php artisan serve` · `php artisan demo:tokens revoke` · เพิกถอน token ที่สร้างเองในหน้า `/settings/tokens` · `Remove-Item Env:API_TOKEN`
· ลบแถวผู้ใช้ที่ล็อกอินด้วย Google (`google_id` ไม่ว่าง) จากฐาน `taskboard14` · ลบ `GOOGLE_CLIENT_SECRET` ออกจาก `.env`
· ห้าม dump ฐานข้อมูลหรือตาราง `users` ที่มีข้อมูลจริงลง Git/ไฟล์ส่งงาน
