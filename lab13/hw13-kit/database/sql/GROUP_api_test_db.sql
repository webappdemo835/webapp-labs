-- (hw13-kit) GROUP_api_test_db.sql — ฐานข้อมูลและ role สำหรับรันเทสต์เท่านั้น (การบ้าน 13)
-- ก่อนใช้: แทนคำว่า GROUP ทุกที่ในไฟล์นี้ด้วยชื่อกลุ่ม (ตัวพิมพ์เล็ก a–z 0–9 _ เช่น g07) แล้วเปลี่ยนชื่อไฟล์เป็น <กลุ่ม>_api_test_db.sql
--   คู่กับฐานของแอปจากการบ้าน 12: GROUP_api (เจ้าของ GROUP_api_app)
-- รันเป็น postgres ครั้งเดียวต่อเครื่อง หลังสร้างฐานของแอปแล้ว:
--   psql -U postgres -d postgres -f database\sql\GROUP_api_test_db.sql
-- (ไม่รันทั้งไฟล์ใน Query Tool ของ pgAdmin — CREATE DATABASE ทำงานในกลุ่มคำสั่ง transaction ไม่ได้)
--
-- แยก 2 คู่ ไม่ใช้ role เดียวกัน: GROUP_api ← GROUP_api_app (แอป, Postman) / GROUP_api_test ← GROUP_api_test_app (php artisan test เท่านั้น)
-- ปิด CONNECT จาก PUBLIC ทั้งสองฐาน แล้วให้ CONNECT เฉพาะเจ้าของ → role ของเทสต์ต่อฐานของแอปไม่ได้ (ต่อให้ phpunit.xml ชี้ผิด ฐานแอปก็ไม่ถูกลบ)
-- ทั้งสอง role ไม่ใช่ superuser / createdb / createrole
-- ขอบเขต: แตะเฉพาะ 2 ฐานนี้ — ฐานอื่นที่ยังเปิด CONNECT ให้ PUBLIC (เช่น postgres) role ของเทสต์ยังเชื่อมต่อได้ แต่ไม่มีสิทธิ์อ่าน/ลบตารางของเจ้าของอื่น
-- รหัสผ่าน api-test-demo-2026 เป็นค่าสาธิตของห้องเรียน (ตรงกับ DB_PASSWORD ใน phpunit.xml ของ kit) ใช้บนเครื่องตัวเองเท่านั้น

\set ON_ERROR_STOP on

CREATE ROLE GROUP_api_test_app LOGIN PASSWORD 'api-test-demo-2026' NOSUPERUSER NOCREATEDB NOCREATEROLE;
CREATE DATABASE GROUP_api_test OWNER GROUP_api_test_app ENCODING 'UTF8';

REVOKE CONNECT ON DATABASE GROUP_api_test FROM PUBLIC;
GRANT CONNECT ON DATABASE GROUP_api_test TO GROUP_api_test_app;

-- ฐานของแอป (การบ้าน 12): ปิด PUBLIC เช่นกัน ถ้ายังไม่มีฐานนี้ก็ข้าม
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_database WHERE datname = 'GROUP_api') THEN
        REVOKE CONNECT ON DATABASE GROUP_api FROM PUBLIC;
        GRANT CONNECT ON DATABASE GROUP_api TO GROUP_api_app;
    END IF;
END
$$;

-- ตรวจผล: GROUP_api_test_app ต้องได้ t เฉพาะ GROUP_api_test, GROUP_api_app ต้องได้ t เฉพาะ GROUP_api
SELECT r.rolname AS role, d.datname AS database, has_database_privilege(r.rolname, d.datname, 'CONNECT') AS can_connect
FROM pg_roles r CROSS JOIN pg_database d
WHERE r.rolname IN ('GROUP_api_app', 'GROUP_api_test_app') AND d.datname IN ('GROUP_api', 'GROUP_api_test')
ORDER BY 1, 2;
