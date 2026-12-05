-- taskboard13_db.sql — สร้างผู้ใช้ฐานข้อมูล 2 role และฐานข้อมูล 2 ฐานของ Lab 13 (รันครั้งเดียวต่อเครื่อง)
--   taskboard13       ฐานของแอป  (php artisan serve, Postman, Newman)  เจ้าของ = taskboard13_app
--   taskboard13_test  ฐานของเทสต์ (php artisan test เท่านั้น)          เจ้าของ = taskboard13_test_app
-- แต่ละ role ต่อได้เฉพาะฐานของตัวเองในคู่นี้ และไม่ใช่ superuser → ต่อให้ตั้งค่าเทสต์ผิด เทสต์ก็ลบฐานของแอปไม่ได้
-- รันเป็น postgres ด้วย PowerShell:  psql -U postgres -d postgres -f database\taskboard13_db.sql
--   หรือ SQL Shell (psql):  \i 'C:/.../taskboard13/database/taskboard13_db.sql'  (ใช้ / แทน \ ใน path)
-- psql ส่งไปทีละคำสั่ง (แต่ละคำสั่ง commit เอง) — อย่ากดรันทั้งไฟล์ในครั้งเดียวใน Query Tool ของ pgAdmin
-- เพราะ CREATE DATABASE ทำงานในกลุ่มคำสั่ง (transaction block) ไม่ได้
-- รหัสผ่าน taskboard-demo-2026 เป็นค่าสาธิตของห้องเรียน ใช้บนเครื่องตัวเองเท่านั้น (ห้ามใช้กับเครื่องจริง)
-- เริ่มใหม่ทั้งหมด: รัน taskboard13_db_reset.sql แล้วรันไฟล์นี้อีกครั้ง

-- 1) ผู้ใช้ 2 role: login ได้ ไม่ใช่ superuser สร้างฐาน/สร้าง role ไม่ได้
CREATE ROLE taskboard13_app LOGIN PASSWORD 'taskboard-demo-2026' NOSUPERUSER NOCREATEDB NOCREATEROLE;
CREATE ROLE taskboard13_test_app LOGIN PASSWORD 'taskboard-demo-2026' NOSUPERUSER NOCREATEDB NOCREATEROLE;

-- 2) ฐานข้อมูลของแต่ละ role (เจ้าของสร้าง/ลบตารางในฐานของตัวเองได้ — migrate ต้องใช้)
CREATE DATABASE taskboard13 OWNER taskboard13_app ENCODING 'UTF8';
CREATE DATABASE taskboard13_test OWNER taskboard13_test_app ENCODING 'UTF8';

-- 3) ค่าเริ่มต้นของ PostgreSQL ให้ทุก role (PUBLIC) เชื่อมต่อทุกฐานได้ → ปิด แล้วเปิดให้เฉพาะเจ้าของ
REVOKE CONNECT ON DATABASE taskboard13 FROM PUBLIC;
REVOKE CONNECT ON DATABASE taskboard13_test FROM PUBLIC;
GRANT CONNECT ON DATABASE taskboard13 TO taskboard13_app;
GRANT CONNECT ON DATABASE taskboard13_test TO taskboard13_test_app;

-- 4) ฐานที่วิชาสร้างไว้ในบทก่อน (ชื่อขึ้นต้น taskboard หรือ tutor เช่น taskboard12, tutor_api): ปิดการเชื่อมต่อจาก PUBLIC
--    เจ้าของเดิมของแต่ละฐานยังเชื่อมต่อได้ตามปกติ; ไม่แตะฐานอื่น (postgres และฐานที่ไม่ใช่ของวิชา)
DO $$
DECLARE d text;
BEGIN
  FOR d IN SELECT datname FROM pg_database
           WHERE datname ~ '^(taskboard|tutor)' AND datname NOT IN ('taskboard13', 'taskboard13_test')
  LOOP
    EXECUTE format('REVOKE CONNECT ON DATABASE %I FROM PUBLIC', d);
    RAISE NOTICE 'ปิด CONNECT จาก PUBLIC: %', d;
  END LOOP;
END $$;

-- 5) ตรวจผล: taskboard13 (เจ้าของ taskboard13_app) และ taskboard13_test (เจ้าของ taskboard13_test_app), UTF8
SELECT datname, pg_get_userbyid(datdba) AS owner, pg_encoding_to_char(encoding) AS encoding
FROM pg_database
WHERE datname IN ('taskboard13', 'taskboard13_test')
ORDER BY datname;

-- 6) ตรวจสิทธิ์: แต่ละ role ต้องได้ t เฉพาะฐานของตัวเอง (app_on_test และ test_on_app ต้องเป็น f)
SELECT has_database_privilege('taskboard13_app', 'taskboard13', 'CONNECT')            AS app_on_app,
       has_database_privilege('taskboard13_app', 'taskboard13_test', 'CONNECT')       AS app_on_test,
       has_database_privilege('taskboard13_test_app', 'taskboard13_test', 'CONNECT')  AS test_on_test,
       has_database_privilege('taskboard13_test_app', 'taskboard13', 'CONNECT')       AS test_on_app;
