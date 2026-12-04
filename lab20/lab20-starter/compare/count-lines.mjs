// count-lines.mjs — นับบรรทัดโค้ดของส่วน endpoint ของสามระบบด้วยกติกาเดียวกัน (ขั้น 18)
// ใช้: node count-lines.mjs --laravel <root> --express <root> --fastapi <main.py>
// กติกา: "บรรทัดกายภาพ" = จำนวน \n (เหมือน wc -l); "บรรทัดโค้ด" = ไม่นับบรรทัดว่างและบรรทัดที่เป็นคอมเมนต์ล้วน (//, #, /*, *, */, <?php)
// ชุดไฟล์ต่อระบบกำหนดตายตัวด้านล่าง — ห้ามใช้ตัวเลขเปรียบเทียบคุณภาพระหว่างระบบ (Laravel ใช้ฐานข้อมูล + ชั้นเพิ่ม; FastAPI/Express เก็บในหน่วยความจำ)
import fs from 'node:fs'
import path from 'node:path'
const arg = (k) => { const i = process.argv.indexOf(`--${k}`); return i > 0 ? process.argv[i + 1] : undefined }
const L = arg('laravel'), E = arg('express'), F = arg('fastapi')
if (!L || !E || !F) { console.error('ใช้: node count-lines.mjs --laravel <root> --express <root> --fastapi <main.py>'); process.exit(1) }
const list = (dir, ext) => fs.readdirSync(dir).filter((f) => f.endsWith(ext)).sort().map((f) => path.join(dir, f))
const sets = {
  Laravel: [
    path.join(L, 'routes/api.php'), path.join(L, 'app/Http/Controllers/Api/V1/TaskController.php'),
    ...list(path.join(L, 'app/Http/Requests/Api/V1'), '.php'), path.join(L, 'app/Http/Requests/StoreTaskRequest.php'), path.join(L, 'app/Http/Requests/UpdateTaskRequest.php'),
    path.join(L, 'app/Policies/TaskPolicy.php'), path.join(L, 'app/Services/TaskService.php'),
    path.join(L, 'app/Repositories/TaskRepository.php'), path.join(L, 'app/Repositories/EloquentTaskRepository.php'), path.join(L, 'app/Http/Resources/TaskResource.php'),
  ],
  Express: list(path.join(E, 'src'), '.js'),
  FastAPI: [F],
}
const isComment = (l) => /^\s*(\/\/|#|\/\*|\*|\*\/|<\?php)/.test(l)
console.log('| ระบบ | ไฟล์ | บรรทัดกายภาพ | บรรทัดโค้ด |\n|---|---|---|---|')
for (const [name, files] of Object.entries(sets)) {
  let phys = 0, code = 0
  for (const f of files) {
    if (!fs.existsSync(f)) { console.error(`ไม่พบ ${f}`); process.exit(2) }
    const text = fs.readFileSync(f, 'utf8'); const lines = text.split('\n'); if (lines.at(-1) === '') lines.pop()
    phys += lines.length; code += lines.filter((l) => l.trim() !== '' && !isComment(l)).length
  }
  console.log(`| ${name} | ${files.length} | ${phys} | ${code} |`)
}
