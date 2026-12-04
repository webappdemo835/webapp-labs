-- taskboard14_db.sql — สร้างผู้ใช้ฐานข้อมูล 2 role และฐานข้อมูล 2 ฐานของ Lab 14 (รันซ้ำได้ — สร้างเฉพาะ role/ฐานที่ยังไม่มี)
--   taskboard14       ฐานของแอป  (php artisan serve, Postman, Newman)  เจ้าของ = taskboard14_app
--   taskboard14_test  ฐานของเทสต์ (php artisan test เท่านั้น)          เจ้าของ = taskboard14_test_app
-- แต่ละ role ต่อได้เฉพาะฐานของตัวเอง และไม่ใช่ superuser → ต่อให้ตั้งค่าเทสต์ผิด เทสต์ก็ลบฐานของแอปไม่ได้
-- รันเป็น postgres ด้วย PowerShell:  psql -U postgres -d postgres -f database\taskboard14_db.sql
--   หรือ SQL Shell (psql):  \i 'C:/.../taskboard14/database/taskboard14_db.sql'  (ใช้ / แทน \ ใน path)
-- psql ส่งไปทีละคำสั่ง (แต่ละคำสั่ง commit เอง) — อย่ากดรันทั้งไฟล์ในครั้งเดียวใน Query Tool ของ pgAdmin
-- เพราะ CREATE DATABASE ทำงานในกลุ่มคำสั่ง (transaction block) ไม่ได้
-- รหัสผ่าน taskboard-demo-2026 เป็นค่าสาธิตของห้องเรียน ใช้บนเครื่องตัวเองเท่านั้น (ห้ามใช้กับเครื่องจริง)
-- เริ่มใหม่ทั้งหมด: รัน taskboard14_db_reset.sql แล้วรันไฟล์นี้อีกครั้ง
-- รายการฐานของวิชาที่ป้องกันอยู่ในบล็อก DO ข้อ 3 (บรรทัด protected_dbs) — แก้ที่บรรทัดนั้นแล้วรันไฟล์ซ้ำได้

-- 1) ผู้ใช้ 2 role: สร้างเฉพาะที่ยังไม่มี แล้วบังคับคุณสมบัติทุกครั้ง (login ได้ ไม่ใช่ superuser สร้างฐาน/สร้าง role ไม่ได้)
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'taskboard14_app') THEN
    CREATE ROLE taskboard14_app LOGIN PASSWORD 'taskboard-demo-2026';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'taskboard14_test_app') THEN
    CREATE ROLE taskboard14_test_app LOGIN PASSWORD 'taskboard-demo-2026';
  END IF;
END $$;
ALTER ROLE taskboard14_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
ALTER ROLE taskboard14_test_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;

-- 2) ฐานข้อมูลของแต่ละ role (เจ้าของสร้าง/ลบตารางในฐานของตัวเองได้ — migrate ต้องใช้)
--    สร้างเฉพาะฐานที่ยังไม่มี: SELECT สร้างข้อความคำสั่ง แล้ว \gexec ของ psql รันคำสั่งนั้น (จึงต้องรันไฟล์นี้ด้วย psql)
SELECT 'CREATE DATABASE taskboard14 OWNER taskboard14_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'taskboard14')\gexec
SELECT 'CREATE DATABASE taskboard14_test OWNER taskboard14_test_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'taskboard14_test')\gexec

-- 3) ค่าเริ่มต้นของ PostgreSQL ให้ทุก role (PUBLIC) เชื่อมต่อทุกฐานได้ → ปิดทุกฐานในรายการของวิชา แล้วเปิด CONNECT ให้เจ้าของเท่านั้น
--    ใช้รายชื่อฐานที่ระบุตรง ๆ (ไม่ใช้รูปแบบชื่อนำหน้า) — ชื่อที่ยังไม่มีฐานจริงถูกข้าม ฐานที่ไม่อยู่ในรายการ (เช่น postgres) ไม่ถูกแตะ
-- รายการฐานของวิชาที่ป้องกัน: กลุ่มที่มีฐานโครงงานเพิ่ม '<กลุ่ม>_api', '<กลุ่ม>_api_test' ในอาร์เรย์บรรทัดนี้แล้วรันไฟล์ซ้ำได้
DO $$
DECLARE
  protected_dbs text[] := ARRAY['taskboard12', 'tutor_api', 'taskboard13', 'taskboard13_test', 'taskboard14', 'taskboard14_test', 'taskboard_vuln', 'taskboard_vuln_test'];
  d text;
  db_owner text;
BEGIN
  FOREACH d IN ARRAY protected_dbs LOOP
    SELECT pg_get_userbyid(datdba) INTO db_owner FROM pg_database WHERE datname = d;
    IF db_owner IS NULL THEN
      RAISE NOTICE 'ข้าม (ยังไม่มีฐานนี้): %', d;
      CONTINUE;
    END IF;
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM PUBLIC', d);
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO %I', d, db_owner);
    RAISE NOTICE 'ปิด PUBLIC แล้ว เปิด CONNECT ให้เจ้าของเท่านั้น: % (เจ้าของ %)', d, db_owner;
  END LOOP;
END $$;

-- 4) ตรวจผล: taskboard14 (เจ้าของ taskboard14_app) และ taskboard14_test (เจ้าของ taskboard14_test_app), UTF8
SELECT datname, pg_get_userbyid(datdba) AS owner, pg_encoding_to_char(encoding) AS encoding
FROM pg_database
WHERE datname IN ('taskboard14', 'taskboard14_test')
ORDER BY datname;

-- 5) ตรวจสิทธิ์: แต่ละ role ต้องได้ t เฉพาะฐานของตัวเอง (app_on_test และ test_on_app ต้องเป็น f)
SELECT has_database_privilege('taskboard14_app', 'taskboard14', 'CONNECT')            AS app_on_app,
       has_database_privilege('taskboard14_app', 'taskboard14_test', 'CONNECT')       AS app_on_test,
       has_database_privilege('taskboard14_test_app', 'taskboard14_test', 'CONNECT')  AS test_on_test,
       has_database_privilege('taskboard14_test_app', 'taskboard14', 'CONNECT')       AS test_on_app;
