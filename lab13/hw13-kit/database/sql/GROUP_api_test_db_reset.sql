-- (hw13-kit) ลบฐานทดสอบและ role ทดสอบเพื่อเริ่มใหม่ — แทน GROUP ด้วยชื่อกลุ่มก่อนใช้; ไม่แตะฐานของแอป GROUP_api
DROP DATABASE IF EXISTS GROUP_api_test WITH (FORCE);
DROP ROLE IF EXISTS GROUP_api_test_app;
