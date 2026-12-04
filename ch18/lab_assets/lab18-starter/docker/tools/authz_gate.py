#!/usr/bin/env python3
# ด่านสิทธิ์ (R3-M01): authz_gate.py BASE_URL MATRIX.json PASSWORD_FILE [HOST_HEADER]
# นับผ่านเฉพาะ: ไม่ล็อกอิน = 401 (ทั้งแบบไม่ส่ง Origin และแบบมี Origin SPA + โทเค็น CSRF ถูกต้อง); ข้ามผู้ใช้ = 403/404 ทั้งอ่าน/แก้/ลบตามตาราง;
# บทบาท guest เขียนไม่ได้; ผู้มีสิทธิ์ทำได้ (positive control). 419 อย่างเดียว "ไม่นับ" ว่าผ่านการยืนยันตัวตน/สิทธิ์
import sys, json, urllib.parse, requests
base, mx_path, pwf = sys.argv[1].rstrip('/'), sys.argv[2], sys.argv[3]
host = sys.argv[4] if len(sys.argv) > 4 else None
mx = json.load(open(mx_path)); pw = open(pwf).read().strip()
H0 = {'Accept': 'application/json'}
if host: H0['Host'] = host
H = {**H0, 'Origin': 'https://' + host if host else base, 'Referer': (('https://' + host) if host else base) + '/'}
ok = True
def check(label, got, want):
    global ok; good = got in want; ok &= good
    print(f"{'PASS' if good else 'FAIL'}  {label:64s} -> {got} (ต้อง {sorted(want)})")
def sess():
    s = requests.Session(); s.get(base + mx['csrf'], headers=H); return s
def xs(s): return urllib.parse.unquote(s.cookies.get('XSRF-TOKEN') or '')
def login(email):
    s = sess(); r = s.post(base + mx['login'], json={'email': email, 'password': pw}, headers={**H, 'X-XSRF-TOKEN': xs(s)})
    assert r.status_code == 200, (email, r.status_code); return s
R = mx['resource']; item = lambda i: base + R['item'].replace('{id}', str(i))
def rows(s):
    out, p = [], 1
    while True:
        j = s.get(base + R['list'] + f'?page={p}', headers=H).json(); out += j.get('data', [])
        if p >= (j.get('meta') or {}).get('last_page', 1): return out
        p += 1
print('## 1) ไม่ล็อกอิน (401 เท่านั้น; 419 = ชั้น CSRF ปฏิเสธก่อน ไม่นับว่าผ่าน)')
for m, p in mx['unauthenticated']:
    u = requests.Session()
    check(f'{m} {p} (ไม่ล็อกอิน ไม่ส่ง Origin)', u.request(m, base + p, headers=H0, json={} if m != 'GET' else None).status_code, {401})
    s = sess()  # มีคุกกี้ XSRF + Origin ของ SPA + โทเค็นถูกต้อง แต่ไม่มีเซสชัน -> ต้อง 401 จากชั้นยืนยันตัวตน
    check(f'{m} {p} (ไม่ล็อกอิน + Origin SPA + โทเค็น CSRF ถูกต้อง)', s.request(m, base + p, headers={**H, 'X-XSRF-TOKEN': xs(s)}, json={} if m != 'GET' else None).status_code, {401})
print('## 2) ข้ามผู้ใช้ + บทบาท ตามตารางสิทธิ์ของแอป')
U = mx['users']; rl = mx['rules']; me_of = {}
ses = {r: login(e) for r, e in U.items()}
for r, s in ses.items():
    j = s.get(base + mx['me'], headers=H).json(); me_of[r] = (j.get('data', j))['id']
adm = ses['admin']; at = {t['id']: t for t in rows(adm)}; tf = R['title_field']; of = R['owner_field']
for r, s in ses.items():
    foreign = [i for i, t in at.items() if t.get(of) != me_of[r]][:2]
    mine = [i for i, t in at.items() if t.get(of) == me_of[r]][:1]
    for i in foreign:
        check(f'{r} GET {i} (อ่าน)', s.get(item(i), headers=H).status_code, {200} if r in rl['read_roles'] else {403, 404})
        can_u = r in rl['update_roles']; can_d = r in rl['delete_roles']
        if r in rl['write_denied_roles']: can_u = can_d = False
        if not can_u: check(f'{r} PATCH {i} (ของคนอื่น)', s.patch(item(i), json={tf: 'hijack'}, headers={**H, 'X-XSRF-TOKEN': xs(s)}).status_code, {403, 404})
        if not can_d: check(f'{r} DELETE {i} (ของคนอื่น)', s.delete(item(i), headers={**H, 'X-XSRF-TOKEN': xs(s)}).status_code, {403, 404})
    if rl.get('update_owner') and mine and r not in rl['write_denied_roles']:
        check(f'{r} PATCH {mine[0]} (ของตน — positive control)', s.patch(item(mine[0]), json={tf: at[mine[0]][tf]}, headers={**H, 'X-XSRF-TOKEN': xs(s)}).status_code, {200})
after = {t['id']: t[tf] for t in rows(adm)}
check('ข้อมูลของคนอื่นไม่ถูกแก้/ลบ (ตรวจด้วย admin)', all(after.get(i) == t[tf] for i, t in at.items()), {True})
check('admin PATCH งานใดก็ได้ (positive control)', adm.patch(item(list(at)[0]), json={tf: at[list(at)[0]][tf]}, headers={**H, 'X-XSRF-TOKEN': xs(adm)}).status_code, {200})
print('RESULT', 'PASS' if ok else 'FAIL')
sys.exit(0 if ok else 1)
