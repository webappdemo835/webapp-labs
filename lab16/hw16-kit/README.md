# hw16-kit — ชุดเริ่มต้นการบ้านบทที่ 16 (งานกลุ่ม)

คัดลอกเข้า repo เดิมของกลุ่ม แล้วทำตามลำดับ

1. **API ของกลุ่ม** (`project-api/`): ตรวจ/ติดตั้งแพตช์ Sanctum SPA ตาม `patch-checklist.md` (ชื่อ guard/model ของกลุ่มอาจต่างจาก taskboard)
2. **หน้าบ้าน**: โฟลเดอร์ `hw16-starter/` คือโครง `project-web/` ที่รันได้ (คัดลอกเป็น `project-web/` แล้ว `npm.cmd ci`)
3. `e2e/` + `playwright.config.ts` + `scripts/check-i18n.mjs` + `k6/` + `docs/` อยู่ในโครงนั้นแล้ว: สำเนาในโฟลเดอร์นี้ไว้ให้ดูตัวอย่างแยกจากโค้ดแอป
4. แก้เฉพาะค่าตามโครงงานของกลุ่ม (ชื่อผู้ใช้ทดสอบใน `e2e/env.ts`, ชื่อฟิลด์ใน `k6/`, ข้อความใน `src/locales/*.json`)

ห้ามส่ง: `node_modules`, `.env`, `e2e/.auth/`, `test-results/`, trace, token, รหัสผ่าน
