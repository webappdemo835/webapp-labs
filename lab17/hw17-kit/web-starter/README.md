# ชุดแจกส่วน React ของ HW17 (web-starter)

ใช้ต่อบนโปรเจกต์ `project-web` ของกลุ่มจากบทก่อน (หรือ taskboard-web ของเฉลยบท 16 ถ้ากลุ่มไม่มี) ไฟล์ในชุดนี้ทำให้ปุ่ม "แนะนำหมวดหมู่" ทำงานได้ในโครงเบื้องต้น (สถานะกำลังโหลดและสำเร็จ) ที่เหลือเป็นงานของกลุ่ม (ข้อ 4 ของโจทย์ ตรงเกณฑ์ 5.1 และ 5.2)

## ติดตั้งชุดแจก (PowerShell, ไม่ต้องปรับ execution policy)
```
cd <โฟลเดอร์ชุดแจก web-starter>
node.exe apply-starter.mjs ..\project-web
cd ..\project-web
git apply --check <โฟลเดอร์ชุดแจก>\TaskForm.diff    # ถ้า TaskForm.tsx ของกลุ่มต่างจากบท 16 ให้แก้ตามข้อ 3 ด้วยมือ
git apply <โฟลเดอร์ชุดแจก>\TaskForm.diff
npm.cmd ci
npm.cmd run build
npx.cmd vitest run src/features/ai
```
ตอนเริ่มต้น `vitest` ต้องผ่าน 1 เทสต์ และมี 2 รายการ todo

## ข้อ 3: ต่อเข้า TaskForm ด้วยมือ (ถ้า diff ใช้ไม่ได้)
1. `const ai = useAiSuggestion()` และ `const titleValue = useWatch({ control, name: 'title' })` (ใช้ `useWatch` ไม่ใช้ `watch` เพื่อไม่ให้ lint เตือน)
2. ช่อง title: `register('title', { onChange: () => ai.reset() })` — พิมพ์ชื่อใหม่ต้องล้างคำแนะนำ
3. ใต้ช่อง title: `<AiSuggestionPanel title={titleValue} ai={ai} onApply={applyCategory} />`
4. `applyCategory(category)` ใส่ `[หมวด] ` นำหน้าชื่อ เมื่อยาวไม่เกิน 100 ตัวอักษร (นับ code point) มิฉะนั้นแสดงข้อความ `ai.tooLong`

## งานของกลุ่ม (ค้นหา `// STUDENT:`)
- `useAiSuggestion.ts`: ทิ้งผลเก่า (AbortController + เลขรุ่นคำขอ), timeout ฝั่งเบราว์เซอร์ 10 วินาที, แยกข้อผิดพลาดตามสถานะ
- `AiSuggestionPanel.tsx`: ข้อความผิดพลาด 4 สถานะ (กำลังโหลด/สำเร็จ/ผิดพลาด/ว่าง), ป้าย needs_review, ปุ่มยืนยันและปุ่ม "กรอกเอง"
- `AiSuggestion.test.tsx`: เทสต์ 504 และผลเก่าถูกทิ้ง
- integration ด้วยเบราว์เซอร์ (เกณฑ์ 5.3): ใช้ Playwright ของ project-web เขียนสเปกที่ล็อกอิน เปิด `/tasks/new` กดปุ่ม และดูผล (สำเร็จ + 504 หรือ 503) โดยเริ่ม ai-service ด้วย `AI_CHAOS` ตามโหมด

## กฎ
- เบราว์เซอร์เรียก Laravel เท่านั้น (`POST /api/v1/ai/suggestions` ผ่าน `request()` เดิม) ห้ามเรียก ai-service ตรง ห้ามใส่คีย์ใน `VITE_*`
- ไม่ลองซ้ำเองฝั่ง React (Laravel ลองซ้ำให้แล้ว 1 ครั้ง)
- ผลคำแนะนำต้องผ่านการกดยืนยันของผู้ใช้ก่อนเติมค่าเสมอ
- lint: ถ้าเครื่องบล็อก oxlint (Smart App Control) ผล ESLint หรือ oxlint ที่รันใน WSL ใช้แทนได้
