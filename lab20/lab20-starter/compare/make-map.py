#!/usr/bin/env python3
"""make-map.py — สร้างแผนที่โครงสร้าง GET/POST/PATCH ของสามระบบ (Laravel / Express / FastAPI) พร้อม file:line ที่ค้นจากไฟล์จริง (ใช้ตรวจเฉลยของผู้สอน)
ใช้: python3 make-map.py --laravel <root> --express <root> --fastapi <main.py> [--out ไฟล์.md]
หมวดเดียวกันทุกระบบ: routing, validation, authentication/authorization, business logic, persistence, response/error (ลำดับทำงานจริงต่างกันตามกรอบงาน)"""
import argparse, re, sys
from pathlib import Path

ap = argparse.ArgumentParser(); ap.add_argument('--laravel', required=True); ap.add_argument('--express', required=True); ap.add_argument('--fastapi', required=True); ap.add_argument('--out')
a = ap.parse_args()
L, E, F = Path(a.laravel), Path(a.express), Path(a.fastapi)

def where(path: Path, pattern: str, root: Path | None = None) -> str:
    """คืน 'ไฟล์:บรรทัด' ของบรรทัดแรกที่ตรง pattern (regex) — ไม่พบ = 'ไม่พบ' (ห้ามเดาเลขบรรทัด)"""
    if not path.exists(): return f'ไม่พบไฟล์ {path.name}'
    for i, line in enumerate(path.read_text('utf-8').splitlines(), 1):
        if re.search(pattern, line): return f'{path.relative_to(root) if root else path.name}:{i}'.replace('\\', '/')
    return f'ไม่พบ `{pattern}`'

LV = L / 'app/Http/Controllers/Api/V1/TaskController.php'
rows = {
 'GET /tasks': [
  ('routing', where(L/'routes/api.php', r"Route::get\('/tasks',", L), where(E/'src/app.js', r"app\.get\('/api/v1/tasks',", E), where(F, r'@app\.get\("/api/v1/tasks"\)')),
  ('validation', where(LV, r"\$request->validate\(", L), where(E/'src/validation.js', r"export function parseListQuery", E), where(F, r"def list_tasks")),
  ('authentication', where(L/'routes/api.php', r"auth:sanctum", L), where(E/'src/app.js', r"authenticate\(tokens", E), where(F, r"def auth\(")),
  ('business logic', where(LV, r"Task::query\(\)", L), where(E/'src/service.js', r"list:", E), where(F, r"rows = \[t for t in db")),
  ('persistence', where(LV, r"->paginate\(", L), where(E/'src/repository.js', r"listTasks:", E), where(F, r"^db = copy\.deepcopy")),
  ('response / error', where(L/'bootstrap/app.php', r"render\(\s*$|ValidationException \$e", L), where(E/'src/errors.js', r"export function errorHandler", E), where(F, r"async def _v\(")),
 ],
 'POST /tasks': [
  ('routing', where(L/'routes/api.php', r"Route::post\('/tasks',", L), where(E/'src/app.js', r"app\.post\('/api/v1/tasks'", E), where(F, r'@app\.post\("/api/v1/tasks"')),
  ('validation', where(L/'app/Http/Requests/Api/V1/StoreTaskApiRequest.php', r"class StoreTaskApiRequest", L), where(E/'src/validation.js', r"Create: z\.strictObject", E), where(F, r"class TaskIn")),
  ('authorization (สิทธิ์ของโทเค็น)', where(L/'routes/api.php', r"abilities:tasks:write", L), where(E/'src/policy.js', r"export const need", E), where(F, r'need\(ctx, "tasks:write"\)')),
  ('business logic', where(L/'app/Services/TaskService.php', r"public function create", L), where(E/'src/service.js', r"create\(data\)", E), where(F, r"มีงานชื่อนี้ในโปรเจกต์แล้ว")),
  ('persistence', where(L/'app/Repositories/EloquentTaskRepository.php', r"public function create", L), where(E/'src/repository.js', r"insertTask\(fields\)", E), where(F, r'db\["tasks"\]\.append')),
  ('response / error', where(LV, r"setStatusCode\(201\)", L), where(E/'src/controller.js', r"create\(req, res, next\)", E), where(F, r'status_code=201')),
 ],
 'PATCH /tasks/{id}': [
  ('routing', where(L/'routes/api.php', r"Route::patch\('/tasks/\{task\}'", L), where(E/'src/app.js', r"app\.patch\('/api/v1/tasks/:id'", E), where(F, r'@app\.patch\(')),
  ('validation', where(L/'app/Http/Requests/Api/V1/PatchTaskRequest.php', r"class PatchTaskRequest", L), where(E/'src/validation.js', r"Patch: z\.strictObject", E), where(F, r"class TaskPatch")),
  ('authorization (Policy)', where(L/'app/Policies/TaskPolicy.php', r"function update", L), where(E/'src/policy.js', r"export const authorize", E), where(F, r'u\["role"\] == "admin" or')),
  ('business logic', where(L/'app/Services/TaskService.php', r"public function update", L), where(E/'src/service.js', r"update\(task, data\)", E), where(F, r"NEXT\.get\(t\[")),
  ('persistence', where(L/'app/Repositories/EloquentTaskRepository.php', r"public function save", L), where(E/'src/repository.js', r"updateTask:", E), where(F, r"t\.update\(ch")),
  ('response / error', where(L/'bootstrap/app.php', r"InvalidStatusTransition\|DuplicateTaskTitle \$e", L), where(E/'src/service.js', r"throw fail\(409", E), where(F, r"Problem\(409")),
 ],
}
out = ['# แผนที่โครงสร้าง GET / POST / PATCH ของสามระบบ (ไฟล์:บรรทัดค้นจากโค้ดจริงด้วย make-map.py)', '',
       'หมวดความรับผิดชอบของคำขอหนึ่งครั้ง: routing, validation, authentication (ยืนยันตัวตน), authorization (สิทธิ์), business logic, persistence, response/error ลำดับที่โค้ดทำงานจริงต่างกันในแต่ละกรอบงาน ให้ดูจากเลขบรรทัดของแต่ละระบบ', '']
for ep, rs in rows.items():
    out += [f'## {ep}', '', '| ขั้น | Laravel | Express | FastAPI |', '|---|---|---|---|']
    out += [f'| {s} | {l} | {e} | {f} |' for s, l, e, f in rs]
    out += ['']
text = '\n'.join(out)
if a.out: Path(a.out).write_text(text, encoding='utf-8')
print(text)
missing = text.count('ไม่พบ')
sys.exit(1 if missing else 0)
