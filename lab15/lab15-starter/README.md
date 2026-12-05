# lab15-starter — ไฟล์แจกของ Lab 15 (React พื้นฐาน)

โฟลเดอร์นี้อยู่ที่ `my-web\lab15-starter\` (ข้าง `taskboard14\`) ใช้ตามขั้นตอนใน Lab; ไม่ใช่โปรเจกต์ที่รันได้เอง

| ไฟล์/โฟลเดอร์ | ใช้ตอนไหน |
|---|---|
| `taskboard-static/index.html`, `style.css` | ขั้น 1: เปิดดูหน้า static (ดับเบิลคลิก `index.html`) อ่านชื่อ class ที่ต้องคงไว้ |
| `package.json`, `package-lock.json` | ขั้น 2: คัดลอกทับลงใน `taskboard-web\` แล้ว `npm.cmd ci` (ตรึงรุ่นที่ทดสอบแล้ว; ห้ามแก้ `lint` เป็น `oxlint` เปล่า) |
| `src/index.css` | ขั้น 4: วางแทน `src/index.css` ทั้งไฟล์ (CSS สมบูรณ์ ไม่ต้องเขียนเพิ่ม) |
| `src/components/*.jsx` | ขั้น 6-8, 12-14: โครง component มีช่อง `TODO` ให้เติม (`TaskForm.jsx` ใช้เฉพาะส่วน B; `TokenForm.jsx` แจกครบ) |
| `src/api.js`, `src/guards.js` | ขั้น 17: `request(...)` มีช่องว่างให้เติม; `ApiError`, `describeError`, `guards.js` แจกครบ |
| `src/useApiGet.js`, `src/useTasks.js`, `src/components/TaskLoader.jsx` | ขั้น 18, 21: โครง hook และตัวแสดงสถานะ มีช่อง `TODO` |
| `.env.example` | ขั้น 17: คัดลอกเป็น `.env.local` (token ห้ามใส่ในไฟล์ env) |

## ข้อมูลตัวอย่าง 5 งาน (ส่วน A-B) — วางเป็นอาร์เรย์ใน `App.jsx`
```js
const sampleTasks = [
  { id: 1, project_id: 1, title: 'ออกแบบหน้าแรก', status: 'done', assignee_id: 2, due_date: '2026-11-20' },
  { id: 3, project_id: 1, title: 'เชื่อมฐานข้อมูลสินค้า', status: 'todo', assignee_id: 3, due_date: '2026-12-12' },
  { id: 4, project_id: 1, title: 'เขียนหน้าติดต่อเรา', status: 'todo', assignee_id: null, due_date: null },
  { id: 5, project_id: 1, title: 'ทดสอบบนมือถือ', status: 'todo', assignee_id: 2, due_date: '2026-12-20' },
  { id: 6, project_id: 1, title: 'ตั้งค่าโดเมน', status: 'done', assignee_id: 1, due_date: '2026-11-15' },
]
```
ไม่มีงานสถานะ `doing` ในชุดนี้ (ใช้ทดสอบรายการว่างเมื่อกรอง `doing`)

## คำสั่ง (Windows PowerShell)
```
npm.cmd create vite@9.4.0 taskboard-web -- --template react --no-interactive
cd taskboard-web
copy ..\lab15-starter\package.json .\package.json
copy ..\lab15-starter\package-lock.json .\package-lock.json
npm.cmd ci
npm.cmd run dev
```
`npm.cmd run lint` ต้องจบด้วย 0 error 0 warning (ตั้ง `--max-warnings 0` ไว้แล้ว) — ห้ามปิดกฎหรือแก้ `.oxlintrc.json`
