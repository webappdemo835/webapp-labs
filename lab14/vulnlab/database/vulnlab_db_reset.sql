-- vulnlab_db_reset.sql — ลบฐานข้อมูล taskboard_vuln, taskboard_vuln_test และ role 2 ตัวของแอปจำลอง (ข้อมูลทั้งหมดหาย)
-- ใช้เมื่อสร้างฐานผิด อยากเริ่มใหม่ หรือเลิกใช้แอปจำลองแล้ว — การล้างข้อมูลระหว่างทำ Lab ใช้  composer reset-db
-- ก่อนรัน: ปิด php artisan serve ของ vulnlab และกด Disconnect ใน pgAdmin
-- รันเป็น postgres:  psql -U postgres -h 127.0.0.1 -d postgres -f database\vulnlab_db_reset.sql  (เริ่มใหม่: แล้วรัน vulnlab_db.sql อีกครั้ง)
-- ไม่แตะฐานอื่นของวิชา (สิทธิ์ที่ vulnlab_db.sql ปิดไว้ของฐานอื่นยังคงปิดอยู่)

DROP DATABASE IF EXISTS taskboard_vuln WITH (FORCE);
DROP DATABASE IF EXISTS taskboard_vuln_test WITH (FORCE);
DROP ROLE IF EXISTS vulnlab_app;
DROP ROLE IF EXISTS vulnlab_test_app;
