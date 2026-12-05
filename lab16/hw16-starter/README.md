# taskboard-web — ตัวอย่างสมบูรณ์ของ Lab 16 (จุดเริ่มต้นของการบ้าน 16)

หน้าบ้าน React + TypeScript ที่คุยกับ Laravel API (Sanctum SPA: คุกกี้ + CSRF) พร้อมชุดทดสอบ

## ติดตั้งและรัน (Windows PowerShell)

```powershell
npm.cmd ci
Copy-Item .env.example .env      # VITE_API_URL=http://127.0.0.1:8000
npm.cmd run dev                  # http://127.0.0.1:5173 (พอร์ตตายตัว)
```

Laravel (โฟลเดอร์ API ของบทที่ 14 ที่ติดตั้งแพตช์ `lab16-laravel-patch` แล้ว):

```powershell
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

## ตรวจคุณภาพ

```powershell
npm.cmd run build        # tsc -b แล้ว vite build
npm.cmd run lint         # oxlint --max-warnings 0
npm.cmd run test         # vitest run (ทดสอบคอมโพเนนต์)
npm.cmd run check:i18n   # คำแปล th/en ครบ
```

## E2E (Playwright)

```powershell
npx.cmd playwright install chromium
$env:PW_PASSWORD = Read-Host 'รหัสผ่านสาธิต'      # ไม่พิมพ์ลงไฟล์
composer reset-db                    # ใช้ composer reset-db ตามบทที่ 14 ก่อนรันทุกครั้ง
npm.cmd run test:e2e                                # รันกับ build จริง (vite preview) ด้วย 1 worker
Remove-Item Env:PW_PASSWORD
```

ถ้าเปิด `npm run dev` ค้างอยู่ให้ปิดก่อน (preview ใช้พอร์ต 5173 เหมือนกัน)
ภาพเทียบ (visual) ต้องสร้าง baseline ในเครื่องตนเองก่อน: `npx.cmd playwright test visual --update-snapshots` แล้วเปิดดูภาพก่อนยอมรับ
ตั้ง `RATE_LIMIT_LOGIN` ใน `.env` ของ Laravel ให้สูงขึ้นชั่วคราวขณะรัน E2E (ค่าเริ่มต้น 5 ครั้งต่อนาที) แล้วคืนค่าด้วยลำดับ: หยุด serve → แก้ `.env` → `php artisan config:clear` → เริ่ม serve → ตรวจค่า

## ทดสอบโหลด (k6)

ติดตั้ง k6 แบบ zip ต่อผู้ใช้ที่ `%USERPROFILE%\tools\k6\` แล้วเรียกด้วยพาธเต็ม รันกับเซิร์ฟเวอร์ของตนเองเท่านั้น

```powershell
$env:BASE_URL = 'http://127.0.0.1:8000'
$env:K6_TOKEN = Read-Host 'Bearer token'
& "$env:USERPROFILE\tools\k6\k6.exe" run .\k6\load.js
Remove-Item Env:K6_TOKEN
```

เส้นทางเขียน (`k6\write.js`) ใช้ token ของ admin และฐานข้อมูล scratch เท่านั้น ตั้ง `RUN_ID` ก่อนทุกครั้ง
