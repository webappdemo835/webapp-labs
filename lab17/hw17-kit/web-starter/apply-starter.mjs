// apply-starter.mjs <โฟลเดอร์ project-web> — คัดลอกไฟล์ของชุดแจกลงโปรเจกต์ + รวมคำแปล "ai" เข้า th.json/en.json
// ใช้: node apply-starter.mjs ..\project-web     แล้วแก้ TaskForm.tsx ตาม TaskForm.diff (หรือ README ข้อ 3)
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
const here = path.dirname(fileURLToPath(import.meta.url))
const target = process.argv[2]
if (!target || !fs.existsSync(path.join(target, 'package.json'))) { console.error('ระบุโฟลเดอร์โปรเจกต์ (ที่มี package.json)'); process.exit(1) }
for (const f of ['aiTypes.ts', 'useAiSuggestion.ts', 'AiSuggestionPanel.tsx', 'AiSuggestion.test.tsx']) {
  const dst = path.join(target, 'src/features/ai', f)
  fs.mkdirSync(path.dirname(dst), { recursive: true })
  if (fs.existsSync(dst)) { console.log(`ข้าม (มีอยู่แล้ว): ${f}`); continue }
  fs.copyFileSync(path.join(here, 'src/features/ai', f), dst)
  console.log(`คัดลอก ${f}`)
}
for (const l of ['th', 'en']) {
  const p = path.join(target, `src/locales/${l}.json`)
  const j = JSON.parse(fs.readFileSync(p, 'utf8'))
  if (j.ai) { console.log(`${l}.json มีคีย์ ai อยู่แล้ว`); continue }
  j.ai = JSON.parse(fs.readFileSync(path.join(here, `locales/ai.${l}.json`), 'utf8')).ai
  fs.writeFileSync(p, JSON.stringify(j, null, 2) + '\n')
  console.log(`เพิ่มคำแปล ai ใน ${l}.json`)
}
