// make-env.mjs — สร้าง postman/api.local.postman_environment.json จาก ../fastapi/data/tokens.json (ตอนรัน; token สาธิตไม่ใช่ความลับ แต่ไฟล์ที่สร้างอยู่ใน .gitignore)
// baseUrl จาก BASE_URL (ค่าเริ่มต้น http://127.0.0.1:8030) — ใช้กับ FastAPI ของ Lab 20; ชี้ BASE_URL ไป Express (http://127.0.0.1:3000) ก็ใช้ชุดเดียวกันได้ถ้า TOKENS ชี้ไฟล์ของ Express
import fs from 'node:fs'
const root = new URL('../', import.meta.url)
const tokensPath = process.env.TOKENS ?? new URL('../fastapi/data/tokens.json', root)
const tokens = JSON.parse(fs.readFileSync(tokensPath, 'utf8'))
const tpl = JSON.parse(fs.readFileSync(new URL('postman/api.local.postman_environment.template.json', root), 'utf8'))
const byName = Object.fromEntries(Object.entries(tokens).map(([value, t]) => [t.name, value]))
for (const v of tpl.values) {
  if (v.key === 'baseUrl') v.value = process.env.BASE_URL ?? v.value
  else if (v.key in byName) v.value = byName[v.key]
}
fs.writeFileSync(new URL('postman/api.local.postman_environment.json', root), JSON.stringify(tpl, null, 1))
console.log(`สร้าง postman/api.local.postman_environment.json (baseUrl = ${tpl.values.find((v) => v.key === 'baseUrl').value})`)
