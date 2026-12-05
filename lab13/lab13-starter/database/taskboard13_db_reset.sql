-- taskboard13_db_reset.sql — ลบฐานข้อมูล taskboard13, taskboard13_test และผู้ใช้ 2 role เพื่อเริ่มใหม่ (ข้อมูลทั้งหมดหาย)
-- ใช้เมื่อสร้างฐานผิดหรืออยากเริ่มเครื่องใหม่เท่านั้น — การล้างข้อมูลระหว่างทำ Lab ใช้  composer reset-db
-- ก่อนรัน: ปิด php artisan serve, tinker และกด Disconnect ใน pgAdmin
-- รันเป็น postgres:  psql -U postgres -d postgres -f database\taskboard13_db_reset.sql  แล้วรัน taskboard13_db.sql อีกครั้ง

DROP DATABASE IF EXISTS taskboard13 WITH (FORCE);
DROP DATABASE IF EXISTS taskboard13_test WITH (FORCE);
DROP ROLE IF EXISTS taskboard13_app;
DROP ROLE IF EXISTS taskboard13_test_app;
