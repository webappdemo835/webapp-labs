# diff51.py — เทียบ 51 คำขอ Laravel vs Express (status, content-type, คีย์ระดับบน, ชื่อฟิลด์ใน errors, header Location/Allow/WWW-Authenticate/Retry-After)
# ต้องรีเซ็ต Laravel และรีสตาร์ต Express ก่อนรันทุกครั้ง ; ผลต่างที่ยอมรับ = 413 (body 20 KB)
from common import *
def shape(j, depth=0):
    if isinstance(j, dict): return {k: shape(v, depth+1) for k, v in sorted(j.items()) if k not in ('instance',)}
    if isinstance(j, list): return [shape(j[0], depth+1)] if j else []
    return type(j).__name__
CASES = [
 ('GET default list', 'GET', '/api/v1/tasks', {}),
 ('GET status=doing per_page=1 page=2', 'GET', '/api/v1/tasks?status=doing&per_page=1&page=2', {}),
 ('GET status=bad', 'GET', '/api/v1/tasks?status=bad', {}),
 ('GET per_page=0', 'GET', '/api/v1/tasks?per_page=0', {}),
 ('GET per_page=51', 'GET', '/api/v1/tasks?per_page=51', {}),
 ('GET page=abc', 'GET', '/api/v1/tasks?page=abc', {}),
 ('GET page beyond last', 'GET', '/api/v1/tasks?page=99', {}),
 ('GET /tasks/abc (non-numeric id)', 'GET', '/api/v1/tasks/abc', {}),
 ('GET /tasks/0', 'GET', '/api/v1/tasks/0', {}),
 ('GET /tasks/1', 'GET', '/api/v1/tasks/1', {}),
 ('GET unknown path', 'GET', '/api/v1/nothing', {}),
 ('PUT /tasks/1', 'PUT', '/api/v1/tasks/1', dict(body={'title': 'x'})),
 ('DELETE /tasks (collection)', 'DELETE', '/api/v1/tasks', {}),
 ('POST ok minimal', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 diff ใหม่'})),
 ('POST duplicate title', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 diff ใหม่'})),
 ('POST title spaces only', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': '   '})),
 ('POST title null', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': None})),
 ('POST title number', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 123})),
 ('POST project_id string "1"', 'POST', '/api/v1/tasks', dict(body={'project_id': '1', 'title': 'r1 string pid'})),
 ('POST project_id 99', 'POST', '/api/v1/tasks', dict(body={'project_id': 99, 'title': 'r1 pid99'})),
 ('POST assignee_id 99', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 a99', 'assignee_id': 99})),
 ('POST assignee_id null + due_date null', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 nulls', 'assignee_id': None, 'due_date': None})),
 ('POST due_date 2026-02-31', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 d1', 'due_date': '2026-02-31'})),
 ('POST due_date 2100-01-01', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 d2', 'due_date': '2100-01-01'})),
 ('POST unknown field', 'POST', '/api/v1/tasks', dict(body={'project_id': 1, 'title': 'r1 uf', 'status': 'done'})),
 ('POST {} empty object', 'POST', '/api/v1/tasks', dict(body={})),
 ('POST [] array body', 'POST', '/api/v1/tasks', dict(raw='[]')),
 ('POST "text" JSON string', 'POST', '/api/v1/tasks', dict(raw='"text"')),
 ('POST malformed JSON', 'POST', '/api/v1/tasks', dict(raw='{"title":')),
 ('POST text/plain', 'POST', '/api/v1/tasks', dict(raw='{"project_id":1,"title":"r1 tp"}', ctype='text/plain')),
 ('POST no Content-Type', 'POST', '/api/v1/tasks', dict(raw='{"project_id":1,"title":"r1 nct"}', ctype=None)),
 ('POST application/json; charset=utf-8', 'POST', '/api/v1/tasks', dict(raw='{"project_id":1,"title":"r1 cs"}', ctype='application/json; charset=utf-8')),
 ('POST body 20 KB', 'POST', '/api/v1/tasks', dict(raw=json.dumps({'project_id': 1, 'title': 'x' * 20000}))),
 ('POST guest', 'POST', '/api/v1/tasks', dict(who='gst', body={'project_id': 1, 'title': 'r1 guest'})),
 ('PATCH {} empty', 'PATCH', '/api/v1/tasks/5', dict(body={})),
 ('PATCH title only (own task member)', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'title': 'r1 patched'})),
 ('PATCH title null', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'title': None})),
 ('PATCH status same value', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'status': 'todo'})),
 ('PATCH status todo->doing', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'status': 'doing'})),
 ('PATCH status doing->todo (back)', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'status': 'todo'})),
 ('PATCH status bad value', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'status': 'zzz'})),
 ('PATCH assignee_id null', 'PATCH', '/api/v1/tasks/5', dict(who='mem', body={'assignee_id': None})),
 ('PATCH due_date null', 'PATCH', '/api/v1/tasks/2', dict(body={'due_date': None})),
 ('PATCH project_id (not editable)', 'PATCH', '/api/v1/tasks/2', dict(body={'project_id': 2})),
 ('PATCH duplicate title in project', 'PATCH', '/api/v1/tasks/3', dict(body={'title': 'ทำฟอร์มสั่งซื้อ'})),
 ('PATCH other member task', 'PATCH', '/api/v1/tasks/1', dict(who='mem', body={'title': 'r1 other'})),
 ('PATCH missing id', 'PATCH', '/api/v1/tasks/999999', dict(body={'title': 'r1 x'})),
 ('DELETE member (not admin)', 'DELETE', '/api/v1/tasks/5', dict(who='mem')),
 ('DELETE admin ok', 'DELETE', '/api/v1/tasks/10', {}),
 ('DELETE again (gone)', 'DELETE', '/api/v1/tasks/10', {}),
 ('GET no token', 'GET', '/api/v1/tasks', dict(noauth=True)),
]
rows = []
for name, m, p, kw in CASES:
    res = {s: call(s, m, p, **kw) for s in 'LE'}
    (sl, ctl, jl, hl), (se, cte, je, he) = res['L'], res['E']
    same_status = sl == se; same_ct = ctl == cte
    keys = lambda j: sorted(j.keys()) if isinstance(j, dict) else None
    same_keys = keys(jl) == keys(je)
    ekl = sorted((jl or {}).get('errors', {}).keys()) if isinstance(jl, dict) else None
    eke = sorted((je or {}).get('errors', {}).keys()) if isinstance(je, dict) else None
    hdr = [h for h in ('location', 'allow', 'www-authenticate', 'retry-after') if (h in hl) != (h in he)]
    ok = same_status and same_ct and same_keys and ekl == eke and not hdr
    rows.append((name, sl, se, ctl, cte, same_keys, ekl, eke, hdr, ok))
    print(('SAME ' if ok else 'DIFF ') + f'{name:42} L={sl} E={se} ct_same={same_ct} keys_same={same_keys}' + ('' if ok else f' | L.ct={ctl} E.ct={cte} L.keys={keys(jl)} E.keys={keys(je)} L.err={ekl} E.err={eke} hdrdiff={hdr}'))
print(f'== {sum(r[-1] for r in rows)}/{len(rows)} identical on (status, content-type, top-level keys, errors field names, Location/Allow/WWW-Authenticate/Retry-After presence)')
