// mutant.mjs — negative control: เริ่ม server ที่แก้ผิดเจตนา 1 จุด เพื่อให้ชุดตรวจ "ต้องล้ม"
//   node instructor/mutant.mjs no409          ตัดกติกา 409 (ข้ามขั้นสถานะ) ออก → Newman ต้องล้ม
//   node instructor/mutant.mjs globalparser   ใส่ express.json() แบบ global ก่อน auth → check_compound ต้องล้ม
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const kind = process.argv[2]; const dst = path.join(root, '.mutant');
fs.rmSync(dst, { recursive: true, force: true }); fs.cpSync(path.join(root, 'src'), path.join(dst, 'src'), { recursive: true }); fs.cpSync(path.join(root, 'data'), path.join(dst, 'data'), { recursive: true });
fs.symlinkSync(path.join(root, 'node_modules'), path.join(dst, 'node_modules'), 'junction');
const edit = (file, from, to) => { const p = path.join(dst, 'src', file); const s = fs.readFileSync(p, 'utf8'); if (!s.includes(from)) throw new Error('ไม่พบจุดที่จะแก้'); fs.writeFileSync(p, s.replace(from, to)); };
if (kind === 'no409') edit('service.js', "NEXT_STATUS[task.status] !== data.status", 'false');
else if (kind === 'globalparser') edit('app.js', 'app.use(requestLog(logRequests));', "app.use(requestLog(logRequests));\n  app.use(express.json({ limit: '10kb' }));");
else throw new Error('ใช้: no409 | globalparser');
await import(pathToFileURL(path.join(dst, 'src', 'server.js')).href);
