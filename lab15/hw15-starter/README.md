# hw15-starter — ฐาน JavaScript กลางของการบ้าน 15

โปรเจกต์ taskboard-web (Vite + React, JavaScript) ที่ทำขั้นบังคับของ Lab ครบ: แอปอ่านอย่างเดียว วาง token เอง ตัวกรองสถานะ 5 สถานะ (idle / loading / error / empty / success) แจกทุกคนเท่ากัน
งานของคุณ: เปลี่ยนเป็น TypeScript ให้ `npm.cmd run build` (= `tsc -b && vite build`) ผ่าน, `npm.cmd run lint` (= `oxlint --max-warnings 0`) จบด้วย 0 error 0 warning และแอปทำงานเหมือนเดิม — ห้ามปิด `strict`, ห้ามใช้ `any` / `@ts-ignore` / `as any`

## เริ่มต้น (PowerShell; ใช้ `npm.cmd` / `npx.cmd` เสมอ)
```
npm.cmd ci
copy .env.example .env.local
npm.cmd run dev
```
Laravel (บทที่ 14) ต้องรันที่ `http://127.0.0.1:8000` และอนุญาต origin `http://127.0.0.1:5173` ใน `CORS_ALLOWED_ORIGINS`

## ทดสอบสถานะ empty ด้วย mock server
ฐานข้อมูลจริงไม่มีตัวกรองที่ได้รายการว่าง จึงแจก `empty-api.mjs` (เซิร์ฟเวอร์จำลองที่ตอบ 200 พร้อม `data: []`, `links`, `meta` ตามสัญญา อนุญาต origin `http://127.0.0.1:5173`):
```
node empty-api.mjs
```
เปิดอีกหน้าต่าง ตั้ง `VITE_API_URL=http://127.0.0.1:8199` ใน `.env.local` แล้ว `npm.cmd run dev` ใหม่ วาง token อะไรก็ได้แล้วกด "ส่ง token" ต้องเห็น "ยังไม่มีงานในหมวดนี้" ทดสอบเสร็จเปลี่ยน `VITE_API_URL` กลับเป็น `http://127.0.0.1:8000`

## ของที่แจกเพิ่ม (`ts-handout/`)
`tsconfig.json`, `tsconfig.app.json`, `tsconfig.node.json` (ห้ามแก้), `package.json` + `package-lock.json` ฉบับ TypeScript อ้างอิง, `.oxlintrc.json`, ตัวอย่างทำให้ดู `TaskItem.tsx` + `types.ts` (`Task`), `guards.ts`, โครง `useApiGet.ts`

## รายการตรวจย้าย JS เป็น TS (ทำตามลำดับ)
1. ติดตั้ง: `npm.cmd install -D --save-exact typescript@7.0.2 @types/node@26.6.11` (ดูว่าติดตั้งอย่างไร) แล้วคัดลอก `package.json` + `package-lock.json` จาก `ts-handout\` ทับ และ `npm.cmd ci`; ตรวจ `npm.cmd ls --depth=0`
2. คัดลอก `tsconfig.json`, `tsconfig.app.json`, `tsconfig.node.json` และ `.oxlintrc.json` จาก `ts-handout\` (ห้ามแก้; `.oxlintrc.json` ฉบับ TS เพิ่ม plugin `typescript`)
3. เปลี่ยนนามสกุล `.jsx` เป็น `.tsx`, `.js` เป็น `.ts` (รวม `vite.config.js` เป็น `vite.config.ts`); ใน `index.html` เปลี่ยน `/src/main.jsx` เป็น `/src/main.tsx`; แก้ import ให้ตรงนามสกุล
4. ใน `package.json` ให้ `"build": "tsc -b && vite build"` (ถ้าไม่แก้ `vite build` ผ่านทั้งที่ชนิดผิด)
5. `main.tsx`: `document.getElementById('root')!` (รอบแรก `tsc -b` ขึ้น `TS2345` เพราะอาจเป็น `null`)
6. `npm.cmd run build` ต้องผ่าน แล้วใส่ error จงใจ (`const bad: number = "x"`) ต้องเห็น `TS2322` (มี `TS6133` ตามมาเพราะตัวแปรไม่ถูกใช้) และ build ล้ม (exit code ไม่ใช่ 0) แล้วลบทิ้ง — แนบภาพไว้ใน README ของคุณ
7. เขียน props types ทุก component, API types ใน `src/types.ts` (`TaskStatus`, `Task`, `Paginated<T>`, `ProblemDetails`) + ตารางเทียบทีละฟิลด์ใน README, `LoadState<T>` + `switch` ครบด้วย `never`, `err instanceof ApiError`, type guard รับ `unknown`
8. README: บันทึกข้อผิดพลาดชนิดอย่างน้อย 2 รายการ (คัดข้อความ `TSxxxx` อธิบายและแก้)

## ส่งงาน
repo `taskboard-web-ts` (private เชิญผู้สอน) หรือ zip โดยไม่รวม `node_modules`, `.env.local`, token; ต้องมี `package-lock.json` และ `.env.example`; README: ติดตั้ง (`npm.cmd ci`) / รัน / ตารางชนิด / บันทึก error / ผลข้อ 6 + ภาพผล build; แสดงลำดับการทำด้วยประวัติ Git หรือ `CHANGELOG.md` สั้น ๆ
