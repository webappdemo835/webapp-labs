# lab17-starter — Lab 17: Node.js และ Express (taskboard-node)

Express API ที่ให้สัญญาเดียวกับ Laravel taskboard (`/api/v1/tasks`) ข้อมูลอยู่ในหน่วยความจำ (รีสตาร์ต = ข้อมูลเริ่มต้นใหม่)

## ในชุดนี้มีอะไร
- `package.json` + `package-lock.json` ตรึง express 5.3.0, zod 4.6.7, helmet 8.3.0 (`engines.node` >= 26.13.0 < 27)
- `data/seed.json` (5 ผู้ใช้ 3 โครงการ 10 งาน) และ `data/tokens.json` (token สาธิต ไม่ใช่ความลับ — Express ในแลปไม่ออก token)
- `src/problem.js`, `src/errors.js`, `src/cors.js`, `src/ratelimit.js`, `src/title_rules.js` ผู้สอนเตรียมให้ (นักศึกษาไม่ต้องเขียน)
- `scripts/concurrent.ps1` + `scripts/concurrent.cmd` สำหรับขั้น 3 ; `scripts/make-env.mjs` สร้าง environment ของ Newman ตอนรัน
- `tools/` Newman 6.2.3 + Prism 5.16.0 + Redocly (ล็อกรุ่น) ; `postman/` collection `Taskboard API v1` + environment แม่แบบ (ค่า token ว่าง) ; `docs/openapi.yaml` สัญญา 2.0.0
- นักศึกษาเขียนเองตามขั้น: `src/config.js`, `src/repository.js`, `src/app.js`, `src/server.js`, `src/auth.js`, `src/controller.js`, `src/service.js`, `src/validation.js`, `src/policy.js`, `src/handlers.js` (ตามจุดตรวจ `lab17-checkpoints/cp01…cp06`)

## คำสั่ง (Windows PowerShell — ใช้ `npm.cmd` / `node.exe` เสมอ)
```
node.exe --version                      # ต้อง >= 26.13.0
npm.cmd ci                              # ติดตั้งตาม lock (ไม่ใช้ npm install)
npm.cmd --prefix tools ci               # เครื่องมือ Newman/Prism
copy .env.example .env                  # แล้วแก้ค่าตามต้องการ
npm.cmd start                           # node --env-file-if-exists=.env src/server.js
npm.cmd run dev                         # node --watch
npm.cmd run api-test:inclass            # Newman: P1–P6 + N1–N4 (เซิร์ฟเวอร์ต้องรันที่ BASE_URL, ค่าเริ่มต้น http://127.0.0.1:3000)
```
เปลี่ยนพอร์ตของ Newman: `$env:BASE_URL='http://127.0.0.1:3100'` ก่อนรัน `npm.cmd run api-test:inclass`

ถ้าพิมพ์ `PORT=abc` โปรแกรมต้องหยุดพร้อมข้อความไทย (ขั้น 2) ; พอร์ตชน = `EADDRINUSE` ให้เปลี่ยน `PORT` ของเรา ห้ามหยุดโปรเซสที่ไม่รู้จัก

## ถ้า PowerShell บล็อกสคริปต์ที่ดาวน์โหลดมา
`scripts/concurrent.ps1` ที่มาจาก zip ที่ดาวน์โหลดอาจถูกบล็อก (เครื่องหมาย Zone.Identifier) ให้ใช้ `scripts\concurrent.cmd` หรือคลิกขวา Properties > Unblock หรือ `Unblock-File .\scripts\concurrent.ps1` — ห้ามตั้ง `Set-ExecutionPolicy` ทั้งเครื่อง

## Lint
Lab นี้ไม่มี lint ที่ต้องส่ง
