# ล็อกอิน + CRUD + logout ผ่าน origin เดียว: python3 crud_flow.py BASE_URL LABEL [CA.pem|-] [EMAIL]   (รหัสผ่านอ่านจากไฟล์ใน $PWFILE)
import sys, requests, urllib.parse
base, label = sys.argv[1], sys.argv[2]
verify = sys.argv[3] if len(sys.argv) > 3 and sys.argv[3] != '-' else True
email = sys.argv[4] if len(sys.argv) > 4 else 'somchai@example.com'
import os; pw = open(os.environ['PWFILE']).read().strip() if os.environ.get('PWFILE') else [l.split('=',1)[1].strip() for l in open('.env') if l.startswith('DEMO_PASSWORD=')][0]
origin = base
s = requests.Session(); s.verify = verify
H = {'Accept': 'application/json', 'Origin': origin, 'Referer': origin + '/'}
def show(step, r, extra=''):
    ck = ','.join(sorted(c.name + ('[Secure]' if c.secure else '') + ('[HttpOnly]' if c.has_nonstandard_attr('HttpOnly') else '') for c in s.cookies))
    print(f"{step:42s} {r.status_code} {r.headers.get('content-type','').split(';')[0]:24s} {extra} cookies=[{ck}]")
def xsrf():
    return urllib.parse.unquote(s.cookies.get('XSRF-TOKEN') or '')
r = s.get(base + '/', headers={'Accept': 'text/html'}); show('GET / (SPA index)', r, 'cache-control=' + r.headers.get('cache-control', '-'))
r = s.get(base + '/login', headers={'Accept': 'text/html'}); show('GET /login (SPA client route)', r)
r = s.post(base + '/login', headers=H); show('POST /login (Blade login not exposed)', r)
r = s.get(base + '/up'); show('GET /up', r)
r = s.get(base + '/sanctum/csrf-cookie', headers=H); show('GET /sanctum/csrf-cookie', r)
import re
print('   Set-Cookie flags:', [re.sub(r'=[^;]*', '=…', c.strip()) if c.split('=')[0].strip() in ('XSRF-TOKEN','taskboard-session') else c for c in re.split(r', (?=[A-Za-z-]+=)', r.headers.get('set-cookie',''))])
r = s.post(base + '/api/v1/auth/login', json={'email': email, 'password': pw}, headers={**H}); show('POST login without X-XSRF-TOKEN', r)
r = s.post(base + '/api/v1/auth/login', json={'email': email, 'password': pw}, headers={**H, 'X-XSRF-TOKEN': xsrf()}); show('POST /api/v1/auth/login with token', r)
r = s.get(base + '/api/v1/auth/me', headers=H); show('GET /api/v1/auth/me', r)
r = s.get(base + '/api/v1/tasks', headers=H); show('GET /api/v1/tasks', r)
tasks = r.json() if r.status_code == 200 else {}
items = tasks.get('data', tasks) if isinstance(tasks, dict) else tasks
pid = items[0].get('project_id') if items else 1
r = s.post(base + '/api/v1/tasks', json={'project_id': pid, 'title': 'ch18 ' + label + ' ' + str(__import__('time').time_ns())}, headers={**H, 'X-XSRF-TOKEN': xsrf()}); show('POST /api/v1/tasks', r)
j = r.json() if r.status_code in (200, 201) else {}
tid = j.get('id') or (j.get('data') or {}).get('id')
if tid:
    r = s.patch(f'{base}/api/v1/tasks/{tid}', json={'title': 'ch18 edited ' + label}, headers={**H, 'X-XSRF-TOKEN': xsrf()}); show('PATCH /api/v1/tasks/{id}', r)
    r = s.delete(f'{base}/api/v1/tasks/{tid}', headers={**H, 'X-XSRF-TOKEN': xsrf()}); show('DELETE /api/v1/tasks/{id}', r)
r = s.post(base + '/api/v1/auth/logout', headers={**H, 'X-XSRF-TOKEN': xsrf()}); show('POST /api/v1/auth/logout', r)
r = s.get(base + '/api/v1/auth/me', headers=H); show('GET /api/v1/auth/me after logout', r)
r = s.get(base + '/api/v1/tasks', headers=H); show('GET /api/v1/tasks after logout', r)
for p in ('/.env', '/api-docs', '/storage/logs/laravel.log', '/index.php', '/docs/index.html'):
    r = s.get(base + p, headers={'Accept': 'text/html'}); show('GET ' + p, r)
