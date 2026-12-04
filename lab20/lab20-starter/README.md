# lab20-starter — Lab 20: Real-time, แคช, PWA และเทียบเฟรมเวิร์ก
ฐาน = taskboard จาก Lab 14 + แพตช์ SPA ของบท 16 (คุกกี้ Sanctum) + React `taskboard-web` ของบท 16. ชุดนี้เพิ่มเฉพาะของบท 20 ด้วยตัวติดตั้งแพตช์เดียว.

## โครง
| โฟลเดอร์ | ใช้ทำอะไร |
|---|---|
| `laravel-patch/` | `patch.php` (+ `install.cmd`/`install.ps1`): คัดลอกไฟล์ของบท 20 ลง taskboard; ปฏิเสธถ้าฐานไม่ตรง (exit 3), ติดตั้งแล้ว (exit 2), ล้มกลางทางคืนสภาพ (exit 4); `rollback` ได้ |
| `web-patch/` | ไฟล์ฝั่ง React: `echo.ts`, `useTaskNotifications.ts` (มี TODO), `AppLayout.tsx` |
| `web-pwa/` | `sw.js`, manifest, ไอคอน, แม่แบบ nginx 8097 (PWA origin เดียว) และ 8095 (`/app/` + `/apps/` ของ Reverb) |
| `scripts/` | `lab20-ctl.mjs` (เริ่ม/หยุดต้นไม้โปรเซสข้าม OS), `check-lab20.*`, `echo_client.mjs`, `origin_test.mjs`, `origin_isolation.mjs`, `broadcast-auth-table.mjs`, `make-reverb-keys.php`, `sse-demo.html` (หน้า SSE [สาธิต]) |
| `fastapi/`, `newman/` | FastAPI สถานะ starter (TODO ตอบ 501) และชุด Postman ของ Lab 17 |
| `compare/` | `count-lines.mjs`, `make-map.py`, `measure.ps1` (ผู้สอน; ตัวเลขใช้เปรียบเทียบเชิงโครงสร้าง ไม่ใช่คุณภาพ) |
| `docs/` | แม่แบบ `architecture-options.md`, `framework-comparison.md`, `scenario-worksheet.md`, `results-table.md` |
| `setup/` | `install-lab-tools.sh` (PHP 8.4, Composer, Nginx, mkcert, Node) และ `install-postgres18.sh` (PostgreSQL 18) สำหรับ Ubuntu ใน WSL ของนักศึกษาเอง (`sudo bash setup/<ไฟล์>`; รันซ้ำได้); ใน GitHub Codespaces `.devcontainer/lab20` ทำให้เองตอนสร้าง |

## เริ่มต้น (ทุกคำสั่งไม่ต้องแอดมิน)
1. `powershell -NoProfile -File scripts\check-lab20.ps1 -Laravel <โฟลเดอร์ taskboard>`  (WSL: `scripts/check-lab20.sh <โฟลเดอร์>`) — ต้อง `CHECK-LAB20 OK`
2. ติดตั้งแพตช์ (Windows): `powershell -NoProfile -File laravel-patch\install.ps1 install <taskboard>`  (WSL: `php laravel-patch/patch.php install <taskboard>`) แล้ว `composer install` และ `php artisan test` ต้องผ่าน
3. ทำตามขั้นใน Lab (ขั้น 3 ติดตั้ง Reverb: **สร้างกุญแจก่อน** แล้วค่อยรัน `install:broadcasting --reverb --without-node` และ `reverb:install`)
4. ถ้าตามไม่ทัน: checkpoint ของแต่ละขั้นอยู่ใน `lab20-checkpoints/` ของชุดที่ผู้สอนแจก

## ข้อควรรู้
- ห้ามเปิด tunnel สาธารณะใน Lab นี้; origin ไม่ใช่การยืนยันตัวตน (ช่อง private ตรวจที่ `broadcasting/auth` ด้วยคุกกี้ SPA เท่านั้น)
- พอร์ต: 8000 Laravel, 8090 Reverb, 5173 Vite, 8030 FastAPI, 3000 Express, 4173 preview, 8097 PWA, 8095 พร็อกซี Reverb
- ตั้ง `PW_PASSWORD`/`DEMO_PW` เองใน PowerShell/shell (ไม่ใส่ในไฟล์ที่ commit)
- ห้อง Lab ใช้ GitHub Codespaces (`.devcontainer/lab20`, เครื่อง 2-core): ผู้ใช้ `vscode`, ไม่มี systemd (`sudo service postgresql start`), ที่อยู่ในเบราว์เซอร์ผ่านแท็บ Ports (`https://<ชื่อ codespace>-<พอร์ต>.app.github.dev`), Python 3.12, ต้อง activate venv ก่อน `lab20-ctl.mjs start fastapi`; Vite อนุญาต `.app.github.dev` ผ่านตัวแปร `__VITE_ADDITIONAL_SERVER_ALLOWED_HOSTS`; หน้า React ล็อกอินที่ `https://<ชื่อ codespace>-5173.app.github.dev` ได้เมื่อรัน `scripts/cs-web-env.sh` (Vite ส่งต่อ `/api`, `/sanctum`, `/app` ไป Laravel/Reverb ผ่านตัวแปร `LAB_API_PROXY`/`LAB_WS_PROXY` ที่ devcontainer ตั้ง; `web-patch/files/vite.config.ts` เพิ่มเฉพาะส่วนส่งต่อนี้)
