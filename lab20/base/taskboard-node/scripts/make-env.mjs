// make-env.mjs — สร้างไฟล์ environment ของ Newman จาก data/tokens.json (ตอนรัน) ; token สาธิตไม่ใช่ความลับ
// แต่ไฟล์ที่สร้างอยู่ใน .gitignore และไม่ควรอยู่ในภาพ/รายงาน ; baseUrl จาก BASE_URL (ค่าเริ่มต้น http://127.0.0.1:3000)
import fs from 'node:fs';
const root = new URL('../', import.meta.url);
const tokens = JSON.parse(fs.readFileSync(new URL('data/tokens.json', root), 'utf8'));
const tpl = JSON.parse(fs.readFileSync(new URL('postman/express.local.postman_environment.template.json', root), 'utf8'));
const byName = Object.fromEntries(Object.entries(tokens).map(([value, t]) => [t.name, value]));
for (const v of tpl.values) {
  if (v.key === 'baseUrl') v.value = process.env.BASE_URL ?? v.value;
  else if (v.key in byName) v.value = byName[v.key];
}
fs.writeFileSync(new URL('postman/express.local.postman_environment.json', root), JSON.stringify(tpl, null, 1));
console.log(`สร้าง postman/express.local.postman_environment.json (baseUrl = ${tpl.values.find((v) => v.key === 'baseUrl').value})`);
