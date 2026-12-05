-- vulnlab_db.sql — สร้าง role 2 ตัวและฐานข้อมูล 2 ฐานของแอปจำลองที่มีช่องโหว่ (vulnlab) แล้วปิดการเชื่อมต่อข้ามฐานของวิชา
--   taskboard_vuln       ฐานของแอปจำลอง (php artisan serve, composer reset-db)  เจ้าของ = vulnlab_app
--   taskboard_vuln_test  ฐานของเทสต์ (php artisan test เท่านั้น)               เจ้าของ = vulnlab_test_app
-- ทำ 3 อย่าง: (1) role ไม่ใช่ superuser สร้างฐาน/สร้าง role ไม่ได้ เป็นเจ้าของเฉพาะฐานของตัวเอง
--             (2) REVOKE ALL ... FROM PUBLIC ทุกฐานใน "รายการฐานของวิชาที่ป้องกัน" (ระบุชื่อตรง ๆ ในบล็อก DO ข้อ 3)
--             (3) GRANT CONNECT ให้เจ้าของแต่ละฐานเท่านั้น → role ของแอปจำลองต่อฐานอื่นของวิชาไม่ได้ (permission denied)
-- ฐานที่ไม่อยู่ในรายการ (เช่น postgres หรือฐานส่วนตัวของคุณ) ไม่ถูกแตะ
-- รันเป็นผู้ดูแลฐาน (postgres บนเครื่องตัวเอง) ด้วย PowerShell:  psql -U postgres -h 127.0.0.1 -d postgres -f database\vulnlab_db.sql
--   หรือ SQL Shell (psql):  \i 'C:/.../vulnlab/database/vulnlab_db.sql'  (ใช้ / แทน \ ใน path)
-- psql ส่งไปทีละคำสั่ง — อย่ากดรันทั้งไฟล์ในครั้งเดียวใน Query Tool ของ pgAdmin (CREATE DATABASE ทำงานใน transaction block ไม่ได้)
-- รหัสผ่าน taskboard-demo-2026 เป็นค่าสาธิตของห้องเรียน ใช้บนเครื่องตัวเองเท่านั้น (ห้ามใช้กับเครื่องจริง)
-- รันซ้ำได้ (สร้างเฉพาะ role/ฐานที่ยังไม่มี) เช่นหลังเพิ่มชื่อฐานของกลุ่มในรายการข้อ 3 | เริ่มใหม่ทั้งหมด: รัน vulnlab_db_reset.sql แล้วรันไฟล์นี้

-- 1) role 2 ตัว: สร้างเฉพาะที่ยังไม่มี แล้วบังคับคุณสมบัติทุกครั้ง (login ได้ ไม่ใช่ superuser สร้างฐาน/สร้าง role ไม่ได้)
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'vulnlab_app') THEN
    CREATE ROLE vulnlab_app LOGIN PASSWORD 'taskboard-demo-2026';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'vulnlab_test_app') THEN
    CREATE ROLE vulnlab_test_app LOGIN PASSWORD 'taskboard-demo-2026';
  END IF;
END $$;
ALTER ROLE vulnlab_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
ALTER ROLE vulnlab_test_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;

-- 2) ฐานข้อมูลของแต่ละ role (เจ้าของสร้าง/ลบตารางในฐานของตัวเองได้ — migrate ต้องใช้)
--    สร้างเฉพาะฐานที่ยังไม่มี: SELECT สร้างข้อความคำสั่ง แล้ว \gexec ของ psql รันคำสั่งนั้น (จึงต้องรันไฟล์นี้ด้วย psql)
SELECT 'CREATE DATABASE taskboard_vuln OWNER vulnlab_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'taskboard_vuln')\gexec
SELECT 'CREATE DATABASE taskboard_vuln_test OWNER vulnlab_test_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'taskboard_vuln_test')\gexec

-- 3) ค่าเริ่มต้นของ PostgreSQL ให้ทุก role (PUBLIC) เชื่อมต่อทุกฐานได้ → ปิดทุกฐานในรายการ แล้วเปิด CONNECT ให้เจ้าของเท่านั้น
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

-- 4) ตรวจผล: ฐาน 2 ฐานของแอปจำลอง เจ้าของถูกตัว UTF8
SELECT datname, pg_get_userbyid(datdba) AS owner, pg_encoding_to_char(encoding) AS encoding
FROM pg_database
WHERE datname IN ('taskboard_vuln', 'taskboard_vuln_test')
ORDER BY datname;

-- 5) ตรวจ role: ทั้งสองตัวต้องเป็น f ทุกช่อง (ไม่ใช่ superuser สร้างฐาน/สร้าง role ไม่ได้)
SELECT rolname, rolsuper, rolcreatedb, rolcreaterole
FROM pg_roles
WHERE rolname IN ('vulnlab_app', 'vulnlab_test_app')
ORDER BY rolname;

-- 6) ตรวจสิทธิ์ CONNECT ของ role แอปจำลองต่อทุกฐานในรายการที่มีอยู่จริง:
--    ช่อง vulnlab_app ต้องเป็น t เฉพาะแถว taskboard_vuln, ช่อง vulnlab_test_app ต้องเป็น t เฉพาะแถว taskboard_vuln_test
--    (แถวของ taskboard14/taskboard14_test และฐานอื่นในรายการต้องเป็น f ทั้งสองช่อง)
SELECT d.datname,
       pg_get_userbyid(d.datdba)                                  AS owner,
       has_database_privilege('vulnlab_app', d.datname, 'CONNECT')      AS vulnlab_app,
       has_database_privilege('vulnlab_test_app', d.datname, 'CONNECT') AS vulnlab_test_app
FROM pg_database d
WHERE d.datname IN ('taskboard12', 'tutor_api', 'taskboard13', 'taskboard13_test', 'taskboard14', 'taskboard14_test', 'taskboard_vuln', 'taskboard_vuln_test')
ORDER BY d.datname;
